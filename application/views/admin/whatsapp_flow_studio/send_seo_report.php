<?php
$flows = $flows ?? [];
$ready = !empty($ready);
?>
<link rel="stylesheet" href="<?= base_url('assets/admin/css/whatsapp-cloud.css') ?>">
<style>
.sf-wrap{--sf-accent:#00a884;--sf-line:#e4e6eb;--sf-muted:#65676b}
.sf-card{background:#fff;border:1px solid var(--sf-line);border-radius:14px;padding:18px}
.sf-phone{width:300px;max-width:100%;background:#111b21;border-radius:24px;padding:10px;margin:0 auto}
.sf-phone-screen{background:#efeae2;border-radius:18px;overflow:hidden;min-height:420px}
.sf-phone-head{background:#128c7e;color:#fff;padding:12px 14px;font-weight:700;font-size:.9rem}
.sf-phone-body{padding:12px;display:flex;flex-direction:column;gap:8px}
.sf-b{background:#fff;border-radius:10px;padding:10px 12px;box-shadow:0 1px 1px rgba(0,0,0,.04)}
.sf-b .t{font-size:.62rem;text-transform:uppercase;letter-spacing:.04em;color:var(--sf-muted);margin-bottom:3px}
.sf-b.h{font-size:1.05rem;font-weight:700}
.sf-b.s{font-size:.9rem;font-weight:600}
.sf-b.p{font-size:.86rem;color:#374151;white-space:pre-wrap}
.sf-b.c{font-size:.75rem;color:#6b7280}
.sf-b.a{color:#027eb5;font-weight:600;text-decoration:underline}
.sf-foot{background:var(--sf-accent);color:#fff;border-radius:22px;text-align:center;padding:11px;font-weight:700;margin-top:6px}
.sf-modal .modal-dialog{max-width:920px}
.sf-field-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}
@media(max-width:768px){.sf-field-grid{grid-template-columns:1fr}}
</style>

<div class="sf-wrap">
  <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
    <div>
      <h5 class="sk-page-title mb-0"><i class="bi bi-send me-2" style="color:var(--sf-accent)"></i>Send Flow</h5>
      <div class="small text-muted">One-off send. For bulk with customer auto-fill use <a href="<?= site_url('admin/whatsapp/flow-campaigns') ?>">Flow campaigns</a>.</div>
    </div>
    <div class="d-flex gap-2">
      <a class="btn btn-sm btn-outline-primary" href="<?= site_url('admin/whatsapp/flow-campaigns/add') ?>">Flow campaign</a>
      <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('admin/whatsapp/flow-studio') ?>">Back</a>
    </div>
  </div>

  <?php if ($this->session->flashdata('success')): ?>
    <div class="alert alert-success"><?= htmlspecialchars($this->session->flashdata('success')) ?></div>
  <?php endif; ?>
  <?php if ($this->session->flashdata('error')): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($this->session->flashdata('error')) ?></div>
  <?php endif; ?>
  <?php if (!$ready): ?>
    <div class="alert alert-warning">Connect an active WhatsApp number before sending.</div>
  <?php endif; ?>

  <div class="sf-card mb-3">
    <label class="form-label fw-semibold">Select Flow</label>
    <select id="sfFlowSelect" class="form-select" <?= $ready ? '' : 'disabled' ?>>
      <option value="">— Choose a published Flow —</option>
      <?php foreach ($flows as $f): ?>
        <?php
          $st = strtoupper((string)($f['meta_status'] ?? 'DRAFT'));
          $meta = trim((string)($f['meta_flow_id'] ?? ''));
          $label = $f['name'] . ($meta !== '' ? ' · ' . $st : ' · no Meta ID');
        ?>
        <option value="<?= (int)$f['id'] ?>"
                data-status="<?= htmlspecialchars($st) ?>"
                data-meta="<?= htmlspecialchars($meta) ?>"
                <?= $meta === '' ? 'disabled' : '' ?>>
          <?= htmlspecialchars($label) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <div class="form-text">Selecting a Flow opens the send preview. Flows without a Meta ID must be published first.</div>
  </div>

  <details class="sf-card">
    <summary class="fw-semibold" style="cursor:pointer">Bulk CSV (SEO campaigns)</summary>
    <form method="post" enctype="multipart/form-data" class="mt-3" action="<?= site_url('admin/whatsapp/flow-studio/send-seo-report') ?>">
      <label class="form-label">CSV file</label>
      <input type="file" name="audience_csv" class="form-control" accept=".csv,text/csv" required>
      <div class="form-text mb-3">
        Columns: <code>phone,client_name,start_date,end_date,pdf_url,shop_name,website</code>
      </div>
      <button class="btn btn-outline-success btn-sm" type="submit">Send CSV batch</button>
    </form>
  </details>
</div>

<!-- Send modal -->
<div class="modal fade sf-modal" id="sfSendModal" tabindex="-1" role="dialog"
     aria-modal="true" aria-labelledby="sfModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div>
          <h5 class="modal-title mb-0" id="sfModalTitle">Send Flow</h5>
          <div class="small text-muted" id="sfModalSub"></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-5">
            <div class="sf-phone">
              <div class="sf-phone-screen">
                <div class="sf-phone-head" id="sfPhoneHead">Flow</div>
                <div class="sf-phone-body" id="sfPhoneBody"></div>
              </div>
            </div>
          </div>
          <div class="col-md-7">
            <div class="mb-3">
              <label class="form-label">Load from customers table</label>
              <div class="input-group">
                <input type="text" class="form-control" id="sfCustSearch" placeholder="Search name / phone / email" autocomplete="off">
                <button type="button" class="btn btn-outline-secondary" id="sfCustSearchBtn">Search</button>
              </div>
              <select class="form-select mt-2" id="sfCustSelect" size="4">
                <option value="">— Search then pick a customer —</option>
              </select>
              <div class="form-text">Fills name, phone, address fields used in this Flow.</div>
            </div>
            <div class="mb-3">
              <label class="form-label">Customer WhatsApp number</label>
              <input type="text" class="form-control" id="sfPhone" placeholder="e.g. 60123456789" required>
            </div>
            <div class="sf-field-grid" id="sfFields"></div>
            <div id="sfPdfBox" class="mt-3 d-none">
              <label class="form-label fw-semibold">PDF report</label>
              <input type="file" class="form-control" id="sfPdfFile" accept="application/pdf,.pdf">
              <div class="form-text">Optional. Report details show inside WhatsApp first. Upload a PDF for the optional PDF page, or paste an HTTPS URL.</div>
              <div class="mt-2 small text-muted" id="sfPdfStatus"></div>
            </div>
            <div id="sfAlert" class="alert mt-3 d-none mb-0"></div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-success" id="sfConfirmSend">
          <i class="bi bi-send me-1"></i> Confirm &amp; send
        </button>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  var previewUrl = <?= json_encode(site_url('admin/whatsapp/flow-studio/send-preview')) ?>;
  var uploadUrl = <?= json_encode(site_url('admin/whatsapp/flow-studio/send-upload-pdf')) ?>;
  var sendUrl = <?= json_encode(site_url('admin/whatsapp/flow-studio/send-one')) ?>;
  var custSearchUrl = <?= json_encode(site_url('admin/whatsapp/flow-studio/send-customers')) ?>;
  var custLoadUrl = <?= json_encode(site_url('admin/whatsapp/flow-studio/send-customer')) ?>;
  var select = document.getElementById('sfFlowSelect');
  var modalEl = document.getElementById('sfSendModal');
  var modal = window.bootstrap ? new bootstrap.Modal(modalEl, { focus: true }) : null;
  var fromCustomerKeys = ['client_name','name','customer_name','first_name','last_name','email','customer_email','phone','customer_phone','shop_name','site_name','company','company_name','address_line1','address_line2','city','state','pincode','country','full_address','last_order_number','last_order_total','last_order_status','order_number','order_status','order_total'];
  var state = { flowId: 0, preview: null, examples: {}, customerLoaded: false };

  function blurIfInsideModal() {
    var active = document.activeElement;
    if (active && modalEl.contains(active)) {
      active.blur();
    }
  }

  function revealModalA11y() {
    modalEl.removeAttribute('aria-hidden');
    modalEl.setAttribute('aria-modal', 'true');
    modalEl.removeAttribute('inert');
  }

  function hideModalA11y() {
    blurIfInsideModal();
    modalEl.setAttribute('aria-hidden', 'true');
    modalEl.removeAttribute('aria-modal');
    if ('inert' in HTMLElement.prototype) {
      modalEl.inert = true;
    }
  }

  // Prevent Chrome "aria-hidden on focused descendant" when Bootstrap toggles the dialog
  modalEl.addEventListener('show.bs.modal', function () {
    revealModalA11y();
    if (document.activeElement === select) {
      select.blur();
    }
  });
  modalEl.addEventListener('shown.bs.modal', function () {
    revealModalA11y();
    var focusEl = document.getElementById('sfPhone') || modalEl.querySelector('.btn-close');
    if (focusEl && typeof focusEl.focus === 'function') {
      focusEl.focus();
    }
  });
  modalEl.addEventListener('hide.bs.modal', function () {
    blurIfInsideModal();
  });
  modalEl.addEventListener('hidden.bs.modal', function () {
    hideModalA11y();
    select.value = '';
    if (select && typeof select.focus === 'function') {
      select.focus();
    }
  });

  // Start hidden for a11y (also before first open)
  hideModalA11y();

  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
  }
  function fillText(tpl, data) {
    return String(tpl || '').replace(/\$\{data\.([a-zA-Z0-9_]+)\}/g, function (_, k) {
      return data[k] != null && data[k] !== '' ? String(data[k]) : '${data.' + k + '}';
    });
  }
  function collectData() {
    var data = {};
    document.querySelectorAll('#sfFields [data-key]').forEach(function (inp) {
      data[inp.getAttribute('data-key')] = inp.value;
    });
    return data;
  }
  function showAlert(ok, msg) {
    var box = document.getElementById('sfAlert');
    box.className = 'alert mt-3 mb-0 ' + (ok ? 'alert-success' : 'alert-danger');
    box.textContent = msg;
    box.classList.remove('d-none');
  }
  function renderPreview() {
    var data = collectData();
    var p = state.preview || {};
    document.getElementById('sfPhoneHead').textContent = p.title || 'Flow';
    var body = document.getElementById('sfPhoneBody');
    body.innerHTML = '';
    (p.preview_blocks || []).forEach(function (b) {
      if (b.type === 'Footer') {
        var f = document.createElement('div');
        f.className = 'sf-foot';
        f.textContent = fillText(b.text || 'Continue', data);
        body.appendChild(f);
        return;
      }
      var d = document.createElement('div');
      d.className = 'sf-b';
      var cls = b.type === 'TextHeading' ? 'h' : (b.type === 'TextSubheading' ? 's' : (b.type === 'TextCaption' ? 'c' : (b.type === 'EmbeddedLink' ? 'a' : 'p')));
      d.innerHTML = '<div class="t">' + esc(b.type) + '</div><div class="' + cls + '">' + esc(fillText(b.text || '', data)) + '</div>';
      body.appendChild(d);
    });
    if (!(p.preview_blocks || []).length) {
      body.innerHTML = '<div class="text-muted small p-3">No preview blocks on the first screen.</div>';
    }
  }
  function isFromCustomer(k) {
    return fromCustomerKeys.indexOf(k) >= 0;
  }
  function buildFields(preview) {
    var wrap = document.getElementById('sfFields');
    wrap.innerHTML = '';
    state.customerLoaded = false;
    var fields = preview.fields || {};
    var keys = Object.keys(fields);
    if (!keys.length) {
      wrap.innerHTML = '<div class="text-muted small">This Flow has no dynamic data fields.</div>';
    }
    keys.forEach(function (k) {
      var ex = (fields[k] && fields[k].example) || '';
      var fromCust = isFromCustomer(k);
      var isPdf = (k === 'pdf_url' || k === 'pdf_label');
      var div = document.createElement('div');
      if (fromCust) {
        div.innerHTML = '<label class="form-label small mb-1">' + esc(k)
          + ' <span class="text-success">(from customer)</span></label>'
          + '<input type="text" class="form-control form-control-sm" data-key="' + esc(k) + '" data-from-customer="1" value="" placeholder="Pick a customer below" readonly>';
      } else if (isPdf) {
        div.innerHTML = '<label class="form-label small mb-1">' + esc(k)
          + ' <span class="text-warning">(campaign PDF)</span></label>'
          + '<input type="text" class="form-control form-control-sm" data-key="' + esc(k) + '" value="">';
      } else {
        div.innerHTML = '<label class="form-label small mb-1">' + esc(k)
          + ' <span class="text-muted">(campaign-wide)</span></label>'
          + '<input type="text" class="form-control form-control-sm" data-key="' + esc(k) + '" value="' + esc(ex) + '">';
      }
      wrap.appendChild(div);
    });
    wrap.querySelectorAll('input').forEach(function (inp) {
      inp.addEventListener('input', renderPreview);
    });
    var pdfBox = document.getElementById('sfPdfBox');
    if (preview.needs_pdf) {
      pdfBox.classList.remove('d-none');
    } else {
      pdfBox.classList.add('d-none');
    }
  }

  select.addEventListener('change', function () {
    var id = parseInt(select.value, 10) || 0;
    if (!id) return;
    fetch(previewUrl + '/' + id, {
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!j.ok) {
          alert(j.error || 'Could not load Flow');
          select.value = '';
          return;
        }
        state.flowId = j.flow.id;
        state.preview = j.preview;
        state.examples = j.preview.examples || {};
        document.getElementById('sfModalTitle').textContent = 'Send: ' + (j.flow.name || 'Flow');
        document.getElementById('sfModalSub').textContent = (j.flow.meta_status || 'DRAFT')
          + (j.flow.meta_flow_id ? ' · Meta ' + j.flow.meta_flow_id : '');
        document.getElementById('sfAlert').classList.add('d-none');
        document.getElementById('sfPdfStatus').textContent = '';
        document.getElementById('sfPdfFile').value = '';
        buildFields(j.preview);
        renderPreview();
        if (document.activeElement === select) {
          select.blur();
        }
        if (modal) {
          modal.show();
        } else {
          revealModalA11y();
          modalEl.style.display = 'block';
          modalEl.classList.add('show');
          var focusEl = document.getElementById('sfPhone');
          if (focusEl) focusEl.focus();
        }
      })
      .catch(function (e) {
        alert(e.message || 'Load failed');
        select.value = '';
      });
  });

  function applyCustomerData(data, phoneHint) {
    state.customerLoaded = true;
    Object.keys(data || {}).forEach(function (k) {
      var inp = document.querySelector('#sfFields [data-key="' + k + '"]');
      if (inp && data[k] != null && String(data[k]) !== '') {
        inp.value = String(data[k]);
      }
    });
    // Map common aliases into existing SEO fields
    var aliases = {
      client_name: data.customer_name || data.client_name || data.name,
      name: data.customer_name || data.name,
      phone: data.customer_phone || data.phone,
      email: data.customer_email || data.email,
      company: data.company_name || data.company
    };
    Object.keys(aliases).forEach(function (k) {
      var inp = document.querySelector('#sfFields [data-key="' + k + '"]');
      if (inp && aliases[k]) inp.value = aliases[k];
    });
    // Lock customer-mapped inputs after load
    document.querySelectorAll('#sfFields [data-from-customer="1"]').forEach(function (inp) {
      inp.readOnly = true;
    });
    if (phoneHint) {
      document.getElementById('sfPhone').value = phoneHint;
    } else if (data.customer_phone) {
      document.getElementById('sfPhone').value = data.customer_phone;
    }
    renderPreview();
  }

  function searchCustomers() {
    var q = document.getElementById('sfCustSearch').value.trim();
    var sel = document.getElementById('sfCustSelect');
    sel.innerHTML = '<option value="">Searching…</option>';
    fetch(custSearchUrl + '?q=' + encodeURIComponent(q), {
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        sel.innerHTML = '';
        if (!j.ok || !(j.customers || []).length) {
          sel.innerHTML = '<option value="">No customers found</option>';
          return;
        }
        sel.appendChild(new Option('— Pick a customer —', ''));
        (j.customers || []).forEach(function (c) {
          sel.appendChild(new Option(c.label || (c.name + ' · ' + c.phone), String(c.id)));
        });
      })
      .catch(function () {
        sel.innerHTML = '<option value="">Search failed</option>';
      });
  }

  document.getElementById('sfCustSearchBtn').addEventListener('click', searchCustomers);
  document.getElementById('sfCustSearch').addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { e.preventDefault(); searchCustomers(); }
  });
  document.getElementById('sfCustSelect').addEventListener('change', function () {
    var id = parseInt(this.value, 10) || 0;
    if (!id) return;
    fetch(custLoadUrl + '/' + id, {
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!j.ok) {
          showAlert(false, j.error || 'Could not load customer');
          return;
        }
        applyCustomerData(j.data || {}, (j.customer && j.customer.phone) || '');
        showAlert(true, 'Loaded ' + ((j.customer && j.customer.name) || 'customer') + ' from customer table (name/phone/address auto). Enter only campaign-wide values + PDF.');
      })
      .catch(function (e) {
        showAlert(false, e.message || 'Load failed');
      });
  });

  document.getElementById('sfPdfFile').addEventListener('change', function () {
    var file = this.files && this.files[0];
    if (!file) return;
    var st = document.getElementById('sfPdfStatus');
    st.textContent = 'Uploading…';
    var fd = new FormData();
    fd.append('pdf', file);
    fd.append('ajax', '1');
    fetch(uploadUrl, {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!j.ok) {
          st.textContent = j.error || 'Upload failed';
          showAlert(false, j.error || 'PDF upload failed');
          return;
        }
        st.textContent = 'Uploaded: ' + (j.pdf_label || 'PDF');
        var urlInp = document.querySelector('#sfFields [data-key="pdf_url"]');
        if (urlInp) urlInp.value = j.pdf_url || '';
        var labelInp = document.querySelector('#sfFields [data-key="pdf_label"]');
        if (labelInp && j.pdf_label) labelInp.value = j.pdf_label;
        renderPreview();
        showAlert(true, 'PDF ready — confirm values then send.');
      })
      .catch(function (e) {
        st.textContent = e.message || 'Upload failed';
      });
  });

  document.getElementById('sfConfirmSend').addEventListener('click', function () {
    var phone = document.getElementById('sfPhone').value.trim();
    if (!phone) {
      showAlert(false, 'Enter customer WhatsApp number.');
      return;
    }
    var data = collectData();
    // PDF is optional — report details show inside WhatsApp even without a PDF URL.
    if (state.preview && state.preview.needs_pdf && !state.preview.pdf_optional) {
      var pdf = (data.pdf_url || '').trim();
      if (!/^https:\/\//i.test(pdf)) {
        showAlert(false, 'Upload a PDF or paste an https:// PDF URL first.');
        return;
      }
    }
    if (!confirm('Send this Flow to ' + phone + '?')) return;
    var btn = document.getElementById('sfConfirmSend');
    btn.disabled = true;
    var old = btn.innerHTML;
    btn.innerHTML = 'Sending…';
    var fd = new FormData();
    fd.append('flow_id', String(state.flowId));
    fd.append('phone', phone);
    fd.append('ajax', '1');
    Object.keys(data).forEach(function (k) {
      fd.append('data[' + k + ']', data[k]);
    });
    fetch(sendUrl, {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j.ok) {
          showAlert(true, j.message || 'Sent');
        } else {
          showAlert(false, j.error || 'Send failed');
        }
      })
      .catch(function (e) {
        showAlert(false, e.message || 'Send failed');
      })
      .finally(function () {
        btn.disabled = false;
        btn.innerHTML = old;
      });
  });
})();
</script>
