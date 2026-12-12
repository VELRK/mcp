<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'controllers/admin/Sk_Base.php';

class Wishlists extends Sk_Base {

    public function index() {
        $search = $this->input->get('search', TRUE);
        $page   = max(1, (int)($this->input->get('page') ?? 1));
        $limit  = 20;
        $offset = ($page - 1) * $limit;
        $vid    = $this->scoped_vendor_id();

        $this->db->select('w.id, w.created_at, u.name AS user_name, u.email AS user_email, p.name AS product_name, p.thumbnail, p.price, p.sale_price, p.id AS product_id')
                 ->from('wishlist w')
                 ->join('users u', 'u.id = w.user_id', 'left')
                 ->join('products p', 'p.id = w.product_id', 'left');

        if ($vid > 0) {
            $this->db->where('p.vendor_id', $vid);
        }
        if ($search) {
            $this->db->group_start()
                     ->like('u.name', $search)
                     ->or_like('u.email', $search)
                     ->or_like('p.name', $search)
                     ->group_end();
        }

        $total = $this->db->count_all_results('', FALSE);

        $wishlists = $this->db->order_by('w.created_at', 'DESC')
                               ->limit($limit, $offset)
                               ->get()->result_array();

        $data['title']     = 'Wishlists';
        $data['wishlists'] = $wishlists;
        $data['total']     = $total;
        $data['page']      = $page;
        $data['limit']     = $limit;
        $data['search']    = $search;
        $this->render('wishlists/list', $data);
    }

    public function delete($id) {
        $id = (int)$id;
        $vid = $this->scoped_vendor_id();
        $row = $this->db
            ->select('w.id, p.vendor_id AS product_vendor_id')
            ->from('wishlist w')
            ->join('products p', 'p.id = w.product_id', 'left')
            ->where('w.id', $id)
            ->get()->row_array();
        if (!$row || ($vid > 0 && (int)($row['product_vendor_id'] ?? 0) !== $vid)) {
            return $this->json(['success' => false, 'message' => 'Not found'], 404);
        }
        $this->db->where('id', $id)->delete('wishlist');
        $this->json(['success' => true]);
    }

    public function delete_user($user_id) {
        $userId = (int)$user_id;
        $vid = $this->scoped_vendor_id();
        if ($vid > 0) {
            $prodRows = $this->db->select('id')->where('vendor_id', $vid)->get('products')->result_array();
            $prodIds = array_column($prodRows, 'id');
            if (empty($prodIds)) {
                return $this->json(['success' => true]);
            }
            $this->db->where('user_id', $userId)->where_in('product_id', $prodIds)->delete('wishlist');
            return $this->json(['success' => true]);
        }
        $this->db->where('user_id', $userId)->delete('wishlist');
        $this->json(['success' => true]);
    }
}
