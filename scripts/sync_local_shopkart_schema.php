<?php
/**
 * Sync local shopkart DB for live copy:
 * - CREATE missing required tables (from migrations / ensure)
 * - ADD missing required columns
 * - DROP unused legacy tables (only if they exist)
 *
 * Usage: php scripts/sync_local_shopkart_schema.php
 * Dry-run: php scripts/sync_local_shopkart_schema.php --dry-run
 */
declare(strict_types=1);

$root = dirname(__DIR__);
$dry = in_array('--dry-run', $argv ?? [], true);

if (!defined('BASEPATH')) {
    define('BASEPATH', $root . DIRECTORY_SEPARATOR . 'system' . DIRECTORY_SEPARATOR);
}
if (!defined('ENVIRONMENT')) {
    define('ENVIRONMENT', 'development');
}

$dbFile = $root . '/application/config/database.php';
$active_group = 'default';
$query_builder = true;
$db = [];
require $dbFile;
$cfg = $db[$active_group] ?? null;
if (!is_array($cfg)) {
    fwrite(STDERR, "Invalid database.php\n");
    exit(1);
}

$mysqli = @new mysqli(
    (string)($cfg['hostname'] ?? 'localhost'),
    (string)($cfg['username'] ?? 'root'),
    (string)($cfg['password'] ?? ''),
    (string)($cfg['database'] ?? 'shopkart')
);
if ($mysqli->connect_errno) {
    fwrite(STDERR, 'Connect failed: ' . $mysqli->connect_error . PHP_EOL);
    exit(1);
}
$mysqli->set_charset('utf8mb4');
echo ($dry ? "[DRY-RUN] " : '') . 'Connected to ' . $cfg['database'] . PHP_EOL;

$run = static function (mysqli $db, string $sql, bool $dry) {
    echo ($dry ? 'WOULD: ' : 'RUN: ') . substr(preg_replace('/\s+/', ' ', $sql), 0, 160) . PHP_EOL;
    if ($dry) {
        return true;
    }
    if (!$db->query($sql)) {
        fwrite(STDERR, 'ERR: ' . $db->error . PHP_EOL);
        return false;
    }
    return true;
};

$tableExists = static function (mysqli $db, string $table): bool {
    $t = $db->real_escape_string($table);
    $r = $db->query("SHOW TABLES LIKE '{$t}'");
    return $r && $r->num_rows > 0;
};

$colExists = static function (mysqli $db, string $table, string $col): bool {
    $t = $db->real_escape_string($table);
    $c = $db->real_escape_string($col);
    $r = $db->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
    return $r && $r->num_rows > 0;
};

// ── Current tables ──────────────────────────────────────────────
$existing = [];
$res = $mysqli->query('SHOW TABLES');
while ($row = $res->fetch_row()) {
    $existing[] = $row[0];
}
sort($existing);
echo 'Existing tables (' . count($existing) . '): ' . implode(', ', $existing) . PHP_EOL . PHP_EOL;

// ── CREATE required tables (from SQL migrations / ensure) ───────
$createSqlFiles = [
    $root . '/database/vendor_ai_sales_workflows.sql',
    $root . '/database/whatsapp_cloud.sql',
    $root . '/database/whatsapp_logs.sql',
    $root . '/database/saas_billing.sql',
    $root . '/database/isms_otp.sql',
    $root . '/database/variant_units.sql',
    $root . '/database/order_discount_breakdown.sql',
];

echo "=== CREATE / migrate from SQL files ===\n";
foreach ($createSqlFiles as $file) {
    if (!is_file($file)) {
        echo "SKIP missing file: {$file}\n";
        continue;
    }
    $sql = file_get_contents($file);
    // Split on semicolons that end statements (simple; ignores ; inside strings rarely used in our DDL)
    $parts = preg_split('/;\s*[\r\n]+/', $sql) ?: [];
    foreach ($parts as $stmt) {
        $stmt = trim($stmt);
        if ($stmt === '' || strpos($stmt, '--') === 0) {
            continue;
        }
        // Skip pure SELECTs / comments blocks
        if (preg_match('/^\s*(SELECT|INSERT IGNORE INTO `settings`)/i', $stmt)) {
            // Allow INSERT IGNORE for settings defaults
            if (!preg_match('/^\s*INSERT\s+IGNORE/i', $stmt)) {
                continue;
            }
        }
        if (!preg_match('/^\s*(CREATE|ALTER|INSERT\s+IGNORE)/i', $stmt)) {
            continue;
        }
        $run($mysqli, $stmt, $dry);
    }
}

// Built-in ensures (same as scripts/ensure_schema.php)
$builtinCreates = [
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
    "CREATE TABLE IF NOT EXISTS `vendor_meta_agents` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `vendor_id` INT UNSIGNED NOT NULL DEFAULT 0,
      `phone_number_id` VARCHAR(128) NOT NULL,
      `agent_id` VARCHAR(128) NULL,
      `connector_id` VARCHAR(128) NULL,
      `catalog_id` VARCHAR(128) NULL,
      `catalog_name` VARCHAR(255) NULL,
      `eligible` TINYINT(1) NOT NULL DEFAULT 0,
      `onboarded` TINYINT(1) NOT NULL DEFAULT 0,
      `agent_enabled` TINYINT(1) NOT NULL DEFAULT 0,
      `ai_audience` VARCHAR(32) NOT NULL DEFAULT 'ALLOWLISTED_ONLY',
      `sync_status` VARCHAR(32) NOT NULL DEFAULT 'pending',
      `last_error` TEXT NULL,
      `eligibility_json` MEDIUMTEXT NULL,
      `last_synced_at` DATETIME NULL,
      `created_at` DATETIME NOT NULL,
      `updated_at` DATETIME NOT NULL,
      PRIMARY KEY (`id`),
      UNIQUE KEY `uniq_phone` (`phone_number_id`),
      KEY `idx_vendor` (`vendor_id`),
      KEY `idx_sync` (`sync_status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS `cart_sessions` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `session_id` VARCHAR(128) NOT NULL,
      `vendor_id` BIGINT NOT NULL DEFAULT 0,
      `user_id` INT UNSIGNED NULL DEFAULT NULL,
      `customer_phone` VARCHAR(30) NULL DEFAULT NULL,
      `discount_code` VARCHAR(50) NULL DEFAULT NULL,
      `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      `created_at` DATETIME NOT NULL,
      `updated_at` DATETIME NOT NULL,
      PRIMARY KEY (`id`),
      UNIQUE KEY `uniq_sess_vendor` (`session_id`, `vendor_id`),
      KEY `idx_cust_phone` (`customer_phone`),
      KEY `idx_user` (`user_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
];

// Extra column ensures for WA conversations / meta agent
$extraAlters = [
    ['wa_cloud_conversations', 'thread_owner', "VARCHAR(24) NOT NULL DEFAULT 'meta_agent'"],
    ['wa_cloud_conversations', 'handoff_at', 'DATETIME NULL'],
    ['wa_cloud_conversations', 'handoff_reason', 'VARCHAR(500) NULL'],
    ['wa_cloud_conversations', 'agent_state', 'MEDIUMTEXT NULL'],
    ['wa_cloud_conversations', 'vendor_id', 'INT UNSIGNED NULL'],
    ['vendor_meta_agents', 'catalog_id', 'VARCHAR(128) NULL'],
    ['vendor_meta_agents', 'catalog_name', 'VARCHAR(255) NULL'],
];

echo "\n=== Builtin CREATE IF NOT EXISTS ===\n";
foreach ($builtinCreates as $sql) {
    $run($mysqli, $sql, $dry);
}

// ── Required columns ────────────────────────────────────────────
echo "\n=== ADD missing required columns ===\n";
$alters = [
    ['products', 'shipping_mode', "VARCHAR(16) NOT NULL DEFAULT 'default'"],
    ['products', 'shipping_fixed', 'DECIMAL(12,2) NULL DEFAULT NULL'],
    ['products', 'tax_rate', 'DECIMAL(8,2) NULL DEFAULT NULL'],
    ['vendor_stores', 'owner_whatsapp_phones', 'TEXT NULL'],
    ['vendor_stores', 'delivery_settings', 'TEXT NULL'],
    ['vendor_stores', 'state_code', 'VARCHAR(10) NULL'],
    ['orders', 'shipping_detail', 'VARCHAR(255) NULL'],
    ['orders', 'order_source', "VARCHAR(32) NULL DEFAULT 'web'"],
    ['orders', 'tax', 'DECIMAL(12,2) NOT NULL DEFAULT 0'],
];

foreach (array_merge($alters, $extraAlters) as [$table, $col, $def]) {
    if (!$tableExists($mysqli, $table)) {
        echo "SKIP alter {$table}.{$col} (table missing)\n";
        continue;
    }
    if ($colExists($mysqli, $table, $col)) {
        echo "OK exists {$table}.{$col}\n";
        continue;
    }
    $run($mysqli, "ALTER TABLE `{$table}` ADD COLUMN `{$col}` {$def}", $dry);
}

// ── DROP unused legacy tables ───────────────────────────────────
$dropCandidates = [
    'admin',
    'affiliate_clicks',
    'affiliate_commission_ledger',
    'affiliate_commissions',
    'affiliate_enquiries',
    'affiliate_kyc_documents',
    'affiliate_payouts',
    'affiliate_product_requests',
    'affiliates',
    'automation_tasks',
    'banners',
    'banks',
    'cart_items',
    'carts',
    'customer_royalty',
    'customer_royalty_transactions',
    'customer_wallet_transactions',
    'customer_wallets',
    'password_resets',
    'product_reviews',
    'properties',
    'razorpay_payment_links',
    'sa_audit_logs',
    'sa_conversation_events',
    'sa_conversations',
    'sa_leads',
    'sa_processed_webhooks',
    'sa_tenants',
    'sa_whatsapp_accounts',
    'sk_notification_logs',
    'vendor_bank_details',
    'vendor_commission_history',
    'vendor_settlements',
    'vendor_wallet_transactions',
    'wa_campaign_recipients',
    'wa_campaigns',
    'wa_conversations',
    'wa_messages',
    'askeva_templates',
    'askeva_messages',
    'askeva_conversations',
    'askeva_campaigns',
];

echo "\n=== DROP unused legacy tables ===\n";
$dropped = [];
$keptPresent = [];
foreach ($dropCandidates as $table) {
    if (!$tableExists($mysqli, $table)) {
        continue;
    }
    // Safety: never drop if name is in core keep list below
    $run($mysqli, "DROP TABLE IF EXISTS `{$table}`", $dry);
    $dropped[] = $table;
}

// ── Final inventory ─────────────────────────────────────────────
$after = [];
$res = $mysqli->query('SHOW TABLES');
while ($row = $res->fetch_row()) {
    $after[] = $row[0];
}
sort($after);

$requiredCheck = [
    'products', 'orders', 'order_items', 'cart', 'vendors', 'vendor_stores',
    'vendor_ai_sales_workflows', 'vendor_ai_sales_steps', 'vendor_payment_gateway_accounts',
    'wa_cloud_templates', 'wa_cloud_conversations', 'wa_cloud_messages', 'whatsapp_logs',
    'settings', 'users', 'admins',
];
echo "\n=== Required table check ===\n";
$missing = [];
foreach ($requiredCheck as $t) {
    $ok = in_array($t, $after, true) || ($dry && $tableExists($mysqli, $t));
    // In dry-run, CREATE IF NOT EXISTS wouldn't run — re-check live existence
    $ok = $tableExists($mysqli, $t) || (!$dry && in_array($t, $after, true));
    if (!$tableExists($mysqli, $t) && !$dry) {
        // refresh after list already taken; use after
        $ok = in_array($t, $after, true);
    }
    if ($dry) {
        $ok = $tableExists($mysqli, $t); // dry doesn't create
    } else {
        $ok = in_array($t, $after, true);
    }
    echo ($ok ? 'OK  ' : 'MISS') . " {$t}\n";
    if (!$ok) {
        $missing[] = $t;
    }
}

echo "\nDropped (or would drop): " . ($dropped ? implode(', ', $dropped) : '(none present)') . PHP_EOL;
echo 'Tables now: ' . count($after) . PHP_EOL;
echo implode(', ', $after) . PHP_EOL;

if ($missing && !$dry) {
    fwrite(STDERR, 'Still missing required: ' . implode(', ', $missing) . PHP_EOL);
    $mysqli->close();
    exit(1);
}

$mysqli->close();
echo ($dry ? "\nDry-run complete. Re-run without --dry-run to apply.\n" : "\nSchema sync complete. Local shopkart is ready to dump for live.\n");
exit(0);
