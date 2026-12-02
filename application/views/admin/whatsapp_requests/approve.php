<?php
$req = $request ?? null;
if (!$req) { show_404(); }
$page_title = 'Approve WhatsApp Request #' . (int)$req['id'];
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    ['label' => 'Vendor Numbers', 'url' => site_url('admin/whatsapp_requests/pending')],
    'Approve #' . (int)$req['id'],
];
$this->load->view('admin/partials/page_title', compact('page_title', 'breadcrumb'));
?>
<div class="d-flex align-items-center justify-content-between mb-3">
  <span class="small text-muted">Vendor ID: <strong>#<?= (int)$req['vendor_id'] ?></strong></span>
  <a href="<?= site_url('admin/whatsapp_requests/pending') ?>" class="btn btn-sm btn-light border">Back to requests</a>
</div>

<div class="card sk-table-card">
  <div class="card-header"><h5 class="card-title mb-0">WhatsApp Cloud Connection Details</h5></div>
  <div class="card-body">
    <form method="post" action="<?= site_url('admin/whatsapp_requests/approve/'.$req['id']) ?>">
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Phone Number ID</label>
          <input name="phone_number_id" class="form-control font-monospace" value="<?= htmlspecialchars($req['phone_number_id'] ?? '') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Display Phone</label>
          <input name="display_phone" class="form-control" value="<?= htmlspecialchars($req['display_phone'] ?? '') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">WABA ID</label>
          <input name="waba_id" class="form-control font-monospace" value="<?= htmlspecialchars($req['waba_id'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Business ID</label>
          <input name="business_id" class="form-control font-monospace" value="<?= htmlspecialchars($req['business_id'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">App ID (optional)</label>
          <input name="app_id" class="form-control font-monospace">
        </div>
        <div class="col-md-6">
          <label class="form-label">Access Token</label>
          <input name="access_token" class="form-control font-monospace">
        </div>
        <div class="col-md-6">
          <label class="form-label">Refresh Token</label>
          <input name="refresh_token" class="form-control font-monospace">
        </div>
        <div class="col-12">
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_default" id="isDefault">
            <label class="form-check-label" for="isDefault">Set as default for vendor</label>
          </div>
        </div>
        <div class="col-12 text-end">
          <button class="btn btn-primary"><i class="mdi mdi-check me-1"></i>Save and connect</button>
        </div>
      </div>
    </form>
  </div>
</div>
