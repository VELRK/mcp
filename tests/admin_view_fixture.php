<?php
// LOCAL SYNTHETIC ONLY: intentionally not a deployable application/controller.
if(PHP_SAPI!=='cli')exit(1);
define('BASEPATH',dirname(__DIR__).'/system/');define('APPPATH',dirname(__DIR__).'/application/');define('FCPATH',dirname(__DIR__).'/');
function site_url($p=''){return '/'.ltrim($p,'/');}
function base_url($p=''){return '/'.ltrim($p,'/');}
function sk_currency_symbol($s=[]){return '₹';}
function sk_wa_cloud_customer_modules(){return ['client_name'=>'Customer name','phone'=>'Phone','shop_name'=>'Shop name'];}
function sk_wa_cloud_template_kind($t){return $t['kind']??'text';}
function sk_wa_cloud_decode_variable_map($raw){return is_array($raw)?$raw:(json_decode($raw,true)?:[]);}
function form_open($action,$attrs=[],$hidden=[]){$html='<form method="post" action="'.htmlspecialchars(site_url($action)).'"';foreach($attrs as $k=>$v)$html.=' '.htmlspecialchars($k).'="'.htmlspecialchars($v).'"';$html.='>';foreach($hidden+['csrf_token'=>'fixture-csrf-token'] as $k=>$v)$html.='<input type="hidden" name="'.htmlspecialchars($k).'" value="'.htmlspecialchars($v).'">';return $html;}
class FixtureScope{
 function __construct(private ?int $vendor,private bool $super){}
 function vendor_id(){return $this->vendor;}
 function is_super_admin(){return $this->super;}
}
class FixtureApp{
 public $load,$session,$uri,$input,$security;
 private string $role;
 private string $path;
 private array $params;
 function __construct(string $role,string $path,array $params){
  $this->load=$this;$this->session=$this;$this->uri=$this;$this->input=$this;$this->security=$this;$this->role=$role;$this->path=$path;$this->params=$params;
 }
 function view($name,$data=[]){extract($data);include APPPATH.'views/'.$name.'.php';}
 function userdata($key){return ['sk_admin_role'=>['owner'=>'vendor','platform'=>'superadmin','impersonating'=>'superadmin','staff'=>'staff','unassigned'=>'staff'][$this->role]??'vendor','sk_admin_id'=>$this->role==='owner'?null:1][$key]??null;}
 function flashdata($key){return null;}
 function uri_string(){return trim($this->path,'/');}
 function segment($n){$parts=explode('/',trim($this->path,'/'));return $parts[$n-1]??'';}
 function get($key){return $this->params[$key]??null;}
 function get_csrf_token_name(){return 'csrf_token';}
 function get_csrf_hash(){return 'fixture-csrf-token';}
 function render(){
   $platform=$this->role==='platform';$imp=$this->role==='impersonating';$vendorLogin=$this->role==='owner';$unassigned=$this->role==='unassigned';
   $vendorScoped=!$platform&&!$unassigned;
   $admin=['name'=>$platform?'Demo Platform Admin':($imp?'Demo Admin':'Demo Business'),'shop_name'=>'Sample Business','role'=>$this->userdata('sk_admin_role'),'email'=>'fixture@example.invalid'];
   $ctx=new FixtureScope($vendorScoped?42:null,$platform);
   $settings=[];$currency='₹';$data=['title'=>'Synthetic fixture | Talk AI Pilot','admin'=>$admin,'settings'=>$settings,'vendor_context'=>$ctx,'vendor_logged_in'=>$vendorLogin,'impersonating'=>$imp];
   $metrics=['scope'=>$platform?'platform':($vendorScoped?'business':'unassigned'),'accounts'=>3,'active_accounts'=>1,'pending_accounts'=>1,'other_accounts'=>1,'unread'=>8,'inbound_today'=>24,'outbound_today'=>19,
    'broadcast_month'=>5,'flow_campaign_month'=>2,'flow_submissions_month'=>12,'hub_enabled'=>false,'leads_month'=>null,'qualified_leads'=>null,'open_tasks'=>null,'local_date'=>'2026-12-29','local_month'=>'2026-12','marketing_month_utc'=>'2026-12',
    'vendors_total'=>12,'vendors_approved'=>9,'vendors_pending'=>3,'vendor_requests'=>2,'billing_days_month'=>33,'usage_requests_today'=>87,'refunds_available'=>true];
   $vendor=['owner_name'=>'Demo Owner'];$stats=['monthly_revenue'=>4500,'revenue'=>12800,'orders'=>7,'pending_orders'=>2,'products'=>14,'low_stock'=>1];
   $pack=['months'=>['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],'revenue'=>[0,0,950,1800,1400,2400,0,1900,2400,3000,1200,4500],'refunds'=>[0,0,0,0,200,0,0,0,0,150,0,0],'week_labels'=>['Mon','Tue','Wed','Thu','Fri','Sat','Sun'],'week_orders'=>[0,1,0,2,0,1,0]];
   $orders=[['id'=>1,'order_number'=>'DEMO-001','customer_name'=>'Sample customer','total'=>4500,'vendor_total'=>4500,'status'=>'delivered','payment_status'=>'paid','created_at'=>'2026-12-28']];
   if($this->get('missing')==='1'){foreach(['unread','outbound_today','active_accounts','accounts','pending_accounts','other_accounts'] as $k)$metrics[$k]=null;}
   $page='dashboard';
   $data+=['workspace_metrics'=>$metrics,'is_platform_view'=>$platform,'is_vendor_view'=>$vendorScoped,'vendor'=>$vendor,'commerce_available'=>!$unassigned,'stats'=>$stats,'currency'=>$currency,'total_orders'=>21,'pending_orders'=>4,'total_revenue'=>29000,'monthly_revenue'=>4500,'total_products'=>24,'total_customers'=>32,'new_customers'=>5,'refunds_total'=>0,'status_counts'=>['pending'=>2,'delivered'=>5],'top_customers'=>[],'top_products'=>[],'recent_orders'=>$orders,'chart_pack'=>$pack,'meta_payments'=>['mode'=>$platform?'list':'one','rows'=>[]]];
   if(strpos($this->path,'/admin/whatsapp/campaigns/add')===0){$page='whatsapp/campaign_form';$data+=['ready'=>false,'templates'=>[['id'=>1,'name'=>'Demo approved template','status'=>'APPROVED','kind'=>'text','body_text'=>'Hello {{1}}','variable_map'=>'{"1":"client_name"}']],'customers'=>[],'customer_count'=>0,'selected_template_id'=>1];}
   elseif(strpos($this->path,'/admin/whatsapp/campaigns')===0){$page='whatsapp/campaigns';$data+=['ready'=>true,'campaigns'=>[['id'=>11,'name'=>'Sample onboarding','created_at'=>'2026-12-29 10:00','template_name'=>'welcome','status'=>'draft','total'=>3,'sent'=>0,'delivered'=>0,'read_count'=>0,'failed'=>0],['id'=>12,'name'=>'Sample follow-up','created_at'=>'2026-12-28 11:00','template_name'=>'followup','status'=>'sent','total'=>10,'sent'=>10,'delivered'=>8,'read_count'=>4,'failed'=>2]],'response_counts'=>[12=>3]];}
   elseif(strpos($this->path,'/admin/whatsapp/flow-studio')===0){$page='whatsapp_flow_studio/editor';$data+=['row'=>['id'=>88,'name'=>'Synthetic lead flow','meta_status'=>'DRAFT'],'builder'=>['version'=>'7.0','routing_model'=>['START'=>[]],'screens'=>[['id'=>'START','title'=>'Welcome','terminal'=>true,'success'=>true,'data'=>(object)[],'layout'=>['type'=>'SingleColumnLayout','children'=>[['type'=>'TextHeading','text'=>'Sample enquiry'],['type'=>'TextBody','text'=>'This is a synthetic preview'],['type'=>'Footer','label'=>'Done','on-click-action'=>['name'=>'complete','payload'=>(object)[]]]]]]]],'registry'=>['TextHeading'=>['group'=>'Text','label'=>'Heading'],'TextBody'=>['group'=>'Text','label'=>'Body'],'Footer'=>['group'=>'Actions','label'=>'Footer']],'customer_fields'=>[],'flow_send_templates'=>[],'cfg'=>[],'ready'=>false,'vendor_id'=>42];}
   elseif($this->path==='/admin/whatsapp'){$page='whatsapp/inbox';$data+=['ready'=>false,'webhook_url'=>'https://example.invalid/webhook','templates'=>[],'flows'=>[]];}
   extract($data);include APPPATH.'views/admin/layout/header.php';
   include APPPATH.'views/admin/layout/sidebar.php';
   include APPPATH.'views/admin/'.$page.'.php';
   include APPPATH.'views/admin/layout/footer.php';
 }
}
$role=$argv[1]??'owner';$path=$argv[2]??'/admin/dashboard';$params=json_decode($argv[3]??'{}',true)?:[];
(new FixtureApp($role,$path,$params))->render();
