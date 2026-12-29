<?php
$admin = $admin ?? [];
$vendor_context = $vendor_context ?? null;
$uri = (string) $this->uri->segment(2);
$uri3 = (string) $this->uri->segment(3);
if (!function_exists('sk_active')) {
    function sk_active($seg, $match) { return $seg === $match ? 'active' : ''; }
}
$adminRole = strtolower(trim((string)($admin['role'] ?? $this->session->userdata('sk_admin_role') ?? '')));
// Match Sk_Vendor_context: both "superadmin" and "admin" are platform admins.
$is_platform_admin = empty($vendor_logged_in)
    && !empty($this->session->userdata('sk_admin_id'))
    && in_array($adminRole, ['superadmin', 'admin'], true);
// Hide Vendors/Settings while impersonating a shop, but keep WhatsApp/Meta Agent links.
$is_super = $is_platform_admin && empty($impersonating);
$is_vendor = !empty($impersonating) || (!empty($vendor_context) && $vendor_context->vendor_id());
$open = static function (array $keys) use ($uri) {
    return in_array($uri, $keys, true) ? 'mm-active' : '';
};
$workspaceName = $is_vendor
    ? ($admin['shop_name'] ?? $admin['name'] ?? 'Vendor Store')
    : ($admin['name'] ?? 'Talk AI Pilot');
$workspaceRole = $is_super ? 'Platform Admin' : ($is_vendor ? 'Store Workspace' : 'Workspace');
?>
  <div class="sidebar-left">
    <div class="sidebar-slide h-100" data-simplebar>
      <div class="sk-sidebar-workspace">
        <div class="sk-sidebar-workspace-avatar"><?= strtoupper(substr((string)$workspaceName, 0, 1)) ?></div>
        <div class="min-w-0">
          <div class="fw-semibold text-truncate" style="font-size:0.8125rem;"><?= htmlspecialchars($workspaceName) ?></div>
          <div class="text-muted text-truncate" style="font-size:0.7rem;"><?= htmlspecialchars($workspaceRole) ?></div>
        </div>
      </div>

      <div id="sidebar-menu">
        <ul class="left-menu list-unstyled" id="side-menu">
          <li class="<?= $open(['dashboard', '']) ?>">
            <a href="<?= site_url('admin/dashboard') ?>" class="<?= sk_active($uri, 'dashboard') ?>">
              <i class="mdi mdi-view-dashboard-outline"></i>
              <span>Dashboard</span>
            </a>
          </li>

          <li class="menu-title">Store</li>
          <li class="<?= $open(['products', 'categories', 'brands', 'inventory', 'variant-units', 'variant_units']) ?>">
            <a href="javascript:void(0);" class="has-arrow">
              <i class="mdi mdi-shopping-outline"></i>
              <span>Catalog</span>
            </a>
            <ul class="sub-menu" aria-expanded="false">
              <li><a href="<?= site_url('admin/products') ?>" class="<?= ($uri === 'products' && $uri3 !== 'add') ? 'active' : '' ?>">Product List</a></li>
              <li><a href="<?= site_url('admin/products/add') ?>" class="<?= ($uri === 'products' && $uri3 === 'add') ? 'active' : '' ?>">Create Product</a></li>
              <?php if ($is_super): ?>
              <li><a href="<?= site_url('admin/categories') ?>" class="<?= sk_active($uri, 'categories') ?>">Categories</a></li>
              <li><a href="<?= site_url('admin/brands') ?>" class="<?= sk_active($uri, 'brands') ?>">Brands</a></li>
              <?php endif; ?>
              <li><a href="<?= site_url('admin/inventory') ?>" class="<?= sk_active($uri, 'inventory') ?>">Inventory</a></li>
              <?php if ($is_super): ?>
              <li><a href="<?= site_url('admin/variant-units') ?>" class="<?= ($uri === 'variant-units' || $uri === 'variant_units') ? 'active' : '' ?>">Variant Units</a></li>
              <?php endif; ?>
            </ul>
          </li>
          <li class="<?= $open(['orders']) ?>">
            <a href="<?= site_url('admin/orders') ?>" class="<?= sk_active($uri, 'orders') ?>">
              <i class="mdi mdi-cart-outline"></i>
              <span>Orders</span>
            </a>
          </li>
          <li class="<?= $open(['customers']) ?>">
            <a href="<?= site_url('admin/customers') ?>" class="<?= sk_active($uri, 'customers') ?>">
              <i class="mdi mdi-account-group-outline"></i>
              <span>Customers</span>
            </a>
          </li>
          <li class="<?= $open(['banners']) ?>">
            <a href="<?= site_url('admin/banners') ?>" class="<?= sk_active($uri, 'banners') ?>">
              <i class="mdi mdi-image-multiple-outline"></i>
              <span>Banners</span>
            </a>
          </li>
          <li class="<?= $open(['promo']) ?>">
            <a href="<?= site_url('admin/promo') ?>" class="<?= sk_active($uri, 'promo') ?>">
              <i class="mdi mdi-ticket-percent-outline"></i>
              <span>Promo Codes</span>
            </a>
          </li>

          <li class="menu-title">WhatsApp Automation</li>
          <li class="<?= $open(['whatsapp', 'whatsapp-report', 'whatsapp_report', 'whatsapp_requests', 'meta', 'whatsapp_flow_studio']) ?>">
            <a href="javascript:void(0);" class="has-arrow">
              <i class="mdi mdi-whatsapp"></i>
              <span>WhatsApp</span>
            </a>
            <ul class="sub-menu" aria-expanded="false">
              <li><a href="<?= site_url('admin/whatsapp') ?>" class="<?= ($uri === 'whatsapp' && $uri3 === '') ? 'active' : '' ?>">Inbox</a></li>
              <li><a href="<?= site_url('admin/whatsapp/flow-studio') ?>" class="<?= ($uri === 'whatsapp' && $uri3 === 'flow-studio') || ($uri === 'whatsapp_flow_studio' && strpos($this->uri->uri_string(), 'campaign') === false) ? 'active' : '' ?>">Flow Studio</a></li>
              <li><a href="<?= site_url('admin/whatsapp/flow-responses') ?>" class="<?= ($uri === 'whatsapp' && strpos($uri3, 'flow-response') === 0) ? 'active' : '' ?>">Flow Responses</a></li>
              <li><a href="<?= site_url('admin/whatsapp/templates') ?>" class="<?= ($uri === 'whatsapp' && ($uri3 === 'templates' || $uri3 === 'template-form' || $uri3 === 'template_form')) ? 'active' : '' ?>">Templates</a></li>
              <li><a href="<?= site_url('admin/whatsapp/order-templates') ?>" class="<?= ($uri === 'whatsapp' && $uri3 === 'order-templates') ? 'active' : '' ?>">Order Templates</a></li>
              <li><a href="<?= site_url('admin/whatsapp/campaigns') ?>" class="<?= ($uri === 'whatsapp' && ($uri3 === 'campaigns' || strpos($uri3, 'campaign') === 0) && strpos($uri3, 'flow') === false) ? 'active' : '' ?>">Campaigns</a></li>
              <li><a href="<?= site_url('admin/whatsapp-report') ?>" class="<?= ($uri === 'whatsapp-report' || $uri === 'whatsapp_report') ? 'active' : '' ?>">Delivery Report</a></li>
              <li><a href="<?= site_url('admin/whatsapp/billing') ?>" class="<?= ($uri === 'whatsapp' && $uri3 === 'billing') ? 'active' : '' ?>">Billing &amp; Usage</a></li>
              <li><a href="<?= site_url('admin/whatsapp/tokens') ?>" class="<?= ($uri === 'whatsapp' && $uri3 === 'tokens') ? 'active' : '' ?>">Token Usage</a></li>
              <li><a href="<?= site_url('admin/whatsapp/ai-sales-steps') ?>" class="<?= ($uri === 'whatsapp' && $uri3 === 'ai-sales-steps') ? 'active' : '' ?>">AI Sales Steps</a></li>
              <li><a href="<?= site_url('admin/voice-ai') ?>" class="<?= ($uri === 'voice-ai') ? 'active' : '' ?>">AI Voice Agent</a></li>
              <li><a href="<?= site_url('admin/call-centre') ?>" class="<?= ($uri === 'call-centre') ? 'active' : '' ?>">Call Centre</a></li>
              <li><a href="<?= site_url('admin/whatsapp/payment-connect') ?>" class="<?= ($uri === 'whatsapp' && $uri3 === 'payment-connect') ? 'active' : '' ?>">Payment Connect</a></li>
              <?php if ($is_platform_admin): ?>
              <li><a href="<?= site_url('admin/meta/agent') ?>" class="<?= ($uri === 'meta' && $uri3 === 'agent') ? 'active' : '' ?>">Meta Business Agent</a></li>
              <li><a href="<?= site_url('admin/whatsapp_requests/pending') ?>" class="<?= ($uri === 'whatsapp_requests') ? 'active' : '' ?>">Vendor Number Requests</a></li>
              <li><a href="<?= site_url('admin/meta') ?>" class="<?= ($uri === 'meta' && $uri3 !== 'agent') ? 'active' : '' ?>">Meta Connect</a></li>
              <?php endif; ?>
              <?php if ($is_vendor && !$is_platform_admin): ?>
              <li><a href="<?= site_url('admin/whatsapp_requests') ?>" class="<?= ($uri === 'whatsapp_requests') ? 'active' : '' ?>">Request WhatsApp Number</a></li>
              <?php endif; ?>
            </ul>
          </li>
          <?php if ($is_super || ($is_vendor && in_array($adminRole, ['vendor','vendor_admin','admin','superadmin'], true))): ?>
          <li class="<?= $open(['marketing-hub','marketing_hub']) ?>">
            <a href="<?= site_url('admin/marketing-hub') ?>" class="<?= in_array($uri, ['marketing-hub','marketing_hub'], true) ? 'active' : '' ?>">
              <i class="mdi mdi-chart-timeline-variant"></i>
              <span>Marketing Hub</span>
            </a>
          </li>
          <?php endif; ?>
          <li class="<?= $open(['contacts']) ?>">
            <a href="<?= site_url('admin/contacts') ?>" class="<?= sk_active($uri, 'contacts') ?>">
              <i class="mdi mdi-email-outline"></i>
              <span>Contacts</span>
            </a>
          </li>

          <?php if ($is_vendor): ?>
          <li class="menu-title">My Store</li>
          <li class="<?= $open(['whatsapp_requests']) ?>">
            <a href="<?= site_url('admin/whatsapp_requests') ?>" class="<?= sk_active($uri, 'whatsapp_requests') ?>">
              <i class="mdi mdi-phone-plus-outline"></i>
              <span>WhatsApp Number</span>
            </a>
          </li>
          <li>
            <a href="<?= site_url('admin/stores/edit/'.($vendor_context->vendor_id() ?? '')) ?>" class="<?= ($uri === 'stores' && $uri3 !== 'razorpay') ? 'active' : '' ?>">
              <i class="mdi mdi-storefront-outline"></i>
              <span>Store Settings</span>
            </a>
          </li>
          <li>
            <a href="<?= site_url('admin/stores/razorpay') ?>" class="<?= ($uri === 'stores' && $uri3 === 'razorpay') ? 'active' : '' ?>">
              <i class="mdi mdi-credit-card-outline"></i>
              <span>Razorpay</span>
            </a>
          </li>
          <?php if (!empty($vendor_logged_in)): ?>
          <li>
            <a href="<?= site_url('admin/vendor/account/password') ?>" class="<?= ($uri === 'vendor' && $uri3 === 'account') ? 'active' : '' ?>">
              <i class="mdi mdi-shield-lock-outline"></i>
              <span>Change Password</span>
            </a>
          </li>
          <?php endif; ?>
          <?php endif; ?>

          <?php if ($is_super): ?>
          <li class="menu-title">Platform</li>
          <li class="<?= $open(['vendors']) ?>">
            <a href="<?= site_url('admin/vendors') ?>" class="<?= sk_active($uri, 'vendors') ?>">
              <i class="mdi mdi-storefront-outline"></i>
              <span>Vendors</span>
            </a>
          </li>
          <li class="<?= $open(['reports', 'coupon-report']) ?>">
            <a href="<?= site_url('admin/reports') ?>" class="<?= sk_active($uri, 'reports') ?>">
              <i class="mdi mdi-chart-box-outline"></i>
              <span>Reports</span>
            </a>
          </li>
          <li class="<?= $open(['saas-billing', 'saas_billing']) ?>">
            <a href="<?= site_url('admin/saas-billing') ?>" class="<?= ($uri === 'saas-billing' || $uri === 'saas_billing') ? 'active' : '' ?>">
              <i class="mdi mdi-receipt"></i>
              <span>SaaS Billing</span>
            </a>
          </li>
          <li class="<?= $open(['settings']) ?>">
            <a href="<?= site_url('admin/settings') ?>" class="<?= sk_active($uri, 'settings') ?>">
              <i class="mdi mdi-cog-outline"></i>
              <span>Settings</span>
            </a>
          </li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </div>

  <div class="main-content">
    <div class="page-content">
      <div class="container-fluid">
        <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 mb-3" role="alert">
          <i class="mdi mdi-check-circle-outline fs-18"></i>
          <div class="flex-grow-1"><?= $this->session->flashdata('success') ?></div>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>
        <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-3" role="alert">
          <i class="mdi mdi-alert-circle-outline fs-18"></i>
          <div class="flex-grow-1"><?= $this->session->flashdata('error') ?></div>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>
