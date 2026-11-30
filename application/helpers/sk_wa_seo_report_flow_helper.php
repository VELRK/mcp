<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Weekly SEO Report as a Meta WhatsApp Flow (not a document template).
 * Dynamic client / dates / PDF URL are passed in flow_action_payload (and optional data_exchange).
 * Meta Flows cannot attach a binary PDF header — the customer opens ${data.pdf_url}.
 */

function sk_wa_seo_report_flow_json(): array {
    return [
        'version'       => '7.0',
        'routing_model' => [
            'REPORT' => [],
        ],
        'screens' => [[
            'id'       => 'REPORT',
            'title'    => 'Weekly SEO report',
            'terminal' => true,
            'success'  => true,
            'data'     => [
                'client_name' => ['type' => 'string', '__example__' => 'ABC Technologies'],
                'shop_name'   => ['type' => 'string', '__example__' => 'Webpulls'],
                'start_date'  => ['type' => 'string', '__example__' => '2026-11-23'],
                'end_date'    => ['type' => 'string', '__example__' => '2026-11-29'],
                'pdf_url'     => ['type' => 'string', '__example__' => 'https://example.com/report.pdf'],
                'pdf_label'   => ['type' => 'string', '__example__' => 'ABC_Weekly_SEO_Report.pdf'],
                'website'     => ['type' => 'string', '__example__' => 'https://webpulls.com'],
                'tagline'     => ['type' => 'string', '__example__' => 'SEO, AEO & GEO Performance Platform'],
            ],
            'layout' => [
                'type'     => 'SingleColumnLayout',
                'children' => [
                    [
                        'type' => 'TextHeading',
                        'text' => 'Weekly SEO report',
                    ],
                    [
                        'type' => 'TextBody',
                        'text' => 'Hi ${data.client_name},',
                    ],
                    [
                        'type' => 'TextBody',
                        'text' => 'Your ${data.shop_name} Weekly SEO Performance Report is ready!',
                    ],
                    [
                        'type' => 'TextBody',
                        'text' => 'Reporting period: ${data.start_date} - ${data.end_date}.',
                    ],
                    [
                        'type' => 'TextBody',
                        'text' => 'Open your detailed weekly SEO report PDF below.',
                    ],
                    [
                        'type' => 'TextCaption',
                        'text' => '${data.pdf_label}',
                    ],
                    [
                        'type'            => 'EmbeddedLink',
                        'text'            => 'Open PDF report',
                        'on-click-action' => [
                            'name' => 'open_url',
                            'url'  => '${data.pdf_url}',
                        ],
                    ],
                    [
                        'type' => 'TextBody',
                        'text' => 'Thank you for choosing ${data.shop_name}!',
                    ],
                    [
                        'type' => 'TextCaption',
                        'text' => '${data.website}',
                    ],
                    [
                        'type' => 'TextCaption',
                        'text' => '${data.shop_name}',
                    ],
                    [
                        'type' => 'TextCaption',
                        'text' => '${data.tagline}',
                    ],
                    [
                        'type'            => 'Footer',
                        'label'           => 'Done',
                        'on-click-action' => [
                            'name'    => 'complete',
                            'payload' => new stdClass(),
                        ],
                    ],
                ],
            ],
        ]],
    ];
}

function sk_wa_seo_report_flow_filename(string $clientName): string {
    $safe = preg_replace('/[^A-Za-z0-9]+/', '_', trim($clientName)) ?: 'Client';
    $safe = trim((string)$safe, '_');
    return ($safe !== '' ? $safe : 'Client') . '_Weekly_SEO_Report.pdf';
}

/**
 * @param array<string,mixed> $row phone, client_name, start_date, end_date, pdf_url, shop_name, website, tagline
 * @return array<string,string>
 */
function sk_wa_seo_report_flow_payload(array $row, array $settings = []): array {
    $client = trim((string)($row['client_name'] ?? $row['name'] ?? 'Client'));
    $shop = trim((string)($row['shop_name'] ?? $settings['site_name'] ?? 'Webpulls'));
    if ($shop === '') {
        $shop = 'Webpulls';
    }
    $pdf = trim((string)($row['pdf_url'] ?? ''));
    $website = trim((string)($row['website'] ?? $row['custom_1'] ?? 'https://webpulls.com'));
    $tagline = trim((string)($row['tagline'] ?? 'SEO, AEO & GEO Performance Platform'));
    return [
        'client_name' => $client,
        'shop_name'   => $shop,
        'start_date'  => trim((string)($row['start_date'] ?? '')),
        'end_date'    => trim((string)($row['end_date'] ?? '')),
        'pdf_url'     => $pdf,
        'pdf_label'   => trim((string)($row['pdf_label'] ?? '')) ?: sk_wa_seo_report_flow_filename($client),
        'website'     => $website !== '' ? $website : 'https://webpulls.com',
        'tagline'     => $tagline,
    ];
}

/**
 * Ensure a Flow Studio row + Meta Flow for weekly SEO report.
 *
 * @return array{ok:bool,flow_id:int,meta_flow_id:string,text:string}
 */
function sk_wa_seo_report_flow_ensure(int $vendorId, bool $publishMeta = true): array {
    if ($vendorId < 1) {
        return ['ok' => false, 'flow_id' => 0, 'meta_flow_id' => '', 'text' => 'Vendor context required.'];
    }
    $CI =& get_instance();
    $CI->load->helper(['sk_whatsapp_cloud', 'sk_wa_flow_studio']);
    $CI->load->model('Sk_Wa_Flow_studio_model');
    $CI->load->model('Sk_Admin_model');
    sk_wa_flow_studio_ensure_schema();

    $slug = 'weekly_seo_report_flow';
    $existing = $CI->db->where('vendor_id', $vendorId)->where('slug', $slug)->get('wa_flows')->row_array();
    $builder = sk_wa_seo_report_flow_json();
    $gen = sk_wa_flow_studio_generate_json($builder);
    $payload = [
        'vendor_id'         => $vendorId,
        'name'              => 'Weekly SEO Report Flow',
        'slug'              => $slug,
        'categories'        => 'OTHER',
        'flow_json_version' => '7.0',
        'data_api_version'  => '', // static Flow — no Meta endpoint / health check
        'endpoint_uri'      => null,
        'builder_json'      => json_encode($builder, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'generated_json'    => json_encode($gen['json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'notes'             => 'Dynamic PDF via open_url (${data.pdf_url}). Send with flow_action_payload.',
    ];
    if ($existing) {
        $flowId = (int)$existing['id'];
        $CI->Sk_Wa_Flow_studio_model->save($payload, $flowId);
    } else {
        $payload['meta_status'] = 'DRAFT';
        $payload['publish_status'] = 'draft';
        $flowId = $CI->Sk_Wa_Flow_studio_model->save($payload, 0);
    }
    $row = $CI->Sk_Wa_Flow_studio_model->get($flowId, $vendorId);
    $metaId = trim((string)($row['meta_flow_id'] ?? ''));
    $text = $existing ? 'SEO Report Flow updated locally.' : 'SEO Report Flow created locally.';

    if (!$publishMeta) {
        return ['ok' => true, 'flow_id' => $flowId, 'meta_flow_id' => $metaId, 'text' => $text];
    }

    $settings = $CI->Sk_Admin_model->get_settings();
    $settings['vendor_id'] = $vendorId;
    if ($metaId === '') {
        $created = sk_wa_flow_studio_meta_create($row, $settings, $vendorId);
        if (empty($created['ok'])) {
            return ['ok' => false, 'flow_id' => $flowId, 'meta_flow_id' => '', 'text' => $created['text']];
        }
        $metaId = (string)($created['data']['id'] ?? '');
        $CI->Sk_Wa_Flow_studio_model->save([
            'meta_flow_id' => $metaId !== '' ? $metaId : null,
            'meta_status'  => 'DRAFT',
        ], $flowId);
    }
    if ($metaId !== '') {
        $pub = sk_wa_flow_studio_meta_publish($metaId, $settings, $vendorId);
        if (!empty($pub['ok'])) {
            $CI->Sk_Wa_Flow_studio_model->save([
                'meta_status'    => 'PUBLISHED',
                'publish_status' => 'published',
            ], $flowId);
            $text .= ' Published to Meta.';
        } else {
            $text .= ' Meta publish: ' . $pub['text'];
            return ['ok' => false, 'flow_id' => $flowId, 'meta_flow_id' => $metaId, 'text' => $text];
        }
    }
    sk_wa_flow_studio_log($vendorId, $flowId, 'seo_report_ensure', ['meta_flow_id' => $metaId]);
    return ['ok' => true, 'flow_id' => $flowId, 'meta_flow_id' => $metaId, 'text' => $text];
}

/**
 * Extract first-screen data model + example values from a Flow Studio row.
 *
 * @return array{screen:string,fields:array<string,array{type:string,example:string}>,examples:array<string,string>,needs_pdf:bool,preview_blocks:array}
 */
function sk_wa_flow_studio_send_preview(array $flowRow): array {
    $CI =& get_instance();
    $CI->load->helper('sk_wa_flow_studio');
    $builder = json_decode((string)($flowRow['builder_json'] ?? ''), true);
    $gen = json_decode((string)($flowRow['generated_json'] ?? ''), true);
    $src = is_array($gen) && !empty($gen['screens']) ? $gen : (is_array($builder) ? $builder : []);
    $screens = is_array($src['screens'] ?? null) ? $src['screens'] : [];
    $screen0 = is_array($screens[0] ?? null) ? $screens[0] : [];
    $screenId = trim((string)($screen0['id'] ?? 'START'));
    $dataModel = is_array($screen0['data'] ?? null) ? $screen0['data'] : [];
    $fields = [];
    $examples = [];
    foreach ($dataModel as $key => $meta) {
        if (!is_string($key) || $key === '') {
            continue;
        }
        $ex = '';
        $type = 'string';
        if (is_array($meta)) {
            $type = (string)($meta['type'] ?? 'string');
            $ex = (string)($meta['__example__'] ?? '');
        } elseif (is_string($meta)) {
            $ex = $meta;
        }
        $fields[$key] = ['type' => $type, 'example' => $ex];
        $examples[$key] = $ex;
    }
    $needsPdf = isset($fields['pdf_url']);
    $blocks = [];
    $children = is_array($screen0['layout']['children'] ?? null) ? $screen0['layout']['children'] : [];
    foreach ($children as $c) {
        if (!is_array($c)) {
            continue;
        }
        $type = (string)($c['type'] ?? '');
        $text = (string)($c['text'] ?? $c['label'] ?? '');
        if ($type === 'EmbeddedLink' && !empty($c['on-click-action']['url'])) {
            $url = (string)$c['on-click-action']['url'];
            if (stripos($url, 'pdf') !== false || stripos($url, '${data.pdf_url}') !== false) {
                $needsPdf = true;
            }
            $blocks[] = ['type' => $type, 'text' => $text !== '' ? $text : 'Open link', 'url' => $url];
            continue;
        }
        if ($type === 'Footer') {
            $blocks[] = ['type' => 'Footer', 'text' => $text !== '' ? $text : 'Continue'];
            continue;
        }
        if (in_array($type, ['TextHeading', 'TextSubheading', 'TextBody', 'TextCaption'], true)) {
            $blocks[] = ['type' => $type, 'text' => $text];
        }
    }
    return [
        'screen'         => $screenId,
        'fields'         => $fields,
        'examples'       => $examples,
        'needs_pdf'      => $needsPdf,
        'preview_blocks' => $blocks,
        'title'          => (string)($screen0['title'] ?? $flowRow['name'] ?? 'Flow'),
    ];
}

/**
 * Fill ${data.x} placeholders in preview text.
 *
 * @param array<string,string> $data
 */
function sk_wa_flow_studio_fill_preview_text(string $text, array $data): string {
    return (string)preg_replace_callback('/\$\{data\.([a-zA-Z0-9_]+)\}/', static function ($m) use ($data) {
        $k = $m[1];
        return array_key_exists($k, $data) ? (string)$data[$k] : $m[0];
    }, $text);
}

/**
 * Send any published Flow Studio flow with navigate + flow_action_payload data.
 *
 * @param object $waCloud
 * @param array<string,mixed> $flowRow
 * @param array<string,string> $payloadData
 */
function sk_wa_flow_studio_send_message($waCloud, array $flowRow, string $peer, array $payloadData, array $settings = []): array {
    $CI =& get_instance();
    $CI->load->helper(['sk_wa_flow_studio', 'sk_whatsapp']);
    $metaId = trim((string)($flowRow['meta_flow_id'] ?? ''));
    if ($metaId === '') {
        return ['ok' => false, 'error' => 'This Flow is not on Meta yet. Publish it first.'];
    }
    $status = strtoupper((string)($flowRow['meta_status'] ?? ''));
    $preview = sk_wa_flow_studio_send_preview($flowRow);
    $screen = $preview['screen'] !== '' ? $preview['screen'] : 'START';
    $data = [];
    foreach ($preview['fields'] as $key => $meta) {
        $data[$key] = trim((string)($payloadData[$key] ?? $meta['example'] ?? ''));
    }
    // Allow extra keys from form
    foreach ($payloadData as $k => $v) {
        if (is_string($k) && $k !== '' && !array_key_exists($k, $data)) {
            $data[$k] = trim((string)$v);
        }
    }
    if (!empty($preview['needs_pdf'])) {
        $pdf = trim((string)($data['pdf_url'] ?? ''));
        if ($pdf === '' || stripos($pdf, 'https://') !== 0) {
            return ['ok' => false, 'error' => 'This Flow needs an HTTPS PDF URL (upload a PDF or paste https://…).'];
        }
    }
    $name = (string)($flowRow['name'] ?? 'Flow');
    $client = (string)($data['client_name'] ?? $data['name'] ?? 'there');
    $body = 'Hi ' . $client . ', tap below to open “' . $name . '”.';
    if (!empty($data['shop_name'])) {
        $body = 'Hi ' . $client . ', your ' . $data['shop_name'] . ' update is ready. Tap to open.';
    }
    $cta = !empty($preview['needs_pdf']) ? 'View report' : 'Open';
    $interactive = [
        'type'   => 'flow',
        'header' => ['type' => 'text', 'text' => function_exists('mb_substr') ? mb_substr($name, 0, 60) : substr($name, 0, 60)],
        'body'   => ['text' => function_exists('mb_substr') ? mb_substr($body, 0, 1024) : substr($body, 0, 1024)],
        'footer' => ['text' => 'WhatsApp Flow'],
        'action' => [
            'name'       => 'flow',
            'parameters' => [
                'flow_message_version' => '3',
                'flow_token'           => 'fs|' . (int)($flowRow['vendor_id'] ?? 0) . '|' . preg_replace('/\D+/', '', $peer) . '|' . substr(md5($metaId . json_encode($data)), 0, 12),
                'flow_id'              => $metaId,
                'flow_cta'             => $cta,
                'flow_action'          => 'navigate',
                'mode'                 => $status === 'PUBLISHED' ? 'published' : 'draft',
                'flow_action_payload'  => [
                    'screen' => $screen,
                    'data'   => $data,
                ],
            ],
        ],
    ];
    // Meta only allows mode=draft for unpublished; omit mode when published
    if ($status === 'PUBLISHED') {
        unset($interactive['action']['parameters']['mode']);
    }
    $res = $waCloud->send_interactive($peer, $interactive);
    if (!empty($res['success'])) {
        if (isset($CI->Sk_Wa_Flow_studio_model)) {
            $CI->Sk_Wa_Flow_studio_model->add_submission([
                'vendor_id'     => (int)($flowRow['vendor_id'] ?? 0),
                'flow_id'       => (int)($flowRow['id'] ?? 0) ?: null,
                'meta_flow_id'  => $metaId,
                'contact_phone' => preg_replace('/\D+/', '', $peer) ?? '',
                'payload_json'  => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'status'        => 'sent',
            ]);
        }
        return ['ok' => true, 'error' => '', 'data' => $data];
    }
    return ['ok' => false, 'error' => (string)($res['message'] ?? 'Send Flow failed.')];
}

/**
 * Send interactive Flow message with dynamic report + PDF URL.
 *
 * @param object $waCloud Whatsapp_cloud library
 * @param array<string,mixed> $row
 */
function sk_wa_seo_report_flow_send($waCloud, string $peer, int $vendorId, array $row, array $settings = []): array {
    $CI =& get_instance();
    $CI->load->model('Sk_Wa_Flow_studio_model');
    $ensured = sk_wa_seo_report_flow_ensure($vendorId, false);
    $local = $CI->db->where('vendor_id', $vendorId)->where('slug', 'weekly_seo_report_flow')->get('wa_flows')->row_array();
    if (!$local) {
        return ['ok' => false, 'error' => 'SEO Report Flow not found. Create it from Flow Studio first.'];
    }
    $data = sk_wa_seo_report_flow_payload($row, $settings);
    return sk_wa_flow_studio_send_message($waCloud, $local, $peer, $data, $settings);
}
