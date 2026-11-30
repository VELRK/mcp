<?php
$row = $row ?? [];
$id = (int)($row['id'] ?? 0);
$builder = $builder ?? [];
$registry = $registry ?? [];
unset($registry['_meta']);
$groups = [];
foreach ($registry as $type => $meta) {
    $groups[$meta['group'] ?? 'Other'][$type] = $meta;
}
$builderJson = json_encode($builder, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<link rel="stylesheet" href="<?= base_url('assets/admin/css/whatsapp-cloud.css') ?>">
<style>
.fs-shell{display:grid;grid-template-columns:220px 1fr 320px;gap:12px;min-height:70vh}
.fs-panel{background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:12px;overflow:auto}
.fs-panel h6{font-size:.85rem;text-transform:uppercase;letter-spacing:.04em;color:#6b7280}
.fs-comp{display:block;width:100%;text-align:left;margin-bottom:6px}
.fs-canvas{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12px;min-height:420px}
@media(max-width:992px){.fs-shell{grid-template-columns:1fr}}
</style>

<div class="sk-page-header d-flex flex-wrap align-items-center justify-content-between gap-2">
  <div>
    <h5 class="sk-page-title mb-0">Flow Studio</h5>
    <div class="small text-muted">
      Meta status: <strong><?= htmlspecialchars($row['meta_status'] ?? 'DRAFT') ?></strong>
      <?php if (!empty($row['meta_flow_id'])): ?>
        · ID <code><?= htmlspecialchars($row['meta_flow_id']) ?></code>
      <?php endif; ?>
    </div>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('admin/whatsapp/flow-studio') ?>">All Flows</a>
    <button type="submit" form="fsForm" class="btn btn-sm btn-outline-success" name="action" value="save">Save draft</button>
    <button type="button" class="btn btn-sm btn-outline-secondary" id="fsValidate">Validate</button>
    <a class="btn btn-sm btn-success" href="<?= site_url('admin/whatsapp/flow-studio/publish/'.$id) ?>" onclick="return confirm('Create/publish on Meta only if JSON is valid?')">Publish to Meta</a>
  </div>
</div>

<?php if ($this->session->flashdata('success')): ?>
  <div class="alert alert-success"><?= htmlspecialchars($this->session->flashdata('success')) ?></div>
<?php endif; ?>
<?php if ($this->session->flashdata('error')): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($this->session->flashdata('error')) ?></div>
<?php endif; ?>
<?php if (!empty($row['meta_validation_errors'])): ?>
  <div class="alert alert-warning small"><pre class="mb-0"><?= htmlspecialchars($row['meta_validation_errors']) ?></pre></div>
<?php endif; ?>

<form method="post" action="<?= site_url('admin/whatsapp/flow-studio/save/'.$id) ?>" id="fsForm">
  <div class="row g-2 mb-3">
    <div class="col-md-4">
      <label class="form-label small">Flow name</label>
      <input type="text" name="name" class="form-control form-control-sm" value="<?= htmlspecialchars($row['name'] ?? '') ?>" required>
    </div>
    <div class="col-md-2">
      <label class="form-label small">Categories</label>
      <input type="text" name="categories" class="form-control form-control-sm" value="<?= htmlspecialchars($row['categories'] ?? 'OTHER') ?>" placeholder="OTHER,SURVEY">
    </div>
    <div class="col-md-2">
      <label class="form-label small">Flow JSON ver</label>
      <input type="text" name="flow_json_version" class="form-control form-control-sm" value="<?= htmlspecialchars($row['flow_json_version'] ?? '7.0') ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label small">Data exchange endpoint (HTTPS)</label>
      <input type="url" name="endpoint_uri" class="form-control form-control-sm" value="<?= htmlspecialchars($row['endpoint_uri'] ?? '') ?>">
    </div>
  </div>

  <div class="fs-shell">
    <div class="fs-panel">
      <h6>Components</h6>
      <p class="small text-muted">Click to insert a Meta component stub into the JSON canvas (Flow JSON — not HTML).</p>
      <?php foreach ($groups as $g => $items): ?>
        <div class="small fw-semibold mt-2 mb-1"><?= htmlspecialchars($g) ?></div>
        <?php foreach ($items as $type => $meta): ?>
          <button type="button" class="btn btn-sm btn-outline-secondary fs-comp" data-type="<?= htmlspecialchars($type) ?>">
            <?= htmlspecialchars($meta['label'] ?? $type) ?>
          </button>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </div>

    <div class="fs-panel">
      <h6>Screen canvas (builder JSON)</h6>
      <textarea name="builder_json" id="fsBuilder" class="form-control fs-canvas" rows="22"><?= htmlspecialchars($builderJson) ?></textarea>
      <div class="form-text">Edit screens[].layout.children. Max 50 components per screen. Footer required on terminal screens.</div>
    </div>

    <div class="fs-panel">
      <h6>Properties / preview</h6>
      <div id="fsProps" class="small text-muted mb-2">Select or insert a component. Live Meta preview requires a published Flow; use Validate for structure checks.</div>
      <pre id="fsPreview" class="small bg-light border rounded p-2" style="max-height:360px;overflow:auto;white-space:pre-wrap"></pre>
      <div id="fsErrors" class="text-danger small mt-2"></div>
    </div>
  </div>
  <input type="hidden" name="data_api_version" value="<?= htmlspecialchars($row['data_api_version'] ?? '3.0') ?>">
</form>

<script>
(function () {
  var ta = document.getElementById('fsBuilder');
  var preview = document.getElementById('fsPreview');
  var errors = document.getElementById('fsErrors');
  var stubs = {
    TextHeading: { type: 'TextHeading', text: 'Heading' },
    TextSubheading: { type: 'TextSubheading', text: 'Subheading' },
    TextBody: { type: 'TextBody', text: 'Body text' },
    TextCaption: { type: 'TextCaption', text: 'Caption' },
    Image: { type: 'Image', src: 'https://example.com/image.jpg', width: 400, height: 200 },
    TextInput: { type: 'TextInput', name: 'field_name', label: 'Label', required: true, 'input-type': 'text' },
    TextArea: { type: 'TextArea', name: 'notes', label: 'Notes', required: false },
    Dropdown: { type: 'Dropdown', name: 'choice', label: 'Choice', required: true, 'data-source': [{ id: 'a', title: 'Option A' }] },
    RadioButtonsGroup: { type: 'RadioButtonsGroup', name: 'pick', label: 'Pick one', required: true, 'data-source': [{ id: 'a', title: 'A' }, { id: 'b', title: 'B' }] },
    CheckboxGroup: { type: 'CheckboxGroup', name: 'multi', label: 'Select', 'data-source': [{ id: 'a', title: 'A' }] },
    DatePicker: { type: 'DatePicker', name: 'date', label: 'Date', required: false },
    OptIn: { type: 'OptIn', name: 'consent', label: 'I agree', required: true },
    Footer: { type: 'Footer', label: 'Continue', 'on-click-action': { name: 'complete', payload: {} } },
    EmbeddedLink: { type: 'EmbeddedLink', text: 'Learn more', 'on-click-action': { name: 'open_url', url: 'https://example.com' } }
  };

  function refreshPreview() {
    try {
      var obj = JSON.parse(ta.value);
      preview.textContent = JSON.stringify(obj, null, 2);
      errors.textContent = '';
    } catch (e) {
      errors.textContent = 'JSON parse error: ' + e.message;
    }
  }
  ta.addEventListener('input', refreshPreview);
  refreshPreview();

  document.querySelectorAll('.fs-comp').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var type = btn.getAttribute('data-type');
      var stub = stubs[type];
      if (!stub) return;
      try {
        var obj = JSON.parse(ta.value);
        if (!obj.screens || !obj.screens[0] || !obj.screens[0].layout) {
          errors.textContent = 'Builder needs screens[0].layout.children';
          return;
        }
        var kids = obj.screens[0].layout.children || [];
        // Insert before Footer if present
        var idx = kids.length;
        for (var i = 0; i < kids.length; i++) {
          if (kids[i] && kids[i].type === 'Footer') { idx = i; break; }
        }
        kids.splice(idx, 0, JSON.parse(JSON.stringify(stub)));
        obj.screens[0].layout.children = kids;
        ta.value = JSON.stringify(obj, null, 2);
        refreshPreview();
        document.getElementById('fsProps').textContent = 'Inserted ' + type + ' into screen ' + (obj.screens[0].id || '0');
      } catch (e) {
        errors.textContent = e.message;
      }
    });
  });

  document.getElementById('fsValidate').addEventListener('click', function () {
    fetch(<?= json_encode(site_url('admin/whatsapp/flow-studio/validate/'.$id)) ?>, {
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    }).then(function (r) { return r.json(); }).then(function (j) {
      if (j.ok) {
        errors.className = 'text-success small mt-2';
        errors.textContent = 'Structure OK for Flow JSON registry checks.';
        if (j.json) preview.textContent = JSON.stringify(j.json, null, 2);
      } else {
        errors.className = 'text-danger small mt-2';
        errors.textContent = (j.errors || []).join(' · ');
      }
    }).catch(function (e) {
      errors.textContent = e.message;
    });
  });
})();
</script>
