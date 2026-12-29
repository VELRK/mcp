<?php
$page_title = 'WhatsApp Campaigns';
$page_subtitle = 'Broadcast approved WhatsApp templates to customer segments or CSV lists and monitor delivery.';
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    'Campaigns',
];
$page_actions = '<a href="' . site_url('admin/whatsapp/templates') . '" class="btn btn-sm btn-light"><i class="mdi mdi-file-document-outline me-1"></i>Templates</a>'
    . '<a href="' . site_url('admin/whatsapp/campaigns/add') . '" class="btn btn-sm btn-primary"><i class="mdi mdi-plus me-1"></i>New campaign</a>';
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>
<?php
$rows=is_array($campaigns??null)?$campaigns:null;
$summary=['total'=>null,'draft'=>null,'sending'=>null,'sent'=>null];
if($rows!==null){
    $summary=['total'=>count($rows),'draft'=>0,'sending'=>0,'sent'=>0];
    foreach($rows as $row){
        $status=strtolower((string)($row['status']??''));
        if(isset($summary[$status])&&$status!=='total')$summary[$status]++;
    }
}
?>
<div class="tap-kpi-grid mb-3" aria-label="Campaign list summary">
<?php foreach([['Campaigns loaded','total','mdi-bullhorn-outline'],['Draft','draft','mdi-file-document-edit-outline'],['Sending','sending','mdi-send-clock-outline'],['Sent','sent','mdi-check-circle-outline']] as [$label,$key,$icon]): ?>
  <div class="tap-kpi <?= $summary[$key]===null?'is-unavailable':'' ?>">
    <div class="tap-kpi-label"><span><?= htmlspecialchars($label) ?></span><span class="tap-kpi-icon"><i class="mdi <?= htmlspecialchars($icon) ?>" aria-hidden="true"></i></span></div>
    <div class="tap-kpi-value"><?= $summary[$key]===null?'Unavailable':number_format($summary[$key]) ?></div>
    <small class="tap-kpi-note">Current campaign list</small>
  </div>
<?php endforeach; ?>
</div>

<?php if (empty($ready)): ?>
<div class="alert alert-warning d-flex align-items-center gap-2">
  <i class="mdi mdi-alert-outline fs-18"></i>
  <span>Meta Cloud API is not connected. You can prepare campaigns, then send after credentials are set.</span>
</div>
<?php endif; ?>

<div class="card sk-table-card">
  <div class="card-header">
    <div><h5 class="card-title mb-0">Broadcast campaigns</h5><small class="text-muted">Track delivery and responses for approved message templates.</small></div>
    <span class="badge badge-label-secondary"><?= $summary['total']===null?'Unavailable':number_format($summary['total']).' loaded' ?></span>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>Campaign</th>
            <th>Template</th>
            <th>Status</th>
            <th>Recipients</th>
            <th>Sent</th>
            <th>Delivered</th>
            <th>Read</th>
            <th>Failed</th>
            <th>Responses</th>
            <th class="text-end">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($campaigns)): ?>
          <tr><td colspan="10" class="sk-empty-state"><i class="mdi mdi-bullhorn-outline"></i><span class="d-block mb-2">No campaigns yet. Prepare a campaign from an approved template.</span><a href="<?= site_url('admin/whatsapp/campaigns/add') ?>" class="btn btn-sm btn-primary">Create campaign</a></td></tr>
          <?php endif; ?>
          <?php $respCounts = $response_counts ?? []; ?>
          <?php foreach (($campaigns ?? []) as $c): $rCnt = (int)($respCounts[(int)$c['id']] ?? 0); ?>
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
            <td>
              <?php if ($rCnt > 0): ?>
                <a class="badge badge-label-success text-decoration-none" href="<?= site_url('admin/whatsapp/campaigns/view/'.$c['id'].'#waCampResponses') ?>"><?= $rCnt ?> completed</a>
              <?php else: ?>
                <span class="text-muted small">0</span>
              <?php endif; ?>
            </td>
            <td class="text-end"><a class="btn btn-sm btn-label-primary" href="<?= site_url('admin/whatsapp/campaigns/view/'.$c['id']) ?>">Track</a></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
