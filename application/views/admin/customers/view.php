<?php
$currency = sk_currency_symbol($settings);
$page_title = $customer['name'] ?? 'Customer';
$page_subtitle = $customer['email'] ?? ($customer['phone'] ?? 'Customer profile and order history');
$breadcrumb = [
    ['label' => 'Customers', 'url' => site_url('admin/customers')],
    $page_title,
];
$page_actions = '<a href="' . site_url('admin/customers/edit/'.$customer['id']) . '" class="btn btn-sm btn-primary"><i class="mdi mdi-pencil-outline me-1"></i>Edit</a>'
    . '<button type="button" class="btn btn-sm btn-label-danger" onclick="(function(){'
    . 'var name = ' . htmlspecialchars(json_encode($customer['name']), ENT_QUOTES) . ';'
    . 'var url = ' . htmlspecialchars(json_encode(site_url('admin/customers/delete/'.(int)$customer['id'])), ENT_QUOTES) . ';'
    . 'var listUrl = ' . htmlspecialchars(json_encode(site_url('admin/customers')), ENT_QUOTES) . ';'
    . 'if (!confirm(\'Permanently delete \\"\' + name + \'\\"?\\n\\n• Account, addresses, cart and reviews will be removed.\\n• Order history is KEPT for reports/invoices (customer link removed).\\n\\nThis cannot be undone.\')) return;'
    . '$.ajax({url:url,method:\'POST\',dataType:\'json\',success:function(res){if(res&&res.success){location.href=listUrl;}else{alert((res&&res.message)?res.message:\'Delete failed.\');}},error:function(xhr){var msg=\'Delete failed.\';try{var body=xhr.responseJSON||JSON.parse(xhr.responseText||\'{}\');if(body&&body.message)msg=body.message;}catch(e){}alert(msg);}});'
    . '})()"><i class="mdi mdi-trash-can-outline me-1"></i>Delete</button>'
    . '<a href="' . site_url('admin/customers') . '" class="btn btn-sm btn-light"><i class="mdi mdi-arrow-left me-1"></i>Back</a>';
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card sk-table-card mb-3">
      <div class="card-body text-center py-4">
        <div class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center fw-bold mb-3"
             style="width:72px;height:72px;font-size:28px;">
          <?= strtoupper(substr($customer['name'] ?: '?', 0, 1)) ?>
        </div>
        <h5 class="fw-bold mb-1"><?= htmlspecialchars($customer['name']) ?></h5>
        <p class="text-muted small mb-3"><?= htmlspecialchars($customer['email'] ?? '') ?></p>
        <div class="text-start border-top pt-3 small d-grid gap-2">
          <div><i class="mdi mdi-phone-outline me-2 text-muted"></i><?= htmlspecialchars($customer['phone'] ?? 'N/A') ?></div>
          <div><i class="mdi mdi-storefront-outline me-2 text-muted"></i>Shop vendor #<?= !empty($customer['vendor_id']) ? (int)$customer['vendor_id'] : '—' ?></div>
          <div><i class="mdi mdi-calendar-outline me-2 text-muted"></i>Joined <?= !empty($customer['created_at']) ? date('d M Y', strtotime($customer['created_at'])) : '-' ?></div>
          <?php if (!empty($customer['last_login'])): ?>
          <div><i class="mdi mdi-history me-2 text-muted"></i>Last login <?= date('d M Y H:i', strtotime($customer['last_login'])) ?></div>
          <?php endif; ?>
        </div>
        <div class="mt-3">
          <span class="badge <?= !empty($customer['status']) ? 'badge-label-success' : 'badge-label-danger' ?>">
            <?= !empty($customer['status']) ? 'Active Account' : 'Blocked' ?>
          </span>
        </div>
      </div>
    </div>

    <div class="card sk-table-card mb-3">
      <div class="card-header"><h5 class="card-title mb-0">Saved Addresses</h5></div>
      <div class="card-body p-0">
        <?php if (empty($addresses)): ?>
          <div class="sk-empty-state py-4"><i class="mdi mdi-map-marker-off-outline"></i>No saved addresses.</div>
        <?php else: ?>
          <ul class="list-group list-group-flush">
            <?php foreach ($addresses as $a): ?>
            <li class="list-group-item">
              <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                  <div class="fw-semibold"><?= htmlspecialchars($a['full_name'] ?? '') ?></div>
                  <div class="small text-muted">
                    <?= htmlspecialchars($a['line1'] ?? '') ?>
                    <?php if (!empty($a['line2'])): ?>, <?= htmlspecialchars($a['line2']) ?><?php endif; ?>
                    <br>
                    <?= htmlspecialchars(trim(($a['city'] ?? '') . ', ' . ($a['state'] ?? '') . ' ' . ($a['pincode'] ?? ''))) ?>
                    <br><?= htmlspecialchars($a['country'] ?? '') ?>
                    <?php if (!empty($a['phone'])): ?><br><?= htmlspecialchars($a['phone']) ?><?php endif; ?>
                  </div>
                </div>
                <div class="text-end">
                  <span class="badge badge-label-secondary"><?= htmlspecialchars(ucfirst($a['address_type'] ?? 'shipping')) ?></span>
                  <?php if (!empty($a['is_default'])): ?>
                    <span class="badge badge-label-primary">Default</span>
                  <?php endif; ?>
                </div>
              </div>
            </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card sk-table-card">
      <div class="card-header">
        <h5 class="card-title mb-0">Order History</h5>
        <span class="badge badge-label-secondary"><?= count($orders) ?> orders</span>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Order #</th><th>Total</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
              <?php foreach ($orders as $o): ?>
              <tr>
                <td><a href="<?= site_url('admin/orders/view/'.$o['id']) ?>" class="fw-semibold text-decoration-none">
                  #<?= htmlspecialchars($o['order_number']) ?>
                </a></td>
                <td class="fw-semibold"><?= $currency . number_format($o['total'], 2) ?></td>
                <td><span class="badge badge-<?= $o['status'] ?>"><?= ucfirst($o['status']) ?></span></td>
                <td class="small text-muted"><?= date('d M Y', strtotime($o['created_at'])) ?></td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($orders)): ?>
              <tr><td colspan="4" class="sk-empty-state"><i class="mdi mdi-cart-off"></i>No orders yet.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
