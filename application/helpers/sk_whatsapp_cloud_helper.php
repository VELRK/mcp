<?php
defined('BASEPATH') OR exit('No direct script access allowed');

function sk_wa_cloud_ensure_schema(): void {
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $CI =& get_instance();
    if (!$CI || (!isset($CI->db) && !isset($CI->load))) {
        return;
    }
    if (!isset($CI->db)) {
        $CI->load->database();
    }

    try {
        sk_wa_cloud_ensure_schema_inner($CI);
    } catch (Throwable $e) {
        log_message('error', 'sk_wa_cloud_ensure_schema: '.$e->getMessage());
    }
}

function sk_wa_cloud_ensure_schema_inner($CI): void {
    if (!$CI->db->table_exists('wa_cloud_templates')) {
        $CI->db->query("CREATE TABLE `wa_cloud_templates` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `vendor_id` INT UNSIGNED NOT NULL DEFAULT 0,
            `name` VARCHAR(512) NOT NULL,
            `language` VARCHAR(16) NOT NULL DEFAULT 'en',
            `category` VARCHAR(32) NOT NULL DEFAULT 'UTILITY',
            `kind` VARCHAR(16) NOT NULL DEFAULT 'text',
            `body_text` TEXT NULL,
            `header_text` VARCHAR(60) NULL,
            `footer_text` VARCHAR(60) NULL,
            `media_url` VARCHAR(512) NULL,
            `media_handle` VARCHAR(255) NULL,
            `meta_id` VARCHAR(64) NULL,
            `status` VARCHAR(32) NOT NULL DEFAULT 'DRAFT',
            `meta_payload` MEDIUMTEXT NULL,
            `variable_map` TEXT NULL,
            `created_at` DATETIME NOT NULL,
            `updated_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_wa_tpl_vendor` (`vendor_id`),
            UNIQUE KEY `uniq_vendor_name_lang` (`vendor_id`, `name`(140), `language`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    if ($CI->db->table_exists('wa_cloud_templates') && !$CI->db->field_exists('variable_map', 'wa_cloud_templates')) {
        $CI->db->query("ALTER TABLE `wa_cloud_templates` ADD COLUMN `variable_map` TEXT NULL AFTER `meta_payload`");
    }
    if ($CI->db->table_exists('wa_cloud_templates') && !$CI->db->field_exists('buttons_json', 'wa_cloud_templates')) {
        $CI->db->query("ALTER TABLE `wa_cloud_templates` ADD COLUMN `buttons_json` TEXT NULL AFTER `variable_map`");
    }
    if ($CI->db->table_exists('wa_cloud_templates') && !$CI->db->field_exists('vendor_id', 'wa_cloud_templates')) {
        $CI->db->query("ALTER TABLE `wa_cloud_templates` ADD COLUMN `vendor_id` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `id`, ADD KEY `idx_wa_tpl_vendor` (`vendor_id`)");
        // Prefer per-vendor uniqueness; drop legacy name+lang unique if present.
        $idx = $CI->db->query("SHOW INDEX FROM `wa_cloud_templates` WHERE Key_name = 'uniq_name_lang'")->result_array();
        if (!empty($idx)) {
            $CI->db->query("ALTER TABLE `wa_cloud_templates` DROP INDEX `uniq_name_lang`");
        }
        $idx2 = $CI->db->query("SHOW INDEX FROM `wa_cloud_templates` WHERE Key_name = 'uniq_vendor_name_lang'")->result_array();
        if (empty($idx2)) {
            $CI->db->query("ALTER TABLE `wa_cloud_templates` ADD UNIQUE KEY `uniq_vendor_name_lang` (`vendor_id`, `name`(140), `language`)");
        }
    }
    if ($CI->db->table_exists('wa_cloud_templates') && !$CI->db->field_exists('event_key', 'wa_cloud_templates')) {
        $CI->db->query("ALTER TABLE `wa_cloud_templates` ADD COLUMN `event_key` VARCHAR(40) NULL, ADD KEY `idx_wa_tpl_event` (`vendor_id`, `event_key`)");
    }

    if (!$CI->db->table_exists('wa_cloud_campaigns')) {
        $CI->db->query("CREATE TABLE `wa_cloud_campaigns` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `name` VARCHAR(190) NOT NULL,
            `template_id` INT UNSIGNED NOT NULL,
            `status` VARCHAR(24) NOT NULL DEFAULT 'draft',
            `total` INT UNSIGNED NOT NULL DEFAULT 0,
            `queued` INT UNSIGNED NOT NULL DEFAULT 0,
            `sent` INT UNSIGNED NOT NULL DEFAULT 0,
            `delivered` INT UNSIGNED NOT NULL DEFAULT 0,
            `read_count` INT UNSIGNED NOT NULL DEFAULT 0,
            `failed` INT UNSIGNED NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL,
            `updated_at` DATETIME NOT NULL,
            `started_at` DATETIME NULL,
            `finished_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            KEY `idx_tpl` (`template_id`),
            KEY `idx_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    if ($CI->db->table_exists('wa_cloud_campaigns') && !$CI->db->field_exists('vendor_id', 'wa_cloud_campaigns')) {
        $CI->db->query("ALTER TABLE `wa_cloud_campaigns` ADD COLUMN `vendor_id` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `id`, ADD KEY `idx_wa_camp_vendor` (`vendor_id`)");
    }
    if ($CI->db->table_exists('wa_cloud_campaigns') && !$CI->db->field_exists('media_url', 'wa_cloud_campaigns')) {
        $CI->db->query("ALTER TABLE `wa_cloud_campaigns` ADD COLUMN `media_url` VARCHAR(512) NULL AFTER `template_id`");
    }
    if ($CI->db->table_exists('wa_cloud_campaigns') && !$CI->db->field_exists('media_id', 'wa_cloud_campaigns')) {
        $CI->db->query("ALTER TABLE `wa_cloud_campaigns` ADD COLUMN `media_id` VARCHAR(128) NULL AFTER `media_url`");
    }
    if ($CI->db->table_exists('wa_cloud_campaigns') && !$CI->db->field_exists('var_overrides', 'wa_cloud_campaigns')) {
        $CI->db->query("ALTER TABLE `wa_cloud_campaigns` ADD COLUMN `var_overrides` TEXT NULL AFTER `media_id`");
    }
    if ($CI->db->table_exists('wa_cloud_campaign_recipients') && !$CI->db->field_exists('media_url', 'wa_cloud_campaign_recipients')) {
        $CI->db->query("ALTER TABLE `wa_cloud_campaign_recipients` ADD COLUMN `media_url` VARCHAR(512) NULL AFTER `variables_json`");
    }

    if (!$CI->db->table_exists('wa_cloud_campaign_recipients')) {
        $CI->db->query("CREATE TABLE `wa_cloud_campaign_recipients` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `campaign_id` INT UNSIGNED NOT NULL,
            `user_id` INT UNSIGNED NULL,
            `phone` VARCHAR(32) NOT NULL,
            `name` VARCHAR(160) NULL,
            `status` VARCHAR(24) NOT NULL DEFAULT 'queued',
            `wamid` VARCHAR(128) NULL,
            `error_text` VARCHAR(500) NULL,
            `variables_json` TEXT NULL,
            `sent_at` DATETIME NULL,
            `updated_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_camp_status` (`campaign_id`, `status`),
            KEY `idx_wamid` (`wamid`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    if (!$CI->db->table_exists('wa_cloud_conversations')) {
        $CI->db->query("CREATE TABLE `wa_cloud_conversations` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `vendor_id` INT UNSIGNED NULL,
            `phone_number_id` VARCHAR(128) NULL,
            `phone` VARCHAR(32) NOT NULL,
            `name` VARCHAR(160) NULL,
            `last_message` VARCHAR(500) NULL,
            `last_direction` VARCHAR(16) NULL,
            `last_at` DATETIME NULL,
            `unread` INT UNSIGNED NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL,
            `updated_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_phone_pnid` (`phone`, `phone_number_id`),
            KEY `idx_vendor_phone` (`vendor_id`, `phone_number_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    if ($CI->db->table_exists('wa_cloud_conversations') && !$CI->db->field_exists('vendor_id', 'wa_cloud_conversations')) {
        $CI->db->query("ALTER TABLE `wa_cloud_conversations` ADD COLUMN `vendor_id` INT UNSIGNED NULL AFTER `id`");
    }
    if ($CI->db->table_exists('wa_cloud_conversations') && !$CI->db->field_exists('phone_number_id', 'wa_cloud_conversations')) {
        $CI->db->query("ALTER TABLE `wa_cloud_conversations` ADD COLUMN `phone_number_id` VARCHAR(128) NULL AFTER `vendor_id`");
    }
    // Conversations are per business number (phone_number_id), not globally unique by customer phone.
    if ($CI->db->table_exists('wa_cloud_conversations')) {
        $uniqPhone = $CI->db->query("SHOW INDEX FROM `wa_cloud_conversations` WHERE Key_name = 'uniq_phone'")->result_array();
        if ($uniqPhone) {
            $CI->db->query("ALTER TABLE `wa_cloud_conversations` DROP INDEX `uniq_phone`");
        }
        $tenantIdx = $CI->db->query("SHOW INDEX FROM `wa_cloud_conversations` WHERE Key_name = 'idx_phone_pnid'")->result_array();
        if (!$tenantIdx) {
            $CI->db->query("ALTER TABLE `wa_cloud_conversations` ADD KEY `idx_phone_pnid` (`phone`, `phone_number_id`)");
        }
    }

    if (!$CI->db->table_exists('wa_cloud_messages')) {
        $CI->db->query("CREATE TABLE `wa_cloud_messages` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `conversation_id` INT UNSIGNED NOT NULL,
            `vendor_id` INT UNSIGNED NULL,
            `phone_number_id` VARCHAR(128) NULL,
            `wamid` VARCHAR(128) NULL,
            `direction` VARCHAR(8) NOT NULL,
            `type` VARCHAR(16) NOT NULL DEFAULT 'text',
            `body` MEDIUMTEXT NULL,
            `media_url` VARCHAR(512) NULL,
            `media_id` VARCHAR(128) NULL,
            `template_name` VARCHAR(512) NULL,
            `status` VARCHAR(24) NOT NULL DEFAULT 'queued',
            `error_text` VARCHAR(500) NULL,
            `raw_json` MEDIUMTEXT NULL,
            `created_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_conv` (`conversation_id`, `id`),
            KEY `idx_wamid` (`wamid`),
            KEY `idx_vendor_phone` (`vendor_id`, `phone_number_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    if ($CI->db->table_exists('wa_cloud_messages') && !$CI->db->field_exists('vendor_id', 'wa_cloud_messages')) {
        $CI->db->query("ALTER TABLE `wa_cloud_messages` ADD COLUMN `vendor_id` INT UNSIGNED NULL AFTER `conversation_id`");
    }
    if ($CI->db->table_exists('wa_cloud_messages') && !$CI->db->field_exists('phone_number_id', 'wa_cloud_messages')) {
        $CI->db->query("ALTER TABLE `wa_cloud_messages` ADD COLUMN `phone_number_id` VARCHAR(128) NULL AFTER `vendor_id`");
    }
    if (isset($CI->db) && method_exists($CI->db, 'db_set_charset')) {
        $CI->db->db_set_charset('utf8mb4');
    }

    $defaults = [
        'wa_cloud_enabled'         => '0',
        'wa_cloud_access_token'    => '',
        'wa_cloud_phone_number_id' => '',
        'wa_cloud_waba_id'         => '',
        'wa_cloud_app_secret'      => '',
        'wa_cloud_app_id'          => '',
        'wa_cloud_config_id'       => '',
        'wa_cloud_refresh_token'   => '',
        'wa_cloud_token_expires'   => '',
        'wa_cloud_fb_user_id'      => '',
        'wa_cloud_business_id'     => '',
        'wa_cloud_display_phone'   => '',
        'wa_cloud_verify_token'    => '',
        'wa_cloud_api_version'     => 'v21.0',
        'wa_mcp_enabled'           => '0',
        'wa_mcp_url'               => '',
        'wa_mcp_token'             => '',
        'wa_mcp_timeout'           => '12',
        'wa_ai_enabled'            => '0',
        'wa_ai_provider'           => 'openai',
        'wa_ai_openai_key'         => '',
        'wa_ai_openai_model'       => 'gpt-4.1-mini',
        'wa_ai_gemini_key'         => '',
        'wa_ai_gemini_model'       => 'gemini-3.8-flash',
    ];
    $hasGroup = $CI->db->field_exists('group', 'settings');
    foreach ($defaults as $key => $value) {
        if ($CI->db->get_where('settings', ['key' => $key], 1)->row_array()) {
            continue;
        }
        $row = ['key' => $key, 'value' => (string)$value];
        if ($hasGroup) {
            $row['group'] = 'whatsapp';
        }
        $CI->db->insert('settings', $row);
    }
    // Do not overwrite admin-configured verify token / app IDs with hardcoded secrets.
}

function sk_wa_cloud_resolve_vendor_from_phone(string $phoneNumberId, ?array $settings = null): ?array {
    $phoneNumberId = trim((string)$phoneNumberId);
    if ($phoneNumberId === '') {
        return null;
    }
    $CI =& get_instance();
    if (!isset($CI->Sk_Vendor_whatsapp_account_model)) {
        $CI->load->model('Sk_Vendor_whatsapp_account_model');
    }
    // Prefer active; fall back to pending/inactive so webhook history still lands on the tenant.
    $account = $CI->Sk_Vendor_whatsapp_account_model->get_by_phone($phoneNumberId, true);
    if (!$account || empty($account['vendor_id'])) {
        return null;
    }
    return [
        'vendor_id' => (int)$account['vendor_id'],
        'phone_number_id' => $account['phone_number_id'],
        'waba_id' => $account['waba_id'],
        'display_phone' => $account['display_phone'],
        'access_token' => $account['access_token'],
        'status' => (string)($account['status'] ?? ''),
    ];
}

/**
 * Platform Meta app setting: nonempty DB, else .env, else default.
 * Empty DB strings must not block WA_CLOUD_* from .env.
 */
function sk_wa_cloud_setting(array $settings, string $dbKey, string $envKey, string $default = ''): string {
    $fromDb = trim((string)($settings[$dbKey] ?? ''));
    if ($fromDb !== '') {
        return $fromDb;
    }
    if (function_exists('sk_env')) {
        $fromEnv = trim(sk_env($envKey, ''));
    } else {
        $raw = getenv($envKey);
        $fromEnv = ($raw === false || $raw === null) ? '' : trim((string)$raw);
    }
    if ($fromEnv !== '') {
        return $fromEnv;
    }
    return $default;
}

function sk_wa_cloud_config(?array $settings = null, ?int $vendorId = null): array {
    sk_wa_cloud_ensure_schema();
    $CI =& get_instance();
    if ($settings === null) {
        $CI->load->model('Sk_Admin_model');
        $settings = $CI->Sk_Admin_model->get_settings();
    }

    if ($vendorId === null || $vendorId < 1) {
        $vendorId = (int)($settings['vendor_id'] ?? 0);
    }
    if ($vendorId < 1 && isset($CI->session) && method_exists($CI->session, 'userdata')) {
        $vendorId = (int)($CI->session->userdata('sk_vendor_id') ?? 0);
    }
    if ($vendorId < 1 && isset($CI->session) && method_exists($CI->session, 'userdata')) {
        $vendorId = (int)($CI->session->userdata('wa_ops_vendor_id') ?? 0);
    }
    if ($vendorId < 1 && isset($CI->session) && method_exists($CI->session, 'userdata')) {
        $adminId = (int)($CI->session->userdata('sk_admin_id') ?? 0);
        if ($adminId > 0 && $CI->db->field_exists('vendor_id', 'admins')) {
            $admin = $CI->db->select('vendor_id')->where('id', $adminId)->get('admins')->row_array();
            $vendorId = (int)($admin['vendor_id'] ?? 0);
        }
    }

    $account = null;
    $phoneHint = trim((string)($settings['_wa_phone_number_id'] ?? ''));
    $hintIsActive = false;
    if ($phoneHint !== '') {
        $CI->load->model('Sk_Vendor_whatsapp_account_model');
        $byPhone = $CI->Sk_Vendor_whatsapp_account_model->get_by_phone($phoneHint);
        if ($byPhone) {
            $account = $byPhone;
            $hintIsActive = true;
            if ($vendorId < 1 && !empty($byPhone['vendor_id'])) {
                $vendorId = (int)$byPhone['vendor_id'];
            }
        }
    }
    // $CI->load is a property, not a method. method_exists() skips this and
    // the page reports "no active number" even when the vendor row exists.
    if (!$account && $vendorId > 0) {
        $CI->load->model('Sk_Vendor_whatsapp_account_model');
        $account = $CI->Sk_Vendor_whatsapp_account_model->resolve_for_vendor($vendorId);
    }

    $envEnabledRaw = function_exists('sk_env') ? sk_env('WA_CLOUD_ENABLED', '') : trim((string)(getenv('WA_CLOUD_ENABLED') ?: ''));
    if ($envEnabledRaw !== '') {
        $enabled = filter_var($envEnabledRaw, FILTER_VALIDATE_BOOLEAN);
    } else {
        $enabled = !empty($settings['wa_cloud_enabled']) && $settings['wa_cloud_enabled'] !== '0';
    }
    $version = sk_wa_cloud_setting($settings, 'wa_cloud_api_version', 'WA_CLOUD_API_VERSION', 'v21.0') ?: 'v21.0';
    if ($version[0] !== 'v') {
        $version = 'v' . $version;
    }

    // Prefer vendor / webhook-resolved account; global settings only as fallback after Meta OAuth.
    // Use nonempty() so empty-string vendor fields do not block global token/phone/WABA.
    $phoneNumberId = trim((string)(
        (isset($account['phone_number_id']) && trim((string)$account['phone_number_id']) !== ''
            ? $account['phone_number_id']
            : null)
        ?? $settings['wa_cloud_phone_number_id']
        ?? getenv('WA_CLOUD_PHONE_NUMBER_ID')
        ?: ''
    ));
    // A chat can still store the previous Phone Number ID after the shop reconnects.
    // Meta then rejects every send with (#100) because that old object is gone.
    $phoneNumberId = sk_wa_cloud_pick_send_phone_id($phoneHint, $hintIsActive, $phoneNumberId);
    $wabaId = trim((string)(
        (isset($account['waba_id']) && trim((string)$account['waba_id']) !== ''
            ? $account['waba_id']
            : null)
        ?? $settings['wa_cloud_waba_id']
        ?? getenv('WA_CLOUD_WABA_ID')
        ?: ''
    ));
    $accessToken = trim((string)(
        (isset($account['access_token']) && trim((string)$account['access_token']) !== ''
            ? $account['access_token']
            : null)
        ?? ((isset($account['refresh_token']) && trim((string)$account['refresh_token']) !== '')
            ? $account['refresh_token']
            : null)
        ?? $settings['wa_cloud_access_token']
        ?? getenv('WA_CLOUD_ACCESS_TOKEN')
        ?: ''
    ));
    $displayPhone = trim((string)(
        (isset($account['display_phone']) && trim((string)$account['display_phone']) !== ''
            ? $account['display_phone']
            : null)
        ?? $settings['wa_cloud_display_phone']
        ?? getenv('WA_CLOUD_DISPLAY_PHONE')
        ?: ''
    ));
    $businessId = trim((string)(
        (isset($account['business_id']) && trim((string)$account['business_id']) !== ''
            ? $account['business_id']
            : null)
        ?? $settings['wa_cloud_business_id']
        ?? getenv('WA_CLOUD_BUSINESS_ID')
        ?: ''
    ));

    // Auto-enable when we have usable credentials (Embedded Signup / vendor account).
    if (!$enabled && $accessToken !== '' && $phoneNumberId !== '') {
        $enabled = true;
    }

    return [
        'enabled'         => $enabled,
        'access_token'    => $accessToken,
        'phone_number_id' => $phoneNumberId,
        'waba_id'         => $wabaId,
        'app_secret'      => sk_wa_cloud_setting($settings, 'wa_cloud_app_secret', 'WA_CLOUD_APP_SECRET'),
        'app_id'          => sk_wa_cloud_setting($settings, 'wa_cloud_app_id', 'WA_CLOUD_APP_ID'),
        'config_id'       => sk_wa_cloud_setting($settings, 'wa_cloud_config_id', 'WA_CLOUD_CONFIG_ID', '1661379532355089'),
        'refresh_token'   => sk_wa_cloud_setting($settings, 'wa_cloud_refresh_token', 'WA_CLOUD_REFRESH_TOKEN'),
        'token_expires'   => sk_wa_cloud_setting($settings, 'wa_cloud_token_expires', 'WA_CLOUD_TOKEN_EXPIRES'),
        'fb_user_id'      => sk_wa_cloud_setting($settings, 'wa_cloud_fb_user_id', 'WA_CLOUD_FB_USER_ID'),
        'business_id'     => $businessId,
        'display_phone'   => $displayPhone,
        'verify_token'    => sk_wa_cloud_setting($settings, 'wa_cloud_verify_token', 'WA_CLOUD_VERIFY_TOKEN'),
        'api_version'     => $version,
        'graph_base'      => 'https://graph.facebook.com/' . $version,
        'vendor_id'       => $vendorId,
        'has_vendor_account' => is_array($account) && !empty($account['id']),
        'from_env'        => [
            'app_id'     => sk_wa_cloud_setting([], 'wa_cloud_app_id', 'WA_CLOUD_APP_ID') !== '',
            'app_secret' => sk_wa_cloud_setting([], 'wa_cloud_app_secret', 'WA_CLOUD_APP_SECRET') !== '',
            'config_id'  => sk_wa_cloud_setting([], 'wa_cloud_config_id', 'WA_CLOUD_CONFIG_ID') !== '',
            'api_version'=> sk_wa_cloud_setting([], 'wa_cloud_api_version', 'WA_CLOUD_API_VERSION') !== '',
        ],
    ];
}

/**
 * Prefer the chat's Phone Number ID only while that number is still active.
 * Otherwise send from the shop's current connected number.
 */
function sk_wa_cloud_pick_send_phone_id(string $hint, bool $hintIsActive, string $resolvedActiveId): string
{
    $hint = trim($hint);
    $resolvedActiveId = trim($resolvedActiveId);
    if ($hint !== '' && $hintIsActive) {
        return $hint;
    }
    if ($resolvedActiveId !== '') {
        return $resolvedActiveId;
    }
    return $hint;
}

function sk_wa_cloud_is_ready(?array $settings = null, ?int $vendorId = null): bool {
    $cfg = sk_wa_cloud_config($settings, $vendorId);
    // Token + phone are enough; enabled is auto-set when credentials exist.
    return $cfg['access_token'] !== '' && $cfg['phone_number_id'] !== '';
}

/**
 * Human-readable reason when Cloud API is not ready for a vendor/ops scope.
 */
function sk_wa_cloud_not_ready_reason(?array $settings = null, ?int $vendorId = null): string {
    $cfg = sk_wa_cloud_config($settings, $vendorId);
    $vid = (int)($vendorId ?? $cfg['vendor_id'] ?? 0);
    if ($vid < 1) {
        return 'Pick a WhatsApp number first (open Templates from WA Numbers / Embed Login with ?vendor_id=).';
    }
    if (empty($cfg['has_vendor_account'])) {
        return 'No active WhatsApp number for vendor #' . $vid . '. Run Embed Login on that vendor.';
    }
    if ($cfg['access_token'] === '') {
        return 'Access token missing for vendor #' . $vid . '. Run Embed Login again to store the Meta token.';
    }
    if ($cfg['phone_number_id'] === '') {
        return 'Phone Number ID missing for vendor #' . $vid . '. Complete Embedded Signup, then try again.';
    }
    if ($cfg['waba_id'] === '') {
        return 'WABA ID missing for vendor #' . $vid . '. Run Embed Login again.';
    }
    return 'Connect Meta Cloud API for this number first.';
}

function sk_wa_cloud_normalize_phone(string $phone): string {
    $digits = preg_replace('/\D+/', '', $phone);
    if ($digits === null || $digits === '') {
        return '';
    }
    if (strpos($digits, '0091') === 0) {
        $digits = substr($digits, 2);
    }
    if (strlen($digits) === 10 && preg_match('/^[6-9]\d{9}$/', $digits)) {
        return '91' . $digits;
    }
    if (strlen($digits) === 11 && $digits[0] === '0' && preg_match('/^0[6-9]\d{9}$/', $digits)) {
        return '91' . substr($digits, 1);
    }
    return $digits;
}

function sk_wa_cloud_upload_dir(): string {
    $dir = FCPATH . 'assets/uploads/whatsapp/';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir;
}

function sk_wa_cloud_public_url(string $filename): string {
    return base_url('assets/uploads/whatsapp/' . ltrim($filename, '/'));
}

/**
 * Download a Cloud API media id and store a public file URL.
 * Graph media links expire and require the access token, so the inbox cannot use them directly.
 */
function sk_wa_cloud_cache_media(string $mediaId, string $accessToken, string $graphBase = ''): string {
    $mediaId = trim($mediaId);
    $accessToken = trim($accessToken);
    if ($mediaId === '' || $accessToken === '' || !ctype_digit($mediaId)) {
        return '';
    }
    if ($graphBase === '') {
        $graphBase = 'https://graph.facebook.com/v21.0';
    }
    $meta = sk_wa_cloud_http_get(rtrim($graphBase, '/') . '/' . $mediaId, $accessToken);
    $fileUrl = trim((string)($meta['url'] ?? ''));
    if ($fileUrl === '') {
        return '';
    }
    $bin = sk_wa_cloud_http_get_raw($fileUrl, $accessToken);
    if ($bin === '') {
        return '';
    }
    $mime = strtolower(trim((string)($meta['mime_type'] ?? '')));
    $extMap = [
        'image/jpeg' => 'jpg', 'image/jpg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif',
        'video/mp4' => 'mp4', 'video/3gpp' => '3gp', 'video/quicktime' => 'mov',
        'audio/ogg' => 'ogg', 'audio/mpeg' => 'mp3', 'audio/mp4' => 'm4a', 'audio/aac' => 'aac', 'audio/amr' => 'amr',
        'application/pdf' => 'pdf', 'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'text/plain' => 'txt',
    ];
    $ext = $extMap[$mime] ?? 'bin';
    $name = 'in_' . $mediaId . '.' . $ext;
    $dest = sk_wa_cloud_upload_dir() . $name;
    if (@file_put_contents($dest, $bin) === false) {
        return '';
    }
    return sk_wa_cloud_public_url($name);
}

/** @return array<string,mixed> */
function sk_wa_cloud_http_get(string $url, string $accessToken): array {
    $raw = sk_wa_cloud_http_get_raw($url, $accessToken);
    $decoded = $raw !== '' ? json_decode($raw, true) : null;
    return is_array($decoded) ? $decoded : [];
}

function sk_wa_cloud_http_get_raw(string $url, string $accessToken): string {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $accessToken],
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 25,
    ]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if (!is_string($raw) || $code < 200 || $code >= 300) {
        return '';
    }
    return $raw;
}

/** Customer detail modules that can be mapped onto {{1}}, {{2}} template slots. */
function sk_wa_cloud_customer_modules(): array {
    return [
        'name'              => ['label' => 'Full name', 'group' => 'Customer'],
        'first_name'        => ['label' => 'First name', 'group' => 'Customer'],
        'last_name'         => ['label' => 'Last name', 'group' => 'Customer'],
        'email'             => ['label' => 'Email', 'group' => 'Customer'],
        'phone'             => ['label' => 'Phone', 'group' => 'Customer'],
        'company'           => ['label' => 'Company', 'group' => 'Address'],
        'address_line1'     => ['label' => 'Address line 1', 'group' => 'Address'],
        'address_line2'     => ['label' => 'Address line 2', 'group' => 'Address'],
        'city'              => ['label' => 'City', 'group' => 'Address'],
        'state'             => ['label' => 'State', 'group' => 'Address'],
        'pincode'           => ['label' => 'Postcode', 'group' => 'Address'],
        'country'           => ['label' => 'Country', 'group' => 'Address'],
        'full_address'      => ['label' => 'Full address', 'group' => 'Address'],
        'last_order_number' => ['label' => 'Last order no.', 'group' => 'Orders'],
        'last_order_total'  => ['label' => 'Last order total', 'group' => 'Orders'],
        'last_order_status' => ['label' => 'Last order status', 'group' => 'Orders'],
        'order_number'      => ['label' => 'This order no.', 'group' => 'Orders'],
        'order_status'      => ['label' => 'This order status', 'group' => 'Orders'],
        'order_total'       => ['label' => 'This order total', 'group' => 'Orders'],
        'shop_name'         => ['label' => 'This shop name', 'group' => 'Store'],
        'site_name'         => ['label' => 'Store name', 'group' => 'Store'],
        'client_name'       => ['label' => 'Client name', 'group' => 'Report'],
        'start_date'        => ['label' => 'Start date', 'group' => 'Report'],
        'end_date'          => ['label' => 'End date', 'group' => 'Report'],
        'report_title'      => ['label' => 'Report title', 'group' => 'Report'],
        'custom_1'          => ['label' => 'Custom field 1', 'group' => 'Report'],
        'custom_2'          => ['label' => 'Custom field 2', 'group' => 'Report'],
    ];
}

/**
 * Convert named body tokens {{client_name}} into Meta {{1}}, {{2}} and build variable_map.
 * Keeps existing numeric placeholders; named tokens get the next free indexes.
 *
 * @param array<string,string> $existingMap
 * @return array{body:string,map:array<string,string>}
 */
function sk_wa_cloud_normalize_named_body(string $body, array $existingMap = []): array {
    $modules = sk_wa_cloud_customer_modules();
    $map = sk_wa_cloud_decode_variable_map($existingMap);
    $usedFields = array_values($map);
    $next = 1;
    if ($map) {
        $next = max(array_map('intval', array_keys($map))) + 1;
    }
    $indexes = sk_wa_cloud_placeholder_indexes($body);
    if ($indexes) {
        $next = max($next, max($indexes) + 1);
    }

    $body = preg_replace_callback('/\{\{\s*([a-zA-Z_][a-zA-Z0-9_]*)\s*\}\}/', static function ($m) use (&$map, &$next, &$usedFields, $modules) {
        $field = strtolower($m[1]);
        if (!isset($modules[$field])) {
            return $m[0];
        }
        foreach ($map as $idx => $mapped) {
            if ($mapped === $field) {
                return '{{' . $idx . '}}';
            }
        }
        $idx = (string)$next;
        $map[$idx] = $field;
        $usedFields[] = $field;
        $next++;
        return '{{' . $idx . '}}';
    }, $body);

    return ['body' => (string)$body, 'map' => $map];
}

function sk_wa_cloud_decode_variable_map($raw): array {
    if (is_array($raw)) {
        return $raw;
    }
    $decoded = json_decode((string)$raw, true);
    if (!is_array($decoded)) {
        return [];
    }
    $out = [];
    foreach ($decoded as $k => $v) {
        $idx = (string)(int)$k;
        if ($idx === '0' && (string)$k !== '0') {
            continue;
        }
        $field = preg_replace('/[^a-z0-9_]/', '', strtolower(trim((string)$v)));
        if ($field !== '') {
            $out[$idx] = $field;
        }
    }
    return $out;
}

/**
 * Decode and sanitize template buttons JSON into Meta-compatible format.
 * Supports QUICK_REPLY, URL, PHONE_NUMBER, COPY_CODE, and FLOW (max 3 buttons; Meta mix rules apply).
 *
 * @param mixed $raw
 * @return array<int,array<string,mixed>>
 */
function sk_wa_cloud_decode_buttons($raw): array {
    $items = is_array($raw) ? $raw : json_decode((string)$raw, true);
    if (!is_array($items)) {
        return [];
    }
    $out = [];
    $hasCopy = false;
    $hasFlow = false;
    $quickCount = 0;
    $ctaCount = 0;
    foreach ($items as $btn) {
        if (!is_array($btn)) {
            continue;
        }
        $type = strtoupper(trim((string)($btn['type'] ?? '')));
        $text = trim(strip_tags((string)($btn['text'] ?? '')));
        if ($type !== 'COPY_CODE' && $text === '') {
            continue;
        }
        if (function_exists('mb_substr')) {
            $text = mb_substr($text, 0, 25);
        } else {
            $text = substr($text, 0, 25);
        }
        if ($type === 'QUICK_REPLY') {
            if ($quickCount >= 3 || $ctaCount > 0) {
                continue;
            }
            $out[] = ['type' => 'QUICK_REPLY', 'text' => $text];
            $quickCount++;
        } elseif ($type === 'URL') {
            if ($quickCount > 0 || $ctaCount >= 2) {
                continue;
            }
            $url = trim((string)($btn['url'] ?? ''));
            if (preg_match('#^https?://#i', $url)) {
                $out[] = ['type' => 'URL', 'text' => $text, 'url' => substr($url, 0, 2000)];
                $ctaCount++;
            }
        } elseif ($type === 'PHONE_NUMBER') {
            if ($quickCount > 0 || $ctaCount >= 2) {
                continue;
            }
            $phone = preg_replace('/[^+\d]/', '', (string)($btn['phone_number'] ?? ''));
            if (strlen(preg_replace('/\D/', '', $phone)) >= 7) {
                $out[] = ['type' => 'PHONE_NUMBER', 'text' => $text, 'phone_number' => substr($phone, 0, 20)];
                $ctaCount++;
            }
        } elseif ($type === 'COPY_CODE') {
            if ($hasCopy || $quickCount > 0) {
                continue;
            }
            $code = trim((string)($btn['example'] ?? $btn['coupon_code'] ?? $btn['code'] ?? ''));
            if ($code === '') {
                continue;
            }
            if (function_exists('mb_substr')) {
                $code = mb_substr($code, 0, 15);
            } else {
                $code = substr($code, 0, 15);
            }
            $out[] = [
                'type' => 'COPY_CODE',
                'text' => $text !== '' ? $text : 'Copy offer code',
                'example' => $code,
            ];
            $hasCopy = true;
            $ctaCount++;
        } elseif ($type === 'FLOW') {
            if ($hasFlow || $quickCount > 0) {
                continue;
            }
            $flowId = trim((string)($btn['flow_id'] ?? ''));
            $flowName = trim((string)($btn['flow_name'] ?? ''));
            if ($flowId === '' && $flowName === '') {
                continue;
            }
            $item = [
                'type' => 'FLOW',
                'text' => $text !== '' ? $text : 'Open',
            ];
            if ($flowId !== '') {
                $item['flow_id'] = $flowId;
            }
            if ($flowName !== '') {
                $item['flow_name'] = $flowName;
            }
            $flowAction = strtolower(trim((string)($btn['flow_action'] ?? '')));
            if (in_array($flowAction, ['data_exchange', 'navigate'], true)) {
                $item['flow_action'] = $flowAction;
            }
            $nav = trim((string)($btn['navigate_screen'] ?? $btn['flow_action_payload'] ?? ''));
            if ($nav !== '' && $flowAction !== 'data_exchange') {
                $item['navigate_screen'] = $nav;
            }
            $out[] = $item;
            $hasFlow = true;
            $ctaCount++;
        }
        if (count($out) >= 3) {
            break;
        }
    }
    return $out;
}

/**
 * Convert sanitized studio buttons into Meta Graph create_template button objects.
 *
 * @param array<int,array<string,mixed>> $buttons
 * @return list<array<string,mixed>>
 */
function sk_wa_cloud_meta_buttons_payload(array $buttons): array {
    $out = [];
    foreach ($buttons as $btn) {
        $type = strtoupper((string)($btn['type'] ?? ''));
        if ($type === 'QUICK_REPLY') {
            $out[] = ['type' => 'QUICK_REPLY', 'text' => (string)$btn['text']];
        } elseif ($type === 'URL') {
            $out[] = ['type' => 'URL', 'text' => (string)$btn['text'], 'url' => (string)$btn['url']];
        } elseif ($type === 'PHONE_NUMBER') {
            $out[] = ['type' => 'PHONE_NUMBER', 'text' => (string)$btn['text'], 'phone_number' => (string)$btn['phone_number']];
        } elseif ($type === 'COPY_CODE') {
            $out[] = ['type' => 'COPY_CODE', 'example' => (string)($btn['example'] ?? '')];
        } elseif ($type === 'FLOW') {
            $item = ['type' => 'FLOW', 'text' => (string)($btn['text'] ?? 'Open')];
            if (!empty($btn['flow_id'])) {
                $item['flow_id'] = (string)$btn['flow_id'];
            } elseif (!empty($btn['flow_name'])) {
                // Meta Graph API rejects flow_name whenever flow_id is supplied.
                $item['flow_name'] = (string)$btn['flow_name'];
            }
            $flowAction = strtolower(trim((string)($btn['flow_action'] ?? '')));
            if ($flowAction === '' && !empty($btn['flow_id']) && function_exists('get_instance')) {
                $CI =& get_instance();
                if ($CI && isset($CI->db) && $CI->db->table_exists('wa_flows')) {
                    $fRow = $CI->db->select('data_api_version, endpoint_uri')
                        ->where('meta_flow_id', (string)$btn['flow_id'])
                        ->limit(1)
                        ->get('wa_flows')
                        ->row_array();
                    if ($fRow && (trim((string)($fRow['data_api_version'] ?? '')) !== '' || trim((string)($fRow['endpoint_uri'] ?? '')) !== '')) {
                        $flowAction = 'data_exchange';
                    }
                }
            }
            if ($flowAction === 'data_exchange') {
                $item['flow_action'] = 'data_exchange';
            } else {
                if ($flowAction === 'navigate') {
                    $item['flow_action'] = 'navigate';
                }
                if (!empty($btn['navigate_screen'])) {
                    $item['navigate_screen'] = (string)$btn['navigate_screen'];
                }
            }
            $out[] = $item;
        }
    }
    return $out;
}

/**
 * Extract rejection / quality notes from a synced Meta template payload (no invented status).
 */
function sk_wa_cloud_template_rejection_reason($row): string {
    $payload = is_array($row) ? ($row['meta_payload'] ?? '') : $row;
    $data = is_array($payload) ? $payload : json_decode((string)$payload, true);
    if (!is_array($data)) {
        return '';
    }
    foreach (['rejected_reason', 'rejection_reason', 'reason'] as $k) {
        $v = trim((string)($data[$k] ?? ''));
        if ($v !== '' && strtoupper($v) !== 'NONE' && strtoupper($v) !== 'NULL') {
            return $v;
        }
    }
    if (!empty($data['quality_score']['score'])) {
        // Quality is informational — only show when rejected/failed status is present upstream.
    }
    $errs = $data['validation_errors'] ?? ($data['error'] ?? null);
    if (is_string($errs) && $errs !== '') {
        return $errs;
    }
    if (is_array($errs)) {
        $parts = [];
        foreach ($errs as $e) {
            if (is_string($e) && $e !== '') {
                $parts[] = $e;
            } elseif (is_array($e)) {
                $m = trim((string)($e['message'] ?? $e['error'] ?? ''));
                if ($m !== '') {
                    $parts[] = $m;
                }
            }
        }
        if ($parts) {
            return implode('; ', $parts);
        }
    }
    return '';
}

/**
 * Pre-submit Meta template validation (local rules aligned with Graph limits).
 *
 * @return list<string>
 */
function sk_wa_cloud_validate_template_draft(array $row): array {
    $errors = [];
    $name = trim((string)($row['name'] ?? ''));
    if ($name === '' || !preg_match('/^[a-z0-9_]+$/', $name)) {
        $errors[] = 'Template name must be lowercase letters, numbers, and underscores only.';
    }
    if (strlen($name) > 512) {
        $errors[] = 'Template name is too long.';
    }
    $category = strtoupper(trim((string)($row['category'] ?? '')));
    if (!in_array($category, ['MARKETING', 'UTILITY', 'AUTHENTICATION'], true)) {
        $errors[] = 'Category must be MARKETING, UTILITY, or AUTHENTICATION.';
    }
    $lang = trim((string)($row['language'] ?? ''));
    if ($lang === '') {
        $errors[] = 'Language is required.';
    }
    $body = (string)($row['body_text'] ?? '');
    if (trim($body) === '') {
        $errors[] = 'Body text is required.';
    }
    if (function_exists('mb_strlen') ? mb_strlen($body) > 1024 : strlen($body) > 1024) {
        $errors[] = 'Body text exceeds Meta 1024-character limit.';
    }
    $footer = (string)($row['footer_text'] ?? '');
    if ($footer !== '' && (function_exists('mb_strlen') ? mb_strlen($footer) > 60 : strlen($footer) > 60)) {
        $errors[] = 'Footer exceeds Meta 60-character limit.';
    }
    $header = (string)($row['header_text'] ?? '');
    if ($header !== '' && (function_exists('mb_strlen') ? mb_strlen($header) > 60 : strlen($header) > 60)) {
        $errors[] = 'Header text exceeds Meta 60-character limit.';
    }
    $indexes = sk_wa_cloud_placeholder_indexes($body . ' ' . $header);
    if ($indexes) {
        $samples = sk_wa_cloud_example_samples($body . ($header !== '' ? ' ' . $header : ''), $row['variable_map'] ?? '');
        if (count($samples) < count($indexes)) {
            $errors[] = 'Provide example values for every {{n}} variable before submitting to Meta.';
        }
    }
    $buttons = sk_wa_cloud_decode_buttons($row['buttons_json'] ?? '');
    if (count($buttons) > 3) {
        $errors[] = 'Meta allows at most 3 buttons.';
    }
    return $errors;
}

/** Sample values Meta requires when a template component contains {{n}}. */
function sk_wa_cloud_example_samples(string $text, $variableMap): array {
    $indexes = sk_wa_cloud_placeholder_indexes($text);
    if (!$indexes) {
        return [];
    }
    $map = sk_wa_cloud_decode_variable_map($variableMap);
    $known = [
        'name'              => 'Priya Sharma',
        'first_name'        => 'Priya',
        'last_name'         => 'Sharma',
        'email'             => 'priya@shop.test',
        'phone'             => '9876543210',
        'company'           => 'Shopkart',
        'address_line1'     => '12 Anna Salai',
        'address_line2'     => 'Flat 4',
        'city'              => 'Chennai',
        'state'             => 'Tamil Nadu',
        'pincode'           => '600002',
        'country'           => 'India',
        'full_address'      => '12 Anna Salai, Chennai 600002',
        'last_order_number' => 'SK1001',
        'last_order_total'  => '329',
        'last_order_status' => 'ready',
        'order_number'      => 'SK1001',
        'order_status'      => 'Confirmed',
        'order_total'       => '329',
        'shop_name'         => 'Shopkart',
        'site_name'         => 'Shopkart',
        'client_name'       => 'Priya Sharma',
        'start_date'        => '01 Nov 2026',
        'end_date'          => '07 Nov 2026',
        'report_title'      => 'Weekly SEO Performance Report',
        'custom_1'          => 'Sample custom 1',
        'custom_2'          => 'Sample custom 2',
    ];
    $max = max($indexes);
    $out = [];
    for ($i = 1; $i <= $max; $i++) {
        $field = (string)($map[(string)$i] ?? '');
        $out[] = $known[$field] ?? ('Sample ' . $i);
    }
    return $out;
}

/**
 * Ensure local image file matches a Meta-accepted MIME (converting WebP/GIF to JPEG via GD).
 *
 * @return array{path:string,mime:string,tmp:string}
 */
function sk_wa_cloud_prepare_image_upload(string $local, string $mime): array {
    $uploadMime = $mime !== '' ? $mime : (string)(@mime_content_type($local) ?: 'application/octet-stream');
    $tmpConvert = '';
    if (stripos($uploadMime, 'image/') === 0 && function_exists('getimagesize')) {
        $info = @getimagesize($local);
        $realMime = is_array($info) && !empty($info['mime']) ? strtolower((string)$info['mime']) : '';
        if ($realMime !== '') {
            $uploadMime = $realMime;
        }
        if ($uploadMime === 'image/webp' || $uploadMime === 'image/gif') {
            $im = null;
            if ($uploadMime === 'image/webp' && function_exists('imagecreatefromwebp')) {
                $im = @imagecreatefromwebp($local);
            } elseif ($uploadMime === 'image/gif' && function_exists('imagecreatefromgif')) {
                $im = @imagecreatefromgif($local);
            }
            if ($im) {
                $tmpConvert = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'wa_jpg_' . md5($local . microtime()) . '.jpg';
                if (@imagejpeg($im, $tmpConvert, 90) && is_file($tmpConvert) && filesize($tmpConvert) > 100) {
                    $local = $tmpConvert;
                    $uploadMime = 'image/jpeg';
                } else {
                    @unlink($tmpConvert);
                    $tmpConvert = '';
                }
                @imagedestroy($im);
            }
        }
    }
    return ['path' => $local, 'mime' => $uploadMime, 'tmp' => $tmpConvert];
}

/**
 * Upload a local header image or video and return Meta's template handle.
 *
 * @return array{ok:bool,handle:string,error:string}
 */
function sk_wa_cloud_template_header_handle(string $filePath, array $cfg): array {
    $fail = static function (string $error): array {
        return ['ok' => false, 'handle' => '', 'error' => $error];
    };
    if (!is_file($filePath)) {
        return $fail('Header file is missing on the server.');
    }
    $appId = trim((string)($cfg['app_id'] ?? ''));
    $token = trim((string)($cfg['access_token'] ?? ''));
    $graph = rtrim((string)($cfg['graph_base'] ?? 'https://graph.facebook.com/v21.0'), '/');
    if ($appId === '' || $token === '') {
        return $fail('Meta App ID or access token is missing, so the header file cannot be uploaded.');
    }
    $rawMime = (string)(@mime_content_type($filePath) ?: 'application/octet-stream');
    $prepared = sk_wa_cloud_prepare_image_upload($filePath, $rawMime);
    $uploadPath = $prepared['path'];
    $mime = $prepared['mime'];
    $tmpConvert = $prepared['tmp'];
    $fileName = $tmpConvert !== '' ? (pathinfo(basename($filePath), PATHINFO_FILENAME) . '.jpg') : basename($filePath);
    $sessionBody = json_encode([
        'file_name'   => $fileName,
        'file_length' => filesize($uploadPath),
        'file_type'   => $mime,
    ]);
    $ch = curl_init($graph . '/' . rawurlencode($appId) . '/uploads');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 60,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS     => $sessionBody,
    ]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $session = is_string($raw) ? json_decode($raw, true) : null;
    $sessionId = is_array($session) ? trim((string)($session['id'] ?? '')) : '';
    if ($sessionId === '') {
        if ($tmpConvert !== '' && is_file($tmpConvert)) {
            @unlink($tmpConvert);
        }
        $msg = is_array($session) ? (string)($session['error']['message'] ?? '') : '';
        return $fail($msg !== '' ? $msg : ('Header upload failed (HTTP ' . $code . ').'));
    }
    $bin = file_get_contents($uploadPath);
    if ($tmpConvert !== '' && is_file($tmpConvert)) {
        @unlink($tmpConvert);
    }
    if ($bin === false || $bin === '') {
        return $fail('Could not read the header file.');
    }
    $ch = curl_init($graph . '/' . $sessionId);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 90,
        CURLOPT_HTTPHEADER     => [
            'Authorization: OAuth ' . $token,
            'file_offset: 0',
            'Content-Type: ' . $mime,
        ],
        CURLOPT_POSTFIELDS     => $bin,
    ]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $uploaded = is_string($raw) ? json_decode($raw, true) : null;
    $handle = is_array($uploaded) ? trim((string)($uploaded['h'] ?? '')) : '';
    if ($handle === '') {
        $msg = is_array($uploaded) ? (string)($uploaded['error']['message'] ?? '') : '';
        return $fail($msg !== '' ? $msg : ('Header upload did not return a file handle (HTTP ' . $code . ').'));
    }
    return ['ok' => true, 'handle' => $handle, 'error' => ''];
}

function sk_wa_cloud_local_media_path(string $url): string {
    $path = (string)(parse_url($url, PHP_URL_PATH) ?: '');
    if (strpos($path, '..') !== false) {
        return '';
    }
    if (!preg_match('#/(assets/uploads/[A-Za-z0-9._/-]+)$#', $path, $m)) {
        return '';
    }
    $file = FCPATH . $m[1];
    return is_file($file) ? $file : '';
}

function sk_wa_cloud_placeholder_indexes(string $text): array {
    if (!preg_match_all('/\{\{\s*(\d+)\s*\}\}/', $text, $m)) {
        return [];
    }
    $nums = array_map('intval', $m[1]);
    $nums = array_values(array_unique(array_filter($nums, static function ($n) {
        return $n > 0;
    })));
    sort($nums, SORT_NUMERIC);
    return $nums;
}

function sk_wa_cloud_param_text(string $value): string {
    $value = trim(preg_replace('/\s+/', ' ', $value) ?? '');
    if ($value === '') {
        return '-';
    }
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, 1024);
    }
    return substr($value, 0, 1024);
}

function sk_wa_cloud_split_name(string $name): array {
    $name = trim(preg_replace('/\s+/', ' ', $name) ?? '');
    if ($name === '') {
        return ['', ''];
    }
    $parts = explode(' ', $name, 2);
    return [$parts[0], $parts[1] ?? ''];
}

function sk_wa_cloud_load_customer_context(?array $user, ?array $settings = null): array {
    $CI =& get_instance();
    if ($settings === null && isset($CI->Sk_Admin_model)) {
        $settings = $CI->Sk_Admin_model->get_settings();
    }
    $settings = is_array($settings) ? $settings : [];
    $user = is_array($user) ? $user : [];
    $userId = (int)($user['id'] ?? 0);
    $addr = [];
    if ($userId > 0 && $CI->db->table_exists('addresses')) {
        $addr = $CI->db->where('user_id', $userId)
            ->order_by('is_default', 'DESC')
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get('addresses')
            ->row_array() ?: [];
    }
    $order = [];
    if ($userId > 0 && $CI->db->table_exists('orders')) {
        $q = $CI->db->where('user_id', $userId);
        if ($CI->db->field_exists('status', 'orders')) {
            $q->where_not_in('status', ['abandoned', 'payment_attempt']);
        }
        $order = $q->order_by('created_at', 'DESC')->limit(1)->get('orders')->row_array() ?: [];
    }
    $name = trim((string)($user['name'] ?? ''));
    [$first, $last] = sk_wa_cloud_split_name($name);
    $line1 = trim((string)($addr['line1'] ?? ''));
    $line2 = trim((string)($addr['line2'] ?? ''));
    $city = trim((string)($addr['city'] ?? ''));
    $state = trim((string)($addr['state'] ?? ''));
    $pin = trim((string)($addr['pincode'] ?? ''));
    $country = trim((string)($addr['country'] ?? ''));
    $fullAddr = implode(', ', array_filter([$line1, $line2, $city, $state, $pin, $country]));
    $total = $order['total'] ?? $order['grand_total'] ?? '';
    $orderTotal = '';
    if ($total !== '' && $total !== null) {
        $CI->load->helper('sk_currency');
        $orderTotal = function_exists('sk_money') ? sk_money($total, $settings) : number_format((float)$total, 2);
    }
    return [
        'name'              => $name,
        'first_name'        => $first,
        'last_name'         => $last,
        'email'             => trim((string)($user['email'] ?? '')),
        'phone'             => trim((string)($user['phone'] ?? '')),
        'company'           => trim((string)($addr['company_name'] ?? $user['company_name'] ?? '')),
        'address_line1'     => $line1,
        'address_line2'     => $line2,
        'city'              => $city,
        'state'             => $state,
        'pincode'           => $pin,
        'country'           => $country,
        'full_address'      => $fullAddr,
        'last_order_number' => trim((string)($order['order_number'] ?? '')),
        'last_order_total'  => $orderTotal,
        'last_order_status' => trim((string)($order['status'] ?? '')),
        'order_number'      => trim((string)($order['order_number'] ?? '')),
        'order_status'      => trim((string)($order['status'] ?? '')),
        'order_total'       => $orderTotal,
        'shop_name'         => trim((string)($settings['site_name'] ?? $settings['company_legal_name'] ?? 'Talk AI Pilot')),
        'site_name'         => trim((string)($settings['site_name'] ?? $settings['company_legal_name'] ?? 'Talk AI Pilot')),
        'client_name'       => $name,
        'start_date'        => '',
        'end_date'          => '',
        'report_title'      => '',
        'custom_1'          => '',
        'custom_2'          => '',
    ];
}

function sk_wa_cloud_context_value(array $context, string $field): string {
    $val = trim((string)($context[$field] ?? ''));
    if ($val === '' && $field === 'client_name') {
        $val = trim((string)($context['name'] ?? ''));
    }
    return $val;
}

/**
 * Effective header media kind for a template (DB kind, or HEADER format from Meta payload).
 * Fixes sync bug where DOCUMENT headers were stored as kind=text → Meta #132012 on send.
 */
function sk_wa_cloud_template_kind(array $template): string {
    $kind = strtolower(trim((string)($template['kind'] ?? 'text')));
    if (in_array($kind, ['document', 'image', 'video'], true)) {
        return $kind;
    }
    $raw = $template['meta_payload'] ?? '';
    $remote = is_array($raw) ? $raw : json_decode((string)$raw, true);
    if (!is_array($remote)) {
        return $kind !== '' ? $kind : 'text';
    }
    foreach ((array)($remote['components'] ?? []) as $c) {
        if (!is_array($c)) {
            continue;
        }
        if (strtoupper((string)($c['type'] ?? '')) !== 'HEADER') {
            continue;
        }
        $fmt = strtoupper((string)($c['format'] ?? 'TEXT'));
        if ($fmt === 'DOCUMENT') {
            return 'document';
        }
        if ($fmt === 'IMAGE') {
            return 'image';
        }
        if ($fmt === 'VIDEO') {
            return 'video';
        }
    }
    return $kind !== '' ? $kind : 'text';
}

/**
 * Build Meta send components + resolved {{n}} values from the template map.
 *
 * @return array{components: array, resolved: array}
 */
function sk_wa_cloud_send_components(array $template, array $context): array {
    $map = sk_wa_cloud_decode_variable_map($template['variable_map'] ?? '');
    $indexes = sk_wa_cloud_placeholder_indexes((string)($template['body_text'] ?? ''));
    $max = $indexes ? max($indexes) : 0;
    $resolved = [];
    $params = [];
    for ($i = 1; $i <= $max; $i++) {
        $key = (string)$i;
        $field = (string)($map[$key] ?? '');
        $val = $field !== '' ? sk_wa_cloud_context_value($context, $field) : '';
        $val = sk_wa_cloud_param_text($val);
        $resolved[$key] = $val;
        $params[] = ['type' => 'text', 'text' => $val];
    }
    $components = [];
    $kind = sk_wa_cloud_template_kind($template);
    $documentId = trim((string)($context['_wa_document_id'] ?? ''));
    if ($kind === 'document' && $documentId !== '') {
        $filename = trim((string)($context['_wa_document_filename'] ?? 'report.pdf'));
        if ($filename === '') {
            $filename = 'report.pdf';
        }
        $components[] = [
            'type'       => 'header',
            'parameters' => [[
                'type'     => 'document',
                'document' => [
                    'id'       => $documentId,
                    'filename' => $filename,
                ],
            ]],
        ];
    } elseif ($kind === 'image' || $kind === 'video') {
        $mediaId = trim((string)($context['_wa_media_id'] ?? ''));
        $mediaLink = trim((string)($context['_wa_media_link'] ?? $template['media_url'] ?? ''));
        if ($mediaId !== '') {
            $components[] = [
                'type'       => 'header',
                'parameters' => [[
                    'type' => $kind,
                    $kind  => ['id' => $mediaId],
                ]],
            ];
        } elseif ($mediaLink !== '') {
            if (stripos($mediaLink, 'http://') === 0) {
                $mediaLink = 'https://' . substr($mediaLink, 7);
            }
            $components[] = [
                'type'       => 'header',
                'parameters' => [[
                    'type' => $kind,
                    $kind  => ['link' => $mediaLink],
                ]],
            ];
        }
    }
    if ($params) {
        $components[] = [
            'type'       => 'body',
            'parameters' => $params,
        ];
    }
    $buttons = [];
    $rawBtns = $template['buttons_json'] ?? '';
    if (is_array($rawBtns)) {
        $buttons = $rawBtns;
    } elseif (is_string($rawBtns) && trim($rawBtns) !== '') {
        $decodedBtns = json_decode($rawBtns, true);
        if (is_array($decodedBtns)) {
            $buttons = $decodedBtns;
        }
    }
    if (!$buttons && !empty($template['meta_payload'])) {
        $mp = is_array($template['meta_payload']) ? $template['meta_payload'] : json_decode((string)$template['meta_payload'], true);
        foreach ((array)($mp['components'] ?? []) as $mc) {
            if (is_array($mc) && strtoupper((string)($mc['type'] ?? '')) === 'BUTTONS' && is_array($mc['buttons'] ?? null)) {
                $buttons = $mc['buttons'];
                break;
            }
        }
    }
    if (!$buttons) {
        $buttons = sk_wa_cloud_decode_buttons($template['buttons_json'] ?? ($template['meta_payload'] ?? ''));
    }
    // Also inspect synced Meta payload buttons so flow_action ('data_exchange' vs 'navigate') is accurately detected.
    $metaFlowBtns = [];
    if (!empty($template['meta_payload'])) {
        $mpMeta = is_array($template['meta_payload']) ? $template['meta_payload'] : json_decode((string)$template['meta_payload'], true);
        foreach ((array)($mpMeta['components'] ?? []) as $mc) {
            if (is_array($mc) && strtoupper((string)($mc['type'] ?? '')) === 'BUTTONS' && is_array($mc['buttons'] ?? null)) {
                foreach (array_values($mc['buttons']) as $mi => $mb) {
                    if (is_array($mb) && strtoupper((string)($mb['type'] ?? '')) === 'FLOW') {
                        $metaFlowBtns[$mi] = $mb;
                    }
                }
                break;
            }
        }
    }
    foreach (array_values($buttons) as $btnIdx => $btn) {
        if (!is_array($btn) || strtoupper((string)($btn['type'] ?? '')) !== 'FLOW') {
            continue;
        }
        $metaBtn = $metaFlowBtns[$btnIdx] ?? [];
        $btnFlowId = trim((string)($btn['flow_id'] ?? $metaBtn['flow_id'] ?? ''));
        $btnFlowAction = strtolower(trim((string)($metaBtn['flow_action'] ?? $btn['flow_action'] ?? '')));

        $flowToken = trim((string)($context['_wa_flow_token'] ?? ''));
        if ($flowToken === '') {
            $phoneDigits = preg_replace('/\D+/', '', (string)($context['customer_phone'] ?? $context['phone'] ?? '')) ?: '0';
            $flowToken = 'tpl|' . (int)($template['vendor_id'] ?? 0) . '|' . $phoneDigits . '|' . substr(md5((string)($template['name'] ?? '') . microtime(true)), 0, 12);
        }
        $action = ['flow_token' => $flowToken];
        $flowDataRaw = $context['_wa_flow_action_data'] ?? null;
        $cleanFlowData = [];
        if (is_array($flowDataRaw)) {
            foreach ($flowDataRaw as $fk => $fv) {
                if (!is_string($fk) || $fk === '' || strpos($fk, '_wa_') === 0) {
                    continue;
                }
                if (is_scalar($fv)) {
                    $cleanFlowData[$fk] = (string)$fv;
                } elseif (is_array($fv)) {
                    $cleanFlowData[$fk] = $fv;
                }
            }
        }
        // Fallback for approved navigate-mode DVM templates: inject Coimbatore locations so LOCATION_SELECT renders immediately.
        if ($btnFlowAction !== 'data_exchange' && empty($cleanFlowData['locations'])) {
            $isDvm = !empty($context['_wa_dvm_flow']);
            if (!$isDvm && $btnFlowId !== '' && function_exists('get_instance')) {
                $CI =& get_instance();
                if ($CI && isset($CI->db) && $CI->db->table_exists('wa_flows')) {
                    $fRow = $CI->db->select('slug, endpoint_uri')
                        ->where('meta_flow_id', $btnFlowId)
                        ->limit(1)
                        ->get('wa_flows')
                        ->row_array();
                    if ($fRow && (stripos((string)($fRow['endpoint_uri'] ?? ''), 'whatsapp/flow/dvm') !== false || (string)($fRow['slug'] ?? '') === 'dream_villa_makers_property_discovery')) {
                        $isDvm = true;
                    }
                }
            }
            if ($isDvm) {
                if (!function_exists('sk_wa_dvm_initial_screen_data') && function_exists('get_instance')) {
                    $CI =& get_instance();
                    $CI->load->helper('sk_wa_dvm_flow');
                }
                if (function_exists('sk_wa_dvm_initial_screen_data')) {
                    $cleanFlowData = array_merge($cleanFlowData, sk_wa_dvm_initial_screen_data());
                }
            }
        }
        if ($cleanFlowData && $btnFlowAction !== 'data_exchange') {
            $action['flow_action_data'] = $cleanFlowData;
        }
        $components[] = [
            'type'       => 'button',
            'sub_type'   => 'flow',
            'index'      => (string)$btnIdx,
            'parameters' => [[
                'type'   => 'action',
                'action' => $action,
            ]],
        ];
    }
    return ['components' => $components, 'resolved' => $resolved];
}

function sk_wa_meta_redirect_uri(): string
{
    return site_url('admin/meta/callback');
}

function sk_wa_meta_webhook_uri(): string
{
    return site_url('shopkart-api/whatsapp/webhook');
}

function sk_wa_meta_graph(string $method, string $path, array $query = [], $body = null, string $token = '', ?array $settings = null): array
{
    $cfg = sk_wa_cloud_config($settings);
    $url = rtrim($cfg['graph_base'], '/') . '/' . ltrim($path, '/');
    if ($query) {
        $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query);
    }

    $headers = array('Accept: application/json');
    if ($token !== '') {
        $headers[] = 'Authorization: Bearer ' . $token;
    }

    $ch = curl_init($url);
    $opts = array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 12,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_CUSTOMREQUEST  => strtoupper($method),
    );
    if ($body !== null) {
        if (is_array($body)) {
            $multipart = false;
            foreach ($body as $v) {
                if ($v instanceof CURLFile || (is_object($v) && get_class($v) === 'CURLFile')) {
                    $multipart = true;
                    break;
                }
            }
            if ($multipart) {
                // Let cURL set multipart boundary — do not force application/json.
                $opts[CURLOPT_POSTFIELDS] = $body;
                $opts[CURLOPT_TIMEOUT] = 60;
            } else {
                $opts[CURLOPT_POSTFIELDS] = http_build_query($body);
            }
        } else {
            $opts[CURLOPT_POSTFIELDS] = $body;
            $headers[] = 'Content-Type: application/json';
            $opts[CURLOPT_HTTPHEADER] = $headers;
        }
    }
    curl_setopt_array($ch, $opts);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $json = json_decode((string) $raw, true);
    if (!is_array($json)) {
        $json = array();
    }
    $apiErr = '';
    if (!empty($json['error']['message'])) {
        $apiErr = (string) $json['error']['message'];
    }

    return array(
        'ok'     => $status >= 200 && $status < 300 && $apiErr === '',
        'status' => $status,
        'data'   => $json,
        'error'  => $err !== '' ? $err : $apiErr,
    );
}

/**
 * Exchange Embedded Signup / OAuth authorization code for an access token.
 * Node (XCRM): for FB.login() embedded signup, omit redirect_uri entirely.
 * Only pass redirect_uri for the browser redirect callback flow.
 */
function sk_wa_meta_exchange_code(string $code, string $redirectUri = '', ?array $settings = null): array
{
    $cfg = sk_wa_cloud_config($settings);
    if ($cfg['app_id'] === '' || $cfg['app_secret'] === '') {
        return array('ok' => false, 'error' => 'Save Facebook App ID and App Secret first.', 'data' => array());
    }

    $query = array(
        'client_id'     => $cfg['app_id'],
        'client_secret' => $cfg['app_secret'],
        'code'          => $code,
    );
    // Match XCRM-API-SERVER exchangeEmbeddedSignupCode: only append when non-empty.
    if (trim($redirectUri) !== '') {
        $query['redirect_uri'] = $redirectUri;
    }

    $res = sk_wa_meta_graph('GET', 'oauth/access_token', $query, null, '', $settings);

    if (!$res['ok'] || empty($res['data']['access_token'])) {
        return array(
            'ok'    => false,
            'error' => $res['error'] !== '' ? $res['error'] : 'Meta did not return an access token.',
            'data'  => $res['data'],
        );
    }

    return array('ok' => true, 'error' => '', 'data' => $res['data']);
}

/**
 * Exchange a JS-SDK / popup auth code. FB.login(code) often binds a redirect_uri
 * even when the client never set one — try common matchers until one succeeds.
 */
function sk_wa_meta_exchange_code_flexible(string $code, ?array $settings = null): array
{
    $code = trim($code);
    if ($code === '') {
        return array('ok' => false, 'error' => 'Facebook did not return an auth code.', 'data' => array());
    }
    $candidates = array(
        '', // Embedded Signup / XCRM style
        sk_wa_meta_redirect_uri(),
        'https://www.facebook.com/connect/login_success.html',
        rtrim(site_url(), '/') . '/',
        site_url(),
    );
    $seen = array();
    $last = array('ok' => false, 'error' => 'Catalog token exchange failed.', 'data' => array());
    foreach ($candidates as $uri) {
        $key = trim((string)$uri);
        if (isset($seen[$key])) {
            continue;
        }
        $seen[$key] = true;
        $last = sk_wa_meta_exchange_code($code, $key, $settings);
        if (!empty($last['ok'])) {
            return $last;
        }
    }
    return $last;
}

function sk_wa_meta_long_lived(string $shortToken, ?array $settings = null): array
{
    $cfg = sk_wa_cloud_config($settings);
    $res = sk_wa_meta_graph('GET', 'oauth/access_token', array(
        'grant_type'        => 'fb_exchange_token',
        'client_id'         => $cfg['app_id'],
        'client_secret'     => $cfg['app_secret'],
        'fb_exchange_token' => $shortToken,
    ), null, '', $settings);

    if (!$res['ok'] || empty($res['data']['access_token'])) {
        return array('ok' => false, 'error' => $res['error'], 'data' => array('access_token' => $shortToken));
    }

    return array('ok' => true, 'error' => '', 'data' => $res['data']);
}

function sk_wa_meta_discover_assets(string $token, ?array $settings = null): array
{
    $out = array(
        'fb_user_id'      => '',
        'business_id'     => '',
        'waba_id'         => '',
        'phone_number_id' => '',
        'display_phone'   => '',
        'verified_name'   => '',
    );

    $me = sk_wa_meta_graph('GET', 'me', array('fields' => 'id,name'), null, $token, $settings);
    if ($me['ok']) {
        $out['fb_user_id'] = (string) ($me['data']['id'] ?? '');
    }

    $cfg = sk_wa_cloud_config($settings);
    if ($cfg['app_id'] !== '' && $cfg['app_secret'] !== '') {
        $debug = sk_wa_meta_graph('GET', 'debug_token', array(
            'input_token'  => $token,
            'access_token' => $cfg['app_id'] . '|' . $cfg['app_secret'],
        ), null, '', $settings);
        $granular = $debug['data']['data']['granular_scopes'] ?? array();
        if (is_array($granular)) {
            foreach ($granular as $scope) {
                $name = (string) ($scope['scope'] ?? '');
                $ids = $scope['target_ids'] ?? array();
                if (($name === 'whatsapp_business_management' || $name === 'whatsapp_business_messaging') && !empty($ids[0])) {
                    $out['waba_id'] = (string) $ids[0];
                    break;
                }
            }
        }
    }

    if ($out['waba_id'] === '') {
        $biz = sk_wa_meta_graph('GET', 'me/businesses', array('fields' => 'id,name'), null, $token, $settings);
        $businesses = $biz['data']['data'] ?? array();
        if (is_array($businesses)) {
            foreach ($businesses as $row) {
                $bizId = (string) ($row['id'] ?? '');
                if ($bizId === '') {
                    continue;
                }
                if ($out['business_id'] === '') {
                    $out['business_id'] = $bizId;
                }
                foreach (array('owned_whatsapp_business_accounts', 'client_whatsapp_business_accounts') as $edge) {
                    $wabas = sk_wa_meta_graph('GET', $bizId . '/' . $edge, array('fields' => 'id,name'), null, $token, $settings);
                    $list = $wabas['data']['data'] ?? array();
                    if (!empty($list[0]['id'])) {
                        $out['waba_id'] = (string) $list[0]['id'];
                        $out['business_id'] = $bizId;
                        break 2;
                    }
                }
            }
        }
    }

    if ($out['waba_id'] !== '') {
        $phones = sk_wa_meta_graph('GET', $out['waba_id'] . '/phone_numbers', array(
            'fields' => 'id,display_phone_number,verified_name,quality_rating',
        ), null, $token, $settings);
        $list = $phones['data']['data'] ?? array();
        if (!empty($list[0]['id'])) {
            $out['phone_number_id'] = (string) $list[0]['id'];
            $out['display_phone'] = (string) ($list[0]['display_phone_number'] ?? '');
            $out['verified_name'] = (string) ($list[0]['verified_name'] ?? '');
        }
    }

    return $out;
}

function sk_wa_meta_subscribe_waba(string $wabaId, string $token, ?array $settings = null): array
{
    if ($wabaId === '') {
        return array('ok' => false, 'error' => 'Missing WABA id');
    }
    return sk_wa_meta_graph('POST', $wabaId . '/subscribed_apps', array(), array(), $token, $settings);
}

/**
 * Cloud API send fails with (#133010) until the phone is registered.
 * PENDING + verified numbers still need this register call.
 */
function sk_wa_meta_register_phone(string $phoneId, string $token, ?array $settings = null): array
{
    $phoneId = trim($phoneId);
    $token = trim($token);
    if ($phoneId === '' || $token === '') {
        return array('ok' => false, 'error' => 'Missing phone or token');
    }
    $info = sk_wa_meta_graph('GET', $phoneId, array('fields' => 'status'), null, $token, $settings);
    $status = strtoupper((string)($info['data']['status'] ?? ''));
    if ($status === 'CONNECTED') {
        return array('ok' => true, 'error' => '', 'status' => 'CONNECTED');
    }
    $pin = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $res = sk_wa_meta_graph('POST', $phoneId . '/register', array(), array(
        'messaging_product' => 'whatsapp',
        'pin'               => $pin,
    ), $token, $settings);
    if (empty($res['ok'])) {
        return array(
            'ok'     => false,
            'error'  => (string)($res['error'] ?? 'WhatsApp register failed'),
            'status' => $status,
        );
    }
    $CI =& get_instance();
    $CI->load->model('Sk_Admin_model');
    $CI->Sk_Admin_model->save_settings(array('wa_cloud_pin_' . $phoneId => $pin));
    return array('ok' => true, 'error' => '', 'status' => 'CONNECTED');
}

function sk_wa_meta_fetch_phones_for_waba(string $wabaId, string $token, ?array $settings = null): array
{
    $wabaId = trim($wabaId);
    if ($wabaId === '' || $token === '') {
        return array();
    }
    $phones = sk_wa_meta_graph('GET', $wabaId . '/phone_numbers', array(
        'fields' => 'id,display_phone_number,verified_name,quality_rating',
        'limit'  => 50,
    ), null, $token, $settings);
    $list = $phones['data']['data'] ?? array();
    $out = array();
    if (!is_array($list)) {
        return $out;
    }
    foreach ($list as $p) {
        if (empty($p['id'])) {
            continue;
        }
        $out[] = array(
            'phone_number_id'      => (string)$p['id'],
            'display_phone_number' => (string)($p['display_phone_number'] ?? ''),
            'verified_name'        => (string)($p['verified_name'] ?? ''),
        );
    }
    return $out;
}

function sk_wa_meta_save_connection(array $tokenData, array $assets, array $signup = array()): array
{
    $CI =& get_instance();
    $CI->load->model(['Sk_Admin_model', 'Sk_Vendor_whatsapp_account_model']);

    $access = trim((string) ($tokenData['access_token'] ?? ''));
    $refresh = trim((string) ($tokenData['refresh_token'] ?? ''));
    if ($refresh === '') {
        $refresh = $access;
    }
    $expiresIn = (int) ($tokenData['expires_in'] ?? 0);
    $expiresAt = $expiresIn > 0 ? date('Y-m-d H:i:s', time() + $expiresIn) : '';

    // Same as XCRM: prefer WABA from Embedded Signup FINISH, but re-fetch phone from Graph
    // (FINISH phone_number_id can be stale).
    $wabaId = trim((string) (
        $signup['waba_id']
        ?? $signup['whatsapp_business_account_id']
        ?? $signup['wh_biz_id']
        ?? $assets['waba_id']
        ?? ''
    ));
    if ($wabaId === '' && !empty($signup['waba_ids'][0])) {
        $wabaId = trim((string)$signup['waba_ids'][0]);
    }

    $phoneId = trim((string)($assets['phone_number_id'] ?? ''));
    $displayPhone = trim((string)($assets['display_phone'] ?? ''));
    if ($wabaId !== '' && $access !== '') {
        $phones = sk_wa_meta_fetch_phones_for_waba($wabaId, $access);
        if (!empty($phones[0]['phone_number_id'])) {
            $phoneId = $phones[0]['phone_number_id'];
            if (!empty($phones[0]['display_phone_number'])) {
                $displayPhone = $phones[0]['display_phone_number'];
            }
        }
    }
    if ($phoneId === '' && !empty($signup['phone_number_id'])) {
        $phoneId = trim((string)$signup['phone_number_id']);
    }
    if ($phoneId === '' && !empty($signup['phone_number_ids'][0])) {
        $phoneId = trim((string)$signup['phone_number_ids'][0]);
    }
    if ($displayPhone === '') {
        $displayPhone = (string)($signup['display_phone_number'] ?? '');
    }

    $vendorId = (int)($signup['vendor_id'] ?? $CI->session->userdata('sk_vendor_id') ?? 0);

    $save = array(
        'wa_cloud_enabled'         => ($access !== '') ? '1' : '0',
        'wa_cloud_access_token'    => $access,
        'wa_cloud_refresh_token'   => $refresh,
        'wa_cloud_token_expires'   => $expiresAt,
        'wa_cloud_phone_number_id' => $phoneId,
        'wa_cloud_waba_id'         => $wabaId,
        'wa_cloud_fb_user_id'      => (string) ($assets['fb_user_id'] ?? ''),
        'wa_cloud_business_id'     => (string) ($assets['business_id'] ?? $signup['business_id'] ?? ''),
        'wa_cloud_display_phone'   => $displayPhone,
        'vendor_id'                => $vendorId,
    );

    // Vendor Embed Login: store only on vendor_whatsapp_accounts (do not overwrite platform tokens).
    if ($vendorId > 0) {
        $CI->Sk_Vendor_whatsapp_account_model->save_for_vendor($vendorId, [
            'phone_number_id' => $phoneId,
            'waba_id'         => $wabaId,
            'display_phone'   => $displayPhone,
            'business_id'     => (string) ($assets['business_id'] ?? $signup['business_id'] ?? ''),
            'access_token'    => $access,
            'refresh_token'   => $refresh,
            'token_expires'   => $expiresAt,
            'status'          => 'active',
            'is_default'      => 1,
        ]);
        // Keep Cloud API feature flag on; leave global phone/token alone.
        $CI->Sk_Admin_model->save_settings(['wa_cloud_enabled' => ($access !== '') ? '1' : '0']);
        return $save;
    }

    // Platform / Meta connect page (no vendor): persist global Cloud credentials.
    $CI->Sk_Admin_model->save_settings($save);
    return $save;
}

/**
 * Shared ecommerce WhatsApp templates. Every vendor gets the same four events.
 *
 * @return array<int,array{event_key:string,name:string,body:string,map:array<string,string>}>
 */
function sk_wa_ecomm_template_defs(): array {
    return [
        [
            'event_key' => 'order_created',
            'name'      => 'order_created_v2',
            'body'      => 'Hi {{1}}, your order {{2}} has been received. The total is {{3}}. Thank you for shopping with {{4}} today.',
            'map'       => ['1' => 'name', '2' => 'order_number', '3' => 'order_total', '4' => 'shop_name'],
        ],
        [
            'event_key' => 'order_updated',
            'name'      => 'order_updated_v2',
            'body'      => 'Hi {{1}}, your order {{2}} is now {{3}}. The total is {{4}}. Thank you for shopping with {{5}} today.',
            'map'       => ['1' => 'name', '2' => 'order_number', '3' => 'order_status', '4' => 'order_total', '5' => 'shop_name'],
        ],
        [
            'event_key' => 'order_cancelled',
            'name'      => 'order_cancelled_v2',
            'body'      => 'Hi {{1}}, your order {{2}} has been cancelled. Please contact {{3}} if you need any help.',
            'map'       => ['1' => 'name', '2' => 'order_number', '3' => 'shop_name'],
        ],
        [
            'event_key' => 'order_delivered',
            'name'      => 'order_delivered_v2',
            'body'      => 'Hi {{1}}, your order {{2}} has been delivered. Thank you for shopping with {{3}} today.',
            'map'       => ['1' => 'name', '2' => 'order_number', '3' => 'shop_name'],
        ],
    ];
}

/**
 * Admin notification templates. Names match the shop events.
 * order_cancel_alert is the Meta name order_cancelled so it does not replace
 * the already approved order_cancelled_v2 row.
 *
 * @return array<int,array{event_key:string,name:string,body:string,map:array<string,string>,audience:string,trigger:string}>
 */
function sk_wa_admin_template_defs(): array {
    return [
        [
            'event_key' => 'order_placed',
            'name'      => 'order_placed',
            'audience'  => 'Customer + Owner',
            'trigger'   => 'New order created',
            'body'      => 'Hi {{1}}, your order {{2}} has been placed. The total is {{3}}. Thank you for shopping with {{4}} today.',
            'map'       => ['1' => 'name', '2' => 'order_number', '3' => 'order_total', '4' => 'shop_name'],
        ],
        [
            'event_key' => 'new_order_admin_alert',
            'name'      => 'new_order_admin_alert',
            'audience'  => 'Shop owner',
            'trigger'   => 'New order with customer and item details',
            'body'      => 'Hello {{1}}, a new order {{2}} was placed by {{3}}. Items: {{4}}. The total is {{5}}. Please review it in the shop today.',
            'map'       => ['1' => 'shop_name', '2' => 'order_number', '3' => 'customer_name', '4' => 'item_summary', '5' => 'order_total'],
        ],
        [
            'event_key' => 'payment_success',
            'name'      => 'payment_success',
            'audience'  => 'Customer + Owner',
            'trigger'   => 'Payment completed',
            'body'      => 'Hi {{1}}, payment for order {{2}} is complete. The amount received is {{3}}. Thank you for shopping with {{4}} today.',
            'map'       => ['1' => 'name', '2' => 'order_number', '3' => 'order_total', '4' => 'shop_name'],
        ],
        [
            'event_key' => 'payment_failed_admin_alert',
            'name'      => 'payment_failed_admin_alert',
            'audience'  => 'Shop owner',
            'trigger'   => 'Payment failed',
            'body'      => 'Hello {{1}}, payment for order {{2}} from {{3}} did not complete. The amount was {{4}}. Please follow up with the customer today.',
            'map'       => ['1' => 'shop_name', '2' => 'order_number', '3' => 'customer_name', '4' => 'order_total'],
        ],
        [
            'event_key' => 'invoice_created',
            'name'      => 'invoice_created_pdf',
            'kind'      => 'document',
            'audience'  => 'Customer',
            'trigger'   => 'Invoice generated, with the invoice PDF attached',
            'body'      => 'Hi {{1}}, your invoice {{2}} for order {{3}} is attached. The total is {{4}}. Thank you for shopping with {{5}} today.',
            'map'       => ['1' => 'name', '2' => 'invoice_no', '3' => 'order_number', '4' => 'order_total', '5' => 'shop_name'],
        ],
        [
            'event_key' => 'invoice_shared_admin_alert',
            'name'      => 'invoice_shared_admin_pdf',
            'kind'      => 'document',
            'audience'  => 'Shop owner',
            'trigger'   => 'Invoice created or shared, with the invoice PDF attached',
            'body'      => 'Hello {{1}}, invoice {{2}} for order {{3}} was shared with {{4}}. The invoice is attached and the total is {{5}}. You can review it in the shop today.',
            'map'       => ['1' => 'shop_name', '2' => 'invoice_no', '3' => 'order_number', '4' => 'customer_name', '5' => 'order_total'],
        ],
        [
            'event_key' => 'human_handoff_alert',
            'name'      => 'human_handoff_alert',
            'audience'  => 'Shop owner / Staff',
            'trigger'   => 'Customer needs human support',
            'body'      => 'Hello {{1}}, customer {{2}} needs a person on chat. The reason is {{3}}. Please open the inbox for {{4}} today.',
            'map'       => ['1' => 'shop_name', '2' => 'customer_name', '3' => 'reason', '4' => 'customer_phone'],
        ],
        [
            'event_key' => 'human_reply_alert',
            'name'      => 'human_reply_alert',
            'audience'  => 'Staff / Owner',
            'trigger'   => 'Customer conversation needs attention',
            'body'      => 'Hello {{1}}, customer {{2}} is waiting for a reply. The latest note is {{3}}. Please check the inbox for {{4}} today.',
            'map'       => ['1' => 'shop_name', '2' => 'customer_name', '3' => 'reason', '4' => 'customer_phone'],
        ],
        [
            'event_key' => 'whatsapp_number_enrollment_request',
            'name'      => 'whatsapp_number_enrollment_request',
            'audience'  => 'Platform admin',
            'trigger'   => 'Shop requests a new WhatsApp number',
            'body'      => 'Hello {{1}}, shop {{2}} requested WhatsApp number {{3}}. Please review the enrollment in the admin panel today.',
            'map'       => ['1' => 'admin_name', '2' => 'shop_name', '3' => 'display_phone'],
        ],
        [
            'event_key' => 'whatsapp_number_enrollment_status',
            'name'      => 'whatsapp_number_enrollment_status',
            'audience'  => 'Shop owner',
            'trigger'   => 'Number enrollment approved, rejected, or pending',
            'body'      => 'Hello {{1}}, your WhatsApp number {{2}} for {{3}} is now {{4}}. Thank you for using the shop platform today.',
            'map'       => ['1' => 'owner_name', '2' => 'display_phone', '3' => 'shop_name', '4' => 'enroll_status'],
        ],
        [
            'event_key' => 'order_cancel_alert',
            'name'      => 'order_cancelled',
            'audience'  => 'Customer + Owner',
            'trigger'   => 'Order cancelled',
            'body'      => 'Hi {{1}}, your order {{2}} has been cancelled. Please contact {{3}} if you need any help.',
            'map'       => ['1' => 'name', '2' => 'order_number', '3' => 'shop_name'],
        ],
        [
            'event_key' => 'refund_status_update',
            'name'      => 'refund_status_update',
            'audience'  => 'Customer + Owner',
            'trigger'   => 'Refund initiated or completed',
            'body'      => 'Hi {{1}}, the refund for order {{2}} is now {{3}}. The amount is {{4}}. Thank you for shopping with {{5}} today.',
            'map'       => ['1' => 'name', '2' => 'order_number', '3' => 'refund_status', '4' => 'order_total', '5' => 'shop_name'],
        ],
    ];
}

function sk_wa_ecomm_event_for_status(string $status): string {
    $status = strtolower(trim($status));
    if (in_array($status, ['pending', 'confirmed'], true)) {
        return 'order_created';
    }
    if (in_array($status, ['cancelled', 'canceled', 'returned'], true)) {
        return 'order_cancelled';
    }
    if ($status === 'delivered') {
        return 'order_delivered';
    }
    if (in_array($status, ['processing', 'shipped', 'ready', 'out_for_delivery'], true)) {
        return 'order_updated';
    }
    return '';
}

/**
 * Create the shared order templates for one vendor. Push new drafts to Meta when asked.
 *
 * @return array{created:int,pushed:int,errors:array<int,string>}
 */
function sk_wa_ecomm_seed_vendor(int $vendorId, bool $push = false): array {
    $out = ['created' => 0, 'pushed' => 0, 'errors' => []];
    if ($vendorId < 1) {
        return $out;
    }
    sk_wa_cloud_ensure_schema();
    $CI =& get_instance();
    if (!isset($CI->Sk_Whatsapp_cloud_model)) {
        $CI->load->model('Sk_Whatsapp_cloud_model');
    }
    foreach (sk_wa_ecomm_template_defs() as $def) {
        $row = $CI->Sk_Whatsapp_cloud_model->find_template_by_event($vendorId, $def['event_key']);
        if (!$row) {
            $row = $CI->Sk_Whatsapp_cloud_model->find_template_by_name($vendorId, $def['name']);
        }
        if ($row) {
            $status = strtoupper((string)($row['status'] ?? 'DRAFT'));
            $metaId = trim((string)($row['meta_id'] ?? ''));
            $storedBody = trim((string)($row['body_text'] ?? ''));
            $rejected = in_array($status, ['FAILED', 'REJECTED'], true);
            // Keep the same Meta name. Deleting it and creating English again in the
            // same minute is rejected while Meta is still removing the old language.
            if ($metaId === '' && ($rejected || $storedBody !== $def['body'] || (string)($row['name'] ?? '') !== $def['name'])) {
                $CI->Sk_Whatsapp_cloud_model->save_template([
                    'name'         => $def['name'],
                    'body_text'    => $def['body'],
                    'variable_map' => json_encode($def['map'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'status'       => 'DRAFT',
                    'event_key'    => $def['event_key'],
                    'meta_payload' => null,
                ], (int)$row['id']);
                $row = $CI->Sk_Whatsapp_cloud_model->get_template((int)$row['id'], $vendorId);
            }
        }
        if (!$row) {
            $id = $CI->Sk_Whatsapp_cloud_model->save_template([
                'vendor_id'    => $vendorId,
                'name'         => $def['name'],
                'language'     => 'en',
                'category'     => 'UTILITY',
                'kind'         => 'text',
                'body_text'    => $def['body'],
                'header_text'  => '',
                'footer_text'  => '',
                'status'       => 'DRAFT',
                'event_key'    => $def['event_key'],
                'variable_map' => json_encode($def['map'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
            $row = $CI->Sk_Whatsapp_cloud_model->get_template($id, $vendorId);
            $out['created']++;
        } elseif (trim((string)($row['event_key'] ?? '')) === '') {
            $CI->Sk_Whatsapp_cloud_model->save_template(['event_key' => $def['event_key']], (int)$row['id']);
            $row['event_key'] = $def['event_key'];
        }
        if (!$push || !$row) {
            continue;
        }
        $status = strtoupper((string)($row['status'] ?? 'DRAFT'));
        if ($status !== 'DRAFT' && trim((string)($row['meta_id'] ?? '')) !== '') {
            continue;
        }
        $pushed = sk_wa_cloud_submit_template((int)$row['id'], $vendorId);
        if (!empty($pushed['ok'])) {
            $out['pushed']++;
        } elseif (!empty($pushed['text'])) {
            $out['errors'][] = $def['name'] . ': ' . $pushed['text'];
        }
    }
    return $out;
}

/**
 * Create the admin notification templates and submit new drafts to Meta.
 *
 * @return array{created:int,pushed:int,errors:array<int,string>}
 */
function sk_wa_admin_seed_vendor(int $vendorId, bool $push = false): array {
    $out = ['created' => 0, 'pushed' => 0, 'errors' => []];
    if ($vendorId < 1) {
        return $out;
    }
    sk_wa_cloud_ensure_schema();
    $CI =& get_instance();
    if (!isset($CI->Sk_Whatsapp_cloud_model)) {
        $CI->load->model('Sk_Whatsapp_cloud_model');
    }
    foreach (sk_wa_admin_template_defs() as $def) {
        $row = $CI->Sk_Whatsapp_cloud_model->find_template_by_name($vendorId, $def['name']);
        if ($row) {
            $status = strtoupper((string)($row['status'] ?? 'DRAFT'));
            $metaId = trim((string)($row['meta_id'] ?? ''));
            $rejected = in_array($status, ['FAILED', 'REJECTED'], true);
            $kind = (string)($def['kind'] ?? 'text');
            if ($metaId === '' && ($rejected || trim((string)($row['body_text'] ?? '')) !== $def['body'] || (string)($row['event_key'] ?? '') !== $def['event_key'] || (string)($row['kind'] ?? 'text') !== $kind)) {
                $CI->Sk_Whatsapp_cloud_model->save_template([
                    'name'         => $def['name'],
                    'kind'         => $kind,
                    'body_text'    => $def['body'],
                    'variable_map' => json_encode($def['map'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'status'       => 'DRAFT',
                    'event_key'    => $def['event_key'],
                    'meta_payload' => null,
                ], (int)$row['id']);
                $row = $CI->Sk_Whatsapp_cloud_model->get_template((int)$row['id'], $vendorId);
            }
        }
        if (!$row) {
            $id = $CI->Sk_Whatsapp_cloud_model->save_template([
                'vendor_id'    => $vendorId,
                'name'         => $def['name'],
                'language'     => 'en',
                'category'     => 'UTILITY',
                'kind'         => (string)($def['kind'] ?? 'text'),
                'body_text'    => $def['body'],
                'header_text'  => '',
                'footer_text'  => '',
                'status'       => 'DRAFT',
                'event_key'    => $def['event_key'],
                'variable_map' => json_encode($def['map'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
            $row = $CI->Sk_Whatsapp_cloud_model->get_template($id, $vendorId);
            $out['created']++;
        }
        if (!$push || !$row) {
            continue;
        }
        $status = strtoupper((string)($row['status'] ?? 'DRAFT'));
        if ($status !== 'DRAFT' && trim((string)($row['meta_id'] ?? '')) !== '') {
            continue;
        }
        $pushed = sk_wa_cloud_submit_template((int)$row['id'], $vendorId);
        if (!empty($pushed['ok'])) {
            $out['pushed']++;
        } elseif (!empty($pushed['text'])) {
            $out['errors'][] = $def['name'] . ': ' . $pushed['text'];
        }
    }
    return $out;
}

/**
 * Weekly SEO report document template (PDF header + dynamic body vars).
 * Preview shape: Hi {client}, report ready, period, PDF attached, brand URL.
 *
 * @return array<string,mixed>
 */
function sk_wa_cloud_seo_report_template_def(): array {
    $body = "Hi {{1}},\n\n"
        . "Your {{2}} Weekly SEO Performance Report is ready!\n\n"
        . "Reporting period: {{3}} – {{4}}.\n\n"
        . "Your detailed weekly SEO report is attached as a PDF.\n\n"
        . "Thank you for choosing {{2}}!\n\n"
        . "{{5}}";
    return [
        'name'         => 'weekly_seo_report',
        'language'     => 'en',
        'category'     => 'MARKETING',
        'kind'         => 'document',
        'body_text'    => $body,
        'footer_text'  => 'SEO, AEO & GEO Performance',
        'header_text'  => '',
        'variable_map' => json_encode([
            '1' => 'client_name',
            '2' => 'shop_name',
            '3' => 'start_date',
            '4' => 'end_date',
            '5' => 'custom_1',
        ], JSON_UNESCAPED_UNICODE),
        'event_key'    => 'weekly_seo_report',
    ];
}

/**
 * Ensure vendor has weekly_seo_report document template (sample PDF for Meta approval).
 *
 * @return array{ok:bool,id:int,text:string,created:bool}
 */
function sk_wa_cloud_ensure_seo_report_template(int $vendorId, bool $submitMeta = true): array {
    sk_wa_cloud_ensure_schema();
    $CI =& get_instance();
    $CI->load->model('Sk_Whatsapp_cloud_model');
    $CI->load->model('Sk_Admin_model');
    $def = sk_wa_cloud_seo_report_template_def();
    $existing = null;
    if (method_exists($CI->Sk_Whatsapp_cloud_model, 'find_template_by_name')) {
        $existing = $CI->Sk_Whatsapp_cloud_model->find_template_by_name($vendorId, $def['name']);
    }
    if (!$existing && $CI->db->field_exists('event_key', 'wa_cloud_templates')) {
        $existing = $CI->Sk_Whatsapp_cloud_model->find_template_by_event($vendorId, 'weekly_seo_report');
    }
    $created = false;
    if ($existing) {
        $id = (int)$existing['id'];
    } else {
        // Copy sample PDF into uploads so Meta DOCUMENT header has a file.
        $sample = sk_wa_sample_pdf_path();
        $dir = sk_wa_cloud_upload_dir();
        $safe = 'wa_seo_sample_' . $vendorId . '_' . date('YmdHis') . '.pdf';
        $dest = $dir . $safe;
        @copy($sample, $dest);
        $mediaUrl = is_file($dest) ? sk_wa_cloud_public_url($safe) : '';
        $payload = [
            'vendor_id'    => $vendorId,
            'name'         => $def['name'],
            'language'     => $def['language'],
            'category'     => $def['category'],
            'kind'         => 'document',
            'body_text'    => $def['body_text'],
            'footer_text'  => $def['footer_text'],
            'header_text'  => '',
            'variable_map' => $def['variable_map'],
            'media_url'    => $mediaUrl !== '' ? $mediaUrl : null,
            'status'       => 'DRAFT',
        ];
        if ($CI->db->field_exists('event_key', 'wa_cloud_templates')) {
            $payload['event_key'] = 'weekly_seo_report';
        }
        $id = $CI->Sk_Whatsapp_cloud_model->save_template($payload, 0);
        $created = true;
    }
    $text = $created ? 'Weekly SEO report template created.' : 'Weekly SEO report template already exists.';
    if ($submitMeta && $id > 0) {
        $msg = sk_wa_cloud_submit_template($id, $vendorId);
        $text .= ' ' . ($msg['text'] ?? '');
        return ['ok' => !empty($msg['ok']) || !$created, 'id' => $id, 'text' => $text, 'created' => $created];
    }
    return ['ok' => true, 'id' => $id, 'text' => $text, 'created' => $created];
}

/**
 * Build a public-looking report filename for the document header.
 */
function sk_wa_cloud_seo_report_filename(string $clientName): string {
    $safe = preg_replace('/[^A-Za-z0-9]+/', '_', trim($clientName)) ?: 'Client';
    $safe = trim($safe, '_');
    if ($safe === '') {
        $safe = 'Client';
    }
    return $safe . '_Weekly_SEO_Report.pdf';
}

/**
 * Resolve a PDF path from a campaign recipient media_url (local upload or https).
 */
function sk_wa_cloud_resolve_recipient_pdf(string $mediaUrl): string {
    $mediaUrl = trim($mediaUrl);
    if ($mediaUrl === '') {
        return '';
    }
    $local = sk_wa_cloud_local_media_path($mediaUrl);
    if ($local !== '') {
        return $local;
    }
    // Absolute local path under uploads
    if (is_file($mediaUrl)) {
        return $mediaUrl;
    }
    return '';
}

/**
 * Upload media to Meta (local path or HTTPS URL). Uses $cache keyed by URL to reuse media ids.
 *
 * @param object $waCloud Whatsapp_cloud library instance
 * @param array<string,string> $cache
 * @return array{success:bool,id?:string,message?:string,link?:string}
 */
function sk_wa_cloud_upload_media_for_meta($waCloud, string $mediaUrl, string $mime = 'application/pdf', array &$cache = []): array {
    $mediaUrl = trim($mediaUrl);
    if ($mediaUrl === '') {
        return ['success' => false, 'message' => 'Media URL is empty.'];
    }
    $cacheKey = $mime . '|' . $mediaUrl;
    if (isset($cache[$cacheKey]) && $cache[$cacheKey] !== '') {
        return ['success' => true, 'id' => $cache[$cacheKey], 'link' => $mediaUrl];
    }
    if (!is_object($waCloud) || !method_exists($waCloud, 'upload_media')) {
        return ['success' => false, 'message' => 'WhatsApp Cloud client missing.'];
    }

    $tmpCreated = '';
    $local = sk_wa_cloud_local_media_path($mediaUrl);
    if ($local === '' && is_file($mediaUrl)) {
        $local = $mediaUrl;
    }
    if ($local === '' && preg_match('#^https?://#i', $mediaUrl)) {
        $ext = 'bin';
        if (stripos($mime, 'pdf') !== false) {
            $ext = 'pdf';
        } elseif (stripos($mime, 'video') !== false) {
            $ext = 'mp4';
        } elseif (stripos($mime, 'image') !== false) {
            $ext = 'jpg';
        }
        $tmpCreated = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'wa_media_' . md5($mediaUrl) . '.' . $ext;
        $bin = @file_get_contents($mediaUrl);
        if (is_string($bin) && strlen($bin) > 100) {
            @file_put_contents($tmpCreated, $bin);
            if (is_file($tmpCreated) && filesize($tmpCreated) > 100) {
                $local = $tmpCreated;
            }
        }
    }
    if ($local === '' || !is_file($local)) {
        if ($tmpCreated !== '' && is_file($tmpCreated)) {
            @unlink($tmpCreated);
        }
        // Public HTTPS link can still be used by Meta without upload.
        if (preg_match('#^https://#i', $mediaUrl)) {
            return ['success' => true, 'link' => $mediaUrl, 'message' => 'Using HTTPS link (no local file).'];
        }
        return ['success' => false, 'message' => 'Could not resolve media file for Meta upload.'];
    }

    $prepared = sk_wa_cloud_prepare_image_upload($local, $mime);
    $local = $prepared['path'];
    $uploadMime = $prepared['mime'];
    $tmpConvert = $prepared['tmp'];

    $up = $waCloud->upload_media($local, $uploadMime);
    if ($tmpConvert !== '' && is_file($tmpConvert)) {
        @unlink($tmpConvert);
    }
    if ($tmpCreated !== '' && is_file($tmpCreated)) {
        @unlink($tmpCreated);
    }
    if (!empty($up['success']) && !empty($up['id'])) {
        $id = (string)$up['id'];
        $cache[$cacheKey] = $id;
        return ['success' => true, 'id' => $id, 'link' => $mediaUrl];
    }
    return [
        'success' => false,
        'message' => (string)($up['message'] ?? 'Could not upload media to Meta.'),
    ];
}

/**
 * Upload a PDF to Meta media (local path or HTTPS URL). Uses $cache keyed by URL to reuse media ids.
 *
 * @param object $waCloud Whatsapp_cloud library instance
 * @param array<string,string> $cache
 * @return array{success:bool,id?:string,message?:string}
 */
function sk_wa_cloud_upload_pdf_for_meta($waCloud, string $mediaUrl, array &$cache = []): array {
    return sk_wa_cloud_upload_media_for_meta($waCloud, $mediaUrl, 'application/pdf', $cache);
}

function sk_wa_sample_pdf_path(): string {
    $path = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'wa-sample-invoice.pdf';
    if (is_file($path) && filesize($path) > 100) {
        return $path;
    }
    $objects = [
        "1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n",
        "2 0 obj<</Type/Pages/Count 1/Kids[3 0 R]>>endobj\n",
        "3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 300 200]/Contents 4 0 R/Resources<</Font<</F1 5 0 R>>>>>>endobj\n",
    ];
    $stream = 'BT /F1 18 Tf 40 120 Td (Sample invoice) Tj ET';
    $objects[] = "4 0 obj<</Length " . strlen($stream) . ">>stream\n" . $stream . "\nendstream\nendobj\n";
    $objects[] = "5 0 obj<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>endobj\n";
    $body = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objects as $obj) {
        $offsets[] = strlen($body);
        $body .= $obj;
    }
    $xref = strlen($body);
    $body .= 'xref\n0 ' . count($offsets) . "\n";
    $body .= "0000000000 65535 f \n";
    for ($i = 1; $i < count($offsets); $i++) {
        $body .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }
    $body .= 'trailer<</Size ' . count($offsets) . "/Root 1 0 R>>\nstartxref\n" . $xref . "\n%%EOF";
    file_put_contents($path, $body);
    return $path;
}

function sk_wa_templates_for_event(int $vendorId, string $eventKey): array {
    if ($vendorId < 1 || $eventKey === '') {
        return [];
    }
    $CI =& get_instance();
    if (!$CI->db->table_exists('wa_cloud_templates')) {
        return [];
    }
    return $CI->db->where('vendor_id', $vendorId)
        ->where('event_key', $eventKey)
        ->order_by('id', 'DESC')
        ->get('wa_cloud_templates')
        ->result_array();
}

/**
 * Submit one saved template to Meta. Image and video headers are uploaded first.
 *
 * @return array{ok:bool,text:string}
 */
function sk_wa_cloud_submit_template(int $id, int $vendorId = 0): array {
    $CI =& get_instance();
    if (!isset($CI->Sk_Whatsapp_cloud_model)) {
        $CI->load->model('Sk_Whatsapp_cloud_model');
    }
    if (!isset($CI->Sk_Admin_model)) {
        $CI->load->model('Sk_Admin_model');
    }
    $row = $CI->Sk_Whatsapp_cloud_model->get_template($id, $vendorId > 0 ? $vendorId : null);
    if (!$row) {
        return ['ok' => false, 'text' => 'Template not found.'];
    }
    $vid = $vendorId > 0 ? $vendorId : (int)($row['vendor_id'] ?? 0);
    $settings = $CI->Sk_Admin_model->get_settings();
    if ($vid > 0) {
        $settings['vendor_id'] = $vid;
    }
    if (!sk_wa_cloud_is_ready($settings, $vid > 0 ? $vid : null)) {
        return ['ok' => false, 'text' => sk_wa_cloud_not_ready_reason($settings, $vid > 0 ? $vid : null)];
    }
    $cfg = sk_wa_cloud_config($settings, $vid > 0 ? $vid : null);
    if (trim((string)($cfg['waba_id'] ?? '')) === '') {
        return ['ok' => false, 'text' => 'WhatsApp Business Account ID is missing for this number.'];
    }
    if (isset($CI->whatsapp_cloud)) {
        unset($CI->whatsapp_cloud);
    }
    $CI->load->library('Whatsapp_cloud', $settings);
    $components = [];
    $variableMap = $row['variable_map'] ?? '';
    $kind = (string)($row['kind'] ?? 'text');
    $headerHandle = '';
    if ($kind === 'document') {
        $file = sk_wa_cloud_local_media_path((string)($row['media_url'] ?? ''));
        if ($file === '') {
            $file = sk_wa_sample_pdf_path();
        }
        $uploaded = sk_wa_cloud_template_header_handle($file, $cfg);
        if (empty($uploaded['ok'])) {
            return ['ok' => false, 'text' => $uploaded['error'] ?: 'Document sample PDF upload failed.'];
        }
        $headerHandle = (string)$uploaded['handle'];
        $components[] = [
            'type'    => 'HEADER',
            'format'  => 'DOCUMENT',
            'example' => ['header_handle' => [$headerHandle]],
        ];
    } elseif ($kind === 'image' || $kind === 'video') {
        $fmt = $kind === 'video' ? 'VIDEO' : 'IMAGE';
        $file = sk_wa_cloud_local_media_path((string)($row['media_url'] ?? ''));
        if ($file === '') {
            return ['ok' => false, 'text' => 'Upload a header image or video before this template can be sent to Meta.'];
        }
        $uploaded = sk_wa_cloud_template_header_handle($file, $cfg);
        if (empty($uploaded['ok'])) {
            return ['ok' => false, 'text' => $uploaded['error'] ?: 'Header file upload failed.'];
        }
        $headerHandle = (string)$uploaded['handle'];
        $components[] = [
            'type'    => 'HEADER',
            'format'  => $fmt,
            'example' => ['header_handle' => [$headerHandle]],
        ];
    } elseif (trim((string)($row['header_text'] ?? '')) !== '') {
        $header = ['type' => 'HEADER', 'format' => 'TEXT', 'text' => $row['header_text']];
        $headerSamples = sk_wa_cloud_example_samples((string)$row['header_text'], $variableMap);
        if ($headerSamples) {
            $header['example'] = ['header_text' => $headerSamples];
        }
        $components[] = $header;
    }
    $body = ['type' => 'BODY', 'text' => (string)$row['body_text']];
    $bodySamples = sk_wa_cloud_example_samples((string)$row['body_text'], $variableMap);
    if ($bodySamples) {
        $body['example'] = ['body_text' => [$bodySamples]];
    }
    $components[] = $body;
    if (trim((string)($row['footer_text'] ?? '')) !== '') {
        $components[] = ['type' => 'FOOTER', 'text' => $row['footer_text']];
    }
    $draftErrors = sk_wa_cloud_validate_template_draft($row);
    if ($draftErrors) {
        return ['ok' => false, 'text' => implode(' ', $draftErrors)];
    }
    $buttons = sk_wa_cloud_meta_buttons_payload(sk_wa_cloud_decode_buttons($row['buttons_json'] ?? ($row['meta_payload'] ?? '')));
    if ($buttons) {
        $components[] = ['type' => 'BUTTONS', 'buttons' => $buttons];
    }
    $statusNow = strtoupper((string)($row['status'] ?? 'DRAFT'));
    if (in_array($statusNow, ['APPROVED', 'PENDING'], true) && !empty($row['meta_id'])) {
        return [
            'ok' => false,
            'text' => 'This template is already on Meta as ' . $statusNow . '. Create a new template name to resubmit, or delete the Meta template first.',
        ];
    }
    $res = $CI->whatsapp_cloud->create_template([
        'name'       => $row['name'],
        'language'   => $row['language'] ?: 'en',
        'category'   => $row['category'] ?: 'UTILITY',
        'components' => $components,
    ]);
    if (!empty($res['success'])) {
        $status = strtoupper((string)($res['data']['status'] ?? 'PENDING'));
        if ($status === '') {
            $status = 'PENDING';
        }
        $save = [
            'meta_id'      => (string)($res['data']['id'] ?? $row['meta_id']),
            'status'       => $status,
            'meta_payload' => json_encode($res['data'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ];
        if ($headerHandle !== '') {
            $save['media_handle'] = $headerHandle;
        }
        $CI->Sk_Whatsapp_cloud_model->save_template($save, $id);
        $hint = $status === 'APPROVED'
            ? 'Approved — ready for campaigns.'
            : 'Waiting for Meta approval (PENDING). Open Templates and click Refresh status until APPROVED.';
        return ['ok' => true, 'text' => 'Submitted to Meta. Status: ' . $status . '. ' . $hint];
    }
    $text = (string)($res['message'] ?? 'Meta rejected the template.');
    if (stripos($text, 'already') !== false || stripos($text, 'duplicate') !== false) {
        return ['ok' => true, 'text' => 'This template is already on Meta. Open the list to refresh its approval status.'];
    }
    if (stripos($text, 'being deleted') !== false) {
        $CI->Sk_Whatsapp_cloud_model->save_template([
            'status'       => 'DRAFT',
            'meta_payload' => json_encode($res['data'] ?? $res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ], $id);
        return ['ok' => false, 'text' => 'Meta is still deleting the previous English template. Wait a minute, then open Order templates again.'];
    }
    $CI->Sk_Whatsapp_cloud_model->save_template([
        'status'       => 'FAILED',
        'meta_payload' => json_encode($res['data'] ?? $res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ], $id);
    return ['ok' => false, 'text' => $text];
}

/**
 * Create (or update draft) and submit a Meta Message Template with a FLOW button
 * matching a published Flow Studio flow, then link it as reengagement_template_id.
 *
 * @param array<string,mixed> $flowRow
 * @return array{ok:bool,template_id:int,template_name:string,status:string,text:string}
 */
function sk_wa_cloud_create_template_from_flow(int $vendorId, array $flowRow, string $category = 'UTILITY'): array {
    $CI =& get_instance();
    $CI->load->model('Sk_Whatsapp_cloud_model');
    $flowId = (int)($flowRow['id'] ?? 0);
    $metaFlowId = trim((string)($flowRow['meta_flow_id'] ?? ''));
    if ($vendorId < 1 || $flowId < 1 || $metaFlowId === '') {
        return ['ok' => false, 'template_id' => 0, 'template_name' => '', 'status' => '', 'text' => 'Publish the Flow on Meta first before creating a Flow template.'];
    }
    $category = strtoupper(trim($category));
    if (!in_array($category, ['UTILITY', 'MARKETING'], true)) {
        $category = 'UTILITY';
    }
    $builder = json_decode((string)($flowRow['builder_json'] ?? ''), true);
    $builder = is_array($builder) ? $builder : [];
    $sendMsg = is_array($builder['send_message'] ?? null) ? $builder['send_message'] : [];

    $slugBase = preg_replace('/[^a-z0-9]+/', '_', strtolower((string)($flowRow['slug'] ?? $flowRow['name'] ?? 'flow')));
    $slugBase = trim((string)$slugBase, '_') ?: 'flow';
    $tplName = substr('flow_' . $slugBase . '_' . $flowId, 0, 120);

    $existing = $CI->Sk_Whatsapp_cloud_model->find_template_by_name($vendorId, $tplName, 'en');
    if ($existing && in_array(strtoupper((string)($existing['status'] ?? '')), ['APPROVED', 'PENDING'], true) && !empty($existing['meta_id'])) {
        // Generate a fresh name if an earlier submission with that name already sits on Meta.
        $tplName = substr('flow_' . $slugBase . '_' . $flowId . '_' . date('His'), 0, 120);
        $existing = null;
    }

    $rawBody = trim((string)($sendMsg['body'] ?? ''));
    if ($rawBody === '') {
        $rawBody = 'Hi, please tap the button below to view details and submit your response.';
    }
    $rawBody = preg_replace('/\{\{\s*\d+\s*\}\}|\$\{data\.[^}]+\}/', '', $rawBody);
    $rawBody = trim((string)preg_replace('/\s{2,}/', ' ', (string)$rawBody));
    if ($rawBody === '') {
        $rawBody = 'Please tap the button below to open the form.';
    }
    if (function_exists('mb_substr')) {
        $bodyText = mb_substr($rawBody, 0, 1024);
    } else {
        $bodyText = substr($rawBody, 0, 1024);
    }

    $headerType = strtolower(trim((string)($sendMsg['header_type'] ?? 'none')));
    $mediaUrl = trim((string)($sendMsg['header_media_url'] ?? ''));
    $headerKind = 'text';
    $headerText = '';
    $savedMediaUrl = '';
    if (in_array($headerType, ['image', 'video', 'document'], true) && $mediaUrl !== '' && sk_wa_cloud_local_media_path($mediaUrl) !== '') {
        $headerKind = $headerType;
        $savedMediaUrl = $mediaUrl;
    } else {
        $rawHeader = trim((string)($sendMsg['header'] ?? ''));
        $rawHeader = trim((string)preg_replace('/\{\{\s*\d+\s*\}\}|\$\{data\.[^}]+\}/', '', $rawHeader));
        if ($rawHeader !== '') {
            $headerKind = 'text';
            $headerText = function_exists('mb_substr') ? mb_substr($rawHeader, 0, 60) : substr($rawHeader, 0, 60);
        }
    }

    $rawFooter = trim((string)($sendMsg['footer'] ?? ''));
    $footerText = $rawFooter !== '' ? (function_exists('mb_substr') ? mb_substr($rawFooter, 0, 60) : substr($rawFooter, 0, 60)) : '';

    $cta = trim((string)($sendMsg['cta'] ?? 'Open'));
    if ($cta === '') {
        $cta = 'Open';
    }
    $cta = function_exists('mb_substr') ? mb_substr($cta, 0, 25) : substr($cta, 0, 25);

    $needsEndpoint = trim((string)($flowRow['data_api_version'] ?? '')) !== ''
        || trim((string)($flowRow['endpoint_uri'] ?? '')) !== ''
        || !empty($builder['data_api_version'])
        || !empty($builder['endpoint_uri']);
    $startScreen = '';
    if (!empty($builder['screens'][0]['id'])) {
        $startScreen = trim((string)$builder['screens'][0]['id']);
    }
    $btn = [
        'type'    => 'FLOW',
        'text'    => $cta,
        'flow_id' => $metaFlowId,
    ];
    if ($needsEndpoint) {
        // Endpoint-backed Flows must launch with data_exchange so WhatsApp runs INIT to populate screen 1.
        $btn['flow_action'] = 'data_exchange';
    } elseif ($startScreen !== '') {
        $btn['flow_action'] = 'navigate';
        $btn['navigate_screen'] = $startScreen;
    }

    $rowId = $existing ? (int)$existing['id'] : 0;
    $saveData = [
        'vendor_id'    => $vendorId,
        'name'         => $tplName,
        'language'     => 'en',
        'category'     => $category,
        'kind'         => $headerKind,
        'header_text'  => $headerText,
        'body_text'    => $bodyText,
        'footer_text'  => $footerText,
        'media_url'    => $savedMediaUrl,
        'variable_map' => json_encode(new stdClass()),
        'status'       => 'DRAFT',
    ];
    if ($CI->db->field_exists('buttons_json', 'wa_cloud_templates')) {
        $saveData['buttons_json'] = json_encode([$btn], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    $tplId = $CI->Sk_Whatsapp_cloud_model->save_template($saveData, $rowId);
    if ($tplId < 1) {
        return ['ok' => false, 'template_id' => 0, 'template_name' => $tplName, 'status' => 'DRAFT', 'text' => 'Could not save template draft.'];
    }

    if ($CI->db->table_exists('wa_flows') && $CI->db->field_exists('reengagement_template_id', 'wa_flows')) {
        $CI->db->where('id', $flowId)->where('vendor_id', $vendorId)->update('wa_flows', ['reengagement_template_id' => $tplId]);
    }

    $submitted = sk_wa_cloud_submit_template($tplId, $vendorId);
    $fresh = $CI->Sk_Whatsapp_cloud_model->get_template($tplId, $vendorId);
    return [
        'ok'            => !empty($submitted['ok']),
        'template_id'   => $tplId,
        'template_name' => $tplName,
        'status'        => strtoupper((string)($fresh['status'] ?? 'DRAFT')),
        'text'          => (string)($submitted['text'] ?? 'Template submitted.'),
    ];
}

/**
 * Pure deterministic 24-hour WhatsApp customer service window evaluator.
 *
 * @return array{
 *   last_inbound_at:?string,
 *   last_inbound_display:string,
 *   window_expires_at:?string,
 *   window_expires_display:string,
 *   window_open:bool,
 *   status:string,
 *   status_label:string,
 *   seconds_remaining:int,
 *   remaining_human:string,
 *   available_methods:list<string>,
 *   reason:string
 * }
 */
function sk_wa_cloud_evaluate_24h_window(?string $lastInboundRaw, ?int $nowTs = null, string $outTz = 'Asia/Kolkata'): array {
    $nowTs = $nowTs ?? time();
    $lastInboundRaw = $lastInboundRaw !== null ? trim($lastInboundRaw) : '';
    if ($lastInboundRaw === '' || $lastInboundRaw === '0000-00-00 00:00:00') {
        return [
            'last_inbound_at'        => null,
            'last_inbound_display'   => 'None recorded',
            'window_expires_at'      => null,
            'window_expires_display' => 'N/A (awaiting first customer message)',
            'window_open'            => false,
            'status'                 => 'no_inbound',
            'status_label'           => 'CLOSED (No incoming message)',
            'seconds_remaining'      => 0,
            'remaining_human'        => '0m',
            'available_methods'      => [
                'Approved WhatsApp Template (24/7 — required when no customer reply exists)',
                'Approved Template with Flow Button (opens Flow outside 24h window)',
            ],
            'reason' => 'No incoming customer WhatsApp message has been recorded in webhook logs. Meta blocks free-form/standalone Flow messages until the customer replies, so an APPROVED template is required.',
        ];
    }

    $appTzName = function_exists('sk_app_timezone') ? sk_app_timezone() : (date_default_timezone_get() ?: 'UTC');
    try {
        $srcTz = new DateTimeZone($appTzName);
        $dstTz = new DateTimeZone($outTz !== '' ? $outTz : $appTzName);
        if (preg_match('/[Zz]|[+\-]\d{2}:?\d{2}$/', $lastInboundRaw)) {
            $dtIn = new DateTimeImmutable($lastInboundRaw);
        } else {
            $dtIn = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $lastInboundRaw, $srcTz)
                ?: DateTimeImmutable::createFromFormat('Y-m-d', $lastInboundRaw, $srcTz)
                ?: new DateTimeImmutable($lastInboundRaw, $srcTz);
        }
        $inTs = $dtIn->getTimestamp();
        $expTs = $inTs + 86400;
        $dtExp = (new DateTimeImmutable('@' . $expTs))->setTimezone($dstTz);
        $dtInOut = $dtIn->setTimezone($dstTz);
        $inDisp = $dtInOut->format('Y-m-d H:i:s') . ' IST';
        $expDisp = $dtExp->format('Y-m-d H:i:s') . ' IST';
        $inIso = $dtInOut->format('Y-m-d H:i:s');
        $expIso = $dtExp->format('Y-m-d H:i:s');
    } catch (Throwable $e) {
        $inTs = strtotime($lastInboundRaw) ?: 0;
        if ($inTs < 1) {
            return sk_wa_cloud_evaluate_24h_window(null, $nowTs, $outTz);
        }
        $expTs = $inTs + 86400;
        $inIso = date('Y-m-d H:i:s', $inTs);
        $expIso = date('Y-m-d H:i:s', $expTs);
        $inDisp = $inIso;
        $expDisp = $expIso;
    }

    $rem = max(0, $expTs - $nowTs);
    $open = ($inTs > 0 && $nowTs <= $expTs);
    $hrs = intdiv($rem, 3600);
    $mins = intdiv($rem % 3600, 60);
    $remHuman = $open ? ($hrs . 'h ' . $mins . 'm') : '0m (Expired)';

    if ($open) {
        return [
            'last_inbound_at'        => $inIso,
            'last_inbound_display'   => $inDisp,
            'window_expires_at'      => $expIso,
            'window_expires_display' => $expDisp,
            'window_open'            => true,
            'status'                 => 'open',
            'status_label'           => 'OPEN (' . $remHuman . ' remaining)',
            'seconds_remaining'      => $rem,
            'remaining_human'        => $remHuman,
            'available_methods'      => [
                'Standalone Interactive Flow (NO template required — 24h window open)',
                'Free-form Text / Media / Interactive Messages',
                'Approved WhatsApp Template (optional inside 24h)',
            ],
            'reason' => '24-hour customer service window is OPEN until ' . $expDisp . '. Direct standalone WhatsApp Flow messages are permitted by Meta without requiring an approved template.',
        ];
    }

    return [
        'last_inbound_at'        => $inIso,
        'last_inbound_display'   => $inDisp,
        'window_expires_at'      => $expIso,
        'window_expires_display' => $expDisp,
        'window_open'            => false,
        'status'                 => 'closed',
        'status_label'           => 'CLOSED (Expired ' . $expDisp . ')',
        'seconds_remaining'      => 0,
        'remaining_human'        => $remHuman,
        'available_methods'      => [
            'Approved WhatsApp Template (24/7 — required after window expiry)',
            'Approved Template with Flow Button (opens Flow outside 24h window)',
        ],
        'reason' => '24-hour customer service window expired at ' . $expDisp . ' (last customer reply: ' . $inDisp . '). Meta rejects non-template Flow messages outside 24h with #131047 (Re-engagement message).',
    ];
}

/**
 * Inspect actual DB webhook timestamps & tenant template readiness for a phone number.
 *
 * @return array<string,mixed>
 */
function sk_wa_cloud_customer_window_status(string $phone, int $vendorId = 0, ?int $nowTs = null, string $metaFlowId = ''): array {
    $CI =& get_instance();
    $normPhone = sk_wa_cloud_normalize_phone($phone);
    if (!$CI || !isset($CI->db) || $normPhone === '') {
        $eval = sk_wa_cloud_evaluate_24h_window(null, $nowTs);
        $eval['customer_phone'] = $normPhone;
        $eval['conversation_id'] = 0;
        $eval['template_summary'] = ['approved_count' => 0, 'pending_count' => 0, 'rejected_count' => 0, 'flow_approved_count' => 0, 'flow_templates' => []];
        $eval['last_failure'] = null;
        return $eval;
    }

    $conv = null;
    if ($CI->db->table_exists('wa_cloud_conversations')) {
        $q = $CI->db->where('phone', $normPhone);
        if ($vendorId > 0 && $CI->db->field_exists('vendor_id', 'wa_cloud_conversations')) {
            $q->where('vendor_id', $vendorId);
        }
        $conv = $q->order_by('id', 'DESC')->limit(1)->get('wa_cloud_conversations')->row_array();
    }

    $convId = $conv ? (int)$conv['id'] : 0;
    $lastInboundRaw = '';
    if ($convId > 0 && $CI->db->table_exists('wa_cloud_messages')) {
        $inRow = $CI->db->select('created_at')
            ->where('conversation_id', $convId)
            ->where('direction', 'in')
            ->order_by('created_at', 'DESC')
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get('wa_cloud_messages')
            ->row_array();
        if ($inRow && !empty($inRow['created_at'])) {
            $lastInboundRaw = (string)$inRow['created_at'];
        }
    }
    if ($lastInboundRaw === '' && $conv && !empty($conv['last_inbound_at'])) {
        $lastInboundRaw = (string)$conv['last_inbound_at'];
    }

    $eval = sk_wa_cloud_evaluate_24h_window($lastInboundRaw !== '' ? $lastInboundRaw : null, $nowTs);
    $eval['customer_phone'] = $normPhone;
    $eval['customer_name'] = $conv ? (string)($conv['name'] ?? '') : '';
    $eval['conversation_id'] = $convId;

    // Template approval summary for this tenant
    $tplSummary = [
        'approved_count'      => 0,
        'pending_count'       => 0,
        'rejected_count'      => 0,
        'flow_approved_count' => 0,
        'flow_templates'      => [],
        'approved_templates'  => [],
    ];
    if ($CI->db->table_exists('wa_cloud_templates')) {
        $tq = $CI->db->from('wa_cloud_templates');
        if ($vendorId > 0 && $CI->db->field_exists('vendor_id', 'wa_cloud_templates')) {
            $tq->where('vendor_id', $vendorId);
        }
        $tplRows = $tq->order_by('name', 'ASC')->get()->result_array();
        foreach ($tplRows as $tr) {
            $st = strtoupper(trim((string)($tr['status'] ?? 'DRAFT')));
            if ($st === 'APPROVED') {
                $tplSummary['approved_count']++;
                $tplSummary['approved_templates'][] = [
                    'id'       => (int)$tr['id'],
                    'name'     => (string)$tr['name'],
                    'language' => (string)($tr['language'] ?? 'en'),
                    'category' => (string)($tr['category'] ?? 'UTILITY'),
                    'kind'     => (string)($tr['kind'] ?? 'text'),
                    'status'   => $st,
                ];
            } elseif ($st === 'PENDING') {
                $tplSummary['pending_count']++;
            } elseif (in_array($st, ['REJECTED', 'FAILED'], true)) {
                $tplSummary['rejected_count']++;
            }
            $btns = sk_wa_cloud_decode_buttons($tr['buttons_json'] ?? ($tr['meta_payload'] ?? ''));
            foreach ($btns as $b) {
                if (strtoupper((string)($b['type'] ?? '')) === 'FLOW') {
                    $bid = trim((string)($b['flow_id'] ?? ''));
                    $match = ($metaFlowId !== '' && $bid !== '' && $bid === $metaFlowId);
                    if ($st === 'APPROVED') {
                        $tplSummary['flow_approved_count']++;
                    }
                    $tplSummary['flow_templates'][] = [
                        'id'         => (int)$tr['id'],
                        'name'       => (string)$tr['name'],
                        'language'   => (string)($tr['language'] ?? 'en'),
                        'status'     => $st,
                        'flow_id'    => $bid,
                        'flow_match' => $match,
                    ];
                    break;
                }
            }
        }
    }
    $eval['template_summary'] = $tplSummary;

    // Last failed outbound message on this conversation (exact webhook/send failure reason)
    $lastFailure = null;
    if ($convId > 0 && $CI->db->table_exists('wa_cloud_messages')) {
        $fRow = $CI->db->select('id, type, wamid, body, status, error_text, created_at')
            ->where('conversation_id', $convId)
            ->where('direction', 'out')
            ->where('status', 'failed')
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get('wa_cloud_messages')
            ->row_array();
        if ($fRow) {
            $lastFailure = [
                'message_id' => (int)$fRow['id'],
                'type'       => (string)($fRow['type'] ?? ''),
                'wamid'      => (string)($fRow['wamid'] ?? ''),
                'error_text' => (string)($fRow['error_text'] ?? 'Send failed'),
                'created_at' => function_exists('sk_shift_datetime') ? sk_shift_datetime((string)$fRow['created_at'], 'Asia/Kolkata') : (string)$fRow['created_at'],
            ];
        }
    }
    $eval['last_failure'] = $lastFailure;
    return $eval;
}

/**
 * Graph call that keeps Meta error text. Used by template insights.
 *
 * @return array{ok:bool,http:int,data:array<string,mixed>,error:string}
 */
function sk_wa_cloud_graph_call(string $method, string $url, string $accessToken, ?array $body = null): array {
    $method = strtoupper($method);
    $ch = curl_init($url);
    $headers = ['Authorization: Bearer ' . $accessToken];
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_FOLLOWLOCATION => true,
    ];
    if ($body !== null && $method !== 'GET') {
        $headers[] = 'Content-Type: application/json';
        $opts[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    $opts[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $opts);
    $raw = curl_exec($ch);
    $curlErr = curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $decoded = is_string($raw) ? json_decode($raw, true) : null;
    $data = is_array($decoded) ? $decoded : [];
    $ok = $curlErr === '' && $code >= 200 && $code < 300;
    $error = '';
    if (!$ok) {
        if ($curlErr !== '') {
            $error = $curlErr;
        } elseif (!empty($data['error']['message'])) {
            $error = (string)$data['error']['message'];
            if (!empty($data['error']['error_user_msg'])) {
                $error .= ' ' . (string)$data['error']['error_user_msg'];
            }
        } else {
            $error = 'Meta request failed (HTTP ' . $code . ').';
        }
    }
    return ['ok' => $ok, 'http' => $code, 'data' => $data, 'error' => $error];
}

/**
 * Confirm template insights on the WABA. Meta cannot turn this off later.
 *
 * @return array{ok:bool,enabled:bool,error:string}
 */
function sk_wa_cloud_ensure_template_insights(array $cfg): array {
    $waba = trim((string)($cfg['waba_id'] ?? ''));
    $token = trim((string)($cfg['access_token'] ?? ''));
    $base = rtrim((string)($cfg['graph_base'] ?? 'https://graph.facebook.com/v21.0'), '/');
    if ($waba === '' || $token === '') {
        return ['ok' => false, 'enabled' => false, 'error' => 'WhatsApp Business Account or access token is missing.'];
    }

    $status = sk_wa_cloud_graph_call(
        'GET',
        $base . '/' . rawurlencode($waba) . '?fields=id,is_enabled_for_insights',
        $token
    );
    if ($status['ok'] && !empty($status['data']['is_enabled_for_insights'])) {
        return ['ok' => true, 'enabled' => true, 'error' => ''];
    }

    $enable = sk_wa_cloud_graph_call(
        'POST',
        $base . '/' . rawurlencode($waba) . '?is_enabled_for_insights=true',
        $token
    );
    if ($enable['ok']) {
        return ['ok' => true, 'enabled' => true, 'error' => ''];
    }

    $err = $enable['error'] !== '' ? $enable['error'] : ($status['error'] !== '' ? $status['error'] : 'Could not enable template insights.');
    return ['ok' => false, 'enabled' => false, 'error' => $err];
}

/**
 * Pull one template from Meta and refresh the local row.
 *
 * @return array{ok:bool,row:?array,error:string}
 */
function sk_wa_cloud_refresh_template_from_meta(array $row, array $cfg, ?int $vendorId = null): array {
    $metaId = trim((string)($row['meta_id'] ?? ''));
    $token = trim((string)($cfg['access_token'] ?? ''));
    $base = rtrim((string)($cfg['graph_base'] ?? 'https://graph.facebook.com/v21.0'), '/');
    if ($metaId === '' || $token === '') {
        return ['ok' => false, 'row' => $row, 'error' => ''];
    }

    $fields = 'id,name,language,status,category,previous_category,components,rejected_reason,quality_score';
    $res = sk_wa_cloud_graph_call(
        'GET',
        $base . '/' . rawurlencode($metaId) . '?fields=' . rawurlencode($fields),
        $token
    );
    if (!$res['ok'] || empty($res['data']['id'])) {
        return ['ok' => false, 'row' => $row, 'error' => $res['error']];
    }

    $CI =& get_instance();
    $CI->load->model('Sk_Whatsapp_cloud_model');
    $CI->Sk_Whatsapp_cloud_model->upsert_meta_template($res['data'], $vendorId);
    $fresh = $CI->Sk_Whatsapp_cloud_model->get_template((int)$row['id'], $vendorId !== null && $vendorId > 0 ? $vendorId : null);
    return ['ok' => true, 'row' => $fresh ?: $row, 'error' => ''];
}

/**
 * Sum Meta template analytics into totals, daily rows, and button clicks.
 *
 * @param array<string,mixed> $payload
 * @return array{sent:int,delivered:int,read:int,clicked:int,amount_spent:float,cost_per_delivered:?float,clicks:list<array<string,mixed>>,days:list<array<string,mixed>>}
 */
function sk_wa_cloud_aggregate_template_analytics(array $payload, string $templateId = ''): array {
    $totals = [
        'sent' => 0,
        'delivered' => 0,
        'read' => 0,
        'clicked' => 0,
        'amount_spent' => 0.0,
        'cost_per_delivered' => null,
        'clicks' => [],
        'days' => [],
    ];
    $clickMap = [];
    $dayMap = [];

    foreach ((array)($payload['data'] ?? []) as $block) {
        if (!is_array($block)) {
            continue;
        }
        foreach ((array)($block['data_points'] ?? []) as $point) {
            if (!is_array($point)) {
                continue;
            }
            $pointTpl = trim((string)($point['template_id'] ?? ''));
            if ($templateId !== '' && $pointTpl !== '' && $pointTpl !== $templateId) {
                continue;
            }
            $sent = (int)($point['sent'] ?? 0);
            $delivered = (int)($point['delivered'] ?? 0);
            $read = (int)($point['read'] ?? 0);
            $clicked = 0;
            $spent = 0.0;

            $clickItems = $point['clicked'] ?? [];
            if (is_numeric($clickItems)) {
                $clicked = (int)$clickItems;
            } elseif (is_array($clickItems)) {
                foreach ($clickItems as $click) {
                    if (!is_array($click)) {
                        continue;
                    }
                    $count = (int)($click['count'] ?? 0);
                    $clicked += $count;
                    $key = strtolower((string)($click['type'] ?? 'click')) . '|' . (string)($click['button_content'] ?? '');
                    if (!isset($clickMap[$key])) {
                        $clickMap[$key] = [
                            'type' => (string)($click['type'] ?? ''),
                            'button_content' => (string)($click['button_content'] ?? ''),
                            'count' => 0,
                        ];
                    }
                    $clickMap[$key]['count'] += $count;
                }
            }

            $costItems = $point['cost'] ?? [];
            if (is_numeric($costItems)) {
                $spent = (float)$costItems;
            } elseif (is_array($costItems)) {
                foreach ($costItems as $cost) {
                    if (!is_array($cost)) {
                        continue;
                    }
                    if (strtolower((string)($cost['type'] ?? '')) === 'amount_spent') {
                        $spent += (float)($cost['value'] ?? 0);
                    }
                }
            }

            $totals['sent'] += $sent;
            $totals['delivered'] += $delivered;
            $totals['read'] += $read;
            $totals['clicked'] += $clicked;
            $totals['amount_spent'] += $spent;

            $start = (int)($point['start'] ?? 0);
            $dayKey = $start > 0 ? (string)$start : '';
            if ($dayKey !== '') {
                if (!isset($dayMap[$dayKey])) {
                    $dayMap[$dayKey] = [
                        'date' => '',
                        'start' => $start,
                        'sent' => 0,
                        'delivered' => 0,
                        'read' => 0,
                        'clicked' => 0,
                        'amount_spent' => 0.0,
                    ];
                }
                $dayMap[$dayKey]['sent'] += $sent;
                $dayMap[$dayKey]['delivered'] += $delivered;
                $dayMap[$dayKey]['read'] += $read;
                $dayMap[$dayKey]['clicked'] += $clicked;
                $dayMap[$dayKey]['amount_spent'] += $spent;
            }
        }
    }

    if ($totals['delivered'] > 0 && $totals['amount_spent'] > 0) {
        $totals['cost_per_delivered'] = $totals['amount_spent'] / $totals['delivered'];
    }
    $totals['clicks'] = array_values($clickMap);
    ksort($dayMap);
    $totals['days'] = array_values($dayMap);
    return $totals;
}

/**
 * Fetch Meta template insights for one local template.
 *
 * @return array<string,mixed>
 */
function sk_wa_cloud_template_insights(array $row, array $cfg, int $days = 30): array {
    $days = in_array($days, [7, 30, 90], true) ? $days : 30;
    $empty = sk_wa_cloud_aggregate_template_analytics([]);
    $out = [
        'ok' => false,
        'enabled' => false,
        'error' => '',
        'days' => $days,
        'from' => '',
        'to' => '',
        'timezone' => '',
        'totals' => $empty,
    ];

    $metaId = trim((string)($row['meta_id'] ?? ''));
    $waba = trim((string)($cfg['waba_id'] ?? ''));
    $token = trim((string)($cfg['access_token'] ?? ''));
    $base = rtrim((string)($cfg['graph_base'] ?? 'https://graph.facebook.com/v21.0'), '/');
    if ($metaId === '') {
        $out['error'] = 'Insights appear after this template is submitted to Meta.';
        return $out;
    }
    if ($waba === '' || $token === '') {
        $out['error'] = 'Connect this shop WhatsApp number to load Meta insights.';
        return $out;
    }

    $enable = sk_wa_cloud_ensure_template_insights($cfg);
    $out['enabled'] = !empty($enable['enabled']);
    if (empty($enable['ok'])) {
        $out['error'] = $enable['error'];
        return $out;
    }

    $tz = new DateTimeZone('Asia/Kolkata');
    $to = new DateTime('today', $tz);
    $from = (clone $to)->modify('-' . ($days - 1) . ' days');
    $out['from'] = $from->format('Y-m-d');
    $out['to'] = $to->format('Y-m-d');

    $query = http_build_query([
        'start' => $out['from'],
        'end' => $out['to'],
        'granularity' => 'DAILY',
        'metric_types' => 'sent,delivered,read,clicked,cost',
        'template_ids' => '[' . $metaId . ']',
        'use_waba_timezone' => 'true',
    ]);
    $url = $base . '/' . rawurlencode($waba) . '/template_analytics?' . $query;
    $merged = ['data' => []];
    $pages = 0;
    while ($url !== '' && $pages < 5) {
        $pages++;
        $res = sk_wa_cloud_graph_call('GET', $url, $token);
        if (!$res['ok']) {
            $out['error'] = $res['error'] !== '' ? $res['error'] : 'Could not load template insights from Meta.';
            return $out;
        }
        foreach ((array)($res['data']['data'] ?? []) as $block) {
            $merged['data'][] = $block;
            if ($out['timezone'] === '' && !empty($block['waba_timezone'])) {
                $out['timezone'] = (string)$block['waba_timezone'];
            }
        }
        $next = trim((string)($res['data']['paging']['next'] ?? ''));
        $url = $next;
    }

    $out['ok'] = true;
    $out['totals'] = sk_wa_cloud_aggregate_template_analytics($merged, $metaId);
    $tzName = $out['timezone'] !== '' ? $out['timezone'] : 'Asia/Kolkata';
    try {
        $dayTz = new DateTimeZone($tzName);
    } catch (Exception $e) {
        $dayTz = new DateTimeZone('Asia/Kolkata');
        $out['timezone'] = 'Asia/Kolkata';
    }
    foreach ($out['totals']['days'] as &$dayRow) {
        $startTs = (int)($dayRow['start'] ?? 0);
        if ($startTs > 0) {
            $dt = new DateTime('@' . $startTs);
            $dt->setTimezone($dayTz);
            $dayRow['date'] = $dt->format('Y-m-d');
        }
    }
    unset($dayRow);
    return $out;
}
