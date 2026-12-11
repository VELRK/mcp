<?php
$g = is_array($gateway ?? null) ? $gateway : [];
$connected = !empty($g['is_connected']);
$page_title = 'WhatsApp Payment Connect';
$page_subtitle = 'Each shop uses its own Razorpay account for WhatsApp checkout and instant payment links. Secrets are encrypted and never shown after save.';
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    'Payment Connect',
];
$page_actions = '<a class="btn btn-light btn-sm" href="' . site_url('admin/whatsapp/ai-sales-steps' . (!empty($is_super) && (int)($vendor_id ?? 0) > 0 ? '?vendor_id=' . (int)$vendor_id : '')) . '"><i class="mdi mdi-robot-outline me-1"></i>AI sales steps</a>';
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>

<div class="card sk-table-card">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h5 class="card-title mb-0"><i class="mdi mdi-credit-card-check-outline me-2 text-primary"></i>Razorpay Gateway Credentials</h5>
    <span class="badge <?= $connected ? 'badge-label-success' : 'badge-label-warning' ?>"><?= $connected ? 'Connected' : 'Not Connected' ?></span>
  </div>
  <div class="card-body">
    <form method="post" action="<?= site_url('admin/whatsapp/payment-connect') ?>">
      <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
      <?php if (!empty($is_super)): ?>
      <div class="mb-3">
        <label class="form-label">Shop</label>
        <select name="vendor_id" class="form-select" onchange="location.href='<?= site_url('admin/whatsapp/payment-connect') ?>?vendor_id='+this.value">
          <option value="0">Choose a shop</option>
          <?php foreach (($vendors ?? []) as $vendor): ?>
          <option value="<?= (int)$vendor['id'] ?>" <?= (int)($vendor_id ?? 0) === (int)$vendor['id'] ? 'selected' : '' ?>><?= htmlspecialchars($vendor['store_name'] ?: ($vendor['business_name'] ?? ('Shop '.$vendor['id']))) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php else: ?>
      <input type="hidden" name="vendor_id" value="<?= (int)($vendor_id ?? 0) ?>">
      <?php endif; ?>

      <div class="alert <?= $connected ? 'alert-success' : 'alert-warning' ?> small">
        Status: <strong><?= $connected ? 'Connected — this shop’s keys are used for checkout, WhatsApp pay, and refunds' : 'Not connected — add this client’s Razorpay Key ID + Secret' ?></strong>
        <?php if (!empty($g['has_key_secret'])): ?> · Key secret saved<?php endif; ?>
        <?php if (!empty($g['has_webhook_secret'])): ?> · Webhook secret saved<?php endif; ?>
      </div>
      <p class="small text-muted mb-3">Get the keys from the client’s Razorpay Dashboard → API Keys. Each tenant stays separate; do not reuse another shop’s keys.</p>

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
          <input type="text" name="key_id" class="form-control font-monospace" value="<?= htmlspecialchars((string)($g['key_id'] ?? '')) ?>" placeholder="rzp_test_... / rzp_live_..." autocomplete="off">
        </div>
        <div class="col-md-6">
          <label class="form-label">Account ID</label>
          <input type="text" name="account_id" class="form-control font-monospace" value="<?= htmlspecialchars((string)($g['account_id'] ?? '')) ?>" placeholder="acc_..." autocomplete="off">
        </div>
        <div class="col-md-6">
          <label class="form-label">Key Secret</label>
          <input type="password" name="key_secret" class="form-control font-monospace" value="" autocomplete="new-password" placeholder="<?= !empty($g['has_key_secret']) ? '•••••••• (leave blank to keep)' : 'Enter key secret from client' ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Webhook Secret</label>
          <input type="password" name="webhook_secret" class="form-control font-monospace" value="" autocomplete="new-password" placeholder="<?= !empty($g['has_webhook_secret']) ? '•••••••• (leave blank to keep)' : 'Optional webhook secret' ?>">
        </div>
        <div class="col-12">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="use_platform_fallback" value="1" id="plat_fb" <?= !empty($g['use_platform_fallback']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="plat_fb">Allow platform Razorpay keys only if this shop is not connected (off = shop must use its own keys)</label>
          </div>
        </div>
      </div>
      <button class="btn btn-primary mt-3" <?= (int)($vendor_id ?? 0) < 1 ? 'disabled' : '' ?>><i class="mdi mdi-content-save-outline me-1"></i>Save payment connect</button>
    </form>
  </div>
</div>
