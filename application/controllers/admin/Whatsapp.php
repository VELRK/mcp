<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'controllers/admin/Sk_Base.php';

class Whatsapp extends Sk_Base {

    public function __construct() {
        parent::__construct();
        $this->load->helper(['sk_whatsapp_cloud', 'sk_meta_business_agent', 'sk_ai_workflow', 'sk_wa_inbox']);
        $this->load->model('Sk_Vendor_meta_agent_model');
        $this->Sk_Vendor_meta_agent_model->ensure_schema();
        $this->load->model('Sk_Whatsapp_cloud_model');
        sk_wa_cloud_ensure_schema();
        sk_app_ensure_deploy_schema();
    }

    public function index() {
        $vid = $this->_resolve_ops_vendor_id();
        $data['title'] = 'WhatsApp Inbox';
        $data['ready'] = sk_wa_cloud_is_ready($this->Sk_Admin_model->get_settings());
        // Inbox dropdown must only list this shop's templates (vendors.id).
        $data['templates'] = $this->Sk_Whatsapp_cloud_model->list_templates($vid > 0 ? $vid : null);
        $this->load->model('Sk_Wa_Flow_studio_model');
        $data['flows'] = $this->Sk_Wa_Flow_studio_model->list_flows($vid > 0 ? $vid : 0);
        $data['webhook_url'] = site_url('shopkart-api/whatsapp/webhook');
        $this->render('whatsapp/inbox', $data);
    }

    public function conversations() {
        $search = trim((string)$this->input->get('q', TRUE));
        $vid = $this->_resolve_ops_vendor_id();
        $rows = $this->Sk_Whatsapp_cloud_model->list_conversations($search, 80, $vid > 0 ? $vid : null);
        foreach ($rows as &$row) {
            if (!empty($row['last_at'])) {
                $row['last_at'] = sk_shift_datetime($row['last_at'], 'Asia/Kolkata');
            }
            $preview = $this->_conversation_preview($row, $vid);
            if ($preview !== '') {
                $row['last_message'] = $preview;
            }
        }
        unset($row);
        return $this->json(['success' => true, 'conversations' => $rows]);
    }

    public function thread($id = 0) {
        $id = (int)$id;
        $vid = $this->_resolve_ops_vendor_id();
        $conv = $this->Sk_Whatsapp_cloud_model->get_conversation($id, $vid > 0 ? $vid : null);
        if (!$conv) {
            return $this->json(['success' => false, 'message' => 'Conversation not found.'], 404);
        }
        $after = (int)$this->input->get('after');
        if ($after < 1) {
            $this->Sk_Whatsapp_cloud_model->mark_read($id);
        }
        $msgs = $this->Sk_Whatsapp_cloud_model->list_messages($id, $after);
        $msgs = $this->_hydrate_message_media($msgs, $conv);
        $businessPhone = '';
        $phoneId = trim((string)($conv['phone_number_id'] ?? ''));
        if ($phoneId !== '') {
            $this->load->model('Sk_Vendor_whatsapp_account_model');
            $account = $this->Sk_Vendor_whatsapp_account_model->get_by_phone($phoneId, true);
            $businessPhone = trim((string)($account['display_phone'] ?? ''));
        }
        $msgs = $this->_present_inbox_messages($msgs, (int)($conv['vendor_id'] ?? 0), (string)($conv['phone'] ?? ''), $businessPhone, (string)($conv['name'] ?? ''));
        foreach ($msgs as &$msg) {
            if (!empty($msg['created_at'])) {
                $msg['created_at'] = sk_shift_datetime($msg['created_at'], 'Asia/Kolkata');
            }
        }
        unset($msg);
        $winStatus = sk_wa_cloud_customer_window_status(
            (string)($conv['phone'] ?? ''),
            (int)($conv['vendor_id'] ?? $vid)
        );
        return $this->json([
            'success'       => true,
            'conversation'  => $conv,
            'messages'      => $msgs,
            'thread_owner'  => (string)($conv['thread_owner'] ?? 'meta_agent'),
            'window_status' => $winStatus,
        ]);
    }

    public function start() {
        $phone = sk_wa_cloud_normalize_phone((string)$this->input->post('phone', TRUE));
        $name = trim((string)$this->input->post('name', TRUE));
        if (!preg_match('/^91[6-9]\d{9}$/', $phone)) {
            return $this->json(['success' => false, 'message' => 'Enter a 10-digit Indian mobile number.']);
        }
        $vid = $this->_resolve_ops_vendor_id();
        $phoneNumberId = null;
        if ($vid > 0) {
            $this->load->model('Sk_Vendor_whatsapp_account_model');
            $acc = $this->Sk_Vendor_whatsapp_account_model->resolve_for_vendor($vid);
            if ($acc && !empty($acc['phone_number_id'])) {
                $phoneNumberId = (string)$acc['phone_number_id'];
            }
        }
        $conv = $this->Sk_Whatsapp_cloud_model->find_or_create_conversation(
            $phone,
            $name,
            $vid > 0 ? $vid : null,
            $phoneNumberId
        );
        return $this->json(['success' => true, 'conversation' => $conv]);
    }

    public function send() {
        $settings = $this->Sk_Admin_model->get_settings();
        $convId = (int)$this->input->post('conversation_id');
        $opsVid = $this->_resolve_ops_vendor_id();
        $conv = $this->Sk_Whatsapp_cloud_model->get_conversation($convId, $opsVid > 0 ? $opsVid : null);
        if (!$conv) {
            return $this->json(['success' => false, 'message' => 'Conversation not found.']);
        }
        $vid = (int)($conv['vendor_id'] ?? 0);
        if ($vid < 1 && $opsVid > 0) {
            $vid = $opsVid;
        }
        if ($vid > 0) {
            $settings['vendor_id'] = $vid;
        }
        $phoneId = trim((string)($conv['phone_number_id'] ?? ''));
        if ($phoneId !== '') {
            $settings['_wa_phone_number_id'] = $phoneId;
        }
        if (!sk_wa_cloud_is_ready($settings, $vid > 0 ? $vid : null)) {
            return $this->json(['success' => false, 'message' => 'Connect Meta Cloud API in Settings → WhatsApp Cloud.']);
        }
        $liveCfg = sk_wa_cloud_config($settings, $vid > 0 ? $vid : null);
        $livePhoneId = trim((string)($liveCfg['phone_number_id'] ?? ''));
        if ($livePhoneId !== '') {
            $settings['_wa_phone_number_id'] = $livePhoneId;
            if ($livePhoneId !== $phoneId) {
                $this->Sk_Whatsapp_cloud_model->rebind_conversation_phone($convId, $livePhoneId);
                $phoneId = $livePhoneId;
            }
        }

        $type = trim((string)$this->input->post('type', TRUE));
        if (!in_array($type, ['text', 'image', 'video', 'audio', 'document', 'template'], true)) {
            $type = 'text';
        }
        if ($type === 'text' && !empty($_FILES['media']['name'])) {
            $mime = strtolower((string)($_FILES['media']['type'] ?? ''));
            if (strpos($mime, 'video/') === 0) {
                $type = 'video';
            } elseif (strpos($mime, 'audio/') === 0) {
                $type = 'audio';
            } elseif (strpos($mime, 'image/') === 0) {
                $type = 'image';
            } else {
                $type = 'document';
            }
        }
        $caption = trim((string)$this->input->post('body', FALSE));

        require_once APPPATH . 'libraries/Whatsapp_cloud.php';
        $this->whatsapp_cloud = new Whatsapp_cloud($settings);
        $result = ['success' => false, 'message' => 'Nothing to send.'];
        $mediaUrl = '';
        $mediaId = '';
        $tplName = '';
        $downloadName = '';
        $tplStore = [];
        $tplPreview = [];

        if ($type === 'text') {
            if ($caption === '') {
                return $this->json(['success' => false, 'message' => 'Type a message.']);
            }
            $result = $this->whatsapp_cloud->send_text($conv['phone'], $caption);
        } elseif ($type === 'template') {
            $tplId = (int)$this->input->post('template_id');
            $tpl = $this->Sk_Whatsapp_cloud_model->get_template($tplId, $vid > 0 ? $vid : null);
            if (!$tpl) {
                return $this->json(['success' => false, 'message' => 'Template not found.']);
            }
            $tplName = $tpl['name'];
            $user = $this->Sk_User_model->get_by_phone((string)$conv['phone']);
            $ctx = sk_wa_cloud_load_customer_context($user ?: [
                'name'  => (string)($conv['name'] ?? ''),
                'phone' => (string)$conv['phone'],
            ], $settings);
            $built = sk_wa_cloud_send_components($tpl, $ctx);
            $result = $this->whatsapp_cloud->send_template(
                $conv['phone'],
                $tpl['name'],
                $tpl['language'],
                $built['components']
            );
            $tplPreview = sk_wa_inbox_template_preview($tpl, $built['components'], $built['resolved']);
            $filled = trim((string)($tplPreview['text'] ?? ''));
            if ($caption === '' || sk_wa_inbox_is_label_body($caption)) {
                $caption = $filled !== '' ? $filled : ('Template: ' . $tpl['name']);
            }
            if (!empty($tplPreview['media_url']) && $mediaUrl === '') {
                $mediaUrl = (string)$tplPreview['media_url'];
            }
            $tplStore = sk_wa_inbox_template_store_payload(
                $tpl,
                $built['components'],
                $built['resolved'],
                is_array($result['data'] ?? null) ? $result['data'] : (is_array($result) ? $result : [])
            );
        } else {
            $file = $this->_store_upload($type);
            if (!empty($file['error'])) {
                return $this->json(['success' => false, 'message' => $file['error']]);
            }
            $mediaUrl = $file['url'];
            $abs = $file['path'];
            $mime = $file['mime'];
            $downloadName = (string)($file['filename'] ?? '');
            $up = $this->whatsapp_cloud->upload_media($abs, $mime);
            if (!empty($up['success']) && !empty($up['id'])) {
                $mediaId = $up['id'];
                $result = $this->whatsapp_cloud->send_media_id($conv['phone'], $type, $mediaId, $caption, $downloadName);
            } else {
                $result = $this->whatsapp_cloud->send_media($conv['phone'], $type, $mediaUrl, $caption, $downloadName);
            }
        }

        $wamid = '';
        if (!empty($result['data']['messages'][0]['id'])) {
            $wamid = (string)$result['data']['messages'][0]['id'];
        }
        $ok = !empty($result['success']);
        $createdAt = date('Y-m-d H:i:s');
        $existingSent = ($wamid !== '') ? $this->Sk_Whatsapp_cloud_model->find_by_wamid($wamid) : null;
        if ($existingSent) {
            $patch = [];
            if ($mediaUrl !== '') {
                $patch['media_url'] = $mediaUrl;
            }
            $existingBody = trim((string)($existingSent['body'] ?? ''));
            if ($caption !== '' && ($existingBody === '' || sk_wa_inbox_is_label_body($existingBody))) {
                $patch['body'] = $caption;
            }
            if ($type === 'template' && $tplStore) {
                $patch['raw_json'] = json_encode($tplStore, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $patch['type'] = 'template';
                if ($tplName !== '') {
                    $patch['template_name'] = $tplName;
                }
            }
            if ($type === 'document' && ($mediaUrl !== '' || $downloadName !== '')) {
                $raw = sk_wa_inbox_decode_raw($existingSent['raw_json'] ?? '');
                if (!isset($raw['document']) || !is_array($raw['document'])) {
                    $raw['type'] = 'document';
                    $raw['document'] = [];
                }
                if ($mediaUrl !== '') {
                    $raw['document']['link'] = $mediaUrl;
                }
                if ($downloadName !== '') {
                    $raw['document']['filename'] = $downloadName;
                }
                if ($caption !== '') {
                    $raw['document']['caption'] = $caption;
                }
                $patch['raw_json'] = json_encode($raw, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
            if ($patch) {
                $this->db->where('id', (int)$existingSent['id'])->update('wa_cloud_messages', $patch);
            }
            $msgId = (int)$existingSent['id'];
        } else {
        $msgId = $this->Sk_Whatsapp_cloud_model->add_message($convId, [
            'vendor_id'       => $vid > 0 ? $vid : null,
            'phone_number_id' => $phoneId !== '' ? $phoneId : null,
            'wamid'           => $wamid ?: null,
            'direction'       => 'out',
            'type'            => $type,
            'body'            => $caption,
            'media_url'       => $mediaUrl ?: null,
            'media_id'        => $mediaId ?: null,
            'template_name'   => $tplName ?: null,
            'status'          => $ok ? 'sent' : 'failed',
            'error_text'      => $ok ? null : ($result['message'] ?? 'Send failed'),
            'raw_json'        => json_encode($tplStore ?: ($result['data'] ?? $result), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_at'      => $createdAt,
        ]);
        }

        if ($ok) {
            $this->Sk_Vendor_meta_agent_model->set_conversation_owner($convId, 'meta_agent', 'admin_send_released');
        }

        if ($type === 'template' && $tplPreview) {
            $chatView = $tplPreview;
        } else {
            $chatView = sk_wa_inbox_view([
                'type'      => $type,
                'body'      => $caption,
                'media_url' => $mediaUrl,
                'raw_json'  => $type === 'document' ? [
                    'type'     => 'document',
                    'document' => [
                        'link'     => $mediaUrl,
                        'filename' => $downloadName,
                        'caption'  => $caption,
                    ],
                ] : [],
            ]);
        }
        return $this->json([
            'success' => $ok,
            'message' => $ok ? 'Sent.' : ($result['message'] ?? 'Send failed.'),
            'thread_owner' => 'meta_agent',
            'chat_message' => [
                'id'         => $msgId,
                'direction'  => 'out',
                'type'       => $type,
                'body'       => $caption,
                'media_url'  => $mediaUrl,
                'status'     => $ok ? 'sent' : 'failed',
                'created_at' => sk_shift_datetime($createdAt, 'Asia/Kolkata'),
                'view'       => $chatView,
            ],
        ]);
    }

    /**
     * Take or release Meta Business Agent thread control for a conversation.
     */
    public function thread_control() {
        $convId = (int)$this->input->post('conversation_id');
        $action = strtolower(trim((string)$this->input->post('action', TRUE)));
        if ($action !== 'release') {
            return $this->json(['success' => false, 'message' => 'Take control is off, so a chat is not frozen. The agent keeps replying.']);
        }
        $vid = $this->_resolve_ops_vendor_id();
        $conv = $this->Sk_Whatsapp_cloud_model->get_conversation($convId, $vid);
        if (!$conv) {
            return $this->json(['success' => false, 'message' => 'Conversation not found.'], 404);
        }
        $settings = $this->Sk_Admin_model->get_settings();
        $phoneId = trim((string)($conv['phone_number_id'] ?? ''));
        if ($phoneId !== '') {
            $settings['_wa_phone_number_id'] = $phoneId;
        }
        $cfg = sk_wa_cloud_config($settings, (int)($conv['vendor_id'] ?? 0) ?: null);
        $livePhoneId = trim((string)($cfg['phone_number_id'] ?? ''));
        if ($livePhoneId !== '') {
            $phoneId = $livePhoneId;
        }
        if ($phoneId === '') {
            return $this->json(['success' => false, 'message' => 'Missing phone_number_id for this chat.']);
        }
        $settings = $this->Sk_Admin_model->get_settings();
        $res = sk_meta_ba_thread_control($phoneId, (string)$conv['phone'], $action, $settings);
        if (!empty($res['ok'])) {
            $owner = $action === 'release' ? 'meta_agent' : 'app';
            $this->Sk_Vendor_meta_agent_model->set_conversation_owner($convId, $owner, 'thread_control_' . $action);
        }
        return $this->json([
            'success' => !empty($res['ok']),
            'message' => $res['ok'] ? ('Thread ' . $action . ' completed.') : ($res['error'] ?? 'Thread control failed'),
            'thread_owner' => $action === 'release' ? 'meta_agent' : 'app',
            'data' => $res['data'],
        ], !empty($res['ok']) ? 200 : 400);
    }

    public function ai() {
        // Legacy OpenAI/Gemini WhatsApp AI page removed — Meta Business Agent owns replies.
        redirect('admin/meta/agent');
    }

    public function ai_save() {
        redirect('admin/meta/agent');
    }

    public function templates() {
        $vid = $this->_resolve_ops_vendor_id();
        $settings = $this->Sk_Admin_model->get_settings();
        if ($vid > 0) {
            $settings['vendor_id'] = $vid;
        }
        $cfg = sk_wa_cloud_config($settings, $vid > 0 ? $vid : null);
        $sync = $this->_pull_templates_from_meta($settings, $vid);
        $allTemplates = $this->Sk_Whatsapp_cloud_model->list_templates($vid > 0 ? $vid : null);

        $search   = trim((string)$this->input->get('search', TRUE));
        $category = strtoupper(trim((string)$this->input->get('category', TRUE)));
        $kind     = strtolower(trim((string)$this->input->get('kind', TRUE)));
        $status   = strtoupper(trim((string)$this->input->get('status', TRUE)));
        $perPage  = (int)$this->input->get('per_page');
        $limit    = in_array($perPage, [10, 15, 25, 50], true) ? $perPage : 15;
        $page     = max(1, (int)$this->input->get('page'));

        $statusCounts = ['all' => count($allTemplates), 'APPROVED' => 0, 'PENDING' => 0, 'DRAFT' => 0, 'REJECTED' => 0];
        foreach ($allTemplates as $tpl) {
            $st = strtoupper((string)($tpl['status'] ?? 'DRAFT'));
            if ($st === 'FAILED') {
                $statusCounts['REJECTED']++;
            } elseif (isset($statusCounts[$st])) {
                $statusCounts[$st]++;
            }
        }

        $filtered = array_values(array_filter($allTemplates, static function ($tpl) use ($search, $category, $kind, $status) {
            if ($category !== '' && strtoupper((string)($tpl['category'] ?? '')) !== $category) {
                return false;
            }
            if ($kind !== '' && strtolower((string)($tpl['kind'] ?? '')) !== $kind) {
                return false;
            }
            if ($status !== '') {
                $rowSt = strtoupper((string)($tpl['status'] ?? ''));
                if ($status === 'REJECTED') {
                    if ($rowSt !== 'REJECTED' && $rowSt !== 'FAILED') {
                        return false;
                    }
                } elseif ($rowSt !== $status) {
                    return false;
                }
            }
            if ($search !== '') {
                $hay = strtolower((string)($tpl['name'] ?? '') . ' ' . (string)($tpl['body_text'] ?? '') . ' ' . (string)($tpl['header_text'] ?? ''));
                if (strpos($hay, strtolower($search)) === false) {
                    return false;
                }
            }
            return true;
        }));

        $total = count($filtered);
        $pages = max(1, (int)ceil($total / $limit));
        if ($page > $pages) {
            $page = $pages;
        }
        $templates = array_slice($filtered, ($page - 1) * $limit, $limit);

        $data['title']         = 'WhatsApp Templates';
        $data['templates']     = $templates;
        $data['total']         = $total;
        $data['page']          = $page;
        $data['limit']         = $limit;
        $data['status_counts'] = $statusCounts;
        $data['filters']       = [
            'search'   => $search,
            'category' => $category,
            'kind'     => $kind,
            'status'   => $status,
        ];
        $data['ready']     = sk_wa_cloud_is_ready($settings, $vid > 0 ? $vid : null);
        $data['cfg']       = $cfg;
        $data['vendor_id'] = $vid;
        $data['meta_sync'] = $sync;
        $this->render('whatsapp/templates', $data);
    }

    public function template_view($id = 0) {
        $vid = $this->_resolve_ops_vendor_id();
        $row = $this->Sk_Whatsapp_cloud_model->get_template((int)$id, $vid > 0 ? $vid : null);
        if (!$row) {
            show_404();
        }
        $settings = $this->Sk_Admin_model->get_settings();
        if ($vid > 0) {
            $settings['vendor_id'] = $vid;
        }
        $cfg = sk_wa_cloud_config($settings, $vid > 0 ? $vid : null);
        $ready = sk_wa_cloud_is_ready($settings, $vid > 0 ? $vid : null);
        $refreshError = '';
        if ($ready && !empty($row['meta_id'])) {
            $refreshVendor = $vid > 0 ? $vid : (int)($row['vendor_id'] ?? 0);
            $refresh = sk_wa_cloud_refresh_template_from_meta($row, $cfg, $refreshVendor > 0 ? $refreshVendor : null);
            if (!empty($refresh['row']) && is_array($refresh['row'])) {
                $row = $refresh['row'];
            }
            if (empty($refresh['ok']) && !empty($refresh['error'])) {
                $refreshError = (string)$refresh['error'];
            }
        }
        $range = (int)$this->input->get('range');
        if (!in_array($range, [7, 30, 90], true)) {
            $range = 30;
        }
        $insights = $ready
            ? sk_wa_cloud_template_insights($row, $cfg, $range)
            : [
                'ok' => false,
                'enabled' => false,
                'error' => 'Connect this shop WhatsApp number to load Meta insights.',
                'days' => $range,
                'from' => '',
                'to' => '',
                'timezone' => '',
                'totals' => sk_wa_cloud_aggregate_template_analytics([]),
            ];

        $data['title'] = 'Template details';
        $data['row'] = $row;
        $data['vendor_id'] = $vid;
        $data['ready'] = $ready;
        $data['cfg'] = $cfg;
        $data['insights'] = $insights;
        $data['range'] = $range;
        $data['refresh_error'] = $refreshError;
        $data['rejection_reason'] = sk_wa_cloud_template_rejection_reason($row);
        $this->render('whatsapp/template_view', $data);
    }

    public function template_form($id = 0) {
        $vid = $this->_resolve_ops_vendor_id();
        $row = $id ? $this->Sk_Whatsapp_cloud_model->get_template((int)$id, $vid > 0 ? $vid : null) : null;
        if ($id && !$row) {
            show_404();
        }
        $settings = $this->Sk_Admin_model->get_settings();
        if ($vid > 0) {
            $settings['vendor_id'] = $vid;
        }
        $data['title'] = $row ? 'Edit template' : 'New template';
        $data['row'] = $row;
        $data['vendor_id'] = $vid;
        $data['ready'] = sk_wa_cloud_is_ready($settings, $vid > 0 ? $vid : null);
        $data['cfg'] = sk_wa_cloud_config($settings, $vid > 0 ? $vid : null);
        $data['customer_modules'] = sk_wa_cloud_customer_modules();
        $data['rejection_reason'] = $row ? sk_wa_cloud_template_rejection_reason($row) : '';
        $publishedFlows = [];
        try {
            $this->load->helper('sk_wa_flow_studio');
            $this->load->model('Sk_Wa_Flow_studio_model');
            foreach ($this->Sk_Wa_Flow_studio_model->list_flows($vid > 0 ? $vid : 0) as $flow) {
                if (strtoupper((string)($flow['meta_status'] ?? '')) !== 'PUBLISHED') {
                    continue;
                }
                if (empty($flow['meta_flow_id'])) {
                    continue;
                }
                $publishedFlows[] = [
                    'id'             => (string)$flow['meta_flow_id'],
                    'name'           => (string)$flow['name'],
                    'needs_endpoint' => trim((string)($flow['data_api_version'] ?? '')) !== '' || trim((string)($flow['endpoint_uri'] ?? '')) !== '',
                ];
            }
        } catch (Throwable $e) {
            log_message('error', 'template_form flows: ' . $e->getMessage());
        }
        $data['published_flows'] = $publishedFlows;
        $this->render('whatsapp/template_form', $data);
    }

    public function template_save($id = 0) {
        $id = (int)$id;
        $vid = $this->_resolve_ops_vendor_id();
        $name = strtolower(trim((string)$this->input->post('name', TRUE)));
        $name = preg_replace('/[^a-z0-9_]+/', '_', $name);
        $kind = $this->input->post('kind', TRUE);
        if (!in_array($kind, ['text', 'image', 'video', 'document'], true)) {
            $kind = 'text';
        }
        if ($name === '') {
            $this->session->set_flashdata('error', 'Template name is required (letters, numbers, underscore).');
            redirect(($id ? 'shopkart/whatsapp/templates/edit/' . $id : 'shopkart/whatsapp/templates/add') . ($vid > 0 ? '?vendor_id=' . $vid : ''));
            return;
        }
        $rawBody = trim((string)$this->input->post('body_text', FALSE));
        $postedMap = sk_wa_cloud_decode_variable_map($this->input->post('variable_map', FALSE));
        $normalized = sk_wa_cloud_normalize_named_body($rawBody, $postedMap);
        $buttons = sk_wa_cloud_decode_buttons($this->input->post('buttons_json', FALSE));
        $submitAction = strtolower(trim((string)$this->input->post('submit_action', TRUE)));
        $category = strtoupper(trim((string)$this->input->post('category', TRUE)) ?: 'UTILITY');
        if (!in_array($category, ['MARKETING', 'UTILITY', 'AUTHENTICATION'], true)) {
            $category = 'UTILITY';
        }
        $payload = [
            'name'        => $name,
            'language'    => trim((string)$this->input->post('language', TRUE)) ?: 'en',
            'category'    => $category,
            'kind'        => $kind,
            'body_text'   => $normalized['body'],
            'header_text' => trim((string)$this->input->post('header_text', TRUE)),
            'footer_text' => trim((string)$this->input->post('footer_text', TRUE)),
            'status'       => 'DRAFT',
            'variable_map' => json_encode(
                $normalized['map'],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            ),
        ];
        if ($this->db->field_exists('buttons_json', 'wa_cloud_templates')) {
            $payload['buttons_json'] = json_encode($buttons, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        if ($vid > 0) {
            $payload['vendor_id'] = $vid;
        }
        $existing = $id ? $this->Sk_Whatsapp_cloud_model->get_template($id, $vid > 0 ? $vid : null) : null;
        $draftCheck = sk_wa_cloud_validate_template_draft(array_merge($existing ?: [], $payload));
        if ($draftCheck && $submitAction !== 'draft') {
            $this->session->set_flashdata('error', implode(' ', $draftCheck));
            redirect(($id ? 'admin/whatsapp/templates/edit/' . $id : 'admin/whatsapp/templates/add') . ($vid > 0 ? '?vendor_id=' . $vid : ''));
            return;
        }
        if ($existing && in_array(strtoupper((string)($existing['status'] ?? '')), ['APPROVED', 'PENDING'], true) && $submitAction !== 'draft') {
            $this->session->set_flashdata('error', 'Approved/pending Meta templates cannot be edited in place. Duplicate with a new name, or delete on Meta first.');
            redirect('admin/whatsapp/templates/edit/' . $id . ($vid > 0 ? '?vendor_id=' . $vid : ''));
            return;
        }
        if ($kind !== 'text') {
            $file = $this->_store_upload($kind);
            if (empty($file['error']) && !empty($file['url'])) {
                $payload['media_url'] = $file['url'];
            } elseif (!$existing || empty($existing['media_url'])) {
                $need = $kind === 'document' ? 'Upload a PDF for this document template.' : 'Upload an image or video for this template.';
                $this->session->set_flashdata('error', $file['error'] ?? $need);
                redirect(($id ? 'shopkart/whatsapp/templates/edit/' . $id : 'shopkart/whatsapp/templates/add') . ($vid > 0 ? '?vendor_id=' . $vid : ''));
                return;
            }
        }
        $savedId = $this->Sk_Whatsapp_cloud_model->save_template($payload, $id);
        if ($submitAction === 'draft') {
            $this->session->set_flashdata('success', 'Template saved as draft. Submit to Meta when ready for approval.');
            $this->_templates_redirect($vid);
            return;
        }
        $msg = sk_wa_cloud_submit_template($savedId, $vid);
        if (!empty($msg['ok'])) {
            $this->session->set_flashdata('success', 'Template saved and submitted to Meta for approval. ' . $msg['text']);
        } else {
            $this->session->set_flashdata('error', 'Template saved. Meta was not updated yet. ' . $msg['text']);
        }
        $this->_templates_redirect($vid);
    }

    public function template_delete($id = 0) {
        $vid = $this->_resolve_ops_vendor_id();
        $row = $this->Sk_Whatsapp_cloud_model->get_template((int)$id, $vid > 0 ? $vid : null);
        if (!$row) {
            show_404();
        }
        $settings = $this->Sk_Admin_model->get_settings();
        if ($vid > 0) {
            $settings['vendor_id'] = $vid;
        }
        if (sk_wa_cloud_is_ready($settings, $vid > 0 ? $vid : null) && !empty($row['meta_id'])) {
            if (isset($this->whatsapp_cloud)) {
                unset($this->whatsapp_cloud);
            }
            $this->load->library('Whatsapp_cloud', $settings);
            $this->whatsapp_cloud->delete_template($row['name']);
        }
        $this->Sk_Whatsapp_cloud_model->delete_template((int)$id, $vid > 0 ? $vid : null);
        $this->session->set_flashdata('success', 'Template deleted.');
        $this->_templates_redirect($vid);
    }

    public function template_sync() {
        $vid = $this->_resolve_ops_vendor_id();
        $settings = $this->Sk_Admin_model->get_settings();
        if ($vid > 0) {
            $settings['vendor_id'] = $vid;
        }
        $sync = $this->_pull_templates_from_meta($settings, $vid);
        if (empty($sync['ok'])) {
            $this->session->set_flashdata('error', $sync['error'] !== '' ? $sync['error'] : 'Could not sync templates.');
        } else {
            $this->session->set_flashdata('success', 'Synced ' . (int)$sync['count'] . ' template(s) from Meta.');
        }
        $this->_templates_redirect($vid);
    }

    /**
     * Refresh template rows from Meta, then the page reads wa_cloud_templates.
     *
     * @return array{ok:bool,count:int,error:string}
     */
    private function _pull_templates_from_meta(array $settings, int $vid): array {
        if (!sk_wa_cloud_is_ready($settings, $vid > 0 ? $vid : null)) {
            return ['ok' => false, 'count' => 0, 'error' => ''];
        }
        if (isset($this->whatsapp_cloud)) {
            unset($this->whatsapp_cloud);
        }
        $this->load->library('Whatsapp_cloud', $settings);
        $res = $this->whatsapp_cloud->list_templates();
        if (empty($res['success'])) {
            return ['ok' => false, 'count' => 0, 'error' => (string)($res['message'] ?? 'Could not load templates from Meta.')];
        }
        $n = 0;
        foreach ((array)($res['data']['data'] ?? []) as $remote) {
            if (is_array($remote) && $this->Sk_Whatsapp_cloud_model->upsert_meta_template($remote, $vid > 0 ? $vid : null)) {
                $n++;
            }
        }
        return ['ok' => true, 'count' => $n, 'error' => ''];
    }

    public function campaigns() {
        $vid = $this->_resolve_ops_vendor_id();
        $data['title'] = 'WhatsApp Campaigns';
        $campaigns = $this->Sk_Whatsapp_cloud_model->list_campaigns($vid);
        $responseCounts = [];
        try {
            $this->load->model('Sk_Flow_tracking_model');
            $this->Sk_Flow_tracking_model->sync_broadcast_flow_campaigns($vid);
            $ids = array_map(static fn($c) => (int)($c['id'] ?? 0), $campaigns);
            $responseCounts = $this->Sk_Flow_tracking_model->get_broadcast_campaign_response_counts($ids, $vid);
        } catch (Throwable $e) {
            log_message('error', 'Broadcast campaign responses count: ' . $e->getMessage());
        }
        $data['campaigns'] = $campaigns;
        $data['response_counts'] = $responseCounts;
        $data['ready'] = sk_wa_cloud_is_ready($this->Sk_Admin_model->get_settings(), $vid > 0 ? $vid : null);
        $this->render('whatsapp/campaigns', $data);
    }

    public function campaign_form() {
        $vid = $this->_resolve_ops_vendor_id();
        $settings = $this->Sk_Admin_model->get_settings();
        if ($vid > 0) {
            $settings['vendor_id'] = $vid;
        }
        // Audience must match Customers page scope — not WhatsApp ops session shop,
        // which can hide customers the admin still sees under Customers.
        $audienceVid = $this->_audience_vendor_id();
        $search = trim((string)$this->input->get('q', TRUE));
        $data['title'] = 'New WhatsApp campaign';
        $data['templates'] = $this->Sk_Whatsapp_cloud_model->list_templates($vid > 0 ? $vid : null);
        $data['customers'] = [];
        $data['customer_count'] = 0;
        try {
            $data['customers'] = $this->Sk_Whatsapp_cloud_model->list_customers_with_phone($search, 250, $audienceVid);
            $data['customer_count'] = $this->Sk_Whatsapp_cloud_model->count_customers_with_phone('', $audienceVid);
            // If ops shop filter yielded nobody but Customers clearly has phones, show the
            // same shop's customers as the Customers list (own vendor / unscoped for super).
            if ($data['customer_count'] < 1 && $audienceVid > 0) {
                $fallbackVid = (int)($this->current_vendor_id() ?? 0);
                if ($fallbackVid !== $audienceVid) {
                    $data['customers'] = $this->Sk_Whatsapp_cloud_model->list_customers_with_phone($search, 250, $fallbackVid);
                    $data['customer_count'] = $this->Sk_Whatsapp_cloud_model->count_customers_with_phone('', $fallbackVid);
                    $audienceVid = $fallbackVid;
                }
            }
            if ($data['customer_count'] < 1 && $this->is_super_admin()) {
                $data['customers'] = $this->Sk_Whatsapp_cloud_model->list_customers_with_phone($search, 250, 0);
                $data['customer_count'] = $this->Sk_Whatsapp_cloud_model->count_customers_with_phone('', 0);
                $audienceVid = 0;
            }
        } catch (Throwable $e) {
            log_message('error', 'campaign_form audience: ' . $e->getMessage());
        }
        $data['search'] = $search;
        $data['ready'] = sk_wa_cloud_is_ready($settings, $vid > 0 ? $vid : null);
        $data['vendor_id'] = $vid;
        $data['audience_vendor_id'] = $audienceVid;
        $data['selected_template_id'] = (int)$this->input->get('template_id');
        $this->render('whatsapp/campaign_form', $data);
    }

    public function campaign_save() {
        $vid = $this->_resolve_ops_vendor_id();
        $name = trim((string)$this->input->post('name', TRUE));
        $templateId = (int)$this->input->post('template_id');
        $audience = (string)$this->input->post('audience', TRUE);
        $tpl = $this->Sk_Whatsapp_cloud_model->get_template($templateId, $vid > 0 ? $vid : null);
        if ($name === '' || !$tpl) {
            $this->session->set_flashdata('error', 'Campaign name and a template are required.');
            redirect('admin/whatsapp/campaigns/add');
            return;
        }
        $status = strtoupper((string)($tpl['status'] ?? ''));
        if ($status !== 'APPROVED') {
            $this->session->set_flashdata('error', 'Only Meta-APPROVED templates can be used in campaigns. Current status: ' . ($tpl['status'] ?: 'DRAFT') . '. Open Templates → Refresh status.');
            redirect('admin/whatsapp/campaigns/add?template_id=' . $templateId);
            return;
        }
        $kind = sk_wa_cloud_template_kind($tpl);
        // Persist corrected kind when Meta sync previously stored DOCUMENT as text.
        if ($kind !== (string)($tpl['kind'] ?? '') && in_array($kind, ['document', 'image', 'video'], true)) {
            $this->db->where('id', $templateId)->update('wa_cloud_templates', ['kind' => $kind]);
            $tpl['kind'] = $kind;
        }
        $mediaUrl = trim((string)($tpl['media_url'] ?? ''));
        if (in_array($kind, ['document', 'image', 'video'], true)) {
            $file = $this->_store_upload($kind === 'document' ? 'document' : $kind);
            if (empty($file['error']) && !empty($file['url'])) {
                $mediaUrl = $file['url'];
            } elseif ($mediaUrl === '' && $audience !== 'csv') {
                // CSV audience can supply per-row pdf_url (dynamic PDFs).
                $this->session->set_flashdata('error', $kind === 'document'
                    ? 'Upload a PDF, or choose CSV audience with a pdf_url column for each client.'
                    : 'Upload header media for this campaign (or save it on the template first).');
                redirect('admin/whatsapp/campaigns/add?template_id=' . $templateId);
                return;
            }
        }
        $overrides = [];
        $postedVars = $this->input->post('var_overrides');
        if (is_array($postedVars)) {
            foreach ($postedVars as $field => $val) {
                $field = preg_replace('/[^a-z0-9_]/', '', strtolower((string)$field));
                $val = trim((string)$val);
                if ($field !== '' && $val !== '') {
                    $overrides[$field] = $val;
                }
            }
        }
        $settings = $this->Sk_Admin_model->get_settings();
        $this->load->helper('sk_whatsapp');
        $recipients = [];
        $seen = [];

        // CSV audience: phone,client_name,start_date,end_date,pdf_url,custom_1
        // Each row can carry its own dynamic PDF (per-client report).
        if ($audience === 'csv') {
            $csvFile = $_FILES['audience_csv'] ?? null;
            if (empty($csvFile['tmp_name']) || !is_uploaded_file($csvFile['tmp_name'])) {
                $this->session->set_flashdata('error', 'Upload a CSV for dynamic PDF reports (phone, client_name, start_date, end_date, pdf_url).');
                redirect('admin/whatsapp/campaigns/add?template_id=' . $templateId);
                return;
            }
            $fh = fopen($csvFile['tmp_name'], 'r');
            if (!$fh) {
                $this->session->set_flashdata('error', 'Could not read CSV.');
                redirect('admin/whatsapp/campaigns/add?template_id=' . $templateId);
                return;
            }
            $header = fgetcsv($fh);
            $mapCols = [];
            if (is_array($header)) {
                foreach ($header as $i => $col) {
                    $key = preg_replace('/[^a-z0-9_]/', '', strtolower(trim((string)$col)));
                    if ($key !== '') {
                        $mapCols[$key] = $i;
                    }
                }
            }
            while (($line = fgetcsv($fh)) !== false) {
                $get = static function (string $k) use ($mapCols, $line): string {
                    if (!isset($mapCols[$k])) {
                        return '';
                    }
                    return trim((string)($line[$mapCols[$k]] ?? ''));
                };
                $phone = sk_whatsapp_normalize_phone($get('phone') ?: $get('mobile'), $settings);
                if (strlen($phone) < 8 || isset($seen[$phone])) {
                    continue;
                }
                $seen[$phone] = true;
                $client = $get('client_name') ?: $get('name');
                $rowOverrides = array_merge($overrides, array_filter([
                    'client_name' => $client,
                    'start_date'  => $get('start_date') ?: $get('start'),
                    'end_date'    => $get('end_date') ?: $get('end'),
                    'custom_1'    => $get('custom_1') ?: $get('url') ?: $get('website'),
                    'shop_name'   => $get('shop_name') ?: ($overrides['shop_name'] ?? ''),
                ], static function ($v) {
                    return $v !== '';
                }));
                $ctx = array_merge(sk_wa_cloud_load_customer_context([
                    'name'  => $client,
                    'phone' => $phone,
                ], $settings), $rowOverrides);
                $built = sk_wa_cloud_send_components($tpl, $ctx);
                $pdfUrl = $get('pdf_url') ?: $get('pdf') ?: $get('media_url');
                // Optional: upload PDF column as local file named in CSV path under uploads — store URL as-is if https or /assets/
                $recipients[] = [
                    'user_id'   => 0,
                    'phone'     => $phone,
                    'name'      => $client,
                    'variables' => $built['resolved'],
                    'media_url' => $pdfUrl !== '' ? $pdfUrl : null,
                ];
            }
            fclose($fh);
        } elseif ($audience === 'all') {
            $audienceVid = $this->_audience_vendor_id();
            if ($audienceVid > 0) {
                $ids = $this->Sk_Whatsapp_cloud_model->list_customer_ids_with_phone($audienceVid);
                $users = $this->Sk_Whatsapp_cloud_model->get_customers_by_ids($ids, $audienceVid);
            } else {
                $users = $this->Sk_Whatsapp_cloud_model->list_customers_with_phone('', 50000, 0);
            }
            if (!$users && $this->is_super_admin()) {
                $users = $this->Sk_Whatsapp_cloud_model->list_customers_with_phone('', 50000, 0);
            }
            foreach ($users as $user) {
                $phone = sk_whatsapp_normalize_phone((string)($user['phone'] ?? ''), $settings);
                if (strlen($phone) < 8 || isset($seen[$phone])) {
                    continue;
                }
                $seen[$phone] = true;
                $ctx = array_merge(sk_wa_cloud_load_customer_context($user, $settings), $overrides);
                $built = sk_wa_cloud_send_components($tpl, $ctx);
                $recipients[] = [
                    'user_id'   => (int)$user['id'],
                    'phone'     => $phone,
                    'name'      => (string)($user['name'] ?? ''),
                    'variables' => $built['resolved'],
                ];
            }
        } else {
            $ids = $this->input->post('customer_ids');
            $audienceVid = $this->_audience_vendor_id();
            $users = $this->Sk_Whatsapp_cloud_model->get_customers_by_ids(is_array($ids) ? $ids : [], $audienceVid);
            foreach ($users as $user) {
                $phone = sk_whatsapp_normalize_phone((string)($user['phone'] ?? ''), $settings);
                if (strlen($phone) < 8 || isset($seen[$phone])) {
                    continue;
                }
                $seen[$phone] = true;
                $ctx = array_merge(sk_wa_cloud_load_customer_context($user, $settings), $overrides);
                $built = sk_wa_cloud_send_components($tpl, $ctx);
                $recipients[] = [
                    'user_id'   => (int)$user['id'],
                    'phone'     => $phone,
                    'name'      => (string)($user['name'] ?? ''),
                    'variables' => $built['resolved'],
                ];
            }
        }
        if (!$recipients) {
            $this->session->set_flashdata('error', 'No recipients found. For dynamic PDFs use CSV with phone + pdf_url columns.');
            redirect('admin/whatsapp/campaigns/add');
            return;
        }
        // Document + CSV: shared media optional when every row has pdf_url
        if ($kind === 'document' && $mediaUrl === '') {
            $anyPdf = false;
            foreach ($recipients as $r) {
                if (!empty($r['media_url'])) {
                    $anyPdf = true;
                    break;
                }
            }
            if (!$anyPdf) {
                $this->session->set_flashdata('error', 'Upload a shared PDF or provide pdf_url per row in the CSV.');
                redirect('admin/whatsapp/campaigns/add?template_id=' . $templateId);
                return;
            }
        }
        $id = $this->Sk_Whatsapp_cloud_model->create_campaign($name, $templateId, $recipients, $vid, [
            'media_url'     => $mediaUrl !== '' ? $mediaUrl : null,
            'var_overrides' => $overrides ? json_encode($overrides, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
        ]);
        $sendNow = (string)$this->input->post('send_now') === '1';
        if ($sendNow) {
            redirect('admin/whatsapp/campaigns/view/' . $id . '?send=1');
            return;
        }
        $this->session->set_flashdata('success', 'Campaign saved with ' . count($recipients) . ' recipient(s).');
        redirect('admin/whatsapp/campaigns/view/' . $id);
    }

    public function campaign_view($id = 0) {
        $vid = $this->_resolve_ops_vendor_id();
        $campaign = $this->Sk_Whatsapp_cloud_model->get_campaign((int)$id, $vid);
        if (!$campaign) {
            show_404();
        }
        $status = trim((string)$this->input->get('status', TRUE));
        $tpl = $this->Sk_Whatsapp_cloud_model->get_template((int)$campaign['template_id'], $vid);
        $flowResp = ['flow_campaign_id' => 0, 'count' => 0, 'responses' => [], 'by_wamid' => [], 'by_phone' => []];
        try {
            $this->load->model('Sk_Flow_tracking_model');
            if ($tpl) {
                $this->Sk_Flow_tracking_model->sync_from_broadcast_campaign($campaign, $tpl);
            }
            $this->Sk_Flow_tracking_model->sync_broadcast_flow_campaigns($vid);
            $flowResp = $this->Sk_Flow_tracking_model->list_campaign_responses_for_broadcast((int)$id, $vid);
        } catch (Throwable $e) {
            log_message('error', 'Broadcast campaign view responses: ' . $e->getMessage());
        }
        $data['title'] = 'Campaign tracking';
        $data['campaign'] = $campaign;
        $data['template'] = $tpl;
        $data['recipients'] = $this->Sk_Whatsapp_cloud_model->list_recipients((int)$id, 300, 0, $status);
        $data['flow_responses'] = $flowResp;
        $data['filter_status'] = $status;
        $data['modules'] = sk_wa_cloud_customer_modules();
        $data['ready'] = sk_wa_cloud_is_ready($this->Sk_Admin_model->get_settings(), $vid > 0 ? $vid : null);
        $this->render('whatsapp/campaign_view', $data);
    }

    public function campaign_send($id = 0) {
        $id = (int)$id;
        $vid = $this->_resolve_ops_vendor_id();
        $campaign = $this->Sk_Whatsapp_cloud_model->get_campaign($id, $vid);
        if (!$campaign) {
            return $this->json(['success' => false, 'message' => 'Campaign not found.'], 404);
        }
        $settings = $this->Sk_Admin_model->get_settings();
        if (!sk_wa_cloud_is_ready($settings, $vid > 0 ? $vid : null)) {
            return $this->json(['success' => false, 'message' => 'Connect Meta Cloud API in Settings → WhatsApp Cloud.']);
        }
        $tpl = $this->Sk_Whatsapp_cloud_model->get_template((int)$campaign['template_id'], $vid);
        if (!$tpl) {
            return $this->json(['success' => false, 'message' => 'Template is missing.']);
        }
        if (strtoupper((string)($tpl['status'] ?? '')) !== 'APPROVED') {
            return $this->json(['success' => false, 'message' => 'Template is not APPROVED by Meta yet. Refresh template status first.'], 400);
        }
        @set_time_limit(90);
        if ($vid > 0) {
            $settings['vendor_id'] = $vid;
        }
        $this->load->library('Whatsapp_cloud', $settings);
        $this->Sk_Whatsapp_cloud_model->mark_campaign_sending($id);

        $kind = sk_wa_cloud_template_kind($tpl);
        if ($kind !== (string)($tpl['kind'] ?? '') && in_array($kind, ['document', 'image', 'video'], true)) {
            $this->db->where('id', (int)$tpl['id'])->update('wa_cloud_templates', ['kind' => $kind]);
            $tpl['kind'] = $kind;
        }
        $mediaUrl = trim((string)($campaign['media_url'] ?? $tpl['media_url'] ?? ''));
        $mediaId = trim((string)($campaign['media_id'] ?? ''));
        $overrides = [];
        if (!empty($campaign['var_overrides'])) {
            $decoded = json_decode((string)$campaign['var_overrides'], true);
            if (is_array($decoded)) {
                $overrides = $decoded;
            }
        }
        // Shared campaign PDF (fallback when recipient has no personal PDF).
        $pdfIdCache = [];
        if ($kind === 'document' && $mediaId === '' && $mediaUrl !== '') {
            $up = sk_wa_cloud_upload_pdf_for_meta($this->whatsapp_cloud, $mediaUrl, $pdfIdCache);
            if (!empty($up['success']) && !empty($up['id'])) {
                $mediaId = (string)$up['id'];
                $this->db->where('id', $id)->update('wa_cloud_campaigns', [
                    'media_id'   => $mediaId,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            } else {
                return $this->json([
                    'success' => false,
                    'message' => $up['message'] ?? 'Could not upload campaign PDF to Meta.',
                ], 400);
            }
        }
        if ($kind === 'document' && $mediaId === '') {
            // Still OK if every queued row has its own pdf_url — checked per recipient below.
            $hasRowPdf = false;
            foreach ($this->Sk_Whatsapp_cloud_model->next_queued_recipients($id, 5) as $probe) {
                if (trim((string)($probe['media_url'] ?? '')) !== '') {
                    $hasRowPdf = true;
                    break;
                }
            }
            if (!$hasRowPdf) {
                return $this->json([
                    'success' => false,
                    'message' => 'This Meta template needs a DOCUMENT (PDF) header. Upload a Campaign PDF on campaigns/add, or use CSV pdf_url. Sending without PDF causes Meta error #132012.',
                ], 400);
            }
        }

        $batch = $this->Sk_Whatsapp_cloud_model->next_queued_recipients($id, 1);
        $processed = 0;
        $okN = 0;
        $failN = 0;
        foreach ($batch as $row) {
            $user = !empty($row['user_id']) ? $this->Sk_User_model->get_by_id((int)$row['user_id']) : null;
            if ($user && $vid > 0 && (int)($user['vendor_id'] ?? 0) !== $vid) {
                $user = null;
            }
            $ctx = array_merge(sk_wa_cloud_load_customer_context($user ?: [
                'name'  => (string)($row['name'] ?? ''),
                'phone' => (string)$row['phone'],
            ], $settings), $overrides);
            // Prefer saved resolved vars from campaign create (CSV client/dates).
            if (!empty($row['variables_json'])) {
                $savedVars = json_decode((string)$row['variables_json'], true);
                if (is_array($savedVars)) {
                    $map = sk_wa_cloud_decode_variable_map($tpl['variable_map'] ?? '');
                    foreach ($savedVars as $idx => $val) {
                        $field = (string)($map[(string)$idx] ?? '');
                        if ($field !== '' && trim((string)$val) !== '') {
                            $ctx[$field] = (string)$val;
                        }
                    }
                }
            }
            if ($kind === 'document') {
                $rowPdf = trim((string)($row['media_url'] ?? ''));
                $docId = '';
                $docName = sk_wa_cloud_seo_report_filename((string)($ctx['client_name'] ?? $row['name'] ?? 'Client'));
                if ($rowPdf !== '') {
                    $up = sk_wa_cloud_upload_pdf_for_meta($this->whatsapp_cloud, $rowPdf, $pdfIdCache);
                    if (!empty($up['success']) && !empty($up['id'])) {
                        $docId = (string)$up['id'];
                    }
                    $base = basename(parse_url($rowPdf, PHP_URL_PATH) ?: '');
                    if ($base !== '' && preg_match('/\.pdf$/i', $base)) {
                        $docName = $base;
                    }
                }
                if ($docId === '' && $mediaId !== '') {
                    $docId = $mediaId;
                }
                if ($docId === '') {
                    $this->Sk_Whatsapp_cloud_model->update_recipient((int)$row['id'], [
                        'status'     => 'failed',
                        'error_text' => 'Missing PDF for this recipient (set pdf_url or campaign PDF).',
                        'sent_at'    => date('Y-m-d H:i:s'),
                    ]);
                    $processed++;
                    $failN++;
                    continue;
                }
                $ctx['_wa_document_id'] = $docId;
                $ctx['_wa_document_filename'] = $docName;
            }
            if (($kind === 'image' || $kind === 'video') && $mediaUrl !== '') {
                $mime = $kind === 'video' ? 'video/mp4' : 'image/jpeg';
                $pathGuess = strtolower((string)(parse_url($mediaUrl, PHP_URL_PATH) ?: $mediaUrl));
                if ($kind === 'image') {
                    if (preg_match('/\.png$/i', $pathGuess)) {
                        $mime = 'image/png';
                    } elseif (preg_match('/\.webp$/i', $pathGuess)) {
                        $mime = 'image/webp';
                    }
                } elseif (preg_match('/\.(3gp|mov)$/i', $pathGuess)) {
                    $mime = preg_match('/\.3gp$/i', $pathGuess) ? 'video/3gpp' : 'video/quicktime';
                }
                $upMedia = sk_wa_cloud_upload_media_for_meta($this->whatsapp_cloud, $mediaUrl, $mime, $pdfIdCache);
                if (!empty($upMedia['id'])) {
                    $ctx['_wa_media_id'] = (string)$upMedia['id'];
                }
                $link = trim((string)($upMedia['link'] ?? $mediaUrl));
                if ($link !== '') {
                    if (stripos($link, 'http://') === 0) {
                        $link = 'https://' . substr($link, 7);
                    }
                    $ctx['_wa_media_link'] = $link;
                }
                if (empty($ctx['_wa_media_id']) && empty($ctx['_wa_media_link'])) {
                    $this->Sk_Whatsapp_cloud_model->update_recipient((int)$row['id'], [
                        'status'     => 'failed',
                        'error_text' => 'Missing ' . $kind . ' for this campaign (upload campaign media or keep template media).',
                        'sent_at'    => date('Y-m-d H:i:s'),
                    ]);
                    $processed++;
                    $failN++;
                    continue;
                }
            }
            $flowMeta = ['has_flow' => false, 'flow_id' => 0, 'flow_name' => '', 'meta_flow_id' => ''];
            $fcId = 0;
            try {
                $this->load->helper('sk_wa_flow_tracking');
                $this->load->model('Sk_Flow_tracking_model');
                $flowMeta = $this->Sk_Flow_tracking_model->extract_flow_meta_from_template($tpl, $vid);
                if (!empty($flowMeta['has_flow'])) {
                    $fcId = $this->Sk_Flow_tracking_model->sync_from_broadcast_campaign($campaign, $tpl);
                    if ($fcId > 0) {
                        $ctx['_wa_flow_token'] = sk_wa_flow_build_correlation_token($vid, $fcId, (int)$flowMeta['flow_id'], (string)$row['phone'], 0);
                    }
                }
            } catch (Throwable $e) {
                log_message('error', 'Broadcast campaign flow prep: ' . $e->getMessage());
            }
            $built = sk_wa_cloud_send_components($tpl, $ctx);
            $result = $this->whatsapp_cloud->send_template(
                (string)$row['phone'],
                $tpl['name'],
                $tpl['language'] ?: 'en',
                $built['components']
            );
            $tplPreview = sk_wa_inbox_template_preview($tpl, $built['components'], $built['resolved']);
            $tplBody = trim((string)($tplPreview['text'] ?? ''));
            if ($tplBody === '') {
                $tplBody = 'Campaign: ' . $campaign['name'];
            }
            $tplStore = sk_wa_inbox_template_store_payload(
                $tpl,
                $built['components'],
                $built['resolved'],
                is_array($result['data'] ?? null) ? $result['data'] : (is_array($result) ? $result : [])
            );
            $wamid = '';
            if (!empty($result['data']['messages'][0]['id'])) {
                $wamid = (string)$result['data']['messages'][0]['id'];
            }
            $ok = !empty($result['success']);
            if (!empty($flowMeta['has_flow']) && $fcId > 0 && isset($this->Sk_Flow_tracking_model)) {
                try {
                    $this->Sk_Flow_tracking_model->record_outbound_message([
                        'campaign_id'     => $fcId,
                        'tenant_id'       => $vid,
                        'flow_id'         => (int)$flowMeta['flow_id'],
                        'meta_flow_id'    => $flowMeta['meta_flow_id'],
                        'user_id'         => !empty($row['user_id']) ? (int)$row['user_id'] : null,
                        'customer_name'   => (string)($row['name'] ?? ''),
                        'customer_phone'  => (string)$row['phone'],
                        'wamid'           => $wamid,
                        'flow_token'      => (string)($ctx['_wa_flow_token'] ?? ''),
                        'delivery_mode'   => 'template',
                        'template_id'     => (int)$tpl['id'],
                        'template_name'   => (string)$tpl['name'],
                        'campaign_source' => 'broadcast_campaign',
                        'status'          => $ok ? 'sent' : 'failed',
                        'error_text'      => $ok ? '' : ($result['message'] ?? 'Send failed'),
                    ]);
                } catch (Throwable $e) {
                    log_message('error', 'Broadcast campaign flow record: ' . $e->getMessage());
                }
            }
            $this->Sk_Whatsapp_cloud_model->update_recipient((int)$row['id'], [
                'status'         => $ok ? 'sent' : 'failed',
                'wamid'          => $wamid ?: null,
                'error_text'     => $ok ? null : ($result['message'] ?? 'Send failed'),
                'variables_json' => json_encode($built['resolved'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'sent_at'        => date('Y-m-d H:i:s'),
            ]);
            $conv = $this->Sk_Whatsapp_cloud_model->find_or_create_conversation((string)$row['phone'], (string)($row['name'] ?? ''), $vid);
            $existingCamp = ($wamid !== '') ? $this->Sk_Whatsapp_cloud_model->find_by_wamid($wamid) : null;
            if (!$existingCamp) {
            $this->Sk_Whatsapp_cloud_model->add_message((int)$conv['id'], [
                'wamid'         => $wamid ?: null,
                'direction'     => 'out',
                'type'          => 'template',
                'body'          => $tplBody,
                'media_url'     => !empty($tplPreview['media_url']) ? (string)$tplPreview['media_url'] : null,
                'template_name' => $tpl['name'],
                'status'        => $ok ? 'sent' : 'failed',
                'error_text'    => $ok ? null : ($result['message'] ?? 'Send failed'),
                'raw_json'      => json_encode($tplStore, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
            } elseif (sk_wa_inbox_is_label_body((string)($existingCamp['body'] ?? ''))) {
                $this->db->where('id', (int)$existingCamp['id'])->update('wa_cloud_messages', [
                    'body'          => $tplBody,
                    'type'          => 'template',
                    'template_name' => $tpl['name'],
                    'raw_json'      => json_encode($tplStore, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ]);
            }
            $processed++;
            if ($ok) {
                $okN++;
            } else {
                $failN++;
            }
            usleep(150000);
        }
        $this->Sk_Whatsapp_cloud_model->recount_campaign($id);
        $fresh = $this->Sk_Whatsapp_cloud_model->get_campaign($id, $vid);
        return $this->json([
            'success'    => true,
            'processed'  => $processed,
            'sent'       => $okN,
            'failed'     => $failN,
            'remaining'  => (int)($fresh['queued'] ?? 0),
            'campaign'   => $fresh,
            'done'       => (int)($fresh['queued'] ?? 0) === 0,
        ]);
    }

    public function campaign_stats($id = 0) {
        $vid = $this->_resolve_ops_vendor_id();
        $campaign = $this->Sk_Whatsapp_cloud_model->get_campaign((int)$id, $vid);
        if (!$campaign) {
            return $this->json(['success' => false, 'message' => 'Campaign not found.'], 404);
        }
        try {
            $this->load->model('Sk_Flow_tracking_model');
            $counts = $this->Sk_Flow_tracking_model->get_broadcast_campaign_response_counts([(int)$id], $vid);
            $campaign['responses'] = (int)($counts[(int)$id] ?? 0);
        } catch (Throwable $e) {
            $campaign['responses'] = 0;
        }
        return $this->json([
            'success'    => true,
            'campaign'   => $campaign,
            'recipients' => $this->Sk_Whatsapp_cloud_model->list_recipients((int)$id, 300),
        ]);
    }

    public function template_push($id = 0) {
        $vid = $this->_resolve_ops_vendor_id();
        $msg = sk_wa_cloud_submit_template((int)$id, $vid);
        $this->session->set_flashdata($msg['ok'] ? 'success' : 'error', $msg['text']);
        redirect('shopkart/whatsapp/templates' . ($vid > 0 ? '?vendor_id=' . $vid : ''));
    }

    /** Create weekly SEO report document template (dynamic PDF campaigns). */
    public function template_seed_seo_report() {
        $vid = $this->_resolve_ops_vendor_id();
        if ($vid < 1) {
            $this->session->set_flashdata('error', 'Select a vendor / shop context first.');
            redirect('shopkart/whatsapp/templates');
            return;
        }
        $res = sk_wa_cloud_ensure_seo_report_template($vid, true);
        $this->session->set_flashdata($res['ok'] ? 'success' : 'error', $res['text']);
        if (!empty($res['id'])) {
            redirect('shopkart/whatsapp/templates/edit/' . (int)$res['id'] . ($vid > 0 ? '?vendor_id=' . $vid : ''));
            return;
        }
        $this->_templates_redirect($vid);
    }

    /** Shared order create / update / cancel / delivery templates for this shop. */
    public function order_templates() {
        $vid = $this->_resolve_ops_vendor_id();
        $settings = $this->Sk_Admin_model->get_settings();
        if ($vid > 0) {
            $settings['vendor_id'] = $vid;
        }
        $vendors = [];
        if ($vid < 1 && $this->is_super_admin()) {
            $vendors = $this->Sk_Vendor_model->get_master_shop_summary();
        }
        $data['title'] = 'Order templates';
        $data['vendor_id'] = $vid;
        $data['vendors'] = $vendors;
        $data['templates'] = $vid > 0 ? $this->Sk_Whatsapp_cloud_model->list_event_templates($vid) : [];
        $data['ready'] = $vid > 0 && sk_wa_cloud_is_ready($settings, $vid);
        $data['defs'] = array_merge(sk_wa_admin_template_defs(), sk_wa_ecomm_template_defs());
        $this->render('whatsapp/order_templates', $data);
    }

    /** Create shop order/event templates only when the admin clicks Create. */
    public function order_templates_create() {
        $vid = $this->_resolve_ops_vendor_id();
        $back = 'admin/whatsapp/order-templates' . ($vid > 0 ? '?vendor_id=' . $vid : '');
        if ($vid < 1) {
            $this->session->set_flashdata('error', 'Select a shop first, then create order templates.');
            redirect($back);
            return;
        }
        $settings = $this->Sk_Admin_model->get_settings();
        $settings['vendor_id'] = $vid;
        $readyNow = sk_wa_cloud_is_ready($settings, $vid);
        $seed = sk_wa_ecomm_seed_vendor($vid, $readyNow);
        $adminSeed = sk_wa_admin_seed_vendor($vid, $readyNow);
        $seed['created'] += (int)$adminSeed['created'];
        $seed['pushed'] += (int)$adminSeed['pushed'];
        $seed['errors'] = array_merge($seed['errors'], $adminSeed['errors']);
        if (!empty($seed['errors']) && empty($seed['pushed']) && empty($seed['created'])) {
            $this->session->set_flashdata('error', implode(' ', $seed['errors']));
        } elseif (!empty($seed['created']) || !empty($seed['pushed'])) {
            $note = 'Order templates created';
            if (!empty($seed['created'])) {
                $note .= ' (' . (int)$seed['created'] . ' added)';
            }
            $note .= !empty($seed['pushed']) ? ' and submitted to Meta.' : '.';
            if (!empty($seed['errors'])) {
                $this->session->set_flashdata('error', $note . ' ' . implode(' ', $seed['errors']));
            } else {
                $this->session->set_flashdata('success', $note);
            }
        } else {
            $this->session->set_flashdata('success', 'Order templates are already created for this shop.');
        }
        redirect($back);
    }

    /** Legacy shop-steps UI removed — AI sales steps owns the flow and syncs shop menu. */
    public function shop_steps() {
        $qid = (int)$this->input->get('vendor_id');
        $suffix = ($this->is_super_admin() && $qid > 0) ? ('?vendor_id=' . $qid) : '';
        redirect('admin/whatsapp/ai-sales-steps' . $suffix);
    }

    /**
     * DB-driven AI sales workflow editor (industry-neutral, per vendor).
     */
    public function ai_sales_steps() {
        $this->load->helper(['sk_ai_workflow', 'sk_wa_address_flow']);
        $vid = $this->_resolve_ops_vendor_id();
        if ($this->input->method(true) === 'POST' && $vid > 0) {
            $keys = (array)$this->input->post('step_key');
            $titles = (array)$this->input->post('step_title');
            $enabled = (array)$this->input->post('step_enabled');
            $mandatory = (array)$this->input->post('step_mandatory');
            $prompts = (array)$this->input->post('step_prompt');
            $sort = (array)$this->input->post('step_sort');
            $steps = [];
            foreach ($keys as $i => $key) {
                $key = trim((string)$key);
                if ($key === '') {
                    continue;
                }
                $steps[] = [
                    'step_key' => $key,
                    'title' => (string)($titles[$i] ?? $key),
                    'enabled' => in_array($key, $enabled, true) ? 1 : 0,
                    'mandatory' => in_array($key, $mandatory, true) ? 1 : 0,
                    'prompt_text' => (string)($prompts[$i] ?? ''),
                    'sort_order' => (int)($sort[$i] ?? $i),
                ];
            }
            usort($steps, static function ($a, $b) {
                return ((int)$a['sort_order']) <=> ((int)$b['sort_order']);
            });
            $result = sk_ai_workflow_save($vid, [
                'name' => (string)$this->input->post('name', true),
                'industry_template' => (string)$this->input->post('industry_template', true),
                'product_label' => (string)$this->input->post('product_label', true),
                'welcome_text' => (string)$this->input->post('welcome_text', true),
                'require_confirm_before_pay' => $this->input->post('require_confirm_before_pay') ? 1 : 0,
                'steps' => $steps,
            ]);
            $this->session->set_flashdata($result['ok'] ? 'success' : 'error', $result['message']);
            redirect('admin/whatsapp/ai-sales-steps' . ($this->is_super_admin() ? '?vendor_id=' . $vid : ''));
        }
        $vendors = [];
        if ($this->is_super_admin()) {
            $vendors = $this->Sk_Vendor_model->get_master_shop_summary();
        }
        $wf = $vid > 0 ? sk_ai_workflow_for_vendor($vid) : ['ok' => false, 'workflow' => null, 'steps' => [], 'product_label' => 'products', 'welcome_text' => ''];
        $data['title'] = 'AI sales steps';
        $data['vendor_id'] = $vid;
        $data['vendors'] = $vendors;
        $data['is_super'] = $this->is_super_admin();
        $data['workflow'] = $wf;
        $data['templates'] = sk_ai_workflow_industry_templates();
        $data['canonical'] = sk_ai_workflow_canonical_steps();
        $this->render('whatsapp/ai_sales_steps', $data);
    }

    /** Separate payment gateway connect (per-vendor keys; secrets not echoed back). */
    public function payment_connect() {
        $this->load->helper('sk_ai_workflow');
        $vid = $this->_resolve_ops_vendor_id();
        if ($this->input->method(true) === 'POST' && $vid > 0) {
            $result = sk_ai_payment_gateway_save($vid, [
                'key_id' => (string)$this->input->post('key_id', true),
                'account_id' => (string)$this->input->post('account_id', true),
                'key_secret' => (string)$this->input->post('key_secret', false),
                'webhook_secret' => (string)$this->input->post('webhook_secret', false),
                'mode' => (string)$this->input->post('mode', true),
                'use_platform_fallback' => $this->input->post('use_platform_fallback') ? 1 : 0,
            ]);
            $this->session->set_flashdata($result['ok'] ? 'success' : 'error', $result['message']);
            redirect('admin/whatsapp/payment-connect' . ($this->is_super_admin() ? '?vendor_id=' . $vid : ''));
        }
        $vendors = [];
        if ($this->is_super_admin()) {
            $vendors = $this->Sk_Vendor_model->get_master_shop_summary();
        }
        $data['title'] = 'Payment connect';
        $data['vendor_id'] = $vid;
        $data['vendors'] = $vendors;
        $data['is_super'] = $this->is_super_admin();
        $data['gateway'] = $vid > 0 ? sk_ai_payment_gateway_get($vid) : sk_ai_payment_gateway_get(0);
        $this->render('whatsapp/payment_connect', $data);
    }

    /**
     * Vendor scope for WA ops: query → session ops → logged-in vendor.
     */
    private function _resolve_ops_vendor_id(): int {
        // A logged-in vendor always uses their own numbers. A ?vendor_id= on the URL
        // must not point templates at a different vendor that has no account.
        $own = (int)($this->current_vendor_id() ?? 0);
        if ($own > 0 && !$this->is_super_admin()) {
            return $own;
        }
        $vid = (int)$this->input->get_post('vendor_id');
        if ($vid < 1) {
            $vid = (int)$this->session->userdata('wa_ops_vendor_id');
        }
        if ($vid < 1) {
            $vid = $own;
        }
        if ($vid > 0 && $this->is_super_admin()) {
            $this->session->set_userdata('wa_ops_vendor_id', $vid);
        }
        return $vid;
    }

    /**
     * Audience vendor scope — same rules as Customers admin list.
     * Do not use wa_ops_vendor_id here; that can hide customers visible on Customers.
     */
    private function _audience_vendor_id(): int {
        $own = (int)($this->current_vendor_id() ?? 0);
        if ($own > 0) {
            return $own;
        }
        if ($this->is_super_admin()) {
            return max(0, (int)$this->input->get('vendor_id'));
        }
        return 0;
    }

    private function _templates_redirect(int $vid = 0): void {
        redirect('shopkart/whatsapp/templates' . ($vid > 0 ? '?vendor_id=' . $vid : ''));
    }

    private function _push_template_to_meta(int $id, ?int $vendorId = null): array {
        $vid = $vendorId !== null ? (int)$vendorId : $this->_resolve_ops_vendor_id();
        return sk_wa_cloud_submit_template($id, $vid);
    }

    private function _store_upload(string $kind): array {
        if (empty($_FILES['media']['name'])) {
            return ['error' => 'Choose a file.'];
        }
        $dir = sk_wa_cloud_upload_dir();
        $ext = strtolower(pathinfo((string)$_FILES['media']['name'], PATHINFO_EXTENSION));
        $allowedMap = [
            'video'    => ['mp4', '3gp', 'mov'],
            'audio'    => ['mp3', 'ogg', 'm4a', 'aac', 'amr', 'opus'],
            'document' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'txt'],
        ];
        $allowed = $allowedMap[$kind] ?? ['jpg', 'jpeg', 'png', 'webp'];
        if (!in_array($ext, $allowed, true)) {
            return ['error' => 'Allowed: ' . implode(', ', $allowed)];
        }
        $safe = 'wa_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $dest = $dir . $safe;
        if (!move_uploaded_file($_FILES['media']['tmp_name'], $dest)) {
            return ['error' => 'Could not save upload.'];
        }
        $fallbackMime = [
            'video'    => 'video/mp4',
            'audio'    => 'audio/mpeg',
            'document' => 'application/pdf',
        ];
        $mime = (string)(@mime_content_type($dest) ?: ($fallbackMime[$kind] ?? 'image/jpeg'));
        $orig = trim((string)($_FILES['media']['name'] ?? ''));
        $orig = str_replace(['\\', '/'], '', $orig);
        return [
            'path'     => $dest,
            'url'      => sk_wa_cloud_public_url($safe),
            'mime'     => $mime,
            'filename' => $orig !== '' ? $orig : $safe,
        ];
    }

    /**
     * Turn stored Meta media ids into local image/video/audio/file URLs for the inbox.
     *
     * @param array<int,array<string,mixed>> $msgs
     * @return array<int,array<string,mixed>>
     */
    private function _hydrate_message_media(array $msgs, array $conv): array {
        $settings = $this->Sk_Admin_model->get_settings();
        $vid = (int)($conv['vendor_id'] ?? 0);
        if ($vid > 0) {
            $settings['vendor_id'] = $vid;
        }
        $phoneId = trim((string)($conv['phone_number_id'] ?? ''));
        if ($phoneId !== '') {
            $settings['_wa_phone_number_id'] = $phoneId;
        }
        $cfg = sk_wa_cloud_config($settings, $vid > 0 ? $vid : null);
        $livePhoneId = trim((string)($cfg['phone_number_id'] ?? ''));
        if ($livePhoneId !== '' && $livePhoneId !== $phoneId) {
            $this->Sk_Whatsapp_cloud_model->rebind_conversation_phone((int)$conv['id'], $livePhoneId);
            $conv['phone_number_id'] = $livePhoneId;
        }
        $token = (string)($cfg['access_token'] ?? '');
        $base = (string)($cfg['graph_base'] ?? '');
        $done = 0;
        $mediaKinds = ['image', 'video', 'audio', 'document', 'sticker'];
        for ($i = count($msgs) - 1; $i >= 0; $i--) {
            $m = $msgs[$i];
            $url = trim((string)($m['media_url'] ?? ''));
            if ($url !== '' && preg_match('#^https?://#i', $url)) {
                continue;
            }
            $ref = sk_wa_inbox_media_ref($m);
            $mediaId = $ref['media_id'];
            if ($mediaId === '' || !ctype_digit($mediaId)) {
                if ($ref['link'] !== '' && preg_match('#^https?://#i', $ref['link'])) {
                    $msgs[$i]['media_url'] = $ref['link'];
                }
                continue;
            }
            if ($token === '' || $done >= 24) {
                continue;
            }
            $saved = sk_wa_cloud_cache_media($mediaId, $token, $base);
            if ($saved === '') {
                continue;
            }
            $raw = sk_wa_inbox_decode_raw($m['raw_json'] ?? []);
            $rawType = strtolower(trim((string)($raw['type'] ?? '')));
            $persistType = in_array($rawType, $mediaKinds, true) ? ($ref['kind'] !== '' ? $ref['kind'] : $rawType) : '';
            $this->Sk_Whatsapp_cloud_model->update_message_media((int)$m['id'], $saved, $mediaId, $persistType);
            $msgs[$i]['media_url'] = $saved;
            $msgs[$i]['media_id'] = $mediaId;
            if ($persistType !== '') {
                $msgs[$i]['type'] = $persistType;
            }
            $done++;
        }
        return $msgs;
    }

    /**
     * Attach the phone-style bubble (image, buttons, catalog, flow) and drop the raw payload.
     *
     * @param array<int,array<string,mixed>> $msgs
     * @return array<int,array<string,mixed>>
     */
    private function _present_inbox_messages(array $msgs, int $vendorId, string $customerPhone = '', string $businessPhone = '', string $customerName = ''): array
    {
        $catalogIds = [];
        $snippets = [];
        $templateCache = [];
        foreach ($msgs as $i => $msg) {
            $msgs[$i]['direction'] = sk_wa_inbox_direction($msg, $customerPhone, $businessPhone);
            $raw = sk_wa_inbox_decode_raw($msg['raw_json'] ?? []);
            $view = sk_wa_inbox_view($msg);
            $filled = $this->_hydrate_template_view($msg, $raw, $view, $vendorId, $customerPhone, $customerName, $templateCache);
            if ($filled) {
                $view = $filled['view'];
                $msgs[$i]['body'] = (string)($filled['body'] ?? $msg['body'] ?? '');
                if (!empty($filled['media_url']) && empty($msgs[$i]['media_url'])) {
                    $msgs[$i]['media_url'] = $filled['media_url'];
                }
            }
            $view['quote_id'] = sk_wa_inbox_quote_id($raw);
            if (($view['kind'] ?? '') === 'reaction') {
                $view['emoji'] = trim((string)($raw['reaction']['emoji'] ?? $view['text'] ?? ''));
                $view['text'] = $view['emoji'];
            }
            $msgs[$i]['view'] = $view;
            $wamid = trim((string)($msg['wamid'] ?? ''));
            if ($wamid !== '') {
                $snippets[$wamid] = trim((string)($view['text'] ?? $msg['body'] ?? ''));
            }
            unset($msgs[$i]['raw_json']);
            foreach ((array)($view['products'] ?? []) as $product) {
                if (preg_match('/^product_(\d+)(?:_v_\d+)?$/', (string)($product['id'] ?? ''), $match)) {
                    $catalogIds[] = (int)$match[1];
                }
            }
        }
        if ($catalogIds !== [] && $this->db->table_exists('products')) {
        $this->db->where_in('id', array_values(array_unique($catalogIds)));
        if ($vendorId > 0 && $this->db->field_exists('vendor_id', 'products')) {
            $this->db->where('vendor_id', $vendorId);
        }
        $rows = $this->db->get('products')->result_array();
        $byId = [];
        foreach ($rows as $row) {
            $byId[(int)$row['id']] = $row;
        }
        $images = [];
        if ($byId !== [] && $this->db->table_exists('product_images')) {
            $imageRows = $this->db->where_in('product_id', array_keys($byId))
                ->order_by('sort_order', 'ASC')
                ->get('product_images')
                ->result_array();
            foreach ($imageRows as $image) {
                $pid = (int)($image['product_id'] ?? 0);
                if ($pid > 0 && !isset($images[$pid]) && trim((string)($image['image'] ?? '')) !== '') {
                    $images[$pid] = (string)$image['image'];
                }
            }
        }
        foreach ($msgs as $i => $msg) {
            $products = (array)($msg['view']['products'] ?? []);
            foreach ($products as $p => $product) {
                if (!preg_match('/^product_(\d+)(?:_v_\d+)?$/', (string)($product['id'] ?? ''), $match)) {
                    continue;
                }
                $found = $byId[(int)$match[1]] ?? null;
                if (!$found) {
                    continue;
                }
                $name = trim((string)($found['name'] ?? ''));
                if ($name !== '') {
                    $products[$p]['title'] = $name;
                }
                $path = $images[(int)$match[1]] ?? trim((string)($found['thumbnail'] ?? ''));
                if ($path !== '') {
                    $products[$p]['image'] = preg_match('#^https?://#i', $path) ? $path : base_url(ltrim($path, '/'));
                }
            }
            $msgs[$i]['view']['products'] = $products;
        }
        }
        foreach ($msgs as $i => $msg) {
            $quoteId = trim((string)($msg['view']['quote_id'] ?? ''));
            if ($quoteId !== '' && isset($snippets[$quoteId]) && $snippets[$quoteId] !== '') {
                $msgs[$i]['view']['quote'] = $snippets[$quoteId];
            }
        }
        return $msgs;
    }

    /**
     * Conversation list still stores old labels such as "Campaign: demo".
     * Show the filled template copy the customer received.
     *
     * @param array<string,mixed> $row
     */
    private function _conversation_preview(array $row, int $vendorId): string
    {
        $last = trim((string)($row['last_message'] ?? ''));
        if (!sk_wa_inbox_is_label_body($last)) {
            return '';
        }
        $latest = $this->Sk_Whatsapp_cloud_model->latest_message((int)($row['id'] ?? 0));
        if (!$latest) {
            return '';
        }
        $cache = [];
        $filled = $this->_hydrate_template_view(
            $latest,
            sk_wa_inbox_decode_raw($latest['raw_json'] ?? []),
            sk_wa_inbox_view($latest),
            (int)($row['vendor_id'] ?? $vendorId),
            (string)($row['phone'] ?? ''),
            (string)($row['name'] ?? ''),
            $cache
        );
        $text = trim((string)($filled['body'] ?? $latest['body'] ?? ''));
        if ($text === '' || sk_wa_inbox_is_label_body($text)) {
            return '';
        }
        return mb_substr($text, 0, 180);
    }

    /**
     * Rebuild the customer-facing template bubble, including the variable values that were sent.
     *
     * @param array<string,mixed> $msg
     * @param array<string,mixed> $raw
     * @param array<string,mixed> $view
     * @param array<string,array<string,mixed>|null> $templateCache
     * @return array{view:array<string,mixed>,body:string,media_url:string}|null
     */
    private function _hydrate_template_view(array $msg, array $raw, array $view, int $vendorId, string $customerPhone, string $customerName, array &$templateCache): ?array
    {
        $type = strtolower(trim((string)($msg['type'] ?? $raw['type'] ?? '')));
        $body = trim((string)($msg['body'] ?? ''));
        $tplName = trim((string)($msg['template_name'] ?? $raw['template']['name'] ?? $view['template_name'] ?? ''));
        $isTemplate = $type === 'template' || $tplName !== '' || sk_wa_inbox_is_label_body($body);
        if (!$isTemplate) {
            return null;
        }
        if ($tplName === '' && preg_match('/^template\s*:\s*(.+)$/i', $body, $match)) {
            $tplName = trim((string)$match[1]);
        }
        $previewText = trim((string)($view['text'] ?? ''));
        $alreadyFilled = $previewText !== '' && !sk_wa_inbox_is_label_body($previewText) && strcasecmp($previewText, $tplName) !== 0;
        if ($alreadyFilled && (!empty($view['header']) || !empty($view['buttons']))) {
            return [
                'view'      => $view,
                'body'      => $previewText,
                'media_url' => (string)($view['media_url'] ?? ''),
            ];
        }
        if ($alreadyFilled && !empty($raw['inbox_preview']['text'])) {
            return [
                'view'      => $view,
                'body'      => $previewText,
                'media_url' => (string)($view['media_url'] ?? ''),
            ];
        }

        $tpl = null;
        if ($tplName !== '') {
            $cacheKey = $vendorId . '|' . $tplName;
            if (!array_key_exists($cacheKey, $templateCache)) {
                $templateCache[$cacheKey] = $this->Sk_Whatsapp_cloud_model->find_template_for_inbox($tplName, $vendorId);
            }
            $tpl = $templateCache[$cacheKey];
        }
        if (!$tpl && $alreadyFilled) {
            return [
                'view'      => $view,
                'body'      => $previewText,
                'media_url' => (string)($view['media_url'] ?? ''),
            ];
        }
        if (!$tpl) {
            return null;
        }

        $components = is_array($raw['template']['components'] ?? null) ? $raw['template']['components'] : [];
        $resolved = [];
        if (!empty($raw['inbox_preview']['variables']) && is_array($raw['inbox_preview']['variables'])) {
            foreach ($raw['inbox_preview']['variables'] as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $resolved[(string)((int)($item['n'] ?? 0))] = (string)($item['value'] ?? '');
            }
        }
        if (!$resolved) {
            $resolved = sk_wa_inbox_template_param_values($components, 'body');
        }
        if (!$resolved) {
            $resolved = $this->Sk_Whatsapp_cloud_model->campaign_variables_by_wamid((string)($msg['wamid'] ?? ''));
        }
        if (!$resolved) {
            $user = $customerPhone !== '' ? $this->Sk_User_model->get_by_phone($customerPhone) : null;
            $settings = $this->Sk_Admin_model->get_settings();
            if ($vendorId > 0) {
                $settings['vendor_id'] = $vendorId;
            }
            $ctx = sk_wa_cloud_load_customer_context($user ?: [
                'name'  => $customerName,
                'phone' => $customerPhone,
            ], $settings);
            $built = sk_wa_cloud_send_components($tpl, $ctx);
            $resolved = is_array($built['resolved'] ?? null) ? $built['resolved'] : [];
            if (!$components) {
                $components = is_array($built['components'] ?? null) ? $built['components'] : [];
            }
        }
        $preview = sk_wa_inbox_template_preview($tpl, $components, $resolved);
        $mediaUrl = trim((string)($preview['media_url'] ?? ''));
        if ($mediaUrl !== '' && !preg_match('#^https?://#i', $mediaUrl)) {
            $preview['media_url'] = base_url(ltrim($mediaUrl, '/'));
            $mediaUrl = (string)$preview['media_url'];
        }
        $text = trim((string)($preview['text'] ?? ''));
        if ($text !== '' && !empty($msg['id']) && ($body === '' || sk_wa_inbox_is_label_body($body))) {
            $this->db->where('id', (int)$msg['id'])->update('wa_cloud_messages', [
                'body'          => $text,
                'template_name' => $tplName !== '' ? $tplName : (string)($tpl['name'] ?? ''),
            ]);
        }
        return [
            'view'      => $preview,
            'body'      => $text !== '' ? $text : $body,
            'media_url' => $mediaUrl,
        ];
    }
}
