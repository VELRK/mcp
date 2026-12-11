<?php
$currency = sk_currency_symbol($settings);
$page_title = 'Coupon Usage Report';
$page_subtitle = 'Track discount code redemptions, remaining limits, and order revenue impact.';
$breadcrumb = [
    ['label' => 'Reports', 'url' => site_url('admin/reports')],
    'Coupon Usage',
];
$this->load->view('admin/partials/page_title', compact('page_title', 'breadcrumb', 'page_subtitle'));
?>

<div class="card sk-filter-card mb-3">
  <div class="card-body">
    <form method="GET" class="d-flex gap-2 align-items-center flex-wrap">
      <input type="text" name="search" class="form-control form-control-sm" style="max-width:240px;"
             placeholder="Search coupon code…" value="<?= htmlspecialchars($search ?? '') ?>">
      <button class="btn btn-sm btn-primary px-3"><i class="mdi mdi-magnify me-1"></i>Search</button>
      <?php if (!empty($search)): ?>
        <a href="<?= site_url('admin/coupon-report') ?>" class="btn btn-sm btn-light">Clear</a>
      <?php endif; ?>
    </form>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-6 col-md-4">
    <div class="card sk-stat-card h-100 mb-0"><div class="card-body py-3">
      <div class="text-muted small">Total Coupons</div>
      <div class="fw-bold fs-4 mt-1"><?= count($summaries) ?></div>
    </div></div>
  </div>
  <div class="col-6 col-md-4">
    <div class="card sk-stat-card h-100 mb-0"><div class="card-body py-3">
      <div class="text-muted small">Total Uses</div>
      <div class="fw-bold fs-4 mt-1"><?= array_sum(array_column($summaries,'times_used')) ?></div>
    </div></div>
  </div>
  <div class="col-12 col-md-4">
    <div class="card sk-stat-card h-100 mb-0"><div class="card-body py-3">
      <div class="text-muted small">Total Discount Given</div>
      <div class="fw-bold fs-4 text-success mt-1"><?= $currency . number_format($total_discount, 2) ?></div>
    </div></div>
  </div>
</div>

<div class="card sk-table-card mb-3">
  <div class="card-header"><h5 class="card-title mb-0">Coupon Summary</h5></div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Code</th><th>Type</th><th>Value</th><th>Times Used</th>
            <th>Usage Limit</th><th>Total Discount</th><th>Last Used</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($summaries)): ?>
          <tr><td colspan="7" class="sk-empty-state"><i class="mdi mdi-ticket-percent-outline"></i>No coupon usage found.</td></tr>
          <?php else: ?>
          <?php foreach ($summaries as $s): ?>
          <tr>
            <td><span class="badge badge-label-primary fs-6"><?= htmlspecialchars($s['code']) ?></span></td>
            <td><?= $s['type'] === 'percent' ? 'Percent (%)' : 'Fixed ('.htmlspecialchars($currency).')' ?></td>
            <td><?= $s['type'] === 'percent' ? $s['value'].'%' : $currency.number_format($s['value'],2) ?></td>
            <td class="fw-semibold"><?= (int)$s['times_used'] ?></td>
            <td><?= $s['usage_limit'] ? $s['usage_limit'] : '∞' ?></td>
            <td class="text-success fw-semibold"><?= $currency . number_format($s['total_discount_given'] ?? 0, 2) ?></td>
            <td class="text-muted small"><?= $s['last_used'] ? date('d M Y, H:i', strtotime($s['last_used'])) : '—' ?></td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="card sk-table-card">
  <div class="card-header">
    <h5 class="card-title mb-0">Usage Log <small class="text-muted fw-normal">(last 100)</small></h5>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr><th>Date</th><th>Code</th><th>Customer</th><th>Order #</th><th>Discount</th><th>Order Total</th></tr>
        </thead>
        <tbody>
          <?php if (empty($usage_log)): ?>
          <tr><td colspan="6" class="sk-empty-state"><i class="mdi mdi-history"></i>No usage records yet.</td></tr>
          <?php else: ?>
          <?php foreach ($usage_log as $u): ?>
          <tr>
            <td class="text-muted small"><?= $u['used_at'] ? date('d M Y, H:i', strtotime($u['used_at'])) : '—' ?></td>
            <td><span class="badge badge-label-primary"><?= htmlspecialchars($u['code'] ?? '—') ?></span></td>
            <td>
              <div><?= htmlspecialchars($u['user_name'] ?? '—') ?></div>
              <small class="text-muted"><?= htmlspecialchars($u['user_email'] ?? '') ?></small>
            </td>
            <td>
              <?php if ($u['order_number']): ?>
                <a href="<?= site_url('admin/orders/view/'.($u['order_number'])) ?>" class="text-primary text-decoration-none fw-semibold">
                  <?= htmlspecialchars($u['order_number']) ?>
                </a>
              <?php else: ?> — <?php endif; ?>
            </td>
            <td class="text-success fw-semibold">-<?= $currency . number_format($u['discount'] ?? 0, 2) ?></td>
            <td><?= $currency . number_format($u['total'] ?? 0, 2) ?></td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
