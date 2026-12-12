<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH . 'controllers/admin/Sk_Base.php';

class Reviews extends Sk_Base {

    private function _owned_review(int $id): ?array {
        $review = $this->db
            ->select('r.*, p.vendor_id AS product_vendor_id')
            ->from('reviews r')
            ->join('products p', 'p.id = r.product_id', 'left')
            ->where('r.id', $id)
            ->get()->row_array();
        if (!$review) {
            return null;
        }
        $vid = $this->scoped_vendor_id();
        if ($vid > 0 && (int)($review['product_vendor_id'] ?? 0) !== $vid) {
            return null;
        }
        return $review;
    }

    public function index() {
        $status = $this->input->get('status') ?: 'pending';
        $vid    = $this->scoped_vendor_id();
        $data['title']   = 'Product Reviews';
        $data['status']  = $status;
        $this->db
            ->select('r.*, p.name AS product_name, u.name AS user_name, u.email AS user_email')
            ->from('reviews r')
            ->join('products p', 'p.id = r.product_id', 'left')
            ->join('users u',    'u.id = r.user_id',    'left')
            ->where('r.status', $status);
        if ($vid > 0) {
            $this->db->where('p.vendor_id', $vid);
        }
        $data['reviews'] = $this->db->order_by('r.created_at', 'DESC')->get()->result_array();

        // Attach media if table exists
        if (!empty($data['reviews']) && $this->db->table_exists('review_media')) {
            $ids = array_column($data['reviews'], 'id');
            $mediaRows = $this->db->where_in('review_id', $ids)->order_by('sort_order', 'ASC')->get('review_media')->result_array();
            $map = [];
            foreach ($mediaRows as $m) {
                $map[(int)$m['review_id']][] = $m;
            }
            foreach ($data['reviews'] as &$rev) {
                $rev['media'] = $map[(int)$rev['id']] ?? [];
            }
            unset($rev);
        }

        $data['counts'] = [];
        foreach (['pending','approved','rejected'] as $s) {
            $this->db->from('reviews r')->join('products p', 'p.id = r.product_id', 'left')->where('r.status', $s);
            if ($vid > 0) {
                $this->db->where('p.vendor_id', $vid);
            }
            $data['counts'][$s] = (int)$this->db->count_all_results();
        }
        $this->render('reviews/list', $data);
    }

    public function approve($id) {
        $this->_set_status($id, 'approved');
    }

    public function reject($id) {
        $this->_set_status($id, 'rejected');
    }

    public function delete($id) {
        $review = $this->_owned_review((int)$id);
        if (!$review) return $this->json(['success' => false], 404);
        $productId = (int)$review['product_id'];
        // Remove media files
        if ($this->db->table_exists('review_media')) {
            $media = $this->db->where('review_id', (int)$id)->get('review_media')->result_array();
            foreach ($media as $m) {
                $full = FCPATH . $m['file_path'];
                if (!empty($m['file_path']) && is_file($full)) {
                    @unlink($full);
                }
            }
            $this->db->where('review_id', (int)$id)->delete('review_media');
        }
        $this->db->where('id', (int)$id)->delete('reviews');
        $this->_recalc_rating_by_product($productId);
        $this->json(['success' => true]);
    }

    private function _set_status($id, $status) {
        $review = $this->_owned_review((int)$id);
        if (!$review) return $this->json(['success' => false], 404);
        $this->db->where('id', (int)$id)->update('reviews', ['status' => $status]);
        $this->_recalc_rating_by_product($review['product_id']);
        // Clear storefront review cache so media shows after approve
        $pid = (int)$review['product_id'];
        foreach (['reviews_v3_' . $pid, 'reviews_v2_' . $pid] as $cacheKey) {
            $cacheFile = APPPATH . 'cache/api/' . preg_replace('/[^a-z0-9_-]/', '_', strtolower($cacheKey)) . '.json';
            if (is_file($cacheFile)) {
                @unlink($cacheFile);
            }
        }
        $this->json(['success' => true, 'status' => $status]);
    }

    private function _recalc_rating_by_product($product_id) {
        $row = $this->db
            ->select('AVG(rating) AS avg_r, COUNT(*) AS cnt')
            ->where('product_id', $product_id)
            ->where('status', 'approved')
            ->get('reviews')->row_array();
        $this->db->where('id', $product_id)->update('products', [
            'avg_rating'   => round($row['avg_r'] ?? 0, 2),
            'review_count' => (int)($row['cnt'] ?? 0),
        ]);
    }

    private function _recalc_rating($review_id) {
        $r = $this->db->where('id', $review_id)->get('reviews')->row_array();
        if ($r) $this->_recalc_rating_by_product($r['product_id']);
    }
}
