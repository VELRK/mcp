<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title><?= htmlspecialchars($title ?? 'Talk AI Pilot') ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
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
</head>
<body>
<div id="skRouteBar" class="sk-route-bar" aria-hidden="true"></div>
<div id="layout-wrapper">
  <header id="page-topbar">
    <div class="navbar-header">
      <div class="navbar-logo-box">
        <a href="<?= site_url('admin/dashboard') ?>" class="logo logo-dark">
          <span class="logo-sm">
            <img src="<?= base_url('assets/images/logo/favicon.svg') ?>" alt="AI" style="height:26px;width:26px;">
          </span>
          <span class="logo-lg">
            <img src="<?= base_url('assets/images/logo/logo.svg') ?>" alt="Talk AI Pilot" style="height:30px;width:auto;">
          </span>
        </a>
        <a href="<?= site_url('admin/dashboard') ?>" class="logo logo-light">
          <span class="logo-sm">
            <img src="<?= base_url('assets/images/logo/favicon.svg') ?>" alt="AI" style="height:26px;width:26px;">
          </span>
          <span class="logo-lg">
            <img src="<?= base_url('assets/images/logo/logo-white.svg') ?>" alt="Talk AI Pilot" style="height:30px;width:auto;">
          </span>
        </a>
        <button type="button" class="btn btn-icon top-icon sidebar-btn" id="sidebar-btn" aria-label="Toggle navigation">
          <i class="mdi mdi-menu-open align-middle fs-18"></i>
        </button>
      </div>

      <div class="d-flex justify-content-between align-items-center flex-grow-1 px-3 px-lg-4 gap-2">
        <div class="d-flex align-items-center gap-2">
          <?php if (!empty($impersonating)): ?>
          <span class="sk-top-pill bg-info-subtle border-info-subtle text-info-emphasis">
            <i class="mdi mdi-account-switch-outline"></i>
            <span>Viewing as <?= htmlspecialchars($admin['shop_name'] ?? $admin['name'] ?? 'Vendor') ?></span>
            <a href="<?= site_url('admin/vendors/stop_impersonate') ?>" class="fw-bold text-decoration-underline ms-1">Exit</a>
          </span>
          <?php elseif (!empty($vendor_logged_in)): ?>
          <span class="sk-top-pill d-none d-md-inline-flex">
            <i class="mdi mdi-storefront-outline text-primary"></i>
            <span><?= htmlspecialchars($admin['shop_name'] ?? $admin['name'] ?? 'Store') ?></span>
          </span>
          <?php endif; ?>

          <?php $waStat = $sidebar_wa ?? []; $waOpen = !empty($waStat['mcp_open']); ?>
          <a href="<?= site_url('admin/whatsapp') ?>" class="sk-top-pill <?= $waOpen ? 'is-live' : '' ?> d-none d-md-inline-flex" title="WhatsApp Automation Status">
            <span class="sk-wa-dot <?= $waOpen ? 'is-open' : 'is-closed' ?>"></span>
            <span>WA Bot: <?= htmlspecialchars($waStat['mcp_label'] ?? ($waOpen ? 'Active' : 'Closed')) ?></span>
            <?php if (!empty($waStat['unread'])): ?>
            <span class="badge rounded-pill bg-primary ms-1"><?= (int) $waStat['unread'] ?></span>
            <?php endif; ?>
          </a>
        </div>

        <div class="d-flex align-items-center gap-2 ms-auto">
          <form class="sk-topbar-search d-none d-lg-block me-1" action="<?= site_url('admin/products') ?>" method="get">
            <div class="position-relative">
              <i class="mdi mdi-magnify sk-search-ico"></i>
              <input type="text" id="skGlobalSearch" class="form-control" name="search" placeholder="Search products...">
              <span class="sk-kbd">/</span>
            </div>
          </form>

          <button type="button" class="sk-icon-btn d-none d-sm-inline-flex" id="light-dark-mode" aria-label="Toggle Light/Dark" title="Switch theme">
            <i class="mdi mdi-brightness-7 align-middle fs-17"></i>
            <i class="mdi mdi-white-balance-sunny align-middle fs-17"></i>
          </button>

          <?php if (empty($impersonating) && empty($vendor_logged_in) && ($admin['role'] ?? '') === 'superadmin'): ?>
          <?php
            $pending_count = 0;
            try {
                $this->load->model('Sk_Wa_Provision_request_model');
                if (isset($this->Sk_Wa_Provision_request_model)) {
                    $pending = $this->Sk_Wa_Provision_request_model->get_pending();
                    $pending_count = is_array($pending) ? count($pending) : 0;
                }
            } catch (Throwable $e) {}
          ?>
          <a href="<?= site_url('admin/whatsapp_requests/pending') ?>" class="sk-icon-btn position-relative <?= $pending_count > 0 ? 'sk-bell-pulse' : '' ?>" aria-label="WhatsApp requests" title="Pending WhatsApp requests">
            <i class="mdi mdi-bell-outline fs-18"></i>
            <?php if ($pending_count > 0): ?>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:10px;"><?= (int) $pending_count ?></span>
            <?php endif; ?>
          </a>
          <?php endif; ?>

          <div class="dropdown d-inline-block ps-2 ms-1 border-start admin-user-info">
            <button type="button" class="btn btn-sm d-flex align-items-center gap-2 px-2 py-1 border-0 bg-transparent" id="page-header-user-dropdown" data-bs-toggle="dropdown" aria-expanded="false">
              <span class="avatar avatar-xs avatar-circle bg-primary-subtle text-primary fw-bold d-inline-flex align-items-center justify-content-center">
                <?= strtoupper(substr((string) ($admin['name'] ?? 'A'), 0, 1)) ?>
              </span>
              <span class="d-none d-xl-inline-block text-start lh-sm">
                <span class="d-block fw-semibold fs-13 text-body"><?= htmlspecialchars($admin['name'] ?? 'Admin') ?></span>
              </span>
              <i class="mdi mdi-chevron-down align-middle fs-16 text-muted d-none d-xl-inline-block"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end dropdown-menu-animated" style="min-width:210px;">
              <div class="dropdown-header pb-2">
                <h6 class="mb-0 fs-13 fw-semibold"><?= htmlspecialchars($admin['name'] ?? 'Admin') ?></h6>
                <span class="text-muted fs-12"><?= htmlspecialchars($admin['email'] ?? '') ?></span>
              </div>
              <div class="dropdown-divider my-1"></div>
              <a class="dropdown-item" href="<?= site_url('admin/dashboard') ?>"><i class="mdi mdi-view-dashboard-outline me-2 text-muted"></i>Dashboard</a>
              <?php if (!empty($vendor_logged_in)): ?>
              <a class="dropdown-item" href="<?= site_url('admin/vendor/account/password') ?>"><i class="mdi mdi-shield-lock-outline me-2 text-muted"></i>Change Password</a>
              <?php else: ?>
              <a class="dropdown-item" href="<?= site_url('admin/settings') ?>"><i class="mdi mdi-cog-outline me-2 text-muted"></i>Settings</a>
              <?php endif; ?>
              <div class="dropdown-divider my-1"></div>
              <a class="dropdown-item text-danger" href="<?= site_url(!empty($vendor_logged_in) ? 'admin/vendor/logout' : 'admin/logout') ?>">
                <i class="mdi mdi-logout me-2"></i>Sign out
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </header>
