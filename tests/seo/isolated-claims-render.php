<?php
// Validation-only, real public templates, dummy data for security/lead forms. No bootstrap or production requests.
if (PHP_SAPI !== 'cli' || $argc !== 4) exit(1);
$root=rtrim($argv[1],'/').'/';$out=rtrim($argv[2],'/');$variant=$argv[3];
define('BASEPATH',$root.'system/');define('FCPATH',$root);define('APPPATH',$root.'application/');
function base_url($path=''){global $variant;return 'http://127.0.0.1:8765/'.$variant.'/'.ltrim($path,'/');}
function site_url($path=''){return base_url($path);}
function show_404(){echo 'NOT_FOUND';}
function sk_csrf_field(){return '<input type="hidden" name="fixture_csrf" value="local-only">';}
function sk_recaptcha_script_tag(){return '<!-- isolated recaptcha -->';}
function sk_recaptcha_widget_html(){return '<div data-fixture-captcha>CAPTCHA fixture</div>';}
function site_contact_form_ajax_script($selector){return '<!-- isolated contact form handler '.htmlspecialchars($selector).' -->';}
function site_legal_content_html($key){return '<div data-legal-fixture="'.htmlspecialchars($key).'">Legal content unchanged; isolated fixture only.</div>';}
class CI_Controller { public $load; public function __construct(){ $this->load=new ValidationLoader; } }
class ValidationLoader {
 public $load;
 public function __construct(){ $this->load=$this; }
 public function helper($keys){}
 public function view($view,$vars=[]){
  extract($vars,EXTR_SKIP);
  if(!preg_match('~^website/(?:home_landing|marketing_page|boutique_landing|bakery_landing|blog_(?:index|post)|partials/(?:marketing_top|marketing_bottom|whatsapp_float)|blog/articles/[a-z_]+)$~D',$view))throw new RuntimeException('Unexpected view '.$view);
  include APPPATH.'views/'.$view.'.php';
 }
}
require APPPATH.'helpers/site_seo_helper.php';
require APPPATH.'helpers/site_blog_helper.php';
require APPPATH.'controllers/Marketing_site.php';
require APPPATH.'controllers/Blog.php';
function capture($cb){ob_start();$cb();return ob_get_clean();}
function output_page($route,$html){global $out;$file=$out.'/'.$route.'/index.html';if(!is_dir(dirname($file)))mkdir(dirname($file),0777,true);file_put_contents($file,$html);}
$m=new Marketing_site();
output_page('',capture(fn()=>$m->load->view('website/home_landing')));
foreach(['platform','channels','solutions','pricing','about','services','contact','privacy','terms','refund','boutique','bakery'] as $key){
 $route=match($key){'boutique'=>'whatsapp-chatbot-for-boutiques','bakery'=>'whatsapp-chatbot-for-bakeries',default=>$key};
 output_page($route,capture(fn()=>$m->$key()));
}
$b=new Blog();
output_page('blog',capture(fn()=>$b->index()));
$posts=site_blog_posts();
foreach($posts as $post)output_page('blog/'.$post['slug'],capture(fn()=>$b->show($post['slug'])));
file_put_contents($out.'/posts.json',json_encode($posts,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));
file_put_contents($out.'/sitemap.xml',site_seo_sitemap_xml());
symlink($root.'assets',$out.'/assets');
echo "Rendered ".(14+count($posts))." routes for ".$variant.PHP_EOL;
