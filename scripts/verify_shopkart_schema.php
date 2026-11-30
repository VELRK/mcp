<?php
declare(strict_types=1);
$root = dirname(__DIR__);
if (!defined('BASEPATH')) {
    define('BASEPATH', $root . DIRECTORY_SEPARATOR . 'system' . DIRECTORY_SEPARATOR);
}
if (!defined('ENVIRONMENT')) {
    define('ENVIRONMENT', 'development');
}
$active_group = 'default';
$query_builder = true;
$db = [];
require $root . '/application/config/database.php';
$c = $db['default'];
$m = new mysqli($c['hostname'], $c['username'], $c['password'], $c['database']);
if ($m->connect_errno) {
    fwrite(STDERR, $m->connect_error . PHP_EOL);
    exit(1);
}
$checks = [
    ['products', 'shipping_mode'],
    ['products', 'shipping_fixed'],
    ['products', 'tax_rate'],
    ['vendor_stores', 'owner_whatsapp_phones'],
    ['vendor_stores', 'delivery_settings'],
    ['vendor_stores', 'state_code'],
    ['orders', 'shipping_detail'],
    ['orders', 'order_source'],
    ['orders', 'tax'],
    ['vendor_meta_agents', 'catalog_id'],
    ['vendor_meta_agents', 'catalog_name'],
    ['wa_cloud_conversations', 'thread_owner'],
    ['wa_cloud_conversations', 'agent_state'],
    ['order_items', 'variant_id'],
];
$miss = 0;
foreach ($checks as [$t, $col]) {
    $r = $m->query("SHOW COLUMNS FROM `{$t}` LIKE '{$col}'");
    $ok = $r && $r->num_rows > 0;
    echo ($ok ? 'OK  ' : 'MISS') . " {$t}.{$col}\n";
    if (!$ok) {
        $miss++;
    }
}
$r = $m->query('SHOW TABLES');
echo 'TABLES=' . $r->num_rows . "\n";
$m->close();
exit($miss ? 1 : 0);
