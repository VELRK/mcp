<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Sk_Base extends CI_Controller {

    protected $admin;
    /** @var Sk_Vendor_context */
    protected $vendor_context;
    /** @var Sk_Activity_log */
    protected $activity_log;

    public function __construct() {
        parent::__construct();
        $this->load->database();
        $this->load->model(['Sk_Admin_model', 'Sk_Product_model', 'Sk_Order_model', 'Sk_User_model', 'Sk_Promo_model', 'Sk_Vendor_model']);
        $this->load->library(['session', 'form_validation', 'upload', 'pagination', 'Sk_Activity_log', 'Sk_Vendor_context']);
        $this->load->helper(['url', 'form', 'text', 'date']);

        $this->vendor_context = $this->sk_vendor_context;
        $this->activity_log   = $this->sk_activity_log;

        // Meta OAuth redirect must accept Facebook's GET with ?code=&state= even if
        // the admin cookie briefly drops; callback validates state itself.
        $cls = get_class($this);
        $method = strtolower((string)($this->router->method ?? ''));
        $publicAdmin = ($cls === 'Login' || $cls === 'Vendor_login'
            || ($cls === 'Meta' && $method === 'callback'));
        if (!$publicAdmin) {
            $this->_require_admin();
        } elseif ($cls === 'Meta' && $method === 'callback') {
            // Soft-load admin if session still present (for provision approval notes).
            $admin_id = $this->session->userdata('sk_admin_id');
            if ($admin_id) {
                $this->admin = $this->Sk_Admin_model->get_by_id($admin_id) ?: null;
            }
        }
    }

    protected function _require_admin() {
        if ($this->session->userdata('sk_vendor_login')) {
            $vid = (int)$this->session->userdata('sk_vendor_id');
            if (!$vid) {
                $this->_deny_admin('admin/vendor/login');
            }
            $vendor = $this->Sk_Vendor_model->get_by_id($vid, false);
            if (!$vendor || $vendor['status'] !== 'approved') {
                $this->session->unset_userdata(['sk_vendor_login', 'sk_vendor_id', 'sk_vendor_name', 'sk_vendor_email']);
                $this->_deny_admin('admin/vendor/login');
            }
            $shopName = $this->_vendor_shop_display_name($vid);
            $this->admin = [
                'id'         => 0,
                'name'       => $shopName,
                'shop_name'  => $shopName,
                'owner_name' => $vendor['owner_name'],
                'email'      => $vendor['email'],
                'role'       => 'vendor',
            ];
            return;
        }

        $admin_id = $this->session->userdata('sk_admin_id');
        if (!$admin_id) {
            $this->_deny_admin('admin/login');
        }
        $this->admin = $this->Sk_Admin_model->get_by_id($admin_id);
        if (!$this->admin) {
            $this->session->sess_destroy();
            $this->_deny_admin('admin/login');
        }
    }

    /** Redirect for normal pages; JSON 401 for AJAX so jQuery does not show a fake "Network error". */
    protected function _deny_admin(string $loginPath) {
        if ($this->_is_ajax_request()) {
            $this->json([
                'success' => false,
                'message' => 'Session expired. Please log in again.',
                'login'   => site_url($loginPath),
            ], 401);
        }
        redirect($loginPath);
    }

    protected function _is_ajax_request(): bool {
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            return true;
        }
        // jQuery $.post / fetch Accept header often used for admin JSON APIs
        $accept = (string)($_SERVER['HTTP_ACCEPT'] ?? '');
        if (stripos($accept, 'application/json') !== false) {
            return true;
        }
        return false;
    }

    /** Shop/store name for vendor UI; falls back to site name from settings. */
    protected function _vendor_shop_display_name(int $vendor_id): string {
        $store = $this->db->select('store_name')->where('vendor_id', $vendor_id)->get('vendor_stores')->row_array();
        $name = trim((string)($store['store_name'] ?? ''));
        if ($name !== '' && strcasecmp($name, 'Default Store') !== 0) {
            return $name;
        }
        if (!isset($this->Sk_Admin_model)) {
            $this->load->model('Sk_Admin_model');
        }
        $settings = $this->Sk_Admin_model->get_settings();
        $site = trim((string)($settings['company_legal_name'] ?? $settings['site_name'] ?? ''));
        if ($site !== '') {
            return $site;
        }
        $vendorQuery = $this->db->select('business_name, owner_name')->where('id', $vendor_id)->get('vendors');
        $vendor = $vendorQuery ? (array)$vendorQuery->row_array() : [];
        $biz = trim((string)($vendor['business_name'] ?? $vendor['owner_name'] ?? ''));
        return $biz !== '' ? $biz : 'Store';
    }

    protected function is_super_admin(): bool {
        return $this->vendor_context->is_super_admin();
    }

    protected function current_vendor_id(): ?int {
        return $this->vendor_context->vendor_id();
    }

    /** Vendor ID for writes: scoped vendor or super-admin selection. */
    protected function resolve_vendor_id_for_write(?int $posted = null): ?int {
        if ($this->current_vendor_id()) {
            return $this->current_vendor_id();
        }
        if ($posted) return (int)$posted;
        return null;
    }

    /**
     * Scoped vendor ID for the logged-in user (0 when platform super-admin is not impersonating).
     */
    protected function scoped_vendor_id(): int {
        return (int)($this->current_vendor_id() ?? 0);
    }

    /**
     * Enforce strict tenant ownership on any single-record fetch before view/update/delete.
     */
    protected function assert_vendor_record(?array $row, string $field = 'vendor_id', int $status = 403): void {
        if (!$row) {
            show_404();
        }
        $vid = $this->scoped_vendor_id();
        if ($vid < 1) {
            return;
        }
        $rowVendor = (int)($row[$field] ?? 0);
        if ($rowVendor !== $vid) {
            show_error('Access denied: this record does not belong to your tenant.', $status);
        }
    }

    /**
     * Check role-based access for Flow Campaigns & Responses (Super Admin, Vendor Admin, or permitted Staff role).
     */
    protected function has_flow_permission(string $slug): bool {
        if ($this->is_super_admin()) {
            return true;
        }
        $role = strtolower(trim((string)($this->admin['role'] ?? $this->session->userdata('sk_admin_role') ?? '')));
        if ($this->session->userdata('sk_vendor_login') || in_array($role, ['vendor', 'vendor_admin'], true)) {
            return true;
        }
        if ($role === 'admin' || $role === 'superadmin') {
            return true;
        }
        $roleId = (int)($this->admin['role_id'] ?? 0);
        if ($roleId > 0) {
            $this->load->model('Sk_Role_model');
            return $this->Sk_Role_model->role_has_permission($roleId, $slug);
        }
        return false;
    }

    protected function require_flow_permission(string $slug, bool $asJson = false): void {
        if ($this->has_flow_permission($slug)) {
            return;
        }
        if ($asJson || $this->_is_ajax_request()) {
            $this->json(['success' => false, 'ok' => false, 'message' => 'Access denied: missing permission (' . $slug . ').'], 403);
            exit;
        }
        show_error('Access denied: your role does not have permission (' . htmlspecialchars($slug) . ').', 403);
    }

    protected function assert_product_vendor_access(?array $product): void {
        if (!$product) show_404();
        $vid = $this->scoped_vendor_id();
        if ($vid < 1) {
            return;
        }
        $productVendor = (int)($product['vendor_id'] ?? 0);
        if ($productVendor !== $vid) {
            show_error(
                'Access denied: this product belongs to another vendor (product vendor_id='
                . $productVendor . ', your vendor_id=' . $vid . ').',
                403
            );
        }
    }

    protected function render($view, $data = []) {
        $data['admin']           = $this->admin;
        $data['settings']        = $this->Sk_Admin_model->get_settings();
        $data['vendor_context']  = $this->vendor_context;
        $data['vendor_logged_in']= (bool)$this->session->userdata('sk_vendor_login');
        $data['impersonating']   = (bool)$this->session->userdata('sk_vendor_id')
            && (bool)$this->session->userdata('sk_admin_id')
            && !$data['vendor_logged_in'];
        $this->load->helper(['sk_whatsapp_cloud', 'sk_whatsapp_mcp']);
        $data['sidebar_wa'] = function_exists('sk_wa_sidebar_stats') ? sk_wa_sidebar_stats() : [
            'sent_today' => 0, 'sent_total' => 0, 'unread' => 0,
            'mcp_enabled' => false, 'mcp_open' => false, 'mcp_label' => 'Closed',
        ];
        $this->load->view('admin/layout/header', $data);
        $this->load->view('admin/layout/sidebar', $data);
        $this->load->view('admin/' . $view, $data);
        $this->load->view('admin/layout/footer', $data);
    }

    protected function json($data, $status = 200) {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        if (is_array($data) && !array_key_exists('csrf_hash', $data) && isset($this->security)) {
            $data['csrf_hash'] = $this->security->get_csrf_hash();
            $data['csrf_token_name'] = $this->security->get_csrf_token_name();
        }
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        if (isset($this->security) && is_array($data) && !empty($data['csrf_hash'])) {
            header('X-CSRF-TOKEN: ' . $data['csrf_hash']);
        }
        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
            $flags |= JSON_INVALID_UTF8_SUBSTITUTE;
        }
        $encoded = json_encode($data, $flags);
        if ($encoded === false) {
            $encoded = json_encode([
                'success' => false,
                'message' => 'Failed to encode JSON response.',
            ]);
        }
        echo $encoded;
        exit;
    }

    protected function upload_file($field, $dir = 'products', $allowedTypes = null) {
        if (empty($_FILES[$field]['name'])) {
            return null;
        }
        $allowedTypes = $allowedTypes ?: 'jpg|jpeg|png|gif|webp';
        $jpegPngOnly = $allowedTypes === 'jpg|jpeg|png';
        if ((int)($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $code = (int)$_FILES[$field]['error'];
            $msg = 'Image upload failed.';
            if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
                $msg = $jpegPngOnly
                    ? 'Image is too large. Use a JPEG or PNG under 8MB.'
                    : 'Image is too large. Use JPG, PNG, GIF or WebP under 8MB.';
            } elseif ($code === UPLOAD_ERR_PARTIAL) {
                $msg = 'Image upload was incomplete. Please try again.';
            }
            $this->session->set_flashdata('error', $msg);
            return null;
        }
        if ($jpegPngOnly && !$this->is_jpeg_or_png_upload($_FILES[$field]['tmp_name'] ?? '')) {
            $this->session->set_flashdata('error', 'Use a JPEG or PNG image. Other formats are not accepted.');
            return null;
        }

        $path = FCPATH . 'assets/uploads/' . $dir . '/';
        if (!is_dir($path)) mkdir($path, 0755, true);

        $config = [
            'upload_path'   => $path,
            'allowed_types' => $allowedTypes,
            'max_size'      => 8192,
            'file_name'     => uniqid($dir . '_'),
        ];
        $this->load->library('upload', $config);
        $this->upload->initialize($config);

        if ($this->upload->do_upload($field)) {
            return 'assets/uploads/' . $dir . '/' . $this->upload->data('file_name');
        }
        $err = strip_tags((string)$this->upload->display_errors('', ''));
        $fallback = $jpegPngOnly
            ? 'Image upload failed. Use a JPEG or PNG under 8MB.'
            : 'Image upload failed. Use JPG, PNG, GIF or WebP under 8MB.';
        $this->session->set_flashdata(
            'error',
            $err !== '' ? $err : $fallback
        );
        return null;
    }

    /** True when the uploaded file is a real JPEG or PNG. */
    protected function is_jpeg_or_png_upload($tmp): bool {
        if (!is_string($tmp) || $tmp === '' || !is_uploaded_file($tmp)) {
            return false;
        }
        $info = @getimagesize($tmp);
        $type = (int)($info[2] ?? 0);
        return in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG], true);
    }
}
