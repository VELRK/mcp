<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Weekly SEO Report as a Meta WhatsApp Flow (not a document template).
 *
 * Screen flow (all inside WhatsApp — details are NOT opened as a browser PDF):
 *   SUMMARY  → short intro + "View report"
 *   DETAILS  → all report fields (TextBody + TextInputs) + Done
 *   PDF      → optional open_url page with Back → DETAILS
 *
 * Dynamic values are passed in flow_action_payload.data.
 */

/**
 * Shared screen data model for SEO report Flow.
 *
 * @return array<string,array<string,string>>
 */
function sk_wa_seo_report_flow_data_model(): array {
    return [
        'client_name'     => ['type' => 'string', '__example__' => 'ABC Technologies'],
        'shop_name'       => ['type' => 'string', '__example__' => 'Webpulls'],
        'start_date'      => ['type' => 'string', '__example__' => '2026-11-23'],
        'end_date'        => ['type' => 'string', '__example__' => '2026-11-29'],
        'pdf_url'         => ['type' => 'string', '__example__' => 'https://example.com/report.pdf'],
        'pdf_label'       => ['type' => 'string', '__example__' => 'ABC_Weekly_SEO_Report.pdf'],
        'website'         => ['type' => 'string', '__example__' => 'https://webpulls.com'],
        'tagline'         => ['type' => 'string', '__example__' => 'SEO, AEO & GEO Performance Platform'],
        'report_summary'  => ['type' => 'string', '__example__' => "Client: ABC Technologies\nPeriod: 2026-11-23 - 2026-11-29\nShop: Webpulls"], // plain example — no ${}
        'organic_traffic' => ['type' => 'string', '__example__' => '12,450'],
        'keywords_ranked' => ['type' => 'string', '__example__' => '86'],
        'conversions'     => ['type' => 'string', '__example__' => '34'],
    ];
}

function sk_wa_seo_report_flow_json(): array {
    $data = sk_wa_seo_report_flow_data_model();

    return [
        'version'       => '7.0',
        // Chat opener only (not a Flow screen). Screens start at SUMMARY after tap.
        'send_message'  => [
            'header'      => '',
            'body'        => 'Hi ${data.client_name}, your ${data.shop_name} Weekly SEO report is ready. Tap to open.',
            'footer'      => '',
            'cta'         => 'View report',
            'omit_header' => true,
            'omit_footer' => true,
        ],
        'routing_model' => [
            'SUMMARY' => ['DETAILS'],
            'DETAILS' => ['PDF'],
            'PDF'     => [],
        ],
        'screens' => [
            [
                'id'       => 'SUMMARY',
                'title'    => 'Weekly SEO report',
                'terminal' => false,
                'data'     => $data,
                'layout'   => [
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
                            'text' => 'Your ${data.shop_name} Weekly SEO Performance Report is ready for ${data.start_date} - ${data.end_date}.',
                        ],
                        [
                            'type' => 'TextCaption',
                            'text' => 'Tap below to view the full report inside WhatsApp.',
                        ],
                        [
                            'type'            => 'Footer',
                            'label'           => 'View report',
                            'on-click-action' => [
                                'name' => 'navigate',
                                'next' => ['type' => 'screen', 'name' => 'DETAILS'],
                                'payload' => new stdClass(),
                            ],
                        ],
                    ],
                ],
            ],
            [
                // Second screen: full report inside WhatsApp (not browser PDF)
                'id'       => 'DETAILS',
                'title'    => 'Report details',
                'terminal' => false,
                'data'     => $data,
                'layout'   => [
                    'type'     => 'SingleColumnLayout',
                    'children' => [
                        [
                            'type' => 'TextHeading',
                            'text' => 'Report details',
                        ],
                        [
                            'type' => 'TextSubheading',
                            'text' => '${data.shop_name}',
                        ],
                        [
                            'type' => 'TextBody',
                            'text' => 'Client: ${data.client_name}' . "\n" . 'Period: ${data.start_date} - ${data.end_date}' . "\n" . 'Website: ${data.website}',
                        ],
                        [
                            'type' => 'TextBody',
                            'text' => 'Organic traffic: ${data.organic_traffic}' . "\n" . 'Keywords ranked: ${data.keywords_ranked}' . "\n" . 'Conversions: ${data.conversions}',
                        ],
                        [
                            'type' => 'TextCaption',
                            'text' => '${data.tagline}',
                        ],
                        [
                            'type' => 'TextCaption',
                            'text' => 'Optional PDF page is next — or finish below.',
                        ],
                        // Form inputs pre-filled from flow_action_payload (name matches data keys)
                        [
                            'type'     => 'Form',
                            'name'     => 'report_details_form',
                            'children' => [
                                [
                                    'type'       => 'TextInput',
                                    'name'       => 'client_name',
                                    'label'      => 'Client name',
                                    'input-type' => 'text',
                                    'required'   => false,
                                ],
                                [
                                    'type'       => 'TextInput',
                                    'name'       => 'shop_name',
                                    'label'      => 'Shop',
                                    'input-type' => 'text',
                                    'required'   => false,
                                ],
                                [
                                    'type'       => 'TextInput',
                                    'name'       => 'start_date',
                                    'label'      => 'Period start',
                                    'input-type' => 'text',
                                    'required'   => false,
                                ],
                                [
                                    'type'       => 'TextInput',
                                    'name'       => 'end_date',
                                    'label'      => 'Period end',
                                    'input-type' => 'text',
                                    'required'   => false,
                                ],
                                [
                                    'type'       => 'TextInput',
                                    'name'       => 'website',
                                    'label'      => 'Website',
                                    'input-type' => 'text',
                                    'required'   => false,
                                ],
                                [
                                    'type'       => 'TextInput',
                                    'name'       => 'organic_traffic',
                                    'label'      => 'Organic traffic',
                                    'input-type' => 'text',
                                    'required'   => false,
                                ],
                                [
                                    'type'       => 'TextInput',
                                    'name'       => 'keywords_ranked',
                                    'label'      => 'Keywords ranked',
                                    'input-type' => 'text',
                                    'required'   => false,
                                ],
                                [
                                    'type'       => 'TextInput',
                                    'name'       => 'conversions',
                                    'label'      => 'Conversions',
                                    'input-type' => 'text',
                                    'required'   => false,
                                ],
                                [
                                    'type'     => 'TextArea',
                                    'name'     => 'report_summary',
                                    'label'    => 'Full summary',
                                    'required' => false,
                                ],
                                [
                                    'type'            => 'Footer',
                                    'label'           => 'View PDF',
                                    'on-click-action' => [
                                        'name'    => 'navigate',
                                        'next'    => ['type' => 'screen', 'name' => 'PDF'],
                                        'payload' => new stdClass(),
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                // Optional PDF page — Back returns to details (explicit button)
                'id'       => 'PDF',
                'title'    => 'PDF report',
                'terminal' => true,
                'success'  => true,
                'data'     => $data,
                'layout'   => [
                    'type'     => 'SingleColumnLayout',
                    'children' => [
                        [
                            'type' => 'TextHeading',
                            'text' => 'PDF report',
                        ],
                        [
                            'type' => 'TextBody',
                            'text' => 'Optional full PDF for ${data.client_name}.',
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
                            'type' => 'TextCaption',
                            'text' => 'Tap the top back arrow to return to report details, or Done to finish.',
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
            ],
        ],
    ];
}

function sk_wa_seo_report_flow_filename(string $clientName): string {
    $safe = preg_replace('/[^A-Za-z0-9]+/', '_', trim($clientName)) ?: 'Client';
    $safe = trim((string)$safe, '_');
    return ($safe !== '' ? $safe : 'Client') . '_Weekly_SEO_Report.pdf';
}

/**
 * @param array<string,mixed> $row phone, client_name, start_date, end_date, pdf_url, shop_name, website, tagline, metrics…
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
    $start = trim((string)($row['start_date'] ?? ''));
    $end = trim((string)($row['end_date'] ?? ''));
    $organic = trim((string)($row['organic_traffic'] ?? $row['custom_2'] ?? ''));
    $keywords = trim((string)($row['keywords_ranked'] ?? $row['custom_3'] ?? ''));
    $conversions = trim((string)($row['conversions'] ?? $row['custom_4'] ?? ''));

    $summary = trim((string)($row['report_summary'] ?? ''));
    if ($summary === '') {
        $lines = [
            'Client: ' . $client,
            'Shop: ' . $shop,
            'Period: ' . $start . ' - ' . $end,
            'Website: ' . ($website !== '' ? $website : '—'),
        ];
        if ($organic !== '') {
            $lines[] = 'Organic traffic: ' . $organic;
        }
        if ($keywords !== '') {
            $lines[] = 'Keywords ranked: ' . $keywords;
        }
        if ($conversions !== '') {
            $lines[] = 'Conversions: ' . $conversions;
        }
        $summary = implode("\n", $lines);
    }

    return [
        'client_name'     => $client,
        'shop_name'       => $shop,
        'start_date'      => $start,
        'end_date'        => $end,
        'pdf_url'         => $pdf,
        'pdf_label'       => trim((string)($row['pdf_label'] ?? '')) ?: sk_wa_seo_report_flow_filename($client),
        'website'         => $website !== '' ? $website : 'https://webpulls.com',
        'tagline'         => $tagline,
        'report_summary'  => $summary,
        'organic_traffic' => $organic !== '' ? $organic : '—',
        'keywords_ranked' => $keywords !== '' ? $keywords : '—',
        'conversions'     => $conversions !== '' ? $conversions : '—',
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
        'notes'             => 'In-WhatsApp details (SUMMARY→DETAILS). Optional PDF screen with Back. Send with flow_action_payload.',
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
 * Extract data model + example values from a Flow Studio row (merges all screens).
 *
 * @return array{screen:string,fields:array<string,array{type:string,example:string}>,examples:array<string,string>,needs_pdf:bool,preview_blocks:array,title:string}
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

    $fields = [];
    $examples = [];
    foreach ($screens as $screen) {
        if (!is_array($screen)) {
            continue;
        }
        $dataModel = is_array($screen['data'] ?? null) ? $screen['data'] : [];
        if ($dataModel instanceof stdClass) {
            $dataModel = (array)$dataModel;
        }
        foreach ($dataModel as $key => $meta) {
            if (!is_string($key) || $key === '' || isset($fields[$key])) {
                continue;
            }
            $ex = '';
            $type = 'string';
            if (is_array($meta)) {
                $type = (string)($meta['type'] ?? 'string');
                $rawEx = $meta['__example__'] ?? '';
                if ($type === 'array' || is_array($rawEx) || is_bool($rawEx)) {
                    // Structured arrays/booleans are populated by Flow endpoint INIT / data_exchange, not text inputs.
                    continue;
                }
                $ex = is_scalar($rawEx) ? (string)$rawEx : '';
            } elseif (is_string($meta)) {
                $ex = $meta;
            }
            $fields[$key] = ['type' => $type, 'example' => $ex];
            $examples[$key] = $ex;
        }
        // Also discover keys only referenced in text (Hai ${data.customer_name}) so send/campaign can fill them.
        if (function_exists('sk_wa_flow_studio_collect_data_refs')) {
            foreach (sk_wa_flow_studio_collect_data_refs($screen['layout']['children'] ?? []) as $refKey) {
                if ($refKey === '' || isset($fields[$refKey])) {
                    continue;
                }
                $fields[$refKey] = ['type' => 'string', 'example' => ''];
                $examples[$refKey] = '';
            }
        }
    }

    // Prefer DETAILS screen for phone preview (full report), else first screen
    $previewScreen = $screen0;
    foreach ($screens as $screen) {
        if (is_array($screen) && strtoupper((string)($screen['id'] ?? '')) === 'DETAILS') {
            $previewScreen = $screen;
            break;
        }
    }

    $needsPdf = false;
    $blocks = [];
    $children = is_array($previewScreen['layout']['children'] ?? null) ? $previewScreen['layout']['children'] : [];
    $flat = [];
    $stack = $children;
    while ($stack) {
        $c = array_shift($stack);
        if (!is_array($c)) {
            continue;
        }
        if ((string)($c['type'] ?? '') === 'Form' && !empty($c['children']) && is_array($c['children'])) {
            foreach ($c['children'] as $inner) {
                $stack[] = $inner;
            }
            continue;
        }
        $flat[] = $c;
    }
    foreach ($flat as $c) {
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
            continue;
        }
        if (in_array($type, ['TextInput', 'TextArea'], true)) {
            $name = (string)($c['name'] ?? '');
            $label = (string)($c['label'] ?? $name);
            $blocks[] = ['type' => 'TextBody', 'text' => $label . ': ${data.' . $name . '}'];
        }
    }

    // PDF is optional — only flag needs_pdf when pdf_url is in the model (for UI upload box),
    // but send will not hard-fail if empty (details work without PDF).
    if (isset($fields['pdf_url'])) {
        $needsPdf = true;
    }

    return [
        'screen'         => $screenId,
        'fields'         => $fields,
        'examples'       => $examples,
        'needs_pdf'      => $needsPdf,
        'pdf_optional'   => true,
        'preview_blocks' => $blocks,
        'title'          => (string)($previewScreen['title'] ?? $screen0['title'] ?? $flowRow['name'] ?? 'Flow'),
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
 * Does a template's buttons_json include a FLOW button targeting this Meta Flow?
 *
 * @param array<string,mixed> $template
 */
function sk_wa_flow_template_targets_flow(array $template, string $metaFlowId, string $flowName = ''): bool {
    if (!function_exists('sk_wa_cloud_decode_buttons')) {
        $CI =& get_instance();
        $CI->load->helper('sk_whatsapp_cloud');
    }
    $buttons = sk_wa_cloud_decode_buttons($template['buttons_json'] ?? ($template['meta_payload'] ?? ''));
    $metaFlowId = trim($metaFlowId);
    $flowName = trim($flowName);
    foreach ($buttons as $btn) {
        if (strtoupper((string)($btn['type'] ?? '')) !== 'FLOW') {
            continue;
        }
        $bid = trim((string)($btn['flow_id'] ?? ''));
        $bname = trim((string)($btn['flow_name'] ?? ''));
        if ($metaFlowId !== '' && $bid !== '' && $bid === $metaFlowId) {
            return true;
        }
        if ($flowName !== '' && $bname !== '' && strcasecmp($bname, $flowName) === 0) {
            return true;
        }
    }
    return false;
}

/**
 * Resolve the Flow's linked send template (tenant-scoped).
 *
 * @param array<string,mixed> $flowRow
 * @return array{ok:bool,error:string,template:?array}
 */
function sk_wa_flow_resolve_reengagement_template(array $flowRow): array {
    $CI =& get_instance();
    $CI->load->helper(['sk_whatsapp_cloud', 'sk_wa_flow_studio']);
    $CI->load->model('Sk_Whatsapp_cloud_model');
    $vendorId = (int)($flowRow['vendor_id'] ?? 0);
    $tplId = (int)($flowRow['reengagement_template_id'] ?? 0);
    $metaId = trim((string)($flowRow['meta_flow_id'] ?? ''));
    $flowName = trim((string)($flowRow['name'] ?? ''));

    if ($vendorId < 1) {
        return ['ok' => false, 'error' => 'Vendor context required for template isolation.', 'template' => null];
    }
    if ($tplId < 1 && $metaId !== '') {
        foreach (sk_wa_flow_list_flow_button_templates($vendorId, $metaId) as $cand) {
            if (!empty($cand['_flow_match']) && strtoupper(trim((string)($cand['status'] ?? ''))) === 'APPROVED') {
                $candId = (int)($cand['id'] ?? 0);
                if ($candId > 0) {
                    if (!empty($flowRow['id']) && $CI->db->table_exists('wa_flows') && $CI->db->field_exists('reengagement_template_id', 'wa_flows')) {
                        $CI->db->where('id', (int)$flowRow['id'])->where('vendor_id', $vendorId)->update('wa_flows', ['reengagement_template_id' => $candId]);
                    }
                    return ['ok' => true, 'error' => '', 'template' => $cand];
                }
            }
        }
    }
    if ($tplId < 1) {
        return [
            'ok'       => false,
            'error'    => 'No APPROVED WhatsApp template with a Flow button is linked yet. Open this Flow in Flow Studio and click "Create & submit Flow template" (or link an APPROVED Flow template), wait for Meta APPROVED status, then send.',
            'template' => null,
        ];
    }
    $template = $CI->Sk_Whatsapp_cloud_model->get_template($tplId, $vendorId);
    if (!$template) {
        return [
            'ok'       => false,
            'error'    => 'Linked send template not found for this tenant (wrong account or deleted).',
            'template' => null,
        ];
    }
    $tplStatus = strtoupper(trim((string)($template['status'] ?? '')));
    if ($tplStatus !== 'APPROVED') {
        return [
            'ok'       => false,
            'error'    => 'Linked template "' . (string)($template['name'] ?? '') . '" is not APPROVED yet (status: ' . ($tplStatus !== '' ? $tplStatus : 'unknown') . '). Wait for Meta approval or resubmit.',
            'template' => $template,
        ];
    }
    if ($metaId === '') {
        return ['ok' => false, 'error' => 'Invalid Flow ID — publish the Flow on Meta first.', 'template' => $template];
    }
    if (!sk_wa_flow_template_targets_flow($template, $metaId, $flowName)) {
        return [
            'ok'       => false,
            'error'    => 'Linked template Flow button must target this Flow Meta ID (' . $metaId . ').',
            'template' => $template,
        ];
    }
    return ['ok' => true, 'error' => '', 'template' => $template];
}

/**
 * Templates for this vendor that include a FLOW button (Flow Studio picker).
 *
 * @return list<array<string,mixed>>
 */
function sk_wa_flow_list_flow_button_templates(int $vendorId, string $metaFlowId = ''): array {
    $CI =& get_instance();
    if ($vendorId < 1) {
        return [];
    }
    $CI->load->helper('sk_whatsapp_cloud');
    $CI->load->model('Sk_Whatsapp_cloud_model');
    $rows = $CI->Sk_Whatsapp_cloud_model->list_templates($vendorId);
    $out = [];
    foreach ($rows as $row) {
        $buttons = sk_wa_cloud_decode_buttons($row['buttons_json'] ?? '');
        $hasFlow = false;
        $matches = false;
        foreach ($buttons as $btn) {
            if (strtoupper((string)($btn['type'] ?? '')) !== 'FLOW') {
                continue;
            }
            $hasFlow = true;
            $bid = trim((string)($btn['flow_id'] ?? ''));
            if ($metaFlowId !== '' && $bid !== '' && $bid === $metaFlowId) {
                $matches = true;
            }
        }
        if (!$hasFlow) {
            continue;
        }
        $row['_flow_match'] = $matches;
        $out[] = $row;
    }
    usort($out, static function ($a, $b) {
        $am = !empty($a['_flow_match']) ? 0 : 1;
        $bm = !empty($b['_flow_match']) ? 0 : 1;
        if ($am !== $bm) {
            return $am - $bm;
        }
        $as = strtoupper((string)($a['status'] ?? '')) === 'APPROVED' ? 0 : 1;
        $bs = strtoupper((string)($b['status'] ?? '')) === 'APPROVED' ? 0 : 1;
        if ($as !== $bs) {
            return $as - $bs;
        }
        return strcmp((string)($a['name'] ?? ''), (string)($b['name'] ?? ''));
    });
    return $out;
}

/**
 * Build payload data map for Flow send (screen fields + aliases).
 *
 * @param array<string,mixed> $flowRow
 * @param array<string,string> $payloadData
 * @return array{ok:bool,error:string,data:array<string,string>}
 */
function sk_wa_flow_studio_prepare_send_data(array $flowRow, array $payloadData): array {
    $preview = sk_wa_flow_studio_send_preview($flowRow);
    $data = [];
    foreach ($preview['fields'] as $key => $meta) {
        $data[$key] = trim((string)($payloadData[$key] ?? $meta['example'] ?? ''));
    }
    foreach ($payloadData as $k => $v) {
        if (is_string($k) && $k !== '' && !array_key_exists($k, $data)) {
            $data[$k] = trim((string)$v);
        }
    }
    $displayName = trim((string)($data['customer_name'] ?? $data['client_name'] ?? $data['name']
        ?? $payloadData['customer_name'] ?? $payloadData['client_name'] ?? $payloadData['name'] ?? ''));
    if ($displayName !== '') {
        foreach (['customer_name', 'client_name', 'name'] as $nk) {
            if (isset($preview['fields'][$nk]) || array_key_exists($nk, $data) || array_key_exists($nk, $payloadData)) {
                $data[$nk] = $displayName;
            }
        }
    }
    $pdfOptional = !empty($preview['pdf_optional']);
    if (!empty($preview['needs_pdf']) && !$pdfOptional) {
        $pdf = trim((string)($data['pdf_url'] ?? ''));
        if ($pdf === '' || stripos($pdf, 'https://') !== 0) {
            return ['ok' => false, 'error' => 'This Flow needs an HTTPS PDF URL (upload a PDF or paste https://…).', 'data' => $data];
        }
    }
    if (!empty($data['pdf_url']) && stripos((string)$data['pdf_url'], 'https://') !== 0) {
        $data['pdf_url'] = '';
    }
    return ['ok' => true, 'error' => '', 'data' => $data];
}

/**
 * Record outbound Flow message metadata cleanly into flow_campaign_messages (syncing status & token).
 *
 * @param array<string,mixed> $flowRow
 * @param array<string,mixed> $info
 */
function sk_wa_flow_track_outbound_send(array $flowRow, string $peer, array $info): void {
    try {
        $CI =& get_instance();
        if (!isset($CI->db)) {
            return;
        }
        $CI->load->model('Sk_Flow_tracking_model');
        $CI->Sk_Flow_tracking_model->record_outbound_message([
            'campaign_id'          => (int)($info['campaign_id'] ?? 0) ?: null,
            'legacy_recipient_id'  => (int)($info['legacy_recipient_id'] ?? 0) ?: null,
            'tenant_id'            => (int)($flowRow['vendor_id'] ?? 0),
            'flow_id'              => (int)($flowRow['id'] ?? 0),
            'meta_flow_id'         => (string)($flowRow['meta_flow_id'] ?? ''),
            'user_id'              => (int)($info['user_id'] ?? 0) ?: null,
            'customer_name'        => (string)($info['customer_name'] ?? ''),
            'customer_phone'       => $peer,
            'phone_number_id'      => (string)($info['phone_number_id'] ?? ''),
            'wamid'                => (string)($info['wamid'] ?? ''),
            'flow_token'           => (string)($info['flow_token'] ?? ''),
            'delivery_mode'        => (string)($info['delivery_mode'] ?? 'template'),
            'template_id'          => (int)($info['template_id'] ?? 0) ?: null,
            'template_name'        => (string)($info['template_name'] ?? ''),
            'campaign_source'      => (string)($info['campaign_source'] ?? 'direct_send'),
            'status'               => !empty($info['ok']) ? 'sent' : 'failed',
            'error_text'           => (string)($info['error'] ?? ''),
            'request_payload_json' => $info['data'] ?? null,
        ]);
    } catch (Throwable $e) {
        log_message('error', 'Flow tracking outbound store: ' . $e->getMessage());
    }
}

/**
 * Flow Studio send: uses linked APPROVED template (for 24h+ delivery), or sends a
 * standalone interactive Flow message directly when $channel === 'interactive' (24h window only).
 *
 * @param object $waCloud
 * @param array<string,mixed> $flowRow
 * @param array<string,string> $payloadData
 * @param array<string,mixed> $settings
 * @param string $channel 'auto'|'template'|'interactive'
 * @param array<string,mixed> $trackContext
 */
function sk_wa_flow_studio_send_message($waCloud, array $flowRow, string $peer, array $payloadData, array $settings = [], string $channel = 'auto', array $trackContext = []): array {
    $CI =& get_instance();
    $CI->load->helper(['sk_wa_flow_studio', 'sk_whatsapp', 'sk_whatsapp_cloud', 'sk_wa_flow_tracking']);
    $channel = strtolower(trim($channel));
    if (!in_array($channel, ['auto', 'template', 'interactive'], true)) {
        $channel = 'auto';
    }
    $metaId = trim((string)($flowRow['meta_flow_id'] ?? ''));
    if ($metaId === '') {
        return ['ok' => false, 'error' => 'This Flow is not on Meta yet. Publish it first.', 'channel' => $channel === 'interactive' ? 'interactive' : 'template'];
    }
    $status = strtoupper((string)($flowRow['meta_status'] ?? ''));
    if ($status !== 'PUBLISHED' && $channel !== 'interactive') {
        return [
            'ok'      => false,
            'error'   => 'Publish the Flow on Meta before sending. Sends use the linked APPROVED template with a Flow button.',
            'channel' => 'template',
        ];
    }

    $prepared = sk_wa_flow_studio_prepare_send_data($flowRow, $payloadData);
    if (empty($prepared['ok'])) {
        return ['ok' => false, 'error' => (string)($prepared['error'] ?? 'Invalid send data.'), 'channel' => $channel === 'interactive' ? 'interactive' : 'template'];
    }
    $data = $prepared['data'];
    $vendorId = (int)($flowRow['vendor_id'] ?? 0);
    $flowId = (int)($flowRow['id'] ?? 0);
    $campId = (int)($trackContext['campaign_id'] ?? 0);
    $legRecId = (int)($trackContext['legacy_recipient_id'] ?? 0);
    $phoneNumId = (string)(sk_wa_cloud_config($settings, $vendorId > 0 ? $vendorId : null)['phone_number_id'] ?? '');
    $preview = sk_wa_flow_studio_send_preview($flowRow);
    $allowedFieldKeys = array_keys(is_array($preview['fields'] ?? null) ? $preview['fields'] : []);
    $flowActionData = [];
    foreach ($allowedFieldKeys as $fk) {
        if (array_key_exists($fk, $data) && trim((string)$data[$fk]) !== '') {
            $flowActionData[$fk] = (string)$data[$fk];
        }
    }
    $flowToken = sk_wa_flow_build_correlation_token($vendorId, $campId, $flowId, $peer, $legRecId);
    $windowStatus = sk_wa_cloud_customer_window_status($peer, $vendorId, null, $metaId);

    if ($channel === 'auto') {
        $autoResolved = sk_wa_flow_resolve_reengagement_template($flowRow);
        if (!empty($windowStatus['window_open']) && empty($autoResolved['ok'])) {
            // 24h window is OPEN and no approved template is needed — allow direct standalone Flow!
            $channel = 'interactive';
        } elseif (!empty($autoResolved['ok'])) {
            $channel = 'template';
        } else {
            return [
                'ok'      => false,
                'error'   => (string)($windowStatus['reason'] ?? '24-hour window is closed and no APPROVED Flow template is linked.'),
                'channel' => 'template',
                'window'  => $windowStatus,
            ];
        }
    }

    if ($channel === 'interactive') {
        $entry = sk_wa_flow_studio_entry_message($flowRow, $data);
        $screen = trim((string)($entry['screen'] ?? ($preview['screen'] ?? 'START'))) ?: 'START';
        $needsEndpoint = function_exists('sk_wa_flow_studio_needs_endpoint') && sk_wa_flow_studio_needs_endpoint($flowRow);
        $actionParams = [
            'flow_message_version' => '3',
            'flow_token'           => $flowToken,
            'flow_id'              => $metaId,
            'flow_cta'             => (string)($entry['cta'] ?? 'Open'),
            'flow_action'          => $needsEndpoint ? 'data_exchange' : 'navigate',
            'mode'                 => $status === 'PUBLISHED' ? 'published' : 'draft',
        ];
        if (!$needsEndpoint) {
            $actionParams['flow_action_payload'] = $flowActionData
                ? ['screen' => $screen, 'data' => $flowActionData]
                : ['screen' => $screen];
        }
        $interactive = [
            'type'   => 'flow',
            'body'   => ['text' => trim((string)($entry['body'] ?? '')) !== '' ? (string)$entry['body'] : 'Please tap below to open the form.'],
            'action' => [
                'name'       => 'flow',
                'parameters' => $actionParams,
            ],
        ];
        $headerPayload = sk_wa_flow_studio_entry_header_payload($entry);
        if ($headerPayload) {
            if (in_array($headerPayload['type'] ?? '', ['image', 'video', 'document'], true)) {
                $htype = (string)$headerPayload['type'];
                $hlink = (string)($headerPayload[$htype]['link'] ?? '');
                if ($hlink !== '') {
                    static $entryMediaCache = [];
                    $mimeGuess = $htype === 'document' ? 'application/pdf' : ($htype === 'video' ? 'video/mp4' : 'image/jpeg');
                    $up = sk_wa_cloud_upload_media_for_meta($waCloud, $hlink, $mimeGuess, $entryMediaCache);
                    if (!empty($up['id'])) {
                        unset($headerPayload[$htype]['link']);
                        $headerPayload[$htype]['id'] = (string)$up['id'];
                    }
                }
            }
            $interactive['header'] = $headerPayload;
        }
        if (empty($entry['omit_footer']) && trim((string)($entry['footer'] ?? '')) !== '') {
            $interactive['footer'] = ['text' => (string)$entry['footer']];
        }
        $res = $waCloud->send_interactive($peer, $interactive);
        $wamid = (string)($res['data']['messages'][0]['id'] ?? '');
        $ok = !empty($res['success']);
        sk_wa_flow_track_outbound_send($flowRow, $peer, array_merge($trackContext, [
            'ok'              => $ok,
            'wamid'           => $wamid,
            'flow_token'      => $flowToken,
            'delivery_mode'   => 'interactive',
            'phone_number_id' => $phoneNumId,
            'data'            => $data,
            'error'           => $ok ? '' : (string)($res['message'] ?? 'Standalone interactive Flow send failed.'),
        ]));
        if ($ok) {
            if (isset($CI->Sk_Wa_Flow_studio_model)) {
                $CI->Sk_Wa_Flow_studio_model->add_submission([
                    'vendor_id'     => $vendorId,
                    'flow_id'       => $flowId ?: null,
                    'meta_flow_id'  => $metaId,
                    'contact_phone' => preg_replace('/\D+/', '', $peer) ?? '',
                    'flow_token'    => $flowToken,
                    'payload_json'  => json_encode(['channel' => 'interactive', 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'status'        => 'sent',
                ]);
            }
            return [
                'ok'            => true,
                'error'         => '',
                'data'          => $data,
                'wamid'         => $wamid,
                'flow_token'    => $flowToken,
                'raw'           => $res['data'] ?? null,
                'channel'       => 'interactive',
                'template_name' => '',
                'template_id'   => 0,
                'window'        => $windowStatus,
            ];
        }
        return [
            'ok'            => false,
            'error'         => (string)($res['message'] ?? 'Standalone interactive Flow send failed.'),
            'raw'           => $res['raw'] ?? ($res['data'] ?? null),
            'channel'       => 'interactive',
            'template_name' => '',
            'window'        => $windowStatus,
        ];
    }

    $resolved = sk_wa_flow_resolve_reengagement_template($flowRow);
    if (empty($resolved['ok']) || empty($resolved['template'])) {
        return [
            'ok'      => false,
            'error'   => (string)($resolved['error'] ?? 'Linked send template required.'),
            'channel' => 'template',
        ];
    }
    $template = $resolved['template'];
    $tplName = trim((string)($template['name'] ?? ''));
    $tplLang = trim((string)($template['language'] ?? 'en')) ?: 'en';
    if ($tplName === '') {
        return ['ok' => false, 'error' => 'Linked template has no name.', 'channel' => 'template'];
    }

    $ctx = $data;
    if (!isset($ctx['customer_phone']) && $peer !== '') {
        $ctx['customer_phone'] = $peer;
    }
    $ctx['_wa_flow_token'] = $flowToken;
    if ($flowActionData) {
        $ctx['_wa_flow_action_data'] = $flowActionData;
    }

    static $flowMediaCache = [];
    $kind = sk_wa_cloud_template_kind($template);
    if ($kind === 'document') {
        $pdfUrl = trim((string)($data['pdf_url'] ?? $template['media_url'] ?? ''));
        if ($pdfUrl !== '') {
            $up = sk_wa_cloud_upload_pdf_for_meta($waCloud, $pdfUrl, $flowMediaCache);
            if (!empty($up['id'])) {
                $ctx['_wa_document_id'] = (string)$up['id'];
                $fname = trim((string)($data['pdf_label'] ?? ''));
                if ($fname === '') {
                    $fname = basename((string)(parse_url($pdfUrl, PHP_URL_PATH) ?: 'document.pdf')) ?: 'document.pdf';
                }
                $ctx['_wa_document_filename'] = $fname;
            }
        }
    } elseif ($kind === 'image' || $kind === 'video') {
        $mediaUrl = trim((string)($template['media_url'] ?? ''));
        if ($mediaUrl !== '') {
            $mimeGuess = $kind === 'video' ? 'video/mp4' : 'image/jpeg';
            $pathGuess = strtolower((string)(parse_url($mediaUrl, PHP_URL_PATH) ?: $mediaUrl));
            if ($kind === 'image') {
                if (preg_match('/\.png$/i', $pathGuess)) {
                    $mimeGuess = 'image/png';
                } elseif (preg_match('/\.webp$/i', $pathGuess)) {
                    $mimeGuess = 'image/webp';
                }
            } elseif (preg_match('/\.(3gp|mov)$/i', $pathGuess)) {
                $mimeGuess = preg_match('/\.3gp$/i', $pathGuess) ? 'video/3gpp' : 'video/quicktime';
            }
            $up = sk_wa_cloud_upload_media_for_meta($waCloud, $mediaUrl, $mimeGuess, $flowMediaCache);
            if (!empty($up['id'])) {
                $ctx['_wa_media_id'] = (string)$up['id'];
            } elseif (!empty($up['link'])) {
                $ctx['_wa_media_link'] = (string)$up['link'];
            }
        }
    }

    $built = sk_wa_cloud_send_components($template, $ctx);
    $components = is_array($built['components'] ?? null) ? $built['components'] : [];
    $res = $waCloud->send_template($peer, $tplName, $tplLang, $components);
    $wamid = (string)($res['data']['messages'][0]['id'] ?? '');
    $ok = !empty($res['success']);
    sk_wa_flow_track_outbound_send($flowRow, $peer, array_merge($trackContext, [
        'ok'              => $ok,
        'wamid'           => $wamid,
        'flow_token'      => $flowToken,
        'delivery_mode'   => 'template',
        'template_id'     => (int)($template['id'] ?? 0),
        'template_name'   => $tplName,
        'phone_number_id' => $phoneNumId,
        'data'            => $data,
        'error'           => $ok ? '' : (string)($res['message'] ?? 'Send Flow template failed.'),
    ]));
    if ($ok) {
        try {
            $CI->load->helper('sk_wa_inbox');
            if (function_exists('sk_wa_inbox_store_outbound')) {
                $outPayload = [
                    'messaging_product' => 'whatsapp',
                    'recipient_type'    => 'individual',
                    'to'                => $peer,
                    'type'              => 'template',
                    'template'          => [
                        'name'       => $tplName,
                        'language'   => ['code' => $tplLang],
                        'components' => $components,
                    ],
                ];
                sk_wa_inbox_store_outbound($peer, $outPayload, is_array($res) ? $res : [], $vendorId, $phoneNumId);
            }
        } catch (Throwable $e) {
            log_message('error', 'Flow template inbox store: ' . $e->getMessage());
        }
        if (isset($CI->Sk_Wa_Flow_studio_model)) {
            $CI->Sk_Wa_Flow_studio_model->add_submission([
                'vendor_id'     => $vendorId,
                'flow_id'       => $flowId ?: null,
                'meta_flow_id'  => $metaId,
                'contact_phone' => preg_replace('/\D+/', '', $peer) ?? '',
                'flow_token'    => $flowToken,
                'payload_json'  => json_encode([
                    'channel'       => 'template',
                    'template_name' => $tplName,
                    'template_id'   => (int)($template['id'] ?? 0),
                    'data'          => $data,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'status'        => 'sent',
            ]);
        }
        return [
            'ok'            => true,
            'error'         => '',
            'data'          => $data,
            'wamid'         => $wamid,
            'flow_token'    => $flowToken,
            'raw'           => $res['data'] ?? null,
            'channel'       => 'template',
            'template_name' => $tplName,
            'template_id'   => (int)($template['id'] ?? 0),
            'window'        => $windowStatus,
        ];
    }
    return [
        'ok'            => false,
        'error'         => (string)($res['message'] ?? 'Send Flow template failed.'),
        'raw'           => $res['raw'] ?? ($res['data'] ?? null),
        'channel'       => 'template',
        'template_name' => $tplName,
        'window'        => $windowStatus,
    ];
}

/**
 * Send interactive Flow message with dynamic report + optional PDF URL.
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
