<?php
$c = $campaign;
$tpl = $template ?? null;
$map = sk_wa_cloud_decode_variable_map($tpl['variable_map'] ?? $c['variable_map'] ?? '');
$modules = $modules ?? sk_wa_cloud_customer_modules();
$st = strtolower((string)$c['status']);
$autoSend = (string)$this->input->get('send') === '1' && !empty($ready) && (int)($c['queued'] ?? 0) > 0;
$page_title = $c['name'] ?? 'Campaign Tracking';
$page_subtitle = 'Template: ' . ($c['template_name'] ?? '') . ' · Created ' . $c['created_at'];
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    ['label' => 'Campaigns', 'url' => site_url('admin/whatsapp/campaigns')],
    'Track',
];
$sendActionBtn = ((int)$c['queued'] > 0)
    ? '<button type="button" class="btn btn-sm btn-primary" id="waSendBtn" ' . (empty($ready) ? 'disabled' : '') . '><i class="mdi mdi-send me-1"></i>Send remaining (' . (int)$c['queued'] . ')</button>'
    : '';
$page_actions = '<a class="btn btn-sm btn-light" href="' . site_url('admin/whatsapp/campaigns') . '"><i class="mdi mdi-arrow-left me-1"></i>All campaigns</a>' . $sendActionBtn;
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>
<link rel="stylesheet" href="<?= base_url('assets/admin/css/whatsapp-cloud.css?v=' . (@filemtime(FCPATH . 'assets/admin/css/whatsapp-cloud.css') ?: '20261211')) ?>">

<div class="row g-3 mb-3" id="waCampStats">
  <div class="col-6 col-md"><div class="wa-stat"><div class="wa-stat-n" data-k="total"><?= (int)$c['total'] ?></div><div class="wa-stat-l">Recipients</div></div></div>
  <div class="col-6 col-md"><div class="wa-stat"><div class="wa-stat-n" data-k="queued"><?= (int)$c['queued'] ?></div><div class="wa-stat-l">Queued</div></div></div>
  <div class="col-6 col-md"><div class="wa-stat ok"><div class="wa-stat-n" data-k="sent"><?= (int)$c['sent'] ?></div><div class="wa-stat-l">Sent</div></div></div>
  <div class="col-6 col-md"><div class="wa-stat ok"><div class="wa-stat-n" data-k="delivered"><?= (int)$c['delivered'] ?></div><div class="wa-stat-l">Delivered</div></div></div>
  <div class="col-6 col-md"><div class="wa-stat ok"><div class="wa-stat-n" data-k="read_count"><?= (int)($c['read_count'] ?? 0) ?></div><div class="wa-stat-l">Read</div></div></div>
  <div class="col-6 col-md"><div class="wa-stat bad"><div class="wa-stat-n" data-k="failed"><?= (int)$c['failed'] ?></div><div class="wa-stat-l">Failed</div></div></div>
</div>

<div class="alert alert-light border mb-3">
  <strong>Variable map</strong>
  <?php if (!$map): ?>
    <span class="text-muted"> — no customer fields mapped on this template.</span>
    <?php if (!empty($tpl['id'])): ?>
      <a href="<?= site_url('admin/whatsapp/templates/edit/'.$tpl['id']) ?>">Edit mapping</a>
    <?php endif; ?>
  <?php else: ?>
    <div class="mt-2">
      <?php foreach ($map as $n => $field): ?>
        <span class="badge badge-label-secondary me-1 mb-1">{{<?= htmlspecialchars((string)$n) ?>}} → <?= htmlspecialchars($modules[$field]['label'] ?? $field) ?></span>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<p id="waSendMsg" class="small text-muted" <?= $autoSend ? '' : 'style="display:none"' ?>>Sending in batches… keep this page open.</p>

<div class="card sk-table-card">
  <div class="card-header d-flex flex-wrap gap-2 align-items-center">
    <h5 class="card-title mb-0">Recipient Tracking</h5>
    <div class="ms-auto d-flex flex-wrap gap-1">
      <?php foreach (['' => 'All', 'queued' => 'Queued', 'sent' => 'Sent', 'delivered' => 'Delivered', 'read' => 'Read', 'failed' => 'Failed'] as $k => $lab): ?>
        <a class="btn btn-sm <?= ($filter_status ?? '') === $k ? 'btn-primary' : 'btn-light border' ?>"
           href="<?= site_url('admin/whatsapp/campaigns/view/'.$c['id']) ?><?= $k !== '' ? ('?status='.$k) : '' ?>"><?= $lab ?></a>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0" id="waRecipients">
        <thead class="table-light">
        <tr>
          <th>Customer</th>
          <th>Phone</th>
          <th>Status</th>
          <th>Variables</th>
          <th>Error</th>
          <th>Sent</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($recipients ?? []) as $r): ?>
        <tr data-id="<?= (int)$r['id'] ?>">
          <td><?= htmlspecialchars($r['name'] ?: '—') ?></td>
          <td><?= htmlspecialchars($r['phone']) ?></td>
          <td><span class="badge wa-st-<?= htmlspecialchars($r['status']) ?>"><?= htmlspecialchars($r['status']) ?></span></td>
          <td class="small text-muted">
            <?php
              $vars = json_decode((string)($r['variables_json'] ?? ''), true);
              if (is_array($vars) && $vars) {
                  $bits = [];
                  foreach ($vars as $k => $v) {
                      $bits[] = '{{' . $k . '}}=' . $v;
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
  var id = <?= (int)$c['id'] ?>;
  var sendUrl = <?= json_encode(site_url('admin/whatsapp/campaigns/send/'.$c['id'])) ?>;
  var statsUrl = <?= json_encode(site_url('admin/whatsapp/campaigns/stats/'.$c['id'])) ?>;
  var btn = document.getElementById('waSendBtn');
  var msg = document.getElementById('waSendMsg');
  var sending = false;

  function applyCampaign(c) {
    if (!c) return;
    document.querySelectorAll('#waCampStats [data-k]').forEach(function (el) {
      var k = el.getAttribute('data-k');
      if (c[k] != null) el.textContent = c[k];
    });
    if (btn) {
      var q = parseInt(c.queued, 10) || 0;
      btn.textContent = q ? ('Send remaining (' + q + ')') : 'Sent';
      if (!q) btn.disabled = true;
    }
  }

  function sendBatch() {
    if (sending) return;
    sending = true;
    if (msg) { msg.style.display = ''; msg.textContent = 'Sending batch…'; }
    if (btn) btn.disabled = true;
    var nameMeta = document.querySelector('meta[name="csrf-token-name"]');
    var hashMeta = document.querySelector('meta[name="csrf-token"]');
    var fd = new URLSearchParams();
    if (nameMeta && hashMeta && nameMeta.content && hashMeta.content) {
      fd.set(nameMeta.content, hashMeta.content);
    }
    fetch(sendUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: fd
    })
      .then(function (r) {
        return r.text().then(function (txt) {
          try {
            return JSON.parse(txt);
          } catch (e) {
            throw new Error('Server returned HTTP ' + r.status + ' instead of JSON.');
          }
        });
      })
      .then(function (data) {
        sending = false;
        if (!data.success) {
          if (msg) msg.textContent = data.message || 'Send failed.';
          if (btn) btn.disabled = false;
          return;
        }
        applyCampaign(data.campaign);
        if (data.done) {
          if (msg) msg.textContent = 'Finished. Tracking updates as WhatsApp reports delivered / read.';
          setTimeout(function () { location.href = location.pathname; }, 1200);
          return;
        }
        if (window.history && history.replaceState && location.search.indexOf('send=1') !== -1) {
          history.replaceState(null, '', location.pathname);
        }
        if (msg) msg.textContent = 'Sent this batch. ' + data.remaining + ' remaining…';
        setTimeout(sendBatch, 400);
      })
      .catch(function (e) {
        sending = false;
        if (msg) msg.textContent = (e && e.message) ? e.message : 'Network error. Click Send remaining to retry.';
        if (btn) btn.disabled = false;
      });
  }

  if (btn) btn.addEventListener('click', sendBatch);
  <?php if ($autoSend): ?>
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', sendBatch);
  } else {
    setTimeout(sendBatch, 0);
  }
  <?php elseif (in_array($st, ['sending', 'sent'], true)): ?>
  setInterval(function () {
    fetch(statsUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json(); })
      .then(function (data) { if (data.success) applyCampaign(data.campaign); });
  }, 8000);
  <?php endif; ?>
})();
</script>
