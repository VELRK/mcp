<?php $currency = sk_currency_symbol($settings);
$tab = $tab ?? ($filters['tab'] ?? 'orders');
$qs = function (array $extra = []) use ($filters, $tab) {
    $params = array_filter([
        'tab'            => $extra['tab'] ?? $tab,
        'status'         => array_key_exists('status', $extra) ? $extra['status'] : ($filters['status'] ?? ''),
        'payment_status' => array_key_exists('payment_status', $extra) ? $extra['payment_status'] : ($filters['payment_status'] ?? ''),
        'order_source'   => array_key_exists('order_source', $extra) ? $extra['order_source'] : ($filters['order_source'] ?? ''),
        'search'         => array_key_exists('search', $extra) ? $extra['search'] : ($filters['search'] ?? ''),
        'page'           => $extra['page'] ?? null,
    ], static function ($v) {
        return $v !== null && $v !== '';
    });
    return http_build_query($params);
};

$page_title = 'Orders';
$page_subtitle = 'Track fulfillment progress, payment status, invoices, and abandoned checkouts.';
$breadcrumb = [
    ['label' => 'Store', 'url' => site_url('admin/orders')],
    'Orders',
];
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb'));

$orderBadge = static function (string $status): string {
    $map = [
        'pending' => 'badge-label-warning',
        'payment_attempt' => 'badge-label-warning',
        'confirmed' => 'badge-label-primary',
        'processing' => 'badge-label-info',
        'shipped' => 'badge-label-info',
        'delivered' => 'badge-label-success',
        'cancelled' => 'badge-label-danger',
        'returned' => 'badge-label-secondary',
    ];
    return $map[$status] ?? 'badge-label-secondary';
};
?>

<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
  <div class="nav nav-pills sk-pills">
    <a class="nav-item nav-link <?= $tab === 'orders' && ($filters['status'] ?? '') === '' ? 'active' : '' ?>"
       href="<?= site_url('shopkart/orders?' . $qs(['tab' => 'orders', 'status' => '', 'page' => null])) ?>">All Orders</a>
    <a class="nav-item nav-link <?= ($filters['status'] ?? '') === 'pending' ? 'active' : '' ?>"
       href="<?= site_url('shopkart/orders?' . $qs(['tab' => 'orders', 'status' => 'pending', 'page' => null])) ?>">Pending</a>
    <a class="nav-item nav-link <?= ($filters['status'] ?? '') === 'shipped' ? 'active' : '' ?>"
       href="<?= site_url('shopkart/orders?' . $qs(['tab' => 'orders', 'status' => 'shipped', 'page' => null])) ?>">Shipped</a>
    <a class="nav-item nav-link <?= ($filters['status'] ?? '') === 'delivered' ? 'active' : '' ?>"
       href="<?= site_url('shopkart/orders?' . $qs(['tab' => 'orders', 'status' => 'delivered', 'page' => null])) ?>">Delivered</a>
    <a class="nav-item nav-link <?= ($filters['status'] ?? '') === 'cancelled' ? 'active' : '' ?>"
       href="<?= site_url('shopkart/orders?' . $qs(['tab' => 'orders', 'status' => 'cancelled', 'page' => null])) ?>">Cancelled</a>
    <a class="nav-item nav-link <?= $tab === 'abandoned' ? 'active' : '' ?>"
       href="<?= site_url('shopkart/orders?' . $qs(['tab' => 'abandoned', 'status' => '', 'page' => null])) ?>">
      Abandoned <span class="badge bg-warning text-dark ms-1"><?= (int)($count_abandoned ?? 0) ?></span>
    </a>
  </div>
</div>

<!-- Filters -->
<div class="card sk-filter-card">
  <div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
      <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
      <div class="col-md-3">
        <label class="form-label small mb-1">Order Number</label>
        <input type="text" name="search" class="form-control form-control-sm"
               placeholder="Search order #..." value="<?= htmlspecialchars($filters['search'] ?? '') ?>">
      </div>
      <?php if ($tab === 'orders'): ?>
      <div class="col-6 col-md-2">
        <label class="form-label small mb-1">Status</label>
        <select name="status" class="form-select form-select-sm">
          <option value="">All Statuses</option>
          <?php
          $status_opts = [
            'pending' => 'Pending',
            'confirmed' => 'Confirmed',
            'processing' => 'Processing',
            'shipped' => 'Shipped',
            'delivered' => 'Delivered',
            'cancelled' => 'Cancelled',
            'returned' => 'Returned',
          ];
          foreach ($status_opts as $s => $label): ?>
            <option value="<?= $s ?>" <?= ($filters['status']??'')===$s?'selected':'' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
      <div class="col-6 col-md-2">
        <label class="form-label small mb-1">Payment</label>
        <select name="payment_status" class="form-select form-select-sm">
          <option value="">All Payments</option>
          <?php foreach (['pending','paid','failed','refunded'] as $s): ?>
            <option value="<?= $s ?>" <?= ($filters['payment_status']??'')===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label small mb-1">Source</label>
        <select name="order_source" class="form-select form-select-sm">
          <option value="">All Sources</option>
          <option value="web" <?= ($filters['order_source'] ?? '') === 'web' ? 'selected' : '' ?>>Web</option>
          <option value="app" <?= ($filters['order_source'] ?? '') === 'app' ? 'selected' : '' ?>>App</option>
          <option value="unknown" <?= ($filters['order_source'] ?? '') === 'unknown' ? 'selected' : '' ?>>Unknown</option>
        </select>
      </div>
      <div class="col-6 col-md-3 d-flex gap-2">
        <button class="btn btn-sm btn-primary flex-grow-1">Filter</button>
        <a href="<?= site_url('admin/orders?tab=' . urlencode($tab)) ?>" class="btn btn-sm btn-light">Reset</a>
      </div>
    </form>
  </div>
</div>

<?php if ($tab === 'abandoned'): ?>
<div class="alert alert-warning py-2 small mb-3 d-flex align-items-center gap-2">
  <i class="mdi mdi-cart-off fs-18"></i>
  <span>Abandoned checkouts (customer started online payment but did not complete). These do not appear under active Orders.</span>
</div>
<?php endif; ?>

<div class="row g-3">
  <?php if (empty($orders)): ?>
  <div class="col-12">
    <div class="card">
      <div class="card-body sk-empty-state">
        <i class="mdi mdi-cart-outline"></i>
        <?= $tab === 'abandoned' ? 'No abandoned orders found.' : 'No orders match your filters.' ?>
      </div>
    </div>
  </div>
  <?php endif; ?>
  <?php foreach ($orders as $o):
    $first = $this->db->select('product_name')->where('order_id', $o['id'])->order_by('id', 'ASC')->limit(1)->get('order_items')->row_array();
    $itemName = $first['product_name'] ?? 'Order';
    $itemCnt = (int) $this->db->where('order_id', $o['id'])->count_all_results('order_items');
    $addr = trim(implode(', ', array_filter([
        $o['shipping_line1'] ?? '',
        $o['shipping_city'] ?? '',
        $o['shipping_state'] ?? '',
        $o['shipping_pincode'] ?? '',
    ])));
    $st = (string) ($o['status'] ?? '');
    $initial = strtoupper(substr((string) ($o['customer_name'] ?: '?'), 0, 1));
    $day = !empty($o['created_at']) ? date('d', strtotime($o['created_at'])) : '--';
    $mon = !empty($o['created_at']) ? date('M', strtotime($o['created_at'])) : '';
  ?>
  <div class="col-xxl-3 col-xl-4 col-md-6 d-flex">
    <div class="card w-100 mb-0 d-flex flex-column">
      <div class="card-header align-items-start flex-nowrap gap-2">
        <div class="min-w-0">
          <a href="<?= site_url('shopkart/orders/view/'.$o['id']) ?>" class="fw-semibold text-body text-decoration-none d-block text-truncate" title="<?= htmlspecialchars($itemName) ?>">
            <?= htmlspecialchars($itemName) ?>
          </a>
          <div class="d-flex align-items-center gap-2 mt-1">
            <span class="fw-bold text-primary"><?= $currency . number_format((float) $o['total'], 2) ?></span>
            <?php if ($itemCnt > 1): ?><span class="badge badge-label-secondary"><?= $itemCnt ?> items</span><?php endif; ?>
          </div>
        </div>
        <div class="text-end flex-shrink-0">
          <a href="<?= site_url('shopkart/orders/view/'.$o['id']) ?>" class="badge badge-label-secondary font-monospace text-decoration-none">#<?= htmlspecialchars($o['order_number']) ?></a>
        </div>
      </div>
      <div class="card-body d-flex justify-content-between align-items-start gap-2 flex-grow-1">
        <div class="min-w-0">
          <div class="text-muted text-uppercase fw-semibold mb-1" style="font-size:0.68rem;letter-spacing:0.05em;">Delivery Address</div>
          <p class="mb-0 text-muted small" style="display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;">
            <?= $addr !== '' ? htmlspecialchars($addr) : 'No address saved' ?>
          </p>
          <?php if (!empty($o['promo_code'])): ?>
            <span class="badge badge-label-success mt-2"><?= htmlspecialchars($o['promo_code']) ?> · -<?= $currency . number_format((float) $o['discount'], 2) ?></span>
          <?php endif; ?>
        </div>
        <div class="p-2 text-center bg-info-subtle text-info rounded flex-shrink-0" style="min-width:48px;">
          <div class="fw-bold lh-1 fs-6"><?= $day ?></div>
          <div class="text-uppercase fw-semibold mt-1" style="font-size:0.65rem;"><?= $mon ?></div>
        </div>
      </div>
      <div class="card-footer d-flex justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2 min-w-0">
          <span class="avatar avatar-xs avatar-circle bg-primary-subtle text-primary fw-semibold d-inline-flex align-items-center justify-content-center flex-shrink-0"><?= $initial ?></span>
          <div class="min-w-0">
            <div class="fw-semibold small text-truncate"><?= htmlspecialchars($o['customer_name'] ?? 'Guest') ?></div>
            <div class="text-muted" style="font-size:0.72rem;"><?= htmlspecialchars(ucfirst((string) ($o['payment_status'] ?? ''))) ?> · <?= htmlspecialchars(Sk_Order_model::source_label($o['order_source'] ?? 'unknown')) ?></div>
          </div>
        </div>
        <span class="badge <?= $orderBadge($st) ?> flex-shrink-0"><?= htmlspecialchars(Sk_Order_model::status_label($st)) ?></span>
      </div>
      <div class="px-3 py-2 border-top d-flex gap-2">
        <a href="<?= site_url('shopkart/orders/view/'.$o['id']) ?>" class="btn btn-sm btn-label-primary flex-grow-1">View Order</a>
        <a href="<?= site_url('shopkart/orders/invoice/'.$o['id']) ?>" target="_blank" class="btn btn-sm btn-light"><i class="mdi mdi-printer-outline me-1"></i>Invoice</a>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php $pages = (int) ceil(($total ?: 0) / max(1, (int) $limit)); if ($pages > 1): ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 mb-4">
  <small class="text-muted"><?= (int) $total ?> orders</small>
  <nav><ul class="pagination pagination-sm mb-0">
    <?php for ($i = 1; $i <= $pages; $i++): ?>
      <li class="page-item <?= $i === (int) $page ? 'active' : '' ?>">
        <a class="page-link" href="?<?= $qs(['page' => $i]) ?>"><?= $i ?></a>
      </li>
    <?php endfor; ?>
  </ul></nav>
</div>
<?php endif; ?>
