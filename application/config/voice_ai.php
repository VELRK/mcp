<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| Multi-Tenant AI Voice Agent Configuration (CodeIgniter + Exotel + MySQL)
|--------------------------------------------------------------------------
*/
$config['voice_ai'] = [
    'exotel' => [
        'api_key'        => getenv('EXOTEL_API_KEY') ?: '',
        'api_token'      => getenv('EXOTEL_API_TOKEN') ?: '',
        'account_sid'    => getenv('EXOTEL_ACCOUNT_SID') ?: '',
        'subdomain'      => getenv('EXOTEL_SUBDOMAIN') ?: 'api.exotel.com',
        'webhook_secret' => getenv('EXOTEL_WEBHOOK_SECRET') ?: '',
        'default_caller' => getenv('EXOTEL_DEFAULT_CALLER_ID') ?: '',
    ],
    'provider' => getenv('VOICE_AI_PROVIDER') ?: 'openai', // 'openai' or 'gemini'
    'openai' => [
        'api_key'        => getenv('OPENAI_API_KEY') ?: '',
        'realtime_model' => getenv('OPENAI_REALTIME_MODEL') ?: 'gpt-4o-realtime-preview',
        'chat_model'     => getenv('OPENAI_VOICE_CHAT_MODEL') ?: 'gpt-4o-mini',
        'stt_model'      => getenv('OPENAI_STT_MODEL') ?: 'whisper-1',
        'tts_model'      => getenv('OPENAI_TTS_MODEL') ?: 'tts-1',
        'default_voice'  => 'alloy',
        'timeout_sec'    => 25,
    ],
    'gemini' => [
        'api_key'     => getenv('GEMINI_API_KEY') ?: '',
        'model'       => getenv('GEMINI_VOICE_MODEL') ?: 'gemini-2.0-flash',
        'timeout_sec' => 25,
    ],
    'supported_languages' => [
        'ta'       => 'Tamil',
        'en'       => 'English',
        'tanglish' => 'Tanglish (Tamil + English)',
    ],
    'supported_voices' => [
        'alloy'   => 'Alloy (Neutral)',
        'echo'    => 'Echo (Male)',
        'fable'   => 'Fable (Warm)',
        'onyx'    => 'Onyx (Deep)',
        'nova'    => 'Nova (Female)',
        'shimmer' => 'Shimmer (Soft)',
    ],
    'defaults' => [
        'language'             => 'tanglish',
        'voice'                => 'nova',
        'max_turns_per_call'   => 15,
        'max_call_seconds'     => 600,
        'record_calls'         => true,
        'require_order_confirm'=> true,
    ],
];
