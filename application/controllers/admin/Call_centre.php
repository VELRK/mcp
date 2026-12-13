<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'controllers/admin/Sk_Base.php';

class Call_centre extends Sk_Base {

    public function __construct() {
        parent::__construct();
        $this->load->model('Voice_agent_model');
        $this->load->model('Voice_call_model');
        $this->load->model('Voice_usage_model');
        $this->load->library('Call_router');
        $this->_ensure_cc_tables();
    }

    private function _vid(): int {
        return method_exists($this, '_resolve_ops_vendor_id')
            ? (int)$this->_resolve_ops_vendor_id()
            : (int)($this->session->userdata('vendor_id') ?? 1);
    }

    private function _ensure_cc_tables(): void {
        if ($this->db->table_exists('vendor_cc_departments')) {
            return;
        }
        $sqlFile = FCPATH . 'database/migrations/2026_12_13_000002_create_call_centre_tables.sql';
        if (is_file($sqlFile)) {
            $sql = (string)file_get_contents($sqlFile);
            $sql = preg_replace('/^--.*$/m', '', $sql);
            foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
                if ($stmt !== '') {
                    $this->db->query($stmt);
                }
            }
        }
    }

    private function _audit(int $vid, string $action, string $targetType, int $targetId, array $meta = []): void {
        $this->db->insert('vendor_cc_audit_logs', [
            'tenant_id'     => $vid,
            'actor_user_id' => (int)($this->session->userdata('user_id') ?? 0),
            'action'        => $action,
            'target_type'   => $targetType,
            'target_id'     => $targetId,
            'meta_json'     => json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
    }

    public function index() {
        $vid = $this->_vid();
        $data = [
            'title'       => 'Call Centre & Supervisor Dashboard',
            'departments' => $this->db->where('tenant_id', $vid)->get('vendor_cc_departments')->result_array(),
            'employees'   => $this->db->where('tenant_id', $vid)->get('vendor_cc_employees')->result_array(),
            'activeCalls' => $this->Voice_call_model->list_calls($vid, 20, 0, ['status' => 'in-progress']),
            'callbacks'   => $this->db->where('tenant_id', $vid)->order_by('scheduled_at', 'ASC')->limit(20)->get('vendor_cc_callbacks')->result_array(),
            'analytics'   => $this->Voice_usage_model->get_analytics($vid, 30),
        ];
        if ($this->input->get('format') === 'json' || strpos((string)$this->input->get_request_header('Accept', true), 'application/json') !== false) {
            return $this->output->set_content_type('application/json')->set_output(json_encode($data));
        }
        $this->render('call_centre/index', $data);
    }

    public function save_department() {
        $vid = $this->_vid();
        $this->db->insert('vendor_cc_departments', [
            'tenant_id'        => $vid,
            'name'             => trim((string)$this->input->post('name', true)),
            'routing_strategy' => trim((string)$this->input->post('routing_strategy', true)) ?: 'round_robin',
            'overflow_number'  => trim((string)$this->input->post('overflow_number', true)),
            'max_wait_seconds' => max(10, (int)$this->input->post('max_wait_seconds')),
            'is_active'        => 1,
        ]);
        $id = (int)$this->db->insert_id();
        $this->_audit($vid, 'create_department', 'department', $id);
        return $this->output->set_content_type('application/json')->set_output(json_encode(['success' => true, 'id' => $id]));
    }

    public function save_employee() {
        $vid = $this->_vid();
        $skills = array_values(array_filter(array_map('trim', explode(',', (string)$this->input->post('skills', true)))));
        $this->db->insert('vendor_cc_employees', [
            'tenant_id'            => $vid,
            'department_id'        => (int)$this->input->post('department_id') ?: null,
            'name'                 => trim((string)$this->input->post('name', true)),
            'phone'                => preg_replace('/[^0-9+]/', '', (string)$this->input->post('phone', true)),
            'role'                 => trim((string)$this->input->post('role', true)) ?: 'agent',
            'skills_json'          => json_encode($skills),
            'max_concurrent_calls' => max(1, (int)$this->input->post('max_concurrent_calls')),
            'status'               => 'available',
            'is_active'            => 1,
        ]);
        $id = (int)$this->db->insert_id();
        $this->_audit($vid, 'create_employee', 'employee', $id);
        return $this->output->set_content_type('application/json')->set_output(json_encode(['success' => true, 'id' => $id]));
    }

    public function schedule_callback() {
        $vid = $this->_vid();
        $this->db->insert('vendor_cc_callbacks', [
            'tenant_id'            => $vid,
            'call_id'              => (int)$this->input->post('call_id') ?: null,
            'customer_phone'       => preg_replace('/[^0-9+]/', '', (string)$this->input->post('customer_phone', true)),
            'assigned_employee_id' => (int)$this->input->post('employee_id') ?: null,
            'scheduled_at'         => trim((string)$this->input->post('scheduled_at', true)) ?: date('Y-m-d H:i:s', strtotime('+15 minutes')),
            'notes'                => trim((string)$this->input->post('notes', true)),
        ]);
        $id = (int)$this->db->insert_id();
        $this->_audit($vid, 'schedule_callback', 'callback', $id);
        return $this->output->set_content_type('application/json')->set_output(json_encode(['success' => true, 'id' => $id]));
    }

    public function supervisor_action($callId = 0) {
        $vid = $this->_vid();
        $action = trim((string)$this->input->post('action', true)); // monitor_listen, monitor_whisper, monitor_barge, conference
        $phone  = preg_replace('/[^0-9+]/', '', (string)$this->input->post('phone', true));
        $legSid = 'LEG-' . $vid . '-' . (int)$callId . '-' . bin2hex(random_bytes(4));
        $this->db->insert('vendor_cc_call_legs', [
            'tenant_id'        => $vid,
            'call_id'          => (int)$callId,
            'exotel_leg_sid'   => $legSid,
            'participant_type' => 'supervisor',
            'phone'            => $phone,
            'leg_type'         => in_array($action, ['monitor_listen','monitor_whisper','monitor_barge','conference'], true) ? $action : 'monitor_listen',
            'status'           => 'initiated',
            'started_at'       => date('Y-m-d H:i:s'),
        ]);
        $this->_audit($vid, 'supervisor_' . $action, 'call', (int)$callId, ['phone' => $phone, 'leg_sid' => $legSid]);
        return $this->output->set_content_type('application/json')->set_output(json_encode(['success' => true, 'leg_sid' => $legSid]));
    }
}
