<?php
$result = $result ?? ['rows' => [], 'total' => 0, 'page' => 1, 'per_page' => 25, 'total_pages' => 1, 'status_counts' => []];
$rows = $result['rows'] ?? [];
$total = (int)($result['total'] ?? 0);
$page = (int)($result['page'] ?? 1);
$perPage = (int)($result['per_page'] ?? 25);
$statusCounts = is_array($result['status_counts'] ?? null) ? $result['status_counts'] : [];
$filters = $filters ?? [];
$locations = $locations ?? [];
$statuses = $statuses ?? [];
$vendors = $vendors ?? [];
$isSuperView = !empty($is_super_view);
$canEdit = !empty($can_edit);
$canExport = !empty($can_export);

$queryParams = array_filter([
    'search'         => $filters['search'] ?? '',
    'location_id'    => $filters['location_id'] ?? '',
    'enquiry_status' => $filters['enquiry_status'] ?? '',
    'date_from'      => $filters['date_from'] ?? '',
    'date_to'        => $filters['date_to'] ?? '',
    'tenant_id'      => ($isSuperView && !empty($filters['tenant_id'])) ? (int)$filters['tenant_id'] : '',
    'per_page'       => $perPage,
], static function ($v) {
    return $v !== '' && $v !== null;
});
$qsBase = http_build_query($queryParams);
$base = site_url('admin/whatsapp/dvm-enquiries');

$statusMeta = [
    'NEW'                  => ['label' => 'New', 'badge' => 'badge-label-primary'],
    'CONTACTED'            => ['label' => 'Contacted', 'badge' => 'badge-label-info'],
    'SITE_VISIT_SCHEDULED' => ['label' => 'Site Visit', 'badge' => 'badge-label-warning'],
    'QUALIFIED'            => ['label' => 'Qualified', 'badge' => 'badge-label-secondary'],
    'CONVERTED'            => ['label' => 'Converted', 'badge' => 'badge-label-success'],
    'CLOSED'               => ['label' => 'Closed', 'badge' => 'badge-label-danger'],
];

$wm_title = 'Dream Villa Makers — Property Enquiries';
$wm_subtitle = 'Track Coimbatore residential plot & villa enquiries captured through the interactive Meta WhatsApp Flow.';
$wm_cfg = $cfg ?? [];
$wm_ready = !empty($ready);
$wm_vendor_id = (int)($vendor_id ?? 0);

$seedFormHtml = '<form method="post" action="' . site_url('admin/whatsapp/flow-studio/seed-dvm-flow') . '" style="display:inline-flex;margin:0">';
if (isset($this->security)) {
    $seedFormHtml .= '<input type="hidden" name="' . htmlspecialchars($this->security->get_csrf_token_name()) . '" value="' . htmlspecialchars($this->security->get_csrf_hash()) . '">';
}
$seedFormHtml .= '<input type="hidden" name="release_meta" value="1">'
    . '<button type="submit" class="wa-mgr-btn wa-mgr-btn-primary"><i class="mdi mdi-rocket-launch-outline"></i> Publish / Sync DVM Flow</button>'
    . '</form>';

$wm_actions = '<a href="' . site_url('admin/whatsapp/flow-studio') . '" class="wa-mgr-btn"><i class="mdi mdi-arrow-left"></i> Flow Studio</a>';
if ($canExport) {
    $wm_actions .= '<a href="' . site_url('admin/whatsapp/dvm-enquiries/export?' . $qsBase . '&format=csv') . '" class="wa-mgr-btn"><i class="mdi mdi-download"></i> Export CSV</a>'
        . '<a href="' . site_url('admin/whatsapp/dvm-enquiries/export?' . $qsBase . '&format=excel') . '" class="wa-mgr-btn"><i class="mdi mdi-microsoft-excel"></i> Export Excel</a>';
}
$wm_actions .= $seedFormHtml;

$tabParamsBase = $queryParams;
unset($tabParamsBase['enquiry_status'], $tabParamsBase['page']);
$buildStatusTab = static function (string $statusCode) use ($base, $tabParamsBase): string {
    $p = $tabParamsBase;
    if ($statusCode !== '') {
        $p['enquiry_status'] = $statusCode;
    }
    $qs = http_build_query($p);
    return $base . ($qs !== '' ? '?' . $qs : '');
};
$allTabCount = array_sum($statusCounts);
$activeStatus = strtoupper((string)($filters['enquiry_status'] ?? ''));
$wm_tabs = [
    ['label' => 'All Enquiries', 'url' => $buildStatusTab(''), 'active' => $activeStatus === '', 'count' => $allTabCount],
];
foreach ($statuses as $stCode) {
    $meta = $statusMeta[$stCode] ?? ['label' => $stCode];
    $wm_tabs[] = [
        'label'  => $meta['label'],
        'url'    => $buildStatusTab($stCode),
        'active' => $activeStatus === $stCode,
        'count'  => (int)($statusCounts[$stCode] ?? 0),
    ];
}
?>
<link rel="stylesheet" href="<?= base_url('assets/admin/css/whatsapp-cloud.css?v=' . (@filemtime(FCPATH . 'assets/admin/css/whatsapp-cloud.css') ?: '20261212')) ?>">

<?php $this->load->view('admin/partials/wa_manager_shell', compact('wm_title', 'wm_subtitle', 'wm_actions', 'wm_cfg', 'wm_ready', 'wm_vendor_id', 'wm_tabs')); ?>

  <form class="wa-mgr-filters" method="get" action="<?= htmlspecialchars($base) ?>">
    <?php if ($activeStatus !== ''): ?><input type="hidden" name="enquiry_status" value="<?= htmlspecialchars($activeStatus) ?>"><?php endif; ?>
    <input type="search" name="search" class="form-control form-control-sm" placeholder="Search ref, name, phone, project…" value="<?= htmlspecialchars((string)($filters['search'] ?? '')) ?>" style="min-width:16rem;max-width:20rem">
    <select name="location_id" class="form-select form-select-sm" style="max-width:14rem">
      <option value="">All Coimbatore Locations</option>
      <?php foreach ($locations as $loc): ?>
        <option value="<?= htmlspecialchars((string)$loc['id']) ?>" <?= ((string)($filters['location_id'] ?? '') === (string)$loc['id']) ? 'selected' : '' ?>>
          <?= htmlspecialchars((string)$loc['title']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <?php if ($isSuperView && $vendors): ?>
      <select name="tenant_id" class="form-select form-select-sm" style="max-width:13rem">
        <option value="">All Tenants</option>
        <?php foreach ($vendors as $v): ?>
          <option value="<?= (int)$v['id'] ?>" <?= (int)($filters['tenant_id'] ?? 0) === (int)$v['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars((string)$v['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    <?php endif; ?>
    <input type="date" name="date_from" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($filters['date_from'] ?? '')) ?>" title="From Date" style="max-width:10rem">
    <input type="date" name="date_to" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($filters['date_to'] ?? '')) ?>" title="To Date" style="max-width:10rem">
    <button type="submit" class="wa-mgr-btn wa-mgr-btn-primary"><i class="mdi mdi-magnify"></i> Filter</button>
    <?php if (!empty(array_filter($filters, static fn($v, $k) => !in_array($k, ['page', 'per_page'], true) && $v !== '', ARRAY_FILTER_USE_BOTH))): ?>
      <a href="<?= htmlspecialchars($base) ?>" class="wa-mgr-btn">Reset</a>
    <?php endif; ?>
  </form>

  <div class="card sk-table-card">
    <div class="card-body p-0">
      <?php if (empty($rows)): ?>
        <div class="text-center py-5 px-3">
          <div class="mb-2 text-success"><i class="mdi mdi-home-city-outline" style="font-size:2.5rem;"></i></div>
          <h5 class="mb-1">No Dream Villa Makers enquiries yet</h5>
          <p class="text-muted small mb-3">Once customers complete the Dream Villa Makers Meta Flow or webhook sync runs, enquiries appear here with full Coimbatore project attribution.</p>
          <a href="<?= site_url('admin/whatsapp/flow-studio/seed-dvm-flow') ?>" class="wa-mgr-btn wa-mgr-btn-primary"><i class="mdi mdi-playlist-plus"></i> Seed DVM Flow</a>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead>
              <tr>
                <th>Enquiry Ref</th>
                <th>Customer</th>
                <th>Location &amp; Project</th>
                <th>Plot / Budget / Purpose</th>
                <th>Campaign &amp; Flow</th>
                <th>Status</th>
                <th>Submitted</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $row):
                $st = strtoupper((string)($row['enquiry_status'] ?? 'NEW'));
                $stInfo = $statusMeta[$st] ?? ['label' => $st, 'badge' => 'badge-label-secondary'];
                $rowJson = htmlspecialchars((string)json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8');
              ?>
                <tr>
                  <td>
                    <span class="fw-semibold text-success"><?= htmlspecialchars((string)($row['enquiry_ref'] ?? '')) ?></span>
                    <?php if ($isSuperView && !empty($row['tenant_name'])): ?>
                      <div class="text-muted small"><?= htmlspecialchars((string)$row['tenant_name']) ?></div>
                    <?php endif; ?>
                  </td>
                  <td>
                    <div class="fw-semibold"><?= htmlspecialchars((string)($row['customer_name'] ?? '')) ?></div>
                    <div class="text-muted small"><i class="mdi mdi-phone-outline me-1"></i><?= htmlspecialchars((string)($row['mobile_number'] ?: $row['wa_phone'] ?? '')) ?></div>
                    <?php if (!empty($row['email'])): ?>
                      <div class="text-muted small"><i class="mdi mdi-email-outline me-1"></i><?= htmlspecialchars((string)$row['email']) ?></div>
                    <?php endif; ?>
                  </td>
                  <td>
                    <div class="fw-medium"><?= htmlspecialchars((string)($row['selected_project'] ?? '')) ?></div>
                    <div class="text-muted small"><i class="mdi mdi-map-marker-outline me-1"></i><?= htmlspecialchars((string)($row['selected_location'] ?? '')) ?></div>
                  </td>
                  <td>
                    <div class="small"><?= htmlspecialchars((string)($row['preferred_plot_size'] ?: 'Any size')) ?></div>
                    <div class="text-muted small"><?= htmlspecialchars((string)($row['budget'] ?: '—')) ?> · <?= htmlspecialchars((string)($row['purchase_purpose'] ?: 'Investment')) ?></div>
                  </td>
                  <td>
                    <div class="small fw-medium"><?= htmlspecialchars((string)($row['campaign_name'] ?: 'Direct Flow')) ?></div>
                    <?php if (!empty($row['meta_flow_id'])): ?>
                      <div class="text-muted small">Meta Flow: <code><?= htmlspecialchars((string)$row['meta_flow_id']) ?></code></div>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if ($canEdit): ?>
                      <select class="form-select form-select-sm js-dvm-status" data-id="<?= (int)$row['id'] ?>" style="min-width:130px;">
                        <?php foreach ($statuses as $opt): ?>
                          <option value="<?= htmlspecialchars($opt) ?>" <?= $st === $opt ? 'selected' : '' ?>>
                            <?= htmlspecialchars(($statusMeta[$opt]['label'] ?? $opt)) ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    <?php else: ?>
                      <span class="badge <?= htmlspecialchars($stInfo['badge']) ?>"><?= htmlspecialchars($stInfo['label']) ?></span>
                    <?php endif; ?>
                  </td>
                  <td class="small text-muted">
                    <?= htmlspecialchars((string)($row['submitted_at'] ?? '')) ?>
                  </td>
                  <td class="text-end">
                    <button type="button" class="wa-mgr-btn js-dvm-detail" data-enquiry="<?= $rowJson ?>" title="Inspect full enquiry">
                      <i class="mdi mdi-eye-outline"></i> Details
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php
          $limit = $perPage;
          $base_url = $base;
          $query_params = $queryParams;
          $per_page_options = [15, 25, 50, 100];
          $entity_label = 'enquiries';
          $this->load->view('admin/partials/pagination', compact('total', 'limit', 'page', 'base_url', 'query_params', 'per_page_options', 'entity_label'));
        ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="modal fade" id="dvmEnquiryModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="mdi mdi-home-city-outline text-success me-1"></i> <span id="dvmModalRef">Property Enquiry</span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="dvmModalBody"></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  var statusEndpointBase = <?= json_encode(site_url('admin/whatsapp/dvm-enquiries/status/')) ?>;

  function escHtml(v) {
    return String(v == null ? '' : v)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  document.querySelectorAll('.js-dvm-status').forEach(function (sel) {
    sel.addEventListener('change', function () {
      var id = sel.getAttribute('data-id');
      var nextVal = sel.value;
      var fd = new URLSearchParams();
      fd.set('enquiry_status', nextVal);
      var nameMeta = document.querySelector('meta[name="csrf-token-name"]');
      var hashMeta = document.querySelector('meta[name="csrf-token"]');
      if (nameMeta && hashMeta && nameMeta.content && hashMeta.content) {
        fd.set(nameMeta.content, hashMeta.content);
      }
      sel.disabled = true;
      fetch(statusEndpointBase + id, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        body: fd
      })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        sel.disabled = false;
        if (!data || !data.ok) {
          alert((data && data.error) ? data.error : 'Could not update enquiry status.');
        }
      })
      .catch(function () {
        sel.disabled = false;
        alert('Failed to update enquiry status.');
      });
    });
  });

  var modalEl = document.getElementById('dvmEnquiryModal');
  var modalTitleEl = document.getElementById('dvmModalRef');
  var modalBodyEl = document.getElementById('dvmModalBody');
  document.querySelectorAll('.js-dvm-detail').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var data = {};
      try { data = JSON.parse(btn.getAttribute('data-enquiry') || '{}'); } catch (e) {}
      if (modalTitleEl) {
        modalTitleEl.textContent = (data.enquiry_ref || 'Property Enquiry') + ' — ' + (data.customer_name || '');
      }
      var rawPretty = data.raw_payload_json || '{}';
      try {
        rawPretty = JSON.stringify(JSON.parse(rawPretty), null, 2);
      } catch (e) {}
      if (modalBodyEl) {
        modalBodyEl.innerHTML =
          '<div class="row g-3 mb-3">' +
            '<div class="col-md-6"><div class="border rounded p-2"><div class="text-muted small">Customer</div><div class="fw-semibold">' + escHtml(data.customer_name) + '</div><div class="small">Mobile: ' + escHtml(data.mobile_number) + '</div><div class="small">WA Phone: ' + escHtml(data.wa_phone) + '</div><div class="small">Email: ' + escHtml(data.email || '—') + '</div></div></div>' +
            '<div class="col-md-6"><div class="border rounded p-2"><div class="text-muted small">Coimbatore Property</div><div class="fw-semibold">' + escHtml(data.selected_project) + '</div><div class="small">Location: ' + escHtml(data.selected_location) + '</div><div class="small">Plot Size: ' + escHtml(data.preferred_plot_size || '—') + '</div><div class="small">Budget / Purpose: ' + escHtml(data.budget || '—') + ' · ' + escHtml(data.purchase_purpose || '—') + '</div></div></div>' +
            '<div class="col-12"><div class="border rounded p-2 small"><strong>Correlation:</strong> Campaign: ' + escHtml(data.campaign_name || 'Direct Flow') + ' | Flow ID: ' + escHtml(data.flow_id || '—') + ' | Meta Flow: <code>' + escHtml(data.meta_flow_id || '—') + '</code> | WAMID: <code>' + escHtml(data.wamid || '—') + '</code></div></div>' +
          '</div>' +
          '<label class="form-label small fw-semibold">Raw Flow Payload</label>' +
          '<pre class="bg-light border rounded p-2 small mb-0" style="max-height:240px;overflow:auto;">' + escHtml(rawPretty) + '</pre>';
      }
      if (modalEl && window.bootstrap && window.bootstrap.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
      }
    });
  });
})();
</script>
