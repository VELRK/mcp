<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Sk_Wa_Flow_studio_model extends CI_Model {

    public function __construct() {
        parent::__construct();
        $this->load->helper('sk_wa_flow_studio');
        sk_wa_flow_studio_ensure_schema();
    }

    public function list_flows(int $vendorId = 0): array {
        if ($vendorId > 0) {
            $this->db->where('vendor_id', $vendorId);
        }
        return $this->db->order_by('updated_at', 'DESC')->get('wa_flows')->result_array();
    }

    public function get(int $id, int $vendorId = 0): ?array {
        $this->db->where('id', $id);
        if ($vendorId > 0) {
            $this->db->where('vendor_id', $vendorId);
        }
        $row = $this->db->get('wa_flows')->row_array();
        return $row ?: null;
    }

    public function get_by_meta_id(string $metaFlowId, int $vendorId = 0): ?array {
        if ($metaFlowId === '') {
            return null;
        }
        $this->db->where('meta_flow_id', $metaFlowId);
        if ($vendorId > 0) {
            $this->db->where('vendor_id', $vendorId);
        }
        $row = $this->db->get('wa_flows')->row_array();
        return $row ?: null;
    }

    public function save(array $data, int $id = 0): int {
        $now = date('Y-m-d H:i:s');
        $data['updated_at'] = $now;
        if ($id > 0) {
            unset($data['created_at']);
            $this->db->where('id', $id)->update('wa_flows', $data);
            return $id;
        }
        $data['created_at'] = $now;
        $this->db->insert('wa_flows', $data);
        return (int)$this->db->insert_id();
    }

    public function delete(int $id, int $vendorId = 0): bool {
        $row = $this->get($id, $vendorId);
        if (!$row) {
            return false;
        }
        $this->db->where('flow_id', $id)->delete('wa_flow_versions');
        $this->db->where('id', $id)->delete('wa_flows');
        return true;
    }

    public function snapshot_version(int $flowId, ?int $adminId = null): void {
        $row = $this->get($flowId);
        if (!$row) {
            return;
        }
        $max = (int)$this->db->select_max('version_no')->where('flow_id', $flowId)->get('wa_flow_versions')->row()->version_no;
        $this->db->insert('wa_flow_versions', [
            'flow_id'        => $flowId,
            'version_no'     => $max + 1,
            'builder_json'   => $row['builder_json'] ?? null,
            'generated_json' => $row['generated_json'] ?? null,
            'meta_status'    => $row['meta_status'] ?? null,
            'created_by'     => $adminId,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
    }

    public function list_versions(int $flowId, int $limit = 30): array {
        if (!$this->db->table_exists('wa_flow_versions')) {
            return [];
        }
        return $this->db->where('flow_id', $flowId)
            ->order_by('version_no', 'DESC')
            ->limit($limit)
            ->get('wa_flow_versions')
            ->result_array();
    }

    public function get_version(int $flowId, int $versionId): ?array {
        if (!$this->db->table_exists('wa_flow_versions')) {
            return null;
        }
        $row = $this->db->where('flow_id', $flowId)->where('id', $versionId)->get('wa_flow_versions')->row_array();
        return $row ?: null;
    }

    public function restore_version(int $flowId, int $versionId, int $vendorId = 0, ?int $adminId = null): array {
        $flow = $this->get($flowId, $vendorId > 0 ? $vendorId : 0);
        if (!$flow) {
            return ['ok' => false, 'text' => 'Flow not found.'];
        }
        $ver = $this->get_version($flowId, $versionId);
        if (!$ver) {
            return ['ok' => false, 'text' => 'Version not found.'];
        }
        $builder = json_decode((string)($ver['builder_json'] ?? ''), true);
        if (!is_array($builder)) {
            return ['ok' => false, 'text' => 'Version builder JSON is invalid.'];
        }
        $this->snapshot_version($flowId, $adminId);
        $gen = sk_wa_flow_studio_generate_json($builder);
        $this->save([
            'builder_json'   => json_encode($builder, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'generated_json' => json_encode($gen['json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'meta_validation_errors' => $gen['ok'] ? null : json_encode($gen['errors'], JSON_UNESCAPED_UNICODE),
            'publish_status' => 'draft',
        ], $flowId);
        return ['ok' => true, 'text' => 'Restored version #' . (int)($ver['version_no'] ?? 0) . ' into the local draft.'];
    }

    public function list_submissions(int $vendorId, int $flowId = 0, int $limit = 100): array {
        if ($vendorId > 0) {
            $this->db->where('vendor_id', $vendorId);
        }
        if ($flowId > 0) {
            $this->db->where('flow_id', $flowId);
        }
        return $this->db->order_by('id', 'DESC')->limit($limit)->get('wa_flow_submissions')->result_array();
    }

    public function add_submission(array $row): int {
        $now = date('Y-m-d H:i:s');
        $row['created_at'] = $now;
        $row['updated_at'] = $now;
        $this->db->insert('wa_flow_submissions', $row);
        return (int)$this->db->insert_id();
    }

    public function list_campaigns(int $vendorId = 0): array {
        sk_wa_flow_studio_ensure_schema();
        $this->db->select('c.*, f.name AS flow_name, f.meta_status, f.meta_flow_id');
        $this->db->from('wa_flow_campaigns c');
        $this->db->join('wa_flows f', 'f.id = c.flow_id', 'left');
        if ($vendorId > 0) {
            $this->db->where('c.vendor_id', $vendorId);
        }
        return $this->db->order_by('c.id', 'DESC')->get()->result_array();
    }

    public function get_campaign(int $id, int $vendorId = 0): ?array {
        sk_wa_flow_studio_ensure_schema();
        $this->db->select('c.*, f.name AS flow_name, f.meta_status, f.meta_flow_id, f.builder_json, f.generated_json');
        $this->db->from('wa_flow_campaigns c');
        $this->db->join('wa_flows f', 'f.id = c.flow_id', 'left');
        $this->db->where('c.id', $id);
        if ($vendorId > 0) {
            $this->db->where('c.vendor_id', $vendorId);
        }
        $row = $this->db->get()->row_array();
        return $row ?: null;
    }

    /**
     * @param list<array{user_id?:int,phone:string,name?:string,payload?:array}> $recipients
     */
    public function create_campaign(string $name, int $flowId, array $recipients, int $vendorId = 0, array $extra = []): int {
        sk_wa_flow_studio_ensure_schema();
        $now = date('Y-m-d H:i:s');
        $total = count($recipients);
        $row = [
            'vendor_id'     => $vendorId > 0 ? $vendorId : 0,
            'name'          => $name,
            'flow_id'       => $flowId,
            'status'        => 'draft',
            'total'         => $total,
            'queued'        => $total,
            'sent'          => 0,
            'delivered'     => 0,
            'read_count'    => 0,
            'failed'        => 0,
            'created_at'    => $now,
            'updated_at'    => $now,
            'var_overrides' => $extra['var_overrides'] ?? null,
        ];
        $this->db->insert('wa_flow_campaigns', $row);
        $id = (int)$this->db->insert_id();
        foreach ($recipients as $r) {
            $this->db->insert('wa_flow_campaign_recipients', [
                'campaign_id'  => $id,
                'user_id'      => (int)($r['user_id'] ?? 0) ?: null,
                'phone'        => (string)($r['phone'] ?? ''),
                'name'         => (string)($r['name'] ?? ''),
                'status'       => 'queued',
                'payload_json' => isset($r['payload'])
                    ? json_encode($r['payload'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    : null,
                'updated_at'   => $now,
            ]);
        }
        return $id;
    }

    public function list_campaign_recipients(int $campaignId, int $limit = 200, int $offset = 0, string $status = ''): array {
        if ($status !== '') {
            $this->db->where('status', $status);
        }
        return $this->db->where('campaign_id', $campaignId)
            ->order_by('id', 'ASC')
            ->limit($limit, $offset)
            ->get('wa_flow_campaign_recipients')
            ->result_array();
    }

    public function next_queued_campaign_recipients(int $campaignId, int $limit = 20): array {
        return $this->db->where('campaign_id', $campaignId)
            ->where('status', 'queued')
            ->order_by('id', 'ASC')
            ->limit($limit)
            ->get('wa_flow_campaign_recipients')
            ->result_array();
    }

    public function update_campaign_recipient(int $id, array $data): void {
        $data['updated_at'] = date('Y-m-d H:i:s');
        $this->db->where('id', $id)->update('wa_flow_campaign_recipients', $data);
    }

    public function update_campaign_recipient_by_wamid(string $wamid, string $status, string $error = ''): void {
        if ($wamid === '' || !$this->db->table_exists('wa_flow_campaign_recipients')) {
            return;
        }
        $row = $this->db->where('wamid', $wamid)->get('wa_flow_campaign_recipients')->row_array();
        if (!$row) {
            return;
        }
        $allowed = ['sent', 'delivered', 'read', 'failed'];
        if (!in_array($status, $allowed, true)) {
            return;
        }
        $upd = ['status' => $status, 'updated_at' => date('Y-m-d H:i:s')];
        if ($error !== '') {
            $upd['error_text'] = $error;
        }
        $this->db->where('id', (int)$row['id'])->update('wa_flow_campaign_recipients', $upd);
        $this->recount_flow_campaign((int)$row['campaign_id']);
    }

    public function mark_flow_campaign_sending(int $id): void {
        $this->db->where('id', $id)->update('wa_flow_campaigns', [
            'status'     => 'sending',
            'started_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function recount_flow_campaign(int $id): array {
        $counts = [
            'queued'    => 0,
            'sent'      => 0,
            'delivered' => 0,
            'read'      => 0,
            'failed'    => 0,
        ];
        $rows = $this->db->select('status, COUNT(*) AS n', false)
            ->where('campaign_id', $id)
            ->group_by('status')
            ->get('wa_flow_campaign_recipients')
            ->result_array();
        foreach ($rows as $r) {
            $st = (string)($r['status'] ?? '');
            $n = (int)($r['n'] ?? 0);
            if ($st === 'read') {
                $counts['read'] += $n;
            } elseif (isset($counts[$st])) {
                $counts[$st] += $n;
            }
        }
        $total = array_sum($counts);
        $status = 'draft';
        if ($counts['queued'] > 0 && ($counts['sent'] + $counts['failed'] + $counts['delivered'] + $counts['read']) > 0) {
            $status = 'sending';
        } elseif ($counts['queued'] > 0) {
            $status = 'draft';
        } elseif ($counts['failed'] > 0 && ($counts['sent'] + $counts['delivered'] + $counts['read']) === 0) {
            $status = 'failed';
        } elseif ($total > 0) {
            $status = 'sent';
        }
        $upd = [
            'queued'     => $counts['queued'],
            'sent'       => $counts['sent'] + $counts['delivered'] + $counts['read'],
            'delivered'  => $counts['delivered'] + $counts['read'],
            'read_count' => $counts['read'],
            'failed'     => $counts['failed'],
            'total'      => $total,
            'status'     => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if ($counts['queued'] < 1 && $total > 0) {
            $upd['finished_at'] = date('Y-m-d H:i:s');
        }
        $this->db->where('id', $id)->update('wa_flow_campaigns', $upd);
        return $this->get_campaign($id) ?: $upd;
    }
}
