<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Vendor Login - Talk AI Pilot</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
  <meta name="robots" content="noindex, nofollow">
  <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/images/logo/favicon.svg') ?>">
  <link rel="shortcut icon" href="<?= base_url('assets/images/logo/favicon.svg') ?>">
  <link href="<?= base_url('assets/aquiry/css/bootstrap.min.css') ?>" id="bootstrap-style" rel="stylesheet" type="text/css">
  <link href="<?= base_url('assets/aquiry/css/icons.min.css') ?>" rel="stylesheet" type="text/css">
  <link href="<?= base_url('assets/aquiry/css/app.min.css') ?>" id="app-style" rel="stylesheet" type="text/css">
  <link rel="stylesheet" href="<?= base_url('assets/admin/css/admin-theme.css') ?>">
</head>
<body>
<?php $img = base_url('assets/aquiry/images/'); ?>
<div class="position-relative min-vh-100">
  <div class="row gx-0">
    <div class="col-xl-5">
      <div class="row justify-content-center align-items-center p-10 min-vh-100 bg-body-secondary position-relative">
        <div class="col-md-7 col-lg-6 col-xl-8 col-xxl-7">
          <a href="<?= site_url() ?>" class="text-nowrap d-block w-100 text-decoration-none mb-3" title="Back to Talk AI Pilot Home">
            <img src="<?= base_url('assets/images/logo/logo.svg') ?>" alt="Talk AI Pilot" style="height: 44px; width: auto; max-width: 100%;">
          </a>
          <h3 class="mb-2 mt-4">Vendor Portal Sign In</h3>
          <p class="text-muted mb-4">Manage your WhatsApp auto-reply channels, catalog, and orders.</p>

          <?php if ($this->session->flashdata('error')): ?>
            <div class="alert alert-danger py-2">
              <i class="mdi mdi-alert-circle-outline me-1"></i>
              <?= $this->session->flashdata('error') ?>
            </div>
          <?php endif; ?>
          <?php if ($this->session->flashdata('success')): ?>
            <div class="alert alert-success py-2"><?= $this->session->flashdata('success') ?></div>
          <?php endif; ?>

          <form action="<?= site_url('admin/vendor/login/submit') ?>" method="POST">
            <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
            <div class="mb-4">
              <label for="VendorEmail" class="form-label">Vendor Email</label>
              <input type="email" id="VendorEmail" name="email" class="form-control" placeholder="vendor@2deal.com" required autofocus>
            </div>
            <div class="mb-4">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <label for="loginPass" class="form-label mb-0">Password</label>
                <a href="<?= site_url('admin/vendor/forgot-password') ?>" class="small text-primary">Forgot password?</a>
              </div>
              <div class="input-group">
                <input type="password" name="password" id="loginPass" class="form-control" placeholder="Password" required>
                <button class="btn btn-outline-secondary" type="button" onclick="togglePass()" aria-label="Show password">
                  <i class="mdi mdi-eye-outline" id="passIcon"></i>
                </button>
              </div>
            </div>
            <button type="submit" class="btn btn-primary w-100">
              <i class="mdi mdi-login me-1"></i>Vendor Sign In
            </button>
            <div class="mt-4">
              <p class="mb-0">Platform admin? <a href="<?= site_url('admin/login') ?>" class="fw-medium text-primary">Admin login</a></p>
            </div>
            <div class="text-muted pt-10">
              <p>© <script>document.write(new Date().getFullYear())</script> Talk AI Pilot.</p>
            </div>
          </form>
        </div>
      </div>
    </div>
    <div class="col-xl-7 d-none d-md-block">
      <div class="h-100 d-flex align-items-center overflow-hidden justify-content-center position-relative z-2 hero-section bg-body">
        <div class="floating-card position-absolute card-6">
          <div class="w-72 shadow-lg rounded-3 overflow-hidden">
            <img src="<?= $img ?>auth/img-1.png" alt="" class="img-fluid h-100 w-100 object-fit-cover">
          </div>
        </div>
        <div class="text-center z-index-2 position-relative">
          <span class="badge badge-label-success mb-3 px-3 py-2 fs-12"><i class="mdi mdi-whatsapp me-1"></i>Vendor Automation Workspace</span>
          <p class="display-5 text-body fw-normal mb-4">
            Sell on WhatsApp<br>
            <span class="text-primary display-6 fw-normal">Talk AI Pilot Vendor Portal</span>
          </p>
          <p class="mb-6 px-4 fs-14 max-w-75 mx-auto text-muted">Sync products to Meta Catalog, run campaigns, track conversations, and accept instant payments.</p>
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
