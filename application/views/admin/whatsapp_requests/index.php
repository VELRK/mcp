<?php
$accounts = $accounts ?? [];
$requests = $requests ?? [];
$cfg = $cfg ?? [];
$vendorId = (int)($vendor_id ?? 0);
$active = array_values(array_filter($accounts, static function ($a) {
    return ($a['status'] ?? '') === 'active';
}));
$inactive = array_values(array_filter($accounts, static function ($a) {
    return ($a['status'] ?? '') !== 'active';
}));
$pendingReqs = array_values(array_filter($requests, static function ($r) {
    return ($r['status'] ?? '') === 'pending';
}));
$page_title = 'Connect WhatsApp';
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    'Connect Number',
];
$this->load->view('admin/partials/page_title', compact('page_title', 'breadcrumb'));
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div class="small text-muted">
    Request a WhatsApp number → marketplace admin connects it with Embed Login → then create templates for your store.
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="<?= site_url('admin/whatsapp/templates?vendor_id='.$vendorId) ?>" class="btn btn-sm btn-label-primary">Templates</a>
    <a href="<?= site_url('admin/whatsapp') ?>" class="btn btn-sm btn-light border">Inbox</a>
  </div>
</div>

<div class="card sk-table-card mb-3">
  <div class="card-header"><h5 class="card-title mb-0">Request a WhatsApp Number</h5></div>
  <div class="card-body">
    <p class="small text-muted mb-3">
      Submit the display phone you want connected. The <strong>master admin</strong> will run Facebook Embed Login
      for your store and save Phone Number ID, WABA, and token under vendor #<?= (int)$vendorId ?>.
    </p>
    <form method="post" action="<?= site_url('admin/whatsapp_requests/submit') ?>" class="row g-2 align-items-end">
      <div class="col-md-4">
        <label class="form-label small">Display phone</label>
        <input name="display_phone" class="form-control form-control-sm" placeholder="e.g. +60 12 345 6789" required>
      </div>
      <div class="col-md-5">
        <label class="form-label small">Note for admin</label>
        <input name="note" class="form-control form-control-sm" placeholder="Business name / why you need this number">
      </div>
      <div class="col-md-3">
        <button class="btn btn-primary btn-sm w-100" type="submit">
          <i class="bi bi-send me-1"></i> Submit to admin
        </button>
      </div>
    </form>
  </div>
</div>

<?php if (!empty($requests)): ?>
<div class="card sk-table-card mb-3">
  <div class="card-header">
    <h5 class="card-title mb-0">Your Requests</h5>
    <?php if (count($pendingReqs)): ?>
      <span class="badge badge-label-warning"><?= count($pendingReqs) ?> pending</span>
    <?php endif; ?>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Phone</th>
            <th>Note</th>
            <th>Status</th>
            <th>Submitted</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($requests as $r): ?>
            <tr>
              <td class="font-monospace small"><?= htmlspecialchars($r['display_phone'] ?: $r['phone_number_id'] ?: '—') ?></td>
              <td class="small"><?= htmlspecialchars($r['note'] ?? '') ?></td>
              <td>
                <?php
                  $st = (string)($r['status'] ?? '');
                  $cls = $st === 'approved' ? 'badge-label-success' : ($st === 'rejected' ? 'badge-label-danger' : 'badge-label-warning');
                ?>
                <span class="badge <?= $cls ?>"><?= htmlspecialchars($st ?: 'pending') ?></span>
              </td>
              <td class="small text-muted"><?= htmlspecialchars($r['created_at'] ?? '') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="card sk-table-card mb-3">
  <div class="card-header">
    <h5 class="card-title mb-0">Connected Numbers</h5>
    <div class="d-flex gap-1">
      <span class="badge badge-label-success"><?= count($active) ?> active</span>
      <?php if (count($inactive)): ?><span class="badge badge-label-secondary"><?= count($inactive) ?> inactive</span><?php endif; ?>
    </div>
  </div>
  <div class="card-body p-0">
    <?php if (empty($accounts)): ?>
      <div class="sk-empty-state"><i class="mdi mdi-whatsapp"></i>No numbers yet. Submit a request above — after the admin completes Embed Login, your Phone ID and token appear here and you can create templates.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Display</th>
              <th>Phone Number ID</th>
              <th>WABA ID</th>
              <th>Status</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($accounts as $a): ?>
              <?php $isInactive = (($a['status'] ?? '') !== 'active'); ?>
              <tr>
                <td>
                  <strong><?= htmlspecialchars($a['display_phone'] ?: 'WhatsApp') ?></strong>
                  <?php if (!empty($a['is_default']) && !$isInactive): ?>
                    <span class="badge bg-success ms-1">Default</span>
                  <?php endif; ?>
                </td>
                <td class="font-monospace small"><?= htmlspecialchars($a['phone_number_id'] ?? '') ?></td>
                <td class="font-monospace small"><?= htmlspecialchars($a['waba_id'] ?: '—') ?></td>
                <td>
                  <?php if ($isInactive): ?>
                    <span class="badge bg-secondary">Inactive</span>
                  <?php else: ?>
                    <span class="badge bg-success">Active</span>
                  <?php endif; ?>
                </td>
                <td class="text-end text-nowrap">
                  <?php if (!$isInactive): ?>
                    <a href="<?= site_url('admin/whatsapp/templates?vendor_id='.$vendorId) ?>" class="btn btn-sm btn-primary">Templates</a>
                    <?php if (empty($a['is_default'])): ?>
                      <form method="post" action="<?= site_url('admin/whatsapp_requests/vendor_set_default') ?>" class="d-inline">
                        <input type="hidden" name="wa_account_id" value="<?= (int)$a['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-success">Set default</button>
                      </form>
                    <?php endif; ?>
                    <form method="post" action="<?= site_url('admin/whatsapp_requests/vendor_set_status') ?>" class="d-inline">
                      <input type="hidden" name="wa_account_id" value="<?= (int)$a['id'] ?>">
                      <input type="hidden" name="status" value="inactive">
                      <button type="submit" class="btn btn-sm btn-outline-secondary" onclick="return confirm('Mark this number inactive?');">Inactive</button>
                    </form>
                  <?php else: ?>
                    <span class="small text-muted">Ask admin to reconnect via Embed Login</span>
                    <form method="post" action="<?= site_url('admin/whatsapp_requests/vendor_set_status') ?>" class="d-inline">
                      <input type="hidden" name="wa_account_id" value="<?= (int)$a['id'] ?>">
                      <input type="hidden" name="status" value="active">
                      <button type="submit" class="btn btn-sm btn-outline-success">Mark active</button>
                    </form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
