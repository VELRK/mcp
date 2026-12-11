<?php
$templates = $templates ?? [];
$customers = $customers ?? [];
$selected = (int)($selected_template_id ?? 0);
$modules = sk_wa_cloud_customer_modules();
// Only ask for values that are NOT filled from each customer / shop settings.
// client_name, name, phone, shop_name, etc. resolve per recipient on send.
$campaignWideFields = ['start_date', 'end_date', 'report_title', 'custom_1', 'custom_2'];
$fromCustomerFields = ['client_name', 'name', 'first_name', 'last_name', 'email', 'phone', 'shop_name', 'site_name',
    'company', 'address_line1', 'address_line2', 'city', 'state', 'pincode', 'country', 'full_address',
    'last_order_number', 'last_order_total', 'last_order_status', 'order_number', 'order_status', 'order_total'];
?>
<link rel="stylesheet" href="<?= base_url('assets/admin/css/whatsapp-cloud.css?v=' . (@filemtime(FCPATH . 'assets/admin/css/whatsapp-cloud.css') ?: '20261211')) ?>">
<?php
$page_title = 'New WhatsApp Campaign';
$page_subtitle = 'Choose an approved template, map any campaign-wide values, and pick your audience.';
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    ['label' => 'Campaigns', 'url' => site_url('admin/whatsapp/campaigns')],
    'New Campaign',
];
$page_actions = '<a class="btn btn-sm btn-light" href="' . site_url('admin/whatsapp/campaigns') . '"><i class="mdi mdi-arrow-left me-1"></i>All campaigns</a>';
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>

<?php if (empty($ready)): ?>
<div class="alert alert-warning">Connect Meta Cloud API before sending. You can still save a draft audience.</div>
<?php endif; ?>

<form class="card sk-table-card" method="post" enctype="multipart/form-data" action="<?= site_url('admin/whatsapp/campaigns/save') ?>" id="waCampaignForm">
  <div class="card-body">
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Campaign name</label>
        <input type="text" name="name" class="form-control" required placeholder="Weekly SEO report">
      </div>
      <div class="col-md-6">
        <label class="form-label">Template (Meta APPROVED only)</label>
        <select name="template_id" id="waCampTpl" class="form-select" required>
          <option value="">Choose template</option>
          <?php foreach ($templates as $t):
            $st = strtoupper((string)($t['status'] ?? ''));
            $approved = $st === 'APPROVED';
            $effKind = sk_wa_cloud_template_kind($t);
          ?>
            <option value="<?= (int)$t['id'] ?>" <?= $selected === (int)$t['id'] ? 'selected' : '' ?>
                    <?= $approved ? '' : 'disabled' ?>
                    data-body="<?= htmlspecialchars(json_encode((string)($t['body_text'] ?? ''), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES) ?>"
                    data-map="<?= htmlspecialchars(json_encode(sk_wa_cloud_decode_variable_map($t['variable_map'] ?? ''), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES) ?>"
                    data-status="<?= htmlspecialchars($t['status'] ?? '') ?>"
                    data-kind="<?= htmlspecialchars($effKind) ?>"
                    data-media="<?= htmlspecialchars((string)($t['media_url'] ?? '')) ?>">
              <?= htmlspecialchars($t['name']) ?> · <?= htmlspecialchars($effKind) ?> · <?= htmlspecialchars($t['status']) ?>
              <?= $approved ? '' : ' (waiting approval)' ?>
            </option>
          <?php endforeach; ?>
        </select>
        <div class="form-text">Templates must be APPROVED by Meta. Open Templates → Refresh status if still PENDING.</div>
      </div>
      <div class="col-12">
        <div class="wa-camp-preview" id="waCampPreview">Select a template to see mapped fields.</div>
      </div>
      <div class="col-12" id="waCampMediaWrap" style="display:none;">
        <label class="form-label" id="waCampMediaLabel">Campaign media (optional override)</label>
        <div class="small text-muted mb-1 d-none" id="waCampTplMedia">
          Template file: <a href="#" id="waCampTplMediaLink" target="_blank" rel="noopener">open</a>
          — leave empty to send this file, or upload a new one for this campaign only.
        </div>
        <input type="file" name="media" id="waCampMedia" class="form-control" accept=".pdf,application/pdf">
        <div class="form-text" id="waCampMediaHint">Same idea as image templates: sample file on the template for Meta approval; replace at send time for this campaign.</div>
        <div class="alert alert-warning py-2 small mt-2 mb-0 d-none" id="waCampMediaNeed">Upload a Campaign PDF for this document template (or choose CSV with pdf_url).</div>
      </div>
      <div class="col-12" id="waCampVarsWrap" style="display:none;">
        <label class="form-label">Campaign-wide field values</label>
        <p class="small text-muted mb-2">Only fields that are the same for every recipient (e.g. start/end date). Client name and other customer fields are filled automatically from each selected customer.</p>
        <div class="row g-2" id="waCampVars"></div>
      </div>
      <div class="col-12">
        <label class="form-label">Audience</label>
        <div class="d-flex flex-wrap gap-3">
          <label class="form-check">
            <input class="form-check-input" type="radio" name="audience" value="all" id="audAll" checked>
            <span class="form-check-label">All customers with a phone (<?= (int)($customer_count ?? 0) ?>)</span>
          </label>
          <label class="form-check">
            <input class="form-check-input" type="radio" name="audience" value="selected" id="audSel">
            <span class="form-check-label">Selected customers (<?= count($customers ?? []) ?> listed)</span>
          </label>
          <label class="form-check">
            <input class="form-check-input" type="radio" name="audience" value="csv" id="audCsv">
            <span class="form-check-label">CSV (dynamic PDF per client)</span>
          </label>
        </div>
        <?php if ((int)($customer_count ?? 0) < 1): ?>
          <div class="alert alert-warning mt-2 mb-0 py-2 small">
            No customers with a phone were found for this shop.
            Add a phone on <a href="<?= site_url('admin/customers') ?>">Customers</a>, then reload this page.
          </div>
        <?php endif; ?>
      </div>
      <div class="col-12" id="waCsvWrap" style="display:none;">
        <label class="form-label">Audience CSV</label>
        <input type="file" name="audience_csv" class="form-control" accept=".csv,text/csv">
        <div class="form-text">
          Columns: <code>phone,client_name,start_date,end_date,pdf_url,custom_1</code>.
          <code>pdf_url</code> can be an HTTPS link to that client’s report PDF (dynamic attachment).
          Example preview filename: <code>ABC_Weekly_SEO_Report.pdf</code>.
        </div>
      </div>
    </div>

    <div id="waCustWrap" class="mt-3">
      <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
        <strong class="me-1">Customers with phone</strong>
        <input type="search" id="waCustFilter" class="form-control form-control-sm" style="max-width:280px" placeholder="Filter this list">
        <label class="form-check mb-0">
          <input class="form-check-input" type="checkbox" id="waCustAll">
          <span class="form-check-label">Select visible</span>
        </label>
        <span class="small text-muted" id="waCustPicked">0 selected</span>
      </div>
      <div class="wa-audience">
        <table class="wa-audience-table mb-0">
          <thead>
            <tr>
              <th></th>
              <th>Name</th>
              <th>Phone</th>
              <th>Email</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($customers as $u):
              $custName = trim((string)($u['name'] ?? ''));
              $custPhone = trim((string)($u['phone'] ?? ''));
              $custEmail = trim((string)($u['email'] ?? ''));
            ?>
            <tr class="wa-cust-row">
              <td><input type="checkbox" class="form-check-input wa-cust-cb" name="customer_ids[]" value="<?= (int)$u['id'] ?>"></td>
              <td><?= $custName !== '' ? htmlspecialchars($custName) : '—' ?></td>
              <td><?= $custPhone !== '' ? htmlspecialchars($custPhone) : '—' ?></td>
              <td><?= $custEmail !== '' ? htmlspecialchars($custEmail) : '—' ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($customers)): ?>
            <tr><td colspan="4" class="text-muted">No customers with a phone number for this shop.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
      <div class="form-text">Showing up to 250 customers. Tick “Selected customers” above to send only checked rows; otherwise “All with a phone” is used.</div>
    </div>
  </div>
  <div class="card-footer d-flex flex-wrap gap-2">
    <button class="btn btn-light border" name="send_now" value="0">Save draft</button>
    <button class="btn btn-primary" name="send_now" value="1" <?= empty($ready) ? 'disabled' : '' ?>><i class="mdi mdi-send me-1"></i>Save and send</button>
  </div>
</form>
<script>
(function () {
  var modules = <?= json_encode($modules, JSON_UNESCAPED_UNICODE) ?>;
  var campaignWideFields = <?= json_encode($campaignWideFields, JSON_UNESCAPED_UNICODE) ?>;
  var fromCustomerFields = <?= json_encode($fromCustomerFields, JSON_UNESCAPED_UNICODE) ?>;
  var sel = document.getElementById('waCampTpl');
  var preview = document.getElementById('waCampPreview');
  var mediaWrap = document.getElementById('waCampMediaWrap');
  var mediaLabel = document.getElementById('waCampMediaLabel');
  var mediaInput = document.getElementById('waCampMedia');
  var mediaHint = document.getElementById('waCampMediaHint');
  var varsWrap = document.getElementById('waCampVarsWrap');
  var varsEl = document.getElementById('waCampVars');

  function showPreview() {
    var opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) {
      preview.textContent = 'Select a template to see mapped fields.';
      mediaWrap.style.display = 'none';
      varsWrap.style.display = 'none';
      return;
    }
    var body = '';
    var map = {};
    var kind = opt.getAttribute('data-kind') || 'text';
    try { body = JSON.parse(opt.getAttribute('data-body') || '""') || ''; } catch (e) { body = ''; }
    try { map = JSON.parse(opt.getAttribute('data-map') || '{}') || {}; } catch (e) { map = {}; }
    var found = [];
    var re = /\{\{\s*(\d+)\s*\}\}/g, m;
    while ((m = re.exec(body))) {
      var n = parseInt(m[1], 10);
      if (n > 0 && found.indexOf(n) === -1) found.push(n);
    }
    found.sort(function (a, b) { return a - b; });
    if (!found.length) {
      preview.innerHTML = '<span class="text-muted">This template has no {{n}} variables. Status: ' + (opt.getAttribute('data-status') || '') + '</span>';
    } else {
      preview.innerHTML = found.map(function (n) {
        var field = map[String(n)] || '';
        var label = field && modules[field] ? modules[field].label : (field || 'not mapped');
        var src = fromCustomerFields.indexOf(field) >= 0
          ? ' <span class="text-success">(from customer)</span>'
          : (campaignWideFields.indexOf(field) >= 0 ? ' <span class="text-muted">(campaign-wide)</span>' : '');
        return '<span class="badge badge-label-secondary me-1 mb-1">{{' + n + '}} → ' + label + src + '</span>';
      }).join(' ');
    }

    var mediaNeed = document.getElementById('waCampMediaNeed');
    var tplMediaBox = document.getElementById('waCampTplMedia');
    var tplMediaLink = document.getElementById('waCampTplMediaLink');
    if (kind === 'document' || kind === 'image' || kind === 'video') {
      mediaWrap.style.display = '';
      var tplMedia = (opt.getAttribute('data-media') || '').trim();
      var hasTplMedia = !!tplMedia;
      if (tplMediaBox && tplMediaLink) {
        if (hasTplMedia) {
          tplMediaBox.classList.remove('d-none');
          tplMediaLink.href = tplMedia;
          tplMediaLink.textContent = kind === 'document' ? 'Open template PDF' : (kind === 'video' ? 'Open template video' : 'Open template image');
        } else {
          tplMediaBox.classList.add('d-none');
          tplMediaLink.removeAttribute('href');
        }
      }
      if (kind === 'document') {
        mediaLabel.textContent = hasTplMedia
          ? 'Campaign PDF — optional override (same as image)'
          : 'Campaign PDF *';
        mediaInput.setAttribute('accept', '.pdf,application/pdf');
        mediaHint.textContent = hasTplMedia
          ? 'Like images: template keeps the sample PDF for Meta. Upload a new PDF here to send a different report for this campaign. Leave empty to reuse the template PDF. Or use CSV pdf_url per client.'
          : 'Required for all/selected customers (PDF is not from the customer table). Or use CSV with pdf_url.';
        if (mediaNeed) mediaNeed.classList.toggle('d-none', hasTplMedia);
        mediaInput.required = !hasTplMedia;
      } else if (kind === 'video') {
        mediaLabel.textContent = hasTplMedia
          ? 'Campaign video — optional override (same as image/PDF)'
          : 'Campaign video *';
        mediaInput.setAttribute('accept', 'video/mp4,video/3gpp,.mp4,.3gp,.mov');
        mediaHint.textContent = hasTplMedia
          ? 'Like images/PDF: template keeps the sample video for Meta. Upload a new MP4 here for this campaign, or leave empty to reuse the template video.'
          : 'Required: upload an MP4/3GP video for this campaign (or save one on the template first).';
        if (mediaNeed) {
          mediaNeed.textContent = 'Upload a Campaign video for this VIDEO template.';
          mediaNeed.classList.toggle('d-none', hasTplMedia);
        }
        var csvOn = !!(document.getElementById('audCsv') && document.getElementById('audCsv').checked);
        mediaInput.required = !hasTplMedia && !csvOn;
      } else {
        mediaLabel.textContent = hasTplMedia
          ? 'Campaign image — optional override'
          : 'Campaign image *';
        mediaInput.setAttribute('accept', 'image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp');
        mediaHint.textContent = hasTplMedia
          ? 'Leave empty to use the template image, or upload a new one for this campaign only.'
          : 'Required: upload an image for this campaign (or save one on the template first).';
        if (mediaNeed) {
          mediaNeed.textContent = 'Upload a Campaign image for this IMAGE template.';
          mediaNeed.classList.toggle('d-none', hasTplMedia);
        }
        var csvOnImg = !!(document.getElementById('audCsv') && document.getElementById('audCsv').checked);
        mediaInput.required = !hasTplMedia && !csvOnImg;
      }
    } else {
      mediaWrap.style.display = 'none';
      if (mediaNeed) mediaNeed.classList.add('d-none');
      if (tplMediaBox) tplMediaBox.classList.add('d-none');
      mediaInput.required = false;
    }

    var needed = [];
    found.forEach(function (n) {
      var field = map[String(n)] || '';
      if (field && campaignWideFields.indexOf(field) !== -1 && needed.indexOf(field) === -1) {
        needed.push(field);
      }
    });
    varsEl.innerHTML = '';
    if (needed.length) {
      varsWrap.style.display = '';
      needed.forEach(function (field) {
        var label = modules[field] ? modules[field].label : field;
        var col = document.createElement('div');
        col.className = 'col-md-4';
        col.innerHTML = '<label class="form-label small">' + label + '</label>' +
          '<input type="text" class="form-control form-control-sm" name="var_overrides[' + field + ']" placeholder="' + label + '">';
        varsEl.appendChild(col);
      });
    } else {
      varsWrap.style.display = 'none';
    }
  }
  sel.addEventListener('change', showPreview);
  showPreview();

  var audAll = document.getElementById('audAll');
  var audSel = document.getElementById('audSel');
  var audCsv = document.getElementById('audCsv');
  var wrap = document.getElementById('waCustWrap');
  var csvWrap = document.getElementById('waCsvWrap');
  var filter = document.getElementById('waCustFilter');
  var all = document.getElementById('waCustAll');
  var picked = document.getElementById('waCustPicked');
  function syncAud() {
    // Keep the customer table visible so the audience is always reviewable.
    wrap.style.display = audCsv.checked ? 'none' : '';
    csvWrap.style.display = audCsv.checked ? '' : 'none';
    document.querySelectorAll('.wa-cust-cb').forEach(function (cb) {
      cb.disabled = !audSel.checked;
    });
    if (all) all.disabled = !audSel.checked;
    // CSV / template media can cover header — don't block when override not needed.
    var opt = sel.options[sel.selectedIndex];
    var kind = opt && opt.value ? (opt.getAttribute('data-kind') || 'text') : 'text';
    var hasTplMedia = !!(opt && (opt.getAttribute('data-media') || '').trim());
    if (kind === 'document' || kind === 'image' || kind === 'video') {
      mediaInput.required = !audCsv.checked && !hasTplMedia;
    }
  }
  audAll.addEventListener('change', syncAud);
  audSel.addEventListener('change', syncAud);
  audCsv.addEventListener('change', syncAud);
  syncAud();

  function rows() { return Array.prototype.slice.call(document.querySelectorAll('.wa-cust-row')); }
  function countPicked() {
    var n = document.querySelectorAll('.wa-cust-cb:checked').length;
    picked.textContent = n + ' selected';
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
      var cb = tr.querySelector('.wa-cust-cb');
      if (cb) cb.checked = all.checked;
    });
    countPicked();
  });
  document.querySelectorAll('.wa-cust-cb').forEach(function (cb) {
    cb.addEventListener('change', countPicked);
  });
})();
</script>
