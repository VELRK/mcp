<?php
$g = is_array($gateway ?? null) ? $gateway : [];
$connected = !empty($g['is_connected']);
$vendorId = (int)($vendor_id ?? 0);
$page_title = 'Store Razorpay';
$page_subtitle = 'This shop’s checkout uses its own Key ID, Key Secret, and Account ID.';
$breadcrumb = [
    ['label' => 'My Store', 'url' => site_url('admin/stores/edit/'.$vendorId)],
    'Razorpay',
];
$page_actions = '<a class="btn btn-light btn-sm" href="' . site_url('admin/stores/edit/' . $vendorId) . '"><i class="mdi mdi-storefront-outline me-1"></i>Store settings</a>';
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>

<div class="card sk-table-card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="card-title mb-0"><i class="mdi mdi-credit-card-outline me-2 text-primary"></i>Razorpay Keys</h5>
    <span class="badge <?= $connected ? 'badge-label-success' : 'badge-label-warning' ?>"><?= $connected ? 'Connected' : 'Not Connected' ?></span>
  </div>
  <div class="card-body">
    <form method="post" action="<?= site_url('admin/stores/razorpay/'.$vendorId) ?>">
      <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">

      <div class="alert <?= $connected ? 'alert-success' : 'alert-warning' ?> small">
        Status: <strong><?= $connected ? 'Connected — payments for this shop use these keys' : 'Not connected — add this shop’s Razorpay Key ID and Key Secret' ?></strong>
        <?php if (!empty($g['has_key_secret'])): ?> · Key secret saved<?php endif; ?>
        <?php if (!empty($g['has_webhook_secret'])): ?> · Webhook secret saved<?php endif; ?>
      </div>
      <p class="small text-muted mb-3">
        Copy the keys from this shop’s
        <a href="https://dashboard.razorpay.com/app/website-app-settings/api-keys" target="_blank" rel="noopener">Razorpay Dashboard → API Keys</a>.
        The secret is not shown again after save. Leave it blank to keep the saved value.
      </p>

      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Mode</label>
          <select name="mode" class="form-select">
            <option value="test" <?= (($g['mode'] ?? 'test') === 'test') ? 'selected' : '' ?>>Test</option>
            <option value="live" <?= (($g['mode'] ?? '') === 'live') ? 'selected' : '' ?>>Live</option>
          </select>
        </div>
        <div class="col-md-8">
          <label class="form-label">Razorpay Key ID</label>
          <input type="text" name="key_id" class="form-control font-monospace" value="<?= htmlspecialchars((string)($g['key_id'] ?? '')) ?>" placeholder="rzp_test_... / rzp_live_..." autocomplete="off" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Account ID</label>
          <input type="text" name="account_id" class="form-control font-monospace" value="<?= htmlspecialchars((string)($g['account_id'] ?? '')) ?>" placeholder="acc_..." autocomplete="off" required>
          <div class="form-text">Razorpay account id for this shop (starts with acc_).</div>
        </div>
        <div class="col-md-6">
          <label class="form-label">Key Secret</label>
          <input type="password" name="key_secret" class="form-control font-monospace" value="" autocomplete="new-password" placeholder="<?= !empty($g['has_key_secret']) ? '•••••••• (leave blank to keep)' : 'Key secret' ?>" <?= empty($g['has_key_secret']) ? 'required' : '' ?>>
        </div>
        <div class="col-md-6">
          <label class="form-label">Webhook Secret</label>
          <input type="password" name="webhook_secret" class="form-control font-monospace" value="" autocomplete="new-password" placeholder="<?= !empty($g['has_webhook_secret']) ? '•••••••• (leave blank to keep)' : 'Optional webhook secret' ?>">
          <div class="form-text">
            Webhook URL:
            <code class="user-select-all"><?= site_url('shopkart-api/payment/razorpay-webhook') ?></code>
          </div>
        </div>
        <div class="col-12">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="use_platform_fallback" value="1" id="plat_fb" <?= !empty($g['use_platform_fallback']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="plat_fb">If this shop is not connected, allow the platform Razorpay keys. Leave off so this shop only uses its own keys.</label>
          </div>
        </div>
      </div>
      <button class="btn btn-primary mt-3" type="submit"><i class="mdi mdi-content-save-outline me-1"></i>Save Razorpay keys</button>
    </form>
  </div>
</div>
