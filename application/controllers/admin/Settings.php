<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'controllers/admin/Sk_Base.php';

class Settings extends Sk_Base {

    public function __construct() {
        parent::__construct();
        $this->vendor_context->require_super_admin();
    }

    public function index() {
        $this->load->helper(['sk_invoice', 'sk_isms', 'sk_whatsapp', 'sk_whatsapp_cloud', 'sk_ai_workflow']);
        foreach ([
            'sk_invoice_ensure_vendor_schema',
            'sk_isms_ensure_schema',
            'sk_whatsapp_ensure_settings',
            'sk_wa_cloud_ensure_schema',
            'sk_app_ensure_deploy_schema',
        ] as $fn) {
            if (!function_exists($fn)) {
                continue;
            }
            try {
                $fn();
            } catch (Throwable $e) {
                log_message('error', 'Settings '.$fn.': '.$e->getMessage());
            }
        }
        try {
            $data['title']    = 'Settings - Talk AI Pilot Admin';
            $data['settings'] = $this->Sk_Admin_model->get_settings();
            $vid = (int)($this->current_vendor_id() ?? 0);
            $data['wa_owner_phones'] = function_exists('sk_whatsapp_configured_owner_phones')
                ? sk_whatsapp_configured_owner_phones($vid, $data['settings'])
                : [];
            if (!$data['wa_owner_phones'] && function_exists('sk_whatsapp_owner_phones') && $vid > 0) {
                $data['wa_owner_phones'] = sk_whatsapp_owner_phones($vid);
            }
            if (!$data['wa_owner_phones']) {
                $data['wa_owner_phones'] = [''];
            }
            $this->render('settings/index', $data);
        } catch (Throwable $e) {
            log_message('error', 'Admin Settings index: '.$e->getMessage().' @ '.$e->getFile().':'.$e->getLine());
            show_error('Settings page error: '.htmlspecialchars($e->getMessage()), 500, 'Settings unavailable');
        }
    }

    public function run_sql() {
        if (strtoupper((string)$this->input->server('REQUEST_METHOD')) !== 'POST') {
            redirect('admin/settings?tab=sql');
            return;
        }

        $this->load->database();

        $settings = $this->Sk_Admin_model->get_settings();
        $data = [
            'title' => 'Settings - Talk AI Pilot Admin',
            'settings' => $settings,
            'sql_query' => '',
            'sql_result' => null,
            'sql_error' => null,
            'active_tab' => 'sql',
        ];

        $query = trim((string)($this->input->post('sql_query', FALSE) ?? ''));
        if ($query === '') {
            if ($this->input->is_ajax_request()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'error' => 'Enter a read-only MySQL query to run.']);
                return;
            }
            $this->session->set_flashdata('error', 'Enter a read-only MySQL query to run.');
            redirect('admin/settings?tab=sql');
            return;
        }

        $normalized = rtrim($query, ";\r\n\t ");
        $data['sql_query'] = $query;
        if (
            $normalized === ''
            || strpos($normalized, ';') !== false
            || !preg_match('/^\s*(?:SELECT|SHOW|DESCRIBE|DESC|EXPLAIN)\b/i', $normalized)
        ) {
            $message = 'Only read-only MySQL queries are allowed: SELECT, SHOW, DESCRIBE/DESC, and EXPLAIN. No multi-statements or updates.';
            if ($this->input->is_ajax_request()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'error' => $message]);
                return;
            }
            $data['sql_error'] = $message;
            $this->render('settings/index', $data);
            return;
        }

        $query = $normalized;

        try {
            $result = $this->db->query($query);
            if ($result === false) {
                throw new RuntimeException($this->db->error()['message'] ?? 'MySQL query failed.');
            }
            if (method_exists($result, 'result_array')) {
                $rows = $result->result_array();
            } elseif (method_exists($result, 'row_array')) {
                $rows = [$result->row_array()];
            } else {
                $rows = $result;
            }
            $columns = [];
            if (is_array($rows) && !empty($rows)) {
                $columns = array_keys((array) reset($rows));
            }
            $payload = ['success' => true, 'query' => $query, 'rows' => $rows, 'columns' => $columns];
            if ($this->input->is_ajax_request()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode($payload);
                return;
            }
            $data['sql_result'] = $rows;
            $this->session->set_flashdata('success', 'Query ran successfully.');
        } catch (Throwable $e) {
            $message = $e->getMessage();
            if ($this->input->is_ajax_request()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'error' => $message]);
                return;
            }
            $data['sql_error'] = $message;
            $this->session->set_flashdata('error', 'SQL query failed: ' . $message);
        }

        $this->render('settings/index', $data);
    }

    public function update() {
        if (strtoupper((string)$this->input->server('REQUEST_METHOD')) !== 'POST') {
            redirect('admin/settings');
            return;
        }
        $this->load->helper(['sk_isms', 'sk_whatsapp', 'sk_whatsapp_cloud']);
        sk_whatsapp_ensure_settings();
        sk_wa_cloud_ensure_schema();
        $fields = [
            'site_name', 'site_email', 'site_phone', 'site_address',
            'currency', 'currency_symbol', 'currency_code', 'tax_rate', 'shipping_charge',
            'free_shipping_above', 'razorpay_key_id', 'razorpay_key_secret',
            'razorpay_webhook_secret', 'razorpay_mode', 'smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass',
            'smtp_from_name', 'admin_email', 'meta_title', 'meta_desc', 'meta_keywords', 'seo_og_image',
            'head_scripts', 'footer_scripts', 'google_analytics', 'top_bar_text',
            'whatsapp_number',
            'wa_cloud_verify_token',
            'saas_billing_token', 'saas_default_vendor_id', 'saas_cron_key',
            'company_legal_name', 'gstin', 'pan_no', 'state_code', 'invoice_prefix', 'invoice_footer',
            'tax_extras',
            'isms_username', 'isms_password', 'isms_api_key', 'isms_sender_id', 'isms_message',
            'isms_country_code', 'isms_otp_interval', 'isms_test_otp', 'isms_test_phone',
        ];
        $raw_fields = [
            'isms_password', 'isms_api_key', 'smtp_pass', 'razorpay_key_secret',
            'razorpay_webhook_secret',
            'saas_billing_token', 'saas_cron_key',
        ];
        $preserve_if_empty = $raw_fields;

        $data = [];
        foreach ($fields as $f) {
            $val = in_array($f, $raw_fields, true)
                ? $this->input->post($f, FALSE)
                : $this->input->post($f, TRUE);
            if ($val === null) {
                continue;
            }
            if (in_array($f, $preserve_if_empty, true) && trim((string) $val) === '') {
                continue;
            }
            if ($f === 'isms_username') {
                $data[$f] = sk_isms_clean_credential($val);
                continue;
            }
            if ($f === 'isms_password' || $f === 'isms_api_key') {
                $data[$f] = sk_isms_clean_credential($val, false);
                continue;
            }
            $data[$f] = is_string($val) ? trim($val) : $val;
        }
        if (isset($data['currency_code'])) {
            $data['currency_code'] = strtoupper(preg_replace('/[^A-Za-z]/', '', $data['currency_code']) ?: 'INR');
        }
        if (array_key_exists('tax_extras', $data) || $this->input->post('tax_extras') !== null) {
            $this->load->helper('sk_tax');
            $extrasRaw = $this->input->post('tax_extras', FALSE);
            if ($extrasRaw === null && array_key_exists('tax_extras', $_POST)) {
                $extrasRaw = $_POST['tax_extras'];
            }
            $parsed = function_exists('sk_tax_parse_extras') ? sk_tax_parse_extras((string)$extrasRaw) : [];
            $data['tax_extras'] = json_encode(array_values($parsed), JSON_UNESCAPED_UNICODE);
        }
        $data['payment_gateway'] = 'razorpay';
        // Checkbox: absent when unchecked, present with value "1" when checked
        $data['newsletter_popup_enabled'] = $this->input->post('newsletter_popup_enabled') ? '1' : '0';
        $data['top_bar_enabled'] = $this->input->post('top_bar_enabled') ? '1' : '0';
        $data['whatsapp_enabled'] = $this->input->post('whatsapp_enabled') ? '1' : '0';
        $data['isms_enabled'] = $this->input->post('isms_enabled') ? '1' : '0';
        $settingsTab = trim((string)$this->input->post('settings_tab'));
        if ($settingsTab === 'wacloud' || $this->input->post('wa_cloud_verify_token') !== null) {
            $data['wa_cloud_enabled'] = $this->input->post('wa_cloud_enabled') ? '1' : '0';
            // Legacy local AI / external MCP reply engines removed — Meta Business Agent owns replies.
            $data['wa_mcp_enabled'] = '0';
            $data['wa_ai_enabled'] = '0';
        }

        // Persist phone/email/address from POST (also read raw $_POST in case XSS filter drops value).
        foreach (['site_email', 'site_phone', 'site_address'] as $contactField) {
            $posted = $this->input->post($contactField, FALSE);
            if ($posted === null && array_key_exists($contactField, $_POST)) {
                $posted = $_POST[$contactField];
            }
            if ($posted !== null) {
                $data[$contactField] = trim(is_string($posted) ? $posted : (string) $posted);
            }
        }
        // User edited contact — do not let one-time letterhead seed overwrite later.
        if (isset($data['site_phone']) || isset($data['site_email']) || isset($data['site_address'])) {
            $data['golden_letterhead_seeded'] = '1';
        }

        // logo upload
        $logo = $this->upload_file('site_logo', 'settings');
        if ($logo) $data['site_logo'] = $logo;

        $og = $this->upload_file('seo_og_image_file', 'seo');
        if ($og) $data['seo_og_image'] = $og;

        // Owner WhatsApp alert numbers (save when provided; do not block other tabs when empty).
        $ownerPhones = [];
        $postedOwners = $this->input->post('wa_owner_phones');
        if ($postedOwners === null && array_key_exists('wa_owner_phones', $_POST)) {
            $postedOwners = $_POST['wa_owner_phones'];
        }
        if ($postedOwners !== null) {
            $ownerList = is_array($postedOwners) ? $postedOwners : [$postedOwners];
            $hasAnyInput = false;
            foreach ($ownerList as $rawPhone) {
                if (trim((string)$rawPhone) !== '') {
                    $hasAnyInput = true;
                    break;
                }
            }
            $ownerPhones = function_exists('sk_whatsapp_parse_owner_phones')
                ? sk_whatsapp_parse_owner_phones($ownerList)
                : [];
            if ($hasAnyInput && !$ownerPhones) {
                $this->session->set_flashdata('error', 'Enter a valid WhatsApp owner number with country code (e.g. 919876543210).');
                $tab = trim((string)$this->input->post('settings_tab'));
                if ($tab !== '' && preg_match('/^[a-z0-9_-]+$/i', $tab)) {
                    redirect('admin/settings?tab=' . rawurlencode($tab));
                    return;
                }
                redirect('admin/settings');
                return;
            }
            if ($ownerPhones || trim((string)$this->input->post('settings_tab')) === 'general') {
                $vid = (int)($this->current_vendor_id() ?? 0);
                if (function_exists('sk_whatsapp_save_owner_phones')) {
                    sk_whatsapp_save_owner_phones($vid, $ownerPhones, $data);
                } else {
                    $data['wa_owner_phones'] = json_encode(array_values($ownerPhones), JSON_UNESCAPED_UNICODE);
                }
            }
        }

        $this->Sk_Admin_model->save_settings($data);
        // Bust storefront settings/SEO API cache so site_name updates immediately
        $cacheDir = APPPATH . 'cache/api/';
        foreach (['site_settings', 'site_settings_v2', 'seo_global'] as $cacheKey) {
            $file = $cacheDir . preg_replace('/[^a-z0-9_-]/', '_', strtolower($cacheKey)) . '.json';
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $phoneSaved = trim((string)($data['site_phone'] ?? ''));
        $msg = 'Settings saved successfully.';
        if ($phoneSaved !== '') {
            $msg .= ' Phone: ' . $phoneSaved;
        }
        if (!empty($ownerPhones)) {
            $msg .= ' Owner WhatsApp alerts: ' . count($ownerPhones) . ' number(s).';
        }
        $this->session->set_flashdata('success', $msg);
        $tab = trim((string)$this->input->post('settings_tab'));
        if ($tab !== '' && preg_match('/^[a-z0-9_-]+$/i', $tab)) {
            redirect('admin/settings?tab=' . rawurlencode($tab));
            return;
        }
        redirect('admin/settings');
    }

    public function test_isms() {
        $this->load->helper('sk_isms');
        sk_isms_ensure_schema();

        $settings = $this->Sk_Admin_model->get_settings();
        $posted_user = sk_isms_clean_credential($this->input->post('isms_username', FALSE));
        $posted_pass = sk_isms_clean_credential($this->input->post('isms_password', FALSE), false);
        $posted_key  = sk_isms_clean_credential($this->input->post('isms_api_key', FALSE), false);

        $save = [];
        if ($posted_user !== '') {
            $save['isms_username'] = $posted_user;
            $settings['isms_username'] = $posted_user;
        }
        if ($posted_pass !== '') {
            $save['isms_password'] = $posted_pass;
            $settings['isms_password'] = $posted_pass;
        }
        if ($posted_key !== '') {
            $save['isms_api_key'] = $posted_key;
            $settings['isms_api_key'] = $posted_key;
        }
        if (!empty($save)) {
            $this->Sk_Admin_model->save_settings($save);
        }

        $this->load->library('isms', $settings);
        $diag = $this->isms->credential_diagnostics();
        $result = $this->isms->check_balance(false);

        if ($result['success']) {
            $this->session->set_flashdata('success', 'iSMS connection OK. ' . $result['message']);
        } else {
            $details = [];
            if (!$diag['secret_saved']) {
                $details[] = 'No password or API key saved — re-enter credentials and click Test again.';
            }
            if ($diag['looks_like_email']) {
                $details[] = 'Username looks like an email. iSMS API needs your account username from the portal profile (e.g. 2DEAL1), not your email.';
            }
            if ($diag['secret_saved']) {
                $details[] = 'Stored username: ' . sk_isms_mask_username($diag['username'])
                    . ' (length ' . strlen($diag['username']) . '), password length: ' . $diag['password_len']
                    . ', API key length: ' . $diag['api_key_len'] . '.';
            }
            $hint = sk_isms_auth_failure_hint($result);
            if ($hint !== '') {
                $details[] = $hint;
            }
            $msg = 'iSMS test failed: ' . $result['message'];
            if (!empty($details)) {
                $msg .= ' ' . implode(' ', $details);
            }
            $this->session->set_flashdata('error', $msg);
        }
        redirect('admin/settings?tab=sms');
    }

    public function test_smtp() {
        $settings = $this->Sk_Admin_model->get_settings();
        $posted = [
            'smtp_host'      => trim($this->input->post('smtp_host', TRUE) ?? ''),
            'smtp_port'      => trim($this->input->post('smtp_port', TRUE) ?? ''),
            'smtp_user'      => trim($this->input->post('smtp_user', TRUE) ?? ''),
            'smtp_pass'      => $this->input->post('smtp_pass', FALSE),
            'smtp_from_name' => trim($this->input->post('smtp_from_name', TRUE) ?? ''),
            'site_email'     => trim($this->input->post('site_email', TRUE) ?? ''),
            'admin_email'    => trim($this->input->post('admin_email', TRUE) ?? ''),
        ];
        foreach ($posted as $key => $val) {
            if ($key === 'smtp_pass') {
                if (trim((string)$val) !== '') {
                    $settings[$key] = $val;
                }
                continue;
            }
            if ($val !== '') {
                $settings[$key] = $val;
            }
        }

        $this->load->helper('sk_mailer');
        $status = sk_mailer_config_status($settings);
        if (!$status['ok']) {
            $this->session->set_flashdata('error', 'SMTP not ready: ' . implode(' ', $status['issues']));
            redirect('admin/settings?tab=email');
        }

        $to = trim($settings['admin_email'] ?? '') ?: trim($settings['site_email'] ?? $this->admin['email'] ?? '');
        $site = $settings['site_name'] ?? 'Talk AI Pilot';
        $sent = sk_send_mail(
            $to,
            $this->admin['name'] ?? 'Admin',
            'SMTP test – ' . $site,
            '<p>This is a test email from ' . htmlspecialchars($site) . ' at ' . date('Y-m-d H:i:s') . '.</p><p>Admin inbox: ' . htmlspecialchars(sk_mailer_notify_email($settings)) . '</p>'
        );

        if ($sent) {
            $this->session->set_flashdata('success', 'SMTP test sent to ' . $to . '. Check inbox and spam folder.');
        } else {
            $detail = sk_mailer_last_error();
            $this->session->set_flashdata('error', 'SMTP test failed.' . ($detail ? ' ' . $detail : ''));
        }
        redirect('admin/settings?tab=email');
    }

    public function save_isms() {
        $this->load->helper('sk_isms');
        sk_isms_ensure_schema();

        $username = sk_isms_clean_credential($this->input->post('isms_username', FALSE));
        $password = sk_isms_clean_credential($this->input->post('isms_password', FALSE), false);
        $api_key  = sk_isms_clean_credential($this->input->post('isms_api_key', FALSE), false);
        if ($username === '') {
            $this->session->set_flashdata('error', 'Enter iSMS username, then save credentials.');
            redirect('admin/settings?tab=sms');
        }
        $existing = $this->Sk_Admin_model->get_settings();
        $hasSecret = $password !== '' || $api_key !== ''
            || trim($existing['isms_password'] ?? '') !== ''
            || trim($existing['isms_api_key'] ?? '') !== '';
        if (!$hasSecret) {
            $this->session->set_flashdata('error', 'Enter either portal password or API key, then save credentials.');
            redirect('admin/settings?tab=sms');
        }

        $data = [
            'isms_username' => $username,
            'isms_enabled'  => $this->input->post('isms_enabled') ? '1' : '0',
        ];
        if ($password !== '') {
            $data['isms_password'] = $password;
        }
        if ($api_key !== '') {
            $data['isms_api_key'] = $api_key;
        }
        foreach (['isms_sender_id', 'isms_message', 'isms_country_code', 'isms_otp_interval', 'isms_test_otp', 'isms_test_phone'] as $field) {
            $val = $this->input->post($field, $field === 'isms_message' ? FALSE : TRUE);
            if ($val !== null && $val !== '') {
                $data[$field] = is_string($val) ? trim($val) : $val;
            }
        }

        $this->Sk_Admin_model->save_settings($data);
        $this->session->set_flashdata('success', 'iSMS credentials saved. Click "Test iSMS connection" to verify.');
        redirect('admin/settings?tab=sms');
    }
}
