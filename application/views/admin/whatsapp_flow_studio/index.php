<?php $flows = $flows ?? []; ?>
<link rel="stylesheet" href="<?= base_url('assets/admin/css/whatsapp-cloud.css') ?>">
<style>
.fs-home{--fs-accent:#00a884;--fs-line:#e4e6eb;--fs-muted:#65676b}
.fs-home .fs-hero{display:flex;flex-wrap:wrap;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:16px}
.fs-home .fs-hero h5{margin:0;font-weight:700}
.fs-home .fs-hero p{margin:4px 0 0;color:var(--fs-muted);font-size:.85rem;max-width:520px}
.fs-home .fs-actions{display:flex;flex-wrap:wrap;gap:8px}
.fs-home .fs-card{background:#fff;border:1px solid var(--fs-line);border-radius:14px;overflow:hidden}
.fs-home .fs-tip{background:#f7faf9;border:1px solid #d7eee6;border-radius:12px;padding:12px 14px;font-size:.85rem;margin-bottom:14px;color:#0f5132}
.fs-home table th{font-size:.72rem;text-transform:uppercase;letter-spacing:.04em;color:var(--fs-muted);font-weight:700;background:#fafbfc}
.fs-home .fs-name{font-weight:700;color:#111}
.fs-home .fs-sub{font-size:.75rem;color:var(--fs-muted)}
.fs-home .badge-pub{background:#d1fae5;color:#065f46}
.fs-home .badge-draft{background:#eef0f2;color:#4b5563}
.fs-home .badge-bad{background:#fee2e2;color:#991b1b}
.fs-home .btn-new{background:var(--fs-accent);border-color:var(--fs-accent);color:#fff}
.fs-home .btn-new:hover{background:#008069;border-color:#008069;color:#fff}
.fs-home .empty{padding:48px 20px;text-align:center;color:var(--fs-muted)}
.fs-home .empty i{font-size:2rem;color:var(--fs-accent);display:block;margin-bottom:8px}
</style>

<div class="fs-home">
  <div class="fs-hero">
    <div>
      <h5 class="sk-page-title"><i class="bi bi-diagram-3 me-2" style="color:var(--fs-accent)"></i>WhatsApp Flow Studio</h5>
      <p>Build Flows the Meta way — screens, content blocks, and a phone preview. No JSON editing required.</p>
    </div>
    <div class="fs-actions">
      <form method="post" action="<?= site_url('admin/whatsapp/flow-studio/seed-seo-report') ?>" class="d-inline">
        <button type="submit" class="btn btn-sm btn-outline-primary">Weekly SEO Report</button>
      </form>
      <a href="<?= site_url('admin/whatsapp/flow-campaigns') ?>" class="btn btn-sm btn-outline-primary">Flow campaigns</a>
      <a href="<?= site_url('admin/whatsapp/flow-studio/send-seo-report') ?>" class="btn btn-sm btn-outline-primary">Send one</a>
      <a href="<?= site_url('admin/whatsapp/flow-studio/sync') ?>" class="btn btn-sm btn-outline-secondary">Sync Meta</a>
      <a href="<?= site_url('admin/whatsapp/flow-studio/submissions') ?>" class="btn btn-sm btn-outline-secondary">Submissions</a>
      <a href="<?= site_url('admin/whatsapp/flow-studio/create') ?>" class="btn btn-sm btn-new"><i class="bi bi-plus-lg me-1"></i>New Flow</a>
    </div>
  </div>

  <div class="fs-tip">
    <strong>How to build:</strong> Open a Flow → pick a screen → click content on the left → edit on the right → Save → Publish.
    Weekly SEO Report Flow shows details inside WhatsApp (SUMMARY → DETAILS). PDF page is optional and has Back.
  </div>

  <?php if ($this->session->flashdata('success')): ?>
    <div class="alert alert-success"><?= htmlspecialchars($this->session->flashdata('success')) ?></div>
  <?php endif; ?>
  <?php if ($this->session->flashdata('error')): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($this->session->flashdata('error')) ?></div>
  <?php endif; ?>

  <?php if (empty($ready)): ?>
    <div class="alert alert-warning">Connect an active WhatsApp number for this shop before publishing. You can still draft Flows locally.</div>
  <?php endif; ?>

  <div class="fs-card">
    <div class="table-responsive">
      <table class="table table-hover mb-0 align-middle">
        <thead>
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
            <td colspan="5">
              <div class="empty">
                <i class="bi bi-phone"></i>
                No Flows yet. Create a draft or sync existing ones from Meta.
                <div class="mt-3">
                  <a href="<?= site_url('admin/whatsapp/flow-studio/create') ?>" class="btn btn-sm btn-new">Create your first Flow</a>
                </div>
              </div>
            </td>
          </tr>
          <?php endif; ?>
          <?php foreach ($flows as $f): ?>
          <?php
            $st = strtoupper((string)($f['meta_status'] ?? 'DRAFT'));
            $badge = $st === 'PUBLISHED' ? 'badge-pub' : ($st === 'DEPRECATED' || $st === 'BLOCKED' ? 'badge-bad' : 'badge-draft');
          ?>
          <tr>
            <td class="ps-3">
              <a class="fs-name text-decoration-none" href="<?= site_url('admin/whatsapp/flow-studio/edit/'.$f['id']) ?>"><?= htmlspecialchars($f['name']) ?></a>
              <div class="fs-sub">JSON v<?= htmlspecialchars($f['flow_json_version'] ?? '7.0') ?></div>
            </td>
            <td class="font-monospace small"><?= htmlspecialchars($f['meta_flow_id'] ?: '—') ?></td>
            <td><span class="badge rounded-pill <?= $badge ?>"><?= htmlspecialchars($f['meta_status'] ?? 'DRAFT') ?></span></td>
            <td class="small text-muted"><?= htmlspecialchars($f['updated_at'] ?? '') ?></td>
            <td class="pe-3 text-end text-nowrap">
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
</div>
