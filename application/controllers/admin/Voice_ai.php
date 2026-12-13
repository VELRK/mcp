<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'controllers/admin/Sk_Base.php';

class Voice_ai extends Sk_Base {

    public function __construct() {
        parent::__construct();
        $this->load->model('Voice_agent_model');
        $this->load->model('Voice_call_model');
        $this->load->model('Voice_transcript_model');
        $this->load->model('Voice_usage_model');
        $this->config->load('voice_ai', true);
    }

    public function index() {
        $vid = method_exists($this, '_resolve_ops_vendor_id') ? (int)$this->_resolve_ops_vendor_id() : (int)($this->session->userdata('vendor_id') ?? 1);
        $page = max(1, (int)$this->input->get('page'));
        $limit = 20;
        $offset = ($page - 1) * $limit;
        $filters = [
            'status' => trim((string)$this->input->get('status', true)),
            'q'      => trim((string)$this->input->get('q', true)),
        ];

        $data = [
            'title'     => 'AI Voice Agent',
            'agents'    => $this->Voice_agent_model->list_agents($vid),
            'numbers'   => $this->Voice_agent_model->list_phone_numbers($vid),
            'calls'     => $this->Voice_call_model->list_calls($vid, $limit, $offset, $filters),
            'total'     => $this->Voice_call_model->count_calls($vid, $filters),
            'analytics' => $this->Voice_usage_model->get_analytics($vid, 30),
            'languages' => (array)$this->config->item('supported_languages', 'voice_ai'),
            'voices'    => (array)$this->config->item('supported_voices', 'voice_ai'),
            'filters'   => $filters,
            'page'      => $page,
        ];
        $this->render('voice_ai/index', $data);
    }

    public function save_agent() {
        $vid = method_exists($this, '_resolve_ops_vendor_id') ? (int)$this->_resolve_ops_vendor_id() : (int)($this->session->userdata('vendor_id') ?? 1);
        $agentId = (int)$this->input->post('agent_id');
        $savedId = $this->Voice_agent_model->save_agent($vid, [
            'name'                  => $this->input->post('name', true),
            'instructions'          => $this->input->post('instructions', true),
            'language'              => $this->input->post('language', true),
            'voice'                 => $this->input->post('voice', true),
            'greeting'              => $this->input->post('greeting', true),
            'human_transfer_number' => $this->input->post('human_transfer_number', true),
            'monthly_minute_limit'  => $this->input->post('monthly_minute_limit', true),
            'is_active'             => $this->input->post('is_active') ? 1 : 0,
        ], $agentId);

        $tools = (array)$this->input->post('tools');
        $this->Voice_agent_model->sync_agent_tools($savedId, $vid, $tools);
        $this->session->set_flashdata('success', 'Voice agent saved.');
        redirect('admin/voice-ai');
    }

    public function save_number() {
        $vid = method_exists($this, '_resolve_ops_vendor_id') ? (int)$this->_resolve_ops_vendor_id() : (int)($this->session->userdata('vendor_id') ?? 1);
        try {
            $this->Voice_agent_model->register_phone_number(
                $vid,
                (int)$this->input->post('agent_id'),
                (string)$this->input->post('exotel_number', true),
                (string)$this->input->post('label', true)
            );
            $this->session->set_flashdata('success', 'Exotel number mapped.');
        } catch (Throwable $e) {
            $this->session->set_flashdata('error', $e->getMessage());
        }
        redirect('admin/voice-ai');
    }

    public function call_detail($callId = 0) {
        $vid = method_exists($this, '_resolve_ops_vendor_id') ? (int)$this->_resolve_ops_vendor_id() : (int)($this->session->userdata('vendor_id') ?? 1);
        $call = $this->Voice_call_model->get_call((int)$callId, $vid);
        if (!$call) {
            show_404();
        }
        $transcript = $this->Voice_transcript_model->get_call_transcript((int)$callId, $vid);
        return $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode(['call' => $call, 'transcript' => $transcript]));
    }

    public function hold_call($callId = 0) {
        $vid = method_exists($this, '_resolve_ops_vendor_id') ? (int)$this->_resolve_ops_vendor_id() : (int)($this->session->userdata('vendor_id') ?? 1);
        $hold = (int)$this->input->post('hold') ? 1 : 0;
        $this->db->where('id', (int)$callId)->where('tenant_id', $vid)->update('vendor_voice_calls', [
            'is_on_hold' => $hold,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        return $this->output->set_content_type('application/json')->set_output(json_encode(['success' => true, 'is_on_hold' => $hold]));
    }

    public function forward_call($callId = 0) {
        $vid = method_exists($this, '_resolve_ops_vendor_id') ? (int)$this->_resolve_ops_vendor_id() : (int)($this->session->userdata('vendor_id') ?? 1);
        $target = preg_replace('/[^0-9+]/', '', (string)$this->input->post('target_number', true));
        if ($target === '') {
            return $this->output->set_content_type('application/json')->set_output(json_encode(['success' => false, 'message' => 'Target number required.']));
        }
        $this->db->where('id', (int)$callId)->where('tenant_id', $vid)->update('vendor_voice_calls', [
            'handoff_requested' => 1,
            'handoff_number'    => $target,
            'updated_at'        => date('Y-m-d H:i:s'),
        ]);
        return $this->output->set_content_type('application/json')->set_output(json_encode(['success' => true, 'handoff_number' => $target]));
    }

    public function assign_missed($callId = 0) {
        $vid = method_exists($this, '_resolve_ops_vendor_id') ? (int)$this->_resolve_ops_vendor_id() : (int)($this->session->userdata('vendor_id') ?? 1);
        $userId = (int)$this->input->post('user_id');
        $status = trim((string)$this->input->post('missed_status', true)) ?: 'assigned';
        $this->db->where('id', (int)$callId)->where('tenant_id', $vid)->update('vendor_voice_calls', [
            'assigned_user_id' => $userId > 0 ? $userId : null,
            'missed_status'    => in_array($status, ['new', 'assigned', 'followed_up'], true) ? $status : 'assigned',
            'updated_at'       => date('Y-m-d H:i:s'),
        ]);
        return $this->output->set_content_type('application/json')->set_output(json_encode(['success' => true]));
    }
}
