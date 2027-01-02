<?php
// Validation-only static render, with real public controller, views, helpers and assets.
// No application bootstrap, secrets, database, provider or production requests.
if (PHP_SAPI !== 'cli' || $argc !== 2) exit(1);
$root = getcwd().'/';
define('BASEPATH', $root.'system/');
define('FCPATH', $root);
define('APPPATH', $root.'application/');
function base_url($path='') { return 'http://127.0.0.1:8765/'.ltrim($path,'/'); }
function site_url($path='') { return base_url($path); }
function show_404() { echo 'NOT_FOUND'; }
class CI_Controller {
    public $load;
    public function __construct() { $this->load = new ValidationLoader; }
}
class ValidationLoader {
    public $load;
    public function __construct() { $this->load=$this; }
    public function helper($keys) {}
    public function view($view,$vars=[]) {
        extract($vars,EXTR_SKIP);
        if (!preg_match('~^website/(?:blog_(?:index|post)|partials/(?:marketing_top|marketing_bottom|whatsapp_float)|blog/articles/[a-z_]+)$~D',$view)) throw new RuntimeException('Unexpected view '.$view);
        include APPPATH.'views/'.$view.'.php';
    }
}
require APPPATH.'helpers/site_seo_helper.php';
require APPPATH.'helpers/site_blog_helper.php';
require APPPATH.'controllers/Blog.php';
function capture($callback) { ob_start();$callback();return ob_get_clean(); }
$out=rtrim($argv[1],'/');
function write_page($path,$body) {
    global $out;
    $file=$out.'/'.$path;
    if (!is_dir(dirname($file))) mkdir(dirname($file),0777,true);
    file_put_contents($file,$body);
}
$controller=new Blog;
$posts=site_blog_posts();
write_page('blog/index.html',capture(fn()=>$controller->index()));
foreach ($posts as $post) {
    write_page('blog/'.$post['slug'].'/index.html',capture(fn()=>$controller->show($post['slug'])));
}
write_page('sitemap.xml',site_seo_sitemap_xml());
write_page('posts.json',json_encode($posts,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));
if (capture(fn()=>$controller->show('not-a-real-guide'))!=='NOT_FOUND') throw new RuntimeException('404 regression');
// Serve only the specific static assets referenced in rendered public pages.
$assets=['assets/website/css/landing.css','assets/website/css/blog.css','assets/images/logo/favicon.svg','assets/images/logo/logo.svg','assets/images/logo/logo-white.svg'];
foreach ($posts as $post) {
    $assets[]=$post['image'];
    if (!empty($post['image_webp'])) $assets[]=$post['image_webp'];
}
foreach(array_unique($assets) as $asset) {
    $asset=parse_url($asset,PHP_URL_PATH);
    if (!preg_match('~^assets/(?:website/css|images/logo|seo)/[a-zA-Z0-9_.-]+$~D',$asset)) throw new RuntimeException('Unexpected asset '.$asset);
    if (!is_file($root.$asset)) throw new RuntimeException('Missing asset '.$asset);
    write_page($asset,file_get_contents($root.$asset));
}
echo 'Rendered '.count($posts).' real articles with public partials and local assets'.PHP_EOL;
