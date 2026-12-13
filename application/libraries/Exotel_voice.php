<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Exotel_voice {

    private $cfg = [];

    public function __construct(array $params = []) {
        $CI =& get_instance();
        $CI->config->load('voice_ai', true);
        $base = (array)$CI->config->item('exotel', 'voice_ai');
        $this->cfg = array_merge($base, $params);
    }

    public function verify_webhook_signature(string $rawBody, string $signatureHeader = '', string $queryToken = ''): bool {
        $secret = trim((string)($this->cfg['webhook_secret'] ?? ''));
        if ($secret === '') {
            return true;
        }
        if ($queryToken !== '' && hash_equals($secret, $queryToken)) {
            return true;
        }
        if ($signatureHeader !== '') {
            $expected = base64_encode(hash_hmac('sha256', $rawBody, $secret, true));
            if (hash_equals($expected, $signatureHeader)) {
                return true;
            }
        }
        return false;
    }

    public function initiate_outbound_call(string $from, string $to, string $callerId = '', string $statusCallbackUrl = ''): array {
        $sid = trim((string)($this->cfg['account_sid'] ?? ''));
        $key = trim((string)($this->cfg['api_key'] ?? ''));
        $tok = trim((string)($this->cfg['api_token'] ?? ''));
        $sub = trim((string)($this->cfg['subdomain'] ?? 'api.exotel.com'));

        if ($sid === '' || $key === '' || $tok === '') {
            return ['success' => false, 'message' => 'Exotel credentials are not configured.'];
        }

        $url = "https://{$sub}/v1/Accounts/{$sid}/Calls/connect.json";
        $post = [
            'From'     => $from,
            'To'       => $to,
            'CallerId' => $callerId !== '' ? $callerId : (string)($this->cfg['default_caller'] ?? ''),
        ];
        if ($statusCallbackUrl !== '') {
            $post['StatusCallback'] = $statusCallbackUrl;
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query($post),
            CURLOPT_USERPWD        => "{$key}:{$tok}",
            CURLOPT_TIMEOUT        => 20,
        ]);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        if ($resp === false) {
            return ['success' => false, 'message' => 'Exotel request failed: ' . $err];
        }
        $decoded = json_decode($resp, true);
        return [
            'success' => $code >= 200 && $code < 300,
            'status'  => $code,
            'data'    => is_array($decoded) ? $decoded : $resp,
        ];
    }

    public function build_gather_xml(string $promptText, string $actionUrl, string $language = 'en-IN', string $audioUrl = ''): string {
        $say = htmlspecialchars($promptText, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $act = htmlspecialchars($actionUrl, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $lang = htmlspecialchars($language, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $inner = $audioUrl !== ''
            ? '<Play>' . htmlspecialchars($audioUrl, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</Play>'
            : "<Say language=\"{$lang}\">{$say}</Say>";

        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Response>'
            . "<Gather input=\"speech dtmf\" action=\"{$act}\" method=\"POST\" speechTimeout=\"auto\" timeout=\"6\">"
            . $inner
            . '</Gather>'
            . "<Say language=\"{$lang}\">We did not receive any input. Goodbye.</Say>"
            . '<Hangup/>'
            . '</Response>';
    }

    public function build_transfer_xml(string $message, string $transferNumber, string $callerId = '', bool $record = true): string {
        $say = htmlspecialchars($message, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $num = htmlspecialchars(preg_replace('/[^0-9+]/', '', $transferNumber), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $cid = $callerId !== '' ? ' callerId="' . htmlspecialchars($callerId, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '"' : '';
        $rec = $record ? ' record="true"' : '';
        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Response>'
            . "<Say>{$say}</Say>"
            . "<Dial{$cid}{$rec}>{$num}</Dial>"
            . '</Response>';
    }

    public function build_hold_xml(string $holdMessage = 'Please hold while we connect you.', string $musicUrl = ''): string {
        $say = htmlspecialchars($holdMessage, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $play = $musicUrl !== '' ? '<Play loop="0">' . htmlspecialchars($musicUrl, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</Play>' : '';
        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Response>'
            . "<Say>{$say}</Say>"
            . $play
            . '<Pause length="10"/>'
            . '</Response>';
    }

    public function build_hangup_xml(string $message): string {
        $say = htmlspecialchars($message, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Response>'
            . "<Say>{$say}</Say>"
            . '<Hangup/>'
            . '</Response>';
    }
}
