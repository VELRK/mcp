<?php
$rows = $rows ?? [];
$page_title = 'Flow Submissions';
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    ['label' => 'Flow Studio', 'url' => site_url('admin/whatsapp/flow-studio')],
    'Submissions',
];
$this->load->view('admin/partials/page_title', compact('page_title', 'breadcrumb'));
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <span class="text-muted small">Completed WhatsApp Flow responses and data-exchange payloads received from customers.</span>
  <a class="btn btn-sm btn-light border" href="<?= site_url('admin/whatsapp/flow-studio') ?>">Back to Flows</a>
</div>
<div class="card sk-table-card">
  <div class="card-header">
    <h5 class="card-title mb-0">Flow Submissions</h5>
    <span class="badge badge-label-secondary"><?= count($rows) ?> entries</span>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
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
          <tr><td colspan="5" class="sk-empty-state"><i class="mdi mdi-inbox-outline"></i>No submissions yet. Data-exchange completions will appear here.</td></tr>
          <?php endif; ?>
          <?php foreach ($rows as $r): ?>
          <tr>
            <td>#<?= (int)$r['id'] ?></td>
            <td class="fw-medium"><?= htmlspecialchars($r['contact_phone'] ?? '') ?></td>
            <td class="small"><code><?= (int)($r['flow_id'] ?? 0) ?></code> · <?= htmlspecialchars($r['meta_flow_id'] ?? '') ?></td>
            <td><span class="badge badge-label-info"><?= htmlspecialchars($r['status'] ?? 'received') ?></span></td>
            <td class="small text-muted"><?= htmlspecialchars($r['created_at'] ?? '') ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
