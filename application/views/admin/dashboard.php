<?php
$currency = $currency ?? sk_currency_symbol($settings ?? []);
$is_admin = empty($is_vendor_view);
$name = $is_admin
    ? htmlspecialchars($admin['name'] ?? 'Admin')
    : htmlspecialchars($vendor['owner_name'] ?: ($admin['name'] ?? 'Vendor'));
$s = $is_admin ? [] : ($stats ?? []);
$monthly = (float) ($is_admin ? ($monthly_revenue ?? 0) : ($s['monthly_revenue'] ?? 0));
$totalRev = (float) ($is_admin ? ($total_revenue ?? 0) : ($s['revenue'] ?? 0));
$orderCount = (int) ($is_admin ? ($total_orders ?? 0) : ($s['orders'] ?? 0));
$customerCount = (int) ($is_admin ? ($total_customers ?? 0) : 0);
$pendingCount = (int) ($is_admin ? ($pending_orders ?? 0) : ($s['pending_orders'] ?? 0));
$productCount = (int) ($is_admin ? ($total_products ?? 0) : ($s['products'] ?? 0));
$newCustomers = (int) ($new_customers ?? 0);
$refunds = (float) ($refunds_total ?? 0);
$avgOrder = (float) ($avg_order_value ?? ($orderCount ? $totalRev / max(1, $orderCount) : 0));
$statusCounts = $status_counts ?? [];
$categorySales = $category_sales ?? [];
$topCustomers = $top_customers ?? [];
$topProducts = $top_products ?? [];
$recentOrders = $recent_orders ?? [];
$pack = $chart_pack ?? [
    'months' => [], 'revenue' => [], 'refunds' => [],
    'week_labels' => [], 'week_orders' => [], 'earnings_percent' => 0,
];
$money = static function ($n) use ($currency) {
    return $currency . number_format((float) $n, 0);
};
$catMax = 0;
foreach ($categorySales as $row) {
    $catMax = max($catMax, (float) ($row['revenue'] ?? 0));
}
$barColors = ['primary', 'info', 'warning', 'success', 'secondary', 'danger'];
$statusMeta = [
    'pending'    => ['Pending', 'badge-label-warning', 'mdi-clock-outline'],
    'confirmed'  => ['Confirmed', 'badge-label-primary', 'mdi-check-circle-outline'],
    'processing' => ['Processing', 'badge-label-info', 'mdi-package-variant'],
    'shipped'    => ['Shipped', 'badge-label-info', 'mdi-truck-outline'],
    'delivered'  => ['Delivered', 'badge-label-success', 'mdi-home-outline'],
    'cancelled'  => ['Cancelled', 'badge-label-danger', 'mdi-close-circle-outline'],
];
$orderBadge = static function (string $status): string {
    $map = [
        'pending' => 'badge-label-warning',
        'payment_attempt' => 'badge-label-warning',
        'confirmed' => 'badge-label-primary',
        'processing' => 'badge-label-info',
        'shipped' => 'badge-label-info',
        'delivered' => 'badge-label-success',
        'cancelled' => 'badge-label-danger',
        'returned' => 'badge-label-secondary',
        'paid' => 'badge-label-success',
        'unpaid' => 'badge-label-danger',
        'failed' => 'badge-label-danger',
        'refunded' => 'badge-label-secondary',
    ];
    return $map[$status] ?? 'badge-label-secondary';
};
$wa = $sidebar_wa ?? ['sent_today' => 0, 'sent_total' => 0, 'unread' => 0, 'mcp_enabled' => false, 'mcp_open' => false, 'mcp_label' => 'Closed'];
$waOpen = !empty($wa['mcp_open']);
$metaPay = is_array($meta_payments ?? null) ? $meta_payments : ['mode' => 'list', 'rows' => []];
$metaPayRows = is_array($metaPay['rows'] ?? null) ? $metaPay['rows'] : [];
$metaPayOne = ($metaPay['mode'] ?? '') === 'one';
$metaMoney = static function (array $row, string $amountKey): string {
    $amount = trim((string)($row[$amountKey] ?? ''));
    if ($amount === '') return '';
    $curr = trim((string)($row['currency'] ?? ''));
    return trim($curr . ' ' . $amount);
};

$page_title = 'Overview';
$page_subtitle = $is_admin
    ? 'Live store performance, order pipeline, and WhatsApp AI operations.'
    : 'Real-time store sales, WhatsApp conversations, and inventory health.';
$breadcrumb = [
    ['label' => 'Dashboard', 'url' => site_url('admin/dashboard')],
    'Overview',
];
$page_actions = '<a href="' . site_url('admin/whatsapp') . '" class="btn btn-sm btn-light"><i class="mdi mdi-whatsapp me-1 text-success"></i>Inbox</a>'
    . '<a href="' . site_url('admin/whatsapp/flow-studio') . '" class="btn btn-sm btn-light"><i class="mdi mdi-sitemap-outline me-1 text-primary"></i>Flow Studio</a>'
    . '<a href="' . site_url('admin/products/add') . '" class="btn btn-sm btn-primary"><i class="mdi mdi-plus me-1"></i>Add Product</a>';
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>
<style>
.dash-list .rich-list-content { min-width: 0; }
.dash-list .rich-list-title { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.dash-list .rich-list-append { flex-shrink: 0; white-space: nowrap; }
.dash-cat-name { max-width: 9rem; }
</style>

<!-- Row 1: KPI Summary Cards -->
<div class="row g-3 mb-3">
  <?php
  $statCards = [
      ['Total Sales', $money($totalRev), 'All paid orders', 'mdi-cash-multiple', 'success'],
      ['This Month', $money($monthly), ((int)($pack['earnings_percent'] ?? 0)) . '% share of total', 'mdi-trending-up', 'primary'],
      ['Total Orders', number_format($orderCount), $pendingCount . ' pending fulfillment', 'mdi-cart-outline', 'info'],
      [
          $is_admin ? 'Customers' : 'Products',
          number_format($is_admin ? $customerCount : $productCount),
          $is_admin ? ($newCustomers . ' new this month') : (($s['low_stock'] ?? 0) . ' low stock alerts'),
          $is_admin ? 'mdi-account-group-outline' : 'mdi-package-variant-closed',
          'warning',
      ],
  ];
  foreach ($statCards as $card): ?>
  <div class="col-6 col-xl-3">
    <div class="card sk-stat-card h-100 mb-0">
      <div class="card-body d-flex align-items-center justify-content-between gap-3">
        <div class="min-w-0">
          <div class="text-muted small fw-medium mb-1"><?= $card[0] ?></div>
          <h3 class="mb-1 fw-bold fs-4"><?= $card[1] ?></h3>
          <div class="text-muted small text-truncate"><?= htmlspecialchars($card[2]) ?></div>
        </div>
        <div class="sk-stat-icon bg-<?= $card[4] ?>-subtle text-<?= $card[4] ?>">
          <i class="mdi <?= $card[3] ?>"></i>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Row 2: Command Banner + WhatsApp Automation Status -->
<div class="row g-3 mb-3">
  <div class="col-xl-7 d-flex">
    <div class="card sk-dash-banner w-100 mb-0 border-0">
      <div class="card-body p-4 d-flex flex-column justify-content-between position-relative" style="z-index:2;">
        <div class="mb-4">
          <span class="sk-hero-pill mb-3">
            <span class="sk-wa-dot <?= $waOpen ? 'is-open' : 'is-closed' ?>"></span>
            WhatsApp + Store Automation
          </span>
          <h4 class="text-white fw-bold mb-2">Welcome back, <?= $name ?></h4>
          <p class="text-hero-muted mb-0" style="max-width:34rem;font-size:0.875rem;">
            <?= $is_admin
                ? 'Monitor AI customer conversations, WhatsApp Flows, vendor activity, and live store orders from one command center.'
                : 'Track your AI sales assistant, WhatsApp broadcasts, catalog orders, and stock health in real time.' ?>
          </p>
        </div>

        <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 pt-3 border-top border-white border-opacity-10">
          <div class="d-flex flex-wrap gap-4">
            <div>
              <div class="text-hero-muted small">Monthly Revenue</div>
              <div class="fs-4 fw-bold text-white lh-sm mt-1"><?= $money($monthly) ?></div>
            </div>
            <div>
              <div class="text-hero-muted small">Avg. Order Value</div>
              <div class="fs-4 fw-semibold text-white lh-sm mt-1"><?= $money($avgOrder) ?></div>
            </div>
            <div>
              <div class="text-hero-muted small">Pending Orders</div>
              <div class="fs-4 fw-semibold text-warning lh-sm mt-1"><?= number_format($pendingCount) ?></div>
            </div>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="<?= site_url('admin/orders') ?>" class="btn btn-primary btn-sm px-3">
              <i class="mdi mdi-cart-outline me-1"></i>View Orders
            </a>
            <a href="<?= site_url('admin/reports') ?>" class="btn btn-sm btn-outline-light px-3">
              <i class="mdi mdi-chart-line me-1"></i>Analytics
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-xl-5 d-flex">
    <div class="card w-100 mb-0">
      <div class="card-header">
        <div class="d-flex align-items-center gap-2">
          <i class="mdi mdi-whatsapp text-success fs-18"></i>
          <h5 class="card-title mb-0">WhatsApp Automation</h5>
        </div>
        <a href="<?= site_url('admin/whatsapp/campaigns') ?>" class="btn btn-sm btn-label-primary">Campaigns</a>
      </div>
      <div class="card-body d-flex flex-column justify-content-between gap-3">
        <div class="row g-2">
          <div class="col-6">
            <a href="<?= site_url('admin/whatsapp') ?>" class="sk-wa-tile h-100">
              <div>
                <div class="text-muted small">Bot / MCP Status</div>
                <div class="d-flex align-items-center gap-2 mt-1">
                  <span class="sk-wa-dot <?= $waOpen ? 'is-open' : 'is-closed' ?>"></span>
                  <span class="fw-semibold text-body"><?= htmlspecialchars($wa['mcp_label'] ?? 'Closed') ?></span>
                </div>
              </div>
              <i class="mdi mdi-robot-outline fs-20 text-primary"></i>
            </a>
          </div>
          <div class="col-6">
            <a href="<?= site_url('admin/whatsapp') ?>" class="sk-wa-tile h-100">
              <div>
                <div class="text-muted small">Unread Chats</div>
                <div class="fs-5 fw-bold text-body mt-1"><?= number_format((int)($wa['unread'] ?? 0)) ?></div>
              </div>
              <i class="mdi mdi-message-badge-outline fs-20 text-info"></i>
            </a>
          </div>
          <div class="col-6">
            <a href="<?= site_url('admin/whatsapp-report') ?>" class="sk-wa-tile h-100">
              <div>
                <div class="text-muted small">Sent Today</div>
                <div class="fs-5 fw-bold text-body mt-1"><?= number_format((int)($wa['sent_today'] ?? 0)) ?></div>
              </div>
              <i class="mdi mdi-send-outline fs-20 text-success"></i>
            </a>
          </div>
          <div class="col-6">
            <a href="<?= site_url('admin/whatsapp-report') ?>" class="sk-wa-tile h-100">
              <div>
                <div class="text-muted small">Total Sent</div>
                <div class="fs-5 fw-bold text-body mt-1"><?= number_format((int)($wa['sent_total'] ?? 0)) ?></div>
              </div>
              <i class="mdi mdi-check-all fs-20 text-primary"></i>
            </a>
          </div>
        </div>
        <div class="d-flex flex-wrap gap-2 pt-2 border-top">
          <a href="<?= site_url('admin/whatsapp/templates') ?>" class="btn btn-sm btn-light flex-fill">Templates</a>
          <a href="<?= site_url('admin/whatsapp-report') ?>" class="btn btn-sm btn-light flex-fill">Delivery Report</a>
          <a href="<?= site_url('admin/whatsapp/ai-sales-steps') ?>" class="btn btn-sm btn-light flex-fill">AI Steps</a>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Row 3: Revenue Analytics + Order Pipeline -->
<div class="row g-3 mb-3">
  <div class="col-xl-8 d-flex">
    <div class="card w-100 mb-0">
      <div class="card-header">
        <div>
          <h5 class="card-title mb-0">Revenue &amp; Refunds Overview</h5>
          <small class="text-muted">Monthly paid revenue vs refunds</small>
        </div>
        <div class="d-flex align-items-center gap-3">
          <div class="text-end d-none d-sm-block">
            <span class="text-muted small d-block">Total Refunds</span>
            <span class="fw-semibold text-danger"><?= $money($refunds) ?></span>
          </div>
          <a href="<?= site_url('admin/reports') ?>" class="btn btn-sm btn-label-primary">Full Reports</a>
        </div>
      </div>
      <div class="card-body pt-2">
        <div id="salesSummaryChart" class="apex-charts" dir="ltr"></div>
      </div>
    </div>
  </div>

  <div class="col-xl-4 d-flex">
    <div class="card w-100 mb-0">
      <div class="card-header">
        <h5 class="card-title mb-0">Order Pipeline</h5>
        <a href="<?= site_url('admin/orders') ?>" class="small fw-medium text-decoration-none">View all</a>
      </div>
      <div class="card-body d-flex flex-column justify-content-between">
        <div>
          <?php foreach ($statusMeta as $key => $meta): ?>
          <div class="d-flex align-items-center justify-content-between py-2 border-bottom">
            <span class="d-flex align-items-center gap-2 small fw-medium">
              <i class="mdi <?= $meta[2] ?> text-muted fs-16"></i>
              <?= $meta[0] ?>
            </span>
            <span class="badge <?= $meta[1] ?>"><?= number_format((int) ($statusCounts[$key] ?? 0)) ?></span>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="mt-3 pt-2">
          <div class="d-flex align-items-center justify-content-between mb-1">
            <span class="text-muted small">Weekly Orders (Last 7 days)</span>
            <span class="fw-bold"><?= number_format(array_sum($pack['week_orders'] ?? [])) ?></span>
          </div>
          <div id="weeklyOrdersChart" class="apex-charts" dir="ltr"></div>
        </div>
        <?php if (array_sum(array_map('intval', $statusCounts)) > 0): ?>
        <div class="mt-3 pt-2 border-top">
          <div class="text-muted small mb-1">Order Mix</div>
          <div id="orderStatusDonutChart" class="apex-charts" dir="ltr"></div>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Row 4: Category Sales, Top Products, Top Customers -->
<div class="row g-3 mb-3">
  <div class="col-lg-4 d-flex" style="min-width:0;">
    <div class="card w-100 mb-0 overflow-hidden">
      <div class="card-header">
        <h5 class="card-title mb-0">Sales by Category</h5>
        <a href="<?= site_url('admin/categories') ?>" class="small fw-medium text-decoration-none">See All</a>
      </div>
      <div class="card-body">
        <?php if (empty($categorySales)): ?>
          <div class="sk-empty-state py-4"><i class="mdi mdi-shape-outline"></i>No paid sales yet.</div>
        <?php else: ?>
        <div id="categorySalesChart" class="apex-charts" dir="ltr"></div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-4 d-flex" style="min-width:0;">
    <div class="card w-100 mb-0 overflow-hidden">
      <div class="card-header">
        <h5 class="card-title mb-0">Top Selling Products</h5>
        <a href="<?= site_url('admin/products') ?>" class="small fw-medium text-decoration-none">See All</a>
      </div>
      <div class="card-body">
        <?php if (empty($topProducts)): ?>
        <div class="sk-empty-state py-4"><i class="mdi mdi-package-variant"></i>No product sales yet.</div>
        <?php else: ?>
        <div class="rich-list dash-list">
        <?php foreach (array_slice($topProducts, 0, 5) as $tp): ?>
        <div class="rich-list-item px-0 py-2">
          <div class="rich-list-prepend">
            <div class="avatar avatar-sm bg-primary-subtle text-primary rounded d-flex align-items-center justify-content-center">
              <i class="mdi mdi-package-variant"></i>
            </div>
          </div>
          <div class="rich-list-content">
            <a href="<?= !empty($tp['product_id']) ? site_url('admin/products/edit/'.$tp['product_id']) : site_url('admin/products') ?>" class="rich-list-title text-body fs-14 fw-semibold">
              <?= htmlspecialchars($tp['product_name'] ?? 'Product') ?>
            </a>
            <span class="rich-list-subtitle"><?= number_format((float) ($tp['qty_sold'] ?? 0)) ?> units sold</span>
          </div>
          <div class="rich-list-append">
            <span class="fw-semibold"><?= $money($tp['revenue'] ?? 0) ?></span>
          </div>
        </div>
        <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-4 d-flex" style="min-width:0;">
    <div class="card w-100 mb-0 overflow-hidden">
      <div class="card-header">
        <h5 class="card-title mb-0">Top Customers</h5>
        <a href="<?= site_url('admin/customers') ?>" class="small fw-medium text-decoration-none">See All</a>
      </div>
      <div class="card-body">
        <?php if (empty($topCustomers)): ?>
        <div class="sk-empty-state py-4"><i class="mdi mdi-account-outline"></i>No customer sales yet.</div>
        <?php else: ?>
        <div class="rich-list dash-list">
        <?php foreach (array_slice($topCustomers, 0, 5) as $cust):
          $initial = strtoupper(substr((string) ($cust['name'] ?: '?'), 0, 1));
        ?>
        <div class="rich-list-item px-0 py-2">
          <div class="rich-list-prepend">
            <div class="avatar avatar-sm avatar-circle bg-info-subtle text-info fw-semibold d-flex align-items-center justify-content-center"><?= $initial ?></div>
          </div>
          <div class="rich-list-content">
            <a href="<?= !empty($cust['id']) ? site_url('admin/customers/view/'.$cust['id']) : '#' ?>" class="rich-list-title text-body fs-14 fw-semibold">
              <?= htmlspecialchars($cust['name'] ?: 'Guest') ?>
            </a>
            <span class="rich-list-subtitle"><?= number_format((int) ($cust['orders'] ?? 0)) ?> orders</span>
          </div>
          <div class="rich-list-append">
            <span class="fw-semibold"><?= $money($cust['spent'] ?? 0) ?></span>
          </div>
        </div>
        <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Row 5: Recent Orders -->
<div class="card sk-table-card mb-3">
  <div class="card-header">
    <div>
      <h5 class="card-title mb-0">Recent Orders</h5>
      <small class="text-muted">Latest customer checkouts across storefront and WhatsApp</small>
    </div>
    <a href="<?= site_url('admin/orders') ?>" class="btn btn-sm btn-primary">View All Orders</a>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>Order ID</th>
            <th>Customer</th>
            <th>Total</th>
            <th>Status</th>
            <th>Payment</th>
            <th>Date</th>
            <th class="text-end">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentOrders as $o):
            $st = (string) ($o['status'] ?? '');
            $pay = (string) ($o['payment_status'] ?? '');
          ?>
          <tr>
            <td class="text-nowrap"><a href="<?= site_url('admin/orders/view/'.$o['id']) ?>" class="fw-semibold text-body text-decoration-none">#<?= htmlspecialchars($o['order_number']) ?></a></td>
            <td style="max-width:14rem;"><span class="d-block text-truncate"><?= htmlspecialchars($o['customer_name'] ?? '-') ?></span></td>
            <td class="fw-semibold"><?= $currency . number_format((float) ($o['vendor_total'] ?? $o['total'] ?? 0), 2) ?></td>
            <td><span class="badge <?= $orderBadge($st) ?>"><?= htmlspecialchars(class_exists('Sk_Order_model') ? Sk_Order_model::status_label($st) : ucfirst($st)) ?></span></td>
            <td><span class="badge <?= $orderBadge($pay) ?>"><?= htmlspecialchars(ucfirst($pay)) ?></span></td>
            <td class="text-muted small"><?= !empty($o['created_at']) ? date('d M Y', strtotime($o['created_at'])) : '-' ?></td>
            <td class="text-end">
              <a href="<?= site_url('admin/orders/view/'.$o['id']) ?>" class="btn btn-sm btn-label-primary btn-icon" aria-label="View"><i class="mdi mdi-eye-outline"></i></a>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($recentOrders)): ?>
          <tr><td colspan="7" class="sk-empty-state"><i class="mdi mdi-cart-off"></i>No orders yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Row 6: Meta Payment Account -->
<div class="card sk-table-card mb-0">
  <div class="card-header">
    <div>
      <h5 class="card-title mb-0">Meta Payment &amp; Billing Hub</h5>
      <small class="text-muted"><?= $metaPayOne ? 'This shop’s Billing Hub payment account' : 'Billing Hub payment account for each shop' ?></small>
    </div>
    <a href="<?= site_url('admin/whatsapp/billing') ?>" class="btn btn-sm btn-label-primary">Usage &amp; Billing</a>
  </div>
  <div class="card-body p-0">
    <?php if (!$metaPayRows): ?>
    <div class="sk-empty-state py-4"><i class="mdi mdi-credit-card-outline"></i>Connect WhatsApp to show the Meta payment account here.</div>
    <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <?php if (!$metaPayOne): ?><th>Shop</th><?php endif; ?>
            <th>Business</th>
            <th>Payment account</th>
            <th>Payment method</th>
            <th>Credit</th>
            <th>Latest invoice</th>
            <th class="text-end">Hub</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($metaPayRows as $pay):
          $method = (string)($pay['method_label'] ?? 'Missing');
          $methodClass = $method === 'Added' ? 'badge-label-success' : ($method === 'Account linked' ? 'badge-label-primary' : 'badge-label-warning');
          $credit = $metaMoney($pay, 'credit_available');
          if ($credit === '') $credit = $metaMoney($pay, 'credit_balance');
          $invoice = $metaMoney($pay, 'invoice_total');
        ?>
          <tr>
            <?php if (!$metaPayOne): ?>
            <td class="fw-semibold"><?= htmlspecialchars((string)($pay['shop'] ?? '')) ?></td>
            <?php endif; ?>
            <td>
              <div><?= htmlspecialchars((string)(($pay['business_name'] ?? '') !== '' ? $pay['business_name'] : '—')) ?></div>
              <?php if (!empty($pay['business_id'])): ?><code class="small"><?= htmlspecialchars((string)$pay['business_id']) ?></code><?php endif; ?>
            </td>
            <td><?php if (!empty($pay['payment_account_id'])): ?><code><?= htmlspecialchars((string)$pay['payment_account_id']) ?></code><?php else: ?><span class="text-muted">Not linked</span><?php endif; ?></td>
            <td><span class="badge <?= $methodClass ?>"><?= htmlspecialchars($method) ?></span></td>
            <td><?= $credit !== '' ? htmlspecialchars($credit) : '—' ?></td>
            <td>
              <?= $invoice !== '' ? htmlspecialchars($invoice) : '—' ?>
              <?php if (!empty($pay['invoice_period'])): ?><div class="text-muted small"><?= htmlspecialchars((string)$pay['invoice_period']) ?></div><?php endif; ?>
            </td>
            <td class="text-end">
              <a class="btn btn-sm btn-light" href="<?= htmlspecialchars((string)($pay['billing_url'] ?? '')) ?>" target="_blank" rel="noopener">Billing Hub</a>
            </td>
          </tr>
          <?php if (!empty($pay['error'])): ?>
          <tr><td colspan="<?= $metaPayOne ? 6 : 7 ?>" class="text-warning small pt-0 border-0"><?= htmlspecialchars((string)$pay['error']) ?></td></tr>
          <?php endif; ?>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php
$monthLabels = $pack['months'] ?? [];
$monthRevenue = array_map('floatval', $pack['revenue'] ?? []);
$monthRefunds = array_map('floatval', $pack['refunds'] ?? []);
?>
<script src="<?= base_url('assets/aquiry/libs/apexcharts/apexcharts.min.js') ?>"></script>
<script>
(function () {
  if (typeof ApexCharts === 'undefined') return;
  function cssColor(name, fallback) {
    var v = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
    return v || fallback;
  }
  var primary = cssColor('--bs-primary', '#059669');
  var danger = '#ef4444';
  var money = <?= json_encode($currency) ?>;
  function kAxis(v) {
    var n = (Number(v) || 0) / 1000;
    return money + (Math.abs(n) >= 10 ? n.toFixed(0) : n.toFixed(1)) + 'k';
  }
  function axisMax(values) {
    var max = 0;
    values.forEach(function (n) { max = Math.max(max, Number(n) || 0); });
    if (max <= 0) return 1000;
    var top = max * 1.2;
    var step = top < 5000 ? 1000 : (top < 20000 ? 2000 : 5000);
    return Math.ceil(top / step) * step;
  }
  var monthRevenue = <?= json_encode(array_values($monthRevenue)) ?>;
  var monthRefunds = <?= json_encode(array_values($monthRefunds)) ?>;
  var monthMax = axisMax(monthRevenue.concat(monthRefunds));

  var salesEl = document.querySelector('#salesSummaryChart');
  if (salesEl) {
    new ApexCharts(salesEl, {
      series: [
        { name: 'Revenue', type: 'bar', data: monthRevenue },
        { name: 'Refunds', type: 'line', data: monthRefunds }
      ],
      chart: { height: 280, toolbar: { show: false }, zoom: { enabled: false }, fontFamily: 'Inter, sans-serif' },
      plotOptions: { bar: { borderRadius: 5, columnWidth: '42%' } },
      stroke: { width: [0, 2.5], curve: 'smooth' },
      colors: [primary, danger],
      dataLabels: { enabled: false },
      xaxis: {
        categories: <?= json_encode(array_values($monthLabels)) ?>,
        axisBorder: { show: false },
        axisTicks: { show: false },
        labels: { style: { fontSize: '11px' } }
      },
      yaxis: {
        min: 0,
        max: monthMax,
        labels: { formatter: function (e) { return kAxis(e); } }
      },
      grid: { strokeDashArray: 4, padding: { top: 8, left: 6, right: 8, bottom: 0 } },
      legend: { position: 'top', horizontalAlign: 'right' },
      tooltip: { shared: true, intersect: false, y: { formatter: function (e) { return money + Number(e || 0).toLocaleString(); } } }
    }).render();
  }

  var weekEl = document.querySelector('#weeklyOrdersChart');
  if (weekEl) {
    new ApexCharts(weekEl, {
      series: [{ name: 'Orders', data: <?= json_encode(array_values($pack['week_orders'] ?? [])) ?> }],
      chart: { type: 'bar', height: 76, sparkline: { enabled: true } },
      plotOptions: { bar: { columnWidth: '42%', borderRadius: 4 } },
      colors: [primary],
      dataLabels: { enabled: false },
      xaxis: { categories: <?= json_encode(array_values($pack['week_labels'] ?? [])) ?> },
      tooltip: { enabled: true, y: { formatter: function (e) { return e + ' orders'; } } }
    }).render();
  }

  var statusEl = document.querySelector('#orderStatusDonutChart');
  if (statusEl) {
    var stLabels = [];
    var stSeries = [];
    <?php foreach ($statusMeta as $key => $meta): $cnt = (int)($statusCounts[$key] ?? 0); if ($cnt > 0): ?>
    stLabels.push(<?= json_encode($meta[0]) ?>);
    stSeries.push(<?= $cnt ?>);
    <?php endif; endforeach; ?>
    if (stSeries.length) {
      new ApexCharts(statusEl, {
        series: stSeries,
        labels: stLabels,
        chart: { type: 'donut', height: 185, fontFamily: 'Inter, sans-serif' },
        colors: ['#059669', '#10b981', '#0d9488', '#34d399', '#d97706', '#ef4444'],
        plotOptions: {
          pie: {
            donut: {
              size: '66%',
              labels: {
                show: true,
                total: { show: true, label: 'Orders', fontSize: '12px' }
              }
            }
          }
        },
        legend: { position: 'bottom', fontSize: '12px' },
        dataLabels: { enabled: false },
        stroke: { width: 2, colors: [cssColor('--sk-surface', '#ffffff')] }
      }).render();
    }
  }

  var catEl = document.querySelector('#categorySalesChart');
  if (catEl) {
    var catNames = <?= json_encode(array_map(static function ($r) { return (string)($r['name'] ?: 'Uncategorised'); }, $categorySales)) ?>;
    var catVals = <?= json_encode(array_map(static function ($r) { return round((float)($r['revenue'] ?? 0), 2); }, $categorySales)) ?>;
    if (catVals.length) {
      new ApexCharts(catEl, {
        series: [{ name: 'Revenue', data: catVals }],
        chart: { type: 'bar', height: Math.max(190, catVals.length * 38), toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
        plotOptions: { bar: { horizontal: true, borderRadius: 5, barHeight: '56%' } },
        colors: ['#059669'],
        dataLabels: {
          enabled: true,
          formatter: function (v) { return money + Number(v || 0).toLocaleString(); },
          style: { fontSize: '11px' }
        },
        xaxis: {
          categories: catNames,
          labels: { formatter: function (v) { return kAxis(v); }, style: { fontSize: '11px' } }
        },
        yaxis: { labels: { style: { fontSize: '12px' }, maxWidth: 115 } },
        grid: { strokeDashArray: 4 },
        tooltip: { y: { formatter: function (v) { return money + Number(v || 0).toLocaleString(); } } }
      }).render();
    }
  }
})();
</script>
