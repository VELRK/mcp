<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'controllers/api/Sk_Base_Api.php';

/**
 * WhatsApp Flow data endpoint for the delivery address form.
 * Meta posts an encrypted body. The reply is encrypted with the same AES key.
 */
class Sk_Whatsapp_flow extends Sk_Base_Api {

    public function address() {
        $this->load->helper('sk_wa_address_flow');
        $raw = (string)file_get_contents('php://input');
        $body = json_decode($raw, true);
        if (!is_array($body)) {
            $this->_plain(400, json_encode(['error' => 'Expected JSON.']));
        }
        $decoded = sk_wa_flow_decrypt_request($body);
        if (empty($decoded['ok'])) {
            $this->_plain(421, json_encode(['error' => (string)($decoded['error'] ?? 'decryption failed')]));
        }
        $response = sk_wa_address_flow_handle(is_array($decoded['data'] ?? null) ? $decoded['data'] : []);
        $json = json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $encrypted = sk_wa_flow_encrypt_response((string)$json, (string)$decoded['aes'], (string)$decoded['iv']);
        if ($encrypted === '') {
            $this->_plain(500, json_encode(['error' => 'Could not encrypt the Flow response.']));
        }
        $this->_plain(200, $encrypted);
    }

    /**
     * Generic Flow Studio data-exchange endpoint (encrypted).
     * Stores submission; returns ACK / complete. Reuses PHP RSA+AES (no Node gateway).
     */
    public function studio() {
        $this->load->helper(['sk_wa_address_flow', 'sk_wa_flow_studio', 'sk_wa_flow_tracking']);
        $this->load->model('Sk_Wa_Flow_studio_model');
        sk_wa_flow_studio_ensure_schema();
        $raw = (string)file_get_contents('php://input');
        $body = json_decode($raw, true);
        if (!is_array($body)) {
            $this->_plain(400, json_encode(['error' => 'Expected JSON.']));
        }
        $decoded = sk_wa_flow_decrypt_request($body);
        if (empty($decoded['ok'])) {
            $this->_plain(421, json_encode(['error' => (string)($decoded['error'] ?? 'decryption failed')]));
        }
        $data = is_array($decoded['data'] ?? null) ? $decoded['data'] : [];
        $action = strtoupper(trim((string)($data['action'] ?? '')));
        $token = trim((string)($data['flow_token'] ?? ''));
        $screen = trim((string)($data['screen'] ?? ''));
        $innerData = is_array($data['data'] ?? null) ? $data['data'] : [];
        $parsedToken = sk_wa_flow_parse_correlation_token($token);
        $vendorId = (int)($parsedToken['tenant_id'] ?? 0);
        $contactPhone = (string)($parsedToken['phone'] ?? '');
        if ($vendorId < 1 && preg_match('/(?:^|:)v(\d+)(?:$|:)/', $token, $m)) {
            $vendorId = (int)$m[1];
        }
        $this->Sk_Wa_Flow_studio_model->add_submission([
            'vendor_id'     => $vendorId,
            'contact_phone' => substr($contactPhone !== '' ? $contactPhone : $token, 0, 32),
            'flow_token'    => substr($token, 0, 255),
            'payload_json'  => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'status'        => strtolower($action) === 'ping' ? 'ping' : 'received',
        ]);
        $ver = (string)($data['version'] ?? '3.0');
        $innerScreenAction = strtolower(trim((string)($innerData['screen_action'] ?? '')));
        $dvmScreens = ['LOCATION_SELECT', 'PROJECT_LIST', 'PROJECT_DETAILS', 'ENQUIRY_FORM', 'ENQUIRY_CONFIRM'];
        $dvmActions = ['select_location', 'select_project', 'open_enquiry', 'submit_enquiry', 'back_to_locations', 'back_to_projects'];
        if (in_array($screen, $dvmScreens, true) || in_array($innerScreenAction, $dvmActions, true)) {
            $this->load->helper('sk_wa_dvm_flow');
            $response = sk_wa_dvm_flow_handle($data, true);
        } elseif ($action === 'PING') {
            $response = [
                'version' => $ver,
                'data'    => ['status' => 'active'],
            ];
        } elseif ($action === 'INIT') {
            $response = [
                'version' => $ver,
                'screen'  => $screen !== '' ? $screen : 'SCREEN_ONE',
                'data'    => [
                    'error_message' => '',
                    'ack'           => '1',
                ],
            ];
        } elseif ($action === 'BACK') {
            $prev = trim((string)($innerData['prev_screen'] ?? ''));
            $response = [
                'version' => $ver,
                'screen'  => $prev !== '' ? $prev : ($screen !== '' ? $screen : 'SCREEN_ONE'),
                'data'    => [
                    'error_message' => '',
                ],
            ];
        } elseif ($action === 'DATA_EXCHANGE' || $action === '') {
            $nextScreen = trim((string)($innerData['next_screen'] ?? ''));
            if ($nextScreen === 'COMPLETE' || !empty($innerData['terminal']) || $nextScreen === '') {
                $response = [
                    'version' => $ver,
                    'screen'  => 'SUCCESS',
                    'data'    => [
                        'extension_message_response' => [
                            'params' => array_merge(
                                $token !== '' ? ['flow_token' => $token] : [],
                                $innerData
                            ),
                        ],
                    ],
                ];
            } else {
                $response = [
                    'version' => $ver,
                    'screen'  => $nextScreen,
                    'data'    => array_merge(['error_message' => '', 'ack' => '1'], $innerData),
                ];
            }
        } else {
            $response = [
                'version' => $ver,
                'data'    => ['status' => 'active'],
            ];
        }
        $json = json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $encrypted = sk_wa_flow_encrypt_response((string)$json, (string)$decoded['aes'], (string)$decoded['iv']);
        if ($encrypted === '') {
            $this->_plain(500, json_encode(['error' => 'Could not encrypt the Flow response.']));
        }
        $this->_plain(200, $encrypted);
    }

    /**
     * Encrypted Meta Flow Data Exchange endpoint for Dream Villa Makers (5-screen Coimbatore discovery & enquiry Flow).
     * POST shopkart-api/whatsapp/flow/dvm
     */
    public function dvm(): void {
        $this->load->helper(['sk_wa_address_flow', 'sk_wa_dvm_flow', 'sk_wa_flow_tracking']);
        $raw = (string)file_get_contents('php://input');
        $body = json_decode($raw, true);
        if (!is_array($body)) {
            $this->_plain(400, json_encode(['error' => 'Invalid request payload.']));
        }

        $dec = sk_wa_flow_decrypt_request($body);
        if (empty($dec['ok'])) {
            $this->_plain(421, json_encode(['error' => (string)($dec['error'] ?? 'Decrypt failed.')]));
        }

        $data = is_array($dec['data'] ?? null) ? $dec['data'] : [];
        $action = strtoupper(trim((string)($data['action'] ?? '')));
        $token = trim((string)($data['flow_token'] ?? ''));

        try {
            $this->load->model('Sk_Wa_Flow_studio_model');
            sk_wa_flow_studio_ensure_schema();
            $parsedToken = sk_wa_flow_parse_correlation_token($token);
            $vendorId = (int)($parsedToken['tenant_id'] ?? 0);
            $contactPhone = (string)($parsedToken['phone'] ?? '');
            $flowId = (int)($parsedToken['flow_id'] ?? 0);
            $metaFlowId = '';
            if ($this->db->table_exists('wa_flows')) {
                $fRow = $flowId > 0
                    ? $this->db->where('id', $flowId)->get('wa_flows')->row_array()
                    : $this->db->like('endpoint_uri', 'whatsapp/flow/dvm')->order_by('id', 'DESC')->limit(1)->get('wa_flows')->row_array();
                if ($fRow) {
                    $flowId = $flowId > 0 ? $flowId : (int)$fRow['id'];
                    $vendorId = $vendorId > 0 ? $vendorId : (int)($fRow['vendor_id'] ?? 0);
                    $metaFlowId = trim((string)($fRow['meta_flow_id'] ?? ''));
                }
            }
            $this->Sk_Wa_Flow_studio_model->add_submission([
                'vendor_id'     => $vendorId,
                'flow_id'       => $flowId ?: null,
                'meta_flow_id'  => $metaFlowId !== '' ? $metaFlowId : null,
                'contact_phone' => substr($contactPhone !== '' ? $contactPhone : $token, 0, 32),
                'flow_token'    => substr($token, 0, 255),
                'payload_json'  => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'status'        => strtolower($action) === 'ping' ? 'ping' : 'received',
            ]);
        } catch (Throwable $e) {
            log_message('error', 'DVM Flow audit log: ' . $e->getMessage());
        }

        $response = sk_wa_dvm_flow_handle($data, true);
        $json = json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            $this->_plain(500, json_encode(['error' => 'Response encode failed.']));
        }

        $encrypted = sk_wa_flow_encrypt_response($json, (string)$dec['aes'], (string)$dec['iv']);
        if ($encrypted === '') {
            $this->_plain(500, json_encode(['error' => 'Response encrypt failed.']));
        }
        $this->_plain(200, $encrypted);
    }

    private function _plain(int $status, string $body): void {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        http_response_code($status);
        header('Content-Type: text/plain; charset=utf-8');
        echo $body;
        exit;
    }
}
