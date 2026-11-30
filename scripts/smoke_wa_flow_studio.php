<?php
declare(strict_types=1);
define('BASEPATH', dirname(__DIR__) . '/system/');
define('FCPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
require dirname(__DIR__) . '/application/helpers/sk_wa_flow_studio_helper.php';

$b = sk_wa_flow_studio_default_builder('Smoke');
$g = sk_wa_flow_studio_generate_json($b);
echo ($g['ok'] ? "OK generate\n" : "FAIL " . implode('; ', $g['errors']) . "\n");
$reg = sk_wa_flow_studio_component_registry();
echo 'OK registry components=' . (count($reg) - 1) . "\n";
exit($g['ok'] ? 0 : 1);
