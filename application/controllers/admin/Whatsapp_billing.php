<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'controllers/admin/Sk_Base.php';

/**
 * WhatsApp usage and ShopKart service estimates.
 * Amounts come from saas_client_amounts. They are not Meta invoices and do not include ads.
 */
class Whatsapp_billing extends Sk_Base {

    public function index() {
        $range = $this->_range();
        $vendorId = $this->_scoped_vendor_id();
        $this->load->helper('sk_whatsapp_cloud');
        $this->load->model(['Sk_Saas_Billing_model', 'Sk_Wa_Billing_model']);
        sk_wa_cloud_ensure_schema();
        $this->Sk_Saas_Billing_model->ensure_schema();
        $this->Sk_Wa_Billing_model->ensure_schema();

        $unit = $this->Sk_Saas_Billing_model->resolve_unit_amount('whatsapp_ai', $vendorId > 0 ? $vendorId : null);
        $currency = 'INR';
        $amountRow = $this->db->where('request_type', 'whatsapp_ai')->where('status', 1)->order_by('vendor_id', 'ASC')->get('saas_client_amounts')->row_array();
        if ($amountRow && !empty($amountRow['currency'])) {
            $currency = (string)$amountRow['currency'];
        }

        $data = [
            'title'        => 'WhatsApp billing',
            'range'        => $range,
            'vendor_id'    => $vendorId,
            'is_super'     => $this->is_super_admin(),
            'vendors'      => $this->is_super_admin() ? $this->_vendor_options() : [],
            'unit_amount'  => $unit,
            'currency'     => $currency,
            'summary'      => $this->_summary($range, $vendorId, $unit),
            'monthly'      => $this->_monthly($range, $vendorId, $unit),
            'templates'    => $this->_templates($range, $vendorId, $unit),
            'campaigns'    => $this->_campaigns($range, $vendorId, $unit),
            'messages'     => [],
            'total'        => 0,
            'page'         => max(1, (int)$this->input->get('page')),
            'limit'        => 25,
            'ads_connected'=> false,
            'meta_invoice' => false,
        ];
        $data['offset'] = ($data['page'] - 1) * $data['limit'];
        $listed = $this->_messages($range, $vendorId, $data['limit'], $data['offset']);
        $data['messages'] = $listed['rows'];
        $data['total'] = $listed['total'];
        $data['meta_filters'] = $this->_meta_filters();
        $data['meta_report'] = $this->_meta_report($range, $vendorId, $data['meta_filters']);

        $waFilters = [
            'vendor_id' => $vendorId,
            'waba_id' => trim((string)$this->input->get('waba_id')),
            'phone_number_id' => trim((string)$this->input->get('phone_number_id')),
            'provider' => trim((string)$this->input->get('provider')),
            'model' => trim((string)$this->input->get('model')),
            'from' => $range['from'],
            'to' => $range['to'],
        ];
        $data['wa_filters'] = $waFilters;
        $data['number_wise_rows'] = $this->Sk_Wa_Billing_model->get_number_wise_summary($waFilters);
        $data['module_summary'] = $this->Sk_Wa_Billing_model->get_module_usage_summary($waFilters);
        $data['ai_executions'] = $this->Sk_Wa_Billing_model->get_ai_executions($waFilters, 15, 0);
        $data['ai_pricing'] = $this->Sk_Wa_Billing_model->get_ai_provider_pricing();
        $data['sync_logs'] = $this->Sk_Wa_Billing_model->get_sync_logs($vendorId, 15);
        $this->render('whatsapp/billing', $data);
    }

    public function save_account() {
        $vendorId = $this->_scoped_vendor_id();
        if ($this->is_super_admin()) {
            $posted = (int)$this->input->post('vendor_id');
            if ($posted > 0) {
                $vendorId = $posted;
            }
        }
        $accountId = trim((string)$this->input->post('ba_account_id'));
        $this->load->model(['Sk_Vendor_whatsapp_account_model', 'Sk_Admin_model']);
        $this->load->helper('sk_meta_business_agent');
        $settings = $this->Sk_Admin_model->get_settings();
        $auto = (string)$this->input->post('auto_detect') === '1' || $accountId === '';
        if ($auto && $vendorId > 0) {
            $found = sk_meta_ba_ensure_billable_account_id($vendorId, true, $settings);
            $this->session->set_flashdata(!empty($found['ok']) ? 'success' : 'error', !empty($found['ok'])
                ? ('Business Agent account ID auto-saved: ' . $found['account_id'] . ' (' . ($found['source'] ?? 'probe') . ').')
                : ((string)($found['error'] ?? 'Auto-detect failed.')));
        } else {
            $ok = $vendorId > 0 && $this->Sk_Vendor_whatsapp_account_model->set_ba_account_id($vendorId, $accountId);
            $this->session->set_flashdata($ok ? 'success' : 'error', $ok
                ? 'Meta Business Agent account ID saved.'
                : 'Choose a vendor that already has a WhatsApp number, then save the account ID.');
        }
        $qs = $vendorId > 0 ? ('?vendor_id=' . $vendorId) : '';
        $back = $this->input->post('return') === 'tokens' ? 'admin/whatsapp/tokens' : 'admin/whatsapp/billing';
        redirect($back . $qs);
    }

    /** Force Meta API probe + store Business Agent billable account ID. */
    public function sync_account() {
        $vendorId = $this->_scoped_vendor_id();
        if ($this->is_super_admin()) {
            $posted = (int)($this->input->post('vendor_id') ?: $this->input->get('vendor_id'));
            if ($posted > 0) {
                $vendorId = $posted;
            }
        }
        $this->load->helper('sk_meta_business_agent');
        $this->load->model('Sk_Admin_model');
        $settings = $this->Sk_Admin_model->get_settings();
        $found = $vendorId > 0
            ? sk_meta_ba_ensure_billable_account_id($vendorId, true, $settings)
            : ['ok' => false, 'error' => 'Choose a vendor first.'];
        $this->session->set_flashdata(!empty($found['ok']) ? 'success' : 'error', !empty($found['ok'])
            ? ('Business Agent account ID auto-saved: ' . $found['account_id'] . ' (' . ($found['source'] ?? 'probe') . ').')
            : ((string)($found['error'] ?? 'Auto-detect failed.')));
        $qs = $vendorId > 0 ? ('?vendor_id=' . $vendorId) : '';
        $back = $this->input->get_post('return') === 'tokens' ? 'admin/whatsapp/tokens' : 'admin/whatsapp/billing';
        redirect($back . $qs);
    }

    /**
     * Meta Business Agent token meter: $2 USD per 1,000,000 tokens.
     */
    public function tokens() {
        $range = $this->_range();
        $vendorId = $this->_scoped_vendor_id();
        $metaFilters = $this->_meta_filters();
        $report = $this->_meta_report($range, $vendorId, $metaFilters);
        $tokens = (int)($report['usage_totals']['billable_tokens'] ?? 0);
        $rate = 2.0;
        $days = [];
        foreach ((array)($report['usage'] ?? []) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $day = !empty($row['start']) ? date('Y-m-d', (int)$row['start']) : '—';
            if (!isset($days[$day])) {
                $days[$day] = ['day' => $day, 'tokens' => 0, 'messages' => 0, 'cost' => 0.0];
            }
            $days[$day]['tokens'] += (int)($row['billable_tokens'] ?? 0);
            $days[$day]['messages'] += (int)($row['billable_messages'] ?? 0);
            $days[$day]['cost'] += (float)($row['cost'] ?? 0);
        }
        ksort($days);
        $this->render('whatsapp/tokens', [
            'title' => 'Token usage',
            'range' => $range,
            'vendor_id' => $vendorId,
            'is_super' => $this->is_super_admin(),
            'vendors' => $this->is_super_admin() ? $this->_vendor_options() : [],
            'meta_filters' => $metaFilters,
            'meta_report' => $report,
            'token_rate' => $rate,
            'token_estimate' => round($tokens / 1000000 * $rate, 4),
            'token_days' => array_values($days),
        ]);
    }

    public function export_csv() {
        $range = $this->_range();
        $vendorId = $this->_scoped_vendor_id();
        $this->load->helper('sk_whatsapp_cloud');
        sk_wa_cloud_ensure_schema();
        $listed = $this->_messages($range, $vendorId, 5000, 0);
        $filename = 'whatsapp-usage-' . $range['from'] . '-to-' . $range['to'] . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['created_at', 'vendor_id', 'direction', 'status', 'template', 'wamid', 'phone_masked', 'cost_source']);
        foreach ($listed['rows'] as $row) {
            fputcsv($out, [
                $row['created_at'],
                $row['vendor_id'],
                $row['direction'],
                $row['status'],
                $row['template_name'],
                $row['wamid'],
                $row['phone_masked'],
                'shopkart_estimate_not_meta_invoice',
            ]);
        }
        fclose($out);
        exit;
    }

    /** Vendor users are locked to their session vendor. Admins may filter. */
    protected function _scoped_vendor_id(): int {
        $own = $this->current_vendor_id();
        if ($own) {
            return (int)$own;
        }
        if (!$this->is_super_admin()) {
            return 0;
        }
        return max(0, (int)$this->input->get('vendor_id'));
    }

    protected function _range(): array {
        $preset = trim((string)$this->input->get('preset', TRUE));
        $from = trim((string)$this->input->get('from', TRUE));
        $to = trim((string)$this->input->get('to', TRUE));
        $today = date('Y-m-d');
        if (!in_array($preset, ['today', 'yesterday', '7d', '30d', 'month', 'prev_month', 'custom'], true)) {
            $preset = 'month';
        }
        if ($preset === 'today') {
            $from = $to = $today;
        } elseif ($preset === 'yesterday') {
            $from = $to = date('Y-m-d', strtotime('-1 day'));
        } elseif ($preset === '7d') {
            $from = date('Y-m-d', strtotime('-6 days'));
            $to = $today;
        } elseif ($preset === '30d') {
            $from = date('Y-m-d', strtotime('-29 days'));
            $to = $today;
        } elseif ($preset === 'prev_month') {
            $from = date('Y-m-01', strtotime('first day of last month'));
            $to = date('Y-m-t', strtotime('last day of last month'));
        } elseif ($preset === 'custom'
            && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)
            && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)
            && $from <= $to) {
            // keep posted dates
        } else {
            $preset = 'month';
            $from = date('Y-m-01');
            $to = $today;
        }
        return ['preset' => $preset, 'from' => $from, 'to' => $to];
    }

    protected function _apply_message_filters(array $range, int $vendorId): void {
        $this->db->where('m.created_at >=', $range['from'] . ' 00:00:00');
        $this->db->where('m.created_at <=', $range['to'] . ' 23:59:59');
        if ($vendorId > 0) {
            $this->db->where('m.vendor_id', $vendorId);
        } elseif (!$this->is_super_admin()) {
            $this->db->where('m.vendor_id', 0);
        }
    }

    /** Filters for Meta business_agent_insights. */
    protected function _meta_filters(): array {
        $granularity = strtoupper(trim((string)$this->input->get('granularity', TRUE)));
        if (!in_array($granularity, ['HOUR', 'DAY', 'MONTH'], true)) {
            $granularity = 'DAY';
        }
        $senderMode = trim((string)$this->input->get('sender_mode', TRUE));
        if (!in_array($senderMode, ['all', 'this_number'], true)) {
            $senderMode = 'this_number';
        }
        return [
            'granularity' => $granularity,
            'sender_mode' => $senderMode,
            'this_number_only' => $senderMode === 'this_number',
        ];
    }

    protected function _meta_report(array $range, int $vendorId, ?array $metaFilters = null): array {
        $metaFilters = is_array($metaFilters) ? $metaFilters : $this->_meta_filters();
        $report = [
            'ready' => false,
            'error' => $vendorId > 0 ? '' : 'Choose one vendor to load the Meta Business Agent report.',
            'phone_number_id' => '',
            'ba_account_id' => '',
            'usage' => [],
            'usage_totals' => ['billable_messages' => 0, 'billable_tokens' => 0, 'cost' => 0.0],
            'conversations' => ['ai_threads' => null, 'ai_handoffs' => null],
            'tools' => [],
            'notes' => [],
            'granularity' => (string)($metaFilters['granularity'] ?? 'DAY'),
        ];
        if ($vendorId < 1) {
            return $report;
        }
        $this->load->model(['Sk_Vendor_whatsapp_account_model', 'Sk_Admin_model']);
        $this->load->helper('sk_meta_business_agent');
        $settings = $this->Sk_Admin_model->get_settings();
        $account = $this->Sk_Vendor_whatsapp_account_model->resolve_for_vendor($vendorId);
        if (!$account || trim((string)($account['phone_number_id'] ?? '')) === '') {
            $report['error'] = 'This vendor has no WhatsApp phone number yet.';
            return $report;
        }
        $report['phone_number_id'] = (string)$account['phone_number_id'];
        $report['ba_account_id'] = (string)($account['ba_account_id'] ?? '');
        $report['ba_account_source'] = '';
        // Auto-discover + persist per vendor using that shop's WhatsApp token.
        if (trim($report['ba_account_id']) === '') {
            $ensured = sk_meta_ba_ensure_billable_account_id($vendorId, false, $settings);
            if (!empty($ensured['ok']) && trim((string)($ensured['account_id'] ?? '')) !== '') {
                $report['ba_account_id'] = (string)$ensured['account_id'];
                $report['ba_account_source'] = (string)($ensured['source'] ?? 'probe');
                if (!empty($ensured['saved'])) {
                    $report['notes'][] = 'Business Agent account ID was detected via API and saved automatically.';
                }
            } elseif (!empty($ensured['error'])) {
                $report['notes'][] = (string)$ensured['error'];
            }
        }
        $live = sk_meta_ba_vendor_insights(
            $report['phone_number_id'],
            $report['ba_account_id'],
            $range['from'],
            $range['to'],
            $settings,
            [
                'granularity' => (string)($metaFilters['granularity'] ?? 'DAY'),
                'this_number_only' => !empty($metaFilters['this_number_only']),
            ]
        );
        $report['ready'] = !empty($live['ok']);
        $report['usage'] = $live['usage'] ?? [];
        $report['usage_totals'] = $live['usage_totals'] ?? $report['usage_totals'];
        $report['conversations'] = $live['conversations'] ?? $report['conversations'];
        $report['tools'] = $live['tools'] ?? [];
        $report['granularity'] = (string)($live['granularity'] ?? $report['granularity']);
        $report['notes'] = array_values(array_unique(array_merge($report['notes'], $live['notes'] ?? [])));
        $report['error'] = (string)($live['error'] ?? '');
        return $report;
    }

    protected function _summary(array $range, int $vendorId, float $unit): array {
        if (!$this->db->table_exists('wa_cloud_messages')) {
            return $this->_empty_summary();
        }
        $this->db->from('wa_cloud_messages m');
        $this->_apply_message_filters($range, $vendorId);
        $rows = $this->db->select('m.direction, m.status, COUNT(*) AS cnt', false)
            ->group_by('m.direction, m.status')
            ->get()->result_array();
        $summary = $this->_empty_summary();
        foreach ($rows as $row) {
            $count = (int)$row['cnt'];
            $summary['submitted'] += $count;
            $direction = (string)$row['direction'];
            $status = (string)$row['status'];
            if ($direction === 'in') {
                $summary['inbound'] += $count;
                continue;
            }
            $summary['outbound'] += $count;
            if ($status === 'failed') {
                $summary['failed'] += $count;
            } elseif ($status === 'read') {
                $summary['read'] += $count;
                $summary['delivered'] += $count;
                $summary['sent'] += $count;
            } elseif ($status === 'delivered') {
                $summary['delivered'] += $count;
                $summary['sent'] += $count;
            } elseif (in_array($status, ['sent', 'accepted'], true)) {
                $summary['sent'] += $count;
            }
        }
        // ShopKart bills outbound messages that were not failed. This is an estimate, not a Meta charge.
        $summary['estimated'] = round($summary['outbound'] > $summary['failed']
            ? ($summary['outbound'] - $summary['failed']) * $unit
            : 0, 4);
        $summary['actual_meta'] = null;
        $summary['ad_spend'] = null;
        return $summary;
    }

    protected function _empty_summary(): array {
        return [
            'submitted' => 0, 'inbound' => 0, 'outbound' => 0, 'sent' => 0,
            'delivered' => 0, 'read' => 0, 'failed' => 0, 'estimated' => 0,
            'actual_meta' => null, 'ad_spend' => null,
        ];
    }

    protected function _monthly(array $range, int $vendorId, float $unit): array {
        if (!$this->db->table_exists('wa_cloud_messages')) {
            return [];
        }
        $this->db->from('wa_cloud_messages m');
        $this->_apply_message_filters($range, $vendorId);
        $this->db->where('m.direction', 'out');
        $rows = $this->db->select("DATE_FORMAT(m.created_at, '%Y-%m') AS bill_month, m.status, COUNT(*) AS cnt", false)
            ->group_by("DATE_FORMAT(m.created_at, '%Y-%m'), m.status", false)
            ->order_by('bill_month', 'DESC')
            ->get()->result_array();
        $byMonth = [];
        foreach ($rows as $row) {
            $month = (string)$row['bill_month'];
            if (!isset($byMonth[$month])) {
                $byMonth[$month] = ['month' => $month, 'outbound' => 0, 'failed' => 0, 'estimated' => 0.0, 'actual_meta' => null, 'ad_spend' => null];
            }
            $count = (int)$row['cnt'];
            $byMonth[$month]['outbound'] += $count;
            if ((string)$row['status'] === 'failed') {
                $byMonth[$month]['failed'] += $count;
            }
        }
        foreach ($byMonth as &$monthRow) {
            $billable = max(0, $monthRow['outbound'] - $monthRow['failed']);
            $monthRow['estimated'] = round($billable * $unit, 4);
        }
        unset($monthRow);
        return array_values($byMonth);
    }

    protected function _templates(array $range, int $vendorId, float $unit): array {
        if (!$this->db->table_exists('wa_cloud_messages')) {
            return [];
        }
        $this->db->from('wa_cloud_messages m');
        $this->_apply_message_filters($range, $vendorId);
        $this->db->where('m.direction', 'out');
        $this->db->where('m.template_name IS NOT NULL', null, false);
        $this->db->where('m.template_name !=', '');
        $rows = $this->db->select('m.template_name, m.status, COUNT(*) AS cnt', false)
            ->group_by('m.template_name, m.status')
            ->get()->result_array();
        $byName = [];
        foreach ($rows as $row) {
            $name = (string)$row['template_name'];
            if (!isset($byName[$name])) {
                $byName[$name] = ['name' => $name, 'submitted' => 0, 'failed' => 0, 'estimated' => 0.0];
            }
            $count = (int)$row['cnt'];
            $byName[$name]['submitted'] += $count;
            if ((string)$row['status'] === 'failed') {
                $byName[$name]['failed'] += $count;
            }
        }
        foreach ($byName as &$tpl) {
            $tpl['estimated'] = round(max(0, $tpl['submitted'] - $tpl['failed']) * $unit, 4);
        }
        unset($tpl);
        usort($byName, static function ($a, $b) {
            return $b['submitted'] <=> $a['submitted'];
        });
        return array_slice($byName, 0, 20);
    }

    protected function _campaigns(array $range, int $vendorId, float $unit): array {
        if (!$this->db->table_exists('wa_cloud_campaigns') || !$this->db->table_exists('wa_cloud_templates')) {
            return [];
        }
        $this->db->select('c.id, c.name, c.status, c.sent, c.delivered, c.read_count, c.failed, c.created_at, t.name AS template_name, t.vendor_id')
            ->from('wa_cloud_campaigns c')
            ->join('wa_cloud_templates t', 't.id = c.template_id', 'left')
            ->where('c.created_at >=', $range['from'] . ' 00:00:00')
            ->where('c.created_at <=', $range['to'] . ' 23:59:59');
        if ($vendorId > 0) {
            $this->db->where('t.vendor_id', $vendorId);
        } elseif (!$this->is_super_admin()) {
            $this->db->where('t.vendor_id', 0);
        }
        $rows = $this->db->order_by('c.id', 'DESC')->limit(50)->get()->result_array();
        foreach ($rows as &$row) {
            $sent = (int)($row['sent'] ?? 0);
            $failed = (int)($row['failed'] ?? 0);
            $row['estimated'] = round(max(0, $sent - $failed) * $unit, 4);
            $row['ad_spend'] = null;
            $row['orders'] = null;
        }
        unset($row);
        return $rows;
    }

    protected function _messages(array $range, int $vendorId, int $limit, int $offset): array {
        if (!$this->db->table_exists('wa_cloud_messages')) {
            return ['rows' => [], 'total' => 0];
        }
        $this->db->from('wa_cloud_messages m');
        $this->_apply_message_filters($range, $vendorId);
        $total = (int)$this->db->count_all_results();

        $this->db->select('m.id, m.created_at, m.vendor_id, m.wamid, m.direction, m.template_name, m.status, m.phone_number_id, c.phone')
            ->from('wa_cloud_messages m')
            ->join('wa_cloud_conversations c', 'c.id = m.conversation_id', 'left');
        $this->_apply_message_filters($range, $vendorId);
        $rows = $this->db->order_by('m.id', 'DESC')->limit($limit, $offset)->get()->result_array();
        foreach ($rows as &$row) {
            $row['phone_masked'] = $this->_mask_phone((string)($row['phone'] ?? ''));
            $row['billable_label'] = ((string)$row['direction'] === 'out' && (string)$row['status'] !== 'failed')
                ? 'estimated'
                : 'not_billable_here';
            unset($row['phone']);
        }
        unset($row);
        return ['rows' => $rows, 'total' => $total];
    }

    protected function _mask_phone(string $phone): string {
        $digits = preg_replace('/\D+/', '', $phone);
        if ($digits === '') {
            return '';
        }
        $tail = substr($digits, -4);
        return str_repeat('*', max(0, strlen($digits) - 4)) . $tail;
    }

    protected function _vendor_options(): array {
        if (!$this->db->table_exists('vendors')) {
            return [];
        }
        return $this->db->select('id, business_name')->order_by('business_name', 'ASC')->limit(500)->get('vendors')->result_array();
    }

    /**
     * Detailed Number Wise Report: WhatsApp Message Report & AI Agent Execution Report.
     */
    public function number_detail($phoneNumberId = '') {
        $phoneNumberId = trim((string)$phoneNumberId);
        $vendorId = $this->_scoped_vendor_id();
        $this->load->model('Sk_Wa_Billing_model');
        $this->Sk_Wa_Billing_model->ensure_schema();

        $account = $this->Sk_Wa_Billing_model->get_number_detail($phoneNumberId, $vendorId);
        if (!$account) {
            show_404();
            return;
        }
        if (!$this->is_super_admin() && (int)$account['vendor_id'] !== $vendorId) {
            show_error('Forbidden: tenant isolation check failed.', 403);
            return;
        }

        $range = $this->_range();
        $filters = [
            'vendor_id' => (int)$account['vendor_id'],
            'phone_number_id' => $phoneNumberId,
            'from' => $range['from'],
            'to' => $range['to'],
        ];
        $waPage = max(1, (int)$this->input->get('wa_page'));
        $aiPage = max(1, (int)$this->input->get('ai_page'));
        $limit = 25;

        $period = substr((string)$range['from'], 0, 7);
        $data = [
            'title' => 'Number Billing Report - ' . ($account['display_phone'] ?: $phoneNumberId),
            'account' => $account,
            'range' => $range,
            'category_usage' => $this->Sk_Wa_Billing_model->get_category_wise_usage($phoneNumberId, (int)$account['vendor_id'], $period),
            'wa_events' => $this->Sk_Wa_Billing_model->get_whatsapp_events($filters, $limit, ($waPage - 1) * $limit),
            'ai_execs' => $this->Sk_Wa_Billing_model->get_ai_executions($filters, $limit, ($aiPage - 1) * $limit),
            'wa_page' => $waPage,
            'ai_page' => $aiPage,
            'limit' => $limit,
        ];
        $this->render('whatsapp/billing_number_detail', $data);
    }

    /**
     * Trigger Meta pricing analytics sync for the scoped vendor.
     */
    public function sync_meta() {
        $vendorId = $this->_scoped_vendor_id();
        if ($this->is_super_admin()) {
            $posted = (int)($this->input->post('vendor_id') ?: $this->input->get('vendor_id'));
            if ($posted > 0) {
                $vendorId = $posted;
            }
        }
        $range = $this->_range();
        $this->load->model(['Sk_Wa_Billing_model', 'Sk_Admin_model']);
        $settings = $this->Sk_Admin_model->get_settings();
        $res = $vendorId > 0
            ? $this->Sk_Wa_Billing_model->sync_meta_pricing_analytics($vendorId, $range['from'], $range['to'], $settings)
            : ['ok' => false, 'synced' => 0, 'errors' => ['Select a vendor first.']];

        $this->session->set_flashdata(
            !empty($res['ok']) ? 'success' : 'error',
            !empty($res['ok'])
                ? ('Meta pricing analytics synced (' . (int)$res['synced'] . ' records).')
                : ('Meta sync completed with issues: ' . implode('; ', (array)($res['errors'] ?? [])))
        );
        redirect('admin/whatsapp/billing' . ($vendorId > 0 ? ('?vendor_id=' . $vendorId) : ''));
    }

    /**
     * CSV export for a specific Phone Number ID (WhatsApp events or AI executions).
     */
    public function export_number_csv($phoneNumberId = '') {
        $phoneNumberId = trim((string)$phoneNumberId);
        $vendorId = $this->_scoped_vendor_id();
        $this->load->model('Sk_Wa_Billing_model');
        $account = $this->Sk_Wa_Billing_model->get_number_detail($phoneNumberId, $vendorId);
        if (!$account) {
            show_404();
            return;
        }
        $range = $this->_range();
        $type = $this->input->get('type') === 'ai' ? 'ai' : 'wa';
        $filters = [
            'vendor_id' => (int)$account['vendor_id'],
            'phone_number_id' => $phoneNumberId,
            'from' => $range['from'],
            'to' => $range['to'],
        ];

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="billing-' . $type . '-' . preg_replace('/[^a-zA-Z0-9_-]/', '', $phoneNumberId) . '.csv"');
        $out = fopen('php://output', 'w');

        if ($type === 'ai') {
            fputcsv($out, ['Timestamp', 'Customer Msg Ref', 'Provider', 'Model', 'Requests', 'Input Tokens', 'Output Tokens', 'Tool Calls', 'Duration (ms)', 'Provider Cost', 'Currency', 'INR Cost', 'Status']);
            $res = $this->Sk_Wa_Billing_model->get_ai_executions($filters, 2000, 0);
            foreach ($res['rows'] as $r) {
                fputcsv($out, [
                    $r['created_at'], $r['customer_message_ref'], $r['provider'], $r['model'],
                    $r['ai_request_count'], $r['input_tokens'], $r['output_tokens'], $r['tool_call_count'],
                    $r['processing_duration_ms'], $r['provider_cost'], $r['currency'], $r['inr_cost'], $r['execution_status'],
                ]);
            }
        } else {
            fputcsv($out, ['Timestamp', 'Direction', 'Customer WA ID', 'Message Type', 'Pricing Category', 'Delivery Status', 'Meta Message ID', 'Billable']);
            $res = $this->Sk_Wa_Billing_model->get_whatsapp_events($filters, 2000, 0);
            foreach ($res['rows'] as $r) {
                fputcsv($out, [
                    $r['event_timestamp'], $r['direction'], $r['customer_wa_id'], $r['message_type'],
                    $r['pricing_category'], $r['delivery_status'], $r['meta_message_id'], !empty($r['is_billable']) ? 'Yes' : 'No',
                ]);
            }
        }
        fclose($out);
    }
}
