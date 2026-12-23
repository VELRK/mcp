<?php
$vq = !empty($vendor_id) ? '?vendor_id=' . (int)$vendor_id : '';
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

$page_title = 'Message templates';
$page_subtitle = 'Create and manage WhatsApp message templates for this business account.';
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    'Templates',
];
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb'));

$wm_title = 'Template Workspace';
$wm_subtitle = 'Local drafts stay private until you submit them to Meta for approval.';
$createOrderForm = '';
if (!empty($vendor_id)) {
    $createOrderForm = '<form method="post" action="' . site_url('admin/whatsapp/order-templates/create') . '" class="d-inline">'
        . '<input type="hidden" name="' . htmlspecialchars($this->security->get_csrf_token_name()) . '" value="' . htmlspecialchars($this->security->get_csrf_hash()) . '">'
        . '<input type="hidden" name="vendor_id" value="' . (int)$vendor_id . '">'
        . '<button type="submit" class="wa-mgr-btn" onclick="return confirm(\'Create the shop order templates now?\')">Create order templates</button>'
        . '</form>';
}
$wm_actions = '<a href="' . site_url('admin/whatsapp/campaigns') . '" class="wa-mgr-btn">Campaigns</a>'
    . '<a href="' . site_url('admin/whatsapp/templates' . $vq) . '" class="wa-mgr-btn"><i class="mdi mdi-refresh"></i> Refresh status</a>'
    . $createOrderForm
    . '<a href="' . site_url('admin/whatsapp/templates/add' . $vq) . '" class="wa-mgr-btn wa-mgr-btn-primary"><i class="mdi mdi-plus"></i> Create template</a>';
$wm_cfg = $cfg ?? [];
$wm_ready = !empty($ready);
$wm_sync = $meta_sync ?? null;
$wm_vendor_id = (int)($vendor_id ?? 0);
$wm_tabs = [
    ['label' => 'All', 'url' => $buildTabUrl(''), 'active' => ($filters['status'] ?? '') === '', 'count' => (int)($statusCounts['all'] ?? 0)],
    ['label' => 'Approved', 'url' => $buildTabUrl('APPROVED'), 'active' => ($filters['status'] ?? '') === 'APPROVED', 'count' => (int)($statusCounts['APPROVED'] ?? 0)],
    ['label' => 'Pending', 'url' => $buildTabUrl('PENDING'), 'active' => ($filters['status'] ?? '') === 'PENDING', 'count' => (int)($statusCounts['PENDING'] ?? 0)],
    ['label' => 'Draft', 'url' => $buildTabUrl('DRAFT'), 'active' => ($filters['status'] ?? '') === 'DRAFT', 'count' => (int)($statusCounts['DRAFT'] ?? 0)],
    ['label' => 'Rejected', 'url' => $buildTabUrl('REJECTED'), 'active' => ($filters['status'] ?? '') === 'REJECTED', 'count' => (int)($statusCounts['REJECTED'] ?? 0)],
];
$this->load->view('admin/partials/wa_manager_shell', compact('wm_title', 'wm_subtitle', 'wm_actions', 'wm_cfg', 'wm_ready', 'wm_sync', 'wm_vendor_id', 'wm_tabs'));
?>

  <form class="wa-mgr-filters" method="get" action="<?= htmlspecialchars($baseListUrl) ?>">
    <?php if (!empty($vendor_id)): ?><input type="hidden" name="vendor_id" value="<?= (int)$vendor_id ?>"><?php endif; ?>
    <?php if (!empty($filters['status'])): ?><input type="hidden" name="status" value="<?= htmlspecialchars($filters['status']) ?>"><?php endif; ?>
    <input type="search" name="search" class="form-control form-control-sm" placeholder="Search name or body" value="<?= htmlspecialchars($filters['search'] ?? '') ?>">
    <select name="category" class="form-select form-select-sm">
      <option value="">All categories</option>
      <?php foreach (['MARKETING' => 'Marketing', 'UTILITY' => 'Utility', 'AUTHENTICATION' => 'Authentication'] as $ck => $cl): ?>
        <option value="<?= $ck ?>" <?= ($filters['category'] ?? '') === $ck ? 'selected' : '' ?>><?= $cl ?></option>
      <?php endforeach; ?>
    </select>
    <select name="kind" class="form-select form-select-sm">
      <option value="">All header types</option>
      <option value="text" <?= ($filters['kind'] ?? '') === 'text' ? 'selected' : '' ?>>Text / none</option>
      <option value="image" <?= ($filters['kind'] ?? '') === 'image' ? 'selected' : '' ?>>Image</option>
      <option value="video" <?= ($filters['kind'] ?? '') === 'video' ? 'selected' : '' ?>>Video</option>
      <option value="document" <?= ($filters['kind'] ?? '') === 'document' ? 'selected' : '' ?>>Document</option>
    </select>
    <select name="per_page" class="form-select form-select-sm" style="max-width:7rem">
      <?php foreach ([10, 15, 25, 50] as $pp): ?>
        <option value="<?= $pp ?>" <?= (int)($limit ?? 15) === $pp ? 'selected' : '' ?>><?= $pp ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="wa-mgr-btn">Filter</button>
    <?php if ($hasActiveFilter): ?>
      <a href="<?= htmlspecialchars($baseListUrl . $vq) ?>" class="wa-mgr-btn">Reset</a>
    <?php endif; ?>
  </form>

  <div class="wa-mgr-body">
    <div class="table-responsive">
      <table class="wa-mgr-table">
        <thead>
          <tr>
            <th>Template</th>
            <th>Language</th>
            <th>Category</th>
            <th>Status</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($templates)): ?>
          <tr>
            <td colspan="5">
              <div class="wa-mgr-empty">
                <?= $hasActiveFilter ? 'No templates match these filters.' : 'No templates yet. Create a template, or click Create order templates for the shop event messages.' ?>
                <div class="mt-3">
                  <a href="<?= site_url('admin/whatsapp/templates/add' . $vq) ?>" class="wa-mgr-btn wa-mgr-btn-primary">Create template</a>
                </div>
              </div>
            </td>
          </tr>
          <?php endif; ?>
          <?php foreach (($templates ?? []) as $t):
            $st = strtoupper((string)$t['status']);
            $pill = 'wa-mgr-pill-draft';
            if ($st === 'APPROVED') $pill = 'wa-mgr-pill-approved';
            elseif ($st === 'PENDING') $pill = 'wa-mgr-pill-pending';
            elseif ($st === 'REJECTED' || $st === 'FAILED') $pill = 'wa-mgr-pill-rejected';
            $reject = function_exists('sk_wa_cloud_template_rejection_reason') ? sk_wa_cloud_template_rejection_reason($t) : '';
            $localOnly = empty($t['meta_id']) && in_array($st, ['', 'DRAFT'], true);
          ?>
          <tr>
            <td>
              <a class="wa-mgr-name" href="<?= site_url('admin/whatsapp/templates/view/' . $t['id'] . $vq) ?>"><?= htmlspecialchars($t['name']) ?></a>
              <?php if (!empty($t['body_text'])): ?>
                <div class="small text-muted text-truncate" style="max-width:250px"><?= htmlspecialchars(function_exists('mb_substr') ? mb_substr($t['body_text'], 0, 110) : substr($t['body_text'], 0, 110)) ?></div>
              <?php endif; ?>
              <div class="small text-muted mt-1 text-uppercase"><?= htmlspecialchars($t['kind'] ?? 'text') ?></div>
            </td>
            <td><code><?= htmlspecialchars($t['language']) ?></code></td>
            <td><?= htmlspecialchars($t['category']) ?></td>
            <td>
              <span class="wa-mgr-pill <?= $pill ?>"><?= htmlspecialchars($st ?: 'DRAFT') ?></span>
              <?php if ($localOnly): ?><span class="wa-mgr-pill wa-mgr-pill-local ms-1">Local draft</span><?php endif; ?>
              <?php if (($st === 'REJECTED' || $st === 'FAILED') && $reject !== ''): ?>
                <div class="wa-mgr-reject mt-1"><?= htmlspecialchars($reject) ?></div>
              <?php endif; ?>
            </td>
            <td class="text-end text-nowrap">
              <a class="wa-mgr-btn" href="<?= site_url('admin/whatsapp/templates/view/' . $t['id'] . $vq) ?>">View</a>
              <a class="wa-mgr-btn" href="<?= site_url('admin/whatsapp/templates/edit/' . $t['id'] . $vq) ?>">Edit</a>
              <?php if ($st === 'APPROVED'): ?>
                <a class="wa-mgr-btn" href="<?= site_url('admin/whatsapp/campaigns/add?template_id=' . $t['id'] . (!empty($vendor_id) ? '&vendor_id=' . (int)$vendor_id : '')) ?>">Campaign</a>
              <?php elseif (in_array($st, ['DRAFT', 'REJECTED', 'FAILED', ''], true)): ?>
                <a class="wa-mgr-btn wa-mgr-btn-primary" href="<?= site_url('admin/whatsapp/templates/push/' . $t['id'] . $vq) ?>">Submit to Meta</a>
              <?php endif; ?>
              <a class="wa-mgr-btn wa-mgr-btn-danger" href="<?= site_url('admin/whatsapp/templates/delete/' . $t['id'] . $vq) ?>" onclick="return confirm('Delete template <?= htmlspecialchars($t['name'], ENT_QUOTES) ?>?')">Delete</a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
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
</div>
