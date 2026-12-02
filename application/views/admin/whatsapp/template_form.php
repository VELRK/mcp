<?php
$row = $row ?? null;
$id = (int)($row['id'] ?? 0);
$modules = $customer_modules ?? sk_wa_cloud_customer_modules();
$savedMap = sk_wa_cloud_decode_variable_map($row['variable_map'] ?? '');
$groups = [];
foreach ($modules as $key => $mod) {
    $groups[$mod['group']][$key] = $mod;
}
$kindNow = (string)($row['kind'] ?? 'text');
$mediaUrl = trim((string)($row['media_url'] ?? ''));
if ($mediaUrl !== '' && !preg_match('#^(https?:)?//#i', $mediaUrl) && strpos($mediaUrl, '/') === 0) {
    $mediaUrlAbs = rtrim(base_url(), '/') . $mediaUrl;
} elseif ($mediaUrl !== '' && !preg_match('#^(https?:)?//#i', $mediaUrl)) {
    $mediaUrlAbs = base_url(ltrim($mediaUrl, '/'));
} else {
    $mediaUrlAbs = $mediaUrl;
}
$mediaExt = strtolower(pathinfo(parse_url($mediaUrlAbs, PHP_URL_PATH) ?: $mediaUrlAbs, PATHINFO_EXTENSION));
?>
<link rel="stylesheet" href="<?= base_url('assets/admin/css/whatsapp-cloud.css') ?>">
<style>
.wa-tpl-preview{margin-top:10px;padding:10px;border:1px solid var(--bs-border-color,#e4e6eb);border-radius:10px;background:var(--bs-tertiary-bg,#f8f9fa);max-width:420px}
.wa-tpl-preview[hidden]{display:none!important}
.wa-tpl-preview img{max-width:100%;max-height:220px;border-radius:8px;display:block;object-fit:contain;background:var(--bs-body-bg,#fff)}
.wa-tpl-preview video{max-width:100%;max-height:220px;border-radius:8px;display:block;background:#111}
.wa-tpl-preview .wa-tpl-doc{display:flex;align-items:center;gap:10px;padding:8px 4px}
.wa-tpl-preview .wa-tpl-doc i{font-size:1.6rem;color:#dc3545}
.wa-tpl-preview .wa-tpl-cap{font-size:.75rem;color:var(--bs-secondary-color,#6c757d);margin-top:6px;word-break:break-all}
</style>
<?php
$page_title = $row ? 'Edit Template' : 'New Template';
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    ['label' => 'Templates', 'url' => site_url('admin/whatsapp/templates' . (!empty($vendor_id) ? '?vendor_id='.(int)$vendor_id : ''))],
    $page_title,
];
$this->load->view('admin/partials/page_title', compact('page_title', 'breadcrumb'));
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <span class="text-muted small">Create or update a Meta WhatsApp template and map customer variables.</span>
  <a class="btn btn-sm btn-light border" href="<?= site_url('admin/whatsapp/templates') ?><?= !empty($vendor_id) ? '?vendor_id='.(int)$vendor_id : '' ?>">Back to Templates</a>
</div>

<form class="card sk-table-card" method="post" enctype="multipart/form-data"
      action="<?= site_url($id ? 'admin/whatsapp/templates/save/'.$id : 'admin/whatsapp/templates/save') ?>">
  <?php if (!empty($vendor_id)): ?>
  <input type="hidden" name="vendor_id" value="<?= (int)$vendor_id ?>">
  <?php endif; ?>
  <input type="hidden" name="variable_map" id="variableMap" value="<?= htmlspecialchars(json_encode($savedMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">
  <div class="card-body">
    <div class="alert alert-light border small mb-3">
      Meta must <strong>approve</strong> every template before campaigns can send it.
      Save submits to Meta → status <code>PENDING</code> → refresh until <code>APPROVED</code>.
      Body is plain text only (no HTML). One header: text, image, video, <strong>or</strong> PDF — not both image and PDF.
    </div>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Template name</label>
        <input type="text" name="name" class="form-control" required
               value="<?= htmlspecialchars($row['name'] ?? '') ?>" placeholder="weekly_seo_report">
        <div class="form-text">Lowercase letters, numbers, underscore. Saving submits this template to Meta for approval.</div>
      </div>
      <div class="col-md-3">
        <label class="form-label">Language</label>
        <input type="text" name="language" class="form-control" value="<?= htmlspecialchars($row['language'] ?? 'en') ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Category</label>
        <select name="category" class="form-select">
          <?php foreach (['UTILITY', 'MARKETING', 'AUTHENTICATION'] as $cat): ?>
            <option value="<?= $cat ?>" <?= (($row['category'] ?? 'UTILITY') === $cat) ? 'selected' : '' ?>><?= $cat ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Type</label>
        <select name="kind" id="tplKind" class="form-select">
          <option value="text" <?= $kindNow === 'text' ? 'selected' : '' ?>>Text</option>
          <option value="image" <?= $kindNow === 'image' ? 'selected' : '' ?>>Image + text</option>
          <option value="video" <?= $kindNow === 'video' ? 'selected' : '' ?>>Video + text</option>
          <option value="document" <?= $kindNow === 'document' ? 'selected' : '' ?>>PDF + text</option>
        </select>
        <div class="form-text">PDF reports use Document. Image promos use Image. Cannot combine both in one template.</div>
      </div>
      <div class="col-md-8" id="tplMediaWrap">
        <label class="form-label" id="tplMediaLabel">Header media</label>
        <input type="file" name="media" id="tplMediaInput" class="form-control" accept="image/*,video/*,.pdf,application/pdf">
        <div class="wa-tpl-preview" id="tplMediaPreview" <?= $mediaUrlAbs === '' ? 'hidden' : '' ?>
             data-kind="<?= htmlspecialchars($kindNow) ?>"
             data-url="<?= htmlspecialchars($mediaUrlAbs) ?>">
          <?php if ($mediaUrlAbs !== ''): ?>
            <?php if (in_array($mediaExt, ['jpg','jpeg','png','webp','gif'], true) || $kindNow === 'image'): ?>
              <img src="<?= htmlspecialchars($mediaUrlAbs) ?>" alt="Header image preview" id="tplPrevImg">
            <?php elseif (in_array($mediaExt, ['mp4','3gp','mov','webm'], true) || $kindNow === 'video'): ?>
              <video src="<?= htmlspecialchars($mediaUrlAbs) ?>" controls playsinline id="tplPrevVideo"></video>
            <?php else: ?>
              <div class="wa-tpl-doc" id="tplPrevDoc">
                <i class="bi bi-file-earmark-pdf"></i>
                <div>
                  <div class="fw-semibold">Current header file</div>
                  <a href="<?= htmlspecialchars($mediaUrlAbs) ?>" target="_blank" rel="noopener">Open / download</a>
                </div>
              </div>
            <?php endif; ?>
            <div class="wa-tpl-cap">Saved header — choose a new file to replace.</div>
          <?php endif; ?>
        </div>
      </div>
      <div class="col-md-12" id="tplHeaderWrap">
        <label class="form-label">Header text (optional, text type)</label>
        <input type="text" name="header_text" class="form-control" maxlength="60" value="<?= htmlspecialchars($row['header_text'] ?? '') ?>">
      </div>
      <div class="col-12">
        <label class="form-label">Body (plain text)</label>
        <textarea name="body_text" id="tplBody" class="form-control font-monospace" rows="8" required><?= htmlspecialchars($row['body_text'] ?? '') ?></textarea>
        <div class="d-flex flex-wrap gap-2 mt-2 align-items-center">
          <button type="button" class="btn btn-sm btn-outline-success" id="tplInsertVar">Insert next {{n}}</button>
          <span class="form-text mb-0">Or type named tokens like <code>{{client_name}}</code> — they convert to Meta <code>{{1}}</code> on save.</span>
        </div>
        <div class="wa-chips mt-2" id="tplNamedChips">
          <?php foreach (['client_name' => 'Client name', 'start_date' => 'Start date', 'end_date' => 'End date', 'report_title' => 'Report title', 'shop_name' => 'Shop name'] as $nk => $nl): ?>
            <button type="button" class="wa-chip" data-insert="{{<?= htmlspecialchars($nk) ?>}}"><?= htmlspecialchars($nl) ?></button>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="col-12">
        <label class="form-label">Footer (optional)</label>
        <input type="text" name="footer_text" class="form-control" maxlength="60" value="<?= htmlspecialchars($row['footer_text'] ?? '') ?>">
      </div>
    </div>

    <div class="wa-map mt-4">
      <div class="wa-map-col">
        <div class="wa-map-title">Customer / report fields</div>
        <p class="small text-muted mb-2">Drag a field onto a variable slot, or click a field then a slot.</p>
        <?php foreach ($groups as $group => $items): ?>
          <div class="wa-map-group"><?= htmlspecialchars($group) ?></div>
          <div class="wa-chips">
            <?php foreach ($items as $key => $mod): ?>
              <button type="button" class="wa-chip" draggable="true" data-field="<?= htmlspecialchars($key) ?>">
                <?= htmlspecialchars($mod['label']) ?>
              </button>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="wa-map-col">
        <div class="wa-map-title">Template variables</div>
        <p class="small text-muted mb-2">Drop the matching value for each <code>{{n}}</code> placeholder.</p>
        <div id="tplSlots" class="wa-slots"></div>
        <div id="tplSlotsEmpty" class="text-muted small">Add {{1}} or a named token in the body to create a mapping slot.</div>
      </div>
    </div>

    <?php if (empty($ready)): ?>
    <div class="alert alert-warning mt-3 mb-0">No active WhatsApp number yet. The template is saved, and Meta submission runs automatically after this shop connects WhatsApp.</div>
    <?php else: ?>
    <div class="form-text mt-3">Save submits this template to Meta for approval. Campaigns can send only after status is APPROVED.</div>
    <?php endif; ?>
  </div>
  <div class="card-footer d-flex gap-2">
    <button class="btn btn-primary"><i class="mdi mdi-cloud-upload-outline me-1"></i>Save &amp; submit to Meta</button>
    <a class="btn btn-light border" href="<?= site_url('admin/whatsapp/templates') ?>">Cancel</a>
  </div>
</form>
<script>
(function () {
  var kind = document.getElementById('tplKind');
  var media = document.getElementById('tplMediaWrap');
  var mediaInput = document.getElementById('tplMediaInput');
  var mediaLabel = document.getElementById('tplMediaLabel');
  var header = document.getElementById('tplHeaderWrap');
  var body = document.getElementById('tplBody');
  var slotsEl = document.getElementById('tplSlots');
  var emptyEl = document.getElementById('tplSlotsEmpty');
  var mapInput = document.getElementById('variableMap');
  var modules = <?= json_encode($modules, JSON_UNESCAPED_UNICODE) ?>;
  var map = {};
  try { map = JSON.parse(mapInput.value || '{}') || {}; } catch (e) { map = {}; }

  var preview = document.getElementById('tplMediaPreview');
  var savedUrl = preview ? (preview.getAttribute('data-url') || '') : '';
  var objectUrl = '';

  function clearObjectUrl() {
    if (objectUrl) {
      try { URL.revokeObjectURL(objectUrl); } catch (e) {}
      objectUrl = '';
    }
  }

  function renderPreview(url, k, fromFile) {
    if (!preview) return;
    if (!url) {
      preview.hidden = true;
      preview.innerHTML = '';
      return;
    }
    preview.hidden = false;
    var cap = fromFile
      ? '<div class="wa-tpl-cap">New file selected — save to keep this header.</div>'
      : '<div class="wa-tpl-cap">Saved header — choose a new file to replace.</div>';
    if (k === 'image') {
      preview.innerHTML = '<img src="' + url.replace(/"/g, '&quot;') + '" alt="Header image preview">' + cap;
    } else if (k === 'video') {
      preview.innerHTML = '<video src="' + url.replace(/"/g, '&quot;') + '" controls playsinline></video>' + cap;
    } else {
      preview.innerHTML = '<div class="wa-tpl-doc"><i class="bi bi-file-earmark-pdf"></i><div>'
        + '<div class="fw-semibold">' + (fromFile ? 'Selected PDF' : 'Current header file') + '</div>'
        + '<a href="' + url.replace(/"/g, '&quot;') + '" target="_blank" rel="noopener">Open / download</a>'
        + '</div></div>' + cap;
    }
  }

  function syncKind() {
    var k = kind.value;
    var needsMedia = (k === 'image' || k === 'video' || k === 'document');
    media.style.display = needsMedia ? '' : 'none';
    header.style.display = k === 'text' ? '' : 'none';
    if (k === 'document') {
      mediaLabel.textContent = 'Header PDF';
      mediaInput.setAttribute('accept', '.pdf,application/pdf');
    } else if (k === 'video') {
      mediaLabel.textContent = 'Header video';
      mediaInput.setAttribute('accept', 'video/*');
    } else if (k === 'image') {
      mediaLabel.textContent = 'Header image';
      mediaInput.setAttribute('accept', 'image/*');
    }
    if (!needsMedia) {
      clearObjectUrl();
      if (preview) preview.hidden = true;
      return;
    }
    if (mediaInput.files && mediaInput.files[0]) {
      clearObjectUrl();
      objectUrl = URL.createObjectURL(mediaInput.files[0]);
      renderPreview(objectUrl, k, true);
    } else if (savedUrl) {
      renderPreview(savedUrl, k, false);
    } else if (preview) {
      preview.hidden = true;
    }
  }
  kind.addEventListener('change', syncKind);
  mediaInput.addEventListener('change', function () {
    clearObjectUrl();
    var file = mediaInput.files && mediaInput.files[0];
    if (!file) {
      syncKind();
      return;
    }
    objectUrl = URL.createObjectURL(file);
    var k = kind.value;
    if (file.type.indexOf('image/') === 0) k = 'image';
    else if (file.type.indexOf('video/') === 0) k = 'video';
    else if (file.type === 'application/pdf' || /\.pdf$/i.test(file.name)) k = 'document';
    renderPreview(objectUrl, k, true);
  });
  syncKind();

  function indexesFromBody() {
    var text = body.value || '';
    var found = [];
    var re = /\{\{\s*(\d+)\s*\}\}/g;
    var m;
    while ((m = re.exec(text))) {
      var n = parseInt(m[1], 10);
      if (n > 0 && found.indexOf(n) === -1) found.push(n);
    }
    found.sort(function (a, b) { return a - b; });
    return found;
  }

  function persist() {
    var clean = {};
    indexesFromBody().forEach(function (n) {
      if (map[String(n)]) clean[String(n)] = map[String(n)];
    });
    map = clean;
    mapInput.value = JSON.stringify(map);
  }

  function labelFor(field) {
    return (modules[field] && modules[field].label) ? modules[field].label : field;
  }

  var pendingField = '';
  function renderSlots() {
    var idxs = indexesFromBody();
    slotsEl.innerHTML = '';
    emptyEl.style.display = idxs.length ? 'none' : '';
    idxs.forEach(function (n) {
      var key = String(n);
      var field = map[key] || '';
      var slot = document.createElement('div');
      slot.className = 'wa-slot' + (field ? ' filled' : '');
      slot.dataset.index = key;
      slot.innerHTML =
        '<span class="wa-slot-num">{{' + n + '}}</span>' +
        '<span class="wa-slot-val">' + (field ? labelFor(field) : 'Drop customer detail here') + '</span>' +
        (field ? '<button type="button" class="btn-close wa-slot-clear" aria-label="Clear"></button>' : '');
      slot.addEventListener('dragover', function (e) { e.preventDefault(); slot.classList.add('over'); });
      slot.addEventListener('dragleave', function () { slot.classList.remove('over'); });
      slot.addEventListener('drop', function (e) {
        e.preventDefault();
        slot.classList.remove('over');
        var f = e.dataTransfer.getData('text/plain') || pendingField;
        assign(key, f);
      });
      slot.addEventListener('click', function (e) {
        if (e.target.classList.contains('wa-slot-clear')) {
          assign(key, '');
          return;
        }
        if (pendingField) assign(key, pendingField);
      });
      var clear = slot.querySelector('.wa-slot-clear');
      if (clear) {
        clear.addEventListener('click', function (e) {
          e.stopPropagation();
          assign(key, '');
        });
      }
      slotsEl.appendChild(slot);
    });
    persist();
  }

  function assign(index, field) {
    if (field) map[String(index)] = field;
    else delete map[String(index)];
    pendingField = '';
    document.querySelectorAll('.wa-chip[data-field]').forEach(function (c) { c.classList.remove('picked'); });
    renderSlots();
  }

  document.querySelectorAll('.wa-chip[data-field]').forEach(function (chip) {
    chip.addEventListener('dragstart', function (e) {
      pendingField = chip.getAttribute('data-field') || '';
      e.dataTransfer.setData('text/plain', pendingField);
      e.dataTransfer.effectAllowed = 'copy';
    });
    chip.addEventListener('click', function () {
      pendingField = chip.getAttribute('data-field') || '';
      document.querySelectorAll('.wa-chip[data-field]').forEach(function (c) { c.classList.remove('picked'); });
      chip.classList.add('picked');
      var empty = slotsEl.querySelector('.wa-slot:not(.filled)');
      if (empty && pendingField) assign(empty.dataset.index, pendingField);
    });
  });

  function insertAtCursor(token) {
    var start = body.selectionStart || body.value.length;
    var end = body.selectionEnd || start;
    body.value = body.value.slice(0, start) + token + body.value.slice(end);
    body.focus();
    body.selectionStart = body.selectionEnd = start + token.length;
    renderSlots();
  }

  document.getElementById('tplInsertVar').addEventListener('click', function () {
    var idxs = indexesFromBody();
    var next = idxs.length ? (Math.max.apply(null, idxs) + 1) : 1;
    insertAtCursor('{{' + next + '}}');
  });

  document.querySelectorAll('#tplNamedChips .wa-chip').forEach(function (chip) {
    chip.addEventListener('click', function () {
      insertAtCursor(chip.getAttribute('data-insert') || '');
    });
  });

  body.addEventListener('input', renderSlots);
  renderSlots();
})();
</script>
