<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Openai_realtime {

    private $provider = 'openai';
    private $apiKey = '';
    private $chatModel = 'gpt-4o-mini';
    private $ttsModel = 'tts-1';
    private $geminiKey = '';
    private $geminiModel = 'gemini-2.0-flash';
    private $timeout = 25;

    public function __construct(array $params = []) {
        $CI =& get_instance();
        $CI->config->load('voice_ai', true);
        $cfg = (array)$CI->config->item('openai', 'voice_ai');
        $gem = (array)$CI->config->item('gemini', 'voice_ai');
        $this->provider    = strtolower(trim((string)($params['provider'] ?? $CI->config->item('provider', 'voice_ai') ?? 'openai')));
        $this->apiKey      = trim((string)($params['api_key'] ?? $cfg['api_key'] ?? ''));
        $this->chatModel   = trim((string)($params['chat_model'] ?? $cfg['chat_model'] ?? 'gpt-4o-mini'));
        $this->ttsModel    = trim((string)($params['tts_model'] ?? $cfg['tts_model'] ?? 'tts-1'));
        $this->geminiKey   = trim((string)($params['gemini_api_key'] ?? $gem['api_key'] ?? ''));
        $this->geminiModel = trim((string)($params['gemini_model'] ?? $gem['model'] ?? 'gemini-2.0-flash'));
        $this->timeout     = (int)($params['timeout_sec'] ?? $cfg['timeout_sec'] ?? 25);
    }

    public function build_system_prompt(array $agent): string {
        $lang = strtolower((string)($agent['language'] ?? 'tanglish'));
        $langRule = 'Respond naturally in Tanglish (mix of Tamil and English) as spoken in Tamil Nadu.';
        if ($lang === 'ta') {
            $langRule = 'Respond in natural spoken Tamil.';
        } elseif ($lang === 'en') {
            $langRule = 'Respond in clear, natural spoken English.';
        }

        $custom = trim((string)($agent['instructions'] ?? ''));
        return "You are an AI Voice Assistant for a business on TalkAI Pilot. "
            . "{$langRule} Keep responses concise (1-3 short sentences) suitable for phone voice playback. "
            . "Always confirm order details and total price with the customer before calling create_order with confirmed=true. "
            . "Never invent prices or stock; use the provided tools.\n"
            . ($custom !== '' ? "Business instructions: {$custom}" : '');
    }

    public function respond_with_tools(array $messages, array $tools, callable $toolExecutor): array {
        if ($this->provider === 'gemini') {
            return $this->_respond_gemini($messages, $tools, $toolExecutor);
        }
        if ($this->apiKey === '') {
            return [
                'ok'    => false,
                'reply' => 'Voice AI is not configured yet. Please contact support.',
                'usage' => ['input_tokens' => 0, 'output_tokens' => 0],
            ];
        }

        $totalIn = 0;
        $totalOut = 0;
        $handoff = false;

        for ($round = 0; $round < 4; $round++) {
            $body = [
                'model'       => $this->chatModel,
                'messages'    => $messages,
                'temperature' => 0.4,
                'max_tokens'  => 220,
            ];
            if (!empty($tools)) {
                $body['tools'] = $tools;
                $body['tool_choice'] = 'auto';
            }

            $res = $this->_post_json('https://api.openai.com/v1/chat/completions', $body);
            if (!$res['ok']) {
                return [
                    'ok'    => false,
                    'reply' => 'Sorry, I am having trouble connecting right now. Please try again.',
                    'usage' => ['input_tokens' => $totalIn, 'output_tokens' => $totalOut],
                ];
            }

            $data = $res['data'];
            $totalIn  += (int)($data['usage']['prompt_tokens'] ?? 0);
            $totalOut += (int)($data['usage']['completion_tokens'] ?? 0);

            $choice = $data['choices'][0]['message'] ?? [];
            $toolCalls = $choice['tool_calls'] ?? [];

            if (empty($toolCalls)) {
                return [
                    'ok'      => true,
                    'reply'   => trim((string)($choice['content'] ?? '')),
                    'handoff' => $handoff,
                    'usage'   => ['input_tokens' => $totalIn, 'output_tokens' => $totalOut],
                ];
            }

            $messages[] = $choice;
            foreach ($toolCalls as $tc) {
                $fnName = (string)($tc['function']['name'] ?? '');
                $args   = json_decode((string)($tc['function']['arguments'] ?? '{}'), true);
                if (!is_array($args)) {
                    $args = [];
                }
                $result = $toolExecutor($fnName, $args);
                if ($fnName === 'request_human_handoff' && !empty($result['handoff'])) {
                    $handoff = true;
                }
                $messages[] = [
                    'role'         => 'tool',
                    'tool_call_id' => (string)($tc['id'] ?? ''),
                    'content'      => json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ];
            }
        }

        return [
            'ok'      => true,
            'reply'   => 'Thank you for calling. Please hold while I connect you.',
            'handoff' => $handoff,
            'usage'   => ['input_tokens' => $totalIn, 'output_tokens' => $totalOut],
        ];
    }

    public function summarize_transcript(array $turns): string {
        if ($this->apiKey === '' || empty($turns)) {
            return '';
        }
        $lines = [];
        foreach ($turns as $t) {
            $lines[] = strtoupper((string)$t['speaker']) . ': ' . (string)$t['content'];
        }
        $res = $this->_post_json('https://api.openai.com/v1/chat/completions', [
            'model'    => $this->chatModel,
            'messages' => [
                ['role' => 'system', 'content' => 'Summarize this customer phone call in 2 concise sentences (intent, outcome, and any order/lead).'],
                ['role' => 'user', 'content' => implode("\n", $lines)],
            ],
            'max_tokens' => 120,
        ]);
        return $res['ok'] ? trim((string)($res['data']['choices'][0]['message']['content'] ?? '')) : '';
    }

    private function _respond_gemini(array $messages, array $tools, callable $toolExecutor): array {
        if ($this->geminiKey === '') {
            return [
                'ok'    => false,
                'reply' => 'Gemini Voice AI is not configured yet.',
                'usage' => ['input_tokens' => 0, 'output_tokens' => 0],
            ];
        }
        $systemText = '';
        $contents = [];
        foreach ($messages as $m) {
            if (($m['role'] ?? '') === 'system') {
                $systemText .= ($systemText !== '' ? "\n" : '') . (string)($m['content'] ?? '');
                continue;
            }
            $role = ($m['role'] ?? '') === 'assistant' ? 'model' : 'user';
            $contents[] = ['role' => $role, 'parts' => [['text' => (string)($m['content'] ?? '')]]];
        }
        $fnDecls = [];
        foreach ($tools as $t) {
            if (!empty($t['function'])) {
                $fnDecls[] = [
                    'name'        => $t['function']['name'],
                    'description' => $t['function']['description'] ?? '',
                    'parameters'  => $t['function']['parameters'] ?? ['type' => 'object', 'properties' => new stdClass()],
                ];
            }
        }
        $totalIn = 0;
        $totalOut = 0;
        $handoff = false;
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($this->geminiModel) . ':generateContent?key=' . rawurlencode($this->geminiKey);

        for ($round = 0; $round < 4; $round++) {
            $body = ['contents' => $contents];
            if ($systemText !== '') {
                $body['systemInstruction'] = ['parts' => [['text' => $systemText]]];
            }
            if (!empty($fnDecls)) {
                $body['tools'] = [['functionDeclarations' => $fnDecls]];
            }
            $res = $this->_post_json($url, $body, []);
            if (!$res['ok']) {
                return [
                    'ok'    => false,
                    'reply' => 'Sorry, I am having trouble connecting right now.',
                    'usage' => ['input_tokens' => $totalIn, 'output_tokens' => $totalOut],
                ];
            }
            $data = $res['data'];
            $totalIn  += (int)($data['usageMetadata']['promptTokenCount'] ?? 0);
            $totalOut += (int)($data['usageMetadata']['candidatesTokenCount'] ?? 0);
            $parts = $data['candidates'][0]['content']['parts'] ?? [];
            $calls = [];
            $textReply = '';
            foreach ($parts as $p) {
                if (!empty($p['functionCall'])) {
                    $calls[] = $p['functionCall'];
                } elseif (isset($p['text'])) {
                    $textReply .= (string)$p['text'];
                }
            }
            if (empty($calls)) {
                return [
                    'ok'      => true,
                    'reply'   => trim($textReply),
                    'handoff' => $handoff,
                    'usage'   => ['input_tokens' => $totalIn, 'output_tokens' => $totalOut],
                ];
            }
            $contents[] = ['role' => 'model', 'parts' => $parts];
            $fnParts = [];
            foreach ($calls as $fc) {
                $fnName = (string)($fc['name'] ?? '');
                $args   = is_array($fc['args'] ?? null) ? $fc['args'] : [];
                $result = $toolExecutor($fnName, $args);
                if ($fnName === 'request_human_handoff' && !empty($result['handoff'])) {
                    $handoff = true;
                }
                $fnParts[] = ['functionResponse' => ['name' => $fnName, 'response' => $result]];
            }
            $contents[] = ['role' => 'user', 'parts' => $fnParts];
        }

        return [
            'ok'      => true,
            'reply'   => 'Thank you for calling.',
            'handoff' => $handoff,
            'usage'   => ['input_tokens' => $totalIn, 'output_tokens' => $totalOut],
        ];
    }

    private function _post_json(string $url, array $payload, ?array $headers = null): array {
        $reqHeaders = $headers === null
            ? ['Authorization: Bearer ' . $this->apiKey, 'Content-Type: application/json']
            : array_merge(['Content-Type: application/json'], $headers);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => $reqHeaders,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            CURLOPT_TIMEOUT    => $this->timeout,
        ]);
        $raw  = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $code < 200 || $code >= 300) {
            return ['ok' => false, 'status' => $code, 'data' => null];
        }
        $decoded = json_decode($raw, true);
        return ['ok' => is_array($decoded), 'status' => $code, 'data' => $decoded];
    }
}
