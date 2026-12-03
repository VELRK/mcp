<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'controllers/admin/Sk_Base.php';

class Whatsapp_requests extends Sk_Base {

    public function __construct() {
        parent::__construct();
        $this->load->model('Sk_Wa_Provision_request_model');
        $this->load->model('Sk_Vendor_whatsapp_account_model');
        $this->load->helper('sk_whatsapp_cloud');
        sk_wa_cloud_ensure_schema();
    }

    // Vendor: connect WhatsApp (multiple numbers via Embedded Signup)
    public function index() {
        $vid = $this->current_vendor_id();
        if (!$vid) {
            show_error('Only vendors may manage WhatsApp numbers.', 403);
            return;
        }
        $this->Sk_Vendor_whatsapp_account_model->ensure_schema();
        $accounts = $this->Sk_Vendor_whatsapp_account_model->get_for_vendor($vid);
        $requests = $this->Sk_Wa_Provision_request_model->get_for_vendor($vid);
        $settings = $this->Sk_Admin_model->get_settings();
        $cfg = sk_wa_cloud_config($settings);

        $data['title'] = 'Connect WhatsApp';
        $data['accounts'] = $accounts;
        $data['requests'] = $requests;
        $data['cfg'] = $cfg;
        $data['vendor_id'] = $vid;
        $data['webhook_uri'] = sk_wa_meta_webhook_uri();
        $this->render('whatsapp_requests/index', $data);
    }

    /** Vendor Embedded Signup code exchange → store phone/WABA for this vendor only. */
    public function vendor_exchange() {
        $vid = $this->current_vendor_id();
        if (!$vid) {
            return $this->json(['ok' => false, 'error' => 'Vendor login required.'], 403);
        }

        $accountId = (int)$this->input->post('account_id');
        $code = trim((string)$this->input->post('code', FALSE));
        $signup = $this->_signup_from_request();
        $signup['vendor_id'] = $vid;

        $req = ['id' => 0, 'vendor_id' => $vid];
        if ($accountId > 0) {
            $acc = $this->Sk_Vendor_whatsapp_account_model->get_by_id($accountId);
            if (!$acc || (int)$acc['vendor_id'] !== $vid) {
                return $this->json(['ok' => false, 'error' => 'WhatsApp account not found for your store.'], 400);
            }
            $req['account_id'] = $accountId;
        }

        $result = $this->_finish_vendor_login($code, $signup, $req);
        return $this->json($result, !empty($result['ok']) ? 200 : 400);
    }

    public function vendor_set_default() {
        $vid = $this->current_vendor_id();
        if (!$vid) {
            show_error('Vendor only', 403);
            return;
        }
        $accountId = (int)$this->input->post('wa_account_id');
        $ok = $this->Sk_Vendor_whatsapp_account_model->set_default_for_vendor($vid, $accountId);
        $this->session->set_flashdata($ok ? 'success' : 'error', $ok ? 'Default WhatsApp number updated.' : 'Could not update default.');
        redirect('admin/whatsapp_requests');
    }

    public function vendor_set_status() {
        $vid = $this->current_vendor_id();
        if (!$vid) {
            show_error('Vendor only', 403);
            return;
        }
        $accountId = (int)$this->input->post('wa_account_id');
        $status = trim((string)$this->input->post('status', TRUE));
        $acc = $this->Sk_Vendor_whatsapp_account_model->get_by_id($accountId);
        if (!$acc || (int)$acc['vendor_id'] !== $vid) {
            $this->session->set_flashdata('error', 'Account not found.');
            redirect('admin/whatsapp_requests');
            return;
        }
        if (!in_array($status, ['active', 'inactive'], true)) {
            $status = 'inactive';
        }
        $this->Sk_Vendor_whatsapp_account_model->set_status($accountId, $status);
        $this->session->set_flashdata('success', 'Number marked ' . $status . '.');
        redirect('admin/whatsapp_requests');
    }

    public function submit() {
        $vid = $this->current_vendor_id();
        if (!$vid) {
            show_error('Only vendors may request WhatsApp numbers.', 403);
            return;
        }
        $phone = trim((string)$this->input->post('phone_number_id', TRUE) ?: '');
        $display = trim((string)$this->input->post('display_phone', TRUE) ?: '');
        $waba = trim((string)$this->input->post('waba_id', TRUE) ?: '');
        $business = trim((string)$this->input->post('business_id', TRUE) ?: '');
        $note = trim((string)$this->input->post('note', TRUE) ?: '');

        if ($phone === '' && $display === '') {
            $this->session->set_flashdata('error', 'Provide at least the phone number or display phone.');
            redirect('admin/whatsapp_requests');
            return;
        }

        $res = $this->Sk_Wa_Provision_request_model->create($vid, [
            'phone_number_id' => $phone,
            'display_phone' => $display,
            'waba_id' => $waba,
            'business_id' => $business,
            'note' => $note,
        ]);

        if (!empty($res['ok'])) {
            $this->activity_log->log_admin('wa_requests', 'create', $res['id'], null, ['vendor_id' => $vid]);
            $this->load->helper('sk_whatsapp');
            sk_whatsapp_notify_enrollment($vid, 'request', $display !== '' ? $display : $phone, $this->Sk_Admin_model->get_settings());
            $this->session->set_flashdata('success', 'WhatsApp provisioning request created. Admin will review shortly.');
        } else {
            $this->session->set_flashdata('error', 'Could not create request.');
        }
        redirect('admin/whatsapp_requests');
    }

    // Admin: pending requests + inactive numbers + per-row Embedded Login
    public function pending() {
        if (!$this->is_super_admin()) {
            show_error('Admin only', 403);
        }
        $rows = $this->Sk_Wa_Provision_request_model->get_pending();
        foreach ($rows as &$r) {
            $vendor = $this->Sk_Vendor_model->get_by_id((int)$r['vendor_id'], false);
            $r['vendor_name'] = $vendor
                ? (trim((string)($vendor['business_name'] ?? $vendor['owner_name'] ?? '')) ?: 'Vendor #' . (int)$r['vendor_id'])
                : 'Vendor #' . (int)$r['vendor_id'];
            $r['vendor_email'] = $vendor['email'] ?? '';
        }
        unset($r);

        $accounts = $this->Sk_Vendor_whatsapp_account_model->list_all(null, 200);
        foreach ($accounts as &$a) {
            $vendor = $this->Sk_Vendor_model->get_by_id((int)$a['vendor_id'], false);
            $a['vendor_name'] = $vendor
                ? (trim((string)($vendor['business_name'] ?? $vendor['owner_name'] ?? '')) ?: 'Vendor #' . (int)$a['vendor_id'])
                : 'Vendor #' . (int)$a['vendor_id'];
        }
        unset($a);

        $settings = $this->Sk_Admin_model->get_settings();
        $cfg = sk_wa_cloud_config($settings);
        $state = bin2hex(random_bytes(16));
        $this->session->set_userdata('wa_meta_oauth_state', $state);

        $selected = (int)$this->input->get('request_id');
        if ($selected < 1 && count($rows) === 1) {
            $selected = (int)$rows[0]['id'];
        }
        if ($selected > 0) {
            $this->session->set_userdata('wa_provision_request_id', $selected);
        }

        $data['title'] = 'WhatsApp Provision Requests';
        $data['requests'] = $rows;
        $data['pending_count'] = count($rows);
        $data['accounts'] = $accounts;
        $data['inactive_accounts'] = array_values(array_filter($accounts, static function ($a) {
            return ($a['status'] ?? '') === 'inactive';
        }));
        $data['active_accounts'] = array_values(array_filter($accounts, static function ($a) {
            return ($a['status'] ?? '') === 'active';
        }));
        $data['settings'] = $settings;
        $data['cfg'] = $cfg;
        $data['redirect_uri'] = sk_wa_meta_redirect_uri();
        $data['webhook_uri'] = sk_wa_meta_webhook_uri();
        $data['oauth_url'] = $this->_oauth_url($cfg, $state);
        $data['selected_request_id'] = $selected;
        $this->render('whatsapp_requests/pending', $data);
    }

    /**
     * Facebook / WA Embedded Signup code exchange for a pending provision request
     * or reconnect of an inactive vendor WhatsApp account.
     * POST: code, signup JSON, request_id and/or account_id
     */
    public function exchange() {
        if (!$this->is_super_admin()) {
            return $this->json(['ok' => false, 'error' => 'Admin only'], 403);
        }

        $requestId = (int)$this->input->post('request_id');
        $accountId = (int)$this->input->post('account_id');
        $vendorIdPost = (int)$this->input->post('vendor_id');
        // A posted vendor or account is the target. Do not reuse an older session request.
        if ($requestId < 1 && $accountId < 1 && $vendorIdPost < 1) {
            $requestId = (int)$this->session->userdata('wa_provision_request_id');
        }

        $req = null;
        $vendorId = 0;
        if ($requestId > 0) {
            $req = $this->Sk_Wa_Provision_request_model->get_by_id($requestId);
            if (!$req || ($req['status'] ?? '') === 'rejected') {
                return $this->json(['ok' => false, 'error' => 'Pending request not found. Click Embed Login on a pending row.'], 400);
            }
            $vendorId = (int)$req['vendor_id'];
        } elseif ($accountId > 0) {
            $acc = $this->Sk_Vendor_whatsapp_account_model->get_by_id($accountId);
            if (!$acc) {
                return $this->json(['ok' => false, 'error' => 'WhatsApp account not found.'], 400);
            }
            $vendorId = (int)$acc['vendor_id'];
            $req = [
                'id'         => 0,
                'vendor_id'  => $vendorId,
                'account_id' => $accountId,
            ];
        } elseif ($vendorIdPost > 0) {
            // Direct connect from vendor profile (no pending request).
            $vendor = $this->Sk_Vendor_model->get_by_id($vendorIdPost, false);
            if (!$vendor) {
                return $this->json(['ok' => false, 'error' => 'Vendor not found.'], 400);
            }
            $vendorId = $vendorIdPost;
            $req = [
                'id'        => 0,
                'vendor_id' => $vendorId,
            ];
        } else {
            return $this->json(['ok' => false, 'error' => 'Select a pending request, inactive number, or vendor first.'], 400);
        }

        $code = trim((string)$this->input->post('code', FALSE));
        $signup = $this->_signup_from_request();
        $signup['vendor_id'] = $vendorId;

        $result = $this->_finish_vendor_login($code, $signup, $req);
        if (!empty($result['ok'])) {
            $this->session->unset_userdata('wa_provision_request_id');
            if ($vendorId > 0) {
                $this->session->set_userdata('wa_ops_vendor_id', $vendorId);
            }
        }
        return $this->json($result, !empty($result['ok']) ? 200 : 400);
    }

    /**
     * Coexistence Embedded Signup. Separate from exchange(): a new Cloud API number is registered,
     * and an existing WhatsApp Business app number skips registration and syncs contacts plus history.
     * POST: code, signup JSON (include event), request_id and/or account_id and/or vendor_id
     */
    public function coexistence_exchange() {
        if (!$this->is_super_admin()) {
            return $this->json(['ok' => false, 'error' => 'Admin only'], 403);
        }

        $requestId = (int)$this->input->post('request_id');
        $accountId = (int)$this->input->post('account_id');
        $vendorIdPost = (int)$this->input->post('vendor_id');

        $req = null;
        $vendorId = 0;
        if ($requestId > 0) {
            $req = $this->Sk_Wa_Provision_request_model->get_by_id($requestId);
            if (!$req || ($req['status'] ?? '') === 'rejected') {
                return $this->json(['ok' => false, 'error' => 'Pending request not found. Click Coexistence on a pending row.'], 400);
            }
            $vendorId = (int)$req['vendor_id'];
        } elseif ($accountId > 0) {
            $acc = $this->Sk_Vendor_whatsapp_account_model->get_by_id($accountId);
            if (!$acc) {
                return $this->json(['ok' => false, 'error' => 'WhatsApp account not found.'], 400);
            }
            $vendorId = (int)$acc['vendor_id'];
            $req = [
                'id'         => 0,
                'vendor_id'  => $vendorId,
                'account_id' => $accountId,
            ];
        } elseif ($vendorIdPost > 0) {
            $vendor = $this->Sk_Vendor_model->get_by_id($vendorIdPost, false);
            if (!$vendor) {
                return $this->json(['ok' => false, 'error' => 'Vendor not found.'], 400);
            }
            $vendorId = $vendorIdPost;
            $req = [
                'id'        => 0,
                'vendor_id' => $vendorId,
            ];
        } else {
            return $this->json(['ok' => false, 'error' => 'Select a pending request, existing number, or vendor first.'], 400);
        }

        $code = trim((string)$this->input->post('code', FALSE));
        $signup = $this->_signup_from_request();
        $signup['vendor_id'] = $vendorId;
        $event = trim((string)$this->input->post('event', FALSE));
        if ($event !== '' && empty($signup['event'])) {
            $signup['event'] = $event;
        }

        $result = $this->_finish_coexistence_login($code, $signup, $req);
        if (!empty($result['ok'])) {
            $this->session->unset_userdata('wa_provision_request_id');
            if ($vendorId > 0) {
                $this->session->set_userdata('wa_ops_vendor_id', $vendorId);
            }
        }
        return $this->json($result, !empty($result['ok']) ? 200 : 400);
    }

    /**
     * Facebook catalog login for one WhatsApp account.
     * Writes products into that account's Commerce Manager catalog only.
     */
    public function catalog_exchange() {
        $accountId = (int)$this->input->post('account_id');
        $code = trim((string)$this->input->post('code', FALSE));
        $accessToken = trim((string)$this->input->post('access_token', FALSE));
        if ($accountId < 1) {
            return $this->json(['ok' => false, 'error' => 'Choose the WhatsApp account before catalog sign-in.'], 400);
        }
        if ($code === '' && $accessToken === '') {
            return $this->json(['ok' => false, 'error' => 'Facebook did not return an auth code or access token.'], 400);
        }
        $this->load->model('Sk_Vendor_whatsapp_account_model');
        $account = $this->Sk_Vendor_whatsapp_account_model->get_by_id($accountId);
        if (!$account) {
            return $this->json(['ok' => false, 'error' => 'WhatsApp account not found.'], 404);
        }
        $accountVendorId = (int)($account['vendor_id'] ?? 0);
        $vendorLoginId = (int)($this->current_vendor_id() ?: 0);
        $allowed = $this->is_super_admin()
            || ($vendorLoginId > 0 && $vendorLoginId === $accountVendorId);
        if (!$allowed) {
            return $this->json(['ok' => false, 'error' => 'Not allowed to connect catalog for this WhatsApp account.'], 403);
        }
        $settings = $this->Sk_Admin_model->get_settings();
        // Prefer JS-SDK access token (avoids redirect_uri mismatch on FB.login code exchange).
        $short = $accessToken;
        if ($short === '' && $code !== '') {
            $exchanged = sk_wa_meta_exchange_code_flexible($code, $settings);
            if (!$exchanged['ok']) {
                return $this->json(['ok' => false, 'error' => 'Catalog token exchange failed: ' . $exchanged['error']], 400);
            }
            $short = (string)($exchanged['data']['access_token'] ?? '');
        }
        $long = sk_wa_meta_long_lived($short, $settings);
        $token = (string)($long['ok'] ? ($long['data']['access_token'] ?? '') : $short);
        if ($token === '') {
            return $this->json(['ok' => false, 'error' => 'Meta did not return a catalog access token.'], 400);
        }
        $this->load->helper('sk_meta_catalog');
        $result = sk_meta_catalog_apply_account_login($accountId, $token, $settings);
        if (!empty($result['ok']) && $this->is_super_admin()) {
            $this->activity_log->log_admin('wa_accounts', 'catalog_signin', $accountId, null, [
                'catalog_id' => (string)($result['catalog_id'] ?? ''),
                'catalog_name' => (string)($result['catalog_name'] ?? ''),
            ]);
        }
        return $this->json($result, !empty($result['ok']) ? 200 : 400);
    }

    public function set_account_status($id = 0) {
        if (!$this->is_super_admin()) {
            show_error('Admin only', 403);
        }
        $id = (int)$id;
        $status = trim((string)$this->input->post('status', TRUE));
        if (!in_array($status, ['active', 'inactive'], true)) {
            $this->session->set_flashdata('error', 'Invalid status.');
            redirect('admin/whatsapp_requests/pending');
            return;
        }
        $acc = $this->Sk_Vendor_whatsapp_account_model->get_by_id($id);
        if (!$acc) {
            show_404();
        }
        $this->Sk_Vendor_whatsapp_account_model->set_status($id, $status);
        $this->activity_log->log_admin('wa_accounts', 'status_'.$status, $id, $acc, ['status' => $status]);
        $this->session->set_flashdata('success', 'Account marked ' . $status . '.');
        redirect('admin/whatsapp_requests/pending');
    }

    // Admin approve: connect and save account (manual fallback)
    public function approve($id = 0) {
        if (!$this->is_super_admin()) {
            show_error('Admin only', 403);
        }
        $id = (int)$id;
        $req = $this->Sk_Wa_Provision_request_model->get_by_id($id);
        if (!$req) {
            show_404();
        }

        if (strtoupper((string)$this->input->server('REQUEST_METHOD')) === 'POST') {
            $phone = trim((string)$this->input->post('phone_number_id', TRUE) ?: ($req['phone_number_id'] ?? ''));
            $waba = trim((string)$this->input->post('waba_id', TRUE) ?: ($req['waba_id'] ?? ''));
            $display = trim((string)$this->input->post('display_phone', TRUE) ?: ($req['display_phone'] ?? ''));
            $business = trim((string)$this->input->post('business_id', TRUE) ?: ($req['business_id'] ?? ''));
            $access = trim((string)$this->input->post('access_token', FALSE) ?: '');
            $refresh = trim((string)$this->input->post('refresh_token', FALSE) ?: '');
            $is_default = $this->input->post('is_default') ? 1 : 0;

            $saveRes = $this->Sk_Vendor_whatsapp_account_model->save_for_vendor((int)$req['vendor_id'], [
                'phone_number_id' => $phone,
                'waba_id' => $waba,
                'display_phone' => $display,
                'business_id' => $business,
                'access_token' => $access,
                'refresh_token' => $refresh,
                'is_default' => $is_default,
            ]);

            if (!empty($saveRes['ok'])) {
                $this->Sk_Wa_Provision_request_model->update_status($id, 'approved', $this->admin['id'], 'Connected by admin, account id ' . ($saveRes['id'] ?? ''));
                $this->load->helper('sk_whatsapp');
                sk_whatsapp_notify_enrollment((int)$req['vendor_id'], 'approved', $display !== '' ? $display : $phone, $this->Sk_Admin_model->get_settings());
                $this->activity_log->log_admin('wa_requests', 'approve', $id, $req, ['account' => $saveRes]);
                $this->session->set_flashdata('success', 'Provisioning approved and account saved.');
                redirect('admin/whatsapp_requests/pending');
                return;
            }
            $this->session->set_flashdata('error', 'Failed to save account.');
            redirect('admin/whatsapp_requests/pending');
            return;
        }

        // Prefer embedded login flow on pending page
        redirect('admin/whatsapp_requests/pending?request_id=' . $id . '#wa-embed-login');
    }

    public function reject($id = 0) {
        if (!$this->is_super_admin()) {
            show_error('Admin only', 403);
        }
        $id = (int)$id;
        $note = trim((string)$this->input->post('admin_note', TRUE) ?: 'Rejected by admin');
        $ok = $this->Sk_Wa_Provision_request_model->update_status($id, 'rejected', $this->admin['id'], $note);
        if ($ok) {
            $req = $this->Sk_Wa_Provision_request_model->get_by_id($id);
            if ($req) {
                $this->load->helper('sk_whatsapp');
                $shown = trim((string)($req['display_phone'] ?? '')) ?: trim((string)($req['phone_number_id'] ?? ''));
                sk_whatsapp_notify_enrollment((int)$req['vendor_id'], 'rejected', $shown, $this->Sk_Admin_model->get_settings());
            }
            $this->activity_log->log_admin('wa_requests', 'reject', $id, null, ['note' => $note]);
            $this->session->set_flashdata('success', 'Request rejected.');
        } else {
            $this->session->set_flashdata('error', 'Could not reject request.');
        }
        redirect('admin/whatsapp_requests/pending');
    }

    protected function _oauth_url(array $cfg, string $state): string {
        $query = [
            'client_id'     => $cfg['app_id'],
            'redirect_uri'  => sk_wa_meta_redirect_uri(),
            'state'         => $state,
            'response_type' => 'code',
            'scope'         => 'whatsapp_business_management,whatsapp_business_messaging,business_management',
        ];
        if ($cfg['config_id'] !== '') {
            $query['config_id'] = $cfg['config_id'];
            $query['override_default_response_type'] = 'true';
            $query['extras'] = json_encode([
                'setup'              => new stdClass(),
                'featureType'        => '',
                'sessionInfoVersion' => '3',
            ]);
        }
        return 'https://www.facebook.com/' . $cfg['api_version'] . '/dialog/oauth?' . http_build_query($query);
    }

    protected function _signup_from_request(): array {
        $raw = $this->input->post('signup', FALSE);
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            return is_array($decoded) ? $decoded : [];
        }
        if (is_array($raw)) {
            return $raw;
        }
        return [];
    }

    protected function _finish_vendor_login(string $code, array $signup, array $req): array {
        $settings = $this->Sk_Admin_model->get_settings();
        if ($code === '') {
            return ['ok' => false, 'error' => 'Facebook did not return an auth code.'];
        }

        // XCRM / Embedded Signup popup: omit redirect_uri
        $exchanged = sk_wa_meta_exchange_code($code, '', $settings);
        if (!$exchanged['ok']) {
            return ['ok' => false, 'error' => 'Token exchange failed: ' . $exchanged['error']];
        }

        $short = (string)($exchanged['data']['access_token'] ?? '');
        $long = sk_wa_meta_long_lived($short, $settings);
        $tokenData = $long['ok'] ? $long['data'] : $exchanged['data'];
        if (empty($tokenData['access_token'])) {
            $tokenData['access_token'] = $short;
        }

        $token = (string)$tokenData['access_token'];
        $assets = sk_wa_meta_discover_assets($token, $settings);
        $signup['vendor_id'] = (int)$req['vendor_id'];
        $saved = sk_wa_meta_save_connection($tokenData, $assets, $signup);

        if (!empty($saved['wa_cloud_waba_id'])) {
            sk_wa_meta_subscribe_waba($saved['wa_cloud_waba_id'], $token, $settings);
        }

        $phone = $saved['wa_cloud_phone_number_id'] ?? '';
        $waba = $saved['wa_cloud_waba_id'] ?? '';
        if ($phone === '') {
            return ['ok' => false, 'error' => 'Login succeeded but no WhatsApp phone number ID was returned. Complete Embedded Signup fully, then try again.'];
        }

        // Ensure vendor account row is active with token/phone/waba (save_connection already upserts).
        $stored = $this->Sk_Vendor_whatsapp_account_model->save_for_vendor((int)$req['vendor_id'], [
            'phone_number_id' => $phone,
            'waba_id'         => $waba,
            'display_phone'   => $saved['wa_cloud_display_phone'] ?? '',
            'business_id'     => $saved['wa_cloud_business_id'] ?? '',
            'access_token'    => $token,
            'refresh_token'   => $saved['wa_cloud_refresh_token'] ?? $token,
            'token_expires'   => $saved['wa_cloud_token_expires'] ?? '',
            'status'          => 'active',
            'is_default'      => 1,
        ]);
        if (empty($stored['ok']) || (int)($stored['id'] ?? 0) < 1) {
            return [
                'ok'    => false,
                'error' => 'Token exchange succeeded but the number was not stored for vendor #' . (int)$req['vendor_id'] . '. '
                    . ($stored['message'] ?? 'Save failed.'),
            ];
        }

        $registered = sk_wa_meta_register_phone($phone, $token, $settings);
        if (empty($registered['ok'])) {
            return [
                'ok'    => false,
                'error' => 'Number saved, but Meta has not registered it for sending yet. '
                    . ($registered['error'] ?? 'Register the phone in WhatsApp Manager, then try again.'),
            ];
        }

        if (!empty($req['id'])) {
            $this->Sk_Wa_Provision_request_model->update_status(
                (int)$req['id'],
                'approved',
                (int)($this->admin['id'] ?? 0),
                'Connected via WhatsApp embedded login. Phone ID: ' . $phone . ' WABA: ' . $waba
            );
            $this->load->helper('sk_whatsapp');
            $shownPhone = trim((string)($saved['wa_cloud_display_phone'] ?? ''));
            sk_whatsapp_notify_enrollment((int)$req['vendor_id'], 'approved', $shownPhone !== '' ? $shownPhone : $phone, $settings);
            $this->activity_log->log_admin('wa_requests', 'approve_embed', (int)$req['id'], $req, [
                'phone_number_id' => $phone,
                'waba_id'         => $waba,
            ]);
        } else {
            $this->activity_log->log_admin('wa_accounts', 'reconnect_embed', (int)($req['account_id'] ?? 0), $req, [
                'phone_number_id' => $phone,
                'waba_id'         => $waba,
                'vendor_id'       => (int)$req['vendor_id'],
            ]);
        }

        $seed = sk_wa_ecomm_seed_vendor((int)$req['vendor_id'], true);
        $seedNote = '';
        if (!empty($seed['created']) || !empty($seed['pushed'])) {
            $seedNote = ' Order templates are ready under Order templates.';
        }

        $catalogNote = ' This login can send WhatsApp. It does not include catalog permission — sign in with the Facebook user that owns the product catalog.';
        $permRes = sk_wa_meta_graph('GET', 'me/permissions', [], null, $token, $settings);
        foreach (($permRes['data']['data'] ?? []) as $perm) {
            if (($perm['status'] ?? '') === 'granted' && ($perm['permission'] ?? '') === 'catalog_management') {
                $catalogNote = ' Catalog permission is on this login.';
                break;
            }
        }

        return [
            'ok'      => true,
            'error'   => '',
            'message' => 'WhatsApp connected. Phone ID: ' . $phone . ' · WABA: ' . ($waba ?: '—') . $seedNote . $catalogNote,
            'saved'   => [
                'phone_number_id' => $phone,
                'waba_id'         => $waba,
                'display_phone'   => $saved['wa_cloud_display_phone'] ?? '',
                'vendor_id'       => (int)$req['vendor_id'],
                'request_id'      => (int)($req['id'] ?? 0),
                'templates_url'   => site_url('admin/whatsapp/order-templates?vendor_id=' . (int)$req['vendor_id']),
            ],
        ];
    }

    /**
     * New number: register for Cloud API. Old WhatsApp Business app number: skip register and sync.
     */
    protected function _finish_coexistence_login(string $code, array $signup, array $req): array {
        $this->load->helper('sk_wa_coexistence');
        $settings = $this->Sk_Admin_model->get_settings();
        if ($code === '') {
            return ['ok' => false, 'error' => 'Facebook did not return an auth code.'];
        }

        $exchanged = sk_wa_meta_exchange_code($code, '', $settings);
        if (!$exchanged['ok']) {
            return ['ok' => false, 'error' => 'Token exchange failed: ' . $exchanged['error']];
        }

        $short = (string)($exchanged['data']['access_token'] ?? '');
        $long = sk_wa_meta_long_lived($short, $settings);
        $tokenData = $long['ok'] ? $long['data'] : $exchanged['data'];
        if (empty($tokenData['access_token'])) {
            $tokenData['access_token'] = $short;
        }
        $token = (string)$tokenData['access_token'];

        $assets = sk_wa_meta_discover_assets($token, $settings);
        $waba = trim((string)(
            $signup['waba_id']
            ?? $signup['whatsapp_business_account_id']
            ?? $assets['waba_id']
            ?? ''
        ));
        if ($waba === '' && !empty($signup['waba_ids'][0])) {
            $waba = trim((string)$signup['waba_ids'][0]);
        }

        $preferred = [];
        if (!empty($req['account_id'])) {
            $existingAcc = $this->Sk_Vendor_whatsapp_account_model->get_by_id((int)$req['account_id']);
            if ($existingAcc && (int)$existingAcc['vendor_id'] === (int)$req['vendor_id']) {
                $preferred = $existingAcc;
            }
        }

        $phones = $waba !== '' ? sk_wa_coexistence_fetch_phones($waba, $token, $settings) : [];
        if (!$phones && !empty($assets['phone_number_id'])) {
            $phones[] = [
                'id'                    => $assets['phone_number_id'],
                'display_phone_number'  => $assets['display_phone'] ?? '',
                'verified_name'         => $assets['verified_name'] ?? '',
            ];
        }
        $picked = sk_wa_coexistence_pick_phone($phones, $signup, $preferred);
        $phone = trim((string)($picked['phone_number_id'] ?? ''));
        if ($phone === '') {
            return ['ok' => false, 'error' => 'Login succeeded but no WhatsApp phone number ID was returned. Finish the Facebook window, then try Coexistence again.'];
        }

        if (!array_key_exists('is_on_biz_app', $picked) || $picked['is_on_biz_app'] === null || ($picked['platform_type'] ?? '') === '') {
            $detail = sk_wa_coexistence_phone_detail($phone, $token, $settings);
            if ($detail) {
                if (array_key_exists('is_on_biz_app', $detail)) {
                    $picked['is_on_biz_app'] = sk_wa_coexistence_truthy($detail['is_on_biz_app']);
                }
                if (!empty($detail['platform_type'])) {
                    $picked['platform_type'] = (string)$detail['platform_type'];
                }
                if ($picked['display_phone'] === '' && !empty($detail['display_phone_number'])) {
                    $picked['display_phone'] = (string)$detail['display_phone_number'];
                }
            }
        }

        $display = trim((string)($picked['display_phone'] ?? ''));
        if ($display === '') {
            $display = trim((string)($assets['display_phone'] ?? $signup['display_phone_number'] ?? ''));
        }
        $businessId = (string)($assets['business_id'] ?? $signup['business_id'] ?? '');
        $mode = sk_wa_coexistence_onboarding_mode((string)($signup['event'] ?? ''), $picked['is_on_biz_app'] ?? null);

        $expiresIn = (int)($tokenData['expires_in'] ?? 0);
        $expiresAt = $expiresIn > 0 ? date('Y-m-d H:i:s', time() + $expiresIn) : '';
        $refresh = trim((string)($tokenData['refresh_token'] ?? ''));
        if ($refresh === '') {
            $refresh = $token;
        }

        $stored = $this->Sk_Vendor_whatsapp_account_model->save_for_vendor((int)$req['vendor_id'], [
            'phone_number_id' => $phone,
            'waba_id'         => $waba,
            'display_phone'   => $display,
            'business_id'     => $businessId,
            'access_token'    => $token,
            'refresh_token'   => $refresh,
            'token_expires'   => $expiresAt,
            'status'          => 'active',
            'is_default'      => 1,
        ]);
        if (empty($stored['ok']) || (int)($stored['id'] ?? 0) < 1) {
            return [
                'ok'    => false,
                'error' => 'Token exchange succeeded but the number was not stored for vendor #' . (int)$req['vendor_id'] . '. '
                    . ($stored['message'] ?? 'Save failed.'),
            ];
        }
        $accountId = (int)$stored['id'];

        $subscribed = ['ok' => true];
        if ($waba !== '') {
            $subscribed = sk_wa_meta_subscribe_waba($waba, $token, $settings);
        }
        if ($waba !== '' && empty($subscribed['ok'])) {
            $this->Sk_Vendor_whatsapp_account_model->save_coexistence_state($accountId, [
                'onboarding_mode'    => $mode,
                'is_on_biz_app'      => $picked['is_on_biz_app'] ?? null,
                'platform_type'      => $picked['platform_type'] ?? '',
                'coexistence_status' => 'subscribe_failed',
                'coexistence_note'   => (string)($subscribed['error'] ?? 'WABA subscribe failed'),
            ]);
            return [
                'ok'    => false,
                'error' => 'Number saved, but the WABA webhook subscription failed. '
                    . ($subscribed['error'] ?? 'Subscribe the app in WhatsApp Manager, then run Coexistence again.'),
            ];
        }

        $syncNote = '';
        $coexStatus = 'active';
        $contactsRequest = '';
        $historyRequest = '';
        if ($mode === 'coexistence') {
            $contacts = sk_wa_coexistence_request_sync($phone, $token, 'smb_app_state_sync', $settings);
            $history = sk_wa_coexistence_request_sync($phone, $token, 'history', $settings);
            $contactsRequest = (string)($contacts['request_id'] ?? '');
            $historyRequest = (string)($history['request_id'] ?? '');
            $coexStatus = (!empty($contacts['ok']) && !empty($history['ok'])) ? 'syncing' : 'sync_error';
            $parts = [];
            $parts[] = !empty($contacts['ok'])
                ? 'Contact sync started' . ($contactsRequest !== '' ? ' (' . $contactsRequest . ')' : '')
                : 'Contact sync failed: ' . ($contacts['error'] ?: 'Meta rejected smb_app_state_sync');
            $parts[] = !empty($history['ok'])
                ? 'Chat history sync started' . ($historyRequest !== '' ? ' (' . $historyRequest . ')' : '')
                : 'History sync failed: ' . ($history['error'] ?: 'Meta rejected history sync');
            $syncNote = ' ' . implode('. ', $parts) . '. Keep the WhatsApp Business app open. Sync must finish within 24 hours.';
            $this->Sk_Admin_model->save_settings(['wa_cloud_enabled' => '1']);
        } else {
            $registered = sk_wa_meta_register_phone($phone, $token, $settings);
            if (empty($registered['ok'])) {
                $this->Sk_Vendor_whatsapp_account_model->save_coexistence_state($accountId, [
                    'onboarding_mode'    => 'cloud',
                    'is_on_biz_app'      => 0,
                    'platform_type'      => (string)($picked['platform_type'] ?? ''),
                    'coexistence_status' => 'register_failed',
                    'coexistence_note'   => (string)($registered['error'] ?? 'Register failed'),
                ]);
                return [
                    'ok'    => false,
                    'error' => 'New number saved, but Meta has not registered it for sending yet. '
                        . ($registered['error'] ?? 'Register the phone in WhatsApp Manager, then try again.'),
                ];
            }
            $syncNote = ' Registered for Cloud API sending. This number is not shared with the WhatsApp Business app.';
            $this->Sk_Admin_model->save_settings(['wa_cloud_enabled' => '1']);
        }

        $fresh = $this->Sk_Vendor_whatsapp_account_model->get_by_id($accountId);
        $alreadyAdvanced = in_array((string)($fresh['coexistence_status'] ?? ''), ['synced', 'history_declined', 'offboarded'], true);
        $this->Sk_Vendor_whatsapp_account_model->save_coexistence_state($accountId, [
            'onboarding_mode'                   => $mode,
            'is_on_biz_app'                     => $mode === 'coexistence' ? 1 : ($picked['is_on_biz_app'] ?? 0),
            'platform_type'                     => (string)($picked['platform_type'] ?? ''),
            'coexistence_status'                => $alreadyAdvanced ? (string)$fresh['coexistence_status'] : $coexStatus,
            'coexistence_contacts_request_id'   => $contactsRequest,
            'coexistence_history_request_id'    => $historyRequest,
            'coexistence_note'                  => trim($syncNote),
        ]);

        $label = $mode === 'coexistence' ? 'WhatsApp coexistence' : 'New WhatsApp number';
        if (!empty($req['id'])) {
            $this->Sk_Wa_Provision_request_model->update_status(
                (int)$req['id'],
                'approved',
                (int)($this->admin['id'] ?? 0),
                $label . ' connected. Phone ID: ' . $phone . ' WABA: ' . $waba
            );
            $this->load->helper('sk_whatsapp');
            sk_whatsapp_notify_enrollment((int)$req['vendor_id'], 'approved', $display !== '' ? $display : $phone, $settings);
            $this->activity_log->log_admin('wa_requests', 'approve_coexistence', (int)$req['id'], $req, [
                'phone_number_id' => $phone,
                'waba_id'         => $waba,
                'onboarding_mode' => $mode,
            ]);
        } else {
            $this->activity_log->log_admin('wa_accounts', 'coexistence_onboard', $accountId, $req, [
                'phone_number_id' => $phone,
                'waba_id'         => $waba,
                'vendor_id'       => (int)$req['vendor_id'],
                'onboarding_mode' => $mode,
            ]);
        }

        $seed = sk_wa_ecomm_seed_vendor((int)$req['vendor_id'], true);
        $seedNote = '';
        if (!empty($seed['created']) || !empty($seed['pushed'])) {
            $seedNote = ' Order templates are ready under Order templates.';
        }

        $shown = $display !== '' ? $display : $phone;
        $message = $mode === 'coexistence'
            ? 'Coexistence connected for ' . $shown . '. Phone ID: ' . $phone . ' · WABA: ' . ($waba ?: '—') . '.' . $syncNote . $seedNote
            : 'New number connected for ' . $shown . '. Phone ID: ' . $phone . ' · WABA: ' . ($waba ?: '—') . '.' . $syncNote . $seedNote;
        $message .= ' In the Meta app, subscribe webhooks to account_update, history, smb_app_state_sync, and smb_message_echoes.';

        return [
            'ok'      => true,
            'error'   => '',
            'message' => $message,
            'saved'   => [
                'phone_number_id' => $phone,
                'waba_id'         => $waba,
                'display_phone'   => $display,
                'vendor_id'       => (int)$req['vendor_id'],
                'account_id'      => $accountId,
                'onboarding_mode' => $mode,
                'request_id'      => (int)($req['id'] ?? 0),
                'templates_url'   => site_url('admin/whatsapp/order-templates?vendor_id=' . (int)$req['vendor_id']),
            ],
        ];
    }
}
