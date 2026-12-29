<?php
// Router for PHP built-in server, loopback only with a fixture opt-in. Never deploy this test as an endpoint.
if(PHP_SAPI!=='cli-server'||getenv('TAP_FIXTURE_ONLY')!=='1'||($_SERVER['REMOTE_ADDR']??'')!=='127.0.0.1'){http_response_code(404);exit;}
define('BASEPATH',__DIR__);define('APPPATH',__DIR__.'/../application/');
function log_message($level,$message){}
class FixtureInput{
 function method($upper=false){return $_SERVER['REQUEST_METHOD'];}
 function get_request_header($name,$x=false){return $name==='Content-Type'?($_SERVER['CONTENT_TYPE']??null):($_SERVER['HTTP_'.strtoupper(str_replace('-','_',$name))]??null);}
 function get($key=null,$x=false){return $_GET;}
}
class FixtureOutput{
 private $controller;
 function __construct($controller){$this->controller=$controller;}
 // Reproduce hosts where CI's CGI Status header does not set the HTTP code.
 function set_status_header($v){return $this;}
 function set_content_type($v,$encoding){header('Content-Type: '.$v.'; charset='.$encoding);return $this;}
 function set_header($v){header($v);return $this;}
 function set_output($v){$controller=$this->controller;register_shutdown_function(static function()use($v,$controller){
  // Exercise the actual CI_Output final callback after a simulated status reset.
  http_response_code(200);
  if(method_exists($controller,'_output'))$controller->_output($v);else echo $v;
 });return $this;}
}
class FixtureModel{
 function authenticate($header){if($header!=='Bearer fixture-only')Sk_External_wa_rules::fail('unauthorized',401);return ['fixture'=>true];}
 function preauth_quota($peer){}
 function verify_signed($auth,$h,$input){
  Sk_External_wa_rules::verify_signature(str_repeat('a',64),$input,$h['signature']);
  $f=fopen(getenv('TAP_FIXTURE_NONCES'),'c+');flock($f,LOCK_EX);$seen=stream_get_contents($f);
  if(strpos($seen,$h['nonce']."\\n")!==false){flock($f,LOCK_UN);fclose($f);Sk_External_wa_rules::fail('nonce_replay',409);}
  fseek($f,0,SEEK_END);fwrite($f,$h['nonce']."\\n");flock($f,LOCK_UN);fclose($f);
 }
 function request_quota($a){if(($_SERVER['HTTP_X_FIXTURE_MODE']??'')==='rate')Sk_External_wa_rules::fail('rate_limit',429);}
 function upload_pdf($a,$path,$hash){if(!hash_equals($hash,hash_file('sha256',$path)))Sk_External_wa_rules::fail('media_changed_after_signature',422);return ['media_id'=>'med_'.str_repeat('a',32),'status'=>'clean'];}
 function enqueue($a,$r,$id){return ['message_id'=>'msg_'.str_repeat('a',32),'status'=>'queued','duplicate'=>$r['template_name']==='fixture_duplicate','template_name'=>$r['template_name'],'parameter_count'=>count($r['parameters'])];}
 function reports($a,$m){return [['month'=>$m]];}
 function templates($a,$n,$l){return [['template_name'=>'fixture_template','language'=>'en']];}
 function status($a,$id){return ['message_id'=>$id,'status'=>'queued'];}
}
class FixtureLoad{
 private $c;function __construct($c){$this->c=$c;}
 function database(){}function helper($n){}function model($n,$alias){$this->c->$alias=new FixtureModel;}
}
class CI_Controller{
 public $load,$input,$output,$external_wa;
 function __construct(){$this->input=new FixtureInput;$this->output=new FixtureOutput($this);$this->load=new FixtureLoad($this);}
}
require APPPATH.'controllers/api/Sk_External_whatsapp.php';
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if(($_SERVER['HTTP_X_FIXTURE_MODE']??'')!=='insecure')$_SERVER['HTTPS']='on'; // fixture models trusted server TLS terminator, never client header
putenv('TAP_WA_EXTERNAL_API_ENABLED='.(($_SERVER['HTTP_X_FIXTURE_MODE']??'')==='disabled'?'0':'1'));
$c=new Sk_External_whatsapp;
if(str_starts_with($path,'/api/v1/whatsapp/messages/msg_'))$c->message(basename($path));
elseif($path==='/api/v1/whatsapp/templates')$c->templates();
elseif($path==='/api/v1/whatsapp/media')$c->upload();
elseif(str_starts_with($path,'/api/v1/whatsapp/campaigns'))$c->campaigns();
else $c->send();
