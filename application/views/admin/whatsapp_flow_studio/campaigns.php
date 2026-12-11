<?php
$page_title = 'Flow Campaigns';
$page_subtitle = 'Send published interactive WhatsApp Flows in batches with auto-bound customer variables.';
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    ['label' => 'Flow Studio', 'url' => site_url('admin/whatsapp/flow-studio')],
    'Flow Campaigns',
];
$page_actions = '<a href="' . site_url('admin/whatsapp/flow-studio') . '" class="btn btn-sm btn-light"><i class="mdi mdi-sitemap-outline me-1"></i>Flow Studio</a>'
    . '<a href="' . site_url('admin/whatsapp/flow-campaigns/add') . '" class="btn btn-sm btn-primary"><i class="mdi mdi-plus me-1"></i>New Flow campaign</a>';
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>
<link rel="stylesheet" href="<?= base_url('assets/admin/css/whatsapp-cloud.css?v=' . (@filemtime(FCPATH . 'assets/admin/css/whatsapp-cloud.css') ?: '20261211')) ?>">

<?php if (empty($ready)): ?>
<div class="alert alert-warning">Meta Cloud API is not connected. You can prepare campaigns, then send after credentials are set.</div>
<?php endif; ?>

<div class="card sk-table-card">
  <div class="card-header">
    <h5 class="card-title mb-0">Flow Broadcasts</h5>
    <span class="badge badge-label-secondary"><?= count($campaigns ?? []) ?> campaigns</span>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Campaign</th>
            <th>Flow</th>
            <th>Status</th>
            <th>Recipients</th>
            <th>Sent</th>
            <th>Failed</th>
            <th class="text-end">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($campaigns)): ?>
          <tr><td colspan="7" class="sk-empty-state"><i class="mdi mdi-sitemap-outline"></i>No Flow campaigns yet. Pick a published Flow, map customer fields automatically, and send.</td></tr>
          <?php endif; ?>
          <?php foreach (($campaigns ?? []) as $c): ?>
          <tr>
            <td>
              <div class="fw-semibold"><?= htmlspecialchars($c['name']) ?></div>
              <div class="small text-muted"><?= htmlspecialchars($c['created_at'] ?? '') ?></div>
            </td>
            <td><?= htmlspecialchars($c['flow_name'] ?? '—') ?></td>
            <td>
              <?php
                $st = strtolower((string)$c['status']);
                $cls = $st === 'sent' ? 'badge-label-success' : ($st === 'failed' ? 'badge-label-danger' : ($st === 'sending' ? 'badge-label-primary' : 'badge-label-secondary'));
              ?>
              <span class="badge <?= $cls ?>"><?= htmlspecialchars(ucfirst($c['status'])) ?></span>
            </td>
            <td><?= (int)$c['total'] ?></td>
            <td class="text-success fw-medium"><?= (int)$c['sent'] ?></td>
            <td class="text-danger"><?= (int)$c['failed'] ?></td>
            <td class="text-end"><a class="btn btn-sm btn-label-primary" href="<?= site_url('admin/whatsapp/flow-campaigns/view/'.$c['id']) ?>">Track</a></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
