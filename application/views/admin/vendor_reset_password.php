<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Vendor Reset Password - Talk AI Pilot</title>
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
          <i class="mdi mdi-shield-lock-outline fs-24"></i>
        </div>
        <h4 class="fw-bold mb-1">Reset Password</h4>
        <p class="text-muted small mb-0">Enter the code sent to <strong><?= htmlspecialchars($email ?? '') ?></strong></p>
      </div>

      <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger py-2"><?= $this->session->flashdata('error') ?></div>
      <?php endif; ?>
      <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success py-2"><?= $this->session->flashdata('success') ?></div>
      <?php endif; ?>

      <form action="<?= site_url('admin/vendor/reset-password/submit') ?>" method="POST">
        <?= sk_csrf_field() ?>
        <input type="hidden" name="email" value="<?= htmlspecialchars($email ?? '') ?>">
        <div class="mb-3">
          <label class="form-label">Email Code</label>
          <input type="text" name="code" class="form-control font-monospace text-center fs-5" maxlength="6" pattern="\d{6}" inputmode="numeric"
                 placeholder="000000" required autofocus autocomplete="one-time-code">
        </div>
        <div class="mb-3">
          <label class="form-label">New Password</label>
          <input type="password" name="password" class="form-control" minlength="6" required autocomplete="new-password">
        </div>
        <div class="mb-4">
          <label class="form-label">Confirm Password</label>
          <input type="password" name="password_confirm" class="form-control" minlength="6" required autocomplete="new-password">
        </div>
        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">Update Password</button>
      </form>

      <p class="text-center small mt-4 mb-0 text-muted">
        <a href="<?= site_url('admin/vendor/forgot-password') ?>" class="text-primary fw-medium text-decoration-none">Resend code</a>
        &middot;
        <a href="<?= site_url('admin/vendor/login') ?>" class="text-primary fw-medium text-decoration-none">Sign in</a>
      </p>
    </div>
  </div>
</div>
<script src="<?= base_url('assets/aquiry/libs/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
</body>
</html>
