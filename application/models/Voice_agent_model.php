<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Voice_agent_model extends CI_Model {

    private static $tablesEnsured = false;

    public function __construct() {
        parent::__construct();
        $this->ensure_tables();
    }

    public function ensure_tables(): void {
        if (self::$tablesEnsured) {
            return;
        }
        self::$tablesEnsured = true;
        if ($this->db->table_exists('vendor_voice_agents')) {
            return;
        }
        $sqlFile = FCPATH . 'database/migrations/2026_12_13_000001_create_vendor_voice_ai_tables.sql';
        if (!is_file($sqlFile)) {
            return;
        }
        $sql = (string)file_get_contents($sqlFile);
        $sql = preg_replace('/^--.*$/m', '', $sql);
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
            if ($stmt !== '') {
                $this->db->query($stmt);
            }
        }
    }

    public function list_agents(int $tenantId): array {
        return $this->db->where('tenant_id', $tenantId)
            ->order_by('id', 'DESC')
            ->get('vendor_voice_agents')
            ->result_array();
    }

    public function get_agent(int $agentId, int $tenantId): ?array {
        $row = $this->db->where('id', $agentId)
            ->where('tenant_id', $tenantId)
            ->get('vendor_voice_agents')
            ->row_array();
        return $row ?: null;
    }

    public function save_agent(int $tenantId, array $data, int $agentId = 0): int {
        $payload = [
            'tenant_id'             => $tenantId,
            'name'                  => trim((string)($data['name'] ?? 'Voice Agent')),
            'instructions'          => (string)($data['instructions'] ?? ''),
            'language'              => trim((string)($data['language'] ?? 'tanglish')),
            'voice'                 => trim((string)($data['voice'] ?? 'nova')),
            'greeting'              => (string)($data['greeting'] ?? ''),
            'working_hours_json'    => (string)($data['working_hours_json'] ?? ''),
            'human_transfer_number' => trim((string)($data['human_transfer_number'] ?? '')),
            'monthly_minute_limit'  => max(0, (int)($data['monthly_minute_limit'] ?? 0)),
            'is_active'             => !empty($data['is_active']) ? 1 : 0,
            'updated_at'            => date('Y-m-d H:i:s'),
        ];

        if ($agentId > 0) {
            $this->db->where('id', $agentId)->where('tenant_id', $tenantId)->update('vendor_voice_agents', $payload);
            return $agentId;
        }
        $payload['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert('vendor_voice_agents', $payload);
        return (int)$this->db->insert_id();
    }

    public function get_enabled_tools(int $agentId, int $tenantId): array {
        $rows = $this->db->where('agent_id', $agentId)
            ->where('tenant_id', $tenantId)
            ->where('is_enabled', 1)
            ->get('vendor_voice_agent_tools')
            ->result_array();
        return array_column($rows, 'tool_key');
    }

    public function sync_agent_tools(int $agentId, int $tenantId, array $enabledKeys): void {
        $this->db->where('agent_id', $agentId)->where('tenant_id', $tenantId)->delete('vendor_voice_agent_tools');
        $now = date('Y-m-d H:i:s');
        foreach (array_unique(array_filter(array_map('trim', $enabledKeys))) as $key) {
            $this->db->insert('vendor_voice_agent_tools', [
                'tenant_id'  => $tenantId,
                'agent_id'   => $agentId,
                'tool_key'   => $key,
                'is_enabled' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function list_phone_numbers(int $tenantId): array {
        return $this->db->select('p.*, a.name AS agent_name')
            ->from('vendor_voice_phone_numbers p')
            ->join('vendor_voice_agents a', 'a.id = p.agent_id AND a.tenant_id = p.tenant_id', 'left')
            ->where('p.tenant_id', $tenantId)
            ->order_by('p.id', 'DESC')
            ->get()
            ->result_array();
    }

    public function register_phone_number(int $tenantId, int $agentId, string $exotelNumber, string $label = '', string $exotelSid = ''): int {
        $normalized = preg_replace('/[^0-9+]/', '', $exotelNumber);
        $now = date('Y-m-d H:i:s');
        $existing = $this->db->where('exotel_number', $normalized)->get('vendor_voice_phone_numbers')->row_array();
        if ($existing) {
            if ((int)$existing['tenant_id'] !== $tenantId) {
                throw new RuntimeException('This Exotel number is already mapped to another tenant.');
            }
            $this->db->where('id', (int)$existing['id'])->update('vendor_voice_phone_numbers', [
                'agent_id'   => $agentId,
                'label'      => $label,
                'exotel_sid' => $exotelSid,
                'is_active'  => 1,
                'updated_at' => $now,
            ]);
            return (int)$existing['id'];
        }
        $this->db->insert('vendor_voice_phone_numbers', [
            'tenant_id'     => $tenantId,
            'agent_id'      => $agentId,
            'exotel_number' => $normalized,
            'exotel_sid'    => $exotelSid,
            'label'         => $label,
            'is_active'     => 1,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
        return (int)$this->db->insert_id();
    }

    public function resolve_by_exotel_number(string $exotelNumber): ?array {
        $digits = preg_replace('/\D+/', '', $exotelNumber);
        if ($digits === '') {
            return null;
        }
        $candidates = array_unique([$exotelNumber, $digits, '+' . $digits, substr($digits, -10)]);
        $row = $this->db->select('p.*, a.name AS agent_name, a.instructions, a.language, a.voice, a.greeting, a.working_hours_json, a.human_transfer_number, a.monthly_minute_limit, a.is_active AS agent_active')
            ->from('vendor_voice_phone_numbers p')
            ->join('vendor_voice_agents a', 'a.id = p.agent_id AND a.tenant_id = p.tenant_id', 'inner')
            ->where('p.is_active', 1)
            ->where('a.is_active', 1)
            ->where_in('p.exotel_number', $candidates)
            ->limit(1)
            ->get()
            ->row_array();
        return $row ?: null;
    }
}
