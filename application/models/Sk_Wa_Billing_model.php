<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Phone-number-wise WhatsApp, AI Agent, and Meta Business Agent billing & usage model.
 * All billing data is strictly isolated by tenant_id (vendor_id) and phone_number_id.
 */
class Sk_Wa_Billing_model extends CI_Model {

    public function ensure_schema(): void {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        if (!$this->db->table_exists('whatsapp_usage_events')) {
            $this->db->query("CREATE TABLE `whatsapp_usage_events` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `tenant_id` INT UNSIGNED NOT NULL,
                `waba_id` VARCHAR(128) NULL,
                `phone_number_id` VARCHAR(128) NOT NULL,
                `customer_wa_id` VARCHAR(64) NULL,
                `meta_message_id` VARCHAR(191) NOT NULL,
                `direction` VARCHAR(16) NOT NULL DEFAULT 'inbound',
                `message_type` VARCHAR(32) NOT NULL DEFAULT 'text',
                `pricing_category` VARCHAR(32) NOT NULL DEFAULT 'service',
                `delivery_status` VARCHAR(32) NOT NULL DEFAULT 'received',
                `is_billable` TINYINT(1) NOT NULL DEFAULT 0,
                `event_timestamp` DATETIME NOT NULL,
                `created_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_wa_event_msg_dir` (`meta_message_id`, `direction`),
                KEY `idx_wa_event_tenant_phone` (`tenant_id`, `phone_number_id`, `event_timestamp`),
                KEY `idx_wa_event_waba` (`waba_id`, `pricing_category`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        if (!$this->db->table_exists('ai_agent_usage')) {
            $this->db->query("CREATE TABLE `ai_agent_usage` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `tenant_id` INT UNSIGNED NOT NULL,
                `waba_id` VARCHAR(128) NULL,
                `phone_number_id` VARCHAR(128) NOT NULL,
                `conversation_id` INT UNSIGNED NULL,
                `customer_wa_id` VARCHAR(64) NULL,
                `customer_message_ref` VARCHAR(191) NULL,
                `agent_id` VARCHAR(128) NULL,
                `provider` VARCHAR(32) NOT NULL,
                `model` VARCHAR(128) NOT NULL,
                `ai_request_count` INT UNSIGNED NOT NULL DEFAULT 1,
                `input_tokens` INT UNSIGNED NOT NULL DEFAULT 0,
                `cached_input_tokens` INT UNSIGNED NOT NULL DEFAULT 0,
                `output_tokens` INT UNSIGNED NOT NULL DEFAULT 0,
                `total_tokens` INT UNSIGNED NOT NULL DEFAULT 0,
                `tool_call_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `processing_duration_ms` INT UNSIGNED NOT NULL DEFAULT 0,
                `provider_cost` DECIMAL(14,6) NOT NULL DEFAULT 0.000000,
                `currency` VARCHAR(8) NOT NULL DEFAULT 'USD',
                `inr_cost` DECIMAL(14,4) NOT NULL DEFAULT 0.0000,
                `exchange_rate` DECIMAL(12,6) NOT NULL DEFAULT 1.000000,
                `ai_response_preview` VARCHAR(500) NULL,
                `execution_status` VARCHAR(24) NOT NULL DEFAULT 'success',
                `idempotency_key` VARCHAR(191) NULL,
                `created_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_ai_idempotency` (`idempotency_key`),
                KEY `idx_ai_tenant_phone` (`tenant_id`, `phone_number_id`, `created_at`),
                KEY `idx_ai_provider_model` (`provider`, `model`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        if (!$this->db->table_exists('meta_pricing_usage')) {
            $this->db->query("CREATE TABLE `meta_pricing_usage` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `tenant_id` INT UNSIGNED NOT NULL,
                `waba_id` VARCHAR(128) NOT NULL,
                `phone_number_id` VARCHAR(128) NOT NULL,
                `reporting_period` VARCHAR(16) NOT NULL,
                `pricing_category` VARCHAR(32) NOT NULL,
                `message_volume` INT UNSIGNED NOT NULL DEFAULT 0,
                `billable_volume` INT UNSIGNED NOT NULL DEFAULT 0,
                `free_service_volume` INT UNSIGNED NOT NULL DEFAULT 0,
                `usage_cost` DECIMAL(14,6) NOT NULL DEFAULT 0.000000,
                `currency` VARCHAR(8) NOT NULL DEFAULT 'INR',
                `source` VARCHAR(64) NOT NULL DEFAULT 'meta_analytics',
                `synced_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_meta_pricing` (`tenant_id`, `waba_id`, `phone_number_id`, `reporting_period`, `pricing_category`, `source`),
                KEY `idx_meta_pricing_period` (`tenant_id`, `reporting_period`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        if (!$this->db->table_exists('billing_sync_logs')) {
            $this->db->query("CREATE TABLE `billing_sync_logs` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `tenant_id` INT UNSIGNED NOT NULL,
                `waba_id` VARCHAR(128) NULL,
                `sync_type` VARCHAR(48) NOT NULL,
                `reporting_period` VARCHAR(32) NULL,
                `sync_status` VARCHAR(24) NOT NULL DEFAULT 'success',
                `error_message` TEXT NULL,
                `synced_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_sync_tenant` (`tenant_id`, `synced_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        if (!$this->db->table_exists('ai_provider_pricing')) {
            $this->db->query("CREATE TABLE `ai_provider_pricing` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `provider` VARCHAR(32) NOT NULL,
                `model` VARCHAR(128) NOT NULL,
                `input_rate_per_1m` DECIMAL(12,6) NOT NULL DEFAULT 0.000000,
                `cached_input_rate_per_1m` DECIMAL(12,6) NOT NULL DEFAULT 0.000000,
                `output_rate_per_1m` DECIMAL(12,6) NOT NULL DEFAULT 0.000000,
                `currency` VARCHAR(8) NOT NULL DEFAULT 'USD',
                `effective_from` DATE NOT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_provider_model_date` (`provider`, `model`, `effective_from`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        if (!$this->db->table_exists('billing_exchange_rates')) {
            $this->db->query("CREATE TABLE `billing_exchange_rates` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `from_currency` VARCHAR(8) NOT NULL,
                `to_currency` VARCHAR(8) NOT NULL DEFAULT 'INR',
                `rate` DECIMAL(12,6) NOT NULL,
                `effective_date` DATE NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_fx_pair_date` (`from_currency`, `to_currency`, `effective_date`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        if (!$this->db->table_exists('meta_messaging_analytics')) {
            $this->db->query("CREATE TABLE `meta_messaging_analytics` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `tenant_id` INT UNSIGNED NOT NULL,
                `waba_id` VARCHAR(128) NOT NULL,
                `phone_number_id` VARCHAR(128) NULL,
                `metric_date` DATE NOT NULL,
                `sent_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `delivered_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `read_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `synced_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_meta_msg_analytics` (`tenant_id`, `waba_id`, `metric_date`),
                KEY `idx_meta_msg_tenant_date` (`tenant_id`, `metric_date`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        if (!$this->db->table_exists('product_module_usage')) {
            $this->db->query("CREATE TABLE `product_module_usage` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `tenant_id` INT UNSIGNED NOT NULL,
                `waba_id` VARCHAR(128) NULL,
                `phone_number_id` VARCHAR(128) NOT NULL,
                `module_key` VARCHAR(48) NOT NULL,
                `source_ref_id` VARCHAR(128) NULL,
                `meta_message_id` VARCHAR(191) NULL,
                `usage_count` INT UNSIGNED NOT NULL DEFAULT 1,
                `estimated_cost` DECIMAL(14,4) NOT NULL DEFAULT 0.0000,
                `currency` VARCHAR(8) NOT NULL DEFAULT 'INR',
                `billing_period` VARCHAR(16) NOT NULL,
                `created_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_module_msg` (`tenant_id`, `phone_number_id`, `module_key`, `meta_message_id`),
                KEY `idx_module_tenant_period` (`tenant_id`, `billing_period`, `module_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        $this->_seed_default_pricing();
    }

    private function _seed_default_pricing(): void {
        $count = (int)$this->db->count_all('ai_provider_pricing');
        if ($count === 0) {
            $today = '2026-01-01';
            $rows = [
                ['openai', 'gpt-4o-mini', 0.150000, 0.075000, 0.600000, 'USD', $today, 1],
                ['openai', 'gpt-4o', 2.500000, 1.250000, 10.000000, 'USD', $today, 1],
                ['openai', 'gpt-4.1-mini', 0.400000, 0.100000, 1.600000, 'USD', $today, 1],
                ['gemini', 'gemini-2.5-flash', 0.150000, 0.037500, 0.600000, 'USD', $today, 1],
                ['gemini', 'gemini-2.0-flash', 0.100000, 0.025000, 0.400000, 'USD', $today, 1],
                ['gemini', 'gemini-2.5-pro', 1.250000, 0.312500, 10.000000, 'USD', $today, 1],
            ];
            foreach ($rows as $r) {
                $this->db->query(
                    "INSERT IGNORE INTO `ai_provider_pricing` (`provider`,`model`,`input_rate_per_1m`,`cached_input_rate_per_1m`,`output_rate_per_1m`,`currency`,`effective_from`,`is_active`) VALUES (?,?,?,?,?,?,?,?)",
                    $r
                );
            }
        }

        $fxCount = (int)$this->db->count_all('billing_exchange_rates');
        if ($fxCount === 0) {
            $this->db->query(
                "INSERT IGNORE INTO `billing_exchange_rates` (`from_currency`,`to_currency`,`rate`,`effective_date`) VALUES ('USD','INR',85.000000,'2026-01-01'),('INR','INR',1.000000,'2026-01-01')"
            );
        }
    }

    /**
     * Formula:
     * AI Cost = ((Non-Cached Input Tokens / 1,000,000) * Input Rate)
     *         + ((Cached Input Tokens / 1,000,000) * Cached Input Rate)
     *         + ((Output Tokens / 1,000,000) * Output Rate)
     */
    public static function calculate_ai_cost(
        int $inputTokens,
        int $outputTokens,
        float $inputRatePer1m,
        float $outputRatePer1m,
        int $cachedInputTokens = 0,
        float $cachedInputRatePer1m = 0.0
    ): float {
        $inputTokens = max(0, $inputTokens);
        $cachedInputTokens = max(0, min($cachedInputTokens, $inputTokens));
        $billableInput = $inputTokens - $cachedInputTokens;
        $outputTokens = max(0, $outputTokens);

        $cost = (($billableInput / 1000000.0) * $inputRatePer1m)
            + (($cachedInputTokens / 1000000.0) * $cachedInputRatePer1m)
            + (($outputTokens / 1000000.0) * $outputRatePer1m);

        return round($cost, 6);
    }

    public static function compute_operating_total(
        float $metaWhatsappCost,
        float $openaiCost,
        float $geminiCost,
        float $metaBusinessAgentCost = 0.0
    ): float {
        return round(
            max(0.0, $metaWhatsappCost)
            + max(0.0, $openaiCost)
            + max(0.0, $geminiCost)
            + max(0.0, $metaBusinessAgentCost),
            4
        );
    }

    public static function status_rank(string $status): int {
        $map = [
            'queued' => 0,
            'received' => 0,
            'sent' => 1,
            'delivered' => 2,
            'read' => 3,
            'played' => 4,
            'failed' => 5,
        ];
        return $map[strtolower(trim($status))] ?? 0;
    }

    public static function should_advance_status(string $currentStatus, string $newStatus): bool {
        $cur = strtolower(trim($currentStatus));
        $new = strtolower(trim($newStatus));
        if ($cur === $new) {
            return false;
        }
        if ($new === 'failed') {
            return !in_array($cur, ['delivered', 'read', 'played'], true);
        }
        return self::status_rank($new) > self::status_rank($cur);
    }

    public static function compute_delivery_rates(int $sent, int $delivered, int $read, int $failed): array {
        $denom = max(1, $sent);
        return [
            'delivery_rate' => $sent > 0 ? round(($delivered / $denom) * 100, 2) : 0.0,
            'read_rate' => $sent > 0 ? round(($read / $denom) * 100, 2) : 0.0,
            'failure_rate' => $sent > 0 ? round(($failed / $denom) * 100, 2) : 0.0,
        ];
    }

    public static function normalize_pricing_category(string $category): string {
        $c = strtolower(trim($category));
        if (in_array($c, ['marketing', 'utility', 'authentication', 'service'], true)) {
            return $c;
        }
        if (strpos($c, 'auth') !== false) {
            return 'authentication';
        }
        if (strpos($c, 'market') !== false) {
            return 'marketing';
        }
        if (strpos($c, 'util') !== false) {
            return 'utility';
        }
        return 'service';
    }

    public function get_exchange_rate(string $fromCurrency, string $toCurrency = 'INR', ?string $date = null): float {
        $from = strtoupper(trim($fromCurrency ?: 'USD'));
        $to = strtoupper(trim($toCurrency ?: 'INR'));
        if ($from === $to) {
            return 1.0;
        }
        $date = $date ?: date('Y-m-d');
        $row = $this->db->where('from_currency', $from)
            ->where('to_currency', $to)
            ->where('effective_date <=', $date)
            ->order_by('effective_date', 'DESC')
            ->limit(1)
            ->get('billing_exchange_rates')
            ->row_array();
        if ($row && (float)$row['rate'] > 0) {
            return (float)$row['rate'];
        }
        return $from === 'USD' && $to === 'INR' ? 85.0 : 1.0;
    }

    public function resolve_model_pricing(string $provider, string $model, ?string $date = null): array {
        $provider = strtolower(trim($provider));
        $model = trim($model);
        $date = $date ?: date('Y-m-d');

        $row = $this->db->where('provider', $provider)
            ->where('model', $model)
            ->where('is_active', 1)
            ->where('effective_from <=', $date)
            ->order_by('effective_from', 'DESC')
            ->limit(1)
            ->get('ai_provider_pricing')
            ->row_array();

        if ($row) {
            return $row;
        }

        // Fallback to any active model for that provider
        $fallback = $this->db->where('provider', $provider)
            ->where('is_active', 1)
            ->order_by('effective_from', 'DESC')
            ->limit(1)
            ->get('ai_provider_pricing')
            ->row_array();

        return $fallback ?: [
            'provider' => $provider,
            'model' => $model,
            'input_rate_per_1m' => 0.15,
            'cached_input_rate_per_1m' => 0.0,
            'output_rate_per_1m' => 0.60,
            'currency' => 'USD',
        ];
    }

    public function record_whatsapp_event(array $event): bool {
        $this->ensure_schema();
        $metaMessageId = trim((string)($event['meta_message_id'] ?? ''));
        $phoneNumberId = trim((string)($event['phone_number_id'] ?? ''));
        $tenantId = (int)($event['tenant_id'] ?? 0);
        if ($metaMessageId === '' || $phoneNumberId === '' || $tenantId <= 0) {
            return false;
        }
        $direction = ($event['direction'] ?? 'inbound') === 'outbound' ? 'outbound' : 'inbound';
        $now = date('Y-m-d H:i:s');
        $ts = !empty($event['event_timestamp']) ? (string)$event['event_timestamp'] : $now;

        $sql = "INSERT INTO `whatsapp_usage_events`
            (`tenant_id`,`waba_id`,`phone_number_id`,`customer_wa_id`,`meta_message_id`,`direction`,`message_type`,`pricing_category`,`delivery_status`,`is_billable`,`event_timestamp`,`created_at`)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE
                `delivery_status` = VALUES(`delivery_status`),
                `pricing_category` = IF(VALUES(`pricing_category`) <> 'service', VALUES(`pricing_category`), `pricing_category`),
                `is_billable` = GREATEST(`is_billable`, VALUES(`is_billable`))";

        return (bool)$this->db->query($sql, [
            $tenantId,
            $event['waba_id'] ?? null,
            $phoneNumberId,
            $event['customer_wa_id'] ?? null,
            $metaMessageId,
            $direction,
            substr((string)($event['message_type'] ?? 'text'), 0, 32),
            self::normalize_pricing_category((string)($event['pricing_category'] ?? 'service')),
            substr((string)($event['delivery_status'] ?? ($direction === 'inbound' ? 'received' : 'sent')), 0, 32),
            !empty($event['is_billable']) ? 1 : 0,
            $ts,
            $now,
        ]);
    }

    public function apply_whatsapp_status_webhook(array $statusPayload): bool {
        $this->ensure_schema();
        $wamid = trim((string)($statusPayload['id'] ?? ''));
        if ($wamid === '') {
            return false;
        }
        $status = substr((string)($statusPayload['status'] ?? 'sent'), 0, 32);
        $pricing = is_array($statusPayload['pricing'] ?? null) ? $statusPayload['pricing'] : [];
        $category = !empty($pricing['category'])
            ? self::normalize_pricing_category((string)$pricing['category'])
            : null;
        $isBillable = isset($pricing['billable']) ? (!empty($pricing['billable']) ? 1 : 0) : null;

        $existing = $this->db->select('delivery_status')
            ->where('meta_message_id', $wamid)
            ->limit(1)
            ->get('whatsapp_usage_events')
            ->row_array();

        $update = [];
        if (!$existing || self::should_advance_status((string)($existing['delivery_status'] ?? 'queued'), $status)) {
            $update['delivery_status'] = $status;
        }
        if ($category !== null) {
            $update['pricing_category'] = $category;
        }
        if ($isBillable !== null) {
            $update['is_billable'] = $isBillable;
        }
        if (empty($update)) {
            return true;
        }

        $this->db->where('meta_message_id', $wamid)->update('whatsapp_usage_events', $update);
        return $this->db->affected_rows() >= 0;
    }

    public function record_ai_usage(array $usage): bool {
        $this->ensure_schema();
        $tenantId = (int)($usage['tenant_id'] ?? 0);
        $phoneNumberId = trim((string)($usage['phone_number_id'] ?? ''));
        $provider = strtolower(trim((string)($usage['provider'] ?? '')));
        $model = trim((string)($usage['model'] ?? ''));
        if ($tenantId <= 0 || $phoneNumberId === '' || $provider === '' || $model === '') {
            return false;
        }

        $inputTokens = max(0, (int)($usage['input_tokens'] ?? 0));
        $cachedInputTokens = max(0, (int)($usage['cached_input_tokens'] ?? 0));
        $outputTokens = max(0, (int)($usage['output_tokens'] ?? 0));
        $totalTokens = $inputTokens + $outputTokens;

        $pricing = $this->resolve_model_pricing($provider, $model);
        $providerCost = isset($usage['provider_cost'])
            ? (float)$usage['provider_cost']
            : self::calculate_ai_cost(
                $inputTokens,
                $outputTokens,
                (float)$pricing['input_rate_per_1m'],
                (float)$pricing['output_rate_per_1m'],
                $cachedInputTokens,
                (float)($pricing['cached_input_rate_per_1m'] ?? 0.0)
            );
        $currency = strtoupper((string)($pricing['currency'] ?? 'USD'));
        $fxRate = $this->get_exchange_rate($currency, 'INR');
        $inrCost = round($providerCost * $fxRate, 4);

        $idempotencyKey = !empty($usage['idempotency_key']) ? substr((string)$usage['idempotency_key'], 0, 191) : null;
        if ($idempotencyKey !== null) {
            $exists = $this->db->where('idempotency_key', $idempotencyKey)->count_all_results('ai_agent_usage');
            if ($exists > 0) {
                return true;
            }
        }

        return (bool)$this->db->insert('ai_agent_usage', [
            'tenant_id' => $tenantId,
            'waba_id' => $usage['waba_id'] ?? null,
            'phone_number_id' => $phoneNumberId,
            'conversation_id' => !empty($usage['conversation_id']) ? (int)$usage['conversation_id'] : null,
            'customer_wa_id' => $usage['customer_wa_id'] ?? null,
            'customer_message_ref' => $usage['customer_message_ref'] ?? null,
            'agent_id' => $usage['agent_id'] ?? 'talkai_pilot',
            'provider' => $provider,
            'model' => $model,
            'ai_request_count' => max(1, (int)($usage['ai_request_count'] ?? 1)),
            'input_tokens' => $inputTokens,
            'cached_input_tokens' => $cachedInputTokens,
            'output_tokens' => $outputTokens,
            'total_tokens' => $totalTokens,
            'tool_call_count' => max(0, (int)($usage['tool_call_count'] ?? 0)),
            'processing_duration_ms' => max(0, (int)($usage['processing_duration_ms'] ?? 0)),
            'provider_cost' => $providerCost,
            'currency' => $currency,
            'inr_cost' => $inrCost,
            'exchange_rate' => $fxRate,
            'ai_response_preview' => isset($usage['ai_response_preview']) ? mb_substr((string)$usage['ai_response_preview'], 0, 500) : null,
            'execution_status' => substr((string)($usage['execution_status'] ?? 'success'), 0, 24),
            'idempotency_key' => $idempotencyKey,
            'created_at' => !empty($usage['created_at']) ? (string)$usage['created_at'] : date('Y-m-d H:i:s'),
        ]);
    }

    public function log_sync(array $log): int {
        $this->ensure_schema();
        $this->db->insert('billing_sync_logs', [
            'tenant_id' => (int)($log['tenant_id'] ?? 0),
            'waba_id' => $log['waba_id'] ?? null,
            'sync_type' => substr((string)($log['sync_type'] ?? 'meta_pricing'), 0, 48),
            'reporting_period' => $log['reporting_period'] ?? null,
            'sync_status' => substr((string)($log['sync_status'] ?? 'success'), 0, 24),
            'error_message' => $log['error_message'] ?? null,
            'synced_at' => date('Y-m-d H:i:s'),
        ]);
        return (int)$this->db->insert_id();
    }

    /**
     * Fetch connected phone numbers for a WABA from Meta Graph API and upsert into vendor_whatsapp_accounts.
     */
    public function sync_waba_phone_numbers(int $vendorId, string $wabaId, string $businessId = '', ?array $settings = null): array {
        $this->ensure_schema();
        $wabaId = trim($wabaId);
        if ($vendorId <= 0 || $wabaId === '') {
            return ['ok' => false, 'synced' => 0, 'error' => 'Vendor ID and WABA ID are required.'];
        }

        $acc = $this->db->where('vendor_id', $vendorId)->where('waba_id', $wabaId)->limit(1)->get('vendor_whatsapp_accounts')->row_array();
        $token = trim((string)($acc['access_token'] ?? ($settings['wa_cloud_access_token'] ?? '')));
        if ($token === '') {
            return ['ok' => false, 'synced' => 0, 'error' => 'Missing Meta access token for WABA ' . $wabaId];
        }

        $url = 'https://graph.facebook.com/v22.0/' . rawurlencode($wabaId) . '/phone_numbers?' . http_build_query([
            'fields' => 'id,display_phone_number,verified_name,quality_rating,status',
            'access_token' => $token,
        ]);
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20]);
        $raw = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $code >= 400) {
            return ['ok' => false, 'synced' => 0, 'error' => $curlErr ?: ('HTTP ' . $code . ': ' . substr((string)$raw, 0, 250))];
        }

        $decoded = json_decode((string)$raw, true);
        $items = (array)($decoded['data'] ?? []);
        $now = date('Y-m-d H:i:s');
        $synced = 0;

        foreach ($items as $item) {
            if (!is_array($item) || empty($item['id'])) {
                continue;
            }
            $pnId = trim((string)$item['id']);
            $disp = trim((string)($item['display_phone_number'] ?? ''));
            $exists = $this->db->where('phone_number_id', $pnId)->limit(1)->get('vendor_whatsapp_accounts')->row_array();
            if ($exists) {
                if ((int)$exists['vendor_id'] === $vendorId) {
                    $this->db->where('id', (int)$exists['id'])->update('vendor_whatsapp_accounts', [
                        'waba_id' => $wabaId,
                        'display_phone' => $disp !== '' ? $disp : $exists['display_phone'],
                        'business_id' => $businessId !== '' ? $businessId : $exists['business_id'],
                        'updated_at' => $now,
                    ]);
                    $synced++;
                }
            } else {
                $this->db->insert('vendor_whatsapp_accounts', [
                    'vendor_id' => $vendorId,
                    'phone_number_id' => $pnId,
                    'waba_id' => $wabaId,
                    'display_phone' => $disp,
                    'business_id' => $businessId !== '' ? $businessId : null,
                    'status' => 'active',
                    'is_default' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $synced++;
            }
        }

        return ['ok' => true, 'synced' => $synced];
    }

    /**
     * Fetch WABA pricing analytics from Meta Graph API and map phone numbers to phone_number_id.
     */
    public function sync_meta_pricing_analytics(int $vendorId, string $fromDate, string $toDate, ?array $settings = null): array {
        $this->ensure_schema();
        $this->load->model('Sk_Vendor_whatsapp_account_model');
        $accounts = $this->db->where('vendor_id', $vendorId)->where('status', 'active')->get('vendor_whatsapp_accounts')->result_array();
        if (empty($accounts)) {
            return ['ok' => false, 'synced' => 0, 'error' => 'No active WhatsApp accounts found for vendor.'];
        }

        // Build phone -> phone_number_id and waba -> accounts maps
        $byWaba = [];
        $phoneToId = [];
        foreach ($accounts as $acc) {
            $wabaId = trim((string)($acc['waba_id'] ?? ''));
            $pnId = trim((string)($acc['phone_number_id'] ?? ''));
            $disp = preg_replace('/\D+/', '', (string)($acc['display_phone'] ?? ''));
            if ($wabaId !== '') {
                $byWaba[$wabaId][] = $acc;
            }
            if ($disp !== '' && $pnId !== '') {
                $phoneToId[$disp] = $pnId;
            }
        }

        $startTs = strtotime($fromDate . ' 00:00:00');
        $endTs = strtotime($toDate . ' 23:59:59');
        $period = date('Y-m', $startTs);
        $synced = 0;
        $errors = [];

        foreach ($byWaba as $wabaId => $wabaAccounts) {
            $token = '';
            foreach ($wabaAccounts as $a) {
                if (!empty($a['access_token'])) {
                    $token = (string)$a['access_token'];
                    break;
                }
            }
            if ($token === '' && !empty($settings['wa_cloud_access_token'])) {
                $token = (string)$settings['wa_cloud_access_token'];
            }
            if ($token === '') {
                $this->log_sync([
                    'tenant_id' => $vendorId,
                    'waba_id' => $wabaId,
                    'sync_type' => 'meta_pricing_analytics',
                    'reporting_period' => $period,
                    'sync_status' => 'failed',
                    'error_message' => 'Missing access token for WABA ' . $wabaId,
                ]);
                $errors[] = 'Missing access token for WABA ' . $wabaId;
                continue;
            }

            $url = 'https://graph.facebook.com/v22.0/' . rawurlencode($wabaId) . '/pricing_analytics?' . http_build_query([
                'start' => $startTs,
                'end' => $endTs,
                'granularity' => 'DAILY',
                'dimensions' => json_encode(['PHONE', 'PRICING_CATEGORY']),
                'metric_types' => json_encode(['VOLUME', 'COST']),
                'access_token' => $token,
            ]);

            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 20,
            ]);
            $raw = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            if ($code === 400 && is_string($raw) && (strpos($raw, '2388184') !== false || stripos($raw, 'Cost not available') !== false)) {
                $url = 'https://graph.facebook.com/v22.0/' . rawurlencode($wabaId) . '/pricing_analytics?' . http_build_query([
                    'start' => $startTs,
                    'end' => $endTs,
                    'granularity' => 'DAILY',
                    'dimensions' => json_encode(['PHONE', 'PRICING_CATEGORY']),
                    'metric_types' => json_encode(['VOLUME']),
                    'access_token' => $token,
                ]);
                $ch = curl_init($url);
                curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20]);
                $raw = curl_exec($ch);
                $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curlErr = curl_error($ch);
                curl_close($ch);
            }

            if ($raw === false || $code >= 400) {
                $msg = $curlErr ?: ('HTTP ' . $code . ': ' . substr((string)$raw, 0, 250));
                $this->log_sync([
                    'tenant_id' => $vendorId,
                    'waba_id' => $wabaId,
                    'sync_type' => 'meta_pricing_analytics',
                    'reporting_period' => $period,
                    'sync_status' => 'failed',
                    'error_message' => $msg,
                ]);
                $errors[] = $msg;
                continue;
            }

            $decoded = json_decode((string)$raw, true);
            $dataPoints = $decoded['data'][0]['data_points'] ?? ($decoded['data'] ?? []);
            $now = date('Y-m-d H:i:s');
            $agg = [];
            foreach ($dataPoints as $dp) {
                if (!is_array($dp)) {
                    continue;
                }
                $rawPhone = preg_replace('/\D+/', '', (string)($dp['phone_number'] ?? ''));
                $pnId = $phoneToId[$rawPhone] ?? ($wabaAccounts[0]['phone_number_id'] ?? '');
                if ($pnId === '') {
                    continue;
                }
                $cat = self::normalize_pricing_category((string)($dp['pricing_category'] ?? 'service'));
                $vol = (int)($dp['volume'] ?? 0);
                $cost = (float)($dp['cost'] ?? 0.0);
                $curr = strtoupper((string)($dp['currency'] ?? 'INR'));
                $key = $pnId . '|' . $cat;
                if (!isset($agg[$key])) {
                    $agg[$key] = [
                        'pnId' => $pnId,
                        'cat' => $cat,
                        'vol' => 0,
                        'billable' => 0,
                        'free' => 0,
                        'cost' => 0.0,
                        'curr' => $curr,
                    ];
                }
                $agg[$key]['vol'] += $vol;
                $agg[$key]['billable'] += ($cat === 'service' ? 0 : $vol);
                $agg[$key]['free'] += ($cat === 'service' ? $vol : 0);
                $agg[$key]['cost'] += $cost;
                $synced++;
            }

            foreach ($agg as $row) {
                $sql = "INSERT INTO `meta_pricing_usage`
                    (`tenant_id`,`waba_id`,`phone_number_id`,`reporting_period`,`pricing_category`,`message_volume`,`billable_volume`,`free_service_volume`,`usage_cost`,`currency`,`source`,`synced_at`)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
                    ON DUPLICATE KEY UPDATE
                        `message_volume` = VALUES(`message_volume`),
                        `billable_volume` = VALUES(`billable_volume`),
                        `free_service_volume` = VALUES(`free_service_volume`),
                        `usage_cost` = VALUES(`usage_cost`),
                        `synced_at` = VALUES(`synced_at`)";
                $this->db->query($sql, [
                    $vendorId, $wabaId, $row['pnId'], $period, $row['cat'],
                    $row['vol'], $row['billable'], $row['free'],
                    round($row['cost'], 6), $row['curr'], 'meta_analytics', $now,
                ]);
            }

            $this->log_sync([
                'tenant_id' => $vendorId,
                'waba_id' => $wabaId,
                'sync_type' => 'meta_pricing_analytics',
                'reporting_period' => $period,
                'sync_status' => 'success',
                'error_message' => null,
            ]);
        }

        return [
            'ok' => empty($errors),
            'synced' => $synced,
            'errors' => $errors,
        ];
    }

    public function get_number_wise_summary(array $filters): array {
        $this->ensure_schema();
        $vendorId = (int)($filters['vendor_id'] ?? 0);
        $from = ($filters['from'] ?? date('Y-m-01')) . ' 00:00:00';
        $to = ($filters['to'] ?? date('Y-m-d')) . ' 23:59:59';
        $period = substr((string)($filters['from'] ?? date('Y-m-01')), 0, 7);

        $this->db->select('a.vendor_id, a.phone_number_id, a.waba_id, a.display_phone, a.ba_account_id, a.status, v.business_name AS vendor_name')
            ->from('vendor_whatsapp_accounts a')
            ->join('vendors v', 'v.id = a.vendor_id', 'left');
        if ($vendorId > 0) {
            $this->db->where('a.vendor_id', $vendorId);
        }
        if (!empty($filters['waba_id'])) {
            $this->db->where('a.waba_id', $filters['waba_id']);
        }
        if (!empty($filters['phone_number_id'])) {
            $this->db->where('a.phone_number_id', $filters['phone_number_id']);
        }
        $accounts = $this->db->order_by('a.vendor_id', 'ASC')->order_by('a.id', 'ASC')->get()->result_array();

        $rows = [];
        foreach ($accounts as $acc) {
            $pnId = (string)$acc['phone_number_id'];
            $vId = (int)$acc['vendor_id'];

            // WhatsApp message counts
            $waStats = $this->db->select("
                SUM(CASE WHEN direction = 'inbound' THEN 1 ELSE 0 END) AS incoming_count,
                SUM(CASE WHEN direction = 'outbound' THEN 1 ELSE 0 END) AS outgoing_count
            ", false)
                ->where('tenant_id', $vId)
                ->where('phone_number_id', $pnId)
                ->where('event_timestamp >=', $from)
                ->where('event_timestamp <=', $to)
                ->get('whatsapp_usage_events')
                ->row_array();

            // AI usage stats
            $aiStats = $this->db->select("
                COUNT(*) AS ai_responses,
                COALESCE(SUM(ai_request_count), 0) AS ai_requests,
                COALESCE(SUM(input_tokens), 0) AS input_tokens,
                COALESCE(SUM(output_tokens), 0) AS output_tokens,
                COALESCE(SUM(CASE WHEN provider = 'openai' THEN inr_cost ELSE 0 END), 0) AS openai_inr_cost,
                COALESCE(SUM(CASE WHEN provider = 'gemini' THEN inr_cost ELSE 0 END), 0) AS gemini_inr_cost
            ", false)
                ->where('tenant_id', $vId)
                ->where('phone_number_id', $pnId)
                ->where('created_at >=', $from)
                ->where('created_at <=', $to)
                ->get('ai_agent_usage')
                ->row_array();

            // Meta pricing analytics cost & category breakdown
            $metaStats = $this->db->select("
                COALESCE(SUM(usage_cost), 0) AS meta_cost,
                MAX(currency) AS currency,
                COALESCE(SUM(CASE WHEN pricing_category = 'marketing' THEN message_volume ELSE 0 END), 0) AS marketing_vol,
                COALESCE(SUM(CASE WHEN pricing_category = 'utility' THEN message_volume ELSE 0 END), 0) AS utility_vol,
                COALESCE(SUM(CASE WHEN pricing_category = 'authentication' THEN message_volume ELSE 0 END), 0) AS auth_vol,
                COALESCE(SUM(CASE WHEN pricing_category = 'service' THEN message_volume ELSE 0 END), 0) AS service_vol,
                COALESCE(SUM(free_service_volume), 0) AS free_vol
            ", false)
                ->where('tenant_id', $vId)
                ->where('phone_number_id', $pnId)
                ->where('reporting_period', $period)
                ->get('meta_pricing_usage')
                ->row_array();

            $metaCost = (float)($metaStats['meta_cost'] ?? 0.0);
            $openaiCost = (float)($aiStats['openai_inr_cost'] ?? 0.0);
            $geminiCost = (float)($aiStats['gemini_inr_cost'] ?? 0.0);
            $metaBaCost = 0.0; // Kept separate

            $rows[] = [
                'vendor_id' => $vId,
                'vendor_name' => $acc['vendor_name'] ?? ('Vendor #' . $vId),
                'waba_id' => $acc['waba_id'] ?? '',
                'phone_number_id' => $pnId,
                'display_phone' => $acc['display_phone'] ?: $pnId,
                'incoming_messages' => (int)($waStats['incoming_count'] ?? 0),
                'outgoing_messages' => (int)($waStats['outgoing_count'] ?? 0),
                'ai_responses' => (int)($aiStats['ai_responses'] ?? 0),
                'ai_requests' => (int)($aiStats['ai_requests'] ?? 0),
                'ai_input_tokens' => (int)($aiStats['input_tokens'] ?? 0),
                'ai_output_tokens' => (int)($aiStats['output_tokens'] ?? 0),
                'meta_whatsapp_cost' => round($metaCost, 4),
                'meta_currency' => $metaStats['currency'] ?: 'INR',
                'meta_marketing_vol' => (int)($metaStats['marketing_vol'] ?? 0),
                'meta_utility_vol' => (int)($metaStats['utility_vol'] ?? 0),
                'meta_auth_vol' => (int)($metaStats['auth_vol'] ?? 0),
                'meta_service_vol' => (int)($metaStats['service_vol'] ?? 0),
                'meta_free_vol' => (int)($metaStats['free_vol'] ?? 0),
                'openai_cost_inr' => round($openaiCost, 4),
                'gemini_cost_inr' => round($geminiCost, 4),
                'meta_ba_cost_inr' => round($metaBaCost, 4),
                'total_operating_cost_inr' => self::compute_operating_total($metaCost, $openaiCost, $geminiCost, $metaBaCost),
            ];
        }

        return $rows;
    }

    public function get_category_wise_usage(string $phoneNumberId, int $vendorId, string $reportingPeriod): array {
        $this->ensure_schema();
        $rows = $this->db->select('pricing_category, SUM(message_volume) AS total_qty, SUM(free_service_volume) AS free_qty, SUM(billable_volume) AS paid_qty, SUM(usage_cost) AS amount, MAX(currency) AS currency, MAX(source) AS source')
            ->where('tenant_id', $vendorId)
            ->where('phone_number_id', $phoneNumberId)
            ->where('reporting_period', $reportingPeriod)
            ->group_by('pricing_category')
            ->get('meta_pricing_usage')
            ->result_array();

        $byCat = [];
        foreach (['marketing', 'utility', 'authentication', 'service'] as $cat) {
            $byCat[$cat] = ['pricing_category' => $cat, 'total_qty' => 0, 'free_qty' => 0, 'paid_qty' => 0, 'amount' => 0.0, 'currency' => 'INR', 'source' => 'meta_analytics'];
        }
        foreach ($rows as $r) {
            $cat = self::normalize_pricing_category((string)$r['pricing_category']);
            $byCat[$cat] = [
                'pricing_category' => $cat,
                'total_qty' => (int)$r['total_qty'],
                'free_qty' => (int)$r['free_qty'],
                'paid_qty' => (int)$r['paid_qty'],
                'amount' => round((float)$r['amount'], 4),
                'currency' => $r['currency'] ?: 'INR',
                'source' => $r['source'] ?: 'meta_analytics',
            ];
        }
        return array_values($byCat);
    }

    public function get_number_detail(string $phoneNumberId, int $vendorId = 0): ?array {
        $this->ensure_schema();
        $this->db->select('a.*, v.business_name AS vendor_name')
            ->from('vendor_whatsapp_accounts a')
            ->join('vendors v', 'v.id = a.vendor_id', 'left')
            ->where('a.phone_number_id', $phoneNumberId);
        if ($vendorId > 0) {
            $this->db->where('a.vendor_id', $vendorId);
        }
        $row = $this->db->limit(1)->get()->row_array();
        return $row ?: null;
    }

    public function get_whatsapp_events(array $filters, int $limit = 25, int $offset = 0): array {
        $this->ensure_schema();
        $this->_apply_event_filters($filters);
        $total = (int)$this->db->count_all_results('whatsapp_usage_events', false);
        $rows = $this->db->order_by('event_timestamp', 'DESC')
            ->limit($limit, $offset)
            ->get()
            ->result_array();
        return ['rows' => $rows, 'total' => $total];
    }

    private function _apply_event_filters(array $filters): void {
        if (!empty($filters['vendor_id'])) {
            $this->db->where('tenant_id', (int)$filters['vendor_id']);
        }
        if (!empty($filters['phone_number_id'])) {
            $this->db->where('phone_number_id', (string)$filters['phone_number_id']);
        }
        if (!empty($filters['waba_id'])) {
            $this->db->where('waba_id', (string)$filters['waba_id']);
        }
        if (!empty($filters['from'])) {
            $this->db->where('event_timestamp >=', $filters['from'] . ' 00:00:00');
        }
        if (!empty($filters['to'])) {
            $this->db->where('event_timestamp <=', $filters['to'] . ' 23:59:59');
        }
    }

    public function get_ai_executions(array $filters, int $limit = 25, int $offset = 0): array {
        $this->ensure_schema();
        $this->_apply_ai_filters($filters);
        $total = (int)$this->db->count_all_results('ai_agent_usage', false);
        $rows = $this->db->order_by('created_at', 'DESC')
            ->limit($limit, $offset)
            ->get()
            ->result_array();
        return ['rows' => $rows, 'total' => $total];
    }

    private function _apply_ai_filters(array $filters): void {
        if (!empty($filters['vendor_id'])) {
            $this->db->where('tenant_id', (int)$filters['vendor_id']);
        }
        if (!empty($filters['phone_number_id'])) {
            $this->db->where('phone_number_id', (string)$filters['phone_number_id']);
        }
        if (!empty($filters['provider'])) {
            $this->db->where('provider', strtolower((string)$filters['provider']));
        }
        if (!empty($filters['model'])) {
            $this->db->where('model', (string)$filters['model']);
        }
        if (!empty($filters['from'])) {
            $this->db->where('created_at >=', $filters['from'] . ' 00:00:00');
        }
        if (!empty($filters['to'])) {
            $this->db->where('created_at <=', $filters['to'] . ' 23:59:59');
        }
    }

    public function get_sync_logs(int $vendorId = 0, int $limit = 25): array {
        $this->ensure_schema();
        if ($vendorId > 0) {
            $this->db->where('tenant_id', $vendorId);
        }
        return $this->db->order_by('synced_at', 'DESC')->limit($limit)->get('billing_sync_logs')->result_array();
    }

    public function get_ai_provider_pricing(): array {
        $this->ensure_schema();
        return $this->db->where('is_active', 1)->order_by('provider', 'ASC')->order_by('model', 'ASC')->get('ai_provider_pricing')->result_array();
    }

    public function record_module_usage(array $data): bool {
        $this->ensure_schema();
        $tenantId = (int)($data['tenant_id'] ?? 0);
        $phoneNumberId = trim((string)($data['phone_number_id'] ?? ''));
        $moduleKey = trim((string)($data['module_key'] ?? ''));
        if ($tenantId <= 0 || $phoneNumberId === '' || $moduleKey === '') {
            return false;
        }
        $now = date('Y-m-d H:i:s');
        $period = !empty($data['billing_period']) ? (string)$data['billing_period'] : date('Y-m');
        $metaMsgId = !empty($data['meta_message_id']) ? (string)$data['meta_message_id'] : null;

        if ($metaMsgId !== null) {
            $exists = $this->db->where('tenant_id', $tenantId)
                ->where('phone_number_id', $phoneNumberId)
                ->where('module_key', $moduleKey)
                ->where('meta_message_id', $metaMsgId)
                ->count_all_results('product_module_usage');
            if ($exists > 0) {
                return true;
            }
        }

        return (bool)$this->db->insert('product_module_usage', [
            'tenant_id' => $tenantId,
            'waba_id' => $data['waba_id'] ?? null,
            'phone_number_id' => $phoneNumberId,
            'module_key' => substr($moduleKey, 0, 48),
            'source_ref_id' => $data['source_ref_id'] ?? null,
            'meta_message_id' => $metaMsgId,
            'usage_count' => max(1, (int)($data['usage_count'] ?? 1)),
            'estimated_cost' => round((float)($data['estimated_cost'] ?? 0.0), 4),
            'currency' => strtoupper((string)($data['currency'] ?? 'INR')),
            'billing_period' => $period,
            'created_at' => $now,
        ]);
    }

    public function get_module_usage_summary(array $filters): array {
        $this->ensure_schema();
        $modules = [
            'bulk_messaging' => 'Bulk WhatsApp Messaging',
            'flow_campaigns' => 'WhatsApp Flow Campaigns',
            'template_campaigns' => 'WhatsApp Template Campaigns',
            'ai_sales_agent' => 'WhatsApp AI Sales Agent',
            'product_catalogue' => 'Product Catalogue & Search',
            'customer_enquiries' => 'Customer Enquiry Management',
            'cart_orders' => 'Cart & Order Management',
            'payment_links' => 'Payment Link & Confirmation',
            'invoices' => 'Invoice Management',
            'delivery_followup' => 'Delivery & Order Follow-up',
        ];
        $period = substr((string)($filters['from'] ?? date('Y-m-01')), 0, 7);
        $this->db->select('module_key, COALESCE(SUM(usage_count), 0) AS total_usage, COALESCE(SUM(estimated_cost), 0) AS est_cost', false)
            ->where('billing_period', $period);
        if (!empty($filters['vendor_id'])) {
            $this->db->where('tenant_id', (int)$filters['vendor_id']);
        }
        if (!empty($filters['phone_number_id'])) {
            $this->db->where('phone_number_id', (string)$filters['phone_number_id']);
        }
        $rows = $this->db->group_by('module_key')->get('product_module_usage')->result_array();
        $byKey = [];
        foreach ($rows as $r) {
            $byKey[(string)$r['module_key']] = $r;
        }
        $out = [];
        foreach ($modules as $k => $label) {
            $out[] = [
                'module_key' => $k,
                'label' => $label,
                'total_usage' => (int)($byKey[$k]['total_usage'] ?? 0),
                'estimated_cost' => round((float)($byKey[$k]['est_cost'] ?? 0.0), 4),
            ];
        }
        return $out;
    }
}
