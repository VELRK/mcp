<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Voice_webhook extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Voice_agent_model');
        $this->load->model('Voice_call_model');
        $this->load->model('Voice_transcript_model');
        $this->load->model('Voice_usage_model');
        $this->load->library('Exotel_voice');
        $this->load->library('Voice_tenant_resolver');
        $this->load->library('Openai_realtime');
        $this->load->library('Voice_tool_executor');
    }

    public function incoming() {
        if (!$this->_verify_request()) {
            return $this->_xml_response($this->exotel_voice->build_hangup_xml('Unauthorized.'), 403);
        }

        $payload = $this->_input_payload();
        $callSid = trim((string)($payload['CallSid'] ?? ''));
        if ($callSid === '') {
            return $this->_xml_response($this->exotel_voice->build_hangup_xml('Missing CallSid.'), 400);
        }

        $resolved = $this->voice_tenant_resolver->resolve_from_exotel($payload);
        if (!$resolved) {
            return $this->_xml_response($this->exotel_voice->build_hangup_xml('This number is not configured for Voice AI.'));
        }

        $tenantId = (int)$resolved['tenant_id'];
        $agentId  = (int)$resolved['agent_id'];
        $callId   = $this->Voice_call_model->upsert_call([
            'tenant_id'       => $tenantId,
            'agent_id'        => $agentId,
            'phone_number_id' => (int)$resolved['id'],
            'exotel_call_sid' => $callSid,
            'direction'       => 'inbound',
            'from_number'     => trim((string)($payload['From'] ?? $payload['CallFrom'] ?? '')),
            'to_number'       => trim((string)($payload['To'] ?? $payload['CallTo'] ?? '')),
            'status'          => 'in-progress',
            'started_at'      => date('Y-m-d H:i:s'),
        ]);

        $this->Voice_call_model->record_event_idempotent(
            $tenantId,
            $callId,
            $callSid,
            'incoming',
            'incoming:' . $callSid,
            $payload
        );

        $greeting = trim((string)($resolved['greeting'] ?? ''));
        if ($greeting === '') {
            $greeting = 'Vanakkam! Welcome. How can I help you today?';
        }
        $this->Voice_transcript_model->append_turn($tenantId, $callId, 'assistant', $greeting, 0, (string)$resolved['language']);

        $turnUrl = site_url('api/voice/turn/' . rawurlencode($callSid));
        $langCode = ((string)$resolved['language'] === 'ta') ? 'ta-IN' : 'en-IN';
        return $this->_xml_response($this->exotel_voice->build_gather_xml($greeting, $turnUrl, $langCode));
    }

    public function turn($callSid = '') {
        if (!$this->_verify_request()) {
            return $this->_xml_response($this->exotel_voice->build_hangup_xml('Unauthorized.'), 403);
        }
        $callSid = trim((string)$callSid);
        $payload = $this->_input_payload();
        if ($callSid === '') {
            $callSid = trim((string)($payload['CallSid'] ?? ''));
        }
        $call = $this->Voice_call_model->get_by_sid($callSid);
        if (!$call) {
            return $this->_xml_response($this->exotel_voice->build_hangup_xml('Call session not found.'));
        }

        $tenantId = (int)$call['tenant_id'];
        $callId   = (int)$call['id'];
        $agent    = $this->Voice_agent_model->get_agent((int)$call['agent_id'], $tenantId);
        if (!$agent) {
            return $this->_xml_response($this->exotel_voice->build_hangup_xml('Voice agent unavailable.'));
        }

        $speech = trim((string)($payload['SpeechResult'] ?? $payload['Digits'] ?? ''));
        if ($speech === '') {
            $turnUrl = site_url('api/voice/turn/' . rawurlencode($callSid));
            return $this->_xml_response($this->exotel_voice->build_gather_xml('Sorry, I did not catch that. Could you repeat?', $turnUrl));
        }

        $history = $this->Voice_transcript_model->get_call_transcript($callId, $tenantId);
        $turnIdx = count($history);
        $this->Voice_transcript_model->append_turn($tenantId, $callId, 'customer', $speech, $turnIdx, (string)$agent['language']);

        $messages = [
            ['role' => 'system', 'content' => $this->openai_realtime->build_system_prompt($agent)],
        ];
        foreach ($history as $h) {
            if ($h['speaker'] === 'customer' || $h['speaker'] === 'assistant') {
                $messages[] = ['role' => $h['speaker'] === 'customer' ? 'user' : 'assistant', 'content' => $h['content']];
            }
        }
        $messages[] = ['role' => 'user', 'content' => $speech];

        $enabledTools = $this->Voice_agent_model->get_enabled_tools((int)$agent['id'], $tenantId);
        $toolDefs     = $this->voice_tool_executor->get_tool_definitions($enabledTools);

        $ai = $this->openai_realtime->respond_with_tools($messages, $toolDefs, function ($name, $args) use ($tenantId, $callId) {
            return $this->voice_tool_executor->execute($tenantId, $callId, $name, $args);
        });

        $reply = trim((string)($ai['reply'] ?? 'Thank you.'));
        $this->Voice_transcript_model->append_turn($tenantId, $callId, 'assistant', $reply, $turnIdx + 1, (string)$agent['language']);
        $this->Voice_usage_model->record_usage($tenantId, $callId, [
            'ai_input_tokens'  => (int)($ai['usage']['input_tokens'] ?? 0),
            'ai_output_tokens' => (int)($ai['usage']['output_tokens'] ?? 0),
            'tts_chars'        => strlen($reply),
        ]);

        if (!empty($ai['handoff']) && !empty($agent['human_transfer_number'])) {
            return $this->_xml_response($this->exotel_voice->build_transfer_xml($reply, (string)$agent['human_transfer_number']));
        }

        $turnUrl = site_url('api/voice/turn/' . rawurlencode($callSid));
        $langCode = ((string)$agent['language'] === 'ta') ? 'ta-IN' : 'en-IN';
        return $this->_xml_response($this->exotel_voice->build_gather_xml($reply, $turnUrl, $langCode));
    }

    public function status() {
        if (!$this->_verify_request()) {
            return $this->output->set_status_header(403)->set_output('Forbidden');
        }
        $payload = $this->_input_payload();
        $callSid = trim((string)($payload['CallSid'] ?? ''));
        if ($callSid === '') {
            return $this->output->set_status_header(400)->set_output('Missing CallSid');
        }
        $call = $this->Voice_call_model->get_by_sid($callSid);
        if (!$call) {
            return $this->output->set_status_header(200)->set_output('OK');
        }

        $tenantId = (int)$call['tenant_id'];
        $callId   = (int)$call['id'];
        $status   = strtolower(trim((string)($payload['Status'] ?? $payload['CallStatus'] ?? 'completed')));
        $duration = max(0, (int)($payload['Duration'] ?? $payload['ConversationDuration'] ?? 0));
        $recUrl   = trim((string)($payload['RecordingUrl'] ?? ''));

        $this->Voice_call_model->record_event_idempotent(
            $tenantId,
            $callId,
            $callSid,
            'status:' . $status,
            'status:' . $callSid . ':' . $status,
            $payload
        );

        $update = [
            'exotel_call_sid' => $callSid,
            'status'          => $status,
            'duration_sec'    => $duration,
        ];
        if ($recUrl !== '') {
            $update['recording_url'] = $recUrl;
        }
        if (in_array($status, ['completed', 'failed', 'busy', 'no-answer'], true)) {
            $update['ended_at'] = date('Y-m-d H:i:s');
        }
        $this->Voice_call_model->upsert_call($update);
        $this->Voice_usage_model->record_usage($tenantId, $callId, ['telephony_seconds' => $duration]);

        return $this->output->set_status_header(200)->set_output('OK');
    }

    private function _verify_request(): bool {
        $raw = (string)$this->input->raw_input_stream;
        $sig = (string)$this->input->get_request_header('X-Exotel-Signature', true);
        $tok = (string)$this->input->get('token', true);
        return $this->exotel_voice->verify_webhook_signature($raw, $sig, $tok);
    }

    private function _input_payload(): array {
        $post = $this->input->post(null, true);
        if (is_array($post) && !empty($post)) {
            return $post;
        }
        $json = json_decode((string)$this->input->raw_input_stream, true);
        return is_array($json) ? $json : [];
    }

    private function _xml_response(string $xml, int $status = 200) {
        return $this->output
            ->set_status_header($status)
            ->set_content_type('application/xml', 'utf-8')
            ->set_output($xml);
    }
}
