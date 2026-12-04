<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Sk_Vendor_whatsapp_account_model extends CI_Model {

    protected $table = 'vendor_whatsapp_accounts';

    public function ensure_schema(): void {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        if (!$this->db->table_exists($this->table)) {
            $this->db->query("CREATE TABLE `{$this->table}` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `vendor_id` INT UNSIGNED NOT NULL,
                `phone_number_id` VARCHAR(128) NOT NULL,
                `waba_id` VARCHAR(128) NULL,
                `display_phone` VARCHAR(64) NULL,
                `business_id` VARCHAR(128) NULL,
                `access_token` TEXT NULL,
                `refresh_token` TEXT NULL,
                `token_expires` DATETIME NULL,
                `status` VARCHAR(24) NOT NULL DEFAULT 'active',
                `is_default` TINYINT(1) NOT NULL DEFAULT 0,
                `created_at` DATETIME NOT NULL,
                `updated_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_vendor_phone` (`vendor_id`, `phone_number_id`),
                UNIQUE KEY `uniq_phone` (`phone_number_id`),
                KEY `idx_vendor_status` (`vendor_id`, `status`),
                KEY `idx_default` (`vendor_id`, `is_default`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        foreach (['vendor_id', 'phone_number_id', 'waba_id', 'status', 'is_default', 'token_expires'] as $col) {
            if (!$this->db->field_exists($col, $this->table)) {
                $this->db->query("ALTER TABLE `{$this->table}` ADD COLUMN `{$col}` " . (
                    in_array($col, ['status', 'waba_id', 'display_phone', 'business_id'], true)
                        ? 'VARCHAR(128) NULL'
                        : ($col === 'token_expires'
                            ? 'DATETIME NULL'
                            : (in_array($col, ['is_default'], true) ? 'TINYINT(1) NOT NULL DEFAULT 0' : 'INT UNSIGNED NOT NULL DEFAULT 0'))
                ) . "");
            }
        }
        if (!$this->db->field_exists('ba_account_id', $this->table)) {
            $this->db->query("ALTER TABLE `{$this->table}` ADD COLUMN `ba_account_id` VARCHAR(64) NULL");
        }
        if (!$this->db->field_exists('payment_account_id', $this->table)) {
            $this->db->query("ALTER TABLE `{$this->table}` ADD COLUMN `payment_account_id` VARCHAR(64) NULL");
        }
        if (!$this->db->field_exists('payment_cache_json', $this->table)) {
            $this->db->query("ALTER TABLE `{$this->table}` ADD COLUMN `payment_cache_json` TEXT NULL");
        }
        if (!$this->db->field_exists('payment_cached_at', $this->table)) {
            $this->db->query("ALTER TABLE `{$this->table}` ADD COLUMN `payment_cached_at` DATETIME NULL");
        }
        if (!$this->db->field_exists('catalog_access_token', $this->table)) {
            $this->db->query("ALTER TABLE `{$this->table}` ADD COLUMN `catalog_access_token` MEDIUMTEXT NULL");
        }
        $coexCols = [
            'onboarding_mode' => 'VARCHAR(32) NULL',
            'is_on_biz_app' => 'TINYINT(1) NULL',
            'platform_type' => 'VARCHAR(32) NULL',
            'coexistence_status' => 'VARCHAR(32) NULL',
            'coexistence_contacts_request_id' => 'VARCHAR(128) NULL',
            'coexistence_history_request_id' => 'VARCHAR(128) NULL',
            'coexistence_history_progress' => 'TINYINT UNSIGNED NULL',
            'coexistence_synced_at' => 'DATETIME NULL',
            'coexistence_offboarded_at' => 'DATETIME NULL',
            'coexistence_note' => 'VARCHAR(500) NULL',
        ];
        foreach ($coexCols as $col => $ddl) {
            if (!$this->db->field_exists($col, $this->table)) {
                $this->db->query("ALTER TABLE `{$this->table}` ADD COLUMN `{$col}` {$ddl}");
            }
        }
        if (!$this->db->table_exists('wa_coexistence_contacts')) {
            $this->db->query("CREATE TABLE `wa_coexistence_contacts` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `vendor_id` INT UNSIGNED NOT NULL,
                `phone_number_id` VARCHAR(128) NOT NULL,
                `waba_id` VARCHAR(128) NULL,
                `phone` VARCHAR(64) NOT NULL,
                `user_id` VARCHAR(128) NULL,
                `full_name` VARCHAR(190) NULL,
                `first_name` VARCHAR(190) NULL,
                `username` VARCHAR(190) NULL,
                `action` VARCHAR(16) NOT NULL DEFAULT 'add',
                `removed` TINYINT(1) NOT NULL DEFAULT 0,
                `changed_at` DATETIME NULL,
                `updated_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_coex_contact` (`vendor_id`, `phone_number_id`, `phone`),
                KEY `idx_coex_phone` (`phone_number_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        foreach (['access_token', 'refresh_token'] as $col) {
            if (!$this->db->field_exists($col, $this->table)) {
                $this->db->query("ALTER TABLE `{$this->table}` ADD COLUMN `{$col}` MEDIUMTEXT NULL");
                continue;
            }
            $meta = $this->db->field_data($this->table);
            foreach ($meta as $field) {
                if ($field->name === $col && stripos((string)$field->type, 'text') === false) {
                    $this->db->query("ALTER TABLE `{$this->table}` MODIFY `{$col}` MEDIUMTEXT NULL");
                }
            }
        }
    }

    public function get_for_vendor(int $vendor_id): array {
        $this->ensure_schema();
        return $this->db->where('vendor_id', $vendor_id)
            ->order_by('is_default', 'DESC')
            ->order_by('id', 'ASC')
            ->get($this->table)
            ->result_array();
    }

    /** All vendor WhatsApp numbers for admin (active + inactive). */
    public function list_all(?string $status = null, int $limit = 200): array {
        $this->ensure_schema();
        if ($status !== null && $status !== '') {
            $this->db->where('status', $status);
        }
        return $this->db->order_by('updated_at', 'DESC')
            ->limit(max(1, $limit))
            ->get($this->table)
            ->result_array();
    }

    public function get_by_id(int $id): ?array {
        $this->ensure_schema();
        return $this->db->where('id', (int)$id)->get($this->table)->row_array() ?: null;
    }

    public function set_status(int $account_id, string $status): bool {
        $this->ensure_schema();
        $status = in_array($status, ['active', 'inactive'], true) ? $status : 'inactive';
        $this->db->where('id', (int)$account_id)->update($this->table, [
            'status'     => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        return $this->db->affected_rows() >= 0;
    }

    /**
     * @param bool $includeInactive When true, match any status (active preferred).
     */
    public function get_by_phone(string $phoneNumberId, bool $includeInactive = false): ?array {
        $phoneNumberId = trim($phoneNumberId);
        if ($phoneNumberId === '') {
            return null;
        }
        $this->ensure_schema();
        $active = $this->db->where('phone_number_id', $phoneNumberId)
            ->where('status', 'active')
            ->get($this->table)
            ->row_array();
        if ($active) {
            return $active;
        }
        if (!$includeInactive) {
            return null;
        }
        return $this->db->where('phone_number_id', $phoneNumberId)
            ->order_by('updated_at', 'DESC')
            ->limit(1)
            ->get($this->table)
            ->row_array() ?: null;
    }

    public function resolve_for_vendor(int $vendor_id, ?string $phoneNumberId = null): ?array {
        $this->ensure_schema();
        $vendor_id = (int)$vendor_id;
        if ($vendor_id < 1) {
            return null;
        }
        if ($phoneNumberId !== null && trim($phoneNumberId) !== '') {
            $row = $this->db->where('vendor_id', $vendor_id)
                ->where('phone_number_id', trim($phoneNumberId))
                ->where('status', 'active')
                ->get($this->table)
                ->row_array();
            if ($row) {
                return $row;
            }
        }

        $row = $this->db->where('vendor_id', $vendor_id)
            ->where('status', 'active')
            ->order_by('is_default', 'DESC')
            ->order_by('id', 'ASC')
            ->get($this->table)
            ->row_array();
        if ($row) {
            return $row;
        }

        // Same rows the Connect WhatsApp page lists. Use a number that has a Phone ID
        // even when status was stored in a slightly different form.
        $rows = $this->get_for_vendor($vendor_id);
        $fallback = null;
        foreach ($rows as $candidate) {
            if (trim((string)($candidate['phone_number_id'] ?? '')) === '') {
                continue;
            }
            $status = strtolower(trim((string)($candidate['status'] ?? '')));
            if ($status === 'active' || !empty($candidate['is_default'])) {
                return $candidate;
            }
            if ($fallback === null) {
                $fallback = $candidate;
            }
        }
        return $fallback;
    }

    public function save_for_vendor(int $vendor_id, array $data): array {
        $this->ensure_schema();
        $vendor_id = (int)$vendor_id;
        $phoneNumberId = trim((string)($data['phone_number_id'] ?? ''));
        $wabaId = trim((string)($data['waba_id'] ?? ''));
        if ($vendor_id < 1 || $phoneNumberId === '') {
            return ['ok' => false, 'message' => 'vendor_id and phone_number_id are required.'];
        }

        $now = date('Y-m-d H:i:s');
        $existing = $this->db->where('vendor_id', $vendor_id)
            ->where('phone_number_id', $phoneNumberId)
            ->get($this->table)
            ->row_array();

        $accessToken = trim((string)($data['access_token'] ?? ''));
        $refreshToken = trim((string)($data['refresh_token'] ?? ''));
        // Never wipe stored tokens when caller omits them (e.g. manual phone/WABA save).
        if ($existing) {
            if ($accessToken === '' && !empty($existing['access_token'])) {
                $accessToken = (string)$existing['access_token'];
            }
            if ($refreshToken === '' && !empty($existing['refresh_token'])) {
                $refreshToken = (string)$existing['refresh_token'];
            }
        }

        $expires = trim((string)($data['token_expires'] ?? ($existing['token_expires'] ?? '')));
        if ($expires === '' || $expires === '0000-00-00 00:00:00') {
            $expires = null;
        }

        $row = [
            'vendor_id' => $vendor_id,
            'phone_number_id' => $phoneNumberId,
            'waba_id' => $wabaId !== '' ? $wabaId : ($existing['waba_id'] ?? ''),
            'display_phone' => trim((string)($data['display_phone'] ?? ($existing['display_phone'] ?? ''))),
            'business_id' => trim((string)($data['business_id'] ?? ($existing['business_id'] ?? ''))),
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'token_expires' => $expires,
            'status' => trim((string)($data['status'] ?? 'active')) ?: 'active',
            'is_default' => array_key_exists('is_default', $data)
                ? (!empty($data['is_default']) ? 1 : 0)
                : (int)($existing['is_default'] ?? 0),
            'updated_at' => $now,
        ];

        $debug = $this->db->db_debug;
        $this->db->db_debug = false;
        $err = ['code' => 0, 'message' => ''];
        if ($existing) {
            $ok = $this->db->where('id', (int)$existing['id'])->update($this->table, $row);
            $id = (int)$existing['id'];
        } else {
            $row['created_at'] = $now;
            $ok = $this->db->insert($this->table, $row);
            $id = (int)$this->db->insert_id();
            if (!$ok || $id < 1) {
                $err = $this->db->error();
                $clash = $this->db->where('phone_number_id', $phoneNumberId)->get($this->table)->row_array();
                if ($clash) {
                    $ok = $this->db->where('id', (int)$clash['id'])->update($this->table, $row);
                    $id = (int)$clash['id'];
                    $err = $ok ? ['code' => 0, 'message' => ''] : $this->db->error();
                }
            }
        }
        if (empty($ok)) {
            $latest = $this->db->error();
            if (!empty($latest['message'])) {
                $err = $latest;
            }
        }
        $this->db->db_debug = $debug;
        if (empty($ok) || $id < 1) {
            $msg = trim((string)($err['message'] ?? ''));
            return ['ok' => false, 'message' => 'WhatsApp account was not stored.' . ($msg !== '' ? ' ' . $msg : '')];
        }

        if (!empty($row['is_default'])) {
            $this->db->where('vendor_id', $vendor_id)->where('id !=', $id)->update($this->table, ['is_default' => 0]);
        }

        return ['ok' => true, 'id' => $id, 'row' => $this->db->where('id', $id)->get($this->table)->row_array()];
    }

    public function set_default_for_vendor(int $vendor_id, int $account_id): bool {
        $this->ensure_schema();
        $vendor_id = (int)$vendor_id;
        $account_id = (int)$account_id;
        if ($vendor_id < 1 || $account_id < 1) {
            return false;
        }

        $exists = $this->db->where('id', $account_id)->where('vendor_id', $vendor_id)->get($this->table)->row_array();
        if (!$exists) {
            return false;
        }

        $this->db->where('vendor_id', $vendor_id)->update($this->table, ['is_default' => 0]);
        $this->db->where('id', $account_id)->where('vendor_id', $vendor_id)->update($this->table, ['is_default' => 1, 'updated_at' => date('Y-m-d H:i:s')]);
        return $this->db->affected_rows() > 0 || $this->db->where('id', $account_id)->where('vendor_id', $vendor_id)->where('is_default', 1)->count_all_results($this->table) > 0;
    }

    public function set_ba_account_id(int $vendor_id, string $accountId): bool {
        $this->ensure_schema();
        $vendor_id = (int)$vendor_id;
        $accountId = preg_replace('/\D+/', '', $accountId) ?? '';
        if ($vendor_id < 1) {
            return false;
        }
        $row = $this->resolve_for_vendor($vendor_id);
        if (!$row) {
            return false;
        }
        $this->db->where('id', (int)$row['id'])->update($this->table, [
            'ba_account_id' => $accountId !== '' ? $accountId : null,
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        return true;
    }

    public function save_payment_cache(int $accountId, string $paymentAccountId, string $json): void {
        $this->ensure_schema();
        $accountId = (int)$accountId;
        if ($accountId < 1) {
            return;
        }
        $decoded = json_decode($json, true);
        $checkedAt = is_array($decoded) ? trim((string)($decoded['checked_at'] ?? '')) : '';
        $patch = [
            'payment_cache_json' => $json,
            'payment_cached_at'  => $checkedAt !== '' ? $checkedAt : date('Y-m-d H:i:s'),
            'updated_at'         => date('Y-m-d H:i:s'),
        ];
        $paymentAccountId = preg_replace('/\D+/', '', $paymentAccountId) ?? '';
        if ($paymentAccountId !== '') {
            $patch['payment_account_id'] = $paymentAccountId;
        }
        $this->db->where('id', $accountId)->update($this->table, $patch);
    }

    /**
     * One active WhatsApp account per vendor, with the shop name.
     *
     * @return list<array<string,mixed>>
     */
    public function list_payment_accounts(?int $vendorId = null): array {
        $this->ensure_schema();
        if (!$this->db->table_exists('vendors')) {
            return [];
        }
        $this->db->select('a.*, v.business_name');
        $this->db->from($this->table . ' a');
        $this->db->join('vendors v', 'v.id = a.vendor_id', 'left');
        $this->db->where('a.status', 'active');
        if ($vendorId !== null && $vendorId > 0) {
            $this->db->where('a.vendor_id', $vendorId);
        }
        $this->db->order_by('a.is_default', 'DESC');
        $this->db->order_by('a.id', 'ASC');
        $rows = $this->db->get()->result_array();
        $seen = [];
        $out = [];
        foreach ($rows as $row) {
            $vid = (int)($row['vendor_id'] ?? 0);
            if ($vid < 1 || isset($seen[$vid])) {
                continue;
            }
            $seen[$vid] = true;
            $out[] = $row;
        }
        return $out;
    }

    /**
     * Coexistence columns written only by the coexistence onboarding path.
     *
     * @param array<string,mixed> $data
     */
    public function save_coexistence_state(int $accountId, array $data): bool
    {
        $this->ensure_schema();
        $accountId = (int)$accountId;
        if ($accountId < 1) {
            return false;
        }
        $allowed = [
            'onboarding_mode',
            'is_on_biz_app',
            'platform_type',
            'coexistence_status',
            'coexistence_contacts_request_id',
            'coexistence_history_request_id',
            'coexistence_history_progress',
            'coexistence_synced_at',
            'coexistence_offboarded_at',
            'coexistence_note',
            'status',
        ];
        $row = ['updated_at' => date('Y-m-d H:i:s')];
        foreach ($allowed as $key) {
            if (!array_key_exists($key, $data)) {
                continue;
            }
            $value = $data[$key];
            if ($key === 'is_on_biz_app') {
                $row[$key] = $value === null ? null : (!empty($value) ? 1 : 0);
                continue;
            }
            if ($key === 'coexistence_history_progress') {
                $row[$key] = $value === null ? null : max(0, min(100, (int)$value));
                continue;
            }
            if (in_array($key, ['coexistence_synced_at', 'coexistence_offboarded_at'], true)) {
                $row[$key] = ($value === null || $value === '') ? null : (string)$value;
                continue;
            }
            if ($key === 'coexistence_note') {
                $note = trim((string)$value);
                $row[$key] = $note === '' ? null : mb_substr($note, 0, 500);
                continue;
            }
            $text = trim((string)$value);
            $row[$key] = $text === '' ? null : $text;
        }
        if (count($row) === 1) {
            return false;
        }
        $this->db->where('id', $accountId)->update($this->table, $row);
        return $this->db->affected_rows() >= 0;
    }

    /**
     * @param array<string,mixed> $data
     */
    public function apply_coexistence_to_waba(string $wabaId, array $data): int
    {
        $this->ensure_schema();
        $wabaId = trim($wabaId);
        if ($wabaId === '') {
            return 0;
        }
        $rows = $this->db->where('waba_id', $wabaId)->get($this->table)->result_array();
        $n = 0;
        foreach ($rows as $row) {
            if ($this->save_coexistence_state((int)$row['id'], $data)) {
                $n++;
            }
        }
        return $n;
    }

    /**
     * @param array<string,string> $contact
     */
    public function upsert_coexistence_contact(int $vendorId, string $phoneNumberId, string $wabaId, array $contact): void
    {
        $this->ensure_schema();
        $vendorId = (int)$vendorId;
        $phoneNumberId = trim($phoneNumberId);
        if ($vendorId < 1 || $phoneNumberId === '') {
            return;
        }
        $phone = function_exists('sk_wa_cloud_normalize_phone')
            ? sk_wa_cloud_normalize_phone((string)($contact['phone'] ?? ''))
            : preg_replace('/\D+/', '', (string)($contact['phone'] ?? ''));
        $userId = trim((string)($contact['user_id'] ?? ''));
        if ($phone === '' && $userId !== '') {
            $phone = 'uid:' . $userId;
        }
        if ($phone === '') {
            return;
        }
        $action = (string)($contact['action'] ?? 'add') === 'remove' ? 'remove' : 'add';
        $changed = null;
        $ts = (int)($contact['timestamp'] ?? 0);
        if ($ts > 1000000000000) {
            $ts = (int)floor($ts / 1000);
        }
        if ($ts >= 1000000000) {
            $changed = date('Y-m-d H:i:s', $ts);
        }
        $now = date('Y-m-d H:i:s');
        $existing = $this->db->where('vendor_id', $vendorId)
            ->where('phone_number_id', $phoneNumberId)
            ->where('phone', $phone)
            ->get('wa_coexistence_contacts')
            ->row_array();
        $row = [
            'vendor_id'       => $vendorId,
            'phone_number_id' => $phoneNumberId,
            'waba_id'         => trim($wabaId) !== '' ? trim($wabaId) : null,
            'phone'           => $phone,
            'user_id'         => $userId !== '' ? $userId : null,
            'full_name'       => trim((string)($contact['full_name'] ?? '')) !== '' ? mb_substr(trim((string)$contact['full_name']), 0, 190) : ($existing['full_name'] ?? null),
            'first_name'      => trim((string)($contact['first_name'] ?? '')) !== '' ? mb_substr(trim((string)$contact['first_name']), 0, 190) : ($existing['first_name'] ?? null),
            'username'        => trim((string)($contact['username'] ?? '')) !== '' ? mb_substr(trim((string)$contact['username']), 0, 190) : ($existing['username'] ?? null),
            'action'          => $action,
            'removed'         => $action === 'remove' ? 1 : 0,
            'changed_at'      => $changed,
            'updated_at'      => $now,
        ];
        if ($existing) {
            $this->db->where('id', (int)$existing['id'])->update('wa_coexistence_contacts', $row);
            return;
        }
        $this->db->insert('wa_coexistence_contacts', $row);
    }
}
