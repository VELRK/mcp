<?php
$page_title = 'WhatsApp Campaigns';
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    'Campaigns',
];
$this->load->view('admin/partials/page_title', compact('page_title', 'breadcrumb'));
?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <span class="text-muted small">Broadcast approved WhatsApp templates to customer segments or CSV lists and monitor delivery.</span>
  <div class="d-flex gap-2">
    <a href="<?= site_url('admin/whatsapp/templates') ?>" class="btn btn-sm btn-light border">Templates</a>
    <a href="<?= site_url('admin/whatsapp/campaigns/add') ?>" class="btn btn-sm btn-primary"><i class="mdi mdi-plus me-1"></i>New campaign</a>
  </div>
</div>

<?php if (empty($ready)): ?>
<div class="alert alert-warning">Meta Cloud API is not connected. You can prepare campaigns, then send after credentials are set.</div>
<?php endif; ?>

<div class="card sk-table-card">
  <div class="card-header">
    <h5 class="card-title mb-0">Broadcast Campaigns</h5>
    <span class="badge badge-label-secondary"><?= count($campaigns ?? []) ?> total</span>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Campaign</th>
            <th>Template</th>
            <th>Status</th>
            <th>Recipients</th>
            <th>Sent</th>
            <th>Delivered</th>
            <th>Read</th>
            <th>Failed</th>
            <th class="text-end">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($campaigns)): ?>
          <tr><td colspan="9" class="sk-empty-state"><i class="mdi mdi-bullhorn-outline"></i>No campaigns yet. Map customer details on an approved template, then launch a campaign.</td></tr>
          <?php endif; ?>
          <?php foreach (($campaigns ?? []) as $c): ?>
          <tr>
            <td>
              <div class="fw-semibold"><?= htmlspecialchars($c['name']) ?></div>
              <div class="small text-muted"><?= htmlspecialchars($c['created_at']) ?></div>
            </td>
            <td><code><?= htmlspecialchars($c['template_name'] ?? '—') ?></code></td>
            <td>
              <?php
                $st = strtolower((string)$c['status']);
                $cls = $st === 'sent' ? 'badge-label-success' : ($st === 'failed' ? 'badge-label-danger' : ($st === 'sending' ? 'badge-label-primary' : 'badge-label-secondary'));
              ?>
              <span class="badge <?= $cls ?>"><?= htmlspecialchars(ucfirst($c['status'])) ?></span>
            </td>
            <td><?= (int)$c['total'] ?></td>
            <td><?= (int)$c['sent'] ?></td>
            <td class="text-success fw-medium"><?= (int)$c['delivered'] ?></td>
            <td><?= (int)($c['read_count'] ?? 0) ?></td>
            <td class="text-danger"><?= (int)$c['failed'] ?></td>
            <td class="text-end"><a class="btn btn-sm btn-label-primary" href="<?= site_url('admin/whatsapp/campaigns/view/'.$c['id']) ?>">Track</a></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
