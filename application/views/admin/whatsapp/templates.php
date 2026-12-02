<?php
$page_title = 'WhatsApp Templates';
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    'Templates',
];
$this->load->view('admin/partials/page_title', compact('page_title', 'breadcrumb'));
$vq = !empty($vendor_id) ? '?vendor_id='.(int)$vendor_id : '';
?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div>
    <?php if (!empty($cfg['phone_number_id']) || !empty($vendor_id)): ?>
      <div class="small text-muted">
        <?php if (!empty($vendor_id)): ?>Vendor #<?= (int)$vendor_id ?> · <?php endif; ?>
        Phone ID: <code><?= htmlspecialchars((string)($cfg['phone_number_id'] ?? '—')) ?></code>
        · WABA: <code><?= htmlspecialchars((string)($cfg['waba_id'] ?? '—')) ?></code>
        <?php if (!empty($meta_sync['ok'])): ?>
          · <span class="text-success fw-medium">Status synced from Meta (<?= (int)$meta_sync['count'] ?>)</span>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <span class="text-muted small">Manage Meta-approved message templates for broadcasts and automations.</span>
    <?php endif; ?>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a href="<?= site_url('admin/whatsapp_requests/pending') ?>" class="btn btn-sm btn-light border">WA Numbers</a>
    <a href="<?= site_url('admin/whatsapp') ?>" class="btn btn-sm btn-light border">Inbox</a>
    <a href="<?= site_url('admin/whatsapp/campaigns') ?>" class="btn btn-sm btn-label-primary">Campaigns</a>
    <a href="<?= site_url('admin/whatsapp/templates' . $vq) ?>" class="btn btn-sm btn-outline-success"><i class="mdi mdi-refresh me-1"></i>Refresh status</a>
    <a href="<?= site_url('admin/whatsapp/templates/seed-seo-report' . $vq) ?>" class="btn btn-sm btn-outline-primary">Weekly SEO report (PDF)</a>
    <a href="<?= site_url('admin/whatsapp/templates/add' . $vq) ?>" class="btn btn-sm btn-primary"><i class="mdi mdi-plus me-1"></i>New template</a>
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

<div class="card sk-table-card">
  <div class="card-header">
    <h5 class="card-title mb-0">Message Templates</h5>
    <span class="badge badge-label-secondary"><?= count($templates ?? []) ?> templates</span>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Name</th>
            <th>Type</th>
            <th>Language</th>
            <th>Category</th>
            <th>Status</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($templates)): ?>
          <tr><td colspan="6" class="sk-empty-state"><i class="mdi mdi-file-document-outline"></i>No templates yet. Create text, image, video, or PDF templates, then wait for Meta APPROVED before launching campaigns.</td></tr>
          <?php endif; ?>
          <?php foreach ($templates as $t): ?>
          <tr>
            <td>
              <div class="fw-semibold"><?= htmlspecialchars($t['name']) ?></div>
              <?php if (!empty($t['body_text'])): ?>
                <div class="small text-muted text-truncate" style="max-width:380px;"><?= htmlspecialchars(mb_substr($t['body_text'], 0, 100)) ?></div>
              <?php endif; ?>
              <?php
                $vmap = function_exists('sk_wa_cloud_decode_variable_map') ? sk_wa_cloud_decode_variable_map($t['variable_map'] ?? '') : [];
                if ($vmap):
              ?>
                <div class="small text-success mt-1"><?= count($vmap) ?> customer field<?= count($vmap) === 1 ? '' : 's' ?> mapped</div>
              <?php endif; ?>
            </td>
            <td><span class="badge badge-label-info text-uppercase"><?= htmlspecialchars($t['kind']) ?></span></td>
            <td><code><?= htmlspecialchars($t['language']) ?></code></td>
            <td class="small"><?= htmlspecialchars($t['category']) ?></td>
            <td>
              <?php
                $st = strtoupper((string)$t['status']);
                $cls = $st === 'APPROVED' ? 'badge-label-success' : ($st === 'REJECTED' || $st === 'FAILED' ? 'badge-label-danger' : 'badge-label-warning');
              ?>
              <span class="badge <?= $cls ?>"><?= htmlspecialchars($t['status']) ?></span>
            </td>
            <td class="text-end text-nowrap">
              <div class="sk-actions">
                <a class="btn btn-sm btn-label-primary" href="<?= site_url('admin/whatsapp/templates/edit/'.$t['id'].$vq) ?>">Edit</a>
                <?php if ($st === 'APPROVED'): ?>
                <a class="btn btn-sm btn-label-success" href="<?= site_url('admin/whatsapp/campaigns/add?template_id='.$t['id'].(!empty($vendor_id) ? '&vendor_id='.(int)$vendor_id : '')) ?>">Campaign</a>
                <?php else: ?>
                <a class="btn btn-sm btn-light border" href="<?= site_url('admin/whatsapp/templates/push/'.$t['id'].$vq) ?>">Resubmit Meta</a>
                <?php endif; ?>
                <a class="btn btn-sm btn-label-danger" href="<?= site_url('admin/whatsapp/templates/delete/'.$t['id'].$vq) ?>" onclick="return confirm('Delete this template?')">Delete</a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
