<?php
define('BASEPATH', dirname(__DIR__) . '/system/');
define('FCPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
require dirname(__DIR__) . '/application/helpers/sk_wa_flow_studio_helper.php';
require dirname(__DIR__) . '/application/helpers/sk_wa_seo_report_flow_helper.php';

$j = sk_wa_seo_report_flow_json();
$g = sk_wa_flow_studio_generate_json($j);
$round = json_decode(json_encode($g['json']), true); // simulates DB round-trip
$fixed = sk_wa_flow_studio_fix_empty_objects($round);
$s = json_encode($fixed, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

echo (strpos($s, '"payload":[]') !== false ? "FAIL payload still array\n" : "OK no payload array\n");
echo (strpos($s, '"payload":{}') !== false ? "OK payload object\n" : "WARN no empty payload object (may have keys)\n");
echo (strpos($s, '"REPORT":[]') !== false ? "OK routing list kept\n" : "FAIL routing\n");
exit(strpos($s, '"payload":[]') !== false ? 1 : 0);
