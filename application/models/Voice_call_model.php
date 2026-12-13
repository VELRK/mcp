<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Voice_call_model extends CI_Model {

    public function get_by_sid(string $callSid, ?int $tenantId = null): ?array {
        $this->db->where('exotel_call_sid', $callSid);
        if ($tenantId !== null) {
            $this->db->where('tenant_id', $tenantId);
        }
        $row = $this->db->get('vendor_voice_calls')->row_array();
        return $row ?: null;
    }

    public function get_call(int $callId, int $tenantId): ?array {
        $row = $this->db->where('id', $callId)
            ->where('tenant_id', $tenantId)
            ->get('vendor_voice_calls')
            ->row_array();
        return $row ?: null;
    }

    public function upsert_call(array $data): int {
        $sid = trim((string)($data['exotel_call_sid'] ?? ''));
        if ($sid === '') {
            throw new InvalidArgumentException('exotel_call_sid is required');
        }
        $existing = $this->get_by_sid($sid);
        $now = date('Y-m-d H:i:s');
        if ($existing) {
            $data['updated_at'] = $now;
            $this->db->where('id', (int)$existing['id'])->update('vendor_voice_calls', $data);
            return (int)$existing['id'];
        }
        $data['created_at'] = $now;
        $data['updated_at'] = $now;
        $this->db->insert('vendor_voice_calls', $data);
        return (int)$this->db->insert_id();
    }

    public function record_event_idempotent(int $tenantId, int $callId, string $callSid, string $eventType, string $idempotencyKey, array $payload): bool {
        $exists = $this->db->where('idempotency_key', $idempotencyKey)->count_all_results('vendor_voice_call_events') > 0;
        if ($exists) {
            return false;
        }
        $this->db->insert('vendor_voice_call_events', [
            'tenant_id'       => $tenantId,
            'call_id'         => $callId,
            'exotel_call_sid' => $callSid,
            'event_type'      => $eventType,
            'idempotency_key' => $idempotencyKey,
            'payload_json'    => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'processed'       => 1,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        return true;
    }

    public function list_calls(int $tenantId, int $limit = 25, int $offset = 0, array $filters = []): array {
        $this->db->where('tenant_id', $tenantId);
        if (!empty($filters['status'])) {
            $this->db->where('status', $filters['status']);
        }
        if (!empty($filters['direction'])) {
            $this->db->where('direction', $filters['direction']);
        }
        if (!empty($filters['q'])) {
            $q = trim((string)$filters['q']);
            $this->db->group_start()
                ->like('from_number', $q)
                ->or_like('to_number', $q)
                ->or_like('exotel_call_sid', $q)
                ->group_end();
        }
        return $this->db->order_by('id', 'DESC')
            ->limit($limit, $offset)
            ->get('vendor_voice_calls')
            ->result_array();
    }

    public function count_calls(int $tenantId, array $filters = []): int {
        $this->db->where('tenant_id', $tenantId);
        if (!empty($filters['status'])) {
            $this->db->where('status', $filters['status']);
        }
        if (!empty($filters['direction'])) {
            $this->db->where('direction', $filters['direction']);
        }
        return (int)$this->db->count_all_results('vendor_voice_calls');
    }

    public function list_calls_needing_summary(int $limit = 20): array {
        return $this->db->where('status', 'completed')
            ->where('(summary IS NULL OR summary = "")', null, false)
            ->order_by('id', 'ASC')
            ->limit($limit)
            ->get('vendor_voice_calls')
            ->result_array();
    }
}
