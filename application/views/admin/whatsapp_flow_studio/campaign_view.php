<?php
$c = $campaign;
$flow = $flow ?? null;
$st = strtolower((string)$c['status']);
$autoSend = (string)$this->input->get('send') === '1' && !empty($ready) && (int)($c['queued'] ?? 0) > 0;
$page_title = $c['name'] ?? 'Flow Campaign';
$page_subtitle = 'Flow: ' . ($c['flow_name'] ?? ($flow['name'] ?? '')) . ' · Created ' . ($c['created_at'] ?? '');
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    ['label' => 'Flow Campaigns', 'url' => site_url('admin/whatsapp/flow-campaigns')],
    'Track',
];
$fcSendBtn = ((int)$c['queued'] > 0)
    ? '<button type="button" class="btn btn-sm btn-primary" id="fcSendBtn" ' . (empty($ready) ? 'disabled' : '') . '><i class="mdi mdi-send me-1"></i>Send remaining (' . (int)$c['queued'] . ')</button>'
    : '';
$page_actions = '<a class="btn btn-sm btn-light" href="' . site_url('admin/whatsapp/flow-campaigns') . '"><i class="mdi mdi-arrow-left me-1"></i>All Flow campaigns</a>' . $fcSendBtn;
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>
<link rel="stylesheet" href="<?= base_url('assets/admin/css/whatsapp-cloud.css?v=' . (@filemtime(FCPATH . 'assets/admin/css/whatsapp-cloud.css') ?: '20261211')) ?>">

<div class="row g-3 mb-3" id="fcCampStats">
  <div class="col-6 col-md"><div class="wa-stat"><div class="wa-stat-n" data-k="total"><?= (int)$c['total'] ?></div><div class="wa-stat-l">Recipients</div></div></div>
  <div class="col-6 col-md"><div class="wa-stat"><div class="wa-stat-n" data-k="queued"><?= (int)$c['queued'] ?></div><div class="wa-stat-l">Queued</div></div></div>
  <div class="col-6 col-md"><div class="wa-stat ok"><div class="wa-stat-n" data-k="sent"><?= (int)$c['sent'] ?></div><div class="wa-stat-l">Sent</div></div></div>
  <div class="col-6 col-md"><div class="wa-stat ok"><div class="wa-stat-n" data-k="delivered"><?= (int)($c['delivered'] ?? 0) ?></div><div class="wa-stat-l">Delivered</div></div></div>
  <div class="col-6 col-md"><div class="wa-stat ok"><div class="wa-stat-n" data-k="read_count"><?= (int)($c['read_count'] ?? 0) ?></div><div class="wa-stat-l">Read</div></div></div>
  <div class="col-6 col-md"><div class="wa-stat bad"><div class="wa-stat-n" data-k="failed"><?= (int)$c['failed'] ?></div><div class="wa-stat-l">Failed</div></div></div>
</div>

<div class="alert alert-info py-2 small mb-3 d-flex align-items-start gap-2">
  <i class="mdi mdi-information-outline fs-16 mt-1"></i>
  <div>
    <strong>Meta 24-hour delivery note:</strong> Flow messages use interactive WhatsApp messages, so Meta only delivers them when the customer has messaged your number in the last 24 hours. If a customer hasn't replied recently, Meta rejects delivery asynchronously as <em>Re-engagement message</em>; send an approved <strong>Template</strong> to re-open the chat first.
  </div>
</div>

<p id="fcSendMsg" class="small text-muted" <?= $autoSend ? '' : 'style="display:none"' ?>>Sending in batches… keep this page open.</p>

<div class="card sk-table-card">
  <div class="card-header d-flex flex-wrap gap-2 align-items-center">
    <h5 class="card-title mb-0">Recipient Tracking</h5>
    <div class="ms-auto d-flex flex-wrap gap-1">
      <?php foreach (['' => 'All', 'queued' => 'Queued', 'sent' => 'Sent', 'failed' => 'Failed'] as $k => $lab): ?>
        <a class="btn btn-sm <?= ($filter_status ?? '') === $k ? 'btn-primary' : 'btn-light border' ?>"
           href="<?= site_url('admin/whatsapp/flow-campaigns/view/'.$c['id']) ?><?= $k !== '' ? ('?status='.$k) : '' ?>"><?= $lab ?></a>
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
  var id = <?= (int)$c['id'] ?>;
  var sendUrl = <?= json_encode(site_url('admin/whatsapp/flow-campaigns/send/'.$c['id'])) ?>;
  var statsUrl = <?= json_encode(site_url('admin/whatsapp/flow-campaigns/stats/'.$c['id'])) ?>;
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
      if (q < 1) {
        btn.style.display = 'none';
      } else {
        btn.textContent = 'Send remaining (' + q + ')';
      }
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
        try {
          return JSON.parse(txt);
        } catch (e) {
          throw new Error('Server returned HTTP ' + r.status + ' instead of JSON.');
        }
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
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', tickSend);
  } else {
    setTimeout(tickSend, 0);
  }
  <?php endif; ?>

  setInterval(function () {
    fetch(statsUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json(); })
      .then(function (j) { if (j.success) applyCampaign(j.campaign); })
      .catch(function () {});
  }, 5000);
})();
</script>
