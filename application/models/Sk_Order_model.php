<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Sk_Order_model extends CI_Model {

    public function ensure_order_source_schema(): void {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        if (!$this->db->field_exists('order_source', 'orders')) {
            $this->db->query(
                "ALTER TABLE `orders` ADD COLUMN `order_source` VARCHAR(16) NOT NULL DEFAULT 'unknown' AFTER `payment_method`"
            );
        }
    }

    public function create($data, $items, bool $reduceStock = true) {
        $this->ensure_finance_schema();
        if (!$this->db->field_exists('shipping_detail', 'orders')) {
            unset($data['shipping_detail']);
        }
        $data['created_at'] = date('Y-m-d H:i:s');
        // Temporary unique value until we have insert_id for G2D10001-style number.
        $data['order_number'] = 'TMP' . strtoupper(substr(md5(uniqid((string)mt_rand(), true)), 0, 12));
        $this->db->insert('orders', $data);
        $order_id = (int)$this->db->insert_id();
        if ($order_id < 1) {
            return 0;
        }

        $order_number = $this->format_order_number($order_id);
        $this->db->where('id', $order_id)->update('orders', ['order_number' => $order_number]);

        foreach ($items as $item) {
            $item['order_id'] = $order_id;
            $this->db->insert('order_items', $item);
            if ($reduceStock) {
                $this->load->model('Sk_Product_model');
                $this->Sk_Product_model->reduce_stock(
                    $item['product_id'],
                    $item['quantity'],
                    !empty($item['variant_id']) ? (int)$item['variant_id'] : null
                );
            }
        }
        return $order_id;
    }

    public function order_belongs_to_vendor(int $order_id, int $vendor_id): bool {
        if ($order_id < 1 || $vendor_id < 1) {
            return false;
        }
        $this->db->from('orders o')->where('o.id', $order_id);
        $this->_apply_vendor_scope($vendor_id, 'o');
        return (int)$this->db->count_all_results() > 0;
    }

    protected function _apply_vendor_scope(?int $vendor_id, string $alias = 'o'): void {
        $vid = (int)($vendor_id ?? 0);
        if ($vid < 1) {
            return;
        }
        $parts = [];
        if ($this->db->field_exists('vendor_id', 'orders')) {
            $parts[] = "{$alias}.vendor_id = {$vid}";
        }
        if ($this->db->table_exists('order_items')) {
            $oiCond = $this->db->field_exists('vendor_id', 'order_items') ? "oi.vendor_id = {$vid}" : '0=1';
            $pCond  = ($this->db->table_exists('products') && $this->db->field_exists('vendor_id', 'products'))
                ? " OR p.vendor_id = {$vid}"
                : '';
            $join   = ($pCond !== '') ? ' LEFT JOIN products p ON p.id = oi.product_id' : '';
            $parts[] = "EXISTS (SELECT 1 FROM order_items oi{$join} WHERE oi.order_id = {$alias}.id AND ({$oiCond}{$pCond}))";
        }
        if ($parts) {
            $this->db->where('(' . implode(' OR ', $parts) . ')', null, false);
        } else {
            $this->db->where('1=0', null, false);
        }
    }

    public function get_by_id($id, $user_id = null, ?int $vendor_id = null) {
        $this->db->where('o.id', (int)$id);
        if ($user_id) $this->db->where('o.user_id', (int)$user_id);
        if ($vendor_id && $vendor_id > 0) {
            $this->_apply_vendor_scope($vendor_id, 'o');
        }
        $order = $this->db->select('o.*, u.name as customer_name, u.email as customer_email')
                          ->from('orders o')
                          ->join('users u', 'u.id = o.user_id', 'left')
                          ->get()->row_array();
        if ($order) {
            $order['items'] = $this->get_items((int)$id, $vendor_id);
            $order['payment'] = $this->get_payment((int)$id);
        }
        return $order;
    }

    public function get_items($order_id, ?int $vendor_id = null) {
        $this->db->select('oi.*')->from('order_items oi')->where('oi.order_id', (int)$order_id);
        $vid = (int)($vendor_id ?? 0);
        if ($vid > 0) {
            if ($this->db->table_exists('products') && $this->db->field_exists('vendor_id', 'products')) {
                $this->db->join('products p', 'p.id = oi.product_id', 'left');
                if ($this->db->field_exists('vendor_id', 'order_items')) {
                    $this->db->where("(oi.vendor_id = {$vid} OR p.vendor_id = {$vid})", null, false);
                } else {
                    $this->db->where('p.vendor_id', $vid);
                }
            } elseif ($this->db->field_exists('vendor_id', 'order_items')) {
                $this->db->where('oi.vendor_id', $vid);
            }
        }
        return $this->db->get()->result_array();
    }

    public function get_payment($order_id) {
        return $this->db->where('order_id', $order_id)->order_by('id', 'DESC')->limit(1)->get('payments')->row_array();
    }

    public function get_payment_by_rzp_order_id($razorpay_order_id) {
        $razorpay_order_id = trim((string)$razorpay_order_id);
        if ($razorpay_order_id === '') {
            return null;
        }
        return $this->db->where('razorpay_order_id', $razorpay_order_id)
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get('payments')
            ->row_array();
    }

    public function get_user_orders($user_id, $limit = 10, $offset = 0) {
        return $this->db->where('user_id', $user_id)
                        ->where_not_in('status', ['abandoned', 'payment_attempt'])
                        ->order_by('created_at', 'DESC')
                        ->limit($limit, $offset)
                        ->get('orders')->result_array();
    }

    public function update_status($order_id, $status, ?int $vendor_id = null) {
        $order_id = (int)$order_id;
        if ($vendor_id && $vendor_id > 0 && !$this->order_belongs_to_vendor($order_id, $vendor_id)) {
            return;
        }
        $prev = $this->db->select('status')->where('id', $order_id)->get('orders')->row_array();
        $prevStatus = (string)($prev['status'] ?? '');

        $now = date('Y-m-d H:i:s');
        $data = [
            'status'            => $status,
            'status_updated_at' => $now,
        ];
        if ($status === 'confirmed') {
            $data['confirmed_at'] = $now;
        }
        if ($status === 'processing') {
            $data['processing_at'] = $now;
        }
        if ($status === 'shipped') {
            $data['shipped_at'] = $now;
        }
        if ($status === 'delivered') {
            $data['delivered_at'] = $now;
        }
        $this->db->where('id', $order_id)->update('orders', $data);

        // Cancel / return → put inventory back once (order confirmed had reduced stock)
        if (in_array($status, ['cancelled', 'returned'], true)
            && !in_array($prevStatus, ['cancelled', 'returned'], true)) {
            $this->restore_stock_for_order($order_id);
        }
    }

    public function get_by_tracking($tracking_number) {
        if ($tracking_number === '') {
            return null;
        }
        $order = $this->db->where('tracking_number', $tracking_number)
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get('orders')->row_array();
        if (!$order) {
            return null;
        }
        $order['items'] = $this->get_items($order['id']);
        return $order;
    }

    public function update_payment_status($order_id, $status) {
        $this->db->where('id', $order_id)->update('orders', ['payment_status' => $status]);
    }

    public function save_payment($data) {
        $data['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert('payments', $data);
        return $this->db->insert_id();
    }

    public function update_payment($razorpay_order_id, $data) {
        $this->db->where('razorpay_order_id', $razorpay_order_id)->update('payments', $data);
    }

    public function get_all_admin($limit, $offset, $filters = []) {
        $this->db->select('o.*, u.name as customer_name, u.email as customer_email')
                 ->from('orders o')
                 ->join('users u', 'u.id = o.user_id', 'left');
        $this->_apply_admin_filters($filters);
        $this->db->order_by('o.created_at', 'DESC')->limit($limit, $offset);
        return $this->db->get()->result_array();
    }

    public function count_admin($filters = []) {
        $this->db->from('orders o');
        $this->_apply_admin_filters($filters);
        return $this->db->count_all_results();
    }

    /**
     * Admin orders list filters.
     * tab=orders (default): all statuses except payment_attempt (shown as Abandoned).
     * tab=abandoned: only payment_attempt.
     */
    protected function _apply_admin_filters(array $filters): void {
        $tab = ($filters['tab'] ?? 'orders') === 'abandoned' ? 'abandoned' : 'orders';

        if ($tab === 'abandoned') {
            $this->db->where('o.status', 'payment_attempt');
        } else {
            // Main tab: never show abandoned / payment_attempt
            if (!empty($filters['status']) && $filters['status'] !== 'payment_attempt' && $filters['status'] !== 'abandoned') {
                $this->db->where('o.status', $filters['status']);
            } else {
                $this->db->where('o.status !=', 'payment_attempt');
            }
        }

        if (!empty($filters['payment_status'])) {
            $this->db->where('o.payment_status', $filters['payment_status']);
        }
        if (!empty($filters['order_source']) && in_array($filters['order_source'], ['web', 'app', 'unknown'], true)) {
            $this->db->where('o.order_source', $filters['order_source']);
        }
        if (!empty($filters['vendor_id']) && (int)$filters['vendor_id'] > 0) {
            $this->_apply_vendor_scope((int)$filters['vendor_id'], 'o');
        }
        if (!empty($filters['search'])) {
            $this->db->like('o.order_number', $filters['search']);
        }
    }

    /** Admin label for order status (payment_attempt → Abandoned). */
    public static function status_label(string $status): string {
        $map = [
            'payment_attempt' => 'Abandoned',
            'pending'         => 'Pending',
            'confirmed'       => 'Confirmed',
            'processing'      => 'Processing',
            'shipped'         => 'Shipped',
            'delivered'       => 'Delivered',
            'cancelled'       => 'Cancelled',
            'returned'        => 'Returned',
        ];
        return $map[$status] ?? ucfirst(str_replace('_', ' ', $status));
    }

    /** Admin label for checkout channel. */
    public static function source_label(?string $source): string {
        $map = [
            'web'     => 'Web',
            'app'     => 'App',
            'unknown' => 'Unknown',
        ];
        $key = strtolower(trim((string) $source));
        if ($key === '' || !isset($map[$key])) {
            return 'Unknown';
        }
        return $map[$key];
    }

    // Stats
    public function total_orders(?int $vendor_id = null) {
        $this->db->from('orders o');
        $this->_apply_vendor_scope($vendor_id, 'o');
        return $this->db->count_all_results();
    }
    public function pending_orders(?int $vendor_id = null) {
        $this->db->from('orders o')->where_in('o.status', ['pending', 'payment_attempt']);
        $this->_apply_vendor_scope($vendor_id, 'o');
        return $this->db->count_all_results();
    }
    public function total_revenue(?int $vendor_id = null) {
        $this->db->select_sum('o.total')->from('orders o')->where('o.payment_status', 'paid');
        $this->_apply_vendor_scope($vendor_id, 'o');
        $r = $this->db->get()->row();
        return $r->total ?? 0;
    }
    public function monthly_revenue(?int $vendor_id = null) {
        $this->db->select_sum('o.total')
            ->from('orders o')
            ->where('o.payment_status', 'paid')
            ->where('MONTH(o.created_at) = MONTH(NOW()) AND YEAR(o.created_at) = YEAR(NOW())', null, false);
        $this->_apply_vendor_scope($vendor_id, 'o');
        $r = $this->db->get()->row();
        return $r->total ?? 0;
    }
    public function revenue_by_day($days = 30, ?int $vendor_id = null) {
        $this->db
            ->select('DATE(o.created_at) as date, SUM(o.total) as revenue, COUNT(*) as orders', false)
            ->from('orders o')
            ->where('o.payment_status', 'paid')
            ->where('o.created_at >=', date('Y-m-d', strtotime("-{$days} days")));
        $this->_apply_vendor_scope($vendor_id, 'o');
        $q = $this->db->group_by('DATE(o.created_at)')
            ->order_by('date', 'ASC')
            ->get();
        $rows = ($q && is_object($q)) ? $q->result_array() : [];

        // Build a full date range so chart shows every day (zero for days with no orders)
        $map = [];
        $orders = [];
        foreach ($rows as $r) {
            $map[$r['date']] = (float) $r['revenue'];
            $orders[$r['date']] = (int) ($r['orders'] ?? 0);
        }

        $result = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-{$i} days"));
            $result[] = [
                'date' => date('d M', strtotime($d)),
                'revenue' => $map[$d] ?? 0,
                'orders' => $orders[$d] ?? 0,
            ];
        }
        return $result;
    }
    public function top_products($limit = 5, ?int $vendor_id = null) {
        $this->db->select('oi.product_id, MAX(oi.product_name) as product_name, SUM(oi.quantity) as qty_sold, SUM(oi.subtotal) as revenue', false)
            ->from('order_items oi')
            ->join('orders o', 'o.id = oi.order_id')
            ->join('products p', 'p.id = oi.product_id', 'left')
            ->where('o.payment_status', 'paid');
        $vid = (int)($vendor_id ?? 0);
        if ($vid > 0) {
            if ($this->db->field_exists('vendor_id', 'order_items') && $this->db->field_exists('vendor_id', 'products')) {
                $this->db->where("(oi.vendor_id = {$vid} OR p.vendor_id = {$vid})", null, false);
            } elseif ($this->db->field_exists('vendor_id', 'products')) {
                $this->db->where('p.vendor_id', $vid);
            } else {
                $this->_apply_vendor_scope($vid, 'o');
            }
        }
        $q = $this->db->group_by('oi.product_id')
            ->order_by('qty_sold', 'DESC')
            ->limit($limit)
            ->get();
        return ($q && is_object($q)) ? $q->result_array() : [];
    }

    /**
     * Orders that include a product (for inventory detail).
     * @return array{rows:array,total:int}
     */
    public function get_orders_for_product(int $productId, int $limit = 20, int $offset = 0): array {
        $productId = (int)$productId;
        $total = (int)$this->db->where('product_id', $productId)->count_all_results('order_items');

        $rows = $this->db->select('o.id, o.order_number, o.status, o.created_at, o.payment_status,
                oi.quantity, oi.variant_id, oi.variant_label, oi.price, oi.subtotal')
            ->from('order_items oi')
            ->join('orders o', 'o.id = oi.order_id')
            ->where('oi.product_id', $productId)
            ->order_by('o.created_at', 'DESC')
            ->limit($limit, $offset)
            ->get()->result_array();

        return ['rows' => $rows, 'total' => $total];
    }

    public function recent_orders($limit = 5, ?int $vendor_id = null) {
        $this->db->select('o.*, u.name as customer_name')
            ->from('orders o')
            ->join('users u', 'u.id = o.user_id', 'left');
        $this->_apply_vendor_scope($vendor_id, 'o');
        $q = $this->db->order_by('o.created_at', 'DESC')->limit($limit)->get();
        return ($q && is_object($q)) ? $q->result_array() : [];
    }

    /**
     * Storefront order number: G2D10001, G2D10002, …
     * (order id 1 → G2D10001)
     */
    private function format_order_number($order_id) {
        $id = max(1, (int)$order_id);
        return 'G2D' . (10000 + $id);
    }

    /**
     * True when the user has a qualifying order line for this product (paid, COD, or wallet).
     *
     * @return array{order_id:int,order_item_id:int}|null
     */
    public function user_purchased_product($user_id, $product_id) {
        $user_id = (int)$user_id;
        $product_id = (int)$product_id;
        if ($user_id <= 0 || $product_id <= 0) {
            return null;
        }

        $row = $this->db
            ->select('oi.id AS order_item_id, oi.order_id')
            ->from('order_items oi')
            ->join('orders o', 'o.id = oi.order_id')
            ->where('oi.product_id', $product_id)
            ->where('o.user_id', $user_id)
            ->where_not_in('o.status', ['cancelled', 'returned'])
            ->group_start()
                ->where('o.payment_status', 'paid')
                ->or_where('o.payment_method', 'cod')
            ->group_end()
            ->order_by('o.id', 'DESC')
            ->limit(1)
            ->get()
            ->row_array();

        if (!$row) {
            return null;
        }

        return [
            'order_id'      => (int)$row['order_id'],
            'order_item_id' => (int)$row['order_item_id'],
        ];
    }

    /**
     * Allow unpaid Razorpay checkout rows to use status=payment_attempt
     * (VARCHAR or ENUM extended at runtime).
     */
    public function ensure_payment_attempt_status(): void {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        $row = $this->db->query(
            "SELECT DATA_TYPE, COLUMN_TYPE FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'status'"
        )->row_array();
        if (!$row) {
            return;
        }
        $dataType = strtolower((string)($row['DATA_TYPE'] ?? ''));
        $colType  = (string)($row['COLUMN_TYPE'] ?? '');
        if ($dataType === 'enum') {
            if (stripos($colType, "'payment_attempt'") === false) {
                // Prefer VARCHAR so future statuses need no ALTER ENUM.
                $this->db->query(
                    "ALTER TABLE `orders` MODIFY COLUMN `status` VARCHAR(32) NOT NULL DEFAULT 'pending'"
                );
            }
            return;
        }
        if ($dataType === 'varchar' || $dataType === 'char') {
            $len = 32;
            if (preg_match('/\((\d+)\)/', $colType, $m)) {
                $len = (int)$m[1];
            }
            if ($len < 20) {
                $this->db->query(
                    "ALTER TABLE `orders` MODIFY COLUMN `status` VARCHAR(32) NOT NULL DEFAULT 'pending'"
                );
            }
        }
    }

    /** Statuses customers may cancel (before shipment). */
    public function customer_cancellable_statuses(): array {
        return ['payment_attempt', 'pending', 'confirmed', 'processing'];
    }

    public function can_customer_cancel(array $order): ?string {
        if (($order['status'] ?? '') === 'cancelled') {
            return null;
        }
        if (!in_array($order['status'] ?? '', $this->customer_cancellable_statuses(), true)) {
            return 'This order can no longer be cancelled.';
        }
        return null;
    }

    public function restore_stock_for_order(int $orderId): void {
        $this->ensure_stock_restored_schema();
        $order = $this->db->select('id, stock_restored_at')->where('id', $orderId)->get('orders')->row_array();
        if (!$order) {
            return;
        }
        // Already restored (cancel + return / double call) — do not add stock twice
        if (!empty($order['stock_restored_at'])) {
            return;
        }

        $this->load->model('Sk_Product_model');
        foreach ($this->get_items($orderId) as $item) {
            $qty = (int)($item['quantity'] ?? 0);
            if ($qty <= 0) {
                continue;
            }
            $this->Sk_Product_model->restore_stock(
                (int)$item['product_id'],
                $qty,
                !empty($item['variant_id']) ? (int)$item['variant_id'] : null
            );
        }
        $this->db->where('id', $orderId)->update('orders', [
            'stock_restored_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /** Invoice void and Razorpay refund columns on orders. */
    public function ensure_finance_schema(): void {
        static $done = false;
        if ($done || !$this->db->table_exists('orders')) {
            return;
        }
        $done = true;
        $cols = [
            'invoice_status'    => "VARCHAR(20) NOT NULL DEFAULT 'active'",
            'invoice_voided_at' => 'DATETIME NULL DEFAULT NULL',
            'refund_id'         => 'VARCHAR(64) NULL DEFAULT NULL',
            'refund_status'     => 'VARCHAR(20) NULL DEFAULT NULL',
            'refund_amount'     => 'DECIMAL(12,2) NULL DEFAULT NULL',
            'shipping_detail'   => 'VARCHAR(255) NULL DEFAULT NULL',
            'payment_link'      => 'VARCHAR(500) NULL DEFAULT NULL',
        ];
        foreach ($cols as $col => $def) {
            if ($this->db->field_exists($col, 'orders')) {
                continue;
            }
            try {
                $this->db->query("ALTER TABLE `orders` ADD COLUMN `{$col}` {$def}");
            } catch (Throwable $e) {
                log_message('error', 'orders finance schema: ' . $e->getMessage());
            }
        }
    }

    /**
     * Mark the tax invoice void. An unpaid payment invoice becomes inactive.
     *
     * @return array{ok:bool,message:string}
     */
    public function void_invoice(int $orderId, bool $deactivateUnpaid = true, ?int $vendorId = null): array {
        $this->ensure_finance_schema();
        $order = $this->get_by_id($orderId, null, $vendorId);
        if (!$order) {
            return ['ok' => false, 'message' => 'Order not found.'];
        }
        if (strtolower((string)($order['invoice_status'] ?? 'active')) === 'void') {
            return ['ok' => true, 'message' => 'Invoice is already void and inactive.'];
        }
        $upd = [
            'invoice_status'    => 'void',
            'invoice_voided_at' => date('Y-m-d H:i:s'),
        ];
        $payment = strtolower((string)($order['payment_status'] ?? 'pending'));
        if ($deactivateUnpaid && in_array($payment, ['pending', ''], true)) {
            $upd['payment_status'] = 'failed';
        }
        $this->db->where('id', $orderId)->update('orders', $upd);
        $msg = 'Invoice is void and inactive.';
        if (($upd['payment_status'] ?? '') === 'failed') {
            $msg = 'Invoice is void. The unpaid payment invoice is inactive.';
        } elseif ($payment === 'paid') {
            $msg = 'Invoice is void. Initiate the Razorpay refund to return the payment.';
        }
        return ['ok' => true, 'message' => $msg];
    }

    /**
     * Start a Razorpay refund and void the invoice so it cannot be paid again.
     *
     * @return array{ok:bool,message:string}
     */
    public function initiate_refund(int $orderId, array $settings = [], string $reason = 'Refund initiated', ?int $vendorId = null): array {
        $this->ensure_finance_schema();
        $this->load->helper(['sk_currency', 'sk_razorpay']);
        $order = $this->get_by_id($orderId, null, $vendorId);
        if (!$order) {
            return ['ok' => false, 'message' => 'Order not found.'];
        }
        $refundStatus = strtolower((string)($order['refund_status'] ?? ''));
        if (trim((string)($order['refund_id'] ?? '')) !== '' && in_array($refundStatus, ['initiated', 'completed'], true)) {
            return ['ok' => true, 'message' => 'Razorpay refund is already ' . $refundStatus . '.'];
        }
        if (strtolower((string)($order['payment_method'] ?? '')) !== 'razorpay') {
            return ['ok' => false, 'message' => 'This order was not paid with Razorpay.'];
        }
        if (strtolower((string)($order['payment_status'] ?? '')) !== 'paid') {
            return ['ok' => false, 'message' => 'Only a paid Razorpay order can be refunded.'];
        }
        $payment = $order['payment'] ?? $this->get_payment($orderId);
        $paymentId = trim((string)($payment['razorpay_payment_id'] ?? ''));
        if ($paymentId === '') {
            return ['ok' => false, 'message' => 'Payment record missing. The refund cannot be started.'];
        }
        // Refund with this shop's Razorpay keys (tenant), not platform-only.
        $payCfg = function_exists('sk_razorpay_settings_for_order')
            ? sk_razorpay_settings_for_order($order, $settings ?: null)
            : $settings;
        $amount = round(max(0, (float)($order['total'] ?? 0)), 2);
        $refund = $this->_razorpay_refund($paymentId, $amount, $payCfg, $reason);
        if (empty($refund['ok'])) {
            $this->db->where('id', $orderId)->update('orders', [
                'refund_status' => 'failed',
                'refund_amount' => $amount,
            ]);
            return ['ok' => false, 'message' => $refund['message'] ?: 'Razorpay refund failed.'];
        }
        $this->db->where('id', $orderId)->update('orders', [
            'refund_id'     => $refund['refund_id'] ?? null,
            'refund_status' => $refund['refund_status'] ?? 'initiated',
            'refund_amount' => $amount,
            'payment_status'=> 'refunded',
        ]);
        $this->void_invoice($orderId, false);
        $fresh = $this->get_by_id($orderId);
        if ($fresh) {
            $CI =& get_instance();
            $CI->load->helper('sk_whatsapp');
            sk_whatsapp_notify_refund($fresh, $settings);
        }
        $state = ($refund['refund_status'] ?? '') === 'completed' ? 'completed' : 'initiated';
        return ['ok' => true, 'message' => 'Razorpay refund ' . $state . '. Invoice is void and inactive.'];
    }

    /** One-time stock return flag so cancel/return never double-adds inventory. */
    public function ensure_stock_restored_schema(): void {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        if (!$this->db->field_exists('stock_restored_at', 'orders')) {
            $this->db->query('ALTER TABLE `orders` ADD COLUMN `stock_restored_at` DATETIME NULL DEFAULT NULL');
        }
    }

    /**
     * Cancel order with wallet / Razorpay refunds and stock restore.
     *
     * @return array{ok: bool, message: string}
     */
    public function cancel_order(int $orderId, ?int $userId = null, array $settings = [], bool $adminForce = false, ?int $vendorId = null): array {
        $order = $this->get_by_id($orderId, $userId, $vendorId);
        if (!$order) {
            return ['ok' => false, 'message' => 'Order not found.'];
        }
        if (($order['status'] ?? '') === 'cancelled') {
            return ['ok' => true, 'message' => 'Order already cancelled.'];
        }

        if (!$adminForce) {
            $block = $this->can_customer_cancel($order);
            if ($block) {
                return ['ok' => false, 'message' => $block];
            }
        } elseif (in_array($order['status'] ?? '', ['delivered', 'returned'], true)) {
            return ['ok' => false, 'message' => 'Delivered or returned orders cannot be cancelled.'];
        }

        $onlineRefund = 0.0;
        $payment = $order['payment'] ?? $this->get_payment($orderId);
        $wasPaid = ($order['payment_status'] ?? '') === 'paid';
        if ($wasPaid && ($order['payment_method'] ?? '') === 'razorpay') {
            $onlineRefund = round(max(0, (float)$order['total']), 2);
        }

        if ($onlineRefund > 0) {
            $paymentId = $payment['razorpay_payment_id'] ?? '';
            if (!$paymentId) {
                return ['ok' => false, 'message' => 'Payment record missing. Contact support to cancel this order.'];
            }
            $refund = $this->initiate_refund($orderId, $settings, $adminForce ? 'Order cancelled by shop' : 'Order cancelled by customer');
            if (!$refund['ok']) {
                return $refund;
            }
        } else {
            $this->void_invoice($orderId, true);
        }

        $this->restore_stock_for_order($orderId);

        $newPaymentStatus = $wasPaid ? 'refunded' : 'failed';
        $this->update_status($orderId, 'cancelled');
        // update_status also tries restore; stock_restored_at prevents double add
        $this->update_payment_status($orderId, $newPaymentStatus);

        $msg = 'Order cancelled. Invoice is void and inactive.';
        if ($wasPaid) {
            $msg = 'Order cancelled. Invoice is void and the Razorpay refund is initiated.';
        }

        return ['ok' => true, 'message' => $msg];
    }

    /** @return array{ok: bool, message: string, refund_id?: string, refund_status?: string} */
    protected function _razorpay_refund(string $paymentId, float $amountRm, array $settings, string $reason = 'Order cancelled'): array {
        if ($amountRm <= 0) {
            return ['ok' => true, 'message' => ''];
        }
        $keyId     = $settings['razorpay_key_id'] ?? config_item('razorpay_key_id');
        $keySecret = $settings['razorpay_key_secret'] ?? config_item('razorpay_key_secret');
        if (!$keyId || !$keySecret) {
            return ['ok' => false, 'message' => 'Payment gateway not configured for refund.'];
        }

        $currency = strtoupper(sk_currency_code($settings));
        $payload = json_encode([
            'amount'   => (int)round($amountRm * 100),
            'currency' => $currency,
            'notes'    => ['reason' => substr($reason, 0, 180)],
        ]);

        $ch = curl_init('https://api.razorpay.com/v1/payments/' . rawurlencode($paymentId) . '/refund');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_USERPWD        => $keyId . ':' . $keySecret,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 30,
        ]);
        $response = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $body = json_decode($response ?: '', true);
        if ($httpCode >= 200 && $httpCode < 300 && !empty($body['id'])) {
            $remote = strtolower((string)($body['status'] ?? 'pending'));
            return [
                'ok'            => true,
                'message'       => '',
                'refund_id'     => (string)$body['id'],
                'refund_status' => $remote === 'processed' ? 'completed' : 'initiated',
            ];
        }

        $err = is_array($body) ? ($body['error']['description'] ?? $body['error']['reason'] ?? '') : '';
        log_message('error', 'Razorpay refund failed for payment ' . $paymentId . ': ' . $response);
        return ['ok' => false, 'message' => $err ?: 'Online payment refund failed. Please contact support.'];
    }
}
