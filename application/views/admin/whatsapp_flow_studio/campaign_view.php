<?php
$c = $campaign;
$tc = $tracked_campaign ?? [];
$flow = $flow ?? null;
$submissions = $submissions ?? [];
$conversionRate = (float)($conversion_rate ?? 0.0);
$trackedCid = (int)($tc['id'] ?? 0);
$legacyCid = (int)$c['id'];
$st = strtolower((string)($tc['status'] ?? $c['status'] ?? 'draft'));
$autoSend = (string)$this->input->get('send') === '1' && !empty($ready) && (int)($c['queued'] ?? 0) > 0 && $st !== 'paused';
$page_title = $c['name'] ?? 'Flow Campaign Report';
$page_subtitle = 'Code ' . ($tc['campaign_code'] ?? ('#' . $legacyCid)) . ' · Flow: ' . ($c['flow_name'] ?? ($flow['name'] ?? '')) . ' · Mode: ' . strtoupper((string)($tc['delivery_mode'] ?? $c['delivery_mode'] ?? 'template'));
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    ['label' => 'Flow Campaigns', 'url' => site_url('admin/whatsapp/flow-campaigns')],
    'Report',
];
$fcSendBtn = ((int)$c['queued'] > 0 && $st !== 'paused')
    ? '<button type="button" class="btn btn-sm btn-primary" id="fcSendBtn" ' . (empty($ready) ? 'disabled' : '') . '><i class="mdi mdi-send me-1"></i>Send remaining (' . (int)$c['queued'] . ')</button>'
    : '';
$exportQ = $trackedCid > 0 ? ('campaign_id=' . $trackedCid) : '';
$exportBtns = (!empty($can_export) && $exportQ !== '')
    ? '<a class="btn btn-sm btn-outline-success" href="' . site_url('admin/whatsapp/flow-responses/export?' . $exportQ . '&format=csv') . '"><i class="mdi mdi-file-delimited-outline me-1"></i>Export CSV</a>'
      . '<a class="btn btn-sm btn-outline-primary" href="' . site_url('admin/whatsapp/flow-responses/export?' . $exportQ . '&format=excel') . '"><i class="mdi mdi-microsoft-excel me-1"></i>Export Excel</a>'
    : '';
$page_actions = '<a class="btn btn-sm btn-light" href="' . site_url('admin/whatsapp/flow-campaigns') . '"><i class="mdi mdi-arrow-left me-1"></i>All Flow campaigns</a>'
    . $exportBtns . $fcSendBtn;
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>
<link rel="stylesheet" href="<?= base_url('assets/admin/css/whatsapp-cloud.css?v=' . (@filemtime(FCPATH . 'assets/admin/css/whatsapp-cloud.css') ?: '20261211')) ?>">

<div class="row g-3 mb-3" id="fcCampStats">
  <div class="col-6 col-md"><div class="wa-stat"><div class="wa-stat-n" data-k="total"><?= (int)$c['total'] ?></div><div class="wa-stat-l">Recipients</div></div></div>
  <div class="col-6 col-md"><div class="wa-stat"><div class="wa-stat-n" data-k="queued"><?= (int)$c['queued'] ?></div><div class="wa-stat-l">Queued</div></div></div>
  <div class="col-6 col-md"><div class="wa-stat ok"><div class="wa-stat-n" data-k="sent"><?= (int)$c['sent'] ?></div><div class="wa-stat-l">Sent</div></div></div>
  <div class="col-6 col-md"><div class="wa-stat ok"><div class="wa-stat-n" data-k="delivered"><?= (int)($c['delivered'] ?? 0) ?></div><div class="wa-stat-l">Delivered</div></div></div>
  <div class="col-6 col-md"><div class="wa-stat ok"><div class="wa-stat-n" data-k="read_count"><?= (int)($c['read_count'] ?? 0) ?></div><div class="wa-stat-l">Read</div></div></div>
  <div class="col-6 col-md"><div class="wa-stat ok"><div class="wa-stat-n"><?= (int)($tc['completed_submissions_count'] ?? count($submissions)) ?></div><div class="wa-stat-l">Completed</div></div></div>
  <div class="col-6 col-md"><div class="wa-stat ok"><div class="wa-stat-n"><?= number_format($conversionRate, 1) ?>%</div><div class="wa-stat-l">Conversion %</div></div></div>
  <div class="col-6 col-md"><div class="wa-stat bad"><div class="wa-stat-n" data-k="failed"><?= (int)$c['failed'] ?></div><div class="wa-stat-l">Failed</div></div></div>
</div>

<div class="card sk-table-card mb-3">
  <div class="card-body py-2 d-flex flex-wrap gap-3 align-items-center justify-content-between small">
    <div>
      <strong>Status:</strong> <span class="badge badge-label-primary"><?= htmlspecialchars(ucfirst($st)) ?></span>
      <span class="ms-3"><strong>Delivery:</strong> <?= strtoupper((string)($tc['delivery_mode'] ?? $c['delivery_mode'] ?? 'template')) === 'INTERACTIVE' ? 'Standalone Flow (24h window)' : ('Template: <code>' . htmlspecialchars((string)($tc['template_name'] ?? $c['template_name'] ?? 'Linked Flow Template')) . '</code>') ?></span>
      <span class="ms-3"><strong>Created:</strong> <?= htmlspecialchars((string)($c['created_at'] ?? '')) ?></span>
      <?php if (!empty($tc['scheduled_at'])): ?><span class="ms-3"><strong>Scheduled:</strong> <?= htmlspecialchars((string)$tc['scheduled_at']) ?></span><?php endif; ?>
      <?php if (!empty($c['started_at'])): ?><span class="ms-3"><strong>Sent:</strong> <?= htmlspecialchars((string)$c['started_at']) ?></span><?php endif; ?>
      <?php if (!empty($c['finished_at'])): ?><span class="ms-3"><strong>Completed:</strong> <?= htmlspecialchars((string)$c['finished_at']) ?></span><?php endif; ?>
    </div>
    <?php if (!empty($can_edit)): ?>
    <div class="d-flex gap-2">
      <?php if (in_array($st, ['draft', 'sending', 'scheduled'], true) && (int)$c['queued'] > 0): ?>
        <form method="post" action="<?= site_url('admin/whatsapp/flow-campaigns/status/' . $legacyCid) ?>">
          <input type="hidden" name="status" value="paused">
          <button type="submit" class="btn btn-sm btn-outline-warning">Pause Campaign</button>
        </form>
      <?php elseif ($st === 'paused'): ?>
        <form method="post" action="<?= site_url('admin/whatsapp/flow-campaigns/status/' . $legacyCid) ?>">
          <input type="hidden" name="status" value="sending">
          <button type="submit" class="btn btn-sm btn-outline-success">Resume Campaign</button>
        </form>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<p id="fcSendMsg" class="small text-muted" <?= $autoSend ? '' : 'style="display:none"' ?>>Sending in batches… keep this page open.</p>

<div class="card sk-table-card mb-3">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="card-title mb-0">Customer Flow Submissions (<?= count($submissions) ?>)</h5>
    <?php if ($trackedCid > 0): ?>
      <a class="btn btn-sm btn-light border" href="<?= site_url('admin/whatsapp/flow-responses?campaign_id=' . $trackedCid) ?>">Filter in Response Manager</a>
    <?php endif; ?>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Submission ID</th>
            <th>Customer</th>
            <th>WhatsApp</th>
            <th>Status</th>
            <th>Submitted At</th>
            <th>Answers Preview</th>
            <th class="text-end">Details</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($submissions)): ?>
            <tr><td colspan="7" class="text-muted p-4">No completed customer submissions recorded for this campaign yet.</td></tr>
          <?php endif; ?>
          <?php foreach ($submissions as $s):
              $rawArr = json_decode((string)($s['raw_response_json'] ?? ''), true);
              $bits = [];
              if (is_array($rawArr)) {
                  foreach ($rawArr as $rk => $rv) {
                      if ($rk === 'flow_token' || $rv === '' || $rv === null) continue;
                      $bits[] = $rk . ': ' . (is_scalar($rv) ? (string)$rv : json_encode($rv));
                      if (count($bits) >= 4) break;
                  }
              }
          ?>
            <tr>
              <td><code><?= htmlspecialchars((string)$s['submission_uid']) ?></code></td>
              <td class="fw-medium"><?= htmlspecialchars((string)($s['customer_name'] ?: '—')) ?></td>
              <td><?= htmlspecialchars((string)$s['customer_phone']) ?></td>
              <td><span class="badge <?= !empty($s['is_complete']) ? 'badge-label-success' : 'badge-label-warning' ?>"><?= htmlspecialchars((string)$s['status']) ?></span></td>
              <td class="small text-muted"><?= htmlspecialchars((string)$s['submitted_at']) ?></td>
              <td class="small text-muted"><?= htmlspecialchars(implode(' · ', $bits) ?: '—') ?></td>
              <td class="text-end">
                <a class="btn btn-sm btn-label-primary" href="<?= site_url('admin/whatsapp/flow-responses/view/' . (int)$s['id']) ?>">View Details</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="card sk-table-card">
  <div class="card-header d-flex flex-wrap gap-2 align-items-center">
    <h5 class="card-title mb-0">Recipient Delivery Tracking</h5>
    <div class="ms-auto d-flex flex-wrap gap-1">
      <?php foreach (['' => 'All', 'queued' => 'Queued', 'sent' => 'Sent', 'failed' => 'Failed'] as $k => $lab): ?>
        <a class="btn btn-sm <?= ($filter_status ?? '') === $k ? 'btn-primary' : 'btn-light border' ?>"
           href="<?= site_url('admin/whatsapp/flow-campaigns/view/' . $c['id']) ?><?= $k !== '' ? ('?status=' . $k) : '' ?>"><?= $lab ?></a>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
          <th>Customer</th>
          <th>Phone</th>
          <th>Status</th>
          <th>Payload</th>
          <th>Error</th>
          <th>Sent</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($recipients ?? []) as $r): ?>
        <tr>
          <td><?= htmlspecialchars($r['name'] ?: '—') ?></td>
          <td><?= htmlspecialchars($r['phone']) ?></td>
          <td><span class="badge wa-st-<?= htmlspecialchars($r['status']) ?>"><?= htmlspecialchars($r['status']) ?></span></td>
          <td class="small text-muted">
            <?php
              $vars = json_decode((string)($r['payload_json'] ?? ''), true);
              if (is_array($vars) && $vars) {
                  $bits = [];
                  foreach ($vars as $k => $v) {
                      if ($v === '' || $v === null) continue;
                      $bits[] = $k . '=' . $v;
                      if (count($bits) >= 6) break;
                  }
                  echo htmlspecialchars(implode(' · ', $bits));
              } else {
                  echo '—';
              }
            ?>
          </td>
          <td class="small text-danger"><?= htmlspecialchars($r['error_text'] ?? '') ?></td>
          <td class="small"><?= htmlspecialchars($r['sent_at'] ?? '') ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($recipients)): ?>
        <tr><td colspan="6" class="text-muted p-4">No recipients in this filter.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>
<script>
(function () {
  var sendUrl = <?= json_encode(site_url('admin/whatsapp/flow-campaigns/send/' . $c['id'])) ?>;
  var statsUrl = <?= json_encode(site_url('admin/whatsapp/flow-campaigns/stats/' . $c['id'])) ?>;
  var btn = document.getElementById('fcSendBtn');
  var msg = document.getElementById('fcSendMsg');
  var sending = false;

  function applyCampaign(c) {
    if (!c) return;
    document.querySelectorAll('#fcCampStats [data-k]').forEach(function (el) {
      var k = el.getAttribute('data-k');
      if (c[k] != null) el.textContent = c[k];
    });
    if (btn) {
      var q = parseInt(c.queued, 10) || 0;
      if (q < 1) btn.style.display = 'none';
      else btn.textContent = 'Send remaining (' + q + ')';
    }
  }

  function postWithCsrf(url) {
    var nameMeta = document.querySelector('meta[name="csrf-token-name"]');
    var hashMeta = document.querySelector('meta[name="csrf-token"]');
    var fd = new URLSearchParams();
    if (nameMeta && hashMeta && nameMeta.content && hashMeta.content) {
      fd.set(nameMeta.content, hashMeta.content);
    }
    return fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
      body: fd
    }).then(function (r) {
      return r.text().then(function (txt) {
        try { return JSON.parse(txt); } catch (e) { throw new Error('Server returned HTTP ' + r.status + ' instead of JSON.'); }
      });
    });
  }

  function tickSend() {
    if (sending) return;
    sending = true;
    if (msg) { msg.style.display = ''; msg.textContent = 'Sending batch…'; }
    postWithCsrf(sendUrl)
      .then(function (j) {
        sending = false;
        if (!j.success) {
          if (msg) msg.textContent = j.message || 'Send failed';
          return;
        }
        applyCampaign(j.campaign);
        if (j.done) {
          if (msg) msg.textContent = 'Done. Sent ' + (j.ok || 0) + ', failed ' + (j.failed || 0) + '.';
          setTimeout(function () { location.href = location.pathname; }, 800);
          return;
        }
        if (window.history && history.replaceState && location.search.indexOf('send=1') !== -1) {
          history.replaceState(null, '', location.pathname);
        }
        if (msg) msg.textContent = 'Batch ok=' + (j.ok || 0) + ' fail=' + (j.failed || 0) + ' — continuing…';
        setTimeout(tickSend, 400);
      })
      .catch(function (e) {
        sending = false;
        if (msg) msg.textContent = e.message || 'Network error';
      });
  }

  if (btn) btn.addEventListener('click', function () { tickSend(); });
  <?php if ($autoSend): ?>
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', tickSend);
  else setTimeout(tickSend, 0);
  <?php endif; ?>

  setInterval(function () {
    fetch(statsUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json(); })
      .then(function (j) { if (j.success) applyCampaign(j.campaign); })
      .catch(function () {});
  }, 5000);
})();
</script>
