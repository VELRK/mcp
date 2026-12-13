<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Voice_transcript_model extends CI_Model {

    public function append_turn(int $tenantId, int $callId, string $speaker, string $content, int $turnIndex = 0, ?string $language = null, ?string $toolName = null, ?array $toolResult = null): int {
        $this->db->insert('vendor_voice_transcripts', [
            'tenant_id'        => $tenantId,
            'call_id'          => $callId,
            'turn_index'       => $turnIndex,
            'speaker'          => $speaker,
            'language'         => $language,
            'content'          => $content,
            'tool_name'        => $toolName,
            'tool_result_json' => $toolResult !== null ? json_encode($toolResult, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'created_at'       => date('Y-m-d H:i:s'),
        ]);
        return (int)$this->db->insert_id();
    }

    public function get_call_transcript(int $callId, int $tenantId): array {
        return $this->db->where('call_id', $callId)
            ->where('tenant_id', $tenantId)
            ->order_by('turn_index', 'ASC')
            ->order_by('id', 'ASC')
            ->get('vendor_voice_transcripts')
            ->result_array();
    }
}
