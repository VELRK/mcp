<?php
$page_title = 'Wishlists';
$page_subtitle = 'Inspect products saved by customers across storefront and mobile sessions.';
$breadcrumb = [
    ['label' => 'Store', 'url' => site_url('admin/products')],
    'Wishlists',
];
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb'));
?>

<div id="alertBox"></div>

<div class="card sk-filter-card">
  <div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-5 col-lg-4">
        <label class="form-label small mb-1">Search</label>
        <input type="text" name="search" class="form-control form-control-sm"
               placeholder="Customer name or product…" value="<?= htmlspecialchars($search ?? '') ?>">
      </div>
      <div class="col-auto d-flex gap-2">
        <button type="submit" class="btn btn-sm btn-primary">Search</button>
        <?php if (!empty($search)): ?>
          <a href="<?= site_url('admin/wishlists') ?>" class="btn btn-sm btn-light">Clear</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<div class="card sk-table-card">
  <div class="card-header">
    <h5 class="card-title mb-0">Saved Wishlist Items</h5>
    <span class="badge badge-label-secondary"><?= (int)$total ?> total</span>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>#</th>
            <th>Product</th>
            <th>Customer</th>
            <th>Email</th>
            <th>Price</th>
            <th>Saved On</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($wishlists)): ?>
          <tr><td colspan="7" class="sk-empty-state"><i class="mdi mdi-heart-outline"></i>No wishlist entries found.</td></tr>
          <?php else: ?>
          <?php foreach ($wishlists as $i => $w): ?>
          <tr id="wl-row-<?= $w['id'] ?>">
            <td class="text-muted small"><?= ($page - 1) * $limit + $i + 1 ?></td>
            <td>
              <div class="d-flex align-items-center gap-2">
                <?php if ($w['thumbnail']): ?>
                  <img src="<?= base_url($w['thumbnail']) ?>" width="40" height="40"
                       class="rounded border" style="object-fit:cover;">
                <?php else: ?>
                  <div class="bg-body-tertiary border rounded d-flex align-items-center justify-content-center"
                       style="width:40px;height:40px;"><i class="mdi mdi-package-variant-closed text-muted"></i></div>
                <?php endif; ?>
                <div>
                  <div class="fw-semibold small"><?= htmlspecialchars($w['product_name'] ?? '—') ?></div>
                  <?php if ($w['product_id']): ?>
                    <a href="<?= site_url('admin/products/edit/'.$w['product_id']) ?>"
                       class="text-primary small text-decoration-none">Edit product</a>
                  <?php endif; ?>
                </div>
              </div>
            </td>
            <td class="fw-medium"><?= htmlspecialchars($w['user_name'] ?? '—') ?></td>
            <td class="text-muted small"><?= htmlspecialchars($w['user_email'] ?? '—') ?></td>
            <td>
              <?php if ($w['sale_price']): ?>
                <span class="fw-semibold text-success"><?= sk_currency_symbol($settings) ?><?= number_format($w['sale_price'], 0) ?></span>
                <span class="text-muted text-decoration-line-through small ms-1"><?= sk_currency_symbol($settings) ?><?= number_format($w['price'], 0) ?></span>
              <?php else: ?>
                <span class="fw-semibold"><?= sk_currency_symbol($settings) ?><?= number_format($w['price'] ?? 0, 0) ?></span>
              <?php endif; ?>
            </td>
            <td class="text-muted small"><?= date('d M Y, g:i a', strtotime($w['created_at'])) ?></td>
            <td class="text-end">
              <button class="btn btn-sm btn-label-danger btn-icon" aria-label="Delete" title="Remove"
                      onclick="delWl(<?= $w['id'] ?>)">
                <i class="mdi mdi-trash-can-outline"></i>
              </button>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php
  $pages = ceil($total / $limit);
  if ($pages > 1):
  ?>
  <div class="card-footer d-flex justify-content-between align-items-center">
    <small class="text-muted"><?= (int)$total ?> entries</small>
    <nav>
      <ul class="pagination pagination-sm mb-0">
        <?php for ($p = 1; $p <= $pages; $p++): ?>
        <li class="page-item <?= $p == $page ? 'active' : '' ?>">
          <a class="page-link" href="?page=<?= $p ?><?= $search ? '&search='.urlencode($search) : '' ?>">
            <?= $p ?>
          </a>
        </li>
        <?php endfor; ?>
      </ul>
    </nav>
  </div>
  <?php endif; ?>
</div>

<script>
function showAlert(msg, type = 'success') {
  document.getElementById('alertBox').innerHTML =
    `<div class="alert alert-${type} alert-dismissible fade show mt-2">${msg}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`;
}
function delWl(id) {
  if (!confirm('Remove this wishlist entry?')) return;
  fetch(`<?= base_url('admin/wishlists/delete') ?>/${id}`, { method: 'POST' })
    .then(r => r.json())
    .then(res => {
      if (res.success) {
        document.getElementById('wl-row-' + id)?.remove();
        showAlert('Removed.');
      }
    });
}
</script>
