<?php
$currency = sk_currency_symbol($settings);
$page_title = 'Sales & Order Reports';
$page_subtitle = 'Track revenue trends, order fulfillment breakdown, and top-performing products.';
$breadcrumb = [
    ['label' => 'Admin', 'url' => site_url('admin/dashboard')],
    'Reports',
];
$page_actions = '<a href="' . site_url('admin/reports/export?from=' . urlencode($from) . '&to=' . urlencode($to)) . '" class="btn btn-sm btn-primary"><i class="mdi mdi-download me-1"></i>Export CSV</a>';
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>

<div class="card sk-filter-card mb-3">
  <div class="card-body">
    <form method="GET" class="d-flex gap-2 align-items-center flex-wrap">
      <label class="form-label mb-0 small">From</label>
      <input type="date" name="from" class="form-control form-control-sm" style="max-width:165px;" value="<?= htmlspecialchars($from) ?>">
      <label class="form-label mb-0 small">To</label>
      <input type="date" name="to" class="form-control form-control-sm" style="max-width:165px;" value="<?= htmlspecialchars($to) ?>">
      <button class="btn btn-sm btn-primary px-3">Apply</button>
    </form>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-6 col-md-3">
    <div class="card sk-stat-card h-100 mb-0"><div class="card-body d-flex align-items-center justify-content-between">
      <div>
        <div class="text-muted small">Total Revenue</div>
        <div class="fs-4 fw-bold text-success mt-1"><?= $currency . number_format($revenue,0) ?></div>
      </div>
      <div class="sk-stat-icon bg-success-subtle text-success"><i class="mdi mdi-currency-inr"></i></div>
    </div></div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card sk-stat-card h-100 mb-0"><div class="card-body d-flex align-items-center justify-content-between">
      <div>
        <div class="text-muted small">Total Orders</div>
        <div class="fs-4 fw-bold text-primary mt-1"><?= number_format($order_count) ?></div>
      </div>
      <div class="sk-stat-icon bg-primary-subtle text-primary"><i class="mdi mdi-cart-outline"></i></div>
    </div></div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card sk-stat-card h-100 mb-0"><div class="card-body d-flex align-items-center justify-content-between">
      <div>
        <div class="text-muted small">Avg. Order Value</div>
        <div class="fs-4 fw-bold mt-1">
          <?= $order_count > 0 ? $currency . number_format($revenue / $order_count, 0) : $currency.'0' ?>
        </div>
      </div>
      <div class="sk-stat-icon bg-warning-subtle text-warning"><i class="mdi mdi-chart-line"></i></div>
    </div></div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card sk-stat-card h-100 mb-0"><div class="card-body d-flex align-items-center justify-content-between">
      <?php
        $delivered = 0;
        foreach ($by_status as $bs) { if ($bs['status']==='delivered') $delivered = $bs['count']; }
      ?>
      <div>
        <div class="text-muted small">Delivered Orders</div>
        <div class="fs-4 fw-bold text-info mt-1"><?= number_format($delivered) ?></div>
      </div>
      <div class="sk-stat-icon bg-info-subtle text-info"><i class="mdi mdi-package-variant-closed"></i></div>
    </div></div>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-8">
    <div class="card sk-table-card h-100">
      <div class="card-header"><h5 class="card-title mb-0">Revenue by Day</h5></div>
      <div class="card-body"><div id="reportChart" style="min-height:280px;"></div></div>
    </div>
  </div>
  <div class="col-lg-4 d-flex flex-column gap-3">
    <div class="card sk-table-card">
      <div class="card-header"><h5 class="card-title mb-0">Orders by Status</h5></div>
      <div class="card-body">
        <?php
        $statusColors = [
          'pending'    => 'warning',
          'confirmed'  => 'primary',
          'processing' => 'info',
          'shipped'    => 'secondary',
          'delivered'  => 'success',
          'cancelled'  => 'danger',
          'refunded'   => 'dark',
        ];
        $totalCount = array_sum(array_column($by_status, 'count'));
        ?>
        <?php if (!empty($by_status)): ?>
        <div id="reportStatusChart" class="mb-3" style="min-height:190px;"></div>
        <ul class="list-group list-group-flush">
          <?php foreach ($by_status as $bs): ?>
          <?php $pct = $totalCount > 0 ? round(($bs['count'] / $totalCount) * 100) : 0; ?>
          <?php $color = $statusColors[$bs['status']] ?? 'secondary'; ?>
          <li class="list-group-item px-3 py-2">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
              <span class="badge badge-label-<?= $color ?>"><?= htmlspecialchars(ucwords(str_replace('_', ' ', (string)$bs['status']))) ?></span>
              <span class="fw-semibold text-nowrap"><?= number_format($bs['count']) ?> <small class="text-muted fw-normal">(<?= $pct ?>%)</small></span>
            </div>
            <div class="progress" style="height:5px;">
              <div class="progress-bar bg-<?= $color ?>" style="width:<?= $pct ?>%"></div>
            </div>
          </li>
          <?php endforeach; ?>
          <li class="list-group-item px-3 py-2 d-flex justify-content-between">
            <span class="text-muted small">Total</span>
            <span class="fw-bold"><?= number_format($totalCount) ?></span>
          </li>
        </ul>
        <?php else: ?>
        <p class="text-muted text-center py-4 mb-0">No orders yet.</p>
        <?php endif; ?>
      </div>
    </div>

    <div class="card sk-table-card">
      <div class="card-header"><h5 class="card-title mb-0">Payment Status</h5></div>
      <div class="card-body p-0">
        <?php
        $payColors = ['paid'=>'success','pending'=>'warning','failed'=>'danger','refunded'=>'info'];
        $payTotal  = array_sum(array_column($by_payment, 'count'));
        ?>
        <?php if (!empty($by_payment)): ?>
        <ul class="list-group list-group-flush">
          <?php foreach ($by_payment as $ps): ?>
          <?php $pct = $payTotal > 0 ? round(($ps['count'] / $payTotal) * 100) : 0; ?>
          <?php $c = $payColors[$ps['payment_status']] ?? 'secondary'; ?>
          <li class="list-group-item px-3 py-2">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <span class="badge badge-label-<?= $c ?>"><?= ucfirst($ps['payment_status']) ?></span>
              <span class="fw-semibold"><?= number_format($ps['count']) ?> <small class="text-muted fw-normal">(<?= $pct ?>%)</small></span>
            </div>
            <div class="progress" style="height:5px;">
              <div class="progress-bar bg-<?= $c ?>" style="width:<?= $pct ?>%"></div>
            </div>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php else: ?>
        <p class="text-muted text-center py-4 mb-0">No orders yet.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="card sk-table-card">
  <div class="card-header"><h5 class="card-title mb-0">Top Selling Products</h5></div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>#</th><th>Product</th><th>Qty Sold</th><th>Revenue</th></tr></thead>
        <tbody>
          <?php foreach ($top_products as $i => $tp): ?>
          <tr>
            <td><span class="badge badge-label-primary"><?= $i+1 ?></span></td>
            <td class="fw-medium"><?= htmlspecialchars($tp['product_name']) ?></td>
            <td><?= number_format($tp['qty_sold']) ?></td>
            <td class="fw-semibold"><?= $currency . number_format($tp['revenue'],2) ?></td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($top_products)): ?>
          <tr><td colspan="4" class="sk-empty-state"><i class="mdi mdi-chart-bar"></i>No data for this period.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php
$labels = array_column($by_day, 'date');
$revs   = array_map('floatval', array_column($by_day, 'revenue'));
$statusChartLabels = array_map(static function ($r) { return ucwords(str_replace('_', ' ', (string)($r['status'] ?? ''))); }, $by_status);
$statusChartSeries = array_map(static function ($r) { return (int)($r['count'] ?? 0); }, $by_status);
?>
<script src="<?= base_url('assets/aquiry/libs/apexcharts/apexcharts.min.js') ?>"></script>
<script>
(function () {
  if (typeof ApexCharts === 'undefined') return;
  var primary = getComputedStyle(document.documentElement).getPropertyValue('--bs-primary').trim() || '#059669';
  var surface = getComputedStyle(document.documentElement).getPropertyValue('--sk-surface').trim() || '#ffffff';
  var money = <?= json_encode($currency) ?>;

  var el = document.getElementById('reportChart');
  if (el) {
    new ApexCharts(el, {
      series: [{ name: 'Revenue', data: <?= json_encode($revs) ?> }],
      chart: { type: 'area', height: 300, toolbar: { show: false }, zoom: { enabled: false }, fontFamily: 'Inter, system-ui, sans-serif' },
      stroke: { curve: 'smooth', width: 2.5 },
      fill: {
        type: 'gradient',
        gradient: { shadeIntensity: 0.4, opacityFrom: 0.36, opacityTo: 0.04, stops: [0, 95, 100] }
      },
      dataLabels: { enabled: false },
      colors: [primary],
      xaxis: {
        categories: <?= json_encode($labels) ?>,
        labels: { rotate: -30, hideOverlappingLabels: true, style: { fontSize: '12px' } },
        title: { text: 'Date Range', style: { fontSize: '12px', fontWeight: 600 } }
      },
      yaxis: {
        labels: {
          formatter: function (v) { return money + Number(v || 0).toLocaleString(); },
          style: { fontSize: '12px' }
        },
        title: { text: 'Revenue', style: { fontSize: '12px', fontWeight: 600 } }
      },
      grid: { strokeDashArray: 4 },
      tooltip: { y: { formatter: function (v) { return money + Number(v || 0).toLocaleString(); } } }
    }).render();
  }

  var stEl = document.getElementById('reportStatusChart');
  var stSeries = <?= json_encode($statusChartSeries) ?>;
  if (stEl && stSeries.length) {
    new ApexCharts(stEl, {
      series: stSeries,
      labels: <?= json_encode($statusChartLabels) ?>,
      chart: { type: 'donut', height: 195, fontFamily: 'Inter, system-ui, sans-serif' },
      colors: ['#059669', '#10b981', '#047857', '#34d399', '#d97706', '#ef4444', '#64748b'],
      plotOptions: {
        pie: {
          donut: {
            size: '65%',
            labels: { show: true, total: { show: true, label: 'Orders', fontSize: '12px' } }
          }
        }
      },
      legend: { position: 'bottom', fontSize: '12px' },
      dataLabels: { enabled: false },
      stroke: { width: 2, colors: [surface] }
    }).render();
  }
})();
</script>
