<?php
// php tests/admin_navigation_smoke.php
define('BASEPATH',__DIR__.'/../system/');
require_once __DIR__.'/../application/libraries/Sk_Admin_navigation.php';
function site_url($p){return '/'.$p;}
class ScopeFixture {
    public function __construct(private ?int $v,private bool $super){}
    public function vendor_id(){return $this->v;}
    public function is_super_admin(){return $this->super;}
}
$checks=0;
function ok($value,$message){global $checks;$checks++;if(!$value)throw new RuntimeException($message);}
function paths(array $c){$out=[];foreach(Sk_Admin_navigation::sections($c) as $s)foreach($s['items'] as $i)$out[$i['key']]=$i['route'];return $out;}
$P=Sk_Admin_navigation::context(['role'=>'superadmin'],new ScopeFixture(null,true),false,false,true);
$A=Sk_Admin_navigation::context(['role'=>'admin'],new ScopeFixture(null,true),false,false,true);
$V=Sk_Admin_navigation::context(['role'=>'vendor'],new ScopeFixture(42,false),true,false,false);
$I=Sk_Admin_navigation::context(['role'=>'superadmin'],new ScopeFixture(42,false),false,true,true);
$S=Sk_Admin_navigation::context(['role'=>'vendor_admin'],new ScopeFixture(42,false),false,false,true);
$T=Sk_Admin_navigation::context(['role'=>'staff'],new ScopeFixture(42,false),false,false,true);
$U=Sk_Admin_navigation::context(['role'=>'staff'],new ScopeFixture(null,false),false,false,true);
ok($P['platform']&&$A['platform'],'both authorized platform roles');
ok(!$V['platform']&&$V['vendor']&&$V['marketing'],'business role');
ok(!$I['platform']&&$I['vendor']&&$I['meta'],'impersonation hides platform administration but preserves existing Meta access');
ok($S['vendor']&&$S['marketing'],'scoped vendor admin');
ok(!$T['marketing']&&!$U['platform'],'staff cannot view new marketing/admin-only links');
$p=paths($P);$v=paths($V);$i=paths($I);$t=paths($T);$u=paths($U);
foreach(['vendors','saas-billing','settings','number-requests','reports','categories','brands','variant-units'] as $key){
    ok(isset($p[$key]),'platform route preserved: '.$key);
    ok(!isset($v[$key])&&!isset($i[$key])&&!isset($t[$key])&&!isset($u[$key]),'role-gated platform link: '.$key);
}
foreach(['wa-number','store-settings','razorpay','password'] as $key)ok(isset($v[$key])&&!isset($p[$key]),'business route preserved: '.$key);
ok($v['store-settings']==='admin/stores/edit/42','store settings scoped to current vendor');
foreach(['products','create-product','inventory','orders','customers','banners','promo','inbox','flows','flow-responses','templates','order-templates','campaigns','whatsapp-report','wa-billing','tokens','ai','voice-ai','call-centre','payment','contacts'] as $key)ok(isset($p[$key])&&isset($v[$key]),'existing common route preserved: '.$key);
foreach(['sources','leads','journeys','tasks','roi','flow-campaigns'] as $key)ok(isset($p[$key])&&isset($v[$key])&&!isset($t[$key]),'marketing link role: '.$key);
ok(isset($i['meta-agent'],$i['meta-connect'])&&!isset($v['meta-agent'],$v['meta-connect']),'Meta access scope');
$sections=Sk_Admin_navigation::sections($V);
ok(array_column($sections[0]['items'],'key')===['overview','inbox'] && $sections[1]['key']==='marketing' && $sections[2]['key']==='automation','WhatsApp-first order');
$cases=[
 'admin/dashboard'=>'overview','admin/whatsapp'=>'inbox','admin/whatsapp/thread/19'=>'inbox',
 'admin/whatsapp/campaigns/add'=>'campaigns','admin/whatsapp/campaigns/view/9'=>'campaigns',
 'admin/whatsapp/flow-campaigns/view/9'=>'flow-campaigns','admin/whatsapp/flow-responses/view/3'=>'flow-responses',
 'admin/whatsapp/flow-studio/edit/9'=>'flows','admin/Whatsapp_flow_studio/campaign_form'=>'flow-campaigns',
 'admin/Whatsapp_flow_studio/response_detail'=>'flow-responses','admin/whatsapp/templates/edit/8'=>'templates',
 'admin/whatsapp/order-templates'=>'order-templates','admin/whatsapp/billing'=>'wa-billing',
 'admin/whatsapp/tokens'=>'tokens','admin/whatsapp/ai-sales-steps'=>'ai','admin/whatsapp/payment-connect'=>'payment',
 'admin/whatsapp_report'=>'whatsapp-report','admin/whatsapp_requests/pending'=>'number-requests',
 'admin/whatsapp_requests'=>'wa-number','admin/meta/agent'=>'meta-agent','admin/meta'=>'meta-connect',
 'shopkart/products/add'=>'create-product','admin/products/edit/9'=>'products','admin/stores/edit/42'=>'store-settings',
 'admin/stores/razorpay'=>'razorpay','admin/vendor/account/password'=>'password','admin/variant_units'=>'variant-units',
 'admin/coupon-report'=>'reports','admin/saas-billing/daily'=>'saas-billing','admin/voice-ai/call/12'=>'voice-ai'
];
foreach($cases as $uri=>$key)ok(Sk_Admin_navigation::active($uri)===$key,'active route: '.$uri);
foreach(['sources'=>'sources','leads'=>'leads','journeys'=>'journeys','tasks'=>'tasks','overview'=>'roi',''=>'roi'] as $tab=>$key)
    ok(Sk_Admin_navigation::active('admin/marketing-hub',$tab)===$key,'active marketing tab '.$tab);
ok(Sk_Admin_navigation::url('admin/marketing-hub?tab=tasks')==='/admin/marketing-hub?tab=tasks','query tab URL works with CI site_url');
echo "Admin navigation: $checks checks passed\n";
