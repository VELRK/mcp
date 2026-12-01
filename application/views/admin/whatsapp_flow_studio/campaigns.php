<link rel="stylesheet" href="<?= base_url('assets/admin/css/whatsapp-cloud.css') ?>">
<div class="sk-page-header d-flex flex-wrap align-items-center justify-content-between gap-2">
  <h5 class="sk-page-title mb-0"><i class="bi bi-diagram-3 me-2 text-success"></i>Flow campaigns</h5>
  <div class="d-flex gap-2">
    <a href="<?= site_url('admin/whatsapp/flow-studio') ?>" class="btn btn-sm btn-outline-secondary">Flow Studio</a>
    <a href="<?= site_url('admin/whatsapp/flow-campaigns/add') ?>" class="btn btn-sm btn-success">New Flow campaign</a>
  </div>
</div>

<?php if ($this->session->flashdata('success')): ?>
  <div class="alert alert-success"><?= htmlspecialchars($this->session->flashdata('success')) ?></div>
<?php endif; ?>
<?php if ($this->session->flashdata('error')): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($this->session->flashdata('error')) ?></div>
<?php endif; ?>
<?php if (empty($ready)): ?>
<div class="alert alert-warning">Meta Cloud API is not connected. You can prepare campaigns, then send after credentials are set.</div>
<?php endif; ?>

<div class="card sk-table-card shadow-sm">
  <div class="card-body p-0">
    <table class="table table-hover mb-0">
      <thead>
        <tr>
          <th>Campaign</th>
          <th>Flow</th>
          <th>Status</th>
          <th>Recipients</th>
          <th>Sent</th>
          <th>Failed</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($campaigns)): ?>
        <tr><td colspan="7" class="text-muted p-4">No Flow campaigns yet. Pick a published Flow, map customer fields automatically, and send.</td></tr>
        <?php endif; ?>
        <?php foreach (($campaigns ?? []) as $c): ?>
        <tr>
          <td>
            <strong><?= htmlspecialchars($c['name']) ?></strong>
            <div class="small text-muted"><?= htmlspecialchars($c['created_at'] ?? '') ?></div>
          </td>
          <td><?= htmlspecialchars($c['flow_name'] ?? '—') ?></td>
          <td>
            <?php
              $st = strtolower((string)$c['status']);
              $cls = $st === 'sent' ? 'bg-success' : ($st === 'failed' ? 'bg-danger' : ($st === 'sending' ? 'bg-primary' : 'bg-secondary'));
            ?>
            <span class="badge <?= $cls ?>"><?= htmlspecialchars($c['status']) ?></span>
          </td>
          <td><?= (int)$c['total'] ?></td>
          <td><?= (int)$c['sent'] ?></td>
          <td><?= (int)$c['failed'] ?></td>
          <td><a class="btn btn-sm btn-outline-dark" href="<?= site_url('admin/whatsapp/flow-campaigns/view/'.$c['id']) ?>">Track</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
