<?php
$result = $result ?? ['rows' => [], 'total' => 0, 'page' => 1, 'per_page' => 25, 'total_pages' => 1];
$rows = $result['rows'] ?? [];
$total = (int)($result['total'] ?? 0);
$page = (int)($result['page'] ?? 1);
$perPage = (int)($result['per_page'] ?? 25);
$totalPages = (int)($result['total_pages'] ?? 1);
$filters = $filters ?? [];
$campaigns = $campaigns ?? [];
$flows = $flows ?? [];
$vendors = $vendors ?? [];
$isSuperView = !empty($is_super_view);

$queryParams = array_filter([
    'search'        => $filters['search'] ?? '',
    'campaign_id'   => !empty($filters['campaign_id']) ? (int)$filters['campaign_id'] : '',
    'flow_id'       => !empty($filters['flow_id']) ? (int)$filters['flow_id'] : '',
    'customer_name' => $filters['customer_name'] ?? '',
    'phone'         => $filters['phone'] ?? '',
    'date_from'     => $filters['date_from'] ?? '',
    'date_to'       => $filters['date_to'] ?? '',
    'status'        => $filters['status'] ?? '',
    'completion'    => $filters['completion'] ?? '',
    'tenant_id'     => ($isSuperView && !empty($filters['tenant_id'])) ? (int)$filters['tenant_id'] : '',
    'sort'          => $filters['sort'] ?? 'newest',
    'per_page'      => $perPage,
], static function ($v) {
    return $v !== '' && $v !== null;
});
$qsBase = http_build_query($queryParams);

$page_title = 'Flow Response Management';
$page_subtitle = 'Search, filter, paginate, inspect answers, and export customer Flow submissions.';
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    ['label' => 'Flow Campaigns', 'url' => site_url('admin/whatsapp/flow-campaigns')],
    'Responses',
];
$page_actions = '<a href="' . site_url('admin/whatsapp/flow-campaigns') . '" class="btn btn-sm btn-light"><i class="mdi mdi-view-dashboard-outline me-1"></i>Campaign Dashboard</a>';
if (!empty($can_export)) {
    $page_actions .= '<a href="' . site_url('admin/whatsapp/flow-responses/export?' . $qsBase . '&format=csv') . '" class="btn btn-sm btn-outline-success"><i class="mdi mdi-file-delimited-outline me-1"></i>Export CSV</a>'
        . '<a href="' . site_url('admin/whatsapp/flow-responses/export?' . $qsBase . '&format=excel') . '" class="btn btn-sm btn-outline-primary"><i class="mdi mdi-microsoft-excel me-1"></i>Export Excel</a>';
}
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>
<link rel="stylesheet" href="<?= base_url('assets/admin/css/whatsapp-cloud.css?v=' . (@filemtime(FCPATH . 'assets/admin/css/whatsapp-cloud.css') ?: '20261211')) ?>">

<form method="get" action="<?= site_url('admin/whatsapp/flow-responses') ?>" class="card sk-table-card mb-3">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="card-title mb-0"><i class="mdi mdi-filter-variant me-1"></i>Advanced Filters</h5>
    <span class="badge badge-label-secondary"><?= $total ?> total record<?= $total === 1 ? '' : 's' ?></span>
  </div>
  <div class="card-body">
    <div class="row g-2">
      <div class="col-md-3">
        <label class="form-label small mb-1">Search</label>
        <input type="text" name="search" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($filters['search'] ?? '')) ?>" placeholder="Submission ID, name, phone, answer…">
      </div>
      <div class="col-md-3">
        <label class="form-label small mb-1">Campaign</label>
        <select name="campaign_id" class="form-select form-select-sm">
          <option value="">All Campaigns</option>
          <?php foreach ($campaigns as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= ((int)($filters['campaign_id'] ?? 0) === (int)$c['id'] || ((int)($filters['campaign_id'] ?? 0) > 0 && (int)($filters['campaign_id'] ?? 0) === (int)($c['legacy_campaign_id'] ?? 0))) ? 'selected' : '' ?>>
              <?= htmlspecialchars((string)$c['name']) ?> (<?= htmlspecialchars((string)$c['campaign_code']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label small mb-1">Flow</label>
        <select name="flow_id" class="form-select form-select-sm">
          <option value="">All Flows</option>
          <?php foreach ($flows as $fl): ?>
            <option value="<?= (int)$fl['id'] ?>" <?= (int)($filters['flow_id'] ?? 0) === (int)$fl['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$fl['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if ($isSuperView && $vendors): ?>
      <div class="col-md-3">
        <label class="form-label small mb-1">Tenant / Vendor</label>
        <select name="tenant_id" class="form-select form-select-sm">
          <option value="">All Tenants</option>
          <?php foreach ($vendors as $v): ?>
            <option value="<?= (int)$v['id'] ?>" <?= (int)($filters['tenant_id'] ?? 0) === (int)$v['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$v['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
      <div class="col-md-2">
        <label class="form-label small mb-1">Customer Name</label>
        <input type="text" name="customer_name" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($filters['customer_name'] ?? '')) ?>" placeholder="Name">
      </div>
      <div class="col-md-2">
        <label class="form-label small mb-1">WhatsApp Number</label>
        <input type="text" name="phone" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($filters['phone'] ?? '')) ?>" placeholder="91…">
      </div>
      <div class="col-md-2">
        <label class="form-label small mb-1">From Date</label>
        <input type="date" name="date_from" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($filters['date_from'] ?? '')) ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label small mb-1">To Date</label>
        <input type="date" name="date_to" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($filters['date_to'] ?? '')) ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label small mb-1">Response Status</label>
        <select name="status" class="form-select form-select-sm">
          <option value="">All Statuses</option>
          <?php foreach (['completed' => 'Completed', 'partial' => 'Partial', 'unlinked' => 'Unlinked'] as $sk => $sl): ?>
            <option value="<?= $sk ?>" <?= ($filters['status'] ?? '') === $sk ? 'selected' : '' ?>><?= $sl ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small mb-1">Completion</label>
        <select name="completion" class="form-select form-select-sm">
          <option value="">All</option>
          <option value="complete" <?= ($filters['completion'] ?? '') === 'complete' ? 'selected' : '' ?>>Completed only</option>
          <option value="incomplete" <?= ($filters['completion'] ?? '') === 'incomplete' ? 'selected' : '' ?>>Incomplete only</option>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small mb-1">Sort by Date</label>
        <select name="sort" class="form-select form-select-sm">
          <option value="newest" <?= ($filters['sort'] ?? 'newest') === 'newest' ? 'selected' : '' ?>>Newest first</option>
          <option value="oldest" <?= ($filters['sort'] ?? '') === 'oldest' ? 'selected' : '' ?>>Oldest first</option>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small mb-1">Page Size</label>
        <select name="per_page" class="form-select form-select-sm">
          <?php foreach ([10, 25, 50, 100] as $sz): ?>
            <option value="<?= $sz ?>" <?= $perPage === $sz ? 'selected' : '' ?>><?= $sz ?> rows</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4 d-flex align-items-end gap-2">
        <button type="submit" class="btn btn-sm btn-primary"><i class="mdi mdi-check me-1"></i>Apply Filters</button>
        <a href="<?= site_url('admin/whatsapp/flow-responses') ?>" class="btn btn-sm btn-light border">Clear Filters</a>
      </div>
    </div>
  </div>
</form>

<div class="card sk-table-card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="card-title mb-0">Submitted Flow Responses</h5>
    <span class="small text-muted">Showing <?= count($rows) ?> of <?= $total ?> (Page <?= $page ?> of <?= $totalPages ?>)</span>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Submission ID</th>
            <th>Campaign Name</th>
            <th>Flow Name</th>
            <th>Customer Name</th>
            <th>WhatsApp Number</th>
            <th>Submission Date &amp; Time</th>
            <th>Response Status</th>
            <th class="text-end">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($rows)): ?>
            <tr><td colspan="8" class="sk-empty-state"><i class="mdi mdi-inbox-outline"></i>No matching Flow responses found.</td></tr>
          <?php endif; ?>
          <?php foreach ($rows as $r):
              $st = strtolower((string)($r['status'] ?? 'completed'));
              $stCls = $st === 'completed' ? 'badge-label-success' : ($st === 'unlinked' ? 'badge-label-warning' : 'badge-label-info');
          ?>
            <tr>
              <td>
                <code><?= htmlspecialchars((string)$r['submission_uid']) ?></code>
                <?php if ($isSuperView && !empty($r['tenant_name'])): ?>
                  <div class="small text-muted"><?= htmlspecialchars((string)$r['tenant_name']) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <?php if (!empty($r['campaign_name'])): ?>
                  <div class="fw-medium"><?= htmlspecialchars((string)$r['campaign_name']) ?></div>
                  <div class="small text-muted"><?= htmlspecialchars((string)($r['campaign_code'] ?? '')) ?></div>
                <?php else: ?>
                  <span class="text-muted small"><?= htmlspecialchars(ucwords(str_replace('_', ' ', (string)($r['campaign_source'] ?? 'Direct / Unlinked')))) ?></span>
                <?php endif; ?>
              </td>
              <td>
                <div><?= htmlspecialchars((string)($r['flow_name'] ?: ('Flow #' . (int)$r['flow_id']))) ?></div>
                <?php if (!empty($r['meta_flow_id'])): ?><div class="small text-muted">Meta <?= htmlspecialchars((string)$r['meta_flow_id']) ?></div><?php endif; ?>
              </td>
              <td class="fw-medium"><?= htmlspecialchars((string)($r['customer_name'] ?: '—')) ?></td>
              <td><code><?= htmlspecialchars((string)$r['customer_phone']) ?></code></td>
              <td class="small text-muted"><?= htmlspecialchars((string)$r['submitted_at']) ?></td>
              <td><span class="badge <?= $stCls ?>"><?= htmlspecialchars(ucfirst($st)) ?></span></td>
              <td class="text-end">
                <a href="<?= site_url('admin/whatsapp/flow-responses/view/' . (int)$r['id']) ?>" class="btn btn-sm btn-label-primary">View Details</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php if ($totalPages > 1): ?>
  <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div class="small text-muted">Page <?= $page ?> of <?= $totalPages ?> · <?= $total ?> total records</div>
    <nav aria-label="Flow responses pagination">
      <ul class="pagination pagination-sm mb-0">
        <?php
          $makeUrl = static function (int $p) use ($queryParams): string {
              $params = $queryParams;
              $params['page'] = $p;
              return site_url('admin/whatsapp/flow-responses?' . http_build_query($params));
          };
          $startP = max(1, $page - 2);
          $endP = min($totalPages, $page + 2);
        ?>
        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
          <a class="page-link" href="<?= $makeUrl(max(1, $page - 1)) ?>">&laquo; Prev</a>
        </li>
        <?php for ($p = $startP; $p <= $endP; $p++): ?>
          <li class="page-item <?= $p === $page ? 'active' : '' ?>">
            <a class="page-link" href="<?= $makeUrl($p) ?>"><?= $p ?></a>
          </li>
        <?php endfor; ?>
        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
          <a class="page-link" href="<?= $makeUrl(min($totalPages, $page + 1)) ?>">Next &raquo;</a>
        </li>
      </ul>
    </nav>
  </div>
  <?php endif; ?>
</div>
