<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Vendor Login - Talk AI Pilot</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/images/logo/favicon.svg') ?>">
  <link rel="shortcut icon" href="<?= base_url('assets/images/logo/favicon.svg') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  <link href="<?= base_url('assets/aquiry/css/bootstrap.min.css') ?>" id="bootstrap-style" rel="stylesheet" type="text/css">
  <link href="<?= base_url('assets/aquiry/css/icons.min.css') ?>" rel="stylesheet" type="text/css">
  <link href="<?= base_url('assets/aquiry/css/app.min.css') ?>" id="app-style" rel="stylesheet" type="text/css">
  <link rel="stylesheet" href="<?= base_url('assets/admin/css/admin-theme.css?v=' . (@filemtime(FCPATH . 'assets/admin/css/admin-theme.css') ?: '20261212')) ?>">
</head>
<body>
<div class="sk-auth-shell">
  <div class="sk-auth-form-pane">
    <div class="sk-auth-card">
      <a href="<?= site_url() ?>" class="d-inline-flex align-items-center text-decoration-none mb-4" title="Back to Talk AI Pilot Home">
        <img src="<?= base_url('assets/images/logo/logo.svg') ?>" alt="Talk AI Pilot" style="height:38px;width:auto;">
      </a>

      <div class="mb-4">
        <span class="badge badge-label-primary px-2 py-1 mb-2">
          <i class="mdi mdi-storefront-outline me-1"></i>Vendor Portal
        </span>
        <h1 class="h3 fw-bold mb-1">Sign in to your store</h1>
        <p class="text-muted mb-0">Manage your WhatsApp AI sales channel, product catalog, and customer orders.</p>
      </div>

      <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger d-flex align-items-center gap-2 py-2 mb-3">
          <i class="mdi mdi-alert-circle-outline fs-18"></i>
          <div><?= $this->session->flashdata('error') ?></div>
        </div>
      <?php endif; ?>
      <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success d-flex align-items-center gap-2 py-2 mb-3">
          <i class="mdi mdi-check-circle-outline fs-18"></i>
          <div><?= $this->session->flashdata('success') ?></div>
        </div>
      <?php endif; ?>

      <form action="<?= site_url('admin/vendor/login/submit') ?>" method="POST">
        <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
        <div class="mb-3">
          <label for="VendorEmail" class="form-label">Vendor email</label>
          <div class="input-group">
            <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="mdi mdi-email-outline"></i></span>
            <input type="email" id="VendorEmail" name="email" class="form-control border-start-0 ps-0" placeholder="vendor@yourstore.com" required autofocus>
          </div>
        </div>
        <div class="mb-4">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <label for="loginPass" class="form-label mb-0">Password</label>
            <a href="<?= site_url('admin/vendor/forgot-password') ?>" class="small fw-medium text-primary text-decoration-none">Forgot password?</a>
          </div>
          <div class="input-group">
            <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="mdi mdi-lock-outline"></i></span>
            <input type="password" name="password" id="loginPass" class="form-control border-start-0 border-end-0 ps-0" placeholder="Enter your password" required>
            <button class="btn btn-light border border-start-0" type="button" onclick="togglePass()" aria-label="Show password">
              <i class="mdi mdi-eye-outline" id="passIcon"></i>
            </button>
          </div>
        </div>
        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
          <i class="mdi mdi-login me-1"></i> Vendor Sign In
        </button>
      </form>

      <div class="mt-4 pt-3 border-top d-flex align-items-center justify-content-between small">
        <span class="text-muted">Platform admin?</span>
        <a href="<?= site_url('admin/login') ?>" class="fw-semibold text-primary text-decoration-none">
          Admin sign in <i class="mdi mdi-chevron-right"></i>
        </a>
      </div>
      <p class="text-muted small mt-4 mb-0">&copy; <script>document.write(new Date().getFullYear())</script> Talk AI Pilot.</p>
    </div>
  </div>

  <div class="sk-auth-brand-pane">
    <div class="sk-auth-orb sk-auth-orb-1"></div>
    <div class="sk-auth-orb sk-auth-orb-2"></div>
    <div class="position-relative" style="max-width:500px;z-index:2;">
      <span class="sk-hero-pill mb-4">
        <span class="sk-wa-dot is-open"></span>
        Vendor Automation Workspace
      </span>
      <h2 class="text-white fw-bold display-6 mb-3" style="letter-spacing:-0.03em;line-height:1.15;">
        Sell effortlessly on <span style="color:#6ee7b7;">WhatsApp</span> &amp; your storefront.
      </h2>
      <p class="text-white text-opacity-75 mb-4">
        Sync products to Meta Catalog, run targeted template broadcasts, track live conversations, and accept instant Razorpay payments.
      </p>
      <div class="d-grid gap-3">
        <div class="sk-auth-feature d-flex align-items-start gap-3" style="animation-delay:0.08s;">
          <span class="sk-auth-feature-ico"><i class="mdi mdi-shopping-outline"></i></span>
          <div>
            <div class="fw-semibold text-white small">Catalog &amp; Inventory Sync</div>
            <div class="text-white text-opacity-75" style="font-size:0.79rem;">Update stock, pack variants, and Meta Commerce catalogs in one click.</div>
          </div>
        </div>
        <div class="sk-auth-feature d-flex align-items-start gap-3" style="animation-delay:0.16s;">
          <span class="sk-auth-feature-ico"><i class="mdi mdi-credit-card-check-outline"></i></span>
          <div>
            <div class="fw-semibold text-white small">Automated Order Updates</div>
            <div class="text-white text-opacity-75" style="font-size:0.79rem;">Send order confirmations, invoices, and tracking alerts automatically.</div>
          </div>
        </div>
      </div>

      <div class="sk-auth-metrics">
        <div class="sk-auth-stat">
          <div class="sk-auth-stat-val">1-Click</div>
          <div class="sk-auth-stat-lbl">Meta Sync</div>
        </div>
        <div class="sk-auth-stat">
          <div class="sk-auth-stat-val">Instant</div>
          <div class="sk-auth-stat-lbl">Razorpay Links</div>
        </div>
        <div class="sk-auth-stat">
          <div class="sk-auth-stat-val">Smart</div>
          <div class="sk-auth-stat-lbl">AI Replies</div>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="<?= base_url('assets/aquiry/libs/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
<script>
function togglePass() {
  var f = document.getElementById('loginPass');
  var i = document.getElementById('passIcon');
  if (f.type === 'password') { f.type = 'text'; i.className = 'mdi mdi-eye-off-outline'; }
  else { f.type = 'password'; i.className = 'mdi mdi-eye-outline'; }
}
</script>
</body>
</html>
