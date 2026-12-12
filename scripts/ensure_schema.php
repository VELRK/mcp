<?php
/**
 * CLI / deploy hook: create missing multi-vendor AI sales tables automatically.
 * Usage: php scripts/ensure_schema.php
 *
 * Does not boot full CodeIgniter — uses database.php + mysqli so deploy hooks stay light.
 */
declare(strict_types=1);

$root = dirname(__DIR__);

$dotenv = $root . DIRECTORY_SEPARATOR . 'application' . DIRECTORY_SEPARATOR . 'helpers' . DIRECTORY_SEPARATOR . 'sk_dotenv_helper.php';
if (is_file($dotenv)) {
    require_once $dotenv;
    sk_dotenv_load($root . DIRECTORY_SEPARATOR . '.env');
}

if (!defined('BASEPATH')) {
    define('BASEPATH', $root . DIRECTORY_SEPARATOR . 'system' . DIRECTORY_SEPARATOR);
}
if (!defined('ENVIRONMENT')) {
    define('ENVIRONMENT', getenv('CI_ENV') ?: 'production');
}

$dbFile = $root . DIRECTORY_SEPARATOR . 'application' . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';
if (!is_file($dbFile)) {
    fwrite(STDERR, "database.php missing — skip schema ensure.\n");
    exit(0);
}

$active_group = 'default';
$query_builder = true;
$db = [];
require $dbFile;
$cfg = $db[$active_group] ?? null;
if (!is_array($cfg) || empty($cfg['database'])) {
    fwrite(STDERR, "Invalid database config.\n");
    exit(1);
}

$mysqli = @new mysqli(
    (string)($cfg['hostname'] ?? 'localhost'),
    (string)($cfg['username'] ?? ''),
    (string)($cfg['password'] ?? ''),
    (string)$cfg['database']
);
if ($mysqli->connect_errno) {
    fwrite(STDERR, 'DB connect failed: ' . $mysqli->connect_error . PHP_EOL);
    exit(1);
}
$mysqli->set_charset((string)($cfg['char_set'] ?? 'utf8mb4'));

$statements = [
    "CREATE TABLE IF NOT EXISTS `vendor_ai_sales_workflows` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `vendor_id` INT UNSIGNED NOT NULL,
      `name` VARCHAR(120) NOT NULL DEFAULT 'Default sales flow',
      `industry_template` VARCHAR(40) NOT NULL DEFAULT 'generic',
      `product_label` VARCHAR(40) NOT NULL DEFAULT 'products',
      `welcome_text` VARCHAR(500) NOT NULL DEFAULT '',
      `is_active` TINYINT(1) NOT NULL DEFAULT 1,
      `require_confirm_before_pay` TINYINT(1) NOT NULL DEFAULT 1,
      `created_at` DATETIME NOT NULL,
      `updated_at` DATETIME NOT NULL,
      PRIMARY KEY (`id`),
      KEY `idx_vendor_wf` (`vendor_id`),
      KEY `idx_vendor_active` (`vendor_id`, `is_active`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS `vendor_ai_sales_steps` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `workflow_id` INT UNSIGNED NOT NULL,
      `step_key` VARCHAR(64) NOT NULL,
      `title` VARCHAR(80) NOT NULL,
      `sort_order` INT NOT NULL DEFAULT 0,
      `enabled` TINYINT(1) NOT NULL DEFAULT 1,
      `mandatory` TINYINT(1) NOT NULL DEFAULT 1,
      `prompt_text` TEXT NULL,
      `tool_hint` VARCHAR(120) NULL,
      `config_json` TEXT NULL,
      `created_at` DATETIME NOT NULL,
      `updated_at` DATETIME NOT NULL,
      PRIMARY KEY (`id`),
      UNIQUE KEY `uq_wf_step` (`workflow_id`, `step_key`),
      KEY `idx_wf_sort` (`workflow_id`, `sort_order`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS `vendor_payment_gateway_accounts` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `vendor_id` INT UNSIGNED NOT NULL,
      `provider` VARCHAR(24) NOT NULL DEFAULT 'razorpay',
      `mode` VARCHAR(16) NOT NULL DEFAULT 'test',
      `key_id` VARCHAR(128) NULL,
      `key_secret` VARCHAR(255) NULL,
      `webhook_secret` VARCHAR(255) NULL,
      `is_connected` TINYINT(1) NOT NULL DEFAULT 0,
      `use_platform_fallback` TINYINT(1) NOT NULL DEFAULT 1,
      `created_at` DATETIME NOT NULL,
      `updated_at` DATETIME NOT NULL,
      PRIMARY KEY (`id`),
      UNIQUE KEY `uq_vendor_provider` (`vendor_id`, `provider`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
];

foreach ($statements as $sql) {
    if (!$mysqli->query($sql)) {
        fwrite(STDERR, 'Schema error: ' . $mysqli->error . PHP_EOL);
        $mysqli->close();
        exit(1);
    }
}

$alterIfMissing = static function (mysqli $db, string $table, string $column, string $definition): void {
    $safeTable = $db->real_escape_string($table);
    $safeCol = $db->real_escape_string($column);
    $res = $db->query("SHOW COLUMNS FROM `{$safeTable}` LIKE '{$safeCol}'");
    if ($res && $res->num_rows > 0) {
        return;
    }
    if (!$db->query("ALTER TABLE `{$safeTable}` ADD COLUMN `{$column}` {$definition}")) {
        fwrite(STDERR, "Alter {$table}.{$column}: " . $db->error . PHP_EOL);
    }
};

$prodRes = $mysqli->query("SHOW TABLES LIKE 'products'");
if ($prodRes && $prodRes->num_rows > 0) {
    $alterIfMissing($mysqli, 'products', 'vendor_id', 'INT(11) UNSIGNED NULL DEFAULT NULL, ADD KEY `idx_vendor_id` (`vendor_id`)');
    $alterIfMissing($mysqli, 'products', 'shipping_mode', "VARCHAR(16) NOT NULL DEFAULT 'default'");
    $alterIfMissing($mysqli, 'products', 'shipping_fixed', 'DECIMAL(12,2) NULL DEFAULT NULL');
    $alterIfMissing($mysqli, 'products', 'tax_rate', 'DECIMAL(8,2) NULL DEFAULT NULL');
}
$storeRes = $mysqli->query("SHOW TABLES LIKE 'vendor_stores'");
if ($storeRes && $storeRes->num_rows > 0) {
    $alterIfMissing($mysqli, 'vendor_stores', 'owner_whatsapp_phones', 'TEXT NULL');
}

// Strict multi-tenant isolation: ensure vendor_id exists & is indexed on tenant-scoped tables.
$tenantScopedTables = [
    'orders'            => 'INT(11) UNSIGNED NULL DEFAULT NULL, ADD KEY `idx_vendor_id` (`vendor_id`)',
    'order_items'       => 'INT(11) UNSIGNED NULL DEFAULT NULL, ADD KEY `idx_vendor_id` (`vendor_id`)',
    'users'             => 'INT(11) UNSIGNED NULL DEFAULT NULL, ADD KEY `idx_vendor_id` (`vendor_id`)',
    'sk_banners'        => 'INT(11) UNSIGNED NOT NULL DEFAULT 0, ADD KEY `idx_vendor_id` (`vendor_id`)',
    'promo_codes'       => 'INT(11) UNSIGNED NOT NULL DEFAULT 0, ADD KEY `idx_vendor_id` (`vendor_id`)',
    'sk_testimonials'   => 'INT(11) UNSIGNED NOT NULL DEFAULT 0, ADD KEY `idx_vendor_id` (`vendor_id`)',
    'contact_enquiries' => 'INT(11) UNSIGNED NULL DEFAULT NULL, ADD KEY `idx_vendor_id` (`vendor_id`)',
];
foreach ($tenantScopedTables as $tbl => $def) {
    $tblRes = $mysqli->query("SHOW TABLES LIKE '" . $mysqli->real_escape_string($tbl) . "'");
    if ($tblRes && $tblRes->num_rows > 0) {
        $alterIfMissing($mysqli, $tbl, 'vendor_id', $def);
    }
}

// Backfill order_items.vendor_id from products and single-vendor orders.vendor_id.
$oiRes = $mysqli->query("SHOW TABLES LIKE 'order_items'");
$ordRes = $mysqli->query("SHOW TABLES LIKE 'orders'");
if ($oiRes && $oiRes->num_rows > 0 && $prodRes && $prodRes->num_rows > 0) {
    @$mysqli->query("UPDATE `order_items` oi INNER JOIN `products` p ON p.id = oi.product_id SET oi.vendor_id = p.vendor_id WHERE (oi.vendor_id IS NULL OR oi.vendor_id = 0) AND p.vendor_id IS NOT NULL AND p.vendor_id > 0");
    if ($ordRes && $ordRes->num_rows > 0) {
        @$mysqli->query("UPDATE `orders` o INNER JOIN (SELECT oi.order_id, MIN(COALESCE(NULLIF(oi.vendor_id, 0), p.vendor_id)) AS vid, COUNT(DISTINCT COALESCE(NULLIF(oi.vendor_id, 0), p.vendor_id)) AS vcnt FROM `order_items` oi LEFT JOIN `products` p ON p.id = oi.product_id WHERE COALESCE(NULLIF(oi.vendor_id, 0), p.vendor_id) > 0 GROUP BY oi.order_id HAVING vcnt = 1) m ON m.order_id = o.id SET o.vendor_id = m.vid WHERE o.vendor_id IS NULL OR o.vendor_id = 0");
    }
}

$required = [
    'vendor_ai_sales_workflows',
    'vendor_ai_sales_steps',
    'vendor_payment_gateway_accounts',
];
foreach ($required as $table) {
    $res = $mysqli->query("SHOW TABLES LIKE '" . $mysqli->real_escape_string($table) . "'");
    if (!$res || $res->num_rows < 1) {
        fwrite(STDERR, "Missing after ensure: {$table}\n");
        $mysqli->close();
        exit(1);
    }
}

$mysqli->close();
echo 'Schema OK: ' . implode(', ', $required) . ' (+ product shipping/tax columns when products exists)' . PHP_EOL;
exit(0);
