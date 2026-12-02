<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Multi-vendor DB-driven AI sales workflow engine.
 * Rules come from MySQL only — no industry-hardcoded saree/jewellery/grocery flow.
 */

/** Canonical step keys the engine understands (vendors enable/order/rename freely). */
function sk_ai_workflow_canonical_steps(): array {
    return [
        'greeting'       => ['title' => 'Greeting & main menu', 'mandatory' => 1, 'tool_hint' => 'get_main_menu', 'prompt' => 'Greet the customer and show the main menu from get_main_menu. Use this shop\'s product_label — never invent another shop\'s catalog.'],
        'catalog'        => ['title' => 'Browse categories / catalog', 'mandatory' => 0, 'tool_hint' => 'get_categories,search_products', 'prompt' => 'When browsing, call get_categories then search_products for the chosen category. Show only this vendor\'s products.'],
        'offers'         => ['title' => 'Offers & deals', 'mandatory' => 0, 'tool_hint' => 'get_offers', 'prompt' => 'Show active offers for this shop only via get_offers.'],
        'search'         => ['title' => 'Search products', 'mandatory' => 0, 'tool_hint' => 'search_products', 'prompt' => 'Search this vendor\'s catalog with search_products. Never show another vendor\'s products.'],
        'variant_qty'    => ['title' => 'Select variant & quantity', 'mandatory' => 1, 'tool_hint' => 'check_stock', 'prompt' => 'Confirm variant/size/color and quantity. Check stock before adding to cart.'],
        'cart'           => ['title' => 'Cart review', 'mandatory' => 1, 'tool_hint' => 'add_cart_item,get_cart', 'prompt' => 'Add items then show get_cart summary. Do not skip cart review. To remove items, tell the customer to use the WhatsApp catalog cart — do not remove lines yourself.'],
        'address'        => ['title' => 'Delivery address', 'mandatory' => 1, 'tool_hint' => 'create_customer,update_customer', 'prompt' => 'Collect delivery details for this shop\'s order. Do not proceed to payment without an address when this step is mandatory.'],
        'confirm_order'  => ['title' => 'Confirm order (tenant view)', 'mandatory' => 1, 'tool_hint' => 'confirm_order_summary', 'prompt' => 'MANDATORY before payment: show full order summary for THIS tenant/shop (items, qty, prices, address, total) and a confirmation_code. Wait for the customer to reply with that exact code (or clear yes + code). Never invent products from another vendor.'],
        'payment'        => ['title' => 'Payment', 'mandatory' => 1, 'tool_hint' => 'create_order,create_payment_link', 'prompt' => 'Only after confirm_order succeeds: create_order(confirmed=true) then create_payment_link with the confirmation_code. Never mark paid from a customer claim alone.'],
        'track'          => ['title' => 'Track order', 'mandatory' => 0, 'tool_hint' => 'get_order_status', 'prompt' => 'Track orders belonging to this shop only.'],
        'human'          => ['title' => 'Human handoff', 'mandatory' => 0, 'tool_hint' => 'handover_to_human', 'prompt' => 'Hand over to a human teammate when asked or when the workflow is invalid.'],
    ];
}

/** Industry-neutral templates — same step keys, different product_label / welcome copy only. */
function sk_ai_workflow_industry_templates(): array {
    return [
        'generic' => [
            'name' => 'General retail',
            'product_label' => 'products',
            'welcome_text' => 'Welcome! Choose an option to continue.',
        ],
        'apparel' => [
            'name' => 'Apparel / fashion',
            'product_label' => 'outfits',
            'welcome_text' => 'Welcome to our fashion shop. Browse or search to get started.',
        ],
        'jewellery' => [
            'name' => 'Jewellery',
            'product_label' => 'jewellery',
            'welcome_text' => 'Welcome. Browse collections or search for a piece.',
        ],
        'grocery' => [
            'name' => 'Grocery / FMCG',
            'product_label' => 'items',
            'welcome_text' => 'Welcome to our store. Browse categories or search for items.',
        ],
        'electronics' => [
            'name' => 'Electronics',
            'product_label' => 'devices',
            'welcome_text' => 'Welcome. Browse or search our electronics catalog.',
        ],
        'saree' => [
            'name' => 'Sarees / textiles',
            'product_label' => 'sarees',
            'welcome_text' => 'Welcome. Browse or search our collection.',
        ],
    ];
}

/**
 * Deploy/boot entry: create all multi-vendor AI sales tables if missing.
 * Safe to call from constructors, Settings, and post-deploy hooks.
 */
function sk_app_ensure_deploy_schema(): void {
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    if (!function_exists('get_instance') || get_instance() === null) {
        return;
    }
    try {
        sk_ai_workflow_ensure_schema();
        if (function_exists('sk_wa_cloud_ensure_schema')) {
            sk_wa_cloud_ensure_schema();
        }
        if (function_exists('sk_wa_shop_rules_ensure_schema')) {
            sk_wa_shop_rules_ensure_schema();
        }
        if (function_exists('sk_wa_ai_ensure_vendor_schema')) {
            sk_wa_ai_ensure_vendor_schema();
        }
        $CI =& get_instance();
        if (isset($CI->load)) {
            $CI->load->helper(['sk_whatsapp', 'sk_tax', 'sk_delivery']);
        }
        if (function_exists('sk_tax_ensure_schema')) {
            sk_tax_ensure_schema();
        }
        if (function_exists('sk_delivery_ensure_schema')) {
            sk_delivery_ensure_schema();
        }
        if (function_exists('sk_whatsapp_ensure_owner_phones_schema')) {
            sk_whatsapp_ensure_owner_phones_schema();
        }
        if (isset($CI->load)) {
            if (!isset($CI->Sk_Vendor_meta_agent_model)) {
                $CI->load->model('Sk_Vendor_meta_agent_model');
            }
            if (isset($CI->Sk_Vendor_meta_agent_model) && method_exists($CI->Sk_Vendor_meta_agent_model, 'ensure_schema')) {
                $CI->Sk_Vendor_meta_agent_model->ensure_schema();
            }
        }
    } catch (Throwable $e) {
        if (function_exists('log_message')) {
            log_message('error', 'sk_app_ensure_deploy_schema: ' . $e->getMessage());
        }
    }
}

function sk_ai_workflow_ensure_schema(): void {
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $CI =& get_instance();
    if (!$CI->db->table_exists('vendor_ai_sales_workflows')) {
        $CI->db->query("CREATE TABLE `vendor_ai_sales_workflows` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    if (!$CI->db->table_exists('vendor_ai_sales_steps')) {
        $CI->db->query("CREATE TABLE `vendor_ai_sales_steps` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    if (!$CI->db->table_exists('vendor_payment_gateway_accounts')) {
        $CI->db->query("CREATE TABLE `vendor_payment_gateway_accounts` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `vendor_id` INT UNSIGNED NOT NULL,
            `provider` VARCHAR(24) NOT NULL DEFAULT 'razorpay',
            `mode` VARCHAR(16) NOT NULL DEFAULT 'test',
            `key_id` VARCHAR(128) NULL,
            `account_id` VARCHAR(64) NULL,
            `key_secret` VARCHAR(255) NULL,
            `webhook_secret` VARCHAR(255) NULL,
            `is_connected` TINYINT(1) NOT NULL DEFAULT 0,
            `use_platform_fallback` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL,
            `updated_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_vendor_provider` (`vendor_id`, `provider`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    if ($CI->db->table_exists('vendor_payment_gateway_accounts')) {
        if (!$CI->db->field_exists('account_id', 'vendor_payment_gateway_accounts')) {
            $CI->db->query('ALTER TABLE `vendor_payment_gateway_accounts` ADD COLUMN `account_id` VARCHAR(64) NULL AFTER `key_id`');
        }
    }
}

/**
 * Seed a vendor workflow from an industry template (or migrate legacy shop steps).
 * Returns workflow row + steps. Does not invent a flow when vendor_id invalid.
 */
function sk_ai_workflow_ensure_for_vendor(int $vendorId, string $templateKey = 'generic'): array {
    sk_ai_workflow_ensure_schema();
    if ($vendorId < 1) {
        return ['ok' => false, 'error' => 'VENDOR_REQUIRED', 'workflow' => null, 'steps' => []];
    }
    $CI =& get_instance();
    $existing = $CI->db->where('vendor_id', $vendorId)->where('is_active', 1)
        ->order_by('id', 'DESC')->limit(1)->get('vendor_ai_sales_workflows')->row_array();
    if ($existing) {
        $steps = sk_ai_workflow_load_steps((int)$existing['id']);
        if (!$steps) {
            sk_ai_workflow_seed_steps((int)$existing['id'], (string)$existing['industry_template']);
            $steps = sk_ai_workflow_load_steps((int)$existing['id']);
        }
        return ['ok' => true, 'error' => null, 'workflow' => $existing, 'steps' => $steps];
    }

    // Migrate labels from legacy vendor_wa_bot_rules when present.
    $legacy = null;
    if ($CI->db->table_exists('vendor_wa_bot_rules')) {
        $legacy = $CI->db->where('vendor_id', $vendorId)->get('vendor_wa_bot_rules')->row_array();
    }
    $templates = sk_ai_workflow_industry_templates();
    if (!isset($templates[$templateKey])) {
        $templateKey = 'generic';
    }
    $tpl = $templates[$templateKey];
    $productLabel = trim((string)($legacy['product_label'] ?? $tpl['product_label']));
    $welcome = trim((string)($legacy['welcome_text'] ?? $tpl['welcome_text']));
    if ($productLabel === '') {
        $productLabel = $tpl['product_label'];
    }
    $now = date('Y-m-d H:i:s');
    $CI->db->insert('vendor_ai_sales_workflows', [
        'vendor_id' => $vendorId,
        'name' => $tpl['name'],
        'industry_template' => $templateKey,
        'product_label' => $productLabel,
        'welcome_text' => $welcome,
        'is_active' => 1,
        'require_confirm_before_pay' => 1,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $wfId = (int)$CI->db->insert_id();
    sk_ai_workflow_seed_steps($wfId, $templateKey, $legacy);
    $workflow = $CI->db->where('id', $wfId)->get('vendor_ai_sales_workflows')->row_array();
    $steps = sk_ai_workflow_load_steps($wfId);
    return ['ok' => true, 'error' => null, 'workflow' => $workflow, 'steps' => $steps];
}

function sk_ai_workflow_seed_steps(int $workflowId, string $templateKey = 'generic', ?array $legacy = null): void {
    $CI =& get_instance();
    $canonical = sk_ai_workflow_canonical_steps();
    $legacyByKey = [];
    if ($legacy && !empty($legacy['steps_json'])) {
        $decoded = json_decode((string)$legacy['steps_json'], true);
        if (is_array($decoded)) {
            foreach ($decoded as $s) {
                if (!empty($s['key'])) {
                    $legacyByKey[(string)$s['key']] = $s;
                }
            }
        }
    }
    // Map legacy menu keys onto canonical keys.
    $order = ['greeting', 'catalog', 'offers', 'search', 'variant_qty', 'cart', 'address', 'confirm_order', 'payment', 'track', 'human'];
    $now = date('Y-m-d H:i:s');
    $i = 0;
    foreach ($order as $key) {
        $meta = $canonical[$key];
        $enabled = 1;
        $title = $meta['title'];
        if ($key === 'catalog' && isset($legacyByKey['catalog'])) {
            $enabled = !empty($legacyByKey['catalog']['enabled']) ? 1 : 0;
            $title = trim((string)($legacyByKey['catalog']['title'] ?? $title)) ?: $title;
        } elseif (isset($legacyByKey[$key])) {
            $enabled = !empty($legacyByKey[$key]['enabled']) ? 1 : 0;
            $title = trim((string)($legacyByKey[$key]['title'] ?? $title)) ?: $title;
        }
        // Always keep confirm_order + payment + greeting enabled/mandatory.
        if (in_array($key, ['greeting', 'confirm_order', 'payment', 'cart', 'address', 'variant_qty'], true)) {
            $enabled = 1;
        }
        $exists = $CI->db->where('workflow_id', $workflowId)->where('step_key', $key)->count_all_results('vendor_ai_sales_steps') > 0;
        if ($exists) {
            continue;
        }
        $CI->db->insert('vendor_ai_sales_steps', [
            'workflow_id' => $workflowId,
            'step_key' => $key,
            'title' => $title,
            'sort_order' => $i++,
            'enabled' => $enabled,
            'mandatory' => (int)$meta['mandatory'],
            'prompt_text' => $meta['prompt'],
            'tool_hint' => $meta['tool_hint'],
            'config_json' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}

function sk_ai_workflow_load_steps(int $workflowId): array {
    $CI =& get_instance();
    if ($workflowId < 1 || !$CI->db->table_exists('vendor_ai_sales_steps')) {
        return [];
    }
    $rows = $CI->db->where('workflow_id', $workflowId)->order_by('sort_order', 'ASC')->order_by('id', 'ASC')
        ->get('vendor_ai_sales_steps')->result_array();
    return is_array($rows) ? $rows : [];
}

/**
 * Load active workflow for vendor. If missing/invalid → stop + human assistance.
 *
 * @return array{ok:bool,error:?string,handoff:bool,workflow:?array,steps:array,enabled_steps:array,product_label:string,welcome_text:string}
 */
function sk_ai_workflow_for_vendor(int $vendorId): array {
    $base = [
        'ok' => false,
        'error' => null,
        'handoff' => false,
        'workflow' => null,
        'steps' => [],
        'enabled_steps' => [],
        'product_label' => 'products',
        'welcome_text' => '',
    ];
    if ($vendorId < 1) {
        $base['error'] = 'VENDOR_REQUIRED';
        $base['handoff'] = true;
        return $base;
    }
    $ensured = sk_ai_workflow_ensure_for_vendor($vendorId);
    if (empty($ensured['ok']) || empty($ensured['workflow'])) {
        $base['error'] = 'WORKFLOW_MISSING';
        $base['handoff'] = true;
        return $base;
    }
    $workflow = $ensured['workflow'];
    $steps = $ensured['steps'];
    $validation = sk_ai_workflow_validate($workflow, $steps);
    if (!$validation['ok']) {
        return array_merge($base, [
            'error' => $validation['error'],
            'handoff' => true,
            'workflow' => $workflow,
            'steps' => $steps,
        ]);
    }
    $enabled = array_values(array_filter($steps, static function ($s) {
        return !empty($s['enabled']);
    }));
    return [
        'ok' => true,
        'error' => null,
        'handoff' => false,
        'workflow' => $workflow,
        'steps' => $steps,
        'enabled_steps' => $enabled,
        'product_label' => trim((string)($workflow['product_label'] ?? 'products')) ?: 'products',
        'welcome_text' => trim((string)($workflow['welcome_text'] ?? '')),
    ];
}

function sk_ai_workflow_validate(?array $workflow, array $steps): array {
    if (!$workflow || empty($workflow['id'])) {
        return ['ok' => false, 'error' => 'WORKFLOW_MISSING'];
    }
    if (empty($workflow['is_active'])) {
        return ['ok' => false, 'error' => 'WORKFLOW_INACTIVE'];
    }
    if (!$steps) {
        return ['ok' => false, 'error' => 'STEPS_MISSING'];
    }
    $byKey = [];
    foreach ($steps as $s) {
        $k = (string)($s['step_key'] ?? '');
        if ($k === '') {
            continue;
        }
        $byKey[$k] = $s;
    }
    // Required structural steps for a safe multi-vendor sale.
    foreach (['greeting', 'confirm_order', 'payment'] as $req) {
        if (!isset($byKey[$req]) || empty($byKey[$req]['enabled'])) {
            return ['ok' => false, 'error' => 'MANDATORY_STEP_MISSING:' . $req];
        }
    }
    if (!empty($workflow['require_confirm_before_pay'])) {
        $confirmOrder = (int)($byKey['confirm_order']['sort_order'] ?? 0);
        $payment = (int)($byKey['payment']['sort_order'] ?? 0);
        if ($confirmOrder >= $payment) {
            return ['ok' => false, 'error' => 'CONFIRM_MUST_PRECEDE_PAYMENT'];
        }
    }
    return ['ok' => true, 'error' => null];
}

/** Build Meta BA / LLM skill instructions from DB steps (industry-neutral). */
function sk_ai_workflow_build_skill_instructions(int $vendorId, string $shopName = 'Shop'): string {
    $wf = sk_ai_workflow_for_vendor($vendorId);
    if (!$wf['ok']) {
        return "CRITICAL: This shop's sales workflow is missing or invalid (" . ($wf['error'] ?? 'unknown') . "). "
            . "Do NOT sell products or create payment links. Call handover_to_human and tell the customer a teammate will help.";
    }
    $label = $wf['product_label'];
    $lines = [];
    $lines[] = "You are the sales assistant for \"{$shopName}\" only (vendor_id={$vendorId}).";
    $lines[] = "Sell only this shop's {$label}. Never show or sell another vendor's products.";
    $lines[] = "Follow these database-configured steps IN ORDER. Do not skip mandatory steps.";
    $n = 1;
    foreach ($wf['enabled_steps'] as $step) {
        $title = trim((string)($step['title'] ?? $step['step_key']));
        $prompt = trim((string)($step['prompt_text'] ?? ''));
        $tools = trim((string)($step['tool_hint'] ?? ''));
        $mand = !empty($step['mandatory']) ? 'MANDATORY' : 'optional';
        $lines[] = "STEP {$n} — {$title} [{$mand}] (key={$step['step_key']})"
            . ($tools !== '' ? " tools: {$tools}." : '.')
            . ($prompt !== '' ? " {$prompt}" : '');
        $n++;
    }
    $lines[] = "Before payment: always complete confirm_order — show tenant order view and confirmation_code; customer must confirm.";
    $lines[] = "Payment tools must receive confirmation_code. Never mark an order paid from a customer message alone.";
    if ($wf['welcome_text'] !== '') {
        $lines[] = "Welcome text for this shop: " . $wf['welcome_text'];
    }
    return implode("\n", $lines);
}

/** Menu steps for WhatsApp interactive list (catalog/offers/search/track/human). */
function sk_ai_workflow_menu_steps(int $vendorId): array {
    $wf = sk_ai_workflow_for_vendor($vendorId);
    $menuKeys = ['catalog', 'offers', 'search', 'track', 'human'];
    $out = [];
    if (!$wf['ok']) {
        return $out;
    }
    foreach ($wf['enabled_steps'] as $step) {
        $key = (string)($step['step_key'] ?? '');
        if (in_array($key, $menuKeys, true)) {
            $out[] = [
                'key' => $key,
                'title' => (string)($step['title'] ?? $key),
                'enabled' => 1,
            ];
        }
    }
    return $out;
}

function sk_ai_workflow_save(int $vendorId, array $payload): array {
    sk_ai_workflow_ensure_schema();
    if ($vendorId < 1) {
        return ['ok' => false, 'message' => 'Vendor required.'];
    }
    $CI =& get_instance();
    $now = date('Y-m-d H:i:s');
    $ensured = sk_ai_workflow_ensure_for_vendor($vendorId, (string)($payload['industry_template'] ?? 'generic'));
    $wf = $ensured['workflow'];
    if (!$wf) {
        return ['ok' => false, 'message' => 'Could not create workflow.'];
    }
    $wfId = (int)$wf['id'];
    $update = [
        'name' => trim((string)($payload['name'] ?? $wf['name'])) ?: 'Default sales flow',
        'industry_template' => trim((string)($payload['industry_template'] ?? $wf['industry_template'])) ?: 'generic',
        'product_label' => substr(trim((string)($payload['product_label'] ?? 'products')) ?: 'products', 0, 40),
        'welcome_text' => substr(trim((string)($payload['welcome_text'] ?? '')), 0, 500),
        'require_confirm_before_pay' => !empty($payload['require_confirm_before_pay']) ? 1 : 0,
        'is_active' => 1,
        'updated_at' => $now,
    ];
    $CI->db->where('id', $wfId)->update('vendor_ai_sales_workflows', $update);

    $stepsIn = is_array($payload['steps'] ?? null) ? $payload['steps'] : [];
    if ($stepsIn) {
        $canonical = sk_ai_workflow_canonical_steps();
        $order = 0;
        foreach ($stepsIn as $s) {
            $key = trim((string)($s['step_key'] ?? $s['key'] ?? ''));
            if ($key === '' || !isset($canonical[$key])) {
                continue;
            }
            $enabled = !empty($s['enabled']) ? 1 : 0;
            $mandatory = array_key_exists('mandatory', $s)
                ? (!empty($s['mandatory']) ? 1 : 0)
                : (int)$canonical[$key]['mandatory'];
            if (in_array($key, ['greeting', 'confirm_order', 'payment'], true)) {
                $enabled = 1;
                $mandatory = 1;
            }
            $row = [
                'title' => substr(trim((string)($s['title'] ?? $canonical[$key]['title'])) ?: $canonical[$key]['title'], 0, 80),
                'sort_order' => isset($s['sort_order']) ? (int)$s['sort_order'] : $order,
                'enabled' => $enabled,
                'mandatory' => $mandatory,
                'prompt_text' => (string)($s['prompt_text'] ?? $canonical[$key]['prompt']),
                'tool_hint' => (string)($s['tool_hint'] ?? $canonical[$key]['tool_hint']),
                'updated_at' => $now,
            ];
            $exists = $CI->db->where('workflow_id', $wfId)->where('step_key', $key)->get('vendor_ai_sales_steps')->row_array();
            if ($exists) {
                $CI->db->where('id', (int)$exists['id'])->update('vendor_ai_sales_steps', $row);
            } else {
                $row['workflow_id'] = $wfId;
                $row['step_key'] = $key;
                $row['created_at'] = $now;
                $CI->db->insert('vendor_ai_sales_steps', $row);
            }
            $order++;
        }
    }

    // Keep legacy shop menu in sync for welcome interactive.
    if (function_exists('sk_wa_shop_rules_save')) {
        $menu = [];
        foreach (sk_ai_workflow_menu_steps($vendorId) as $m) {
            $menu[] = $m;
        }
        // Preserve address/payment toggles as enabled for checkout.
        $menu[] = ['key' => 'address', 'title' => 'Delivery address', 'enabled' => 1];
        $menu[] = ['key' => 'payment', 'title' => 'Payment', 'enabled' => 1];
        sk_wa_shop_rules_save($vendorId, [
            'product_label' => $update['product_label'],
            'welcome_text' => $update['welcome_text'],
            'steps' => $menu,
        ]);
    }

    $fresh = sk_ai_workflow_for_vendor($vendorId);
    if (!$fresh['ok']) {
        return ['ok' => false, 'message' => 'Saved but workflow invalid: ' . ($fresh['error'] ?? '')];
    }
    return ['ok' => true, 'message' => 'AI sales workflow saved.', 'workflow' => $fresh];
}

/** Conversation state helpers for confirm-before-pay. */
function sk_ai_workflow_make_confirmation_code(int $vendorId, int $orderId = 0): string {
    $raw = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
    return 'C' . $vendorId . '-' . ($orderId > 0 ? $orderId . '-' : '') . $raw;
}

function sk_ai_workflow_store_confirmation(int $conversationId, string $code, array $summary): void {
    if ($conversationId < 1 || $code === '') {
        return;
    }
    $CI =& get_instance();
    if (!$CI->db->table_exists('wa_cloud_conversations')) {
        return;
    }
    $row = $CI->db->where('id', $conversationId)->get('wa_cloud_conversations')->row_array();
    $state = [];
    if ($row && !empty($row['agent_state'])) {
        $decoded = json_decode((string)$row['agent_state'], true);
        if (is_array($decoded)) {
            $state = $decoded;
        }
    }
    $state['confirm_before_pay'] = [
        'code' => $code,
        'summary' => $summary,
        'created_at' => date('c'),
        'verified' => false,
    ];
    $CI->db->where('id', $conversationId)->update('wa_cloud_conversations', [
        'agent_state' => json_encode($state),
    ]);
}

function sk_ai_workflow_verify_confirmation(int $conversationId, string $code, int $vendorId): array {
    if ($conversationId < 1 || trim($code) === '') {
        return ['ok' => false, 'error' => 'CODE_REQUIRED'];
    }
    $CI =& get_instance();
    $row = $CI->db->where('id', $conversationId)->get('wa_cloud_conversations')->row_array();
    if (!$row) {
        return ['ok' => false, 'error' => 'CONVERSATION_NOT_FOUND'];
    }
    if ((int)($row['vendor_id'] ?? 0) !== $vendorId) {
        return ['ok' => false, 'error' => 'TENANT_MISMATCH'];
    }
    $state = json_decode((string)($row['agent_state'] ?? ''), true);
    $pending = is_array($state) ? ($state['confirm_before_pay'] ?? null) : null;
    if (!is_array($pending) || empty($pending['code'])) {
        return ['ok' => false, 'error' => 'NO_PENDING_CONFIRMATION'];
    }
    if (!hash_equals(strtoupper((string)$pending['code']), strtoupper(trim($code)))) {
        return ['ok' => false, 'error' => 'CODE_MISMATCH'];
    }
    $state['confirm_before_pay']['verified'] = true;
    $state['confirm_before_pay']['verified_at'] = date('c');
    $CI->db->where('id', $conversationId)->update('wa_cloud_conversations', [
        'agent_state' => json_encode($state),
    ]);
    return ['ok' => true, 'error' => null, 'summary' => $pending['summary'] ?? []];
}

function sk_ai_workflow_confirmation_verified(int $conversationId, int $vendorId): bool {
    $CI =& get_instance();
    $row = $CI->db->where('id', $conversationId)->get('wa_cloud_conversations')->row_array();
    if (!$row || (int)($row['vendor_id'] ?? 0) !== $vendorId) {
        return false;
    }
    $state = json_decode((string)($row['agent_state'] ?? ''), true);
    $pending = is_array($state) ? ($state['confirm_before_pay'] ?? null) : null;
    return is_array($pending) && !empty($pending['verified']);
}

/** Resolve Razorpay settings: vendor connect first, else platform fallback. */
function sk_ai_payment_gateway_settings(int $vendorId, ?array $platformSettings = null): array {
    sk_ai_workflow_ensure_schema();
    $CI =& get_instance();
    if ($platformSettings === null) {
        if (!isset($CI->Sk_Admin_model)) {
            $CI->load->model('Sk_Admin_model');
        }
        $platformSettings = $CI->Sk_Admin_model->get_settings();
    }
    $out = [
        'razorpay_key_id' => trim((string)($platformSettings['razorpay_key_id'] ?? '')),
        'razorpay_key_secret' => trim((string)($platformSettings['razorpay_key_secret'] ?? '')),
        'razorpay_webhook_secret' => trim((string)($platformSettings['razorpay_webhook_secret'] ?? '')),
        'razorpay_mode' => trim((string)($platformSettings['razorpay_mode'] ?? 'test')),
        'razorpay_account_id' => '',
        'source' => 'platform',
        'vendor_connected' => false,
    ];
    if ($vendorId < 1) {
        return $out;
    }
    $row = $CI->db->where('vendor_id', $vendorId)->where('provider', 'razorpay')
        ->get('vendor_payment_gateway_accounts')->row_array();
    if (!$row) {
        return $out;
    }
    if (!empty($row['is_connected']) && trim((string)($row['key_id'] ?? '')) !== '' && trim((string)($row['key_secret'] ?? '')) !== '') {
        $out['razorpay_key_id'] = trim((string)$row['key_id']);
        $out['razorpay_key_secret'] = trim((string)$row['key_secret']);
        if (trim((string)($row['webhook_secret'] ?? '')) !== '') {
            $out['razorpay_webhook_secret'] = trim((string)$row['webhook_secret']);
        }
        $out['razorpay_mode'] = trim((string)($row['mode'] ?? 'test')) ?: 'test';
        $out['razorpay_account_id'] = trim((string)($row['account_id'] ?? ''));
        $out['source'] = 'vendor';
        $out['vendor_connected'] = true;
        return $out;
    }
    if (empty($row['use_platform_fallback'])) {
        $out['razorpay_key_id'] = '';
        $out['razorpay_key_secret'] = '';
        $out['source'] = 'none';
    }
    return $out;
}

function sk_ai_payment_gateway_get(int $vendorId): array {
    sk_ai_workflow_ensure_schema();
    $CI =& get_instance();
    $row = $CI->db->where('vendor_id', $vendorId)->where('provider', 'razorpay')
        ->get('vendor_payment_gateway_accounts')->row_array();
    if (!$row) {
        return [
            'vendor_id' => $vendorId,
            'provider' => 'razorpay',
            'mode' => 'test',
            'key_id' => '',
            'account_id' => '',
            'key_secret' => '',
            'webhook_secret' => '',
            'is_connected' => 0,
            'use_platform_fallback' => 0,
            'has_key_secret' => false,
            'has_webhook_secret' => false,
        ];
    }
    $row['has_key_secret'] = trim((string)($row['key_secret'] ?? '')) !== '';
    $row['has_webhook_secret'] = trim((string)($row['webhook_secret'] ?? '')) !== '';
    // Never expose raw secrets to views — blank them for display.
    $row['key_secret_display'] = '';
    $row['webhook_secret_display'] = '';
    return $row;
}

function sk_ai_payment_gateway_save(int $vendorId, array $payload): array {
    sk_ai_workflow_ensure_schema();
    if ($vendorId < 1) {
        return ['ok' => false, 'message' => 'Vendor required.'];
    }
    $CI =& get_instance();
    $now = date('Y-m-d H:i:s');
    $existing = $CI->db->where('vendor_id', $vendorId)->where('provider', 'razorpay')
        ->get('vendor_payment_gateway_accounts')->row_array();
    $keyId = trim((string)($payload['key_id'] ?? ''));
    $accountId = preg_replace('/[^A-Za-z0-9_\-]/', '', trim((string)($payload['account_id'] ?? ''))) ?: '';
    $keySecret = trim((string)($payload['key_secret'] ?? ''));
    $webhook = trim((string)($payload['webhook_secret'] ?? ''));
    $mode = strtolower(trim((string)($payload['mode'] ?? 'test'))) === 'live' ? 'live' : 'test';
    $useFallback = !empty($payload['use_platform_fallback']) ? 1 : 0;

    $data = [
        'mode' => $mode,
        'use_platform_fallback' => $useFallback,
        'updated_at' => $now,
    ];
    if ($keyId !== '') {
        $data['key_id'] = $keyId;
    }
    if (array_key_exists('account_id', $payload)) {
        $data['account_id'] = $accountId !== '' ? $accountId : null;
    }
    if ($keySecret !== '') {
        $data['key_secret'] = $keySecret;
    }
    if ($webhook !== '') {
        $data['webhook_secret'] = $webhook;
    }
    $finalKeyId = $data['key_id'] ?? ($existing['key_id'] ?? '');
    $finalSecret = $data['key_secret'] ?? ($existing['key_secret'] ?? '');
    $data['is_connected'] = (trim((string)$finalKeyId) !== '' && trim((string)$finalSecret) !== '') ? 1 : 0;

    if ($existing) {
        $CI->db->where('id', (int)$existing['id'])->update('vendor_payment_gateway_accounts', $data);
    } else {
        $data['vendor_id'] = $vendorId;
        $data['provider'] = 'razorpay';
        $data['key_id'] = $keyId;
        $data['account_id'] = $accountId !== '' ? $accountId : null;
        $data['key_secret'] = $keySecret !== '' ? $keySecret : null;
        $data['webhook_secret'] = $webhook !== '' ? $webhook : null;
        $data['created_at'] = $now;
        $CI->db->insert('vendor_payment_gateway_accounts', $data);
    }
    return ['ok' => true, 'message' => $data['is_connected'] ? 'Payment gateway connected.' : 'Payment settings saved (not fully connected).'];
}
