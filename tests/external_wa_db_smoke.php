<?php
// Disposable schema and mock provider only. Never point at a production database.
define('BASEPATH',__DIR__);define('APPPATH',__DIR__.'/../application/');
class CI_Model{public $db;}
function log_message($level,$message){}
require APPPATH.'models/Sk_External_wa_model.php';require APPPATH.'libraries/Sk_External_wa_worker.php';
class Result{private $r;function __construct($r){$this->r=$r;}function row_array(){return $this->r->fetch_assoc();}function result_array(){return $this->r->fetch_all(MYSQLI_ASSOC);}}
class FixtureDb{
 public $db_debug=true;private mysqli $m;private bool $active=false;
 function __construct(mysqli $m){$this->m=$m;}
 function query($s,$p=[]){$r=$this->m->execute_query($s,$p);return $r instanceof mysqli_result?new Result($r):$r;}
 function trans_active(){return $this->active;}function trans_begin(){$this->active=true;return $this->m->begin_transaction();}function trans_status(){return true;}
 function trans_commit(){$this->active=false;return $this->m->commit();}function trans_rollback(){$this->active=false;return $this->m->rollback();}
 function insert_id(){return $this->m->insert_id;}function affected_rows(){return $this->m->affected_rows;}
 function table_exists($t){return (bool)$this->query('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',[$t])->row_array();}
 function field_exists($c,$t){return (bool)$this->query('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?',[$t,$c])->row_array();}
}
class FixtureModel extends Sk_External_wa_model{protected function inspect_pdf(string $path):string{return file_get_contents($path);}}
class FixtureProvider{
 public int $sends=0,$uploads=0;public string $result='accepted';public bool $bad=false;
 function verify_template($schema){if($this->bad)Sk_External_wa_rules::fail('provider_template_mismatch',422);}
 function upload_pdf($pdf){if(!str_starts_with($pdf,'%PDF-'))throw new RuntimeException('Fixture document missing');$this->uploads++;return '123456789';}
 function send($phone,$schema,$values,$media){$this->sends++;return ['status'=>$this->result,'wamid'=>$this->result==='accepted'?'wamid.FIXTURE'.$this->sends:null,'reason'=>$this->result==='unknown'?'provider_result_uncertain':''];}
}
$n=0;function check($v,$label){global $n;if(!$v)throw new RuntimeException("FAIL: $label");echo "PASS: $label\n";$n++;}
function rejects($fn,$reason){try{$fn();throw new RuntimeException("Expected $reason");}catch(Sk_External_wa_error $e){check($e->reason===$reason,$reason.' ('.$e->reason.')');}}
function row($db,$sql,$args=[]){return $db->query($sql,$args)->row_array();}
function count_rows($db,$t){return (int)row($db,"SELECT COUNT(*) n FROM ".$t)['n'];}
if(getenv('TAP_FIXTURE_ONLY')!=='1')throw new RuntimeException('Fixture opt-in required');
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$m=new mysqli('127.0.0.1','root','', '',43332);
if(($argv[1]??'')==='--nonce-claim'){
 $schema=$argv[2]??'';if(!preg_match('/^tap_test_[0-9a-f]{12}$/D',$schema))throw new RuntimeException('Invalid fixture schema');
 $m->select_db($schema);$model=new FixtureModel;$model->db=new FixtureDb($m);
 [$auth,$headers,$input]=json_decode(base64_decode($argv[3],true),true,8,JSON_THROW_ON_ERROR);
 try{$model->verify_signed($auth,$headers,$input);echo 'accepted';}
 catch(Sk_External_wa_error $e){echo $e->reason;}exit;
}
$schema='tap_test_'.bin2hex(random_bytes(6));$m->query("CREATE DATABASE $schema");$m->select_db($schema);$m->set_charset('utf8mb4');$db=new FixtureDb($m);
try{
 foreach([
 'CREATE TABLE vendors(id INT PRIMARY KEY,status VARCHAR(20),deleted_at DATETIME NULL)',
 'CREATE TABLE vendor_whatsapp_accounts(id INT PRIMARY KEY,vendor_id INT,status VARCHAR(20),phone_number_id VARCHAR(128),waba_id VARCHAR(128),access_token TEXT,token_expires DATETIME NULL)',
 'CREATE TABLE wa_cloud_templates(id INT PRIMARY KEY,vendor_id INT,name VARCHAR(190),language VARCHAR(16),status VARCHAR(20),category VARCHAR(20),meta_id VARCHAR(128),meta_payload TEXT,body_text TEXT)',
 'CREATE TABLE wa_cloud_conversations(id INT AUTO_INCREMENT PRIMARY KEY,vendor_id INT,phone_number_id VARCHAR(128),phone VARCHAR(20),name VARCHAR(160),unread INT,created_at DATETIME,updated_at DATETIME,last_at DATETIME NULL,last_direction VARCHAR(5),last_message TEXT,UNIQUE KEY uq(vendor_id,phone_number_id,phone))',
 'CREATE TABLE wa_cloud_messages(id INT AUTO_INCREMENT PRIMARY KEY,conversation_id INT,vendor_id INT,phone_number_id VARCHAR(128),wamid VARCHAR(190),body TEXT,direction VARCHAR(5),type VARCHAR(30),status VARCHAR(30),created_at DATETIME,template_name VARCHAR(190))',
 'CREATE TABLE users(id INT PRIMARY KEY,vendor_id INT,phone VARCHAR(20),name VARCHAR(100))',
 'CREATE TABLE sk_marketing_leads(id INT AUTO_INCREMENT PRIMARY KEY,vendor_id INT,phone_number_id VARCHAR(128),peer_phone VARCHAR(20),opted_out INT)'
 ] as $s)$m->query($s);
 $migration=file_get_contents(__DIR__.'/../database/migrations/2026_12_29_000002_external_whatsapp_api.sql')."\n".file_get_contents(__DIR__.'/../database/migrations/2026_12_29_000003_external_wa_request_signing.sql');
 for($x=0;$x<2;$x++){ $m->multi_query($migration);do{if($r=$m->store_result())$r->free();}while($m->more_results()&&$m->next_result());}
 check(count_rows($db,'sk_extwa_messages')===0,'migration twice in fresh synthetic schema');
 $m->query("INSERT INTO vendors VALUES(1,'approved',NULL),(2,'approved',NULL)");
 $m->query("INSERT INTO vendor_whatsapp_accounts VALUES(11,1,'active','11111','11112','fixture-a',NULL),(12,1,'active','11113','11114','fixture-c',NULL),(22,2,'active','22221','22222','fixture-b',NULL)");
 foreach([[101,1,'invoice_notice','en',false],[102,1,'invoice_notice','ta',false],[103,1,'document_notice','en',true],[201,2,'invoice_notice','en',false]] as [$id,$v,$name,$lang,$doc]){
  $meta=['id'=>(string)(10000+$id),'name'=>$name,'language'=>$lang,'status'=>'APPROVED','category'=>'UTILITY','components'=>[['type'=>'BODY','text'=>'Hello {{1}}']]];
  if($doc)$meta['components'][]=['type'=>'HEADER','format'=>'DOCUMENT'];
  $db->query("INSERT INTO wa_cloud_templates VALUES(?,?,?,?,'APPROVED','UTILITY',?,?,?)",[$id,$v,$name,$lang,$meta['id'],json_encode($meta),'Hello {{1}}']);
 }
 $m->query("INSERT INTO users VALUES(99,2,'919000000001','Other tenant customer')");
 $model=new FixtureModel;$model->db=$db;check($model->ready(),'runtime schema readiness');
 putenv('TAP_WA_API_DATA_KEY='.base64_encode(str_repeat('x',32)));putenv('TAP_WA_EXTERNAL_API_ENABLED=1');putenv('TAP_WA_EXTERNAL_DISPATCH_ENABLED=0');
 $a=$model->create_integration(1,11,101,'Fixture A','fixture');$b=$model->create_integration(2,22,201,'Fixture B','fixture');
 $c=$model->create_integration(1,12,101,'Fixture C','fixture');
 rejects(fn()=>$model->create_integration(1,22,101,'Wrong sender','fixture'),'sender_unavailable');
 rejects(fn()=>$model->set_grant(1,$a['integration_id'],201,true),'template_not_found');
 $auth=$model->authenticate('Bearer '.$a['credential']);$other=$model->authenticate('Bearer '.$b['credential']);$third=$model->authenticate('Bearer '.$c['credential']);
 check(count($model->templates($auth))===1,'only allowlisted template returned');
 check(row($db,'SELECT secret_hash FROM sk_extwa_credentials WHERE id=?',[$auth['credential_id']])['secret_hash']===hash('sha256',$a['credential']),'only hashed credential stored');
 check(strlen($a['signing_secret'])===64&&$a['signing_secret']!==$a['credential'],'separate signing secret generated');
 $signing=row($db,'SELECT secret_cipher FROM sk_extwa_signing_keys WHERE credential_id=?',[$auth['credential_id']]);
 check(strpos($signing['secret_cipher'],$a['signing_secret'])===false,'signing secret encrypted at rest');
 $makeSignature=function($key,$auth,$nonce=null,$body='fixture') {
   $stamp=(string)time();$nonce=$nonce??bin2hex(random_bytes(16));
   $input=Sk_External_wa_rules::signature_input('POST','/api/v1/whatsapp/messages/template','',hash('sha256',$body),'fixture-order-12345',$stamp,$nonce);
   return [['timestamp'=>$stamp,'nonce'=>$nonce,'signature'=>hash_hmac('sha256',$input,$key['signing_secret'])],$input];
 };
 [$h,$input]=$makeSignature($a,$auth);$model->verify_signed($auth,$h,$input);
 check(count_rows($db,'sk_extwa_nonces')===1,'valid HMAC reserves nonce');
 rejects(fn()=>$model->verify_signed($auth,$h,$input),'nonce_replay');
 [$fresh,$input2]=$makeSignature($a,$auth);
 rejects(fn()=>$model->verify_signed($auth,$fresh,$input2.'tampered'),'invalid_signature');
 check(count_rows($db,'sk_extwa_nonces')===1,'invalid HMAC reserves no nonce');
 rejects(fn()=>$model->verify_signed($other,$fresh,$input2),'invalid_signature');
 $model->verify_signed($auth,$fresh,$input2);check(count_rows($db,'sk_extwa_nonces')===2,'fresh nonce accepted');
 // Start two separate local PHP processes with distinct DB connections against the same synthetic schema.
 [$race,$raceInput]=$makeSignature($a,$auth);
 $ext1=getenv('TAP_TEST_MYSQLND');$ext2=getenv('TAP_TEST_MYSQLI');
 if(!$ext1||!$ext2)throw new RuntimeException('Provide synthetic DB test extension paths');
 $argvRace=[PHP_BINARY,'-n','-d','extension='.$ext1,'-d','extension='.$ext2,__FILE__,'--nonce-claim',$schema,base64_encode(json_encode([$auth,$race,$raceInput]))];
 $workers=[];for($i=0;$i<2;$i++){ $proc=proc_open($argvRace,[['pipe','r'],['pipe','w'],['pipe','w']],$pipes);if(!is_resource($proc))throw new RuntimeException('Local nonce fixture process unavailable');fclose($pipes[0]);$workers[]=[$proc,$pipes]; }
 $results=[];foreach($workers as [$proc,$pipes]){$results[]=trim(stream_get_contents($pipes[1]));$errors=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);if(proc_close($proc)!==0)throw new RuntimeException('Nonce fixture worker failed: '.$errors);}
 sort($results);check($results===['accepted','nonce_replay'],'concurrent independent DB nonce claims: exactly one succeeds');
 $model->preauth_quota('127.0.0.1');check(count_rows($db,'sk_extwa_rate')>=2,'preauth bounded peer and global rate rows');
 rejects(fn()=>$model->preauth_quota('untrusted-forwarded-value'),'invalid_network_peer');
 $phone='+919000000001';$request=['template_name'=>'invoice_notice','phone_number'=>$phone,'language'=>null,'parameters'=>['Fixture'],'media_id'=>null];
 $idem=fn($x)=>hash('sha256','fixture-'.$x);
 rejects(fn()=>$model->enqueue($auth,$request,$idem(1)),'consent_required_or_expired');
 check(count_rows($db,'sk_extwa_contacts')===0&&count_rows($db,'sk_extwa_messages')===0&&count_rows($db,'sk_extwa_outbox')===0,'missing consent has no side effects');
 $attest=function($v,$acct,$tpl,$ph)use($model){$model->attest_consent($v,$acct,$tpl,$ph,'fixture-proof','opt_in_form',gmdate('Y-m-d\\TH:i',time()-120),gmdate('Y-m-d\\TH:i',time()+86400),'fixture');};
 $attest(1,11,101,$phone);$attest(2,22,201,$phone);$attest(1,12,101,$phone);
 $model->set_grant(1,$a['integration_id'],102,true);
 rejects(fn()=>$model->enqueue($auth,$request,$idem(1)),'template_language_required');
 $request['language']='en';$first=$model->enqueue($auth,$request,$idem(1));
 check($first['status']==='queued'&&$first['contact_created']===true,'phone-only contact and queued message transaction');
 check(row($db,'SELECT display_name,user_id FROM sk_extwa_contacts WHERE vendor_id=1')['user_id']===null,'foreign user never linked');
 $again=$model->enqueue($auth,$request,$idem(1));check($again['duplicate']&&$again['message_id']===$first['message_id']&&count_rows($db,'sk_extwa_outbox')===1,'idempotency returns original job');
 $changed=$request;$changed['parameters']=['Changed'];rejects(fn()=>$model->enqueue($auth,$changed,$idem(1)),'idempotency_conflict');
 $same=$model->enqueue($auth,$request,$idem(2));check(!$same['contact_created']&&$same['contact_id']===$first['contact_id'],'same phone reuses tenant contact');
 $foreign=$model->enqueue($other,$request,$idem(1));check($foreign['contact_id']!==$first['contact_id']&&row($db,'SELECT user_id FROM sk_extwa_contacts WHERE vendor_id=2')['user_id']===99,'tenant isolated contacts and safe existing user link');
 rejects(fn()=>$model->status($other,$first['message_id']),'message_not_found');
 rejects(fn()=>$model->campaign_messages($other,$first['campaign_id'],1),'campaign_not_found');
 rejects(fn()=>$model->status($third,$first['message_id']),'message_not_found');
 rejects(fn()=>$model->rotate(2,$a['integration_id']),'integration_not_found');
 $provider=new FixtureProvider;$worker=new Sk_External_wa_worker($model,fn($a)=>$provider);
 $result=$worker->run();check(!$result['enabled']&&$provider->sends===0,'dispatch off: no provider calls');
 putenv('TAP_WA_EXTERNAL_DISPATCH_ENABLED=1');
 $result=$worker->run();check($result['accepted']===3&&$provider->sends===3,'mock worker sends exactly once per queued message');
 check($worker->run()['processed']===0&&$provider->sends===3,'repeat worker never sends accepted jobs');
 $wamid=row($db,'SELECT wamid FROM sk_extwa_messages WHERE id=?',[$first['message_id']])['wamid'];
 $db->query("UPDATE wa_cloud_messages SET status='delivered' WHERE wamid=? AND vendor_id=1 AND phone_number_id='11111'",[$wamid]);
 check($model->status($auth,$first['message_id'])['status']==='delivered','tenant/sender status correlation');
 $db->query("UPDATE wa_cloud_messages SET status='read' WHERE wamid=?",[$wamid]);check($model->status($auth,$first['message_id'])['status']==='read','read observed');
 $db->query("UPDATE wa_cloud_messages SET status='sent' WHERE wamid=?",[$wamid]);check($model->status($auth,$first['message_id'])['status']==='read','no status regression');
 check((int)$model->reports($auth,gmdate('Y-m'))[0]['total']===2,'monthly reports integration scoped');
 $model->set_grant(1,$a['integration_id'],103,true);$attest(1,11,103,$phone);
 $pdf=tempnam(sys_get_temp_dir(),'tap_fixture');file_put_contents($pdf,"%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n%%EOF\n");
 try{$media=$model->upload_pdf($auth,$pdf);}finally{unlink($pdf);}
 $doc=$request;$doc['template_name']='document_notice';$doc['media_id']=$media['media_id'];
 $model->set_grant(1,$c['integration_id'],103,true);$attest(1,12,103,$phone);
 rejects(fn()=>$model->enqueue($other,$doc,$idem(5)),'template_not_available');
 rejects(fn()=>$model->enqueue($third,$doc,$idem(5)),'media_unavailable_or_already_used');
 $d=$model->enqueue($auth,$doc,$idem(5));check($d['status']==='queued','scanned fixture document queued');
 rejects(fn()=>$model->enqueue($auth,$doc,$idem(6)),'media_unavailable_or_already_used');
 check($model->enqueue($auth,$doc,$idem(5))['duplicate'],'document replay same idempotency allowed');
 $provider->result='unknown';$res=$worker->run();check($res['unknown']===1&&$provider->uploads===1&&$model->status($auth,$d['message_id'])['status']==='unknown','uncertain provider result held');
 $prior=$provider->sends;check($worker->run()['processed']===0&&$provider->sends===$prior,'unknown never retried');
 $pending=$model->enqueue($auth,$request,$idem(7));$consent=row($db,'SELECT id FROM sk_extwa_consents WHERE vendor_id=1 AND account_id=11 AND template_id=101')['id'];
 $model->revoke_consent(1,(int)$consent,'fixture');$res=$worker->run();check($res['failed']===1&&$provider->sends===$prior,'revoked before dispatch prevents send');
 $attest(1,11,101,$phone);$pending=$model->enqueue($auth,$request,$idem(8));$new=$model->rotate(1,$a['integration_id']);
 rejects(fn()=>$model->authenticate('Bearer '.$a['credential']),'unauthorized');
 $auth=$model->authenticate('Bearer '.$new['credential']);check(count_rows($db,'sk_extwa_signing_keys')===3,'rotation destroys old encrypted signing secret and issues replacement');check($worker->run()['failed']===1&&$provider->sends===$prior,'rotated queued credential blocks dispatch');
 $db->query("INSERT INTO sk_marketing_leads(vendor_id,phone_number_id,peer_phone,opted_out) VALUES(1,'11111','919000000001',1)");
 rejects(fn()=>$model->enqueue($auth,$request,$idem(9)),'recipient_suppressed');
 check(count_rows($db,'sk_extwa_consent_events')>=5,'consent attestation and revoke audited');
 $leaseMsg=$model->enqueue($third,$request,$idem(10));$lease=$model->claim();
 check($lease['id']===$leaseMsg['message_id']&&$model->claim()===null,'active preflight claim prevents double claim');
 $db->query("UPDATE sk_extwa_outbox SET lease_until='2000-01-01 00:00:00' WHERE message_id=?",[$lease['id']]);
 $reclaim=$model->claim();check($reclaim['id']===$lease['id']&&$reclaim['lease']!==$lease['lease'],'expired preflight lease safely reclaimed');
 rejects(fn()=>$model->prepare($lease['id'],$lease['lease']),'lease_lost');
 $pre=$model->prepare($reclaim['id'],$reclaim['lease']);$model->authorize_dispatch($reclaim['id'],$reclaim['lease'],hash('sha256',$pre['account']['access_token']));
 $db->query("UPDATE sk_extwa_outbox SET lease_until='2000-01-01 00:00:00' WHERE message_id=?",[$reclaim['id']]);
 $model->recover();check($model->status($third,$reclaim['id'])['status']==='unknown'&&$model->claim()===null,'expired dispatch lease frozen unknown, never reclaimed');
 $db->query('INSERT INTO sk_extwa_rate(scope_hash,bucket,n,expires_at) VALUES(?,?,30,?) ON DUPLICATE KEY UPDATE n=30',[hash('sha256','send:integration:'.$third['integration_id']),gmdate('YmdHi'),gmdate('Y-m-d H:i:s',time()+180)]);
 $before=count_rows($db,'sk_extwa_messages');rejects(fn()=>$model->enqueue($third,$request,$idem(11)),'rate_limit');
 check(count_rows($db,'sk_extwa_messages')===$before,'rate limit rolls back message transaction');
 // New unknown recipient with verified consent for a 10-value report template.
 $reportBody=implode(' ',array_map(static fn($n)=>'{{'.$n.'}}',range(1,10)));
 $meta=['id'=>'10404','name'=>'report_notice','language'=>'en','status'=>'APPROVED','category'=>'UTILITY','components'=>[['type'=>'BODY','text'=>$reportBody],['type'=>'HEADER','format'=>'DOCUMENT']]];
 $db->query("INSERT INTO wa_cloud_templates VALUES(104,1,'report_notice','en','APPROVED','UTILITY',?,?,?)",[$meta['id'],json_encode($meta),$reportBody]);
 $model->set_grant(1,$a['integration_id'],104,true);
 $unseen='+919000000099';$absent='+919000000098';$revoked='+919000000097';
 $attest(1,11,104,$unseen);$attest(1,11,104,$revoked);
 $consentId=(int)row($db,'SELECT id FROM sk_extwa_consents WHERE vendor_id=1 AND account_id=11 AND template_id=104 AND phone_e164=?',[$revoked])['id'];$model->revoke_consent(1,$consentId,'fixture');
 $pdf=tempnam(sys_get_temp_dir(),'tap_fixture');file_put_contents($pdf,"%PDF-1.4\nreport fixture\n%%EOF\n");
 try{$media2=$model->upload_pdf($auth,$pdf,hash_file('sha256',$pdf));}finally{unlink($pdf);}
 $rpt=['template_name'=>'report_notice','language'=>'en','phone_number'=>$absent,'parameters'=>array_map(static fn($n)=>'Value '.$n,range(1,10)),'media_id'=>$media2['media_id']];
 $previousContacts=count_rows($db,'sk_extwa_contacts');$previousMessages=count_rows($db,'sk_extwa_messages');$previousJobs=count_rows($db,'sk_extwa_outbox');
 rejects(fn()=>$model->enqueue($auth,$rpt,$idem(20)),'consent_required_or_expired');
 $rpt['phone_number']=$revoked;rejects(fn()=>$model->enqueue($auth,$rpt,$idem(21)),'consent_required_or_expired');
 check(count_rows($db,'sk_extwa_contacts')===$previousContacts&&count_rows($db,'sk_extwa_messages')===$previousMessages&&count_rows($db,'sk_extwa_outbox')===$previousJobs,'absent/revoked unseen report consent creates no contact/message/job');
 $rpt['phone_number']=$unseen;$report=$model->enqueue($auth,$rpt,$idem(22));
 check($report['contact_created']&&$report['status']==='queued'&&count_rows($db,'sk_extwa_contacts')===$previousContacts+1&&count_rows($db,'sk_extwa_messages')===$previousMessages+1&&count_rows($db,'sk_extwa_outbox')===$previousJobs+1,'verified previously unseen report recipient creates one contact and one queued job');
 check($model->enqueue($auth,$rpt,$idem(22))['duplicate']&&count_rows($db,'sk_extwa_contacts')===$previousContacts+1,'10-value document report replay creates no duplicate');
 // A key minted before migration has no signing record and cannot use the API.
 $db->query('DELETE FROM sk_extwa_signing_keys WHERE credential_id=?',[$third['credential_id']]);
 [$oldHeader,$oldInput]=$makeSignature($c,$third);
 rejects(fn()=>$model->verify_signed($third,$oldHeader,$oldInput),'credential_signing_rotation_required');
 $slot=hexdec(substr(hash('sha256',inet_pton('127.0.0.1')),0,2));
 $db->query('INSERT INTO sk_extwa_rate(scope_hash,bucket,n,expires_at) VALUES(?,?,120,?) ON DUPLICATE KEY UPDATE n=120',
  [hash('sha256','preauth:slot:'.$slot),gmdate('YmdHi'),gmdate('Y-m-d H:i:s',time()+180)]);
 rejects(fn()=>$model->preauth_quota('127.0.0.1'),'rate_limit');
 $db->query('INSERT INTO sk_extwa_rate(scope_hash,bucket,n,expires_at) VALUES(?,?,1800,?) ON DUPLICATE KEY UPDATE n=1800',
  [hash('sha256','preauth:global'),gmdate('YmdHi'),gmdate('Y-m-d H:i:s',time()+180)]);
 rejects(fn()=>$model->preauth_quota('192.0.2.1'),'rate_limit');
 $month=gmdate('Y-m');
 $countBefore=(int)row($db,'SELECT COUNT(*) n FROM sk_extwa_messages WHERE vendor_id=1')['n'];
 $rep=$model->vendor_report(1,$month,1,$report['campaign_id'],1);
 check((int)$rep['summary']['total']===$countBefore&&count($rep['messages'])===1,'vendor monthly totals and selected report message');
 check(!array_intersect(['params_cipher','phone_e164','media_id'],array_keys($rep['messages'][0])),'report message metadata excludes sensitive payload');
 rejects(fn()=>$model->vendor_report(2,$month,1,$report['campaign_id'],1),'campaign_not_found');
 rejects(fn()=>$model->vendor_report(0,$month,1,null,1),'business_scope_required');
 rejects(fn()=>$model->vendor_report(1,'2026-13',1,null,1),'invalid_report_month');
 rejects(fn()=>$model->vendor_report(1,$month,0,null,1),'invalid_page');
 rejects(fn()=>$model->vendor_report(1,'2000-01',1,$report['campaign_id'],1),'campaign_not_found');
 $empty=$model->vendor_report(1,'2000-01',1,null,1);
 check((int)$empty['summary']['total']===0&&$empty['campaigns']===[],'empty month shows recorded zero not invented data');
 $page2=$model->vendor_report(1,$month,2,$report['campaign_id'],2);
 check($page2['messages']===[]&&$page2['campaigns']===[],'pagination bounds and empty pages');
 check((int)row($db,'SELECT COUNT(*) n FROM sk_extwa_messages WHERE vendor_id=1')['n']===$countBefore,'report is read-only');
 echo "$n database checks passed\n";
}finally{$m->query("DROP DATABASE $schema");}
