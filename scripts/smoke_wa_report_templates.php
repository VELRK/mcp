<?php
/**
 * Local smoke checks for WA report templates (named vars + document kind helpers).
 * Does not call Meta Graph; Meta APPROVED status is confirmed in Admin → Templates → Refresh.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
define('BASEPATH', $root . '/system/');
define('FCPATH', $root . DIRECTORY_SEPARATOR);
require $root . '/application/helpers/sk_dotenv_helper.php';
sk_dotenv_load($root . '/.env');
require $root . '/application/helpers/sk_whatsapp_cloud_helper.php';

$fail = 0;
function assert_true(bool $ok, string $msg): void {
    global $fail;
    if ($ok) {
        echo "OK  $msg\n";
    } else {
        echo "FAIL $msg\n";
        $fail++;
    }
}

$body = "Hi {{client_name}},\n\nReport for {{start_date}} – {{end_date}}.\nShop: {{shop_name}}";
$norm = sk_wa_cloud_normalize_named_body($body, []);
assert_true(strpos($norm['body'], '{{1}}') !== false, 'named client_name → {{1}}');
assert_true(strpos($norm['body'], '{{2}}') !== false, 'named start_date → {{2}}');
assert_true(($norm['map']['1'] ?? '') === 'client_name', 'map 1 = client_name');
assert_true(($norm['map']['2'] ?? '') === 'start_date', 'map 2 = start_date');
assert_true(($norm['map']['3'] ?? '') === 'end_date', 'map 3 = end_date');
assert_true(sk_wa_cloud_placeholder_indexes($norm['body']) === [1, 2, 3, 4], 'indexes 1..4');

$modules = sk_wa_cloud_customer_modules();
assert_true(isset($modules['start_date'], $modules['end_date'], $modules['client_name']), 'report modules present');

$samples = sk_wa_cloud_example_samples($norm['body'], $norm['map']);
assert_true(count($samples) === 4, 'Meta example samples count');
assert_true($samples[0] !== '', 'sample client name nonempty');

$pdf = sk_wa_sample_pdf_path();
assert_true(is_file($pdf) && filesize($pdf) > 50, 'sample PDF for DOCUMENT header_handle');

$ctx = [
    'name' => 'Ada',
    'client_name' => '',
    'start_date' => '01 Nov',
    'end_date' => '07 Nov',
    'shop_name' => 'Demo Shop',
    '_wa_document_id' => 'media123',
    '_wa_document_filename' => 'weekly.pdf',
];
assert_true(sk_wa_cloud_context_value($ctx, 'client_name') === 'Ada', 'client_name falls back to name');

$tpl = [
    'kind' => 'document',
    'body_text' => $norm['body'],
    'variable_map' => json_encode($norm['map']),
    'media_url' => '',
];
$built = sk_wa_cloud_send_components($tpl, $ctx);
assert_true(!empty($built['components'][0]['parameters'][0]['document']['id']), 'document header uses media id');
assert_true(($built['resolved']['1'] ?? '') === 'Ada', 'resolved {{1}} = Ada');
assert_true(($built['resolved']['2'] ?? '') === '01 Nov', 'resolved {{2}} = start');

$imgTpl = ['kind' => 'image', 'body_text' => 'Hi {{1}}', 'variable_map' => '{"1":"name"}', 'media_url' => 'https://example.com/a.jpg'];
$imgBuilt = sk_wa_cloud_send_components($imgTpl, ['_wa_media_link' => 'https://cdn.example/b.jpg', 'name' => 'Bo']);
assert_true(($imgBuilt['components'][0]['parameters'][0]['image']['link'] ?? '') === 'https://cdn.example/b.jpg', 'image link override');

echo $fail === 0 ? "\nAll smoke checks passed. Meta APPROVED is confirmed in the admin UI after submit.\n" : "\n$fail check(s) failed.\n";
exit($fail === 0 ? 0 : 1);
