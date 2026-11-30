<?php $rows = $rows ?? []; ?>
<div class="sk-page-header d-flex flex-wrap align-items-center justify-content-between gap-2">
  <h5 class="sk-page-title mb-0">Flow submissions</h5>
  <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('admin/whatsapp/flow-studio') ?>">Back to Flows</a>
</div>
<div class="card sk-table-card shadow-sm">
  <div class="card-body p-0">
    <table class="table table-hover mb-0">
      <thead>
        <tr>
          <th>ID</th>
          <th>Phone</th>
          <th>Flow</th>
          <th>Status</th>
          <th>When</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
        <tr><td colspan="5" class="text-muted p-4">No submissions yet. Data-exchange completions will appear here.</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= (int)$r['id'] ?></td>
          <td><?= htmlspecialchars($r['contact_phone'] ?? '') ?></td>
          <td class="small"><?= (int)($r['flow_id'] ?? 0) ?> · <?= htmlspecialchars($r['meta_flow_id'] ?? '') ?></td>
          <td><?= htmlspecialchars($r['status'] ?? '') ?></td>
          <td class="small"><?= htmlspecialchars($r['created_at'] ?? '') ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
