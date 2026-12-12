<?php
$metrics = $metrics ?? [];
$campaigns = $campaigns ?? [];
$flows = $flows ?? [];
$vendors = $vendors ?? [];
$isSuperView = !empty($is_super_view);
$filterTenant = (int)($filter_tenant ?? 0);
$filterFlow = (int)($filter_flow ?? 0);
$page_title = 'Flow Campaigns & Analytics';
$page_subtitle = 'Monitor campaign performance, delivery rates, completed submissions, and conversion metrics.';
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    ['label' => 'Flow Studio', 'url' => site_url('admin/whatsapp/flow-studio')],
    'Flow Campaigns',
];
$page_actions = '<a href="' . site_url('admin/whatsapp/flow-studio') . '" class="btn btn-sm btn-light"><i class="mdi mdi-sitemap me-1"></i>Flow Studio</a>'
    . '<a href="' . site_url('admin/whatsapp/flow-responses') . '" class="btn btn-sm btn-outline-primary"><i class="mdi mdi-table-eye me-1"></i>All Responses</a>';
if (!empty($can_create)) {
    $page_actions .= '<a href="' . site_url('admin/whatsapp/flow-campaigns/add') . '" class="btn btn-sm btn-primary"><i class="mdi mdi-plus me-1"></i>New Flow Campaign</a>';
}
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>
<link rel="stylesheet" href="<?= base_url('assets/admin/css/whatsapp-cloud.css?v=' . (@filemtime(FCPATH . 'assets/admin/css/whatsapp-cloud.css') ?: '20261211')) ?>">

<?php if (empty($ready)): ?>
<div class="alert alert-warning mb-3">Meta Cloud API is not connected for this workspace. You can review reports or prepare drafts, then connect Cloud API before launching sends.</div>
<?php endif; ?>

<form method="get" class="card sk-table-card mb-3">
  <div class="card-body py-2">
    <div class="row g-2 align-items-end">
      <?php if ($isSuperView && $vendors): ?>
      <div class="col-md-3">
        <label class="form-label small mb-1">Tenant / Vendor</label>
        <select name="tenant_id" class="form-select form-select-sm">
          <option value="0">All Tenants</option>
          <?php foreach ($vendors as $v): ?>
            <option value="<?= (int)$v['id'] ?>" <?= $filterTenant === (int)$v['id'] ? 'selected' : '' ?>><?= htmlspecialchars($v['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
      <div class="col-md-3">
        <label class="form-label small mb-1">Filter by Flow</label>
        <select name="flow_id" class="form-select form-select-sm">
          <option value="0">All Flows</option>
          <?php foreach ($flows as $fl): ?>
            <option value="<?= (int)$fl['id'] ?>" <?= $filterFlow === (int)$fl['id'] ? 'selected' : '' ?>><?= htmlspecialchars($fl['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-auto">
        <button type="submit" class="btn btn-sm btn-primary"><i class="mdi mdi-filter-outline me-1"></i>Apply</button>
        <a href="<?= site_url('admin/whatsapp/flow-campaigns') ?>" class="btn btn-sm btn-light border">Reset</a>
      </div>
    </div>
  </div>
</form>

<div class="row g-3 mb-3">
  <div class="col-6 col-md-3 col-xl">
    <div class="wa-stat">
      <div class="wa-stat-n"><?= (int)($metrics['total_campaigns'] ?? 0) ?></div>
      <div class="wa-stat-l">Total Campaigns</div>
    </div>
  </div>
  <div class="col-6 col-md-3 col-xl">
    <div class="wa-stat">
      <div class="wa-stat-n"><?= (int)($metrics['total_sent'] ?? 0) ?></div>
      <div class="wa-stat-l">Messages Sent</div>
    </div>
  </div>
  <div class="col-6 col-md-3 col-xl">
    <div class="wa-stat ok">
      <div class="wa-stat-n"><?= (int)($metrics['delivered'] ?? 0) ?></div>
      <div class="wa-stat-l">Delivered</div>
    </div>
  </div>
  <div class="col-6 col-md-3 col-xl">
    <div class="wa-stat ok">
      <div class="wa-stat-n"><?= (int)($metrics['read'] ?? 0) ?></div>
      <div class="wa-stat-l">Read</div>
    </div>
  </div>
  <div class="col-6 col-md-3 col-xl">
    <div class="wa-stat ok">
      <div class="wa-stat-n"><?= (int)($metrics['completed_submissions'] ?? 0) ?></div>
      <div class="wa-stat-l">Completed Submissions</div>
    </div>
  </div>
  <div class="col-6 col-md-3 col-xl">
    <div class="wa-stat">
      <div class="wa-stat-n"><?= (int)($metrics['incomplete_submissions'] ?? 0) ?></div>
      <div class="wa-stat-l">Incomplete</div>
    </div>
  </div>
  <div class="col-6 col-md-3 col-xl">
    <div class="wa-stat bad">
      <div class="wa-stat-n"><?= (int)($metrics['failed'] ?? 0) ?></div>
      <div class="wa-stat-l">Failed</div>
    </div>
  </div>
  <div class="col-6 col-md-3 col-xl">
    <div class="wa-stat ok">
      <div class="wa-stat-n"><?= number_format((float)($metrics['conversion_rate'] ?? 0), 1) ?>%</div>
      <div class="wa-stat-l">Conversion %</div>
    </div>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-8">
    <div class="card sk-table-card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Campaign-Wise Delivery &amp; Submissions</h5>
        <span class="small text-muted">Sent vs Delivered vs Read vs Completed</span>
      </div>
      <div class="card-body">
        <div id="fcPerfChart" style="min-height:270px"></div>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card sk-table-card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Submission Conversion %</h5>
        <span class="small text-muted">Per campaign</span>
      </div>
      <div class="card-body">
        <div id="fcConvChart" style="min-height:270px"></div>
      </div>
    </div>
  </div>
</div>

<div class="card sk-table-card">
  <div class="card-header d-flex flex-wrap gap-2 align-items-center justify-content-between">
    <div>
      <h5 class="card-title mb-0">Flow Broadcast Campaigns</h5>
    </div>
    <span class="badge badge-label-secondary"><?= count($campaigns) ?> campaigns</span>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Campaign</th>
            <th>Flow &amp; Template</th>
            <th>Status</th>
            <th>Sent / Deliv / Read</th>
            <th>Submissions</th>
            <th>Conv %</th>
            <th>Timeline</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($campaigns)): ?>
          <tr><td colspan="8" class="sk-empty-state"><i class="mdi mdi-sitemap"></i>No Flow campaigns yet. Create one to broadcast interactive Flows and track customer answers.</td></tr>
          <?php endif; ?>
          <?php foreach ($campaigns as $c):
              $cid = (int)($c['legacy_campaign_id'] ?: $c['id']);
              $st = strtolower((string)($c['status'] ?? 'draft'));
              $cls = match ($st) {
                  'completed' => 'badge-label-success',
                  'failed'    => 'badge-label-danger',
                  'sending'   => 'badge-label-primary',
                  'paused'    => 'badge-label-warning',
                  'scheduled' => 'badge-label-info',
                  default     => 'badge-label-secondary',
              };
              $cSent = (int)($c['sent_count'] ?? 0);
              $cDel = (int)($c['delivered_count'] ?? 0);
              $cRead = (int)($c['read_count'] ?? 0);
              $cSub = (int)($c['completed_submissions_count'] ?? 0);
              $cBase = $cDel > 0 ? $cDel : $cSent;
              $conv = $cBase > 0 ? round(($cSub / $cBase) * 100, 1) : 0.0;
          ?>
          <tr>
            <td>
              <div class="fw-semibold"><?= htmlspecialchars((string)$c['name']) ?></div>
              <div class="small text-muted"><code><?= htmlspecialchars((string)($c['campaign_code'] ?? ('#' . $cid))) ?></code> · <?= (int)($c['total_recipients'] ?? 0) ?> recipients</div>
            </td>
            <td>
              <div><?= htmlspecialchars((string)($c['flow_name'] ?: ('Flow #' . (int)$c['flow_id']))) ?></div>
              <div class="small text-muted">
                <?= strtoupper((string)($c['delivery_mode'] ?? 'template')) === 'INTERACTIVE' ? 'Standalone Flow (24h)' : ('Template: ' . htmlspecialchars((string)($c['template_name'] ?: 'Flow Template'))) ?>
              </div>
            </td>
            <td><span class="badge <?= $cls ?>"><?= htmlspecialchars(ucfirst($st)) ?></span></td>
            <td class="small">
              <span class="text-primary fw-semibold"><?= $cSent ?></span> /
              <span class="text-success fw-semibold"><?= $cDel ?></span> /
              <span class="text-info fw-semibold"><?= $cRead ?></span>
              <?php if ((int)($c['failed_count'] ?? 0) > 0): ?>
                <div class="text-danger"><?= (int)$c['failed_count'] ?> failed</div>
              <?php endif; ?>
            </td>
            <td>
              <a href="<?= site_url('admin/whatsapp/flow-responses?campaign_id=' . (int)$c['id']) ?>" class="fw-semibold">
                <?= $cSub ?> responses
              </a>
            </td>
            <td class="fw-semibold text-success"><?= number_format($conv, 1) ?>%</td>
            <td class="small text-muted">
              <div>Created: <?= htmlspecialchars(substr((string)($c['created_at'] ?? ''), 0, 16)) ?></div>
              <?php if (!empty($c['scheduled_at'])): ?><div>Scheduled: <?= htmlspecialchars(substr((string)$c['scheduled_at'], 0, 16)) ?></div><?php endif; ?>
              <?php if (!empty($c['sent_at'])): ?><div>Sent: <?= htmlspecialchars(substr((string)$c['sent_at'], 0, 16)) ?></div><?php endif; ?>
              <?php if (!empty($c['completed_at'])): ?><div>Completed: <?= htmlspecialchars(substr((string)$c['completed_at'], 0, 16)) ?></div><?php endif; ?>
            </td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-label-primary" href="<?= site_url('admin/whatsapp/flow-campaigns/view/' . $cid) ?>">Report</a>
              <?php if (!empty($can_edit) && in_array($st, ['draft', 'sending', 'scheduled'], true) && (int)($c['queued_count'] ?? 0) > 0): ?>
                <form method="post" action="<?= site_url('admin/whatsapp/flow-campaigns/status/' . $cid) ?>" class="d-inline">
                  <input type="hidden" name="status" value="paused">
                  <button type="submit" class="btn btn-sm btn-outline-warning" title="Pause campaign">Pause</button>
                </form>
              <?php elseif (!empty($can_edit) && $st === 'paused'): ?>
                <form method="post" action="<?= site_url('admin/whatsapp/flow-campaigns/status/' . $cid) ?>" class="d-inline">
                  <input type="hidden" name="status" value="sending">
                  <button type="submit" class="btn btn-sm btn-outline-success" title="Resume campaign">Resume</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script src="<?= base_url('assets/aquiry/libs/apexcharts/apexcharts.min.js') ?>"></script>
<script>
(function () {
  if (typeof ApexCharts === 'undefined') return;
  var seriesData = <?= json_encode($metrics['chart_series'] ?? [], JSON_UNESCAPED_UNICODE) ?>;
  if (!Array.isArray(seriesData) || !seriesData.length) {
    document.getElementById('fcPerfChart').innerHTML = '<div class="text-muted small py-5 text-center">No campaign chart data yet.</div>';
    document.getElementById('fcConvChart').innerHTML = '<div class="text-muted small py-5 text-center">No conversion data yet.</div>';
    return;
  }
  var labels = seriesData.map(function (r) { return (r.name || '').slice(0, 18); });
  new ApexCharts(document.querySelector('#fcPerfChart'), {
    chart: { type: 'bar', height: 270, toolbar: { show: false } },
    colors: ['#0ea5e9', '#10b981', '#6366f1', '#047857'],
    plotOptions: { bar: { columnWidth: '58%', borderRadius: 4 } },
    dataLabels: { enabled: false },
    series: [
      { name: 'Sent', data: seriesData.map(function (r) { return r.sent || 0; }) },
      { name: 'Delivered', data: seriesData.map(function (r) { return r.delivered || 0; }) },
      { name: 'Read', data: seriesData.map(function (r) { return r.read || 0; }) },
      { name: 'Submissions', data: seriesData.map(function (r) { return r.completed || 0; }) }
    ],
    xaxis: { categories: labels },
    legend: { position: 'top' }
  }).render();

  new ApexCharts(document.querySelector('#fcConvChart'), {
    chart: { type: 'bar', height: 270, toolbar: { show: false } },
    colors: ['#059669'],
    plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '55%' } },
    dataLabels: { enabled: true, formatter: function (v) { return v + '%'; } },
    series: [{ name: 'Conversion %', data: seriesData.map(function (r) { return r.conversion || 0; }) }],
    xaxis: { categories: labels, max: 100 }
  }).render();
})();
</script>
