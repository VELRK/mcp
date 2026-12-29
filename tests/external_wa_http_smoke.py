# Loopback fixture: real API controller/rules, isolated model, no network/provider/production.
import hashlib,hmac,json,os,secrets,subprocess,tempfile,time,urllib.request,urllib.error,urllib.parse
from pathlib import Path
root=Path(__file__).resolve().parent
php=os.environ.get("TAP_TEST_PHP","php")
nonce_file=tempfile.NamedTemporaryFile(prefix="tap_nonce_fixture_",delete=False);nonce_file.close()
env=dict(os.environ,TAP_FIXTURE_ONLY="1",TAP_FIXTURE_NONCES=nonce_file.name)
p=subprocess.Popen([php,"-n","-S","127.0.0.1:43333",str(root/"external_wa_http_fixture.php")],env=env,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
base="http://127.0.0.1:43333";endpoint="/api/v1/whatsapp/messages/template"
body=json.dumps({"template_name":"fixture_template","phone_number":"+919000000001","parameters":["Fixture"]},separators=(",",":")).encode()
idem="fixture-order-12345"
def sign(path,method,data=b"",idempotency="",stamp=None,nonce=None,digest=None):
    target=urllib.parse.urlsplit(path);query=urllib.parse.urlencode(sorted(urllib.parse.parse_qsl(target.query)))
    stamp=str(int(time.time()) if stamp is None else stamp);nonce=nonce or secrets.token_hex(16)
    content=digest or hashlib.sha256(data).hexdigest()
    payload="\n".join(["TAP-WA-HMAC-V1",method,target.path,query,content,idempotency,stamp,nonce])
    signature=hmac.new(b"a"*64,payload.encode(),hashlib.sha256).hexdigest()
    h={"Authorization":"Bearer fixture-only","X-TAP-Timestamp":stamp,"X-TAP-Nonce":nonce,"X-TAP-Signature":"v1="+signature}
    if idempotency:h["Idempotency-Key"]=idempotency
    if method=="POST":h["Content-Type"]="application/json"
    return h
def call(path,method,data=None,head=None):
    q=urllib.request.Request(base+path,data=data,headers=head or {},method=method)
    try:res=urllib.request.urlopen(q,timeout=3)
    except urllib.error.HTTPError as e:res=e
    return res.code,json.loads(res.read()),res.headers
count=0
def check(path,method,data,head,code,result):
    global count
    status,payload,h=call(path,method,data,head)
    assert status==code,(path,status,payload)
    assert payload.get("error",payload.get("status",payload.get("success")))==result,(path,payload)
    assert "no-store" in h.get("Cache-Control","")
    assert not h.get("Access-Control-Allow-Origin")
    count+=1;print("PASS:",method,path,code,result);return h
try:
    for _ in range(30):
        try:call(endpoint,"POST",body,{"X-Fixture-Mode":"disabled"});break
        except (OSError,urllib.error.URLError):time.sleep(.1)
    first=sign(endpoint,"POST",body,idem)
    check(endpoint,"POST",body,first,202,"queued")
    check(endpoint,"POST",body,first,409,"nonce_replay")
    check(endpoint,"POST",body,sign(endpoint,"POST",body,idem),202,"queued")
    check(endpoint,"POST",body,{**sign(endpoint,"POST",body,idem),"X-Fixture-Mode":"disabled"},503,"api_disabled")
    check(endpoint,"POST",body,{**sign(endpoint,"POST",body,idem),"X-Fixture-Mode":"insecure"},403,"https_required")
    check(endpoint,"GET",None,sign(endpoint,"GET"),405,"method_not_allowed")
    h=check(endpoint,"POST",body,{**sign(endpoint,"POST",body,idem),"Authorization":"Bearer wrong"},401,"unauthorized")
    assert h.get("WWW-Authenticate")=='Bearer realm="Talk AI Pilot"'
    h=check(endpoint,"POST",body,{**sign(endpoint,"POST",body,idem),"X-Fixture-Mode":"rate"},429,"rate_limit")
    assert h.get("Retry-After")=="60"
    check(endpoint,"POST",body,{"Authorization":"Bearer fixture-only","Content-Type":"application/json","Idempotency-Key":idem},401,"invalid_signature")
    check(endpoint,"POST",body,sign(endpoint,"POST",body,idem,stamp=int(time.time())-301),401,"invalid_signature")
    check(endpoint,"POST",body,sign(endpoint,"POST",body,idem,stamp=int(time.time())+301),401,"invalid_signature")
    check(endpoint,"POST",body+b" ",sign(endpoint,"POST",body,idem),401,"invalid_signature")
    check(endpoint,"POST",body,{**sign(endpoint,"POST",body,idem),"Idempotency-Key":"fixture-order-99999"},401,"invalid_signature")
    check(endpoint,"POST",body,{**sign(endpoint,"POST",body,idem),"Origin":"https://example.invalid"},403,"browser_origin_not_allowed")
    check(endpoint,"OPTIONS",None,{"Origin":"https://example.invalid","Access-Control-Request-Method":"POST"},403,"browser_origin_not_allowed")
    check(endpoint,"POST",body,{**sign(endpoint,"POST",body,idem),"Content-Type":"text/plain"},415,"application_json_required")
    duplicate=b'{"template_name":"x","template_name":"y"}'
    check(endpoint,"POST",duplicate,sign(endpoint,"POST",duplicate,idem),400,"duplicate_json_key")
    unknown=body[:-1]+b',"vendor_id":3}'
    check(endpoint,"POST",unknown,sign(endpoint,"POST",unknown,idem),400,"unknown_field")
    check(endpoint+"?vendor_id=3","POST",body,sign(endpoint+"?vendor_id=3","POST",body,idem),400,"invalid_request_target")
    check(endpoint+"?month=2026-12&month=2027-01","POST",body,sign(endpoint,"POST",body,idem),400,"invalid_request_target")
    duplicate_body=body.replace(b"fixture_template",b"fixture_duplicate")
    check(endpoint,"POST",duplicate_body,sign(endpoint,"POST",duplicate_body,idem),200,"queued")
    template="/api/v1/whatsapp/templates"
    check(template,"GET",None,sign(template,"GET"),200,True)
    check(template+"?language=en","GET",None,sign(template+"?language=ta","GET"),401,"invalid_signature")
    check(template+"?language=en","GET",None,sign(template+"?language=en","GET"),200,True)
    status="/api/v1/whatsapp/messages/msg_"+"a"*32
    check(status,"GET",None,sign(status,"GET"),200,"queued")
    check(status,"GET",None,sign(status.replace("a"*32,"b"*32),"GET"),401,"invalid_signature")
    # Actual PHP multipart parser: signature is over just one file's exact bytes, not boundary or filename.
    pdf=b"%PDF-1.4\nfixture\n%%EOF\n";boundary="tapFixtureBoundary"
    multipart=("--"+boundary+"\r\nContent-Disposition: form-data; name=\"file\"; filename=\"fixture.pdf\"\r\nContent-Type: application/pdf\r\n\r\n").encode()+pdf+("\r\n--"+boundary+"--\r\n").encode()
    media="/api/v1/whatsapp/media"
    check(media,"POST",multipart,{**sign(media,"POST",pdf),"Content-Type":"multipart/form-data; boundary="+boundary},201,"clean")
    check(media,"POST",multipart,{**sign(media,"POST",pdf+b"tamper"),"Content-Type":"multipart/form-data; boundary="+boundary},401,"invalid_signature")
    print(f"{count} controller HTTP checks passed")
    front=subprocess.Popen([php,"-n","-S","127.0.0.1:43334",str(root.parent/"index.php")],env=env,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
    try:
        base="http://127.0.0.1:43334"
        for _ in range(30):
            try:
                urllib.request.urlopen(urllib.request.Request(base+"/legacy",method="OPTIONS"),timeout=2);break
            except (OSError,urllib.error.URLError):time.sleep(.1)
        check(endpoint,"OPTIONS",None,{"Origin":"https://example.invalid","Access-Control-Request-Method":"POST"},403,"browser_origin_not_allowed")
        check("/index.php/api/Sk_External_whatsapp/send","OPTIONS",None,{"Origin":"https://example.invalid"},403,"browser_origin_not_allowed")
        check(endpoint,"GET",None,{"Origin":"https://example.invalid"},403,"browser_origin_not_allowed")
        old=urllib.request.urlopen(urllib.request.Request(base+"/legacy",method="OPTIONS"),timeout=2)
        assert old.code==200 and old.headers.get("Access-Control-Allow-Origin")=="*"
        print("PASS: legacy OPTIONS retains previous CORS header")
        print("4 front-controller CORS checks passed")
    finally:front.terminate();front.wait(timeout=5)
finally:
    p.terminate();p.wait(timeout=5);os.unlink(nonce_file.name)
