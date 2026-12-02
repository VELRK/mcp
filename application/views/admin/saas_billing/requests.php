<?php
$show_amounts = !empty($show_amounts);
$is_master = !empty($is_master);
$currency = $currency ?? '₹';
$filters = $filters ?? [];
$qs = http_build_query(array_filter([
    'vendor_id'    => $filters['vendor_id'] ?? null,
    'request_type' => $filters['request_type'] ?? null,
    'source'       => $filters['source'] ?? null,
    'search'       => $filters['search'] ?? null,
    'date_from'    => $filters['date_from'] ?? null,
    'date_to'      => $filters['date_to'] ?? null,
], static function ($v) { return $v !== null && $v !== '' && $v !== 0; }));
$pages = max(1, (int)ceil(($total ?: 0) / max(1, $limit)));
$page_title = 'AI Requests';
$breadcrumb = [
    ['label' => 'SaaS Billing', 'url' => site_url('admin/saas-billing')],
    'AI Requests',
];
$this->load->view('admin/partials/page_title', compact('page_title', 'breadcrumb'));
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <small class="text-muted">Usage detail by request code · vendors always have access</small>
  <a href="<?= site_url('admin/saas-billing') ?>" class="btn btn-sm btn-light border">
    <i class="mdi mdi-arrow-left me-1"></i> Billing
  </a>
</div>

<form method="get" class="card sk-table-card mb-3">
  <div class="card-body py-3">
    <div class="row g-2 align-items-end">
      <div class="col-md-2">
        <label class="form-label small mb-1">Search code</label>
        <input type="text" name="search" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['search'] ?? '') ?>" placeholder="AI-…">
      </div>
      <?php if ($is_master): ?>
      <div class="col-md-2">
        <label class="form-label small mb-1">Vendor</label>
        <select name="vendor_id" class="form-select form-select-sm">
          <option value="">All</option>
          <?php foreach ($vendors as $v): ?>
          <option value="<?= (int)$v['id'] ?>" <?= (int)($filters['vendor_id'] ?? 0) === (int)$v['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($v['business_name'] ?: ('#'.$v['id'])) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
      <div class="col-md-2">
        <label class="form-label small mb-1">Type</label>
        <select name="request_type" class="form-select form-select-sm">
          <option value="">All types</option>
          <?php foreach (['ai_chat','whatsapp_ai','custom'] as $t): ?>
          <option value="<?= $t ?>" <?= ($filters['request_type'] ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-1">
        <label class="form-label small mb-1">Source</label>
        <select name="source" class="form-select form-select-sm">
          <option value="">All</option>
          <option value="api" <?= ($filters['source'] ?? '') === 'api' ? 'selected' : '' ?>>api</option>
          <option value="whatsapp" <?= ($filters['source'] ?? '') === 'whatsapp' ? 'selected' : '' ?>>whatsapp</option>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small mb-1">From</label>
        <input type="date" name="date_from" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['date_from'] ?? '') ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label small mb-1">To</label>
        <input type="date" name="date_to" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['date_to'] ?? '') ?>">
      </div>
      <div class="col-md-1">
        <button class="btn btn-sm btn-primary w-100" type="submit">Go</button>
      </div>
    </div>
  </div>
</form>

<div class="card sk-table-card">
  <div class="card-header">
    <h5 class="card-title mb-0">Request Usage Log</h5>
    <span class="badge badge-label-secondary"><?= (int)$total ?> requests</span>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Request code</th>
            <th>Type</th>
            <th>Source</th>
            <?php if ($is_master): ?><th>Vendor</th><?php endif; ?>
            <th>Units</th>
            <?php if ($show_amounts): ?><th class="text-end">Amount</th><?php endif; ?>
            <th>When</th>
            <th class="text-end">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($rows)): ?>
          <tr><td colspan="8" class="sk-empty-state"><i class="mdi mdi-robot-outline"></i>No AI requests found.</td></tr>
          <?php endif; ?>
          <?php foreach ($rows as $r): ?>
          <tr>
            <td><code class="small"><?= htmlspecialchars($r['request_code']) ?></code></td>
            <td><span class="badge badge-label-info"><?= htmlspecialchars($r['request_type']) ?></span></td>
            <td class="small"><?= htmlspecialchars($r['source']) ?></td>
            <?php if ($is_master): ?>
            <td><?= htmlspecialchars($vendor_names[(int)$r['vendor_id']] ?? ('#'.$r['vendor_id'])) ?></td>
            <?php endif; ?>
            <td><?= number_format((float)$r['units'], 2) ?></td>
            <?php if ($show_amounts): ?>
            <td class="text-end fw-medium"><?= htmlspecialchars($currency) . number_format((float)$r['total_amount'], 4) ?></td>
            <?php endif; ?>
            <td class="small text-muted"><?= htmlspecialchars($r['created_at']) ?></td>
            <td class="text-end">
              <a class="btn btn-sm btn-label-primary btn-icon" href="<?= site_url('admin/saas-billing/requests/view/' . rawurlencode($r['request_code'])) ?>" aria-label="View">
                <i class="mdi mdi-eye-outline"></i>
              </a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php if ($pages > 1): ?>
  <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
    <small class="text-muted"><?= (int)$total ?> requests</small>
    <ul class="pagination pagination-sm mb-0">
      <?php
        $start = max(1, $page - 3);
        $end = min($pages, $page + 3);
        for ($i = $start; $i <= $end; $i++):
      ?>
      <li class="page-item <?= $i === $page ? 'active' : '' ?>">
        <a class="page-link" href="?page=<?= $i ?>&<?= $qs ?>"><?= $i ?></a>
      </li>
      <?php endfor; ?>
    </ul>
  </div>
  <?php endif; ?>
</div>
