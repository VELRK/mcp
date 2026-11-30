<div class="sk-page-header d-flex flex-wrap align-items-center justify-content-between gap-2">
  <div>
    <h5 class="sk-page-title mb-0"><i class="bi bi-file-earmark-text me-2 text-success"></i>WhatsApp Templates</h5>
    <?php if (!empty($cfg['phone_number_id']) || !empty($vendor_id)): ?>
      <div class="small text-muted">
        <?php if (!empty($vendor_id)): ?>Vendor #<?= (int)$vendor_id ?> · <?php endif; ?>
        Phone ID: <code><?= htmlspecialchars((string)($cfg['phone_number_id'] ?? '—')) ?></code>
        · WABA: <code><?= htmlspecialchars((string)($cfg['waba_id'] ?? '—')) ?></code>
        <?php if (!empty($meta_sync['ok'])): ?>
          · <span class="text-success">Status loaded from Meta (<?= (int)$meta_sync['count'] ?>)</span>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a href="<?= site_url('admin/whatsapp_requests/pending') ?>" class="btn btn-sm btn-outline-secondary">WA Numbers</a>
    <a href="<?= site_url('shopkart/whatsapp') ?>" class="btn btn-sm btn-outline-secondary">Inbox</a>
    <a href="<?= site_url('shopkart/whatsapp/campaigns') ?>" class="btn btn-sm btn-outline-success">Campaigns</a>
    <a href="<?= site_url('shopkart/whatsapp/templates') ?><?= !empty($vendor_id) ? '?vendor_id='.(int)$vendor_id : '' ?>" class="btn btn-sm btn-outline-success">Refresh status</a>
    <a href="<?= site_url('shopkart/whatsapp/templates/seed-seo-report') ?><?= !empty($vendor_id) ? '?vendor_id='.(int)$vendor_id : '' ?>" class="btn btn-sm btn-outline-primary">Weekly SEO report (PDF)</a>
    <a href="<?= site_url('shopkart/whatsapp/templates/add') ?><?= !empty($vendor_id) ? '?vendor_id='.(int)$vendor_id : '' ?>" class="btn btn-sm btn-success">New template</a>
  </div>
</div>
<div class="alert alert-light border small mb-3">
  <strong>Dynamic PDF reports:</strong> create <em>Weekly SEO report (PDF)</em>, wait for Meta <code>APPROVED</code>,
  then Campaign → audience <strong>CSV</strong> with columns
  <code>phone,client_name,start_date,end_date,pdf_url,custom_1</code>
  (each client gets their own PDF, e.g. <code>ABC_Weekly_SEO_Report.pdf</code>).
</div>

<?php if (empty($ready)): ?>
<div class="alert alert-warning">
  <?= htmlspecialchars(function_exists('sk_wa_cloud_not_ready_reason')
      ? sk_wa_cloud_not_ready_reason(null, !empty($vendor_id) ? (int)$vendor_id : null)
      : 'Meta Cloud API is not connected.') ?>
  You can still save text, image, video, and PDF templates. They are submitted to Meta for approval once this shop is connected.
</div>
<?php elseif (!empty($meta_sync['error'])): ?>
<div class="alert alert-warning">
  Could not refresh from Meta: <?= htmlspecialchars($meta_sync['error']) ?>
  The list below is the last saved copy in the database.
</div>
<?php endif; ?>

<div class="card sk-table-card shadow-sm">
  <div class="card-body p-0">
    <table class="table table-hover mb-0">
      <thead>
        <tr>
          <th>Name</th>
          <th>Type</th>
          <th>Language</th>
          <th>Category</th>
          <th>Status</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($templates)): ?>
        <tr><td colspan="6" class="text-muted p-4">No templates yet. Create text / image / video / PDF templates, then wait for Meta APPROVED before campaigns.</td></tr>
        <?php endif; ?>
        <?php foreach ($templates as $t): ?>
        <tr>
          <td>
            <strong><?= htmlspecialchars($t['name']) ?></strong>
            <?php if (!empty($t['body_text'])): ?>
              <div class="small text-muted"><?= htmlspecialchars(mb_substr($t['body_text'], 0, 80)) ?></div>
            <?php endif; ?>
            <?php
              $vmap = function_exists('sk_wa_cloud_decode_variable_map') ? sk_wa_cloud_decode_variable_map($t['variable_map'] ?? '') : [];
              if ($vmap):
            ?>
              <div class="small text-success mt-1"><?= count($vmap) ?> customer field<?= count($vmap) === 1 ? '' : 's' ?> mapped</div>
            <?php endif; ?>
          </td>
          <td><span class="badge bg-light text-dark text-uppercase"><?= htmlspecialchars($t['kind']) ?></span></td>
          <td><?= htmlspecialchars($t['language']) ?></td>
          <td><?= htmlspecialchars($t['category']) ?></td>
          <td>
            <?php
              $st = strtoupper((string)$t['status']);
              $cls = $st === 'APPROVED' ? 'bg-success' : ($st === 'REJECTED' || $st === 'FAILED' ? 'bg-danger' : 'bg-secondary');
            ?>
            <span class="badge <?= $cls ?>"><?= htmlspecialchars($t['status']) ?></span>
          </td>
          <td class="text-nowrap">
            <a class="btn btn-sm btn-outline-dark" href="<?= site_url('shopkart/whatsapp/templates/edit/'.$t['id']) ?><?= !empty($vendor_id) ? '?vendor_id='.(int)$vendor_id : '' ?>">Edit</a>
            <?php if ($st === 'APPROVED'): ?>
            <a class="btn btn-sm btn-outline-primary" href="<?= site_url('shopkart/whatsapp/campaigns/add?template_id='.$t['id']) ?><?= !empty($vendor_id) ? '&vendor_id='.(int)$vendor_id : '' ?>">Campaign</a>
            <?php else: ?>
            <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('shopkart/whatsapp/templates/push/'.$t['id']) ?><?= !empty($vendor_id) ? '?vendor_id='.(int)$vendor_id : '' ?>">Resubmit Meta</a>
            <?php endif; ?>
            <a class="btn btn-sm btn-outline-danger" href="<?= site_url('shopkart/whatsapp/templates/delete/'.$t['id']) ?><?= !empty($vendor_id) ? '?vendor_id='.(int)$vendor_id : '' ?>" onclick="return confirm('Delete this template?')">Delete</a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
