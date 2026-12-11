<?php
$this->load->view('admin/partials/pagination', [
    'total'            => (int)($total ?? 0),
    'page'             => (int)($page ?? 1),
    'limit'            => (int)($limit ?? 50),
    'base_url'         => site_url('shopkart/products'),
    'query_params'     => is_array($filters ?? null) ? $filters : [],
    'per_page_options' => [15, 25, 50, 100],
    'ajax_link_class'  => 'sk-product-page-link',
    'entity_label'     => 'products',
]);
