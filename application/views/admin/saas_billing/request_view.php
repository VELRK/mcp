<?php
$show_amounts = !empty($show_amounts);
$currency = $currency ?? '₹';
$row = $row ?? [];
$page_title = 'AI Request Detail';
$breadcrumb = [
    ['label' => 'SaaS Billing', 'url' => site_url('admin/saas-billing')],
    ['label' => 'AI Requests', 'url' => site_url('admin/saas-billing/requests')],
    $row['request_code'] ?? 'Detail',
];
$this->load->view('admin/partials/page_title', compact('page_title', 'breadcrumb'));
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <code><?= htmlspecialchars($row['request_code'] ?? '') ?></code>
  <a href="<?= site_url('admin/saas-billing/requests') ?>" class="btn btn-sm btn-light border">
    <i class="mdi mdi-arrow-left me-1"></i> Back
  </a>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card sk-table-card">
      <div class="card-header"><h5 class="card-title mb-0">Request Summary</h5></div>
      <div class="card-body p-0">
        <table class="table mb-0">
          <tr><th style="width:36%" class="ps-3">Request code</th><td><code><?= htmlspecialchars($row['request_code']) ?></code></td></tr>
          <tr><th class="ps-3">Type</th><td><?= htmlspecialchars($row['request_type']) ?></td></tr>
          <tr><th class="ps-3">Source</th><td><?= htmlspecialchars($row['source']) ?></td></tr>
          <tr><th class="ps-3">Status</th><td><span class="badge badge-label-secondary"><?= htmlspecialchars($row['status']) ?></span></td></tr>
          <tr><th class="ps-3">Vendor</th><td><?= htmlspecialchars($vendor_name ?? ('#'.$row['vendor_id'])) ?></td></tr>
          <tr><th class="ps-3">Units</th><td><?= number_format((float)$row['units'], 4) ?></td></tr>
          <?php if ($show_amounts): ?>
          <tr><th class="ps-3">Unit amount</th><td><?= htmlspecialchars($currency) . number_format((float)$row['unit_amount'], 4) ?></td></tr>
          <tr><th class="ps-3">Total charge</th><td class="fw-bold"><?= htmlspecialchars($currency) . number_format((float)$row['total_amount'], 4) ?></td></tr>
          <?php endif; ?>
          <tr><th class="ps-3">External ID</th><td><?= htmlspecialchars($row['external_id'] ?? '—') ?></td></tr>
          <tr><th class="ps-3">Created</th><td><?= htmlspecialchars($row['created_at']) ?></td></tr>
          <tr><th class="ps-3">Billed at</th><td><?= htmlspecialchars($row['billed_at'] ?? 'Not yet billed') ?></td></tr>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card sk-table-card">
      <div class="card-header"><h5 class="card-title mb-0">Metadata</h5></div>
      <div class="card-body">
        <?php if (empty($meta)): ?>
          <p class="text-muted small mb-0">No meta payload.</p>
        <?php elseif (is_array($meta)): ?>
          <pre class="small bg-body-tertiary border rounded p-3 mb-0" style="max-height:420px;overflow:auto;"><?= htmlspecialchars(json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre>
        <?php else: ?>
          <pre class="small bg-body-tertiary border rounded p-3 mb-0"><?= htmlspecialchars((string)$meta) ?></pre>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
