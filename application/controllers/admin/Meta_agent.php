<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'controllers/admin/Sk_Base.php';

/**
 * Admin UI for Meta Business Agent per WhatsApp phone number.
 */
class Meta_agent extends Sk_Base {

    public function __construct() {
        parent::__construct();
        // Platform admin session only (role admin/superadmin). Still allow while
        // impersonating a vendor so the sidebar Meta Business Agent link works.
        $vendorLogin = !empty($this->session->userdata('sk_vendor_login'));
        $adminId = (int)$this->session->userdata('sk_admin_id');
        $role = strtolower(trim((string)($this->session->userdata('sk_admin_role') ?: ($this->admin['role'] ?? ''))));
        $platformAdmin = !$vendorLogin && $adminId > 0 && in_array($role, ['superadmin', 'admin'], true);
        if (!$platformAdmin && !$this->is_super_admin()) {
            show_error('Access denied. Platform admin only.', 403);
        }
        $this->load->helper(['sk_whatsapp_cloud', 'sk_meta_business_agent', 'sk_meta_catalog', 'sk_dotenv', 'sk_ai_workflow']);
        $this->load->model(['Sk_Vendor_whatsapp_account_model', 'Sk_Vendor_meta_agent_model', 'Sk_Vendor_model']);
        sk_wa_cloud_ensure_schema();
        $this->Sk_Vendor_meta_agent_model->ensure_schema();
        sk_app_ensure_deploy_schema();
    }

    public function index() {
        $isVendor = !empty($this->session->userdata('sk_vendor_login'));
        $vendorId = $isVendor ? (int)$this->session->userdata('sk_vendor_id') : 0;

        if ($isVendor) {
            $accounts = $this->Sk_Vendor_whatsapp_account_model->get_for_vendor($vendorId);
        } else {
            $accounts = $this->Sk_Vendor_whatsapp_account_model->list_all('active', 300);
        }

        $settings = $this->Sk_Admin_model->get_settings();
        $rows = [];
        foreach ($accounts as $acct) {
            $phoneId = trim((string)($acct['phone_number_id'] ?? ''));
            if ($phoneId === '') {
                continue;
            }
            $vid = (int)($acct['vendor_id'] ?? 0);
            // Per-vendor BA billable ID via Meta Agent system token (not a global SaaS ID).
            if ($vid > 0 && trim((string)($acct['ba_account_id'] ?? '')) === '' && sk_meta_ba_access_token($phoneId, $settings) !== '') {
                $ensured = sk_meta_ba_ensure_billable_account_id($vid, false, $settings);
                if (!empty($ensured['ok']) && !empty($ensured['account_id'])) {
                    $acct['ba_account_id'] = (string)$ensured['account_id'];
                }
            }
            $agent = $this->Sk_Vendor_meta_agent_model->get_by_phone($phoneId);
            $vendor = null;
            if ($vid > 0) {
                $vendor = $this->Sk_Vendor_model->get_by_id($vid, false);
            }
            $rows[] = [
                'account'       => $acct,
                'agent'         => $agent,
                'vendor'        => $vendor,
                'needs_prepare' => empty($agent['eligible']) || empty($agent['onboarded']),
            ];
        }

        $cfg = sk_meta_ba_config_array();
        $data = [
            'title'           => 'Meta Business Agent',
            'rows'            => $rows,
            'platform_ready'  => sk_meta_ba_is_platform_ready(),
            'cfg'             => [
                'enabled'            => $cfg['enabled'],
                'api_base'           => $cfg['api_base'],
                'api_version'        => $cfg['api_version'],
                'default_audience'   => $cfg['default_audience'],
                'connector_base_url' => $cfg['connector_base_url'],
                'has_system_token'   => $cfg['system_user_token'] !== '',
                'has_connector_key'  => $cfg['connector_api_key'] !== '',
                'soft_handoff'       => empty($cfg['handoff_release_control']),
            ],
            'webhook_uri'     => sk_wa_meta_webhook_uri(),
        ];
        $this->render('meta/agent', $data);
    }

    public function action() {
        if (strtoupper((string)$this->input->server('REQUEST_METHOD')) !== 'POST') {
            return $this->json(['success' => false, 'message' => 'POST required.'], 405);
        }
        $phoneNumberId = trim((string)$this->input->post('phone_number_id', TRUE));
        $op = strtolower(trim((string)$this->input->post('op', TRUE)));
        if ($phoneNumberId === '' || $op === '') {
            return $this->json(['success' => false, 'message' => 'phone_number_id and op are required.']);
        }

        $acct = $this->Sk_Vendor_whatsapp_account_model->get_by_phone($phoneNumberId);
        if (!$acct) {
            return $this->json(['success' => false, 'message' => 'WhatsApp number not found or inactive.']);
        }
        $isVendor = !empty($this->session->userdata('sk_vendor_login'));
        if ($isVendor && (int)$acct['vendor_id'] !== (int)$this->session->userdata('sk_vendor_id')) {
            return $this->json(['success' => false, 'message' => 'Not allowed for this number.'], 403);
        }

        $settings = $this->Sk_Admin_model->get_settings();
        $vendorId = (int)$acct['vendor_id'];
        $shopName = 'Shop';
        if ($vendorId > 0) {
            $v = $this->Sk_Vendor_model->get_by_id($vendorId, false);
            $shopName = trim((string)($v['business_name'] ?? $v['owner_name'] ?? 'Shop')) ?: 'Shop';
        }

        $metaFail = static function (array $res, string $fallback = 'Request failed'): array {
            return [
                'message' => sk_meta_ba_human_error($res) ?: $fallback,
                'data'    => sk_meta_ba_error_data($res),
            ];
        };

        $runEligibility = function () use ($phoneNumberId, $vendorId, $settings): array {
            $res = sk_meta_ba_check_eligibility($phoneNumberId, $settings);
            $eligible = !empty($res['ok']) && (
                !empty($res['data']['eligible'])
                || !empty($res['data']['is_eligible'])
                || (($res['data']['status'] ?? '') === 'eligible')
                || !empty($res['data']['data']['eligible'])
            );
            if (!empty($res['ok']) && !$eligible && is_array($res['data'])) {
                $eligible = empty($res['data']['error']);
            }
            $this->Sk_Vendor_meta_agent_model->upsert($phoneNumberId, [
                'vendor_id'        => $vendorId,
                'eligible'         => $eligible ? 1 : 0,
                'eligibility_json' => $res['data'],
                'sync_status'      => $res['ok'] ? 'checked' : 'error',
                'last_error'       => $res['ok'] ? '' : ($res['error'] ?? 'Eligibility failed'),
                'last_synced_at'   => date('Y-m-d H:i:s'),
            ]);
            $res['eligible'] = $eligible;
            return $res;
        };

        $runOnboard = function () use ($phoneNumberId, $vendorId, $shopName, $settings): array {
            $res = sk_meta_ba_onboard($phoneNumberId, $settings);
            $agentId = '';
            if (is_array($res['data'])) {
                $agentId = (string)($res['data']['agent_id'] ?? $res['data']['id'] ?? '');
                if ($agentId === '' && is_array($res['data']['data'] ?? null)) {
                    $agentId = (string)($res['data']['data']['agent_id'] ?? $res['data']['data']['id'] ?? '');
                }
            }
            $this->Sk_Vendor_meta_agent_model->upsert($phoneNumberId, [
                'vendor_id'      => $vendorId,
                'agent_id'       => $agentId,
                'onboarded'      => !empty($res['ok']) ? 1 : 0,
                'sync_status'    => $res['ok'] ? 'onboarded' : 'error',
                'last_error'     => $res['ok'] ? '' : ($res['error'] ?? 'Onboard failed'),
                'last_synced_at' => date('Y-m-d H:i:s'),
            ]);
            // Best-effort: discover Billing Hub BA account ID and store on the WhatsApp row.
            if ($res['ok'] && $vendorId > 0) {
                sk_meta_ba_ensure_billable_account_id((int)$vendorId, false, $settings);
            }
            $setupNotes = [];
            if ($res['ok']) {
                $ins = sk_meta_ba_upsert_instructions(
                    $phoneNumberId,
                    sk_meta_ba_default_instructions($shopName),
                    $settings
                );
                if (empty($ins['ok'])) {
                    $setupNotes[] = 'instructions: ' . sk_meta_ba_human_error($ins);
                }
                $biz = sk_meta_ba_upsert_business_info($phoneNumberId, [
                    'business_name' => $shopName,
                    'description'   => $shopName . ' WhatsApp commerce assistant powered by Talk AI Pilot.',
                ], $settings);
                if (empty($biz['ok'])) {
                    $setupNotes[] = 'business_info: ' . sk_meta_ba_human_error($biz);
                }
                // BA onboard does not enable the storefront icon (Meta default is hidden).
                $storefront = sk_meta_catalog_enable_whatsapp_storefront($vendorId, $phoneNumberId, $settings);
                if (empty($storefront['ok'])) {
                    $setupNotes[] = 'catalog_icon: ' . (string)($storefront['error'] ?? 'could not enable');
                }
            }
            $res['agent_id'] = $agentId;
            $res['setup_notes'] = $setupNotes;
            return $res;
        };

        $ensurePrepared = function (bool $force = false) use ($phoneNumberId, $runEligibility, $runOnboard): array {
            $row = $this->Sk_Vendor_meta_agent_model->get_by_phone($phoneNumberId);
            $needElig = $force || empty($row['eligible']);
            $needOnboard = $force || empty($row['onboarded']) || trim((string)($row['agent_id'] ?? '')) === '';
            $out = ['ok' => true, 'error' => '', 'eligible' => !empty($row['eligible']), 'onboarded' => !empty($row['onboarded']), 'steps' => []];
            if ($needElig) {
                $elig = $runEligibility();
                $out['steps']['eligibility'] = [
                    'ok'       => !empty($elig['ok']),
                    'eligible' => !empty($elig['eligible']),
                    'error'    => $elig['error'] ?? '',
                ];
                if (empty($elig['ok'])) {
                    $out['ok'] = false;
                    $out['error'] = $elig['error'] ?? 'Eligibility failed';
                    $out['http'] = $elig['http'] ?? null;
                    $out['raw'] = $elig['raw'] ?? '';
                    $out['data'] = $elig['data'] ?? null;
                    return $out;
                }
                $out['eligible'] = !empty($elig['eligible']);
            }
            if ($needOnboard) {
                $onb = $runOnboard();
                $out['steps']['onboard'] = [
                    'ok'       => !empty($onb['ok']),
                    'agent_id' => $onb['agent_id'] ?? '',
                    'error'    => $onb['error'] ?? '',
                    'notes'    => $onb['setup_notes'] ?? [],
                ];
                if (empty($onb['ok'])) {
                    $out['ok'] = false;
                    $out['error'] = $onb['error'] ?? 'Onboard failed';
                    $out['http'] = $onb['http'] ?? null;
                    $out['raw'] = $onb['raw'] ?? '';
                    $out['data'] = $onb['data'] ?? null;
                    return $out;
                }
                $out['onboarded'] = true;
                $out['agent_id'] = $onb['agent_id'] ?? '';
            }
            return $out;
        };

        try {
            switch ($op) {
                case 'eligibility':
                case 'onboard':
                case 'prepare':
                    // Eligibility + onboard run automatically — no separate clicks needed.
                    $prep = $ensurePrepared($op === 'prepare' || $op === 'eligibility' || $op === 'onboard');
                    $fail = $metaFail($prep, 'Prepare failed');
                    $msg = $prep['ok']
                        ? ('Ready: eligible' . (!empty($prep['eligible']) ? '' : ' (check Meta)') . ', onboarded.')
                        : $fail['message'];
                    return $this->json([
                        'success'  => !empty($prep['ok']),
                        'message'  => $msg,
                        'eligible' => !empty($prep['eligible']),
                        'agent_id' => (string)($prep['agent_id'] ?? ''),
                        'op'       => 'prepare',
                        'data'     => $prep['ok'] ? $prep : $fail['data'],
                    ], $prep['ok'] ? 200 : 400);

                case 'sync_billing':
                    $billing = sk_meta_ba_ensure_billable_account_id($vendorId, true, $settings);
                    return $this->json([
                        'success' => !empty($billing['ok']),
                        'message' => !empty($billing['ok'])
                            ? ('BA billable account saved: ' . $billing['account_id'] . ' (' . ($billing['source'] ?? 'probe') . ').')
                            : ((string)($billing['error'] ?? 'Could not detect BA billable account.')),
                        'op' => 'sync_billing',
                        'ba_account_id' => (string)($billing['account_id'] ?? ''),
                        'data' => $billing,
                    ], !empty($billing['ok']) ? 200 : 400);

                case 'enable_catalog':
                case 'show_catalog':
                    $storefront = sk_meta_catalog_enable_whatsapp_storefront($vendorId, $phoneNumberId, $settings);
                    return $this->json([
                        'success' => !empty($storefront['ok']),
                        'message' => !empty($storefront['ok'])
                            ? 'WhatsApp catalog storefront icon and cart enabled for this number.'
                            : (string)($storefront['error'] ?? 'Could not enable catalog icon.'),
                        'op' => 'enable_catalog',
                        'data' => $storefront,
                    ], !empty($storefront['ok']) ? 200 : 400);

                case 'sync':
                    $prep = $ensurePrepared(false);
                    if (empty($prep['ok'])) {
                        $fail = $metaFail($prep, 'Eligibility/onboard required before sync');
                        return $this->json([
                            'success' => false,
                            'message' => $fail['message'],
                            'op'      => $op,
                            'data'    => array_merge($fail['data'], ['prepare' => $prep]),
                        ], 400);
                    }
                    $res = sk_meta_ba_sync_connector_for_phone($phoneNumberId, $vendorId, $settings);
                    if (!$res['ok']) {
                        $this->Sk_Vendor_meta_agent_model->set_error($phoneNumberId, $res['error'] ?? 'Sync failed');
                    }
                    $fail = $metaFail($res, 'Sync failed');
                    return $this->json([
                        'success' => !empty($res['ok']),
                        'message' => $res['ok'] ? 'Connector and tools synced.' : $fail['message'],
                        'op'      => $op,
                        'data'    => $res['ok'] ? array_merge((array)$res['data'], ['prepare' => $prep]) : array_merge($fail['data'], is_array($res['data']) ? $res['data'] : []),
                    ], $res['ok'] ? 200 : 400);

                case 'list_skills':
                    $res = sk_meta_ba_list_skills($phoneNumberId, $settings);
                    $fail = $metaFail($res, 'List skills failed');
                    return $this->json([
                        'success' => !empty($res['ok']),
                        'message' => $res['ok']
                            ? ('Found ' . (int)($res['data']['count'] ?? 0) . ' skill(s) on Meta.')
                            : $fail['message'],
                        'op'      => $op,
                        'data'    => $res['ok'] ? $res['data'] : $fail['data'],
                    ], $res['ok'] ? 200 : 400);

                case 'list_connectors':
                    $res = sk_meta_ba_list_connectors($phoneNumberId, $settings);
                    $fail = $metaFail($res, 'List connectors failed');
                    return $this->json([
                        'success' => !empty($res['ok']),
                        'message' => $res['ok']
                            ? ('Found ' . (int)($res['data']['count'] ?? 0) . ' connector(s) on Meta.')
                            : $fail['message'],
                        'op'      => $op,
                        'data'    => $res['ok'] ? $res['data'] : $fail['data'],
                    ], $res['ok'] ? 200 : 400);

                case 'connector_logs':
                    $row = $this->Sk_Vendor_meta_agent_model->get_by_phone($phoneNumberId);
                    $connectorId = trim((string)($row['connector_id'] ?? ''));
                    if ($connectorId === '') {
                        return $this->json(['success' => false, 'message' => 'No connector_id stored. Run Sync tools first.', 'op' => $op]);
                    }
                    $query = [
                        'limit'         => (int)$this->input->post('limit', TRUE) ?: 50,
                        'include_stats' => filter_var($this->input->post('include_stats', TRUE), FILTER_VALIDATE_BOOLEAN),
                        'summary_only'  => filter_var($this->input->post('summary_only', TRUE), FILTER_VALIDATE_BOOLEAN),
                    ];
                    $res = sk_meta_ba_connector_logs($phoneNumberId, $connectorId, $query, $settings);
                    $fail = $metaFail($res, 'Connector logs failed');
                    return $this->json([
                        'success' => !empty($res['ok']),
                        'message' => $res['ok'] ? 'Connector error logs retrieved (last 7 days max).' : $fail['message'],
                        'op'      => $op,
                        'data'    => $res['ok'] ? $res['data'] : $fail['data'],
                    ], $res['ok'] ? 200 : 400);

                case 'list_ui_skills':
                    $res = sk_meta_ba_list_all_ui_skills($phoneNumberId, $settings);
                    $fail = $metaFail($res, 'List UI skills failed');
                    return $this->json([
                        'success' => !empty($res['ok']),
                        'message' => $res['ok']
                            ? ('Found ' . (int)($res['data']['count'] ?? 0) . ' UI skill(s) on Meta.')
                            : $fail['message'],
                        'op'      => $op,
                        'data'    => $res['ok'] ? $res['data'] : $fail['data'],
                    ], $res['ok'] ? 200 : 400);

                case 'get_ui_skill':
                    $instructionId = trim((string)$this->input->post('instruction_id', TRUE));
                    $res = sk_meta_ba_get_ui_skill($phoneNumberId, $instructionId, $settings);
                    $fail = $metaFail($res, 'UI skill not found');
                    return $this->json([
                        'success' => !empty($res['ok']),
                        'message' => $res['ok'] ? 'UI skill loaded.' : $fail['message'],
                        'op'      => $op,
                        'data'    => $res['ok'] ? $res['data'] : $fail['data'],
                    ], $res['ok'] ? 200 : 400);

                case 'create_ui_skill':
                    $res = sk_meta_ba_create_ui_skill($phoneNumberId, [
                        'title'          => $this->input->post('title', TRUE),
                        'component_type' => $this->input->post('component_type', TRUE),
                        'status'         => $this->input->post('status', TRUE),
                        'instruction'    => $this->input->post('instruction', FALSE),
                        'flow_id'        => $this->input->post('flow_id', TRUE),
                    ], $settings);
                    $fail = $metaFail($res, 'Create UI skill failed');
                    return $this->json([
                        'success' => !empty($res['ok']),
                        'message' => $res['ok'] ? 'UI skill created.' : $fail['message'],
                        'op'      => $op,
                        'data'    => $res['ok'] ? $res['data'] : $fail['data'],
                    ], $res['ok'] ? 201 : 400);

                case 'update_ui_skill':
                    $instructionId = trim((string)$this->input->post('instruction_id', TRUE));
                    $patch = [];
                    foreach (['title', 'status'] as $field) {
                        $posted = $this->input->post($field, TRUE);
                        if ($posted !== null && $posted !== '') {
                            $patch[$field] = $posted;
                        }
                    }
                    $instruction = $this->input->post('instruction', FALSE);
                    if ($instruction !== null && trim((string)$instruction) !== '') {
                        $patch['instruction'] = $instruction;
                    }
                    $res = sk_meta_ba_update_ui_skill($phoneNumberId, $instructionId, $patch, $settings);
                    $fail = $metaFail($res, 'Update UI skill failed');
                    return $this->json([
                        'success' => !empty($res['ok']),
                        'message' => $res['ok'] ? 'UI skill updated.' : $fail['message'],
                        'op'      => $op,
                        'data'    => $res['ok'] ? $res['data'] : $fail['data'],
                    ], $res['ok'] ? 200 : 400);

                case 'delete_ui_skill':
                    $instructionId = trim((string)$this->input->post('instruction_id', TRUE));
                    $res = sk_meta_ba_delete_ui_skill($phoneNumberId, $instructionId, $settings);
                    $fail = $metaFail($res, 'Delete UI skill failed');
                    return $this->json([
                        'success' => !empty($res['ok']),
                        'message' => $res['ok'] ? 'UI skill deleted.' : $fail['message'],
                        'op'      => $op,
                        'data'    => $res['ok'] ? ['instruction_id' => $instructionId] : $fail['data'],
                    ], $res['ok'] ? 200 : 400);

                case 'sync_ui_skills':
                    $prep = $ensurePrepared(false);
                    if (empty($prep['ok'])) {
                        $fail = $metaFail($prep, 'Eligibility/onboard required first');
                        return $this->json(['success' => false, 'message' => $fail['message'], 'op' => $op, 'data' => $fail['data']], 400);
                    }
                    $res = sk_meta_ba_sync_shop_ui_skills($phoneNumberId, $shopName, '', $settings);
                    $fail = $metaFail($res, 'UI skill sync failed');
                    $msg = $res['ok']
                        ? (isset($res['data']['skipped']) ? (string)$res['data']['skipped'] : 'Shop UI skills synced.')
                        : $fail['message'];
                    return $this->json([
                        'success' => !empty($res['ok']),
                        'message' => $msg,
                        'op'      => $op,
                        'data'    => $res['ok'] ? $res['data'] : $fail['data'],
                    ], $res['ok'] ? 200 : 400);

                case 'sync_skills':
                    $prep = $ensurePrepared(false);
                    if (empty($prep['ok'])) {
                        $fail = $metaFail($prep, 'Eligibility/onboard required first');
                        return $this->json(['success' => false, 'message' => $fail['message'], 'op' => $op, 'data' => $fail['data']], 400);
                    }
                    $res = sk_meta_ba_sync_sales_skills(
                        $phoneNumberId,
                        sk_meta_ba_default_instructions($shopName),
                        $settings
                    );
                    $fail = $metaFail($res, 'Skill sync failed');
                    $msg = $res['ok'] ? 'Sales skills synced (typos + product/price answers).' : $fail['message'];
                    if ($res['ok'] && is_array($res['data']['warnings'] ?? null) && $res['data']['warnings']) {
                        $msg .= ' Warnings: ' . implode(' ', $res['data']['warnings']);
                    }
                    return $this->json([
                        'success' => !empty($res['ok']),
                        'message' => $msg,
                        'op'      => $op,
                        'data'    => $res['ok'] ? $res['data'] : $fail['data'],
                    ], $res['ok'] ? 200 : 400);

                case 'test':
                    $prep = $ensurePrepared(false);
                    if (empty($prep['ok'])) {
                        $fail = $metaFail($prep, 'Eligibility/onboard required first');
                        return $this->json(['success' => false, 'message' => $fail['message'], 'op' => $op, 'data' => $fail['data']], 400);
                    }
                    @set_time_limit(120);
                    $message = trim((string)$this->input->post('message', TRUE));
                    if ($message === '') {
                        $message = 'Hi, what products do you have?';
                    }
                    $res = sk_meta_ba_agent_test($phoneNumberId, $message, null, $settings);
                    $fail = $metaFail($res, 'Test failed');
                    $msg = $res['ok']
                        ? trim((string)($res['data']['agent_response'] ?? 'Test message sent to Meta Agent.'))
                        : $fail['message'];
                    if (!$res['ok'] && (int)($res['http'] ?? 0) >= 500) {
                        $msg .= ' Tip: try Test with just "Hi" first. Product questions call connectors — Sync tools, then retry.';
                    }
                    return $this->json([
                        'success' => !empty($res['ok']),
                        'message' => $msg,
                        'op'      => $op,
                        'data'    => $res['ok'] ? $res['data'] : $fail['data'],
                    ], $res['ok'] ? 200 : 400);

                case 'enable_allowlist':
                case 'enable_live':
                case 'disable':
                    if ($op !== 'disable') {
                        $prep = $ensurePrepared(false);
                        if (empty($prep['ok'])) {
                            $fail = $metaFail($prep, 'Eligibility/onboard required first');
                            return $this->json(['success' => false, 'message' => $fail['message'], 'op' => $op, 'data' => $fail['data']], 400);
                        }
                    }
                    $cfg = sk_meta_ba_config_array();
                    if ($op === 'disable') {
                        $body = [
                            'rollout' => ['enabled' => false],
                        ];
                        $audience = null;
                        $enabled = 0;
                    } elseif ($op === 'enable_allowlist') {
                        // handoff.enabled=false => soft handoff: Meta BA keeps thread control and keeps chatting.
                        $body = [
                            'ai_audience' => 'ALLOWLISTED_ONLY',
                            'rollout' => ['enabled' => true],
                            'handoff' => [
                                'enabled' => !empty($cfg['handoff_release_control']),
                                'message_selection' => 'CUSTOM',
                                'message' => $cfg['handoff_message'],
                            ],
                        ];
                        $audience = 'ALLOWLISTED_ONLY';
                        $enabled = 1;
                    } else {
                        $body = [
                            'ai_audience' => 'EVERYONE',
                            'rollout' => ['enabled' => true],
                            'handoff' => [
                                'enabled' => !empty($cfg['handoff_release_control']),
                                'message_selection' => 'CUSTOM',
                                'message' => $cfg['handoff_message'],
                            ],
                        ];
                        $audience = 'EVERYONE';
                        $enabled = 1;
                    }
                    $res = sk_meta_ba_put_settings($phoneNumberId, $body, $settings);
                    $skillNote = '';
                    if ($res['ok']) {
                        $upd = [
                            'vendor_id'      => $vendorId,
                            'agent_enabled'  => $enabled,
                            'sync_status'    => 'configured',
                            'last_error'     => '',
                            'last_synced_at' => date('Y-m-d H:i:s'),
                        ];
                        if ($audience) {
                            $upd['ai_audience'] = $audience;
                        }
                        $this->Sk_Vendor_meta_agent_model->upsert($phoneNumberId, $upd);
                        if ($enabled) {
                            $skills = sk_meta_ba_sync_sales_skills(
                                $phoneNumberId,
                                sk_meta_ba_default_instructions($shopName),
                                $settings
                            );
                            if (empty($skills['ok'])) {
                                $skillNote = ' Skills warning: ' . sk_meta_ba_human_error($skills);
                            }
                            $storefront = sk_meta_catalog_enable_whatsapp_storefront($vendorId, $phoneNumberId, $settings);
                            if (empty($storefront['ok'])) {
                                $skillNote .= ' Catalog icon warning: ' . (string)($storefront['error'] ?? 'not enabled');
                            } else {
                                $skillNote .= ' Catalog storefront icon enabled.';
                            }
                        }
                    } else {
                        $this->Sk_Vendor_meta_agent_model->set_error($phoneNumberId, $res['error'] ?? 'Settings update failed');
                    }
                    $fail = $metaFail($res, 'Settings update failed');
                    return $this->json([
                        'success' => !empty($res['ok']),
                        'message' => $res['ok'] ? ('Agent settings updated.' . $skillNote) : $fail['message'],
                        'op'      => $op,
                        'data'    => $res['ok'] ? $res['data'] : $fail['data'],
                    ], $res['ok'] ? 200 : 400);

                case 'release':
                case 'take':
                    if ($op === 'take') {
                        return $this->json(['success' => false, 'message' => 'Take control is off, so a chat is not frozen. The agent keeps replying.']);
                    }
                    $to = trim((string)$this->input->post('to', TRUE));
                    $conversationId = (int)$this->input->post('conversation_id');
                    if ($to === '' && $conversationId > 0) {
                        $this->load->model('Sk_Whatsapp_cloud_model');
                        $conv = $this->Sk_Whatsapp_cloud_model->get_conversation($conversationId);
                        $to = (string)($conv['phone'] ?? '');
                    }
                    if ($to === '') {
                        return $this->json(['success' => false, 'message' => 'Consumer phone (to) is required.']);
                    }
                    $res = sk_meta_ba_thread_control($phoneNumberId, $to, $op, $settings);
                    if ($res['ok'] && $conversationId > 0) {
                        $owner = $op === 'release' ? 'meta_agent' : 'app';
                        $this->Sk_Vendor_meta_agent_model->set_conversation_owner($conversationId, $owner, $op);
                    }
                    $fail = $metaFail($res, 'Thread control failed');
                    return $this->json([
                        'success' => !empty($res['ok']),
                        'message' => $res['ok'] ? ('Thread control: ' . $op) : $fail['message'],
                        'op'      => $op,
                        'data'    => $res['ok'] ? $res['data'] : $fail['data'],
                    ], $res['ok'] ? 200 : 400);

                default:
                    return $this->json(['success' => false, 'message' => 'Unknown op.']);
            }
        } catch (Throwable $e) {
            log_message('error', 'Meta_agent::action ' . $e->getMessage());
            $this->Sk_Vendor_meta_agent_model->set_error($phoneNumberId, $e->getMessage());
            return $this->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
