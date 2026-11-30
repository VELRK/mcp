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
                        'text' => 'Reporting period: ${data.start_date} – ${data.end_date}.',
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
                        'text' => '${data.shop_name} – ${data.tagline}',
                    ],
                    [
                        'type'            => 'Footer',
                        'label'           => 'Done',
                        'on-click-action' => [
                            'name'    => 'complete',
                            'payload' => [
                                'opened'      => '1',
                                'client_name' => '${data.client_name}',
                            ],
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
 * Send interactive Flow message with dynamic report + PDF URL.
 *
 * @param object $waCloud Whatsapp_cloud library
 * @param array<string,mixed> $row
 */
function sk_wa_seo_report_flow_send($waCloud, string $peer, int $vendorId, array $row, array $settings = []): array {
    $CI =& get_instance();
    $CI->load->model('Sk_Wa_Flow_studio_model');
    $ensured = sk_wa_seo_report_flow_ensure($vendorId, false);
    $metaId = trim((string)($ensured['meta_flow_id'] ?? ''));
    if ($metaId === '') {
        // Try local row
        $local = $CI->db->where('vendor_id', $vendorId)->where('slug', 'weekly_seo_report_flow')->get('wa_flows')->row_array();
        $metaId = trim((string)($local['meta_flow_id'] ?? ''));
    }
    if ($metaId === '') {
        $pub = sk_wa_seo_report_flow_ensure($vendorId, true);
        $metaId = trim((string)($pub['meta_flow_id'] ?? ''));
        if ($metaId === '') {
            return ['ok' => false, 'error' => $pub['text'] ?? 'SEO Report Flow is not on Meta yet. Publish from Flow Studio.'];
        }
    }
    $data = sk_wa_seo_report_flow_payload($row, $settings);
    if ($data['pdf_url'] === '' || stripos($data['pdf_url'], 'https://') !== 0) {
        return ['ok' => false, 'error' => 'Each send needs an https pdf_url (Meta Flow opens the PDF link).'];
    }
    $shop = $data['shop_name'];
    $interactive = [
        'type'   => 'flow',
        'header' => ['type' => 'text', 'text' => 'Weekly SEO report'],
        'body'   => [
            'text' => 'Hi ' . $data['client_name'] . ', your ' . $shop . ' weekly SEO report is ready. Tap to open the Flow and view the PDF.',
        ],
        'footer' => ['text' => function_exists('mb_substr') ? mb_substr($shop, 0, 60) : substr($shop, 0, 60)],
        'action' => [
            'name'       => 'flow',
            'parameters' => [
                'flow_message_version' => '3',
                'flow_token'           => 'seo|' . $vendorId . '|' . preg_replace('/\D+/', '', $peer) . '|' . substr(md5($data['pdf_url']), 0, 12),
                'flow_id'              => $metaId,
                'flow_cta'             => 'View report',
                'flow_action'          => 'navigate',
                'flow_action_payload'  => [
                    'screen' => 'REPORT',
                    'data'   => $data,
                ],
            ],
        ],
    ];
    $res = $waCloud->send_interactive($peer, $interactive);
    if (!empty($res['success'])) {
        if (isset($CI->Sk_Wa_Flow_studio_model)) {
            $CI->Sk_Wa_Flow_studio_model->add_submission([
                'vendor_id'     => $vendorId,
                'flow_id'       => (int)($ensured['flow_id'] ?? 0) ?: null,
                'meta_flow_id'  => $metaId,
                'contact_phone' => preg_replace('/\D+/', '', $peer) ?? '',
                'payload_json'  => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'status'        => 'sent',
            ]);
        }
        return ['ok' => true, 'error' => ''];
    }
    return ['ok' => false, 'error' => (string)($res['message'] ?? 'Send Flow failed.')];
}
