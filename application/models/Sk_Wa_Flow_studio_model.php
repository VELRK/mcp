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
}
