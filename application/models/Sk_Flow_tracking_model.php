<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * WhatsApp Flow Campaign Tracking, Analytics, Multi-Tenant Response Listing & Correlation Model.
 */
class Sk_Flow_tracking_model extends CI_Model {

    public function __construct() {
        parent::__construct();
        $this->load->helper(['sk_wa_flow_studio', 'sk_wa_flow_tracking']);
        sk_wa_flow_studio_ensure_schema();
        sk_wa_flow_tracking_ensure_schema();
    }

    /**
     * Strictly enforce tenant boundary unless super admin ($tenantId === 0).
     */
    private function _apply_tenant(int $tenantId, string $col = 'tenant_id', ?int $filterTenantId = null): void {
        if ($tenantId > 0) {
            $this->db->where($col, $tenantId);
            return;
        }
        if ($filterTenantId !== null && $filterTenantId > 0) {
            $this->db->where($col, $filterTenantId);
        }
    }

    /** Generate readable unique campaign code like CMP-20261212-00012. */
    public function make_campaign_code(int $id = 0): string {
        $suffix = $id > 0 ? str_pad((string)$id, 5, '0', STR_PAD_LEFT) : strtoupper(substr(md5(microtime(true) . mt_rand()), 0, 6));
        return 'CMP-' . date('Ymd') . '-' . $suffix;
    }

    /** Generate readable unique submission UID like SUB-20261212-A1B2C3. */
    public function make_submission_uid(): string {
        return 'SUB-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid((string)mt_rand(), true)), 0, 6));
    }

    /**
     * Sync existing wa_flow_campaigns rows into normalized flow_campaigns & flow_campaign_messages.
     * Idempotent so legacy & new tables stay consistent.
     */
    public function sync_legacy_campaigns(int $tenantId = 0): void {
        if (!$this->db->table_exists('wa_flow_campaigns') || !$this->db->table_exists('flow_campaigns')) {
            return;
        }
        $this->db->select('c.*, f.name AS flow_name, f.meta_flow_id');
        $this->db->from('wa_flow_campaigns c');
        $this->db->join('wa_flows f', 'f.id = c.flow_id', 'left');
        if ($tenantId > 0) {
            $this->db->where('c.vendor_id', $tenantId);
        }
        $legacyRows = $this->db->order_by('c.id', 'ASC')->get()->result_array();
        foreach ($legacyRows as $leg) {
            $this->upsert_from_legacy_campaign($leg);
        }
    }

    /**
     * Upsert a single wa_flow_campaigns row into flow_campaigns.
     * Returns flow_campaigns.id.
     */
    public function upsert_from_legacy_campaign(array $leg): int {
        $legacyId = (int)($leg['id'] ?? 0);
        if ($legacyId < 1) {
            return 0;
        }
        $existing = $this->db->where('legacy_campaign_id', $legacyId)->get('flow_campaigns')->row_array();
        $rawSt = strtolower(trim((string)($leg['status'] ?? 'draft')));
        $mappedStatus = $this->normalize_campaign_status($rawSt, (int)($leg['queued'] ?? 0), (int)($leg['sent'] ?? 0), (int)($leg['failed'] ?? 0));

        $payload = [
            'legacy_campaign_id' => $legacyId,
            'tenant_id'          => (int)($leg['vendor_id'] ?? 0),
            'flow_id'            => (int)($leg['flow_id'] ?? 0),
            'flow_name'          => (string)($leg['flow_name'] ?? ''),
            'meta_flow_id'       => $leg['meta_flow_id'] ?? null,
            'name'               => (string)($leg['name'] ?? ('Campaign #' . $legacyId)),
            'delivery_mode'      => (string)($leg['delivery_mode'] ?? 'template') ?: 'template',
            'template_id'        => !empty($leg['template_id']) ? (int)$leg['template_id'] : null,
            'template_name'      => !empty($leg['template_name']) ? (string)$leg['template_name'] : null,
            'status'             => $mappedStatus,
            'scheduled_at'       => $leg['scheduled_at'] ?? null,
            'sent_at'            => $leg['started_at'] ?? null,
            'completed_at'       => $leg['finished_at'] ?? null,
            'total_recipients'   => (int)($leg['total'] ?? 0),
            'queued_count'       => (int)($leg['queued'] ?? 0),
            'sent_count'         => (int)($leg['sent'] ?? 0),
            'delivered_count'    => (int)($leg['delivered'] ?? 0),
            'read_count'         => (int)($leg['read_count'] ?? 0),
            'failed_count'       => (int)($leg['failed'] ?? 0),
            'var_overrides_json' => $leg['var_overrides'] ?? null,
            'updated_at'         => (string)($leg['updated_at'] ?? date('Y-m-d H:i:s')),
        ];
        if ($existing) {
            // Preserve paused/scheduled manual transitions if already completed/sent didn't overwrite them
            if (in_array((string)$existing['status'], ['paused', 'scheduled'], true) && $rawSt === 'draft') {
                $payload['status'] = (string)$existing['status'];
            }
            $this->db->where('id', (int)$existing['id'])->update('flow_campaigns', $payload);
            return (int)$existing['id'];
        }
        $payload['campaign_code'] = $this->make_campaign_code($legacyId);
        $payload['created_at'] = (string)($leg['created_at'] ?? date('Y-m-d H:i:s'));
        $this->db->insert('flow_campaigns', $payload);
        return (int)$this->db->insert_id();
    }

    public function normalize_campaign_status(string $raw, int $queued = 0, int $sent = 0, int $failed = 0): string {
        $raw = strtolower(trim($raw));
        if ($raw === 'sent' || $raw === 'completed') {
            return 'completed';
        }
        if (in_array($raw, ['draft', 'scheduled', 'sending', 'paused', 'failed'], true)) {
            return $raw;
        }
        if ($queued > 0 && ($sent + $failed) > 0) {
            return 'sending';
        }
        if ($queued > 0) {
            return 'draft';
        }
        if ($failed > 0 && $sent === 0) {
            return 'failed';
        }
        return 'completed';
    }

    /**
     * Find flow_campaigns row by legacy_campaign_id (default for URLs) or exact primary key fc.id, strictly tenant-scoped.
     */
    public function get_campaign(int $id, int $tenantId = 0, bool $preferLegacy = true): ?array {
        $lookup = function (string $col) use ($id, $tenantId): ?array {
            $this->db->select('fc.*, f.meta_status, f.slug AS flow_slug');
            $this->db->from('flow_campaigns fc');
            $this->db->join('wa_flows f', 'f.id = fc.flow_id', 'left');
            $this->db->where($col, $id);
            $this->_apply_tenant($tenantId, 'fc.tenant_id');
            $row = $this->db->get()->row_array();
            return $row ?: null;
        };
        if ($preferLegacy) {
            $row = $lookup('fc.legacy_campaign_id') ?: $lookup('fc.id');
        } else {
            $row = $lookup('fc.id') ?: $lookup('fc.legacy_campaign_id');
        }
        if ($row) {
            return $row;
        }
        // Check legacy table if not synced yet
        if ($this->db->table_exists('wa_flow_campaigns')) {
            $this->db->select('c.*, f.name AS flow_name, f.meta_flow_id');
            $this->db->from('wa_flow_campaigns c');
            $this->db->join('wa_flows f', 'f.id = c.flow_id', 'left');
            $this->db->where('c.id', $id);
            if ($tenantId > 0) {
                $this->db->where('c.vendor_id', $tenantId);
            }
            $leg = $this->db->get()->row_array();
            if ($leg) {
                $fcId = $this->upsert_from_legacy_campaign($leg);
                if ($fcId > 0) {
                    return $lookup('fc.id');
                }
            }
        }
        return null;
    }

    /**
     * Update campaign status (Draft, Scheduled, Sending, Completed, Paused, Failed) across both tables.
     */
    public function update_campaign_status(int $campaignIdOrLegacy, int $tenantId, string $status, array $extra = []): bool {
        $status = strtolower(trim($status));
        if (!in_array($status, ['draft', 'scheduled', 'sending', 'completed', 'paused', 'failed'], true)) {
            return false;
        }
        $camp = $this->get_campaign($campaignIdOrLegacy, $tenantId);
        if (!$camp) {
            return false;
        }
        $now = date('Y-m-d H:i:s');
        $upd = ['status' => $status, 'updated_at' => $now];
        if (!empty($extra['scheduled_at'])) {
            $upd['scheduled_at'] = (string)$extra['scheduled_at'];
        }
        if ($status === 'sending' && empty($camp['sent_at'])) {
            $upd['sent_at'] = $now;
        }
        if ($status === 'completed' && empty($camp['completed_at'])) {
            $upd['completed_at'] = $now;
        }
        $this->db->where('id', (int)$camp['id']);
        if ($tenantId > 0) {
            $this->db->where('tenant_id', $tenantId);
        }
        $this->db->update('flow_campaigns', $upd);

        if (!empty($camp['legacy_campaign_id']) && $this->db->table_exists('wa_flow_campaigns')) {
            $legStatus = $status === 'completed' ? 'sent' : $status;
            $legUpd = ['status' => $legStatus, 'updated_at' => $now];
            if (!empty($upd['scheduled_at']) && $this->db->field_exists('scheduled_at', 'wa_flow_campaigns')) {
                $legUpd['scheduled_at'] = $upd['scheduled_at'];
            }
            $this->db->where('id', (int)$camp['legacy_campaign_id']);
            if ($tenantId > 0) {
                $this->db->where('vendor_id', $tenantId);
            }
            $this->db->update('wa_flow_campaigns', $legUpd);
        }
        return true;
    }

    /**
     * Record outbound Flow message attempt / queued / sent for deterministic correlation & reporting.
     */
    public function record_outbound_message(array $data): int {
        $now = date('Y-m-d H:i:s');
        $wamid = trim((string)($data['wamid'] ?? ''));
        $legacyRecId = (int)($data['legacy_recipient_id'] ?? 0);
        $existing = null;
        if ($wamid !== '') {
            $existing = $this->db->where('wamid', $wamid)->get('flow_campaign_messages')->row_array();
        }
        if (!$existing && $legacyRecId > 0) {
            $existing = $this->db->where('legacy_recipient_id', $legacyRecId)->get('flow_campaign_messages')->row_array();
        }
        $row = [
            'campaign_id'          => !empty($data['campaign_id']) ? (int)$data['campaign_id'] : null,
            'legacy_recipient_id'  => $legacyRecId > 0 ? $legacyRecId : null,
            'tenant_id'            => (int)($data['tenant_id'] ?? 0),
            'flow_id'              => (int)($data['flow_id'] ?? 0),
            'meta_flow_id'         => !empty($data['meta_flow_id']) ? (string)$data['meta_flow_id'] : null,
            'user_id'              => !empty($data['user_id']) ? (int)$data['user_id'] : null,
            'customer_name'        => (string)($data['customer_name'] ?? ''),
            'customer_phone'       => preg_replace('/\D+/', '', (string)($data['customer_phone'] ?? '')) ?? '',
            'phone_number_id'      => !empty($data['phone_number_id']) ? (string)$data['phone_number_id'] : null,
            'wamid'                => $wamid !== '' ? $wamid : null,
            'flow_token'           => (string)($data['flow_token'] ?? ''),
            'delivery_mode'        => (string)($data['delivery_mode'] ?? 'template') ?: 'template',
            'template_id'          => !empty($data['template_id']) ? (int)$data['template_id'] : null,
            'template_name'        => !empty($data['template_name']) ? (string)$data['template_name'] : null,
            'campaign_source'      => (string)($data['campaign_source'] ?? 'flow_campaign'),
            'status'               => (string)($data['status'] ?? 'sent'),
            'error_text'           => !empty($data['error_text']) ? substr((string)$data['error_text'], 0, 500) : null,
            'request_payload_json' => isset($data['request_payload_json'])
                ? (is_string($data['request_payload_json']) ? $data['request_payload_json'] : json_encode($data['request_payload_json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
                : null,
            'sent_at'              => $data['sent_at'] ?? $now,
            'updated_at'           => $now,
        ];
        if ($existing) {
            $this->db->where('id', (int)$existing['id'])->update('flow_campaign_messages', $row);
            $id = (int)$existing['id'];
        } else {
            $row['created_at'] = $now;
            $this->db->insert('flow_campaign_messages', $row);
            $id = (int)$this->db->insert_id();
        }
        if (!empty($row['campaign_id'])) {
            $this->recalculate_campaign_stats((int)$row['campaign_id']);
        }
        return $id;
    }

    /**
     * Apply Meta status webhook (sent | delivered | read | failed) to flow_campaign_messages and parent campaign.
     */
    public function apply_status_webhook(string $wamid, string $status, string $error = ''): void {
        $wamid = trim($wamid);
        $status = strtolower(trim($status));
        if ($wamid === '' || !in_array($status, ['sent', 'delivered', 'read', 'failed'], true)) {
            return;
        }
        if (!$this->db->table_exists('flow_campaign_messages')) {
            return;
        }
        $msg = $this->db->where('wamid', $wamid)->get('flow_campaign_messages')->row_array();
        if (!$msg) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $upd = ['status' => $status, 'updated_at' => $now];
        if ($status === 'delivered' && empty($msg['delivered_at'])) {
            $upd['delivered_at'] = $now;
        } elseif ($status === 'read') {
            if (empty($msg['delivered_at'])) {
                $upd['delivered_at'] = $now;
            }
            if (empty($msg['read_at'])) {
                $upd['read_at'] = $now;
            }
        }
        if ($error !== '') {
            $upd['error_text'] = substr($error, 0, 500);
        }
        $this->db->where('id', (int)$msg['id'])->update('flow_campaign_messages', $upd);
        if (!empty($msg['campaign_id'])) {
            $this->recalculate_campaign_stats((int)$msg['campaign_id']);
        }
    }

    /**
     * Recompute flow_campaigns counts (messages + completed submissions) atomically.
     */
    public function recalculate_campaign_stats(int $campaignId): array {
        if ($campaignId < 1 || !$this->db->table_exists('flow_campaigns')) {
            return [];
        }
        $camp = $this->db->where('id', $campaignId)->get('flow_campaigns')->row_array();
        if (!$camp) {
            return [];
        }
        $counts = ['queued' => 0, 'sent' => 0, 'delivered' => 0, 'read' => 0, 'failed' => 0];
        $rows = $this->db->select('status, COUNT(*) AS n', false)
            ->where('campaign_id', $campaignId)
            ->group_by('status')
            ->get('flow_campaign_messages')
            ->result_array();
        foreach ($rows as $r) {
            $st = (string)($r['status'] ?? '');
            $n = (int)($r['n'] ?? 0);
            if (isset($counts[$st])) {
                $counts[$st] += $n;
            }
        }
        $completedSubs = (int)$this->db->where('campaign_id', $campaignId)
            ->where('is_complete', 1)
            ->count_all_results('flow_submissions');

        $totalMsgs = array_sum($counts);
        // Prefer legacy total if messages table was seeded incrementally during transition
        $total = max((int)$camp['total_recipients'], $totalMsgs);
        $sentTotal = $counts['sent'] + $counts['delivered'] + $counts['read'];
        $deliveredTotal = $counts['delivered'] + $counts['read'];
        $readTotal = $counts['read'];
        $failedTotal = $counts['failed'];
        $queuedTotal = $totalMsgs > 0 ? $counts['queued'] : (int)$camp['queued_count'];

        $status = (string)$camp['status'];
        if (!in_array($status, ['paused', 'scheduled'], true)) {
            if ($queuedTotal > 0 && ($sentTotal + $failedTotal) > 0) {
                $status = 'sending';
            } elseif ($queuedTotal > 0) {
                $status = 'draft';
            } elseif ($failedTotal > 0 && $sentTotal === 0) {
                $status = 'failed';
            } elseif ($total > 0) {
                $status = 'completed';
            }
        }

        $now = date('Y-m-d H:i:s');
        $upd = [
            'queued_count'                => $queuedTotal,
            'sent_count'                  => $totalMsgs > 0 ? $sentTotal : (int)$camp['sent_count'],
            'delivered_count'             => $totalMsgs > 0 ? $deliveredTotal : (int)$camp['delivered_count'],
            'read_count'                  => $totalMsgs > 0 ? $readTotal : (int)$camp['read_count'],
            'failed_count'                => $totalMsgs > 0 ? $failedTotal : (int)$camp['failed_count'],
            'completed_submissions_count' => $completedSubs,
            'status'                      => $status,
            'updated_at'                  => $now,
        ];
        if ($sentTotal > 0 && empty($camp['sent_at'])) {
            $upd['sent_at'] = $now;
        }
        if ($status === 'completed' && empty($camp['completed_at'])) {
            $upd['completed_at'] = $now;
        }
        $this->db->where('id', $campaignId)->update('flow_campaigns', $upd);
        if (!empty($camp['legacy_campaign_id']) && $this->db->field_exists('completed_submissions_count', 'wa_flow_campaigns')) {
            $this->db->where('id', (int)$camp['legacy_campaign_id'])->update('wa_flow_campaigns', [
                'completed_submissions_count' => $completedSubs,
            ]);
        }
        return $this->db->where('id', $campaignId)->get('flow_campaigns')->row_array() ?: $upd;
    }

    /**
     * Webhook correlation + deduplication + screen & answer extraction.
     *
     * @param array{
     *   tenant_id:int,
     *   phone_number_id?:string,
     *   peer:string,
     *   customer_name?:string,
     *   inbound_wamid?:string,
     *   context_wamid?:string,
     *   conversation_id?:int,
     *   response_json:string,
     *   raw_webhook_json?:string,
     *   submitted_at?:string
     * } $params
     * @return array{ok:bool,duplicate:bool,submission_id:int,submission_uid:string,campaign_id:int,flow_id:int,tenant_id:int}
     */
    public function record_webhook_submission(array $params): array {
        $tenantId = max(0, (int)($params['tenant_id'] ?? 0));
        $peer = preg_replace('/\D+/', '', (string)($params['peer'] ?? '')) ?? '';
        $inboundWamid = trim((string)($params['inbound_wamid'] ?? ''));
        $contextWamid = trim((string)($params['context_wamid'] ?? ''));
        $responseJson = (string)($params['response_json'] ?? '{}');
        $rawWebhookJson = (string)($params['raw_webhook_json'] ?? '');
        $submittedAt = trim((string)($params['submitted_at'] ?? '')) ?: date('Y-m-d H:i:s');
        $now = date('Y-m-d H:i:s');

        // 1. Strict deduplication via inbound WhatsApp message ID
        if ($inboundWamid !== '') {
            $dup = $this->db->where('inbound_wamid', $inboundWamid)->get('flow_submissions')->row_array();
            if ($dup) {
                return [
                    'ok'             => true,
                    'duplicate'      => true,
                    'submission_id'  => (int)$dup['id'],
                    'submission_uid' => (string)$dup['submission_uid'],
                    'campaign_id'    => (int)($dup['campaign_id'] ?? 0),
                    'flow_id'        => (int)($dup['flow_id'] ?? 0),
                    'tenant_id'      => (int)($dup['tenant_id'] ?? 0),
                ];
            }
        }

        $payload = json_decode($responseJson, true);
        if (!is_array($payload)) {
            $payload = [];
        }
        $flowToken = trim((string)($payload['flow_token'] ?? ''));
        $parsedToken = sk_wa_flow_parse_correlation_token($flowToken);

        // 2. Deterministic 4-tier correlation strategy (strictly enforcing tenant boundary)
        $campaignMsg = null;
        $campaign = null;
        $flowId = 0;
        $flowRow = null;
        $campaignSource = 'unmapped_webhook';
        $deliveryMode = 'template';
        $status = 'completed';

        // Tier A: Verified signed fc| token with message_ref_id or campaign_id
        if ($parsedToken['sig_valid'] && !$parsedToken['tampered']) {
            // Tenant guard: token tenant must match webhook tenant (when tenantId known)
            $tokenTenant = (int)$parsedToken['tenant_id'];
            if ($tenantId === 0 || $tokenTenant === $tenantId) {
                if ($parsedToken['message_ref_id'] > 0) {
                    $q = $this->db->where('id', (int)$parsedToken['message_ref_id']);
                    if ($tenantId > 0) {
                        $q->where('tenant_id', $tenantId);
                    }
                    $campaignMsg = $q->get('flow_campaign_messages')->row_array();
                }
                if (!$campaignMsg && $parsedToken['campaign_id'] > 0) {
                    $campaign = $this->get_campaign((int)$parsedToken['campaign_id'], $tenantId, false);
                }
                if ((int)$parsedToken['flow_id'] > 0) {
                    $flowId = (int)$parsedToken['flow_id'];
                }
            }
        }

        // Tier B: Outbound context.id (wamid) lookup
        if (!$campaignMsg && $contextWamid !== '') {
            $q = $this->db->where('wamid', $contextWamid);
            if ($tenantId > 0) {
                $q->where('tenant_id', $tenantId);
            }
            $campaignMsg = $q->get('flow_campaign_messages')->row_array();
            if (!$campaignMsg && $this->db->table_exists('wa_flow_campaign_recipients')) {
                $legRec = $this->db->where('wamid', $contextWamid)->get('wa_flow_campaign_recipients')->row_array();
                if ($legRec) {
                    $legCamp = $this->get_campaign((int)$legRec['campaign_id'], $tenantId);
                    if ($legCamp) {
                        $campaign = $legCamp;
                        $flowId = (int)$legCamp['flow_id'];
                        $campaignSource = 'flow_campaign';
                    }
                }
            }
        }

        // Tier C: Flow token match in flow_campaign_messages (supports legacy fs|/tpl| tokens)
        if (!$campaignMsg && $flowToken !== '' && empty($parsedToken['tampered'])) {
            $q = $this->db->where('flow_token', $flowToken);
            if ($tenantId > 0) {
                $q->where('tenant_id', $tenantId);
            }
            $campaignMsg = $q->order_by('id', 'DESC')->limit(1)->get('flow_campaign_messages')->row_array();
        }

        // Tier D: Unambiguous recent outbound message for (tenant_id, phone) within last 30 days
        if (!$campaignMsg && !$campaign && $peer !== '' && $tenantId > 0) {
            $cutoff = date('Y-m-d H:i:s', strtotime('-30 days'));
            $campaignMsg = $this->db->where('tenant_id', $tenantId)
                ->where('customer_phone', $peer)
                ->where('created_at >=', $cutoff)
                ->order_by('id', 'DESC')
                ->limit(1)
                ->get('flow_campaign_messages')
                ->row_array();
        }

        if ($campaignMsg) {
            $tenantId = $tenantId > 0 ? $tenantId : (int)($campaignMsg['tenant_id'] ?? 0);
            if (!$campaign && !empty($campaignMsg['campaign_id'])) {
                $campaign = $this->get_campaign((int)$campaignMsg['campaign_id'], $tenantId, false);
            }
            $flowId = $flowId > 0 ? $flowId : (int)($campaignMsg['flow_id'] ?? 0);
            $campaignSource = (string)($campaignMsg['campaign_source'] ?? 'flow_campaign');
            $deliveryMode = (string)($campaignMsg['delivery_mode'] ?? 'template');
        } elseif ($campaign) {
            $flowId = $flowId > 0 ? $flowId : (int)($campaign['flow_id'] ?? 0);
            $campaignSource = 'flow_campaign';
            $deliveryMode = (string)($campaign['delivery_mode'] ?? 'template');
        } elseif (!empty($parsedToken['tampered']) || ($flowToken !== '' && !$campaignMsg && !$campaign)) {
            $status = 'unlinked';
        }

        // Lookup legacy wa_flow_submissions only for same tenant & phone if flowId still 0
        if ($flowId < 1 && $tenantId > 0 && $peer !== '' && $this->db->table_exists('wa_flow_submissions')) {
            $legSub = $this->db->where('vendor_id', $tenantId)
                ->where('contact_phone', $peer)
                ->order_by('id', 'DESC')
                ->limit(1)
                ->get('wa_flow_submissions')
                ->row_array();
            if ($legSub && !empty($legSub['flow_id'])) {
                $flowId = (int)$legSub['flow_id'];
            }
        }

        if ($flowId > 0) {
            $flowRow = $this->db->where('id', $flowId)
                ->where('vendor_id', $tenantId > 0 ? $tenantId : 0)
                ->get('wa_flows')
                ->row_array();
            if (!$flowRow && $tenantId > 0) {
                // Only use flow row if owned by same tenant
                $flowId = 0;
            }
        }

        $builderJson = ($flowRow && !empty($flowRow['builder_json']))
            ? json_decode((string)$flowRow['builder_json'], true)
            : null;
        if (!is_array($builderJson)) {
            $builderJson = null;
        }

        $customerName = trim((string)($params['customer_name'] ?? ''));
        if ($customerName === '' && $campaignMsg) {
            $customerName = trim((string)($campaignMsg['customer_name'] ?? ''));
        }
        if ($customerName === '' && !empty($payload['full_name'])) {
            $customerName = trim((string)$payload['full_name']);
        } elseif ($customerName === '' && !empty($payload['name'])) {
            $customerName = trim((string)$payload['name']);
        }

        $userId = $campaignMsg && !empty($campaignMsg['user_id']) ? (int)$campaignMsg['user_id'] : null;
        if ($userId === null && $peer !== '' && $tenantId > 0 && $this->db->table_exists('users')) {
            $last10 = strlen($peer) >= 10 ? substr($peer, -10) : $peer;
            $uQuery = $this->db->select('id, name');
            if ($this->db->field_exists('vendor_id', 'users')) {
                $uQuery->where('vendor_id', $tenantId);
            }
            $uRow = $uQuery->like('phone', $last10)->limit(1)->get('users')->row_array();
            if ($uRow) {
                $userId = (int)$uRow['id'];
                if ($customerName === '' && !empty($uRow['name'])) {
                    $customerName = (string)$uRow['name'];
                }
            }
        }

        $uid = $this->make_submission_uid();
        $insertSub = [
            'submission_uid'      => $uid,
            'tenant_id'           => $tenantId,
            'campaign_id'         => $campaign ? (int)$campaign['id'] : null,
            'campaign_message_id' => $campaignMsg ? (int)$campaignMsg['id'] : null,
            'flow_id'             => $flowId,
            'flow_name'           => $flowRow ? (string)($flowRow['name'] ?? '') : ($campaign ? (string)($campaign['flow_name'] ?? '') : ''),
            'meta_flow_id'        => $flowRow ? ($flowRow['meta_flow_id'] ?? null) : ($campaign ? ($campaign['meta_flow_id'] ?? null) : null),
            'user_id'             => $userId,
            'customer_name'       => $customerName,
            'customer_phone'      => $peer,
            'phone_number_id'     => !empty($params['phone_number_id']) ? (string)$params['phone_number_id'] : null,
            'inbound_wamid'       => $inboundWamid !== '' ? $inboundWamid : null,
            'outbound_wamid'      => $contextWamid !== '' ? $contextWamid : ($campaignMsg['wamid'] ?? null),
            'flow_token'          => $flowToken !== '' ? substr($flowToken, 0, 255) : null,
            'campaign_source'     => $campaignSource,
            'delivery_mode'       => $deliveryMode,
            'status'              => $status,
            'is_complete'         => $status === 'partial' ? 0 : 1,
            'conversation_id'     => !empty($params['conversation_id']) ? (int)$params['conversation_id'] : null,
            'raw_response_json'   => $responseJson,
            'raw_webhook_json'    => $rawWebhookJson !== '' ? $rawWebhookJson : null,
            'submitted_at'        => $submittedAt,
            'created_at'          => $now,
            'updated_at'          => $now,
        ];

        $this->db->insert('flow_submissions', $insertSub);
        $submissionId = (int)$this->db->insert_id();

        // Parse & store screen-wise answers
        $mapped = sk_wa_flow_map_response_to_screens($builderJson, $payload);
        foreach ($mapped['screens'] as $scr) {
            $this->db->insert('flow_screen_responses', [
                'submission_id' => $submissionId,
                'tenant_id'     => $tenantId,
                'flow_id'       => $flowId,
                'screen_order'  => (int)$scr['screen_order'],
                'screen_id'     => (string)$scr['screen_id'],
                'screen_title'  => (string)$scr['screen_title'],
                'answers_json'  => json_encode($scr['answers'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'completed'     => 1,
                'created_at'    => $now,
            ]);
            $screenRespId = (int)$this->db->insert_id();
            foreach ($scr['items'] as $ans) {
                $this->db->insert('flow_submission_answers', [
                    'submission_id'      => $submissionId,
                    'screen_response_id' => $screenRespId,
                    'tenant_id'          => $tenantId,
                    'campaign_id'        => $campaign ? (int)$campaign['id'] : null,
                    'flow_id'            => $flowId,
                    'screen_id'          => (string)$ans['screen_id'],
                    'screen_title'       => (string)$ans['screen_title'],
                    'field_key'          => (string)$ans['field_key'],
                    'field_label'        => (string)$ans['field_label'],
                    'field_type'         => (string)$ans['field_type'],
                    'answer_value'       => (string)$ans['answer_value'],
                    'answer_display'     => (string)$ans['answer_display'],
                    'sort_order'         => (int)$ans['sort_order'],
                    'created_at'         => $now,
                ]);
            }
        }

        // Mirror into legacy wa_flow_submissions cleanly
        if ($this->db->table_exists('wa_flow_submissions')) {
            $this->db->insert('wa_flow_submissions', [
                'vendor_id'     => $tenantId,
                'flow_id'       => $flowId > 0 ? $flowId : null,
                'meta_flow_id'  => $insertSub['meta_flow_id'],
                'contact_phone' => substr($peer, 0, 32),
                'flow_token'    => $insertSub['flow_token'],
                'payload_json'  => $responseJson,
                'status'        => 'completed',
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }

        if ($campaign) {
            $this->recalculate_campaign_stats((int)$campaign['id']);
        }

        return [
            'ok'             => true,
            'duplicate'      => false,
            'submission_id'  => $submissionId,
            'submission_uid' => $uid,
            'campaign_id'    => $campaign ? (int)$campaign['id'] : 0,
            'flow_id'        => $flowId,
            'tenant_id'      => $tenantId,
        ];
    }

    /**
     * Aggregated KPI cards & chart dataset for Flow Campaigns Dashboard.
     */
    public function dashboard_metrics(int $tenantId, array $filters = []): array {
        $this->sync_legacy_campaigns($tenantId);
        $filterTenantId = !empty($filters['tenant_id']) ? (int)$filters['tenant_id'] : null;

        $this->db->from('flow_campaigns');
        $this->_apply_tenant($tenantId, 'tenant_id', $filterTenantId);
        if (!empty($filters['flow_id'])) {
            $this->db->where('flow_id', (int)$filters['flow_id']);
        }
        $camps = $this->db->order_by('id', 'DESC')->get()->result_array();

        $totalCamps = count($camps);
        $sent = 0;
        $delivered = 0;
        $read = 0;
        $failed = 0;
        $completed = 0;
        foreach ($camps as $c) {
            $sent += (int)($c['sent_count'] ?? 0);
            $delivered += (int)($c['delivered_count'] ?? 0);
            $read += (int)($c['read_count'] ?? 0);
            $failed += (int)($c['failed_count'] ?? 0);
            $completed += (int)($c['completed_submissions_count'] ?? 0);
        }

        // Also count total completed submissions across tenant (including standalone/direct)
        $this->db->from('flow_submissions');
        $this->_apply_tenant($tenantId, 'tenant_id', $filterTenantId);
        $this->db->where('is_complete', 1);
        $allCompletedSubs = (int)$this->db->count_all_results();

        $this->db->from('flow_submissions');
        $this->_apply_tenant($tenantId, 'tenant_id', $filterTenantId);
        $this->db->where('is_complete', 0);
        $incompleteSubs = (int)$this->db->count_all_results();

        $convBase = $delivered > 0 ? $delivered : $sent;
        $conversionRate = $convBase > 0 ? round(($completed / $convBase) * 100, 1) : 0.0;

        $series = [];
        foreach (array_slice($camps, 0, 10) as $c) {
            $cSent = (int)($c['sent_count'] ?? 0);
            $cDel = (int)($c['delivered_count'] ?? 0);
            $cRead = (int)($c['read_count'] ?? 0);
            $cFail = (int)($c['failed_count'] ?? 0);
            $cComp = (int)($c['completed_submissions_count'] ?? 0);
            $cBase = $cDel > 0 ? $cDel : $cSent;
            $series[] = [
                'id'         => (int)$c['id'],
                'name'       => (string)$c['name'],
                'sent'       => $cSent,
                'delivered'  => $cDel,
                'read'       => $cRead,
                'failed'     => $cFail,
                'completed'  => $cComp,
                'conversion' => $cBase > 0 ? round(($cComp / $cBase) * 100, 1) : 0.0,
            ];
        }

        return [
            'campaigns'             => $camps,
            'total_campaigns'       => $totalCamps,
            'total_sent'            => $sent,
            'delivered'             => $delivered,
            'read'                  => $read,
            'failed'                => $failed,
            'completed_submissions' => max($completed, $allCompletedSubs),
            'campaign_completed'    => $completed,
            'incomplete_submissions'=> $incompleteSubs,
            'conversion_rate'       => $conversionRate,
            'chart_series'          => array_reverse($series),
        ];
    }

    /** Apply combined filters to flow_submissions query (always AND-combined + tenant-enforced). */
    private function _apply_response_filters(int $tenantId, array $filters): void {
        $filterTenant = !empty($filters['tenant_id']) ? (int)$filters['tenant_id'] : null;
        $this->_apply_tenant($tenantId, 'fs.tenant_id', $filterTenant);

        if (!empty($filters['campaign_id'])) {
            $cid = (int)$filters['campaign_id'];
            $this->db->group_start()
                ->where('fs.campaign_id', $cid)
                ->or_where('fc.legacy_campaign_id', $cid)
                ->group_end();
        }
        if (!empty($filters['flow_id'])) {
            $this->db->where('fs.flow_id', (int)$filters['flow_id']);
        }
        if (!empty($filters['customer_name'])) {
            $this->db->like('fs.customer_name', trim((string)$filters['customer_name']));
        }
        if (!empty($filters['phone'])) {
            $digits = preg_replace('/\D+/', '', (string)$filters['phone']) ?? '';
            $this->db->like('fs.customer_phone', $digits !== '' ? $digits : trim((string)$filters['phone']));
        }
        if (!empty($filters['status'])) {
            $this->db->where('fs.status', strtolower(trim((string)$filters['status'])));
        }
        $completion = strtolower(trim((string)($filters['completion'] ?? '')));
        if ($completion === 'complete') {
            $this->db->where('fs.is_complete', 1);
        } elseif ($completion === 'incomplete') {
            $this->db->where('fs.is_complete', 0);
        }
        if (!empty($filters['date_from'])) {
            $df = substr(trim((string)$filters['date_from']), 0, 10) . ' 00:00:00';
            $this->db->where('fs.submitted_at >=', $df);
        }
        if (!empty($filters['date_to'])) {
            $dt = substr(trim((string)$filters['date_to']), 0, 10) . ' 23:59:59';
            $this->db->where('fs.submitted_at <=', $dt);
        }
        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            $this->db->group_start()
                ->like('fs.submission_uid', $search)
                ->or_like('fs.customer_name', $search)
                ->or_like('fs.customer_phone', $search)
                ->or_like('fs.flow_name', $search)
                ->or_like('fc.name', $search)
                ->or_like('fs.raw_response_json', $search)
                ->group_end();
        }
    }

    /**
     * Paginated, filtered, sortable Flow responses listing (multi-tenant safe).
     *
     * @return array{rows:list<array>,total:int,page:int,per_page:int,total_pages:int}
     */
    public function list_responses(int $tenantId, array $filters = [], int $page = 1, int $perPage = 25): array {
        $allowedSizes = [10, 25, 50, 100];
        if (!in_array($perPage, $allowedSizes, true)) {
            $perPage = 25;
        }
        $page = max(1, $page);

        $this->db->from('flow_submissions fs');
        $this->db->join('flow_campaigns fc', 'fc.id = fs.campaign_id', 'left');
        $this->_apply_response_filters($tenantId, $filters);
        $total = (int)$this->db->count_all_results();

        $totalPages = max(1, (int)ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;
        $sortDir = strtolower((string)($filters['sort'] ?? 'newest')) === 'oldest' ? 'ASC' : 'DESC';

        $this->db->select('fs.*, fc.name AS campaign_name, fc.campaign_code, fc.legacy_campaign_id, v.business_name AS tenant_name');
        $this->db->from('flow_submissions fs');
        $this->db->join('flow_campaigns fc', 'fc.id = fs.campaign_id', 'left');
        $this->db->join('vendors v', 'v.id = fs.tenant_id', 'left');
        $this->_apply_response_filters($tenantId, $filters);
        $this->db->order_by('fs.submitted_at', $sortDir)->order_by('fs.id', $sortDir);
        $this->db->limit($perPage, $offset);
        $rows = $this->db->get()->result_array();

        return [
            'rows'        => $rows,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /** Fetch all filtered rows (up to 5000) with decoded answers for CSV/Excel export. */
    public function list_responses_for_export(int $tenantId, array $filters = [], int $limit = 5000): array {
        $sortDir = strtolower((string)($filters['sort'] ?? 'newest')) === 'oldest' ? 'ASC' : 'DESC';
        $this->db->select('fs.*, fc.name AS campaign_name, fc.campaign_code, v.business_name AS tenant_name');
        $this->db->from('flow_submissions fs');
        $this->db->join('flow_campaigns fc', 'fc.id = fs.campaign_id', 'left');
        $this->db->join('vendors v', 'v.id = fs.tenant_id', 'left');
        $this->_apply_response_filters($tenantId, $filters);
        $this->db->order_by('fs.submitted_at', $sortDir)->order_by('fs.id', $sortDir);
        $this->db->limit($limit);
        $rows = $this->db->get()->result_array();
        if (!$rows) {
            return [];
        }
        $ids = array_map(static function ($r) {
            return (int)$r['id'];
        }, $rows);
        $ansRows = $this->db->where_in('submission_id', $ids)
            ->order_by('sort_order', 'ASC')
            ->get('flow_submission_answers')
            ->result_array();
        $bySub = [];
        foreach ($ansRows as $a) {
            $bySub[(int)$a['submission_id']][] = $a;
        }
        foreach ($rows as &$r) {
            $r['answers'] = $bySub[(int)$r['id']] ?? [];
        }
        unset($r);
        return $rows;
    }

    /** Full single-response detail view with screens, answers & conversation history (strictly tenant-scoped). */
    public function get_response_detail(int $submissionId, int $tenantId = 0): ?array {
        $this->db->select('fs.*, fc.name AS campaign_name, fc.campaign_code, fc.legacy_campaign_id, fc.delivery_mode AS camp_delivery_mode, fc.template_name AS camp_template_name, fc.status AS campaign_status, f.name AS current_flow_name, v.business_name AS tenant_name');
        $this->db->from('flow_submissions fs');
        $this->db->join('flow_campaigns fc', 'fc.id = fs.campaign_id', 'left');
        $this->db->join('wa_flows f', 'f.id = fs.flow_id', 'left');
        $this->db->join('vendors v', 'v.id = fs.tenant_id', 'left');
        $this->db->where('fs.id', $submissionId);
        $this->_apply_tenant($tenantId, 'fs.tenant_id');
        $sub = $this->db->get()->row_array();
        if (!$sub) {
            return null;
        }
        $screens = $this->db->where('submission_id', $submissionId)
            ->order_by('screen_order', 'ASC')
            ->get('flow_screen_responses')
            ->result_array();
        $answers = $this->db->where('submission_id', $submissionId)
            ->order_by('sort_order', 'ASC')
            ->get('flow_submission_answers')
            ->result_array();

        $byScreen = [];
        foreach ($answers as $ans) {
            $byScreen[(int)($ans['screen_response_id'] ?? 0)][] = $ans;
        }
        foreach ($screens as &$scr) {
            $scr['items'] = $byScreen[(int)$scr['id']] ?? [];
        }
        unset($scr);

        // Fetch related WhatsApp conversation messages (tenant-scoped!)
        $messages = [];
        $subTenant = (int)($sub['tenant_id'] ?? 0);
        if (!empty($sub['conversation_id']) && $this->db->table_exists('wa_cloud_messages')) {
            $q = $this->db->where('conversation_id', (int)$sub['conversation_id']);
            if ($subTenant > 0 && $this->db->field_exists('vendor_id', 'wa_cloud_messages')) {
                $q->where('vendor_id', $subTenant);
            }
            $messages = $q->order_by('id', 'ASC')->limit(50)->get('wa_cloud_messages')->result_array();
        } elseif (!empty($sub['customer_phone']) && $this->db->table_exists('wa_cloud_conversations')) {
            $cq = $this->db->where('phone', (string)$sub['customer_phone']);
            if ($subTenant > 0 && $this->db->field_exists('vendor_id', 'wa_cloud_conversations')) {
                $cq->where('vendor_id', $subTenant);
            }
            $conv = $cq->order_by('id', 'DESC')->limit(1)->get('wa_cloud_conversations')->row_array();
            if ($conv) {
                $messages = $this->db->where('conversation_id', (int)$conv['id'])
                    ->order_by('id', 'ASC')
                    ->limit(50)
                    ->get('wa_cloud_messages')
                    ->result_array();
            }
        }

        return [
            'submission' => $sub,
            'screens'    => $screens,
            'answers'    => $answers,
            'messages'   => $messages,
        ];
    }

    /** Campaign-wise report data: campaign overview, metrics, conversion rate, & submissions list. */
    public function get_campaign_report(int $campaignIdOrLegacy, int $tenantId = 0): ?array {
        $camp = $this->get_campaign($campaignIdOrLegacy, $tenantId);
        if (!$camp) {
            return null;
        }
        $cid = (int)$camp['id'];
        $this->recalculate_campaign_stats($cid);
        $camp = $this->get_campaign($cid, $tenantId, false) ?: $camp;

        $sent = (int)($camp['sent_count'] ?? 0);
        $delivered = (int)($camp['delivered_count'] ?? 0);
        $completed = (int)($camp['completed_submissions_count'] ?? 0);
        $base = $delivered > 0 ? $delivered : $sent;
        $conversion = $base > 0 ? round(($completed / $base) * 100, 1) : 0.0;

        $submissions = $this->db->where('campaign_id', $cid);
        $this->_apply_tenant($tenantId, 'tenant_id');
        $submissions = $this->db->order_by('submitted_at', 'DESC')->get('flow_submissions')->result_array();

        $messages = $this->db->where('campaign_id', $cid);
        $this->_apply_tenant($tenantId, 'tenant_id');
        $messages = $this->db->order_by('id', 'ASC')->get('flow_campaign_messages')->result_array();

        return [
            'campaign'        => $camp,
            'conversion_rate' => $conversion,
            'submissions'     => $submissions,
            'messages'        => $messages,
        ];
    }
}
