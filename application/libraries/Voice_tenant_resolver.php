<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Voice_tenant_resolver {

    /**
     * Resolve tenant strictly from trusted Exotel call metadata.
     * Never trust tenant_id supplied by AI or customer speech.
     */
    public function resolve_from_exotel(array $exotelPayload): ?array {
        $CI =& get_instance();
        $CI->load->model('Voice_agent_model');

        $candidates = [
            $exotelPayload['CallTo'] ?? '',
            $exotelPayload['To'] ?? '',
            $exotelPayload['DialWhomNumber'] ?? '',
        ];

        foreach ($candidates as $num) {
            $num = trim((string)$num);
            if ($num === '') {
                continue;
            }
            $resolved = $CI->Voice_agent_model->resolve_by_exotel_number($num);
            if ($resolved) {
                return $resolved;
            }
        }
        return null;
    }
}
