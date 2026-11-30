<?php
define('BASEPATH', dirname(__DIR__) . '/system/');
define('FCPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
require dirname(__DIR__) . '/application/helpers/sk_wa_flow_studio_helper.php';
require dirname(__DIR__) . '/application/helpers/sk_wa_seo_report_flow_helper.php';
$j = sk_wa_seo_report_flow_json();
$g = sk_wa_flow_studio_generate_json($j);
echo ($g['ok'] ? "OK flow json\n" : ('FAIL ' . implode('; ', $g['errors']) . "\n"));
$p = sk_wa_seo_report_flow_payload([
    'client_name' => 'ABC Technologies',
    'start_date' => '2026-11-23',
    'end_date' => '2026-11-29',
    'pdf_url' => 'https://example.com/ABC_Weekly_SEO_Report.pdf',
    'shop_name' => 'Webpulls',
]);
echo ($p['pdf_label'] === 'ABC_Technologies_Weekly_SEO_Report.pdf' ? "OK filename\n" : "FAIL filename\n");
exit($g['ok'] ? 0 : 1);
