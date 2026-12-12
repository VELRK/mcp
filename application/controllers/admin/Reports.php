<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'controllers/admin/Sk_Base.php';

class Reports extends Sk_Base {

    private function _sanitize_date($val, string $fallback): string {
        $s = trim((string)$val);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) ? $s : $fallback;
    }

    private function _vendor_id(): int {
        return $this->scoped_vendor_id();
    }

    private function _scope_orders_alias(string $alias = 'o', ?int $vendorId = null): void {
        $vid = $vendorId !== null ? (int)$vendorId : $this->_vendor_id();
        if ($vid < 1) {
            return;
        }
        $parts = [];
        if ($this->db->field_exists('vendor_id', 'orders')) {
            $parts[] = "{$alias}.vendor_id = {$vid}";
        }
        if ($this->db->table_exists('order_items')) {
            $oiCond = $this->db->field_exists('vendor_id', 'order_items')
                ? "oi.vendor_id = {$vid}"
                : '0=1';
            $pCond = ($this->db->table_exists('products') && $this->db->field_exists('vendor_id', 'products'))
                ? " OR p.vendor_id = {$vid}"
                : '';
            $join = ($pCond !== '') ? ' LEFT JOIN products p ON p.id = oi.product_id' : '';
            $parts[] = "EXISTS (SELECT 1 FROM order_items oi{$join} WHERE oi.order_id = {$alias}.id AND ({$oiCond}{$pCond}))";
        }
        if ($parts) {
            $this->db->where('(' . implode(' OR ', $parts) . ')', null, false);
        } else {
            $this->db->where('1=0', null, false);
        }
    }

    public function index() {
        $from = $this->_sanitize_date($this->input->get('from'), date('Y-m-01'));
        $to   = $this->_sanitize_date($this->input->get('to'), date('Y-m-d'));
        $vid  = $this->_vendor_id();

        $data['title']        = 'Reports - Talk AI Pilot Admin';
        $data['from']         = $from;
        $data['to']           = $to;
        $data['revenue']      = $this->_revenue_in_range($from, $to, $vid);
        $data['order_count']  = $this->_order_count_in_range($from, $to, $vid);
        $data['top_products'] = $this->_top_products_in_range($from, $to, 10, $vid);
        $data['by_status']    = $this->_orders_by_status($from, $to, $vid);
        $data['by_payment']   = $this->_orders_by_payment($from, $to, $vid);
        $data['by_day']       = $this->_revenue_by_day($from, $to, $vid);
        $this->render('reports/index', $data);
    }

    public function export() {
        $from = $this->_sanitize_date($this->input->get('from'), date('Y-m-01'));
        $to   = $this->_sanitize_date($this->input->get('to'), date('Y-m-d'));
        $vid  = $this->_vendor_id();

        $this->db->select('o.order_number, u.name as customer, o.total, o.status, o.payment_status, o.created_at')
            ->from('orders o')
            ->join('users u', 'u.id = o.user_id', 'left')
            ->where('o.created_at >=', $from . ' 00:00:00')
            ->where('o.created_at <=', $to . ' 23:59:59');
        $this->_scope_orders_alias('o', $vid);
        $orders = $this->db->order_by('o.created_at', 'DESC')->get()->result_array();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="orders_' . $from . '_to_' . $to . '.csv"');
        header('Pragma: no-cache');
        header('Expires: 0');
        $out = fopen('php://output', 'w');
        // UTF-8 BOM for Excel
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Order #', 'Customer', 'Total', 'Status', 'Payment', 'Date']);
        foreach ($orders as $o) {
            fputcsv($out, [$o['order_number'], $o['customer'], $o['total'], $o['status'], $o['payment_status'], $o['created_at']]);
        }
        fclose($out);
        exit;
    }

    private function _revenue_in_range(string $from, string $to, int $vid) {
        $this->db->select_sum('o.total')
            ->from('orders o')
            ->where('o.created_at >=', $from . ' 00:00:00')
            ->where('o.created_at <=', $to . ' 23:59:59')
            ->where('o.payment_status', 'paid');
        $this->_scope_orders_alias('o', $vid);
        $r = $this->db->get()->row();
        return $r->total ?? 0;
    }

    private function _order_count_in_range(string $from, string $to, int $vid) {
        $this->db->from('orders o')
            ->where('o.created_at >=', $from . ' 00:00:00')
            ->where('o.created_at <=', $to . ' 23:59:59');
        $this->_scope_orders_alias('o', $vid);
        return $this->db->count_all_results();
    }

    private function _top_products_in_range(string $from, string $to, int $limit = 10, int $vid = 0) {
        $this->db->select('MAX(oi.product_name) AS product_name, SUM(oi.quantity) AS qty_sold, SUM(oi.subtotal) AS revenue', false)
            ->from('order_items oi')
            ->join('orders o', 'o.id = oi.order_id')
            ->join('products p', 'p.id = oi.product_id', 'left')
            ->where('o.created_at >=', $from . ' 00:00:00')
            ->where('o.created_at <=', $to . ' 23:59:59')
            ->where('o.payment_status', 'paid');
        if ($vid > 0) {
            if ($this->db->field_exists('vendor_id', 'order_items') && $this->db->field_exists('vendor_id', 'products')) {
                $this->db->where("(oi.vendor_id = {$vid} OR p.vendor_id = {$vid})", null, false);
            } elseif ($this->db->field_exists('vendor_id', 'products')) {
                $this->db->where('p.vendor_id', $vid);
            } else {
                $this->_scope_orders_alias('o', $vid);
            }
        }
        return $this->db->group_by('oi.product_id')
            ->order_by('qty_sold', 'DESC')
            ->limit($limit)->get()->result_array();
    }

    private function _orders_by_payment(string $from, string $to, int $vid) {
        $this->db->select('o.payment_status, COUNT(*) as count')
            ->from('orders o')
            ->where('o.created_at >=', $from . ' 00:00:00')
            ->where('o.created_at <=', $to . ' 23:59:59');
        $this->_scope_orders_alias('o', $vid);
        $rows = $this->db->group_by('o.payment_status')->get()->result_array();
        if (!empty($rows)) return $rows;

        $this->db->select('o.payment_status, COUNT(*) as count')->from('orders o');
        $this->_scope_orders_alias('o', $vid);
        return $this->db->group_by('o.payment_status')->get()->result_array();
    }

    private function _orders_by_status(string $from, string $to, int $vid) {
        $this->db->select('o.status, COUNT(*) as count')
            ->from('orders o')
            ->where('o.created_at >=', $from . ' 00:00:00')
            ->where('o.created_at <=', $to . ' 23:59:59');
        $this->_scope_orders_alias('o', $vid);
        $rows = $this->db->group_by('o.status')->get()->result_array();
        if (!empty($rows)) return $rows;

        $this->db->select('o.status, COUNT(*) as count')->from('orders o');
        $this->_scope_orders_alias('o', $vid);
        return $this->db->group_by('o.status')->get()->result_array();
    }

    private function _revenue_by_day(string $from, string $to, int $vid) {
        $this->db->select('DATE(o.created_at) as date, SUM(o.total) as revenue')
            ->from('orders o')
            ->where('o.created_at >=', $from . ' 00:00:00')
            ->where('o.created_at <=', $to . ' 23:59:59');
        $this->_scope_orders_alias('o', $vid);
        $rows = $this->db->group_by('DATE(o.created_at)')
            ->order_by('date', 'ASC')
            ->get()->result_array();

        // Fill every day in the range with 0 for missing days
        $map = [];
        foreach ($rows as $r) $map[$r['date']] = (float) $r['revenue'];

        $result = [];
        $current = strtotime($from);
        $end     = strtotime($to);
        while ($current <= $end) {
            $d = date('Y-m-d', $current);
            $result[] = ['date' => date('d M', $current), 'revenue' => $map[$d] ?? 0];
            $current  = strtotime('+1 day', $current);
        }
        return $result;
    }
}
