<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Vendor Forgot Password - Talk AI Pilot</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/images/logo/favicon.svg') ?>">
  <link rel="shortcut icon" href="<?= base_url('assets/images/logo/favicon.svg') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="<?= base_url('assets/aquiry/css/bootstrap.min.css') ?>" id="bootstrap-style" rel="stylesheet" type="text/css">
  <link href="<?= base_url('assets/aquiry/css/icons.min.css') ?>" rel="stylesheet" type="text/css">
  <link href="<?= base_url('assets/aquiry/css/app.min.css') ?>" id="app-style" rel="stylesheet" type="text/css">
  <link rel="stylesheet" href="<?= base_url('assets/admin/css/admin-theme.css?v=' . (@filemtime(FCPATH . 'assets/admin/css/admin-theme.css') ?: '20261211')) ?>">
</head>
<body>
<div class="min-vh-100 d-flex align-items-center justify-content-center p-4" style="background: var(--sk-bg);">
  <div class="card sk-table-card" style="width:100%;max-width:440px;box-shadow:var(--sk-shadow-md);">
    <div class="card-body p-4 p-md-5">
      <div class="text-center mb-4">
        <a href="<?= site_url() ?>" class="d-inline-block mb-3">
          <img src="<?= base_url('assets/images/logo/logo.svg') ?>" alt="Talk AI Pilot" style="height:34px;width:auto;">
        </a>
        <div class="avatar avatar-md avatar-label-primary avatar-circle mx-auto mb-3 d-flex align-items-center justify-content-center">
          <i class="mdi mdi-email-lock-outline fs-24"></i>
        </div>
        <h4 class="fw-bold mb-1">Forgot Password</h4>
        <p class="text-muted small mb-0">We will email a 6-digit verification code to your vendor account.</p>
      </div>

      <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger py-2"><?= $this->session->flashdata('error') ?></div>
      <?php endif; ?>
      <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success py-2"><?= $this->session->flashdata('success') ?></div>
      <?php endif; ?>

      <form action="<?= site_url('admin/vendor/forgot-password/submit') ?>" method="POST">
        <?= sk_csrf_field() ?>
        <div class="mb-4">
          <label class="form-label">Vendor Email</label>
          <input type="email" name="email" class="form-control" placeholder="vendor@yourstore.com" required autofocus>
        </div>
        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">Send Verification Code</button>
      </form>

      <p class="text-center small mt-4 mb-0">
        <a href="<?= site_url('admin/vendor/login') ?>" class="text-primary fw-semibold text-decoration-none">
          <i class="mdi mdi-arrow-left me-1"></i>Back to vendor sign in
        </a>
      </p>
    </div>
  </div>
</div>
<script src="<?= base_url('assets/aquiry/libs/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
</body>
</html>
