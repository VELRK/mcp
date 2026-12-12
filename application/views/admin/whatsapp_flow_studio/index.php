<?php
$flows = $flows ?? [];
$vq = !empty($vendor_id) ? '?vendor_id=' . (int)$vendor_id : '';
$search = trim((string)($filters['search'] ?? ($_GET['search'] ?? '')));
$category = strtoupper(trim((string)($filters['category'] ?? ($_GET['category'] ?? ''))));
$statusFilter = strtoupper(trim((string)($filters['status'] ?? ($_GET['status'] ?? ''))));

if ($search !== '' || $category !== '' || $statusFilter !== '') {
    $flows = array_values(array_filter($flows, static function ($f) use ($search, $category, $statusFilter) {
        if ($category !== '') {
            $cats = strtoupper((string)($f['categories'] ?? ''));
            if (strpos($cats, $category) === false) {
                return false;
            }
        }
        if ($statusFilter !== '') {
            if (strtoupper((string)($f['meta_status'] ?? 'DRAFT')) !== $statusFilter) {
                return false;
            }
        }
        if ($search !== '') {
            $hay = strtolower((string)($f['name'] ?? '') . ' ' . (string)($f['meta_flow_id'] ?? ''));
            if (strpos($hay, strtolower($search)) === false) {
                return false;
            }
        }
        return true;
    }));
}

$statusCounts = ['all' => 0, 'DRAFT' => 0, 'PUBLISHED' => 0, 'DEPRECATED' => 0];
foreach (($flows_all ?? $flows) as $f) {
    $statusCounts['all']++;
    $st = strtoupper((string)($f['meta_status'] ?? 'DRAFT'));
    if (isset($statusCounts[$st])) {
        $statusCounts[$st]++;
    }
}
if (!isset($flows_all)) {
    $statusCounts = ['all' => count($flows), 'DRAFT' => 0, 'PUBLISHED' => 0, 'DEPRECATED' => 0];
    foreach ($flows as $f) {
        $st = strtoupper((string)($f['meta_status'] ?? 'DRAFT'));
        if (isset($statusCounts[$st])) {
            $statusCounts[$st]++;
        }
    }
}

$base = site_url('admin/whatsapp/flow-studio');
$tabUrl = static function (string $st) use ($base, $vendor_id, $search, $category) {
    $params = array_filter([
        'vendor_id' => !empty($vendor_id) ? (int)$vendor_id : null,
        'search' => $search !== '' ? $search : null,
        'category' => $category !== '' ? $category : null,
        'status' => $st !== '' ? $st : null,
    ], static function ($v) { return $v !== null && $v !== ''; });
    return $base . ($params ? ('?' . http_build_query($params)) : '');
};

$page_title = 'Message flows';
$page_subtitle = 'Create and publish WhatsApp Flows for this WhatsApp Business Account.';
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    'Flows',
];
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb'));

$wm_title = 'Flow Workspace';
$wm_subtitle = 'Draft locally, then publish to Meta. Published Flows can be sent from campaigns and template FLOW buttons.';
$wm_actions = '<a href="' . site_url('admin/whatsapp/dvm-enquiries') . '" class="wa-mgr-btn"><i class="mdi mdi-home-city-outline"></i> DVM Enquiries</a>'
    . '<a href="' . site_url('admin/whatsapp/flow-studio/seed-dvm-flow') . '" class="wa-mgr-btn"><i class="mdi mdi-playlist-plus"></i> Seed DVM Flow</a>'
    . '<a href="' . site_url('admin/whatsapp/flow-campaigns') . '" class="wa-mgr-btn">Flow campaigns</a>'
    . '<a href="' . site_url('admin/whatsapp/flow-studio/submissions') . '" class="wa-mgr-btn">Submissions</a>'
    . '<a href="' . site_url('admin/whatsapp/flow-studio/sync') . '" class="wa-mgr-btn"><i class="mdi mdi-sync"></i> Sync Meta</a>'
    . '<a href="' . site_url('admin/whatsapp/flow-studio/create') . '" class="wa-mgr-btn wa-mgr-btn-primary"><i class="mdi mdi-plus"></i> Create flow</a>';
$wm_cfg = $cfg ?? [];
$wm_ready = !empty($ready);
$wm_vendor_id = (int)($vendor_id ?? 0);
$wm_tabs = [
    ['label' => 'All', 'url' => $tabUrl(''), 'active' => $statusFilter === '', 'count' => $statusCounts['all']],
    ['label' => 'Draft', 'url' => $tabUrl('DRAFT'), 'active' => $statusFilter === 'DRAFT', 'count' => $statusCounts['DRAFT']],
    ['label' => 'Published', 'url' => $tabUrl('PUBLISHED'), 'active' => $statusFilter === 'PUBLISHED', 'count' => $statusCounts['PUBLISHED']],
    ['label' => 'Deprecated', 'url' => $tabUrl('DEPRECATED'), 'active' => $statusFilter === 'DEPRECATED', 'count' => $statusCounts['DEPRECATED']],
];
$this->load->view('admin/partials/wa_manager_shell', compact('wm_title', 'wm_subtitle', 'wm_actions', 'wm_cfg', 'wm_ready', 'wm_vendor_id', 'wm_tabs'));
?>

  <form class="wa-mgr-filters" method="get" action="<?= htmlspecialchars($base) ?>">
    <?php if (!empty($vendor_id)): ?><input type="hidden" name="vendor_id" value="<?= (int)$vendor_id ?>"><?php endif; ?>
    <?php if ($statusFilter !== ''): ?><input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter) ?>"><?php endif; ?>
    <input type="search" name="search" class="form-control form-control-sm" placeholder="Search flows" value="<?= htmlspecialchars($search) ?>" style="max-width:16rem">
    <select name="category" class="form-select form-select-sm" style="max-width:12rem">
      <option value="">All categories</option>
      <?php foreach (['SIGN_UP','SIGN_IN','APPOINTMENT_BOOKING','LEAD_GENERATION','CONTACT_US','CUSTOMER_SUPPORT','SURVEY','OTHER'] as $cat): ?>
        <option value="<?= $cat ?>" <?= $category === $cat ? 'selected' : '' ?>><?= $cat ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="wa-mgr-btn">Filter</button>
  </form>

  <div class="wa-mgr-body">
    <div class="table-responsive">
      <table class="wa-mgr-table">
        <thead>
          <tr>
            <th>Flow</th>
            <th>Category</th>
            <th>Status</th>
            <th>Meta ID</th>
            <th>Updated</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($flows)): ?>
          <tr>
            <td colspan="6">
              <div class="wa-mgr-empty">
                No Flows yet. Create a draft or sync existing ones from Meta.
                <div class="mt-3"><a href="<?= site_url('admin/whatsapp/flow-studio/create') ?>" class="wa-mgr-btn wa-mgr-btn-primary">Create flow</a></div>
              </div>
            </td>
          </tr>
          <?php endif; ?>
          <?php foreach ($flows as $f):
            $st = strtoupper((string)($f['meta_status'] ?? 'DRAFT'));
            $pill = 'wa-mgr-pill-draft';
            if ($st === 'PUBLISHED') $pill = 'wa-mgr-pill-published';
            if ($st === 'DEPRECATED' || $st === 'BLOCKED') $pill = 'wa-mgr-pill-deprecated';
            $localOnly = empty($f['meta_flow_id']);
          ?>
          <tr>
            <td>
              <a class="wa-mgr-name" href="<?= site_url('admin/whatsapp/flow-studio/edit/'.$f['id']) ?>"><?= htmlspecialchars($f['name']) ?></a>
              <div class="small text-muted">JSON v<?= htmlspecialchars($f['flow_json_version'] ?? '7.0') ?><?= $localOnly ? ' · Local draft' : '' ?></div>
            </td>
            <td class="small"><?= htmlspecialchars($f['categories'] ?: 'OTHER') ?></td>
            <td>
              <span class="wa-mgr-pill <?= $pill ?>"><?= htmlspecialchars($st) ?></span>
              <?php if ($localOnly): ?><span class="wa-mgr-pill wa-mgr-pill-local ms-1">Local</span><?php endif; ?>
            </td>
            <td class="font-monospace small"><?= htmlspecialchars($f['meta_flow_id'] ?: '—') ?></td>
            <td class="small text-muted"><?= htmlspecialchars($f['updated_at'] ?? '') ?></td>
            <td class="text-end text-nowrap">
              <a class="wa-mgr-btn" href="<?= site_url('admin/whatsapp/flow-studio/edit/'.$f['id']) ?>">Edit</a>
              <a class="wa-mgr-btn" href="<?= site_url('admin/whatsapp/flow-studio/clone/'.$f['id']) ?>">Duplicate</a>
              <a class="wa-mgr-btn wa-mgr-btn-danger" href="<?= site_url('admin/whatsapp/flow-studio/delete/'.$f['id']) ?>" onclick="return confirm('Delete local draft only? Meta Flow is not deleted.')">Delete</a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
