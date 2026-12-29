<?php
$currency = $currency ?? sk_currency_symbol($settings ?? []);
$is_admin = !empty($is_platform_view);
$is_business = !empty($is_vendor_view);
$commerceReady = !empty($commerce_available);
$metrics = is_array($workspace_metrics??null)?$workspace_metrics:[];
$refundsAvailable=$is_admin&&!empty($metrics['refunds_available']);
$h=static function($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');};
$name = $is_business ? $h(($vendor['owner_name']??'')?:($admin['name']??'Business')) : $h($admin['name']??'Admin');
require_once APPPATH . 'libraries/Sk_Admin_navigation.php';
$navAdmin=is_array($admin??null)?$admin:[];
$navCtx=Sk_Admin_navigation::context($navAdmin,$vendor_context??null,!empty($vendor_logged_in),!empty($impersonating),(bool)$this->session->userdata('sk_admin_id'));
$canMarketing=$navCtx['marketing'];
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
$activeSessions = (int) ($active_sessions ?? 0);
$vendorCounts = is_array($vendor_counts ?? null) ? $vendor_counts : ['total' => 0, 'approved' => 0, 'pending' => 0];
$statusCounts = $status_counts ?? [];
$topCustomers = $top_customers ?? [];
$topProducts = $top_products ?? [];
$recentOrders = $recent_orders ?? [];
$pack = $chart_pack ?? [
    'months' => [], 'revenue' => [], 'refunds' => [],
    'week_labels' => [], 'week_orders' => [], 'earnings_percent' => 0,
];
$money = static function ($n) use ($currency) {
    return htmlspecialchars((string)$currency,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') . number_format((float) $n, 0);
};
$statusMeta = [
    'pending'    => ['Pending', 'warning', 'mdi-clock-outline'],
    'confirmed'  => ['Confirmed', 'primary', 'mdi-check-circle-outline'],
    'processing' => ['Processing', 'info', 'mdi-package-variant'],
    'shipped'    => ['Shipped', 'info', 'mdi-truck-outline'],
    'delivered'  => ['Delivered', 'success', 'mdi-home-outline'],
    'cancelled'  => ['Cancelled', 'danger', 'mdi-close-circle-outline'],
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
$metaPay = is_array($meta_payments ?? null) ? $meta_payments : ['mode' => 'list', 'rows' => []];
$metaPayRows = is_array($metaPay['rows'] ?? null) ? $metaPay['rows'] : [];
$metaPayOne = ($metaPay['mode'] ?? '') === 'one';
$metaMoney = static function (array $row, string $amountKey): string {
    $amount = trim((string)($row[$amountKey] ?? ''));
    if ($amount === '') return '';
    $curr = trim((string)($row['currency'] ?? ''));
    return trim($curr . ' ' . $amount);
};
$pipelineTotal = array_sum(array_map('intval', $statusCounts));
$weekOrders = array_sum($pack['week_orders'] ?? []);


$num=static function($n){return $n===null?'Unavailable':number_format((int)$n);};
$kpi=static function($label,$value,$note,$icon,$route='')use($h,$num) {
    $unknown=$value===null;
    $tag=$route!==''?'a':'div';
    $valueText=$unknown?'Unavailable':(is_numeric($value)?number_format((float)$value):$value);
    echo '<'.$tag.' class="tap-kpi'.($unknown?' is-unavailable':'').'"'.($route!==''?' href="'.$h(Sk_Admin_navigation::url($route)).'"':'').'>'
        .'<div class="tap-kpi-label"><span>'.$h($label).'</span><span class="tap-kpi-icon"><i class="mdi '.$h($icon).'" aria-hidden="true"></i></span></div>'
        .'<div class="tap-kpi-value">'.$h($valueText).'</div><div class="tap-kpi-note">'.$h($note).'</div></'.$tag.'>';
};
$quick=static function($label,$route,$icon)use($h){
    echo '<a class="tap-quick-link" href="'.$h(Sk_Admin_navigation::url($route)).'"><i class="mdi '.$h($icon).'" aria-hidden="true"></i><span>'.$h($label).'</span><i class="mdi mdi-chevron-right" aria-hidden="true"></i></a>';
};
$localMonth=$h($metrics['local_month']??date('Y-m'));
$localDate=$h($metrics['local_date']??date('Y-m-d'));
$marketingMonth=$h($metrics['marketing_month_utc']??gmdate('Y-m'));
$activeAccount=$metrics['active_accounts']??null;
$accountState=$activeAccount===null?'Records unavailable':($activeAccount>0?'Active record(s) found':'No active number records');
$page_title=$is_admin?'Platform overview':($is_business?'Business overview':'Workspace overview');
$page_subtitle=$is_admin?'Manage businesses, number provisioning, WhatsApp activity and billing.':($is_business?'Manage customer conversations, campaigns, lead follow-ups and business results.':'Choose an assigned business workspace to access its metrics.');
$breadcrumb=[$page_title];
$page_actions='<a href="'.site_url('admin/whatsapp').'" class="btn btn-sm btn-light"><i class="mdi mdi-whatsapp me-1" aria-hidden="true"></i>Inbox</a>'
    .'<a href="'.site_url('admin/whatsapp/campaigns').'" class="btn btn-sm btn-primary"><i class="mdi mdi-bullhorn-outline me-1" aria-hidden="true"></i>Campaigns</a>';
$this->load->view('admin/partials/page_title',compact('page_title','page_subtitle','breadcrumb','page_actions'));
?>
<div class="tap-dashboard dash">
<?php if(!$is_admin&&!$is_business): ?>
  <div class="alert alert-info">This session does not have a business workspace or platform administrator scope. Business and platform statistics are not shown.</div>
<?php else: ?>
  <section class="tap-dashboard-hero" aria-label="Workspace summary">
    <div class="min-w-0">
      <div class="tap-eyebrow"><i class="mdi <?= $is_admin?'mdi-shield-account-outline':'mdi-whatsapp' ?>" aria-hidden="true"></i><?= $is_admin?'Platform administration':'WhatsApp growth workspace' ?></div>
      <h2>Welcome back, <?= $name ?></h2>
      <p><?= $is_admin?'Oversee onboarding, number records and platform operations. Open individual business workspaces for tenant-level work.':'Start with unread conversations, campaign responses and your next follow-up. Commerce is available below whenever you need it.' ?></p>
    </div>
    <div class="tap-dashboard-hero-actions">
      <?php if($is_admin): ?>
      <a href="<?= site_url('admin/vendors') ?>" class="btn btn-light"><i class="mdi mdi-account-multiple-outline me-1" aria-hidden="true"></i>Vendors</a>
      <a href="<?= site_url('admin/saas-billing') ?>" class="btn btn-primary"><i class="mdi mdi-receipt me-1" aria-hidden="true"></i>SaaS billing</a>
      <?php else: ?>
      <a href="<?= site_url('admin/whatsapp') ?>" class="btn btn-primary"><i class="mdi mdi-whatsapp me-1" aria-hidden="true"></i>Open inbox</a>
      <?php if($canMarketing):?><a href="<?= $h(Sk_Admin_navigation::url('admin/marketing-hub?tab=tasks')) ?>" class="btn btn-light"><i class="mdi mdi-checkbox-marked-circle-outline me-1" aria-hidden="true"></i>Follow-up tasks</a><?php endif;?>
      <?php endif; ?>
    </div>
  </section>

<?php if($is_admin): ?>
  <section aria-labelledby="tap-platform-section">
    <div class="tap-section-head"><h2 id="tap-platform-section">Platform operations</h2><small>Business records and billing</small></div>
    <div class="tap-kpi-grid">
      <?php
      $kpi('Total vendors',$metrics['vendors_total']??null,'Business records, excluding deleted','mdi-account-multiple-outline','admin/vendors');
      $kpi('Approved vendors',$metrics['vendors_approved']??null,'Approved business workspaces','mdi-check-decagram-outline','admin/vendors');
      $kpi('Pending vendor approvals',$metrics['vendors_pending']??null,'Awaiting review','mdi-account-clock-outline','admin/vendors');
      $kpi('Number requests',$metrics['vendor_requests']??null,'Pending provisioning requests','mdi-phone-plus-outline','admin/whatsapp_requests/pending');
      $kpi('Final billing records',$metrics['billing_days_month']??null,$localMonth.' • vendor-day records','mdi-receipt','admin/saas-billing');
      $kpi('Usage requests today',$metrics['usage_requests_today']??null,$localDate.' • stored usage records','mdi-chart-donut-variant','admin/saas-billing/requests');
      $kpi('Active number records',$metrics['active_accounts']??null,'Configured active, across platform','mdi-cellphone','admin/meta');
      $kpi('Pending number records',$metrics['pending_accounts']??null,'Configured pending','mdi-clock-outline','admin/whatsapp_requests/pending');
      ?>
    </div>
  </section>
<?php endif; ?>

  <section aria-labelledby="tap-whatsapp-section">
    <div class="tap-section-head"><h2 id="tap-whatsapp-section"><?= $is_admin?'Platform WhatsApp activity':'WhatsApp performance' ?></h2><small>Recorded activity · <?= $localDate ?> / <?= $localMonth ?></small></div>
    <div class="tap-kpi-grid mb-3">
      <?php
      $kpi('Unread messages',$metrics['unread']??null,'Current unread counter','mdi-message-text-outline','admin/whatsapp');
      $kpi('Outbound today',$metrics['outbound_today']??null,'Logged sent, delivered or read','mdi-send-outline','admin/whatsapp-report');
      $kpi('Inbound today',$metrics['inbound_today']??null,'Logged customer messages','mdi-inbox-arrow-down-outline','admin/whatsapp');
      $kpi('Broadcast campaigns',$metrics['broadcast_month']??null,'Created this month','mdi-bullhorn-outline','admin/whatsapp/campaigns');
      $kpi('Flow campaigns',$metrics['flow_campaign_month']??null,'Created this month','mdi-send-circle-outline',$navCtx['flow_campaigns']?'admin/whatsapp/flow-campaigns':'');
      $kpi('Completed Flow responses',$metrics['flow_submissions_month']??null,'Submitted this month','mdi-clipboard-check-outline','admin/whatsapp/flow-responses');
      if(!$is_admin){
          $kpi('Active number records',$activeAccount,'Configured active, not a live API probe','mdi-cellphone','admin/whatsapp_requests');
          $kpi('Number records',$metrics['accounts']??null,'All statuses in this workspace','mdi-cellphone','admin/whatsapp_requests');
      }
      ?>
    </div>
  </section>

<?php if($is_business&&$canMarketing): ?>
  <section aria-labelledby="tap-leads-section">
    <div class="tap-section-head"><h2 id="tap-leads-section">Marketing &amp; follow-up</h2><small><?= !empty($metrics['hub_enabled'])?'Marketing Hub · '.$marketingMonth.' UTC':'Marketing Hub not enabled' ?></small></div>
    <div class="tap-kpi-grid">
      <?php
      $kpi('New leads this month',$metrics['leads_month']??null,'Recorded first observations · UTC','mdi-account-search-outline','admin/marketing-hub?tab=leads');
      $kpi('Qualified leads',$metrics['qualified_leads']??null,'Qualified and not opted out','mdi-account-check-outline','admin/marketing-hub?tab=leads');
      $kpi('Open follow-up tasks',$metrics['open_tasks']??null,'Internal tasks awaiting action','mdi-checkbox-marked-circle-outline','admin/marketing-hub?tab=tasks');
      $kpi('ROI dashboard', 'View report','Review recorded cost & conversions','mdi-chart-line','admin/marketing-hub?tab=overview');
      ?>
    </div>
    <?php if(empty($metrics['hub_enabled'])): ?><div class="alert alert-info mt-3 mb-0">Marketing metrics are unavailable while the Marketing Hub is disabled. Open the Hub to review its availability.</div><?php endif; ?>
  </section>
<?php endif; ?>

  <section aria-label="WhatsApp account records and quick actions">
    <div class="row g-3">
      <div class="col-xl-7">
        <div class="tap-health-panel">
          <div class="tap-health-title"><h3>WhatsApp account records</h3><span class="tap-health-indicator <?= $activeAccount!==null&&$activeAccount>0?'is-active':'' ?>"><?= $h($accountState) ?></span></div>
          <div class="tap-health-details">
            <div><strong><?= $h($num($metrics['active_accounts']??null)) ?></strong><small>Active</small></div>
            <div><strong><?= $h($num($metrics['pending_accounts']??null)) ?></strong><small>Pending</small></div>
            <div><strong><?= $h($num($metrics['other_accounts']??null)) ?></strong><small>Other statuses</small></div>
          </div>
          <p class="small text-muted mt-3 mb-2">Statuses are from saved account records, not a real-time Meta API health test. Review the account settings for current connection details.</p>
          <a class="btn btn-sm btn-light" href="<?= site_url($is_admin?'admin/meta':'admin/whatsapp_requests') ?>"><?= $is_admin?'Meta Connect':'Manage WhatsApp number' ?></a>
        </div>
      </div>
      <div class="col-xl-5"><div class="tap-quick-panel">
        <h3>Quick actions</h3><div class="tap-quick-list">
          <?php $quick('Open inbox','admin/whatsapp','mdi-whatsapp');$quick('Create broadcast campaign','admin/whatsapp/campaigns/add','mdi-bullhorn-outline');$quick('Design a WhatsApp Flow','admin/whatsapp/flow-studio','mdi-sitemap');$quick('Review delivery report','admin/whatsapp-report','mdi-chart-box-outline');?>
        </div>
      </div></div>
    </div>
  </section>

<section aria-labelledby="tap-commerce-section">
  <div class="tap-section-head"><h2 id="tap-commerce-section">Commerce overview</h2><small>Orders, paid sales and stock</small></div>
  <?php if(!$commerceReady): ?>
    <div class="alert alert-warning mb-0">Commerce data is unavailable right now. WhatsApp metrics above are independent. Open Commerce to review the original modules.</div>
  <?php else: ?>
    <div class="tap-kpi-grid mb-3">
      <?php
      $kpi('Paid revenue',$currency.number_format($totalRev,0),'All paid orders','mdi-cash-multiple','admin/orders');
      $kpi('This month',$currency.number_format($monthly,0),'Recorded paid revenue','mdi-calendar-month-outline','admin/orders');
      $kpi('Orders',$orderCount,number_format($pendingCount).' pending','mdi-cart-outline','admin/orders');
      $kpi($is_admin?'Customers':'Products',$is_admin?$customerCount:$productCount,$is_admin?'Customer records':number_format((int)($s['low_stock']??0)).' low stock','mdi-package-variant-closed',$is_admin?'admin/customers':'admin/products');
      ?>
    </div>
    <div class="row g-3 mb-3">
      <div class="col-xl-8 d-flex"><div class="card dash-panel w-100 mb-0"><div class="card-header">
        <div><h5 class="card-title">Paid revenue<?= $refundsAvailable?' &amp; refunds':'' ?></h5><small class="text-muted">Monthly recorded sales<?= !$refundsAvailable?' • refund data unavailable':'' ?></small></div>
        <a class="btn btn-sm btn-light" href="<?= site_url($is_admin?'admin/reports':'admin/orders') ?>"><?= $is_admin?'Reports':'Orders' ?></a>
      </div><div class="card-body"><div id="salesSummaryChart" class="apex-charts" dir="ltr"></div></div></div></div>
      <div class="col-xl-4 d-flex"><div class="card dash-panel w-100 mb-0"><div class="card-header"><h5 class="card-title">Orders, last 7 days</h5></div><div class="card-body">
        <div class="tap-kpi-value mb-3"><?= number_format((int)$weekOrders) ?></div>
        <?php if($weekOrders>0):?><div id="weeklyOrdersChart" class="apex-charts" dir="ltr"></div><?php else:?><p class="small text-muted">No orders recorded in the last 7 days.</p><?php endif; ?>
        <a class="btn btn-sm btn-light mt-3" href="<?= site_url('admin/orders') ?>">Review orders</a>
      </div></div></div>
    </div>
  <div class="row g-3 mb-3">
    <div class="col-xl-4 d-flex">
      <div class="card dash-panel w-100 mb-0">
        <div class="card-header">
          <div>
            <h5 class="card-title mb-0">Order pipeline</h5>
            <small class="text-muted"><?= number_format($pipelineTotal) ?> recorded orders</small>
          </div>
          <a href="<?= site_url('admin/orders') ?>" class="small fw-medium text-decoration-none">All</a>
        </div>
        <div class="card-body pt-2">
          <?php if ($pipelineTotal < 1): ?>
            <div class="sk-empty-state py-4"><i class="mdi mdi-cart-off"></i>No orders in the pipeline.</div>
          <?php else: ?>
            <div class="dash-pipeline">
              <?php foreach ($statusMeta as $key => $meta):
                $count = (int)($statusCounts[$key] ?? 0);
                $pct = $pipelineTotal > 0 ? round(($count / $pipelineTotal) * 100) : 0;
              ?>
              <div class="dash-pipeline-row">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                  <span class="d-flex align-items-center gap-2 small fw-medium">
                    <i class="mdi <?= $meta[2] ?> text-<?= $meta[1] ?>"></i><?= $meta[0] ?>
                  </span>
                  <span class="fw-semibold"><?= number_format($count) ?></span>
                </div>
                <div class="dash-pipeline-bar">
                  <span class="bg-<?= $meta[1] ?>" style="width:<?= $pct ?>%"></span>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-xl-8 d-flex">
      <div class="card dash-panel sk-table-card w-100 mb-0">
        <div class="card-header">
          <div>
            <h5 class="card-title mb-0">Recent orders</h5>
            <small class="text-muted">Latest checkouts from store and WhatsApp</small>
          </div>
          <a href="<?= site_url('admin/orders') ?>" class="btn btn-sm btn-primary">View all</a>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead>
                <tr>
                  <th>Order</th>
                  <th>Customer</th>
                  <th>Total</th>
                  <th>Status</th>
                  <th>Payment</th>
                  <th>Date</th>
                  <th class="text-end"></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach (array_slice($recentOrders, 0, 8) as $o):
                  $st = (string)($o['status'] ?? '');
                  $pay = (string)($o['payment_status'] ?? '');
                ?>
                <tr>
                  <td class="text-nowrap">
                    <a href="<?= site_url('admin/orders/view/'.$o['id']) ?>" class="fw-semibold text-body text-decoration-none">#<?= htmlspecialchars($o['order_number']) ?></a>
                  </td>
                  <td style="max-width:12rem;"><span class="d-block text-truncate"><?= htmlspecialchars($o['customer_name'] ?? '-') ?></span></td>
                  <td class="fw-semibold"><?= $h($currency) . number_format((float)($o['vendor_total'] ?? $o['total'] ?? 0), 2) ?></td>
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
    </div>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-lg-6 d-flex">
      <div class="card dash-panel w-100 mb-0">
        <div class="card-header">
          <h5 class="card-title mb-0">Top products</h5>
          <a href="<?= site_url('admin/products') ?>" class="small fw-medium text-decoration-none">See all</a>
        </div>
        <div class="card-body">
          <?php if (empty($topProducts)): ?>
            <div class="sk-empty-state py-4"><i class="mdi mdi-package-variant"></i>No product sales yet.</div>
          <?php else: ?>
            <div class="rich-list dash-list">
              <?php foreach (array_slice($topProducts, 0, 6) as $tp): ?>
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
                  <span class="rich-list-subtitle"><?= number_format((float)($tp['qty_sold'] ?? 0)) ?> sold</span>
                </div>
                <div class="rich-list-append"><span class="fw-semibold"><?= $money($tp['revenue'] ?? 0) ?></span></div>
              </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-lg-6 d-flex">
      <div class="card dash-panel w-100 mb-0">
        <div class="card-header">
          <h5 class="card-title mb-0">Top customers</h5>
          <a href="<?= site_url('admin/customers') ?>" class="small fw-medium text-decoration-none">See all</a>
        </div>
        <div class="card-body">
          <?php if (empty($topCustomers)): ?>
            <div class="sk-empty-state py-4"><i class="mdi mdi-account-outline"></i>No customer sales yet.</div>
          <?php else: ?>
            <div class="rich-list dash-list">
              <?php foreach (array_slice($topCustomers, 0, 6) as $cust):
                $initial = strtoupper(substr((string)(($cust['name'] ?? '') ?: '?'), 0, 1));
              ?>
              <div class="rich-list-item px-0 py-2">
                <div class="rich-list-prepend">
                  <div class="avatar avatar-sm avatar-circle bg-info-subtle text-info fw-semibold d-flex align-items-center justify-content-center"><?= $h($initial) ?></div>
                </div>
                <div class="rich-list-content">
                  <a href="<?= !empty($cust['id']) ? site_url('admin/customers/view/'.$cust['id']) : '#' ?>" class="rich-list-title text-body fs-14 fw-semibold">
                    <?= htmlspecialchars(($cust['name'] ?? '') ?: 'Guest') ?>
                  </a>
                  <span class="rich-list-subtitle"><?= number_format((int)($cust['orders'] ?? 0)) ?> orders</span>
                </div>
                <div class="rich-list-append"><span class="fw-semibold"><?= $money($cust['spent'] ?? 0) ?></span></div>
              </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="card dash-panel sk-table-card mb-0">
    <div class="card-header">
      <div>
        <h5 class="card-title mb-0">Meta billing</h5>
        <small class="text-muted"><?= $metaPayOne ? 'Billing Hub payment for this shop' : 'Billing Hub payment by shop' ?></small>
      </div>
      <a href="<?= site_url('admin/whatsapp/billing') ?>" class="btn btn-sm btn-label-primary">Usage</a>
    </div>
    <div class="card-body p-0">
      <?php if (!$metaPayRows): ?>
        <div class="sk-empty-state py-4"><i class="mdi mdi-credit-card-outline"></i>Connect WhatsApp to show Meta payment here.</div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead>
              <tr>
                <?php if (!$metaPayOne): ?><th>Shop</th><?php endif; ?>
                <th>Business</th>
                <th>Payment account</th>
                <th>Method</th>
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
                  <a class="btn btn-sm btn-light" href="<?= htmlspecialchars((string)($pay['billing_url'] ?? '')) ?>" target="_blank" rel="noopener">Open</a>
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
  <?php endif; ?>
</section>
<?php endif; ?>
</div>
<?php if(($is_admin||$is_business)&&$commerceReady): ?>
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
  var primary = getComputedStyle(document.body).getPropertyValue('--bs-primary').trim() || '#087f72';
  var danger = '#ef4444';
  var money = <?= json_encode($currency,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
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
  var hasRefunds = <?= $refundsAvailable?'true':'false' ?>;
  var monthMax = axisMax(hasRefunds ? monthRevenue.concat(monthRefunds) : monthRevenue);

  var salesEl = document.querySelector('#salesSummaryChart');
  if (salesEl) {
    new ApexCharts(salesEl, {
      series: hasRefunds ? [
        { name: 'Revenue', type: 'area', data: monthRevenue },
        { name: 'Refunds', type: 'line', data: monthRefunds }
      ] : [{name:'Paid revenue',type:'area',data:monthRevenue}],
      chart: {
        height: 305,
        toolbar: { show: false },
        zoom: { enabled: false },
        fontFamily: 'Inter, sans-serif',
        animations: { enabled: true, easing: 'easeinout', speed: 850, animateGradually: { enabled: true, delay: 120 } }
      },
      stroke: { width: hasRefunds?[3,2.5]:3, curve: 'smooth' },
      markers: { size: [0, 0], hover: { size: 6 } },
      fill: {
        type: hasRefunds?['gradient','solid']:'gradient',
        gradient: { shadeIntensity: 1, opacityFrom: 0.34, opacityTo: 0.02, stops: [0, 90, 100] }
      },
      colors: hasRefunds?[primary,danger]:[primary],
      dataLabels: { enabled: false },
      xaxis: {
        categories: <?= json_encode(array_values($monthLabels)) ?>,
        axisBorder: { show: false },
        axisTicks: { show: false },
        labels: { style: { fontSize: '11px', colors: cssColor('--sk-text-muted', '#5d7368') } }
      },
      yaxis: {
        min: 0,
        max: monthMax,
        labels: { formatter: function (e) { return kAxis(e); }, style: { colors: cssColor('--sk-text-muted', '#5d7368') } }
      },
      grid: { borderColor: cssColor('--sk-border', '#dcebe3'), strokeDashArray: 4, padding: { top: 8, left: 6, right: 8, bottom: 0 } },
      legend: { position: 'top', horizontalAlign: 'right' },
      tooltip: { shared: true, intersect: false, y: { formatter: function (e) { return money + Number(e || 0).toLocaleString(); } } }
    }).render();
  }

  var weekEl = document.querySelector('#weeklyOrdersChart');
  if (weekEl) {
    new ApexCharts(weekEl, {
      series: [{ name: 'Orders', data: <?= json_encode(array_values($pack['week_orders'] ?? [])) ?> }],
      chart: { type: 'bar', height: 78, sparkline: { enabled: true }, animations: { enabled: true, speed: 700 } },
      plotOptions: { bar: { columnWidth: '52%', borderRadius: 5 } },
      colors: [primary],
      dataLabels: { enabled: false },
      xaxis: { categories: <?= json_encode(array_values($pack['week_labels'] ?? [])) ?> },
      tooltip: { enabled: true, y: { formatter: function (e) { return e + ' orders'; } } }
    }).render();
  }
})();
</script>
<?php endif; ?>
