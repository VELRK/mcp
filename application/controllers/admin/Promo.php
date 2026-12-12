<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'controllers/admin/Sk_Base.php';

class Promo extends Sk_Base {

    public function index() {
        $vid = $this->scoped_vendor_id();
        $data['title']  = 'Promo Codes - Talk AI Pilot Admin';
        $data['promos'] = $this->Sk_Promo_model->get_all(20, 0, $vid > 0 ? $vid : null);
        $this->render('promo/list', $data);
    }

    public function store() {
        $vid = $this->scoped_vendor_id();
        $data = [
            'code'           => $this->input->post('code', TRUE),
            'description'    => $this->input->post('description', TRUE),
            'type'           => $this->input->post('type'),
            'value'          => $this->input->post('value'),
            'min_order'      => $this->input->post('min_order') ?? 0,
            'max_discount'   => $this->input->post('max_discount') ?: null,
            'usage_limit'    => $this->input->post('usage_limit') ?: null,
            'per_user_limit' => $this->input->post('per_user_limit') ?? 1,
            'starts_at'      => $this->input->post('starts_at') ?: null,
            'expires_at'     => $this->input->post('expires_at') ?: null,
            'status'         => $this->input->post('status') ?? 1,
        ];
        if ($vid > 0) {
            $data['vendor_id'] = $vid;
        }
        $this->Sk_Promo_model->create($data);
        $this->json(['success' => true]);
    }

    public function edit($id) {
        $vid = $this->scoped_vendor_id();
        $promo = $this->Sk_Promo_model->get_by_id((int)$id, $vid > 0 ? $vid : null);
        if (!$promo) return $this->json(['success' => false, 'message' => 'Not found'], 404);
        $this->json(['success' => true, 'data' => $promo]);
    }

    public function update($id) {
        $vid = $this->scoped_vendor_id();
        $promo = $this->Sk_Promo_model->get_by_id((int)$id, $vid > 0 ? $vid : null);
        if (!$promo) return $this->json(['success' => false, 'message' => 'Not found'], 404);

        $data = [
            'code'           => $this->input->post('code', TRUE),
            'description'    => $this->input->post('description', TRUE),
            'type'           => $this->input->post('type'),
            'value'          => $this->input->post('value'),
            'min_order'      => $this->input->post('min_order') ?? 0,
            'max_discount'   => $this->input->post('max_discount') ?: null,
            'usage_limit'    => $this->input->post('usage_limit') ?: null,
            'per_user_limit' => $this->input->post('per_user_limit') ?? 1,
            'starts_at'      => $this->input->post('starts_at') ?: null,
            'expires_at'     => $this->input->post('expires_at') ?: null,
            'status'         => $this->input->post('status') ?? 1,
        ];
        $this->Sk_Promo_model->update((int)$id, $data, $vid > 0 ? $vid : null);
        $this->json(['success' => true]);
    }

    public function delete($id) {
        $vid = $this->scoped_vendor_id();
        $promo = $this->Sk_Promo_model->get_by_id((int)$id, $vid > 0 ? $vid : null);
        if (!$promo) return $this->json(['success' => false, 'message' => 'Not found'], 404);
        $this->Sk_Promo_model->delete((int)$id, $vid > 0 ? $vid : null);
        $this->json(['success' => true]);
    }
}
