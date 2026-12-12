<?php
$flows = $flows ?? [];
$customers = $customers ?? [];
$selected = (int)($selected_flow_id ?? 0);
$fromCustomerKeys = $from_customer_keys ?? sk_wa_flow_campaign_from_customer_keys();
$campaignWideKeys = $campaign_wide_keys ?? sk_wa_flow_campaign_wide_keys();
?>
<link rel="stylesheet" href="<?= base_url('assets/admin/css/whatsapp-cloud.css?v=' . (@filemtime(FCPATH . 'assets/admin/css/whatsapp-cloud.css') ?: '20261211')) ?>">
<style>
.fc-phone{width:280px;max-width:100%;border:1px solid var(--bs-border-color,#e4e6eb);border-radius:18px;overflow:hidden;background:#efeae2;margin:0 auto}
.fc-phone .hd{background:#075e54;color:#fff;padding:10px 12px;font-size:.85rem;font-weight:600}
.fc-phone .bd{padding:10px;min-height:220px;max-height:360px;overflow:auto}
.fc-phone .b{background:#fff;color:#111;border-radius:8px;padding:8px 10px;margin-bottom:8px;font-size:.8rem}
.fc-phone .b .t{font-size:.65rem;color:#667781;text-transform:uppercase;margin-bottom:2px}
.fc-phone .foot{background:#00a884;color:#fff;text-align:center;padding:8px;border-radius:8px;font-weight:600;font-size:.8rem}
</style>
<?php
$page_title = 'New Flow Campaign';
$page_subtitle = 'Preview the Flow opening message and choose your customer audience.';
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    ['label' => 'Flow Campaigns', 'url' => site_url('admin/whatsapp/flow-campaigns')],
    'New Flow Campaign',
];
$page_actions = '<a class="btn btn-sm btn-light" href="' . site_url('admin/whatsapp/flow-campaigns') . '"><i class="mdi mdi-arrow-left me-1"></i>All Flow campaigns</a>';
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>

<?php if (empty($ready)): ?>
<div class="alert alert-warning">Connect Meta Cloud API before sending. You can still save a draft audience.</div>
<?php endif; ?>

<form class="card sk-table-card" method="post" enctype="multipart/form-data" action="<?= site_url('admin/whatsapp/flow-campaigns/save') ?>" id="fcForm">
  <div class="card-body">
    <div class="row g-3">
      <div class="col-md-4">
        <label class="form-label">Campaign name</label>
        <input type="text" name="name" class="form-control" required placeholder="Weekly SEO Flow blast">
      </div>
      <div class="col-md-4">
        <label class="form-label">Published Flow</label>
        <select name="flow_id" id="fcFlow" class="form-select" required>
          <option value="">Choose Flow</option>
          <?php foreach ($flows as $f): ?>
            <option value="<?= (int)$f['id'] ?>" <?= $selected === (int)$f['id'] ? 'selected' : '' ?>
                    data-status="<?= htmlspecialchars($f['meta_status'] ?? '') ?>"
                    data-meta="<?= htmlspecialchars($f['meta_flow_id'] ?? '') ?>">
              <?= htmlspecialchars($f['name']) ?> · <?= htmlspecialchars($f['meta_status'] ?? 'DRAFT') ?>
            </option>
          <?php endforeach; ?>
        </select>
        <div class="form-text">Only Flows with a Meta ID are listed. Publish from Flow Studio first.</div>
      </div>
      <div class="col-md-4">
        <label class="form-label">Delivery mode</label>
        <select name="delivery_mode" id="fcDeliveryMode" class="form-select">
          <option value="template">Approved Template (24h+ reliable)</option>
          <option value="interactive">Standalone Flow (24h window only)</option>
        </select>
        <div class="form-text">Approved Template works inside &amp; outside 24h; Standalone works without template inside 24h.</div>
      </div>

      <div class="col-lg-7">
        <div class="alert py-2 small mb-2 d-none" id="fcTplBadge"></div>
        <div class="wa-camp-preview mb-2" id="fcMapPreview">Select a Flow to see field sources.</div>
        <div id="fcVarsWrap" style="display:none;">
          <label class="form-label">Campaign-wide field values</label>
          <p class="small text-muted mb-2">Customer name, phone, address, shop, etc. are filled from each selected customer. Only enter values that are the same for everyone.</p>
          <div class="row g-2" id="fcVars"></div>
        </div>
        <div id="fcPdfWrap" class="mt-3" style="display:none;">
          <label class="form-label" id="fcPdfLabel">Campaign PDF</label>
          <input type="file" name="pdf" id="fcPdfFile" class="form-control" accept=".pdf,application/pdf">
          <input type="url" name="pdf_url" id="fcPdfUrl" class="form-control mt-2" placeholder="Or paste https://… PDF URL">
          <div class="form-text">PDF is not from the customer table. Upload one shared file, paste a URL, or use CSV <code>pdf_url</code> per client. Optional when the Flow shows details in WhatsApp without PDF.</div>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="fc-phone">
          <div class="hd" id="fcPhoneHead">Flow preview</div>
          <div class="bd" id="fcPhoneBody"><div class="small text-muted p-2">Pick a Flow to preview.</div></div>
        </div>
      </div>

      <div class="col-12">
        <label class="form-label">Audience</label>
        <div class="d-flex flex-wrap gap-3">
          <label class="form-check">
            <input class="form-check-input" type="radio" name="audience" value="all" id="fcAudAll" checked>
            <span class="form-check-label">All customers with a phone (<?= (int)($customer_count ?? 0) ?>)</span>
          </label>
          <label class="form-check">
            <input class="form-check-input" type="radio" name="audience" value="selected" id="fcAudSel">
            <span class="form-check-label">Selected customers</span>
          </label>
          <label class="form-check">
            <input class="form-check-input" type="radio" name="audience" value="csv" id="fcAudCsv">
            <span class="form-check-label">CSV (dynamic PDF / dates per client)</span>
          </label>
        </div>
      </div>
      <div class="col-12" id="fcCsvWrap" style="display:none;">
        <label class="form-label">Audience CSV</label>
        <input type="file" name="audience_csv" class="form-control" accept=".csv,text/csv">
        <div class="form-text">Columns: <code>phone,client_name,start_date,end_date,pdf_url,website</code></div>
      </div>
    </div>

    <div id="fcCustWrap" class="mt-3">
      <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
        <strong class="me-1">Customers with phone</strong>
        <input type="search" id="fcCustFilter" class="form-control form-control-sm" style="max-width:280px" placeholder="Filter this list">
        <label class="form-check mb-0">
          <input class="form-check-input" type="checkbox" id="fcCustAll">
          <span class="form-check-label">Select visible</span>
        </label>
        <span class="small text-muted" id="fcCustPicked">0 selected</span>
      </div>
      <div class="wa-audience">
        <table class="wa-audience-table mb-0">
          <thead>
            <tr><th></th><th>Name</th><th>Phone</th><th>Email</th></tr>
          </thead>
          <tbody>
            <?php foreach ($customers as $u): ?>
            <tr class="fc-cust-row">
              <td><input type="checkbox" class="form-check-input fc-cust-cb" name="customer_ids[]" value="<?= (int)$u['id'] ?>"></td>
              <td><?= htmlspecialchars(trim((string)($u['name'] ?? '')) ?: '—') ?></td>
              <td><?= htmlspecialchars(trim((string)($u['phone'] ?? '')) ?: '—') ?></td>
              <td><?= htmlspecialchars(trim((string)($u['email'] ?? '')) ?: '—') ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($customers)): ?>
            <tr><td colspan="4" class="text-muted">No customers with a phone number for this shop.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="card-footer d-flex flex-wrap gap-2 align-items-center">
    <button class="btn btn-light border" name="send_now" value="0">Save draft</button>
    <div class="input-group input-group-sm" style="max-width:300px">
      <input type="datetime-local" name="scheduled_at" class="form-control" title="Optional scheduled time">
      <button class="btn btn-outline-primary" type="submit" name="send_now" value="schedule">Schedule</button>
    </div>
    <button class="btn btn-primary" name="send_now" value="1" <?= empty($ready) ? 'disabled' : '' ?>><i class="mdi mdi-send me-1"></i>Save and send</button>
  </div>
</form>
<script>
(function () {
  var previewUrl = <?= json_encode(site_url('admin/whatsapp/flow-campaigns/preview')) ?>;
  var fromCustomer = <?= json_encode(array_values($fromCustomerKeys), JSON_UNESCAPED_UNICODE) ?>;
  var campaignWide = <?= json_encode(array_values($campaignWideKeys), JSON_UNESCAPED_UNICODE) ?>;
  var flowSel = document.getElementById('fcFlow');
  var mapEl = document.getElementById('fcMapPreview');
  var varsWrap = document.getElementById('fcVarsWrap');
  var varsEl = document.getElementById('fcVars');
  var pdfWrap = document.getElementById('fcPdfWrap');
  var state = { preview: null, sources: {} };

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]);
    });
  }
  function fillText(text, data) {
    return String(text || '').replace(/\$\{data\.([a-zA-Z0-9_]+)\}/g, function (_, k) {
      return data[k] != null && data[k] !== '' ? String(data[k]) : '${data.' + k + '}';
    });
  }
  function collectWide() {
    var data = {};
    document.querySelectorAll('#fcVars [data-key]').forEach(function (inp) {
      data[inp.getAttribute('data-key')] = inp.value;
    });
    var pdfUrl = document.getElementById('fcPdfUrl');
    if (pdfUrl && pdfUrl.value.trim()) data.pdf_url = pdfUrl.value.trim();
    return data;
  }
  function sampleData() {
    var data = {};
    var p = state.preview || {};
    Object.keys(p.fields || {}).forEach(function (k) {
      var src = (state.sources || {})[k] || 'campaign_wide';
      if (src === 'from_customer') {
        data[k] = (p.fields[k] && p.fields[k].example) || ('[' + k + ']');
      } else {
        data[k] = '';
      }
    });
    var wide = collectWide();
    Object.keys(wide).forEach(function (k) { if (wide[k]) data[k] = wide[k]; });
    return data;
  }
  function renderPhone() {
    var p = state.preview || {};
    document.getElementById('fcPhoneHead').textContent = p.title || 'Flow preview';
    var body = document.getElementById('fcPhoneBody');
    body.innerHTML = '';
    var data = sampleData();
    (p.preview_blocks || []).forEach(function (b) {
      if (b.type === 'Footer') {
        var f = document.createElement('div');
        f.className = 'foot';
        f.textContent = fillText(b.text || 'Continue', data);
        body.appendChild(f);
        return;
      }
      var d = document.createElement('div');
      d.className = 'b';
      d.innerHTML = '<div class="t">' + esc(b.type) + '</div><div>' + esc(fillText(b.text || '', data)) + '</div>';
      body.appendChild(d);
    });
    if (!(p.preview_blocks || []).length) {
      body.innerHTML = '<div class="small text-muted p-2">No preview blocks.</div>';
    }
  }
  function showFlow(j) {
    state.preview = j.preview || {};
    state.sources = j.sources || {};
    var tplBadge = document.getElementById('fcTplBadge');
    if (tplBadge && j.flow) {
      var editHref = <?= json_encode(site_url('admin/whatsapp/flow-studio/edit')) ?> + '/' + encodeURIComponent(j.flow.id || 0);
      if (j.flow.template_ready) {
        tplBadge.className = 'alert alert-success py-2 small mb-2';
        tplBadge.innerHTML = '<div><strong>Send template:</strong> <code>' + esc(j.flow.template_name || '') + '</code> (' + esc(j.flow.template_status || 'APPROVED') + ' — delivers inside &amp; outside 24h window).</div>';
      } else {
        tplBadge.className = 'alert alert-warning py-2 small mb-2';
        tplBadge.innerHTML = '<div><strong>Template needed for 24h+ send:</strong> ' + esc(j.flow.template_error || 'Link an APPROVED Flow template first.') + ' <a class="alert-link" href="' + editHref + '">Open Flow Editor</a></div>';
      }
    }
    var fields = state.preview.fields || {};
    var keys = Object.keys(fields);
    if (!keys.length) {
      mapEl.innerHTML = '<span class="text-muted">This Flow has no dynamic data fields.</span>';
    } else {
      mapEl.innerHTML = keys.map(function (k) {
        var src = state.sources[k] || 'campaign_wide';
        var badge = src === 'from_customer'
          ? ' <span class="text-success">(from customer)</span>'
          : (src === 'pdf' ? ' <span class="text-warning">(campaign PDF)</span>' : ' <span class="text-muted">(campaign-wide)</span>');
        return '<span class="badge badge-label-secondary me-1 mb-1">' + esc(k) + badge + '</span>';
      }).join(' ');
    }
    varsEl.innerHTML = '';
    var needed = keys.filter(function (k) {
      var src = state.sources[k] || 'campaign_wide';
      return src === 'campaign_wide' && k !== 'pdf_url' && k !== 'pdf_label';
    });
    if (needed.length) {
      varsWrap.style.display = '';
      needed.forEach(function (field) {
        var col = document.createElement('div');
        col.className = 'col-md-4';
        col.innerHTML = '<label class="form-label small">' + esc(field) + '</label>'
          + '<input type="text" class="form-control form-control-sm" name="var_overrides[' + esc(field) + ']" data-key="' + esc(field) + '" placeholder="' + esc(field) + '">';
        varsEl.appendChild(col);
      });
      varsEl.querySelectorAll('input').forEach(function (inp) {
        inp.addEventListener('input', renderPhone);
      });
    } else {
      varsWrap.style.display = 'none';
    }
    if (state.preview.needs_pdf) {
      pdfWrap.style.display = '';
    } else {
      pdfWrap.style.display = 'none';
    }
    renderPhone();
  }
  function loadFlow() {
    var id = parseInt(flowSel.value, 10) || 0;
    if (!id) {
      var tplBadge = document.getElementById('fcTplBadge');
      if (tplBadge) tplBadge.className = 'alert py-2 small mb-2 d-none';
      mapEl.textContent = 'Select a Flow to see field sources.';
      varsWrap.style.display = 'none';
      pdfWrap.style.display = 'none';
      document.getElementById('fcPhoneBody').innerHTML = '<div class="small text-muted p-2">Pick a Flow to preview.</div>';
      return;
    }
    fetch(previewUrl + '/' + id, {
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!j.ok) {
          alert(j.error || 'Could not load Flow');
          return;
        }
        showFlow(j);
      })
      .catch(function (e) { alert(e.message || 'Load failed'); });
  }
  flowSel.addEventListener('change', loadFlow);
  document.getElementById('fcPdfUrl').addEventListener('input', renderPhone);
  if (flowSel.value) loadFlow();

  var audAll = document.getElementById('fcAudAll');
  var audSel = document.getElementById('fcAudSel');
  var audCsv = document.getElementById('fcAudCsv');
  var wrap = document.getElementById('fcCustWrap');
  var csvWrap = document.getElementById('fcCsvWrap');
  var filter = document.getElementById('fcCustFilter');
  var all = document.getElementById('fcCustAll');
  var picked = document.getElementById('fcCustPicked');
  function syncAud() {
    wrap.style.display = audCsv.checked ? 'none' : '';
    csvWrap.style.display = audCsv.checked ? '' : 'none';
    document.querySelectorAll('.fc-cust-cb').forEach(function (cb) { cb.disabled = !audSel.checked; });
    if (all) all.disabled = !audSel.checked;
  }
  audAll.addEventListener('change', syncAud);
  audSel.addEventListener('change', syncAud);
  audCsv.addEventListener('change', syncAud);
  syncAud();

  function rows() { return Array.prototype.slice.call(document.querySelectorAll('.fc-cust-row')); }
  function countPicked() {
    picked.textContent = document.querySelectorAll('.fc-cust-cb:checked').length + ' selected';
  }
  filter.addEventListener('input', function () {
    var q = filter.value.toLowerCase();
    rows().forEach(function (tr) {
      tr.style.display = tr.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
    });
  });
  all.addEventListener('change', function () {
    rows().forEach(function (tr) {
      if (tr.style.display === 'none') return;
      var cb = tr.querySelector('.fc-cust-cb');
      if (cb) cb.checked = all.checked;
    });
    countPicked();
  });
  document.querySelectorAll('.fc-cust-cb').forEach(function (cb) {
    cb.addEventListener('change', countPicked);
  });
  countPicked();
})();
</script>
