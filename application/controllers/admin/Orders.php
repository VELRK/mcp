<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'controllers/admin/Sk_Base.php';

class Orders extends Sk_Base {

    public function __construct() {
        parent::__construct();
        $this->load->helper('sk_invoice');
        sk_invoice_ensure_vendor_schema();
        $this->Sk_Order_model->ensure_finance_schema();
    }

    public function index() {
        $this->Sk_Order_model->ensure_order_source_schema();
        $page   = max(1, (int)$this->input->get('page'));
        $reqLim = (int)$this->input->get('per_page');
        $limit  = in_array($reqLim, [10, 15, 25, 50], true) ? $reqLim : 15;
        $offset = ($page - 1) * $limit;
        $tab    = $this->input->get('tab', TRUE);
        if ($tab !== 'abandoned') {
            $tab = 'orders';
        }
        $statusFilter = $this->input->get('status', TRUE);
        // Abandoned lives on its own tab — ignore payment_attempt filter on main tab
        if ($tab === 'orders' && in_array($statusFilter, ['payment_attempt', 'abandoned'], true)) {
            $statusFilter = '';
        }
        $sourceFilter = strtolower(trim((string) $this->input->get('order_source', TRUE)));
        if (!in_array($sourceFilter, ['web', 'app', 'unknown'], true)) {
            $sourceFilter = '';
        }
        $scopedVid = $this->scoped_vendor_id();
        $vendorFilter = $scopedVid > 0 ? $scopedVid : ((int)$this->input->get('vendor_id') ?: null);
        $filters = [
            'tab'            => $tab,
            'status'         => $statusFilter,
            'payment_status' => $this->input->get('payment_status', TRUE),
            'order_source'   => $sourceFilter,
            'search'         => $this->input->get('search', TRUE),
            'vendor_id'      => $vendorFilter,
        ];

        $data['title']   = 'Orders - Talk AI Pilot Admin';
        $data['orders']  = $this->Sk_Order_model->get_all_admin($limit, $offset, $filters);
        $data['total']   = $this->Sk_Order_model->count_admin($filters);
        $data['page']    = $page;
        $data['limit']   = $limit;
        $data['filters'] = $filters;
        $data['tab']     = $tab;
        // Counts for tab badges (search/payment filters apply; status tab is fixed)
        $baseCounts = [
            'payment_status' => $filters['payment_status'],
            'order_source'   => $filters['order_source'],
            'search'         => $filters['search'],
            'vendor_id'      => $vendorFilter,
        ];
        $data['count_orders'] = $this->Sk_Order_model->count_admin($baseCounts + ['tab' => 'orders']);
        $data['count_abandoned'] = $this->Sk_Order_model->count_admin($baseCounts + ['tab' => 'abandoned']);
        $this->render('orders/list', $data);
    }

    public function view($id) {
        $this->Sk_Order_model->ensure_order_source_schema();
        $vid = $this->scoped_vendor_id();
        $data['title'] = 'Order Detail';
        $data['order'] = $this->Sk_Order_model->get_by_id((int)$id, null, $vid > 0 ? $vid : null);
        if (!$data['order']) show_404();

        $this->render('orders/view', $data);
    }

    public function update_status($id) {
        $this->Sk_Order_model->ensure_payment_attempt_status();
        $vid = $this->scoped_vendor_id();
        $allowed = ['payment_attempt','pending','confirmed','processing','shipped','delivered','cancelled','returned'];
        $status  = $this->input->post('status', TRUE);
        if (!in_array($status, $allowed)) return $this->json(['success' => false, 'message' => 'Invalid status.']);

        $tracking = $this->input->post('tracking_number', TRUE);
        $orderBefore = $this->Sk_Order_model->get_by_id((int)$id, null, $vid > 0 ? $vid : null);
        if (!$orderBefore) {
            return $this->json(['success' => false, 'message' => 'Order not found.'], 404);
        }

        if ($status === 'cancelled') {
            if ($orderBefore['status'] !== 'cancelled') {
                $settings = $this->Sk_Admin_model->get_settings();
                $result = $this->Sk_Order_model->cancel_order((int)$id, null, $settings, true, $vid > 0 ? $vid : null);
                if (!$result['ok']) {
                    return $this->json(['success' => false, 'message' => $result['message']]);
                }
            }
            $order = $this->Sk_Order_model->get_by_id((int)$id, null, $vid > 0 ? $vid : null);
            if ($order) {
                $this->load->helper(['sk_mailer', 'sk_whatsapp']);
                $settings = $this->Sk_Admin_model->get_settings();
                if ($tracking) {
                    $order['tracking_number'] = $tracking;
                }
                sk_mail_order_status($order, $status, $settings);
                sk_whatsapp_notify_order_status($order, $status, $settings);
            }
            return $this->json(['success' => true, 'message' => 'Order cancelled.']);
        }

        $this->Sk_Order_model->update_status((int)$id, $status, $vid > 0 ? $vid : null);
        if ($tracking) {
            $this->db->where('id', (int)$id)->update('orders', ['tracking_number' => $tracking]);
        }
        $order = $this->Sk_Order_model->get_by_id((int)$id, null, $vid > 0 ? $vid : null);
        if ($order) {
            $this->load->helper(['sk_mailer', 'sk_whatsapp']);
            $settings = $this->Sk_Admin_model->get_settings();
            if ($tracking) $order['tracking_number'] = $tracking;
            sk_mail_order_status($order, $status, $settings);
            sk_whatsapp_notify_order_status($order, $status, $settings);
        }
        $this->json(['success' => true, 'message' => 'Order status updated.']);
    }

    public function invoice($id) {
        $vid = $this->scoped_vendor_id();
        $order = $this->Sk_Order_model->get_by_id((int)$id, null, $vid > 0 ? $vid : null);
        if (!$order) show_404();
        $settings = $this->Sk_Admin_model->get_settings();
        $invoice = sk_invoice_build($order, $settings);
        echo sk_invoice_render_html($invoice, false);
    }

    public function send_invoice($id) {
        $vid = $this->scoped_vendor_id();
        $order = $this->Sk_Order_model->get_by_id((int)$id, null, $vid > 0 ? $vid : null);
        if (!$order) {
            return $this->json(['success' => false, 'message' => 'Order not found.'], 404);
        }
        $settings = $this->Sk_Admin_model->get_settings();
        $this->load->helper('sk_mailer');
        if (strtolower((string)($order['invoice_status'] ?? 'active')) === 'void') {
            return $this->json(['success' => false, 'message' => 'This invoice is void and inactive.']);
        }
        $sent = sk_mail_order_invoice($order, $settings);
        if ($sent) {
            return $this->json(['success' => true, 'message' => 'Tax invoice emailed to ' . ($order['customer_email'] ?? 'customer') . '.']);
        }
        return $this->json(['success' => false, 'message' => 'Could not send invoice. Check SMTP settings and customer email.']);
    }

    public function void_invoice($id) {
        $vid = $this->scoped_vendor_id();
        $order = $this->Sk_Order_model->get_by_id((int)$id, null, $vid > 0 ? $vid : null);
        if (!$order) {
            return $this->json(['success' => false, 'message' => 'Order not found.'], 404);
        }
        $result = $this->Sk_Order_model->void_invoice((int)$id, true, $vid > 0 ? $vid : null);
        return $this->json(['success' => !empty($result['ok']), 'message' => $result['message']]);
    }

    public function initiate_refund($id) {
        $vid = $this->scoped_vendor_id();
        $order = $this->Sk_Order_model->get_by_id((int)$id, null, $vid > 0 ? $vid : null);
        if (!$order) {
            return $this->json(['success' => false, 'message' => 'Order not found.'], 404);
        }
        $settings = $this->Sk_Admin_model->get_settings();
        $result = $this->Sk_Order_model->initiate_refund((int)$id, $settings, 'Refund initiated by shop', $vid > 0 ? $vid : null);
        return $this->json(['success' => !empty($result['ok']), 'message' => $result['message']]);
    }
}
