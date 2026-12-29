<?php
// Pure navigation and report view fixture; no DB, production or provider.
ob_start();
define('BASEPATH',__DIR__);
require __DIR__.'/../application/libraries/Sk_Admin_navigation.php';
require __DIR__.'/../application/libraries/Sk_External_wa_rules.php';
$n=0;function check($v,$label){global $n;if(!$v)throw new RuntimeException('FAIL '.$label);echo "PASS: $label\n";$n++;}
class VendorFixture {private $id;function __construct($id){$this->id=$id;}function vendor_id(){return $this->id;}function is_super_admin(){return $this->id===0;}}
function site_url($p){return '/'.$p;}
function form_open($p){return '<form method="post" action="/'.$p.'">';}function form_close(){return '</form>';}
function links($role,$id){$c=Sk_Admin_navigation::context(['role'=>$role],new VendorFixture($id),true,false,true);$all=[];foreach(Sk_Admin_navigation::sections($c) as $section)foreach($section['items'] as $item)$all[$item['key']]=$item['route'];return $all;}
check((links('vendor',1)['api-reports']??'')==='admin/api-reports','vendor report menu');
check(!isset(links('staff',1)['api-reports']),'unsupported role denied nav');
check(!isset(links('superadmin',0)['api-reports']),'unscoped platform denied nav');
check(Sk_Admin_navigation::active('admin/api-reports')==='api-reports','route active state');
function render_report($ready,$api_enabled,$worker_enabled,$data,$error=''){
 $month='2026-12';$page=1;$message_page=1;ob_start();
 include __DIR__.'/../application/views/admin/api_integrations/reports.php';return ob_get_clean();
}
$html=render_report(false,false,false,[]);
check(strpos($html,'Reporting schema is not ready')!==false&&strpos($html,'API intake: disabled')!==false&&strpos($html,'<h3')===false,'disabled/schema missing has no fake metrics');
check(strpos($html,'Validate syntax only')!==false,'syntax-only action present');
$empty=['summary'=>['total'=>0,'queued'=>0,'processing'=>0,'accepted'=>0,'delivered'=>0,'read_count'=>0,'failed'=>0,'unknown_count'=>0],'campaigns'=>[],'more'=>false,'selected'=>null,'messages'=>[],'message_more'=>false];
$html=render_report(true,false,false,$empty);
check(strpos($html,'No API campaigns')!==false&&strpos($html,'<h3 class="mb-0">0')!==false,'known empty report renders zero');
$html=render_report(true,true,true,$empty+[],'campaign_not_found');
check(strpos($html,'campaign not found')!==false,'foreign campaign error renders no rows');
$valid=Sk_External_wa_rules::request(Sk_External_wa_rules::json_object('{"template_name":"fixture","phone_number":"+919000000001","parameters":["Value"]}'));
check($valid['template_name']==='fixture','same request rules validate synthetic syntax');
try{Sk_External_wa_rules::request(Sk_External_wa_rules::json_object('{"template_name":"fixture","phone_number":"invalid","parameters":[]}'));throw new RuntimeException('Expected invalid phone');}catch(Sk_External_wa_error $e){check(true,'invalid syntax rejected');}
// Invoke the actual admin controller with isolated CI-like adapters, no session or database.
$fixtureRoot=sys_get_temp_dir().'/tap_report_'.bin2hex(random_bytes(6));
mkdir($fixtureRoot.'/controllers/admin',0700,true);mkdir($fixtureRoot.'/libraries',0700,true);
file_put_contents($fixtureRoot.'/controllers/admin/Sk_Base.php','<?php // fixture base defined by test');
file_put_contents($fixtureRoot.'/libraries/Sk_External_wa_rules.php','<?php // fixture rules already loaded');
define('APPPATH',$fixtureRoot.'/');
class FixtureInput {public $q=[],$postData=[],$verb='GET';function method($upper=false){return $this->verb;}function get($name=null,$x=false){return $this->q;}function post($name,$x=false){return $this->postData[$name]??null;}}
class FixtureOutput {function set_header($s){return $this;}}
class FixtureLoad {function helper($x){}function model($x,$alias){}}
class FixtureReports {public $ready=false,$calls=[];function ready(){return $this->ready;}function vendor_report(...$args){$this->calls[]=$args;return ['summary'=>['total'=>0],'campaigns'=>[],'more'=>false,'selected'=>null,'messages'=>[],'message_more'=>false];}}
class Sk_Base {
 public $admin,$load,$input,$output,$external_wa,$rendered;public static $role='vendor',$vendor=1;
 function __construct(){$this->admin=['role'=>self::$role];$this->input=new FixtureInput;$this->load=new FixtureLoad;$this->output=new FixtureOutput;$this->external_wa=new FixtureReports;}
 protected function scoped_vendor_id(){return self::$vendor;}
 protected function render($view,$data=[]){$this->rendered=[$view,$data];}
}
function show_error($message,$status){throw new RuntimeException($message,$status);}
function log_message($level,$message){}
try{
 require __DIR__.'/../application/controllers/admin/Api_reports.php';
 putenv('TAP_WA_EXTERNAL_API_ENABLED=0');putenv('TAP_WA_EXTERNAL_DISPATCH_ENABLED=0');
 $ctrl=new Api_reports;$ctrl->index();check(!$ctrl->rendered[1]['ready']&&!$ctrl->rendered[1]['api_enabled']&&$ctrl->external_wa->calls===[],'actual controller schema-not-ready and flags off');
 $ctrl->external_wa->ready=true;$ctrl->input->q=['month'=>'2026-12','page'=>'2'];$ctrl->index();
 check($ctrl->external_wa->calls[0]===[1,'2026-12',2,null,1],'actual controller only session vendor scope');
 $ctrl->input->q=['vendor_id'=>'2'];$ctrl->index();check($ctrl->rendered[1]['error']==='invalid_report_filter'&&count($ctrl->external_wa->calls)===1,'client tenant override rejected');
 $ctrl->input->q=['month'=>'2026-99'];$ctrl->index();check($ctrl->rendered[1]['error']==='invalid_report_month','invalid month rejected before DB');
 $ctrl->input->verb='POST';$ctrl->external_wa->ready=false;$ctrl->input->postData=['request_json'=>'{"template_name":"fixture","phone_number":"+919000000001","parameters":["DO_NOT_ECHO"]}'];
 $ctrl->validate();check($ctrl->rendered[1]['valid']&&count($ctrl->external_wa->calls)===1&&strpos(json_encode($ctrl->rendered),'DO_NOT_ECHO')===false,'syntax validator no schema/report call or raw echo');
 $ctrl->input->postData=['request_json'=>'{}'];$ctrl->validate();check(!$ctrl->rendered[1]['valid'],'controller validation rejects malformed request');
 Sk_Base::$vendor=0;try{new Api_reports;throw new RuntimeException('Expected scope denial');}catch(RuntimeException $e){check($e->getCode()===403,'controller platform scope denied');}
 Sk_Base::$vendor=1;Sk_Base::$role='staff';try{new Api_reports;throw new RuntimeException('Expected role denial');}catch(RuntimeException $e){check($e->getCode()===403,'controller unapproved role denied');}
}finally{unlink($fixtureRoot.'/controllers/admin/Sk_Base.php');unlink($fixtureRoot.'/libraries/Sk_External_wa_rules.php');rmdir($fixtureRoot.'/controllers/admin');rmdir($fixtureRoot.'/controllers');rmdir($fixtureRoot.'/libraries');rmdir($fixtureRoot);}
echo "$n vendor report view/navigation/controller checks passed\n";
ob_end_flush();
