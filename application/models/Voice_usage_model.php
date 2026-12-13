<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Voice_usage_model extends CI_Model {

    public function record_usage(int $tenantId, int $callId, array $metrics): void {
        $now = date('Y-m-d H:i:s');
        $today = date('Y-m-d');
        $existing = $this->db->where('call_id', $callId)->where('tenant_id', $tenantId)->get('vendor_voice_usage')->row_array();

        $teleSec = max(0, (int)($metrics['telephony_seconds'] ?? ($existing['telephony_seconds'] ?? 0)));
        $inTok   = max(0, (int)($metrics['ai_input_tokens'] ?? 0)) + (int)($existing['ai_input_tokens'] ?? 0);
        $outTok  = max(0, (int)($metrics['ai_output_tokens'] ?? 0)) + (int)($existing['ai_output_tokens'] ?? 0);
        $ttsChr  = max(0, (int)($metrics['tts_chars'] ?? 0)) + (int)($existing['tts_chars'] ?? 0);

        $teleCost = round(($teleSec / 60) * 0.012, 4);
        $aiCost   = round(($inTok * 0.00000015) + ($outTok * 0.0000006) + ($ttsChr * 0.000015), 4);
        $total    = round($teleCost + $aiCost, 4);

        $row = [
            'tenant_id'         => $tenantId,
            'call_id'           => $callId,
            'usage_date'        => $existing['usage_date'] ?? $today,
            'telephony_seconds' => $teleSec,
            'ai_input_tokens'   => $inTok,
            'ai_output_tokens'  => $outTok,
            'tts_chars'         => $ttsChr,
            'telephony_cost'    => $teleCost,
            'ai_cost'           => $aiCost,
            'total_cost'        => $total,
            'updated_at'        => $now,
        ];

        if ($existing) {
            $this->db->where('id', (int)$existing['id'])->update('vendor_voice_usage', $row);
        } else {
            $row['created_at'] = $now;
            $this->db->insert('vendor_voice_usage', $row);
        }

        $this->db->where('id', $callId)->where('tenant_id', $tenantId)->update('vendor_voice_calls', [
            'estimated_cost' => $total,
            'updated_at'     => $now,
        ]);
    }

    public function get_analytics(int $tenantId, int $days = 30): array {
        $since = date('Y-m-d 00:00:00', strtotime("-{$days} days"));
        $calls = $this->db->select("
                COUNT(*) AS total_calls,
                SUM(CASE WHEN status IN ('completed','in-progress') THEN 1 ELSE 0 END) AS answered_calls,
                SUM(CASE WHEN status IN ('no-answer','busy','failed','missed') THEN 1 ELSE 0 END) AS missed_calls,
                SUM(CASE WHEN handoff_requested = 1 THEN 1 ELSE 0 END) AS human_transfers,
                SUM(CASE WHEN lead_id IS NOT NULL AND lead_id > 0 THEN 1 ELSE 0 END) AS leads_generated,
                SUM(CASE WHEN order_id IS NOT NULL AND order_id > 0 THEN 1 ELSE 0 END) AS orders_generated,
                COALESCE(SUM(duration_sec), 0) AS total_seconds,
                COALESCE(SUM(estimated_cost), 0) AS total_cost
            ", false)
            ->where('tenant_id', $tenantId)
            ->where('created_at >=', $since)
            ->get('vendor_voice_calls')
            ->row_array();

        $usage = $this->db->select('COALESCE(SUM(ai_input_tokens + ai_output_tokens), 0) AS ai_tokens, COALESCE(SUM(telephony_seconds), 0) AS telephony_seconds', false)
            ->where('tenant_id', $tenantId)
            ->where('usage_date >=', substr($since, 0, 10))
            ->get('vendor_voice_usage')
            ->row_array();

        return array_merge($calls ?: [], $usage ?: []);
    }
}
