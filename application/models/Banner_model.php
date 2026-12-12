<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Banner_model extends CI_Model {

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    protected function _apply_vendor_scope(?int $vendor_id): void
    {
        $vid = (int)($vendor_id ?? 0);
        if ($vid > 0 && $this->db->field_exists('vendor_id', 'banners')) {
            $this->db->where('vendor_id', $vid);
        }
    }

    public function get_all($status = null, ?int $vendor_id = null)
    {
        $this->_apply_vendor_scope($vendor_id);
        if ($status !== null) {
            $this->db->where('status', $status);
        }
        $this->db->order_by('created_at', 'DESC');
        return $this->db->get('banners')->result();
    }

    public function get_all_for_admin(?int $vendor_id = null)
    {
        $this->_apply_vendor_scope($vendor_id);
        $this->db->order_by('created_at', 'DESC');
        return $this->db->get('banners')->result();
    }

    public function get_by_id($id, ?int $vendor_id = null)
    {
        $this->db->where('id', (int)$id);
        $this->_apply_vendor_scope($vendor_id);
        return $this->db->get('banners')->row();
    }

    public function create($data)
    {
        $this->db->insert('banners', $data);
        return $this->db->insert_id();
    }

    public function update($id, $data, ?int $vendor_id = null)
    {
        $this->db->where('id', (int)$id);
        $this->_apply_vendor_scope($vendor_id);
        return $this->db->update('banners', $data);
    }

    public function delete($id, ?int $vendor_id = null)
    {
        $this->db->where('id', (int)$id);
        $this->_apply_vendor_scope($vendor_id);
        return $this->db->delete('banners');
    }

    public function get_active(?int $vendor_id = null)
    {
        $this->_apply_vendor_scope($vendor_id);
        $this->db->where('status', 'active');
        $this->db->order_by('created_at', 'ASC');
        return $this->db->get('banners')->result();
    }
}

