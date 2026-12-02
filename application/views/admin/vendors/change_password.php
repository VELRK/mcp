<?php
$vendor = $vendor ?? [];
$email = htmlspecialchars($vendor['email'] ?? '');
$page_title = 'Change Password';
$breadcrumb = [
    ['label' => 'Account', 'url' => site_url('admin/dashboard')],
    'Change Password',
];
$this->load->view('admin/partials/page_title', compact('page_title', 'breadcrumb'));
?>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card sk-table-card">
      <div class="card-header"><h5 class="card-title mb-0">Email Verification Required</h5></div>
      <div class="card-body">
        <p class="small text-muted">
          For security, password changes require a 6-digit code sent to
          <strong><?= $email ?></strong>.
        </p>

        <form method="post" class="mb-4" action="<?= site_url('admin/vendor/account/password') ?>">
          <input type="hidden" name="action" value="send_code">
          <button type="submit" class="btn btn-outline-primary w-100">
            <i class="mdi mdi-email-outline me-1"></i> Send Verification Code to Email
          </button>
        </form>

        <hr>

        <form method="post" action="<?= site_url('admin/vendor/account/password') ?>">
          <input type="hidden" name="action" value="change_password">
          <div class="mb-3">
            <label class="form-label">Email Code</label>
            <input type="text" name="code" class="form-control" maxlength="6" pattern="\d{6}"
                   inputmode="numeric" placeholder="6-digit code" required autocomplete="one-time-code">
          </div>
          <div class="mb-3">
            <label class="form-label">New Password</label>
            <input type="password" name="password" class="form-control" minlength="6" required autocomplete="new-password">
          </div>
          <div class="mb-3">
            <label class="form-label">Confirm Password</label>
            <input type="password" name="password_confirm" class="form-control" minlength="6" required autocomplete="new-password">
          </div>
          <button type="submit" class="btn btn-primary w-100 fw-semibold">
            <i class="mdi mdi-check-circle-outline me-1"></i> Update Password
          </button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card sk-table-card">
      <div class="card-header"><h5 class="card-title mb-0">Account Info</h5></div>
      <div class="card-body small text-muted">
        <div class="mb-1"><span class="text-muted">Business:</span> <strong class="text-body"><?= htmlspecialchars($vendor['business_name'] ?? '—') ?></strong></div>
        <div class="mb-1"><span class="text-muted">Owner:</span> <strong class="text-body"><?= htmlspecialchars($vendor['owner_name'] ?? '—') ?></strong></div>
        <div class="mb-0"><span class="text-muted">Email:</span> <strong class="text-body"><?= $email ?></strong></div>
        <hr>
        <p class="mb-0">Codes expire in 15 minutes. If email does not arrive, check spam or ask admin to verify SMTP in Settings.</p>
      </div>
    </div>
  </div>
</div>
