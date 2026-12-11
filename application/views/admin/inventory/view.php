<?php
/** @var array $product */ /** @var array $order_rows */ /** @var int $order_total */ /** @var int $page */ /** @var int $limit */
$currency = sk_currency_symbol($settings);
$alert = (int)($product['low_stock_alert'] ?? 5);
$variants = $product['variants'] ?? [];
$orderPages = max(1, (int)ceil($order_total / $limit));
$page_title = $product['name'] ?? 'Inventory Detail';
$page_subtitle = 'Stock detail and orders that consumed this product inventory.';
$breadcrumb = [
    ['label' => 'Inventory', 'url' => site_url('admin/inventory')],
    $page_title,
];
$page_actions = '<a href="' . site_url('admin/inventory') . '" class="btn btn-sm btn-light"><i class="mdi mdi-arrow-left me-1"></i>All inventory</a>'
    . '<a href="' . site_url('admin/products/edit/'.$product['id']) . '" class="btn btn-sm btn-primary"><i class="mdi mdi-pencil-outline me-1"></i>Edit product</a>';
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card sk-table-card mb-3">
      <div class="card-header"><h5 class="card-title mb-0">Stock Summary</h5></div>
      <div class="card-body small">
        <div class="d-flex justify-content-between py-2 border-bottom">
          <span class="text-muted">SKU</span>
          <code><?= htmlspecialchars($product['sku'] ?? '—') ?></code>
        </div>
        <div class="d-flex justify-content-between py-2 border-bottom">
          <span class="text-muted">Category</span>
          <span class="fw-medium"><?= htmlspecialchars($product['category_name'] ?? '—') ?></span>
        </div>
        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
          <span class="text-muted">Total Stock</span>
          <span>
            <strong id="invProductStock"><?= number_format((int)$product['stock']) ?></strong>
            <?php if ((int)$product['stock'] <= 0): ?>
              <span class="badge badge-label-danger ms-1">Out</span>
            <?php elseif ((int)$product['stock'] <= $alert): ?>
              <span class="badge badge-label-warning ms-1">Low</span>
            <?php endif; ?>
          </span>
        </div>
        <div class="d-flex justify-content-between py-2 border-bottom">
          <span class="text-muted">Low Stock Alert</span>
          <span><?= $alert ?></span>
        </div>
        <div class="d-flex justify-content-between py-2 border-bottom">
          <span class="text-muted">Total Sold</span>
          <span class="fw-semibold"><?= number_format((int)($product['total_sold'] ?? 0)) ?></span>
        </div>
        <div class="d-flex justify-content-between pt-2">
          <span class="text-muted">Status</span>
          <span class="badge <?= ($product['status'] ?? '') === 'active' ? 'badge-label-success' : 'badge-label-secondary' ?>"><?= ucfirst($product['status'] ?? '') ?></span>
        </div>
      </div>
    </div>

    <?php if (!empty($variants)): ?>
    <div class="card sk-table-card">
      <div class="card-header"><h5 class="card-title mb-0">Variant Stock (Edit Inline)</h5></div>
      <div class="table-responsive">
        <table class="table table-sm mb-0 align-middle">
          <thead>
            <tr>
              <th>Variant</th>
              <th>SKU</th>
              <th style="width:140px;">Stock</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($variants as $v): ?>
            <tr>
              <td class="fw-medium"><?= htmlspecialchars($v['label'] ?? '—') ?></td>
              <td class="small text-muted"><code><?= htmlspecialchars($v['sku'] ?? '—') ?></code></td>
              <td>
                <div class="d-flex align-items-center gap-1">
                  <input type="number" min="0" class="form-control form-control-sm inv-stock-input"
                    style="width:80px;"
                    data-product-id="<?= (int)$product['id'] ?>"
                    data-variant-id="<?= (int)$v['id'] ?>"
                    value="<?= (int)$v['stock'] ?>">
                  <button type="button" class="btn btn-sm btn-label-success btn-icon inv-stock-save"><i class="mdi mdi-check"></i></button>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="card-footer small text-muted">Total updates automatically as sum of pack stocks.</div>
    </div>
    <?php else: ?>
    <div class="card sk-table-card">
      <div class="card-header"><h5 class="card-title mb-0">Set Stock</h5></div>
      <div class="card-body">
        <div class="d-flex align-items-center gap-2">
          <input type="number" min="0" class="form-control form-control-sm inv-stock-input"
            style="width:110px;"
            data-product-id="<?= (int)$product['id'] ?>"
            data-variant-id="0"
            value="<?= (int)$product['stock'] ?>">
          <button type="button" class="btn btn-sm btn-primary inv-stock-save">Save stock</button>
        </div>
        <div class="small text-success inv-stock-msg d-none mt-2"></div>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <div class="col-lg-8">
    <div class="card sk-table-card">
      <div class="card-header">
        <h5 class="card-title mb-0">Orders Using This Product</h5>
        <span class="badge badge-label-secondary"><?= number_format($order_total) ?></span>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
          <thead>
            <tr>
              <th>Order</th>
              <th>Date</th>
              <th>Status</th>
              <th>Variant</th>
              <th>Qty</th>
              <th>Subtotal</th>
              <th class="text-end">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($order_rows as $row): ?>
            <tr>
              <td><code><?= htmlspecialchars($row['order_number'] ?? '') ?></code></td>
              <td class="small text-muted"><?= !empty($row['created_at']) ? date('d M Y, H:i', strtotime($row['created_at'])) : '—' ?></td>
              <td><span class="badge badge-label-secondary"><?= ucfirst($row['status'] ?? '') ?></span></td>
              <td class="small"><?= htmlspecialchars($row['variant_label'] ?? '—') ?></td>
              <td class="fw-medium"><?= (int)($row['quantity'] ?? 0) ?></td>
              <td class="fw-semibold"><?= $currency . number_format((float)($row['subtotal'] ?? 0), 2) ?></td>
              <td class="text-end">
                <a href="<?= site_url('shopkart/orders/view/'.$row['id']) ?>" class="btn btn-sm btn-label-primary">Open</a>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($order_rows)): ?>
            <tr><td colspan="7" class="sk-empty-state"><i class="mdi mdi-cart-off"></i>No orders yet for this product.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
      <?php if ($orderPages > 1): ?>
      <div class="card-footer d-flex justify-content-end py-2">
        <nav>
          <ul class="pagination pagination-sm mb-0">
            <?php if ($page > 1): ?>
            <li class="page-item">
              <a class="page-link" href="?page=<?= $page - 1 ?>">Prev</a>
            </li>
            <?php endif; ?>
            <li class="page-item disabled"><span class="page-link"><?= $page ?> / <?= $orderPages ?></span></li>
            <?php if ($page < $orderPages): ?>
            <li class="page-item">
              <a class="page-link" href="?page=<?= $page + 1 ?>">Next</a>
            </li>
            <?php endif; ?>
          </ul>
        </nav>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
(function() {
  var url = <?= json_encode(site_url('shopkart/inventory/update_stock')) ?>;
  function saveStock(input, btn) {
    var productId = input.getAttribute('data-product-id');
    var variantId = input.getAttribute('data-variant-id') || '0';
    var stock = parseInt(input.value, 10);
    if (isNaN(stock) || stock < 0) stock = 0;
    input.value = stock;
    if (btn) btn.disabled = true;
    $.post(url, { product_id: productId, variant_id: variantId, stock: stock }, function(res) {
      if (btn) btn.disabled = false;
      if (!res || !res.success) {
        if (typeof skToast === 'function') skToast((res && res.message) || 'Could not update stock.', 'error');
        else alert((res && res.message) || 'Could not update stock.');
        return;
      }
      if (typeof res.product_stock !== 'undefined') {
        var el = document.getElementById('invProductStock');
        if (el) el.textContent = (parseInt(res.product_stock, 10) || 0).toLocaleString();
      }
      var msg = document.querySelector('.inv-stock-msg');
      if (msg) {
        msg.textContent = res.message || 'Saved';
        msg.classList.remove('d-none');
        setTimeout(function() { msg.classList.add('d-none'); }, 2000);
      }
      if (typeof skToast === 'function') skToast(res.message || 'Stock updated');
    }, 'json').fail(function() {
      if (btn) btn.disabled = false;
      if (typeof skToast === 'function') skToast('Network error.', 'error');
      else alert('Network error.');
    });
  }
  document.querySelectorAll('.inv-stock-save').forEach(function(btn) {
    btn.addEventListener('click', function() {
      var wrap = btn.closest('div');
      var input = wrap ? wrap.querySelector('.inv-stock-input') : null;
      if (input) saveStock(input, btn);
    });
  });
  document.querySelectorAll('.inv-stock-input').forEach(function(input) {
    input.addEventListener('keydown', function(e) {
      if (e.key === 'Enter') {
        e.preventDefault();
        var wrap = input.closest('div');
        var btn = wrap ? wrap.querySelector('.inv-stock-save') : null;
        saveStock(input, btn);
      }
    });
  });
})();
</script>
