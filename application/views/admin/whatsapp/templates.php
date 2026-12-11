<?php
$page_title = 'WhatsApp Templates';
$vq = !empty($vendor_id) ? '?vendor_id=' . (int)$vendor_id : '';
$page_subtitle = 'Create, manage, and submit Meta-approved WhatsApp message templates for broadcasts and automations.';
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    'Templates',
];
$page_actions = '<a href="' . site_url('admin/whatsapp_requests/pending') . '" class="btn btn-sm btn-light"><i class="mdi mdi-phone-check-outline me-1"></i>WA Numbers</a>'
    . '<a href="' . site_url('admin/whatsapp') . '" class="btn btn-sm btn-light"><i class="mdi mdi-message-text-outline me-1"></i>Inbox</a>'
    . '<a href="' . site_url('admin/whatsapp/campaigns') . '" class="btn btn-sm btn-label-primary"><i class="mdi mdi-bullhorn-outline me-1"></i>Campaigns</a>'
    . '<a href="' . site_url('admin/whatsapp/templates' . $vq) . '" class="btn btn-sm btn-outline-success"><i class="mdi mdi-refresh me-1"></i>Refresh Status</a>'
    . '<a href="' . site_url('admin/whatsapp/templates/seed-seo-report' . $vq) . '" class="btn btn-sm btn-outline-primary"><i class="mdi mdi-file-pdf-box me-1"></i>Weekly SEO Report (PDF)</a>'
    . '<a href="' . site_url('admin/whatsapp/templates/add' . $vq) . '" class="btn btn-sm btn-primary"><i class="mdi mdi-plus me-1"></i>New Template</a>';
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));

$filters = is_array($filters ?? null) ? $filters : ['search' => '', 'category' => '', 'kind' => '', 'status' => ''];
$statusCounts = is_array($status_counts ?? null) ? $status_counts : ['all' => count($templates ?? []), 'APPROVED' => 0, 'PENDING' => 0, 'DRAFT' => 0, 'REJECTED' => 0];
$baseListUrl = site_url('admin/whatsapp/templates');
$buildTabUrl = static function (string $st) use ($baseListUrl, $vendor_id, $filters, $limit) {
    $params = array_filter([
        'vendor_id' => !empty($vendor_id) ? (int)$vendor_id : null,
        'search'    => $filters['search'] ?? '',
        'category'  => $filters['category'] ?? '',
        'kind'      => $filters['kind'] ?? '',
        'status'    => $st,
        'per_page'  => $limit !== 15 ? $limit : null,
    ], static function ($v) { return $v !== null && $v !== ''; });
    return $baseListUrl . ($params ? ('?' . http_build_query($params)) : '');
};
$hasActiveFilter = ($filters['search'] !== '' || $filters['category'] !== '' || $filters['kind'] !== '' || $filters['status'] !== '');
?>

<?php if (!empty($cfg['phone_number_id']) || !empty($vendor_id)): ?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 small text-muted">
  <div>
    <?php if (!empty($vendor_id)): ?><span class="fw-semibold text-body">Vendor #<?= (int)$vendor_id ?></span> · <?php endif; ?>
    Phone ID: <code><?= htmlspecialchars((string)($cfg['phone_number_id'] ?? '—')) ?></code>
    · WABA: <code><?= htmlspecialchars((string)($cfg['waba_id'] ?? '—')) ?></code>
    <?php if (!empty($meta_sync['ok'])): ?>
      · <span class="text-success fw-semibold"><i class="mdi mdi-check-circle-outline me-1"></i>Synced with Meta (<?= (int)$meta_sync['count'] ?>)</span>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<div class="alert alert-light border small mb-3 d-flex align-items-start gap-2">
  <i class="mdi mdi-information-outline text-primary fs-18 mt-1"></i>
  <div>
    <strong>Dynamic PDF Reports:</strong> Create <em>Weekly SEO report (PDF)</em>, wait for Meta <code>APPROVED</code>,
    then launch a Campaign &rarr; audience <strong>CSV</strong> with columns
    <code>phone,client_name,start_date,end_date,pdf_url,custom_1</code>
    so each recipient receives their tailored PDF automatically.
  </div>
</div>

<?php if (empty($ready)): ?>
<div class="alert alert-warning d-flex align-items-start gap-2">
  <i class="mdi mdi-alert-outline fs-18"></i>
  <div>
    <?= htmlspecialchars(function_exists('sk_wa_cloud_not_ready_reason')
        ? sk_wa_cloud_not_ready_reason(null, !empty($vendor_id) ? (int)$vendor_id : null)
        : 'Meta Cloud API is not connected.') ?>
    You can still draft text, image, video, and PDF templates locally; submission to Meta runs once this shop connects WhatsApp.
  </div>
</div>
<?php elseif (!empty($meta_sync['error'])): ?>
<div class="alert alert-warning d-flex align-items-start gap-2">
  <i class="mdi mdi-sync-alert fs-18"></i>
  <div>Could not refresh from Meta: <?= htmlspecialchars($meta_sync['error']) ?> Showing the latest saved copy.</div>
</div>
<?php endif; ?>

<!-- Status Filter Pills -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div class="nav nav-pills sk-pills">
    <a class="nav-item nav-link <?= ($filters['status'] ?? '') === '' ? 'active' : '' ?>" href="<?= htmlspecialchars($buildTabUrl('')) ?>">
      All <span class="badge bg-secondary-subtle text-body ms-1"><?= (int)($statusCounts['all'] ?? 0) ?></span>
    </a>
    <a class="nav-item nav-link <?= ($filters['status'] ?? '') === 'APPROVED' ? 'active' : '' ?>" href="<?= htmlspecialchars($buildTabUrl('APPROVED')) ?>">
      Approved <span class="badge bg-success-subtle text-success ms-1"><?= (int)($statusCounts['APPROVED'] ?? 0) ?></span>
    </a>
    <a class="nav-item nav-link <?= ($filters['status'] ?? '') === 'PENDING' ? 'active' : '' ?>" href="<?= htmlspecialchars($buildTabUrl('PENDING')) ?>">
      Pending <span class="badge bg-warning-subtle text-warning ms-1"><?= (int)($statusCounts['PENDING'] ?? 0) ?></span>
    </a>
    <a class="nav-item nav-link <?= ($filters['status'] ?? '') === 'DRAFT' ? 'active' : '' ?>" href="<?= htmlspecialchars($buildTabUrl('DRAFT')) ?>">
      Draft <span class="badge bg-secondary-subtle text-body ms-1"><?= (int)($statusCounts['DRAFT'] ?? 0) ?></span>
    </a>
    <a class="nav-item nav-link <?= ($filters['status'] ?? '') === 'REJECTED' ? 'active' : '' ?>" href="<?= htmlspecialchars($buildTabUrl('REJECTED')) ?>">
      Rejected / Failed <span class="badge bg-danger-subtle text-danger ms-1"><?= (int)($statusCounts['REJECTED'] ?? 0) ?></span>
    </a>
  </div>
</div>

<!-- Search & Filters -->
<div class="card sk-filter-card">
  <div class="card-body">
    <form method="get" action="<?= htmlspecialchars($baseListUrl) ?>" class="row g-2 align-items-end">
      <?php if (!empty($vendor_id)): ?>
      <input type="hidden" name="vendor_id" value="<?= (int)$vendor_id ?>">
      <?php endif; ?>
      <?php if (!empty($filters['status'])): ?>
      <input type="hidden" name="status" value="<?= htmlspecialchars($filters['status']) ?>">
      <?php endif; ?>
      <div class="col-md-4">
        <label class="form-label mb-1">Search Templates</label>
        <input type="text" name="search" class="form-control form-control-sm"
               value="<?= htmlspecialchars($filters['search'] ?? '') ?>" placeholder="Search template name, header or body…">
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label mb-1">Category</label>
        <select name="category" class="form-select form-select-sm">
          <option value="">All Categories</option>
          <?php foreach (['UTILITY' => 'Utility', 'MARKETING' => 'Marketing', 'AUTHENTICATION' => 'Authentication'] as $ck => $cl): ?>
          <option value="<?= $ck ?>" <?= ($filters['category'] ?? '') === $ck ? 'selected' : '' ?>><?= $cl ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label mb-1">Media Type</label>
        <select name="kind" class="form-select form-select-sm">
          <option value="">All Types</option>
          <option value="text" <?= ($filters['kind'] ?? '') === 'text' ? 'selected' : '' ?>>Text</option>
          <option value="image" <?= ($filters['kind'] ?? '') === 'image' ? 'selected' : '' ?>>Image</option>
          <option value="video" <?= ($filters['kind'] ?? '') === 'video' ? 'selected' : '' ?>>Video</option>
          <option value="document" <?= ($filters['kind'] ?? '') === 'document' ? 'selected' : '' ?>>PDF Document</option>
        </select>
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label mb-1">Per Page</label>
        <select name="per_page" class="form-select form-select-sm">
          <?php foreach ([10, 15, 25, 50] as $pp): ?>
          <option value="<?= $pp ?>" <?= (int)($limit ?? 15) === $pp ? 'selected' : '' ?>><?= $pp ?> / page</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-sm btn-primary flex-grow-1"><i class="mdi mdi-filter-outline me-1"></i>Apply</button>
        <?php if ($hasActiveFilter): ?>
        <a href="<?= htmlspecialchars($baseListUrl . $vq) ?>" class="btn btn-sm btn-light" title="Reset filters">Reset</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<!-- Templates Table -->
<div class="card sk-table-card">
  <div class="card-header">
    <h5 class="card-title mb-0"><i class="mdi mdi-file-document-multiple-outline me-2 text-primary"></i>Message Templates</h5>
    <span class="badge badge-label-secondary"><?= (int)($total ?? count($templates ?? [])) ?> templates</span>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>Template &amp; Preview</th>
            <th>Type</th>
            <th>Language</th>
            <th>Category</th>
            <th>Approval Status</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($templates)): ?>
          <tr>
            <td colspan="6" class="sk-empty-state">
              <i class="mdi mdi-file-document-outline"></i>
              <?= $hasActiveFilter ? 'No templates match your current filters.' : 'No templates yet. Create your first WhatsApp template to get Meta approval.' ?>
              <div class="mt-3">
                <?php if ($hasActiveFilter): ?>
                  <a href="<?= htmlspecialchars($baseListUrl . $vq) ?>" class="btn btn-sm btn-light">Clear Filters</a>
                <?php else: ?>
                  <a href="<?= site_url('admin/whatsapp/templates/add' . $vq) ?>" class="btn btn-sm btn-primary"><i class="mdi mdi-plus me-1"></i>Create Template</a>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endif; ?>
          <?php foreach (($templates ?? []) as $t): ?>
          <tr>
            <td>
              <div class="fw-semibold text-body"><?= htmlspecialchars($t['name']) ?></div>
              <?php if (!empty($t['body_text'])): ?>
                <div class="small text-muted text-truncate" style="max-width:420px;"><?= htmlspecialchars(mb_substr($t['body_text'], 0, 110)) ?></div>
              <?php endif; ?>
              <div class="d-flex flex-wrap gap-2 mt-1">
                <?php
                  $vmap = function_exists('sk_wa_cloud_decode_variable_map') ? sk_wa_cloud_decode_variable_map($t['variable_map'] ?? '') : [];
                  if ($vmap):
                ?>
                  <span class="badge badge-label-success"><i class="mdi mdi-code-braces me-1"></i><?= count($vmap) ?> variable<?= count($vmap) === 1 ? '' : 's' ?></span>
                <?php endif; ?>
                <?php
                  $btns = function_exists('sk_wa_cloud_decode_buttons') ? sk_wa_cloud_decode_buttons($t['buttons_json'] ?? ($t['meta_payload'] ?? '')) : [];
                  if ($btns):
                ?>
                  <span class="badge badge-label-info"><i class="mdi mdi-gesture-tap-button me-1"></i><?= count($btns) ?> button<?= count($btns) === 1 ? '' : 's' ?></span>
                <?php endif; ?>
              </div>
            </td>
            <td><span class="badge badge-label-info text-uppercase"><?= htmlspecialchars($t['kind']) ?></span></td>
            <td><code><?= htmlspecialchars($t['language']) ?></code></td>
            <td class="small fw-medium"><?= htmlspecialchars($t['category']) ?></td>
            <td>
              <?php
                $st = strtoupper((string)$t['status']);
                $cls = $st === 'APPROVED' ? 'badge-label-success' : ($st === 'REJECTED' || $st === 'FAILED' ? 'badge-label-danger' : ($st === 'DRAFT' ? 'badge-label-secondary' : 'badge-label-warning'));
              ?>
              <span class="badge <?= $cls ?>"><?= htmlspecialchars($st ?: 'DRAFT') ?></span>
            </td>
            <td class="text-end text-nowrap">
              <div class="sk-actions">
                <a class="btn btn-sm btn-label-primary" href="<?= site_url('admin/whatsapp/templates/edit/' . $t['id'] . $vq) ?>" title="Edit template">
                  <i class="mdi mdi-pencil-outline me-1"></i>Edit
                </a>
                <?php if ($st === 'APPROVED'): ?>
                <a class="btn btn-sm btn-label-success" href="<?= site_url('admin/whatsapp/campaigns/add?template_id=' . $t['id'] . (!empty($vendor_id) ? '&vendor_id=' . (int)$vendor_id : '')) ?>" title="Send campaign">
                  <i class="mdi mdi-send-outline me-1"></i>Campaign
                </a>
                <?php else: ?>
                <a class="btn btn-sm btn-light" href="<?= site_url('admin/whatsapp/templates/push/' . $t['id'] . $vq) ?>" title="Submit to Meta for review">
                  <i class="mdi mdi-cloud-upload-outline me-1"></i>Submit Meta
                </a>
                <?php endif; ?>
                <a class="btn btn-sm btn-label-danger btn-icon"
                   href="<?= site_url('admin/whatsapp/templates/delete/' . $t['id'] . $vq) ?>"
                   title="Delete template"
                   aria-label="Delete"
                   onclick="return confirm('Delete template <?= htmlspecialchars($t['name'], ENT_QUOTES) ?>?')">
                  <i class="mdi mdi-trash-can-outline"></i>
                </a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php
    $this->load->view('admin/partials/pagination', [
        'total' => (int)($total ?? count($templates ?? [])),
        'page' => (int)($page ?? 1),
        'limit' => (int)($limit ?? 15),
        'base_url' => $baseListUrl,
        'query_params' => array_merge($filters, ['vendor_id' => !empty($vendor_id) ? (int)$vendor_id : null]),
        'per_page_options' => [10, 15, 25, 50],
        'entity_label' => 'templates',
    ]);
  ?>
</div>
