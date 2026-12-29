# Loopback-only controller smoke using actual CI controller and isolated input/model adapters.
import json, os, subprocess, sys, time, urllib.request, urllib.error
from pathlib import Path

root=Path(__file__).resolve().parent
php=os.environ.get("TAP_TEST_PHP", "php")
env=dict(os.environ, TAP_FIXTURE_ONLY="1")
p=subprocess.Popen([php,"-n","-S","127.0.0.1:43333",str(root/"external_wa_http_fixture.php")],env=env,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
base="http://127.0.0.1:43333"
endpoint="/api/v1/whatsapp/messages/template"
body={"template_name":"fixture_template","phone_number":"+919000000001","parameters":["Fixture"]}
headers={"Content-Type":"application/json","Authorization":"Bearer fixture-only","Idempotency-Key":"fixture-order-12345"}
def call(path, method, data=None, head=None):
    if isinstance(data,dict): data=json.dumps(data).encode()
    q=urllib.request.Request(base+path,data=data,headers=head if head is not None else headers,method=method)
    try:
        res=urllib.request.urlopen(q,timeout=2)
    except urllib.error.HTTPError as e:
        res=e
    return res.code,json.loads(res.read()),res.headers
count=0
def check(path, method, data, head, code, result):
    global count
    status,payload,h=call(path,method,data,head)
    assert status==code,(path,status,payload)
    assert payload.get("error",payload.get("status",payload.get("success")))==result,(path,payload)
    assert "no-store" in h.get("Cache-Control","")
    count+=1
    print("PASS:",method,path,code,result)
try:
    for _ in range(30):
        try:
            call("/disabled","POST",body);break
        except (OSError,urllib.error.URLError):
            time.sleep(.1)
    check(endpoint,"POST",body,headers,202,"queued")
    check(endpoint,"GET",None,headers,405,"method_not_allowed")
    check("/insecure","POST",body,headers,403,"https_required")
    check("/disabled","POST",body,headers,503,"api_disabled")
    check(endpoint,"POST",body,{**headers,"Authorization":"Bearer wrong"},401,"unauthorized")
    assert call(endpoint,"POST",body,{**headers,"Authorization":"Bearer wrong"})[2].get("WWW-Authenticate")=="Bearer realm=\"Talk AI Pilot\""
    check("/rate","POST",body,headers,429,"rate_limit")
    assert call("/rate","POST",body,headers)[2].get("Retry-After")=="60"
    check(endpoint,"POST",{**body,"template_name":"fixture_duplicate"},headers,200,"queued")
    check(endpoint,"POST",body,{**headers,"Content-Type":"text/plain"},415,"application_json_required")
    check(endpoint,"POST",b'{"template_name":"x","template_name":"y"}',headers,400,"duplicate_json_key")
    check(endpoint,"POST",{**body,"vendor_id":3},headers,400,"unknown_field")
    check(endpoint+"?vendor_id=3","POST",body,headers,400,"unknown_query_parameter")
    check("/api/v1/whatsapp/templates","GET",None,headers,200,True)
    check("/api/v1/whatsapp/messages/msg_"+"a"*32,"GET",None,headers,200,"queued")
    print(f"{count} controller HTTP checks passed")
finally:
    p.terminate()
    p.wait(timeout=5)
