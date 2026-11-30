<?php $flows = $flows ?? []; ?>
<div class="sk-page-header d-flex flex-wrap align-items-center justify-content-between gap-2">
  <div>
    <h5 class="sk-page-title mb-0"><i class="bi bi-diagram-3 me-2 text-success"></i>WhatsApp Flow Studio</h5>
    <div class="small text-muted">
      Build Meta WhatsApp Flows (JSON v7.0). Publish only after validation — Meta status is source of truth.
      <?php if (!empty($vendor_id)): ?> · Vendor #<?= (int)$vendor_id ?><?php endif; ?>
    </div>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="<?= site_url('admin/whatsapp/flow-studio/sync') ?>" class="btn btn-sm btn-outline-secondary">Sync from Meta</a>
    <a href="<?= site_url('admin/whatsapp/flow-studio/submissions') ?>" class="btn btn-sm btn-outline-secondary">Submissions</a>
    <a href="<?= site_url('admin/whatsapp/flow-studio/create') ?>" class="btn btn-sm btn-success">New Flow</a>
  </div>
</div>

<?php if ($this->session->flashdata('success')): ?>
  <div class="alert alert-success"><?= htmlspecialchars($this->session->flashdata('success')) ?></div>
<?php endif; ?>
<?php if ($this->session->flashdata('error')): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($this->session->flashdata('error')) ?></div>
<?php endif; ?>

<?php if (empty($ready)): ?>
<div class="alert alert-warning">Connect an active WhatsApp number for this shop before publishing Flows to Meta. You can still draft locally.</div>
<?php endif; ?>

<div class="card sk-table-card shadow-sm">
  <div class="card-body p-0">
    <table class="table table-hover mb-0">
      <thead>
        <tr>
          <th>Name</th>
          <th>Meta ID</th>
          <th>Status</th>
          <th>Updated</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($flows)): ?>
        <tr><td colspan="5" class="text-muted p-4">No Flows yet. Create a draft or Sync from Meta to import existing ones.</td></tr>
        <?php endif; ?>
        <?php foreach ($flows as $f): ?>
        <tr>
          <td>
            <strong><?= htmlspecialchars($f['name']) ?></strong>
            <div class="small text-muted">v<?= htmlspecialchars($f['flow_json_version'] ?? '7.0') ?></div>
          </td>
          <td class="font-monospace small"><?= htmlspecialchars($f['meta_flow_id'] ?: '—') ?></td>
          <td>
            <?php
              $st = strtoupper((string)($f['meta_status'] ?? 'DRAFT'));
              $cls = $st === 'PUBLISHED' ? 'bg-success' : ($st === 'DEPRECATED' || $st === 'BLOCKED' ? 'bg-danger' : 'bg-secondary');
            ?>
            <span class="badge <?= $cls ?>"><?= htmlspecialchars($f['meta_status'] ?? 'DRAFT') ?></span>
          </td>
          <td class="small"><?= htmlspecialchars($f['updated_at'] ?? '') ?></td>
          <td class="text-nowrap">
            <a class="btn btn-sm btn-outline-dark" href="<?= site_url('admin/whatsapp/flow-studio/edit/'.$f['id']) ?>">Edit</a>
            <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('admin/whatsapp/flow-studio/clone/'.$f['id']) ?>">Clone</a>
            <a class="btn btn-sm btn-outline-danger" href="<?= site_url('admin/whatsapp/flow-studio/delete/'.$f['id']) ?>" onclick="return confirm('Delete local draft only?')">Delete</a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
