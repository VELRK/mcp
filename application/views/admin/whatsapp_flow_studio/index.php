<?php
$flows = $flows ?? [];
$page_title = 'WhatsApp Flow Studio';
$page_subtitle = 'Build interactive WhatsApp Flows the Meta way — screens, content blocks, and live phone preview without editing raw JSON.';
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    'Flow Studio',
];
$page_actions = '<form method="post" action="' . site_url('admin/whatsapp/flow-studio/seed-seo-report') . '" class="d-inline"><button type="submit" class="btn btn-sm btn-outline-primary">Weekly SEO Report</button></form>'
    . '<a href="' . site_url('admin/whatsapp/flow-campaigns') . '" class="btn btn-sm btn-label-primary">Flow campaigns</a>'
    . '<a href="' . site_url('admin/whatsapp/flow-studio/send-seo-report') . '" class="btn btn-sm btn-light">Send one</a>'
    . '<a href="' . site_url('admin/whatsapp/flow-studio/sync') . '" class="btn btn-sm btn-light"><i class="mdi mdi-sync me-1"></i>Sync Meta</a>'
    . '<a href="' . site_url('admin/whatsapp/flow-studio/submissions') . '" class="btn btn-sm btn-light">Submissions</a>'
    . '<a href="' . site_url('admin/whatsapp/flow-studio/create') . '" class="btn btn-sm btn-primary"><i class="mdi mdi-plus me-1"></i>New Flow</a>';
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>
<link rel="stylesheet" href="<?= base_url('assets/admin/css/whatsapp-cloud.css?v=' . (@filemtime(FCPATH . 'assets/admin/css/whatsapp-cloud.css') ?: '20261211')) ?>">
<style>
.fs-home{--fs-accent:#059669;--fs-line:var(--bs-border-color,#e2e8f0);--fs-muted:var(--bs-secondary-color,#64748b)}
.fs-home .fs-tip{background:rgba(var(--bs-primary-rgb),.08);border:1px solid rgba(var(--bs-primary-rgb),.22);border-radius:12px;padding:12px 14px;font-size:.85rem;margin-bottom:14px;color:var(--bs-primary-text-emphasis)}
</style>

<div class="fs-home">

  <div class="fs-tip">
    <strong>How to build:</strong> Open a Flow → pick a screen → click content on the left → edit on the right → Save → Publish.
    Weekly SEO Report Flow shows details inside WhatsApp (SUMMARY → DETAILS). PDF page is optional and has Back.
  </div>

  <?php if (empty($ready)): ?>
    <div class="alert alert-warning">Connect an active WhatsApp number for this shop before publishing. You can still draft Flows locally.</div>
  <?php endif; ?>

  <div class="card sk-table-card">
    <div class="card-header">
      <h5 class="card-title mb-0">Interactive Flows</h5>
      <span class="badge badge-label-secondary"><?= count($flows) ?> flows</span>
    </div>
    <div class="table-responsive">
      <table class="table table-hover mb-0 align-middle">
        <thead class="table-light">
          <tr>
            <th class="ps-3">Flow</th>
            <th>Meta ID</th>
            <th>Status</th>
            <th>Updated</th>
            <th class="pe-3 text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($flows)): ?>
          <tr>
            <td colspan="5" class="sk-empty-state">
              <i class="mdi mdi-cellphone-message"></i>
              No Flows yet. Create a draft or sync existing ones from Meta.
              <div class="mt-3">
                <a href="<?= site_url('admin/whatsapp/flow-studio/create') ?>" class="btn btn-sm btn-primary">Create your first Flow</a>
              </div>
            </td>
          </tr>
          <?php endif; ?>
          <?php foreach ($flows as $f): ?>
          <?php
            $st = strtoupper((string)($f['meta_status'] ?? 'DRAFT'));
            $badge = $st === 'PUBLISHED' ? 'badge-label-success' : ($st === 'DEPRECATED' || $st === 'BLOCKED' ? 'badge-label-danger' : 'badge-label-secondary');
          ?>
          <tr>
            <td class="ps-3">
              <a class="fw-semibold text-body text-decoration-none" href="<?= site_url('admin/whatsapp/flow-studio/edit/'.$f['id']) ?>"><?= htmlspecialchars($f['name']) ?></a>
              <div class="small text-muted">JSON v<?= htmlspecialchars($f['flow_json_version'] ?? '7.0') ?></div>
            </td>
            <td class="font-monospace small"><?= htmlspecialchars($f['meta_flow_id'] ?: '—') ?></td>
            <td><span class="badge <?= $badge ?>"><?= htmlspecialchars($f['meta_status'] ?? 'DRAFT') ?></span></td>
            <td class="small text-muted"><?= htmlspecialchars($f['updated_at'] ?? '') ?></td>
            <td class="pe-3 text-end text-nowrap">
              <div class="sk-actions">
                <a class="btn btn-sm btn-label-primary" href="<?= site_url('admin/whatsapp/flow-studio/edit/'.$f['id']) ?>">Edit</a>
                <a class="btn btn-sm btn-light border" href="<?= site_url('admin/whatsapp/flow-studio/clone/'.$f['id']) ?>">Clone</a>
                <a class="btn btn-sm btn-label-danger" href="<?= site_url('admin/whatsapp/flow-studio/delete/'.$f['id']) ?>" onclick="return confirm('Delete local draft only?')">Delete</a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
