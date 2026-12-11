<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Whatsapp_cloud {

    /** @var array */
    private $cfg;

    public function __construct($settings = []) {
        $CI =& get_instance();
        $CI->load->helper('sk_whatsapp_cloud');
        $settings = is_array($settings) ? $settings : [];
        $vendorId = (int)($settings['vendor_id'] ?? 0);
        if ($vendorId < 1 && isset($CI->session) && method_exists($CI->session, 'userdata')) {
            $vendorId = (int)($CI->session->userdata('sk_vendor_id') ?? 0);
            if ($vendorId < 1) {
                $adminId = (int)($CI->session->userdata('sk_admin_id') ?? 0);
                if ($adminId > 0 && $CI->db->field_exists('vendor_id', 'admins')) {
                    $admin = $CI->db->select('vendor_id')->where('id', $adminId)->get('admins')->row_array();
                    $vendorId = (int)($admin['vendor_id'] ?? 0);
                }
            }
        }
        $this->cfg = sk_wa_cloud_config($settings ?: null, $vendorId > 0 ? $vendorId : null);
    }

    public function is_ready(): bool {
        return !empty($this->cfg['enabled'])
            && $this->cfg['access_token'] !== ''
            && $this->cfg['phone_number_id'] !== '';
    }

    public function config(): array {
        return $this->cfg;
    }

    public function list_templates(): array {
        $waba = $this->cfg['waba_id'];
        if ($waba === '') {
            return ['success' => false, 'message' => 'WhatsApp Business Account ID is missing.', 'data' => []];
        }
        $qs = http_build_query([
            'fields' => 'id,name,language,status,category,components,rejected_reason,quality_score',
            'limit'  => 100,
        ]);
        return $this->request('GET', $waba . '/message_templates?' . $qs);
    }

    public function create_template(array $payload): array {
        $waba = $this->cfg['waba_id'];
        if ($waba === '') {
            return ['success' => false, 'message' => 'WhatsApp Business Account ID is missing.'];
        }
        return $this->request('POST', $waba . '/message_templates', $payload);
    }

    public function delete_template(string $name): array {
        $waba = $this->cfg['waba_id'];
        if ($waba === '' || $name === '') {
            return ['success' => false, 'message' => 'Template name or WABA ID missing.'];
        }
        return $this->request('DELETE', $waba . '/message_templates?name=' . rawurlencode($name));
    }

    /**
     * Mark the customer message read and show the WhatsApp typing bubble
     * until the reply is sent, or for 25 seconds.
     */
    public function show_typing(string $messageId): array {
        $messageId = trim($messageId);
        $phoneId = $this->cfg['phone_number_id'];
        $token = $this->cfg['access_token'];
        if ($messageId === '' || $phoneId === '' || $token === '') {
            return ['success' => false, 'message' => 'Typing indicator is not ready.'];
        }
        $ch = curl_init($this->cfg['graph_base'] . '/' . $phoneId . '/messages');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS     => json_encode([
                'messaging_product' => 'whatsapp',
                'status'            => 'read',
                'message_id'        => $messageId,
                'typing_indicator'  => ['type' => 'text'],
            ]),
        ]);
        curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ['success' => $code >= 200 && $code < 300, 'http' => $code];
    }

    public function send_text(string $to, string $text): array {
        return $this->send_message([
            'messaging_product' => 'whatsapp',
            'recipient_type'    => 'individual',
            'to'                => $to,
            'type'              => 'text',
            'text'              => ['preview_url' => false, 'body' => $text],
        ]);
    }

    public function send_media(string $to, string $type, string $link, string $caption = '', string $filename = ''): array {
        $type = in_array($type, ['image', 'video', 'document', 'audio'], true) ? $type : 'image';
        $media = ['link' => $link];
        if ($caption !== '' && in_array($type, ['image', 'video', 'document'], true)) {
            $media['caption'] = $caption;
        }
        $filename = trim($filename);
        if ($type === 'document' && $filename !== '') {
            $media['filename'] = $filename;
        }
        return $this->send_message([
            'messaging_product' => 'whatsapp',
            'recipient_type'    => 'individual',
            'to'                => $to,
            'type'              => $type,
            $type               => $media,
        ]);
    }

    public function send_template(string $to, string $name, string $language, array $components = []): array {
        $tpl = [
            'name'     => $name,
            'language' => ['code' => $language],
        ];
        if ($components) {
            $tpl['components'] = $components;
        }
        return $this->send_message([
            'messaging_product' => 'whatsapp',
            'recipient_type'    => 'individual',
            'to'                => $to,
            'type'              => 'template',
            'template'          => $tpl,
        ]);
    }

    public function upload_media(string $absPath, string $mime): array {
        $phoneId = $this->cfg['phone_number_id'];
        if ($phoneId === '' || !is_file($absPath)) {
            return ['success' => false, 'message' => 'Media file or Phone Number ID missing.'];
        }
        $url = $this->cfg['graph_base'] . '/' . $phoneId . '/media';
        $ch = curl_init($url);
        $cfile = new CURLFile($absPath, $mime, basename($absPath));
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $this->cfg['access_token']],
            CURLOPT_POSTFIELDS     => [
                'messaging_product' => 'whatsapp',
                'type'              => $mime,
                'file'              => $cfile,
            ],
            CURLOPT_TIMEOUT        => 90,
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if ($err) {
            return ['success' => false, 'message' => $err, 'http' => $code];
        }
        $id = is_array($decoded) ? (string)($decoded['id'] ?? '') : '';
        if ($id === '') {
            return [
                'success' => false,
                'message' => $this->error_message($decoded) ?: 'Media upload failed.',
                'raw'     => $decoded,
                'http'    => $code,
            ];
        }
        return ['success' => true, 'id' => $id, 'raw' => $decoded];
    }

    public function send_payload(array $payload): array {
        return $this->send_message($payload);
    }

    public function send_interactive(string $to, array $interactive): array {
        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type'    => 'individual',
            'to'                => $to,
            'type'              => 'interactive',
            'interactive'       => $interactive,
        ];
        $result = $this->send_message($payload);
        try {
            $CI =& get_instance();
            $CI->load->helper('sk_wa_inbox');
            sk_wa_inbox_store_outbound(
                $to,
                $payload,
                is_array($result) ? $result : [],
                (int)($this->cfg['vendor_id'] ?? 0),
                (string)($this->cfg['phone_number_id'] ?? '')
            );
        } catch (Throwable $e) {
            log_message('error', 'WhatsApp inbox store outbound: ' . $e->getMessage());
        }
        return $result;
    }

    public function send_media_id(string $to, string $type, string $mediaId, string $caption = '', string $filename = ''): array {
        $type = in_array($type, ['image', 'video', 'document', 'audio'], true) ? $type : 'image';
        $media = ['id' => $mediaId];
        if ($caption !== '' && in_array($type, ['image', 'video', 'document'], true)) {
            $media['caption'] = $caption;
        }
        $filename = trim($filename);
        if ($type === 'document' && $filename !== '') {
            $media['filename'] = $filename;
        }
        return $this->send_message([
            'messaging_product' => 'whatsapp',
            'to'                => $to,
            'type'              => $type,
            $type               => $media,
        ]);
    }

    private function send_message(array $payload): array {
        $phoneId = $this->cfg['phone_number_id'];
        if ($phoneId === '') {
            return ['success' => false, 'message' => 'Phone Number ID is missing.'];
        }
        $result = $this->request('POST', $phoneId . '/messages', $payload);
        if (is_array($result) && !empty($result['success'])) {
            $this->remember_document($payload, $result);
        }
        return $result;
    }

    /**
     * @param array<string,mixed> $payload
     * @param array<string,mixed> $result
     */
    private function remember_document(array $payload, array $result): void {
        $type = strtolower(trim((string)($payload['type'] ?? '')));
        if ($type !== 'document' && $type !== 'template') {
            return;
        }
        try {
            $CI =& get_instance();
            $CI->load->helper('sk_wa_inbox');
            $doc = sk_wa_inbox_document($payload);
            $isPdf = $type === 'document' || ($type === 'template' && ($doc['id'] !== '' || $doc['link'] !== ''));
            if (!$isPdf) {
                return;
            }
            sk_wa_inbox_store_outbound(
                (string)($payload['to'] ?? ''),
                $payload,
                $result,
                (int)($this->cfg['vendor_id'] ?? 0),
                (string)($this->cfg['phone_number_id'] ?? '')
            );
        } catch (Throwable $e) {
            log_message('error', 'WhatsApp inbox store document: ' . $e->getMessage());
        }
    }

    /**
     * Explicitly hand thread control back to Meta Business Agent when desired (e.g. human/agent handoff).
     */
    public function release_thread(string $to): void {
        $phoneId = trim((string)($this->cfg['phone_number_id'] ?? ''));
        $to = preg_replace('/\D+/', '', $to) ?? '';
        if ($phoneId === '' || $to === '') {
            return;
        }
        $CI =& get_instance();
        $CI->load->helper('sk_meta_business_agent');
        if (!function_exists('sk_meta_ba_thread_control')) {
            return;
        }
        sk_meta_ba_thread_control($phoneId, $to, 'release', null);
    }

    private function request(string $method, string $path, ?array $body = null, bool $retryRegister = true): array {
        if ($this->cfg['access_token'] === '') {
            return ['success' => false, 'message' => 'Meta access token is missing.'];
        }
        $url = $this->cfg['graph_base'] . '/' . ltrim($path, '/');
        $ch = curl_init($url);
        $headers = [
            'Authorization: Bearer ' . $this->cfg['access_token'],
            'Content-Type: application/json',
        ];
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 45,
        ]);
        if ($body !== null && $method !== 'GET') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if ($err) {
            return ['success' => false, 'message' => $err, 'http' => $code];
        }
        $ok = $code >= 200 && $code < 300 && empty($decoded['error']);
        $message = $ok ? 'OK' : ($this->error_message($decoded) ?: ('HTTP ' . $code));
        if ($retryRegister && !$ok && $method !== 'GET' && strpos($message, '133010') !== false && $this->cfg['phone_number_id'] !== '') {
            $reg = sk_wa_meta_register_phone($this->cfg['phone_number_id'], $this->cfg['access_token']);
            if (!empty($reg['ok'])) {
                return $this->request($method, $path, $body, false);
            }
        }
        return [
            'success' => $ok,
            'message' => $message,
            'data'    => $decoded,
            'http'    => $code,
        ];
    }

    private function error_message($decoded): string {
        if (!is_array($decoded)) {
            return '';
        }
        $err = $decoded['error'] ?? null;
        if (is_array($err)) {
            $msg = trim((string)($err['error_user_msg'] ?? $err['message'] ?? ''));
            $code = (string)($err['code'] ?? '');
            return $code !== '' ? $msg . ' (#' . $code . ')' : $msg;
        }
        return '';
    }
}
