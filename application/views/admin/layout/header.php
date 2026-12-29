<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title><?= htmlspecialchars($title ?? 'Talk AI Pilot') ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <meta name="csrf-token-name" content="<?= htmlspecialchars($this->security->get_csrf_token_name(), ENT_QUOTES) ?>">
  <meta name="csrf-token" content="<?= htmlspecialchars($this->security->get_csrf_hash(), ENT_QUOTES) ?>">
  <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/images/logo/favicon.svg') ?>">
  <link rel="shortcut icon" href="<?= base_url('assets/images/logo/favicon.svg') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= base_url('assets/aquiry/libs/simplebar/simplebar.min.css') ?>">
  <link href="<?= base_url('assets/aquiry/css/bootstrap.min.css') ?>" id="bootstrap-style" rel="stylesheet" type="text/css">
  <link href="<?= base_url('assets/aquiry/css/icons.min.css') ?>" rel="stylesheet" type="text/css">
  <link href="<?= base_url('assets/aquiry/css/app.min.css') ?>" id="app-style" rel="stylesheet" type="text/css">
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
  <link rel="stylesheet" href="<?= base_url('assets/admin/css/admin-theme.css?v=' . (@filemtime(FCPATH . 'assets/admin/css/admin-theme.css') ?: '20261211')) ?>">
  <?php if (!empty($load_quill) || !empty($extra_js)): ?>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.snow.css">
  <?php endif; ?>
  <link rel="stylesheet" href="<?= base_url('assets/admin/css/workspace.css?v=' . (@filemtime(FCPATH . 'assets/admin/css/workspace.css') ?: '20261229')) ?>">
</head>
<?php
require_once APPPATH . 'libraries/Sk_Admin_navigation.php';
$navAdmin = is_array($admin ?? null) ? $admin : [];
if (empty($navAdmin['role'])) $navAdmin['role']=(string)$this->session->userdata('sk_admin_role');
$navContext = Sk_Admin_navigation::context($navAdmin, $vendor_context ?? null, !empty($vendor_logged_in), !empty($impersonating), (bool)$this->session->userdata('sk_admin_id'));
$navTab = $this->input->get('tab');
$navActive = Sk_Admin_navigation::active((string)$this->uri->uri_string(), is_string($navTab)?$navTab:'');
$eh = static function ($v) { return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); };
$roleLabel = $navContext['platform']?'Platform admin':($navContext['vendor']?'Business workspace':'Workspace');
$quick = [
  ['overview','Overview','admin/dashboard'],
  ['inbox','Inbox','admin/whatsapp'],
  ['campaigns','Campaigns','admin/whatsapp/campaigns'],
  ['flows','Flows','admin/whatsapp/flow-studio'],
];
?>
<body class="tap-admin">
<a class="tap-skip-link" href="#tap-main">Skip to content</a>
<div id="skRouteBar" class="sk-route-bar" aria-hidden="true"></div>
<div id="layout-wrapper">
  <header id="page-topbar" class="tap-topbar">
    <div class="navbar-header tap-navbar">
      <div class="navbar-logo-box tap-brand">
        <button type="button" class="btn btn-icon tap-nav-toggle" id="tap-nav-toggle" aria-label="Toggle navigation" aria-controls="tap-admin-nav" aria-expanded="true">
          <i class="mdi mdi-menu fs-20" aria-hidden="true"></i>
        </button>
        <a href="<?= site_url('admin/dashboard') ?>" class="tap-brand-link" aria-label="Talk AI Pilot overview">
          <img class="tap-logo-light" src="<?= base_url('assets/images/logo/logo.svg') ?>" alt="Talk AI Pilot">
          <img class="tap-logo-dark" src="<?= base_url('assets/images/logo/logo-white.svg') ?>" alt="Talk AI Pilot">
        </a>
      </div>
      <nav class="tap-top-links" aria-label="Quick navigation">
        <?php foreach($quick as $q): $selected=$navActive===$q[0]||($q[0]==='campaigns'&&$navActive==='flow-campaigns')||($q[0]==='flows'&&$navActive==='flow-responses'); ?>
          <a class="<?= $selected?'is-current':'' ?>" href="<?= $eh(site_url($q[2])) ?>"<?= $selected?' aria-current="page"':'' ?>><?= $eh($q[1]) ?></a>
        <?php endforeach; ?>
      </nav>
      <div class="tap-top-actions">
        <?php if($navContext['impersonating']): ?>
        <span class="tap-impersonation" role="status"><i class="mdi mdi-account-switch-outline" aria-hidden="true"></i><span class="tap-impersonation-label">Viewing as <?= $eh($navAdmin['shop_name']??$navAdmin['name']??'Vendor') ?></span><a href="<?= site_url('admin/vendors/stop_impersonate') ?>">Exit view</a></span>
        <?php else: ?>
        <span class="tap-workspace-label"><i class="mdi <?= $navContext['platform']?'mdi-shield-account-outline':'mdi-storefront-outline' ?>" aria-hidden="true"></i><?= $eh($roleLabel) ?></span>
        <?php endif; ?>
        <form class="sk-topbar-search tap-product-search" action="<?= site_url('admin/products') ?>" method="get" role="search">
          <div class="position-relative">
            <i class="mdi mdi-magnify sk-search-ico" aria-hidden="true"></i>
            <input type="text" id="skGlobalSearch" class="form-control" name="search" placeholder="Search products..." aria-label="Search products">
            <span class="sk-kbd" aria-hidden="true">/</span>
          </div>
        </form>
        <button type="button" class="sk-icon-btn tap-theme-btn" id="light-dark-mode" aria-label="Toggle light or dark theme" title="Switch theme"><i class="mdi mdi-brightness-6" aria-hidden="true"></i></button>
        <?php if($navContext['platform']): ?>
        <a href="<?= site_url('admin/whatsapp_requests/pending') ?>" class="sk-icon-btn tap-request-btn" aria-label="Vendor number requests" title="Vendor number requests"><i class="mdi mdi-bell-outline" aria-hidden="true"></i></a>
        <?php endif; ?>
        <div class="dropdown admin-user-info tap-profile">
          <button type="button" class="btn tap-profile-btn" id="page-header-user-dropdown" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">
            <span class="tap-profile-avatar"><?= $eh(strtoupper(substr((string)($navAdmin['name']??'A'),0,1))) ?></span>
            <span class="tap-profile-name"><strong><?= $eh($navAdmin['name']??'Account') ?></strong><small><?= $eh($roleLabel) ?></small></span>
            <i class="mdi mdi-chevron-down tap-profile-chevron" aria-hidden="true"></i>
          </button>
          <div class="dropdown-menu dropdown-menu-end" style="min-width:210px">
            <div class="dropdown-header"><h6 class="mb-0"><?= $eh($navAdmin['name']??'Account') ?></h6><span class="small text-muted"><?= $eh($navAdmin['email']??'') ?></span></div>
            <div class="dropdown-divider"></div>
            <a class="dropdown-item" href="<?= site_url('admin/dashboard') ?>"><i class="mdi mdi-view-dashboard-outline me-2" aria-hidden="true"></i>Overview</a>
            <?php if($navContext['vendor_login']): ?>
            <a class="dropdown-item" href="<?= site_url('admin/vendor/account/password') ?>"><i class="mdi mdi-shield-lock-outline me-2" aria-hidden="true"></i>Change password</a>
            <?php endif; ?>
            <?php if($navContext['platform']): ?>
            <a class="dropdown-item" href="<?= site_url('admin/settings') ?>"><i class="mdi mdi-cog-outline me-2" aria-hidden="true"></i>Platform settings</a>
            <?php elseif($navContext['vendor']): ?>
            <a class="dropdown-item" href="<?= site_url('admin/stores/edit/'.(int)$navContext['vendor_id']) ?>"><i class="mdi mdi-storefront-outline me-2" aria-hidden="true"></i>Store settings</a>
            <?php endif; ?>
            <div class="dropdown-divider"></div>
            <a class="dropdown-item text-danger" href="<?= site_url($navContext['vendor_login']?'admin/vendor/logout':'admin/logout') ?>"><i class="mdi mdi-logout me-2" aria-hidden="true"></i>Sign out</a>
          </div>
        </div>
      </div>
    </div>
  </header>
