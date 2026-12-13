<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Call_router {

    public function select_agents(int $tenantId, ?int $departmentId = null, string $strategy = 'round_robin', string $requiredSkill = ''): array {
        $CI =& get_instance();
        $CI->db->from('vendor_cc_employees')
            ->where('tenant_id', $tenantId)
            ->where('is_active', 1)
            ->where('status', 'available')
            ->where('active_calls_count < max_concurrent_calls', null, false);

        if ($departmentId !== null && $departmentId > 0) {
            $CI->db->where('department_id', $departmentId);
        }

        if ($strategy === 'least_busy') {
            $CI->db->order_by('active_calls_count', 'ASC')->order_by('last_routed_at', 'ASC');
        } else {
            $CI->db->order_by('last_routed_at', 'ASC')->order_by('id', 'ASC');
        }

        $agents = $CI->db->get()->result_array();
        if ($requiredSkill !== '') {
            $agents = array_values(array_filter($agents, static function ($a) use ($requiredSkill) {
                $skills = json_decode((string)($a['skills_json'] ?? '[]'), true);
                return is_array($skills) && in_array($requiredSkill, $skills, true);
            }));
        }

        if ($strategy === 'simultaneous') {
            return $agents;
        }
        return !empty($agents) ? [$agents[0]] : [];
    }

    public function mark_routed(int $employeeId, int $tenantId): void {
        $CI =& get_instance();
        $CI->db->set('active_calls_count', 'active_calls_count + 1', false)
            ->set('last_routed_at', date('Y-m-d H:i:s'))
            ->where('id', $employeeId)
            ->where('tenant_id', $tenantId)
            ->update('vendor_cc_employees');
    }
}
