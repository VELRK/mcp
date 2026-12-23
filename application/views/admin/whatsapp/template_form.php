<?php
$row = $row ?? null;
$id = (int)($row['id'] ?? 0);
$modules = $customer_modules ?? sk_wa_cloud_customer_modules();
$savedMap = sk_wa_cloud_decode_variable_map($row['variable_map'] ?? '');
$savedButtons = sk_wa_cloud_decode_buttons($row['buttons_json'] ?? ($row['meta_payload'] ?? ''));
$groups = [];
foreach ($modules as $key => $mod) {
    $groups[$mod['group']][$key] = $mod;
}
$kindNow = (string)($row['kind'] ?? 'text');
$statusNow = strtoupper((string)($row['status'] ?? 'DRAFT'));
$statusCls = $statusNow === 'APPROVED' ? 'badge-label-success' : ($statusNow === 'REJECTED' || $statusNow === 'FAILED' ? 'badge-label-danger' : ($statusNow === 'DRAFT' ? 'badge-label-secondary' : 'badge-label-warning'));

$mediaUrl = trim((string)($row['media_url'] ?? ''));
if ($mediaUrl !== '' && !preg_match('#^(https?:)?//#i', $mediaUrl) && strpos($mediaUrl, '/') === 0) {
    $mediaUrlAbs = rtrim(base_url(), '/') . $mediaUrl;
} elseif ($mediaUrl !== '' && !preg_match('#^(https?:)?//#i', $mediaUrl)) {
    $mediaUrlAbs = base_url(ltrim($mediaUrl, '/'));
} else {
    $mediaUrlAbs = $mediaUrl;
}
$mediaExt = strtolower(pathinfo(parse_url($mediaUrlAbs, PHP_URL_PATH) ?: $mediaUrlAbs, PATHINFO_EXTENSION));

$sampleValues = [
    'name' => 'Aarav Patel',
    'first_name' => 'Aarav',
    'last_name' => 'Patel',
    'email' => 'aarav@example.com',
    'phone' => '+91 98765 43210',
    'city' => 'Mumbai',
    'state' => 'Maharashtra',
    'pincode' => '400001',
    'country' => 'India',
    'full_address' => '42 MG Road, Mumbai 400001',
    'last_order_number' => 'ORD-2048',
    'last_order_total' => '₹2,450',
    'last_order_status' => 'Shipped',
    'shop_name' => 'Talk AI Store',
    'site_name' => 'Talk AI Store',
    'client_name' => 'Aarav Patel',
    'start_date' => '01 Dec 2026',
    'end_date' => '07 Dec 2026',
    'report_title' => 'Weekly Performance Summary',
    'custom_1' => 'Valued VIP',
    'custom_2' => 'Priority Support',
];
?>
<link rel="stylesheet" href="<?= base_url('assets/admin/css/whatsapp-cloud.css?v=' . (@filemtime(FCPATH . 'assets/admin/css/whatsapp-cloud.css') ?: '20261211')) ?>">
<?php
$rejectionReason = (string)($rejection_reason ?? '');
$publishedFlows = is_array($published_flows ?? null) ? $published_flows : [];
$metaLocked = in_array($statusNow, ['APPROVED', 'PENDING'], true) && !empty($row['meta_id']);
$page_title = $row ? 'Edit template' : 'Create template';
$page_subtitle = 'Configure components on the left. Preview matches the WhatsApp chat bubble.';
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    ['label' => 'Templates', 'url' => site_url('admin/whatsapp/templates' . (!empty($vendor_id) ? '?vendor_id=' . (int)$vendor_id : ''))],
    $row ? ($row['name'] ?? 'Edit') : 'New',
];
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb'));

$wm_title = $row ? 'Edit message template' : 'Create message template';
$wm_subtitle = $metaLocked
    ? ('Submitted to Meta · ' . $statusNow . ' — create a new name to resubmit content changes.')
    : ($statusNow === 'DRAFT' || $statusNow === '' ? 'Local draft — not submitted to Meta yet' : ('Status: ' . $statusNow));
$wm_actions = '<a class="wa-mgr-btn" href="' . site_url('admin/whatsapp/templates') . (!empty($vendor_id) ? '?vendor_id=' . (int)$vendor_id : '') . '">Back</a>';
if ($id > 0) {
    $wm_actions = '<a class="wa-mgr-btn" href="' . site_url('admin/whatsapp/templates/view/' . $id) . (!empty($vendor_id) ? '?vendor_id=' . (int)$vendor_id : '') . '">Details &amp; insights</a>' . $wm_actions;
}
$wm_cfg = $cfg ?? [];
$wm_ready = !empty($ready);
$wm_vendor_id = (int)($vendor_id ?? 0);
$this->load->view('admin/partials/wa_manager_shell', compact('wm_title', 'wm_subtitle', 'wm_actions', 'wm_cfg', 'wm_ready', 'wm_vendor_id'));
?>

<?php if ($rejectionReason !== '' && in_array($statusNow, ['REJECTED', 'FAILED'], true)): ?>
  <div class="wa-mgr-note mx-3 mt-3" style="border-color:#f0b4bd;color:#a71d2a">
    <strong>Meta rejection reason:</strong> <?= htmlspecialchars($rejectionReason) ?>
    You can edit this draft and submit again (same name only if Meta allows; otherwise use a new name).
  </div>
<?php elseif ($metaLocked): ?>
  <div class="wa-mgr-note mx-3 mt-3">
    This template is already on Meta as <strong><?= htmlspecialchars($statusNow) ?></strong>.
    Saving as draft updates the local copy only. To change content for approval, create a new template name.
  </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" id="waTemplateForm"
      action="<?= site_url($id ? 'admin/whatsapp/templates/save/' . $id : 'admin/whatsapp/templates/save') ?>">
  <?php if (!empty($vendor_id)): ?>
  <input type="hidden" name="vendor_id" value="<?= (int)$vendor_id ?>">
  <?php endif; ?>
  <input type="hidden" name="variable_map" id="variableMap" value="<?= htmlspecialchars(json_encode($savedMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">
  <input type="hidden" name="buttons_json" id="buttonsJsonInput" value="<?= htmlspecialchars(json_encode($savedButtons, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">

  <div class="wa-mgr-tpl-grid wa-tpl-studio">
    <!-- Left Column: Template Builder Configuration -->
    <div class="wa-mgr-tpl-editor d-flex flex-column gap-3">
      <!-- 1. Identity & Category -->
      <div class="card sk-table-card mb-0">
        <div class="card-header">
          <div>
            <h5 class="card-title mb-0"><i class="mdi mdi-tag-text-outline me-2 text-primary"></i>1. Template Details</h5>
            <small class="text-muted">Unique lowercase name, category, and target language for Meta approval.</small>
          </div>
          <span class="badge badge-label-secondary">Required</span>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Template Name <span class="text-danger">*</span></label>
              <input type="text" name="name" id="tplName" class="form-control font-monospace" required
                     value="<?= htmlspecialchars($row['name'] ?? '') ?>" placeholder="order_shipped_update">
              <div class="form-text">Lowercase letters, numbers, and underscores only (auto-formatted on save).</div>
            </div>
            <div class="col-md-3">
              <label class="form-label">Category <span class="text-danger">*</span></label>
              <select name="category" id="tplCategory" class="form-select">
                <?php foreach ([
                  'UTILITY'        => 'Utility (Orders, Alerts)',
                  'MARKETING'      => 'Marketing (Promos)',
                  'AUTHENTICATION' => 'Authentication (OTP)',
                ] as $cat => $catLabel): ?>
                  <option value="<?= $cat ?>" <?= (($row['category'] ?? 'UTILITY') === $cat) ? 'selected' : '' ?>><?= $catLabel ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label">Language <span class="text-danger">*</span></label>
              <input type="text" name="language" id="tplLanguage" list="waLangOptions" class="form-control"
                     value="<?= htmlspecialchars($row['language'] ?? 'en') ?>" placeholder="en">
              <datalist id="waLangOptions">
                <option value="en">English (en)</option>
                <option value="en_US">English US (en_US)</option>
                <option value="hi">Hindi (hi)</option>
                <option value="ta">Tamil (ta)</option>
                <option value="ms">Malay (ms)</option>
              </datalist>
            </div>

            <div class="col-12">
              <label class="form-label">Header &amp; Template Type</label>
              <input type="hidden" name="kind" id="tplKind" value="<?= htmlspecialchars($kindNow) ?>">
              <div class="wa-type-grid" id="tplKindCards">
                <?php foreach ([
                  'text'     => ['Text Only', 'mdi-format-title'],
                  'image'    => ['Image + Text', 'mdi-image-outline'],
                  'video'    => ['Video + Text', 'mdi-video-outline'],
                  'document' => ['PDF + Text', 'mdi-file-pdf-box'],
                ] as $k => $meta): ?>
                <div class="wa-type-option <?= $kindNow === $k ? 'active' : '' ?>" data-kind="<?= $k ?>">
                  <i class="mdi <?= $meta[1] ?>"></i>
                  <div class="fw-semibold small"><?= $meta[0] ?></div>
                </div>
                <?php endforeach; ?>
              </div>
              <div class="form-text mt-2">Choose either a text header, an image/video promo banner, or a PDF document header.</div>
            </div>
          </div>
        </div>
      </div>

      <!-- 2. Header Configuration -->
      <div class="card sk-table-card mb-0">
        <div class="card-header">
          <div>
            <h5 class="card-title mb-0"><i class="mdi mdi-page-layout-header me-2 text-primary"></i>2. Header Configuration</h5>
            <small class="text-muted">Shown at the top of the WhatsApp message bubble.</small>
          </div>
        </div>
        <div class="card-body">
          <div id="tplHeaderWrap">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <label class="form-label mb-0">Header Text <span class="text-muted fw-normal">(optional)</span></label>
              <span class="small text-muted" id="tplHeaderCount">0 / 60</span>
            </div>
            <input type="text" name="header_text" id="tplHeaderInput" class="form-control" maxlength="60"
                   value="<?= htmlspecialchars($row['header_text'] ?? '') ?>" placeholder="e.g. Order Update or Special Offer">
            <div class="form-text">Keep it concise (maximum 60 characters). Supports plain text.</div>
          </div>

          <div id="tplMediaWrap">
            <label class="form-label" id="tplMediaLabel">Header Media</label>
            <input type="file" name="media" id="tplMediaInput" class="form-control" accept="image/*,video/*,.pdf,application/pdf">
            <div class="form-text mt-1" id="tplMediaHint">Upload a sample header file for Meta review.</div>
            <div class="mt-2 p-2 border rounded bg-body-tertiary" id="tplMediaSavedNote" <?= $mediaUrlAbs === '' ? 'hidden' : '' ?>
                 data-kind="<?= htmlspecialchars($kindNow) ?>"
                 data-url="<?= htmlspecialchars($mediaUrlAbs) ?>">
              <?php if ($mediaUrlAbs !== ''): ?>
                <div class="d-flex align-items-center justify-content-between gap-2 small">
                  <span><i class="mdi mdi-check-circle text-success me-1"></i>Saved header media attached</span>
                  <a href="<?= htmlspecialchars($mediaUrlAbs) ?>" target="_blank" rel="noopener">Open file</a>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- 3. Body Message Editor & Variable Mapping -->
      <div class="card sk-table-card mb-0">
        <div class="card-header">
          <div>
            <h5 class="card-title mb-0"><i class="mdi mdi-message-text-outline me-2 text-primary"></i>3. Message Body &amp; Dynamic Variables</h5>
            <small class="text-muted">Write plain text copy and insert personalization placeholders like <code>{{1}}</code>.</small>
          </div>
          <span class="badge badge-label-primary" id="tplBodyCount">0 / 1024</span>
        </div>
        <div class="card-body">
          <div class="mb-2 d-flex flex-wrap gap-2 align-items-center justify-content-between">
            <div class="d-flex flex-wrap gap-2 align-items-center">
              <button type="button" class="btn btn-sm btn-outline-success" id="tplInsertVar">
                <i class="mdi mdi-plus-circle-outline me-1"></i>Insert next {{n}}
              </button>
              <span class="small text-muted">or insert quick field:</span>
            </div>
          </div>

          <div class="wa-chips mb-3" id="tplNamedChips">
            <?php foreach (['client_name' => 'Client name', 'start_date' => 'Start date', 'end_date' => 'End date', 'report_title' => 'Report title', 'shop_name' => 'Shop name'] as $nk => $nl): ?>
              <button type="button" class="wa-chip" data-insert="{{<?= htmlspecialchars($nk) ?>}}">+ <?= htmlspecialchars($nl) ?></button>
            <?php endforeach; ?>
          </div>

          <textarea name="body_text" id="tplBody" class="form-control font-monospace" rows="7" maxlength="1024" required
                    placeholder="Hello {{1}}, thank you for ordering from {{2}}. Your order {{3}} is on its way!"><?= htmlspecialchars($row['body_text'] ?? '') ?></textarea>
          <div id="tplBodyWarning" class="alert alert-warning small mt-2 mb-0 d-none"></div>
          <div class="form-text mt-2">
            Plain text only (no HTML). Numbered variables like <code>{{1}}</code>, <code>{{2}}</code> must start at 1 and be sequential. Named tokens auto-convert cleanly on save.
          </div>

          <div class="wa-map mt-3">
            <div class="wa-map-col">
              <div class="wa-map-title">Customer / Report Fields</div>
              <p class="small text-muted mb-2">Drag a field onto a slot below, or click a field then click an empty slot.</p>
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
              <div class="wa-map-title">Variable Slots &amp; Examples</div>
              <p class="small text-muted mb-2">Meta reviews example values for each variable placeholder.</p>
              <div id="tplSlots" class="wa-slots"></div>
              <div id="tplSlotsEmpty" class="text-muted small border rounded p-3 text-center bg-white bg-opacity-50">
                Insert <code>{{1}}</code> or a quick field above to map customer data.
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- 4. Footer & Interactive Buttons -->
      <div class="card sk-table-card mb-0">
        <div class="card-header">
          <div>
            <h5 class="card-title mb-0"><i class="mdi mdi-gesture-tap-button me-2 text-primary"></i>4. Footer &amp; Interactive Buttons</h5>
            <small class="text-muted">Optional footer note plus Call-to-Action links or Quick Reply buttons (max 3).</small>
          </div>
          <span class="badge badge-label-secondary" id="tplBtnLimitBadge">0 / 3 buttons</span>
        </div>
        <div class="card-body">
          <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <label class="form-label mb-0">Footer Text <span class="text-muted fw-normal">(optional)</span></label>
              <span class="small text-muted" id="tplFooterCount">0 / 60</span>
            </div>
            <input type="text" name="footer_text" id="tplFooterInput" class="form-control" maxlength="60"
                   value="<?= htmlspecialchars($row['footer_text'] ?? '') ?>" placeholder="e.g. Reply STOP to unsubscribe">
          </div>

          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <div>
              <div class="fw-semibold small">Interactive Buttons <span class="text-muted fw-normal">(optional)</span></div>
              <div class="form-text">Meta rules: quick replies cannot mix with CTA. COPY_CODE and FLOW count as CTA.</div>
            </div>
            <div class="d-flex flex-wrap gap-2">
              <button type="button" class="wa-mgr-btn" id="addQuickReplyBtn">Quick Reply</button>
              <button type="button" class="wa-mgr-btn" id="addUrlBtn">Website URL</button>
              <button type="button" class="wa-mgr-btn" id="addPhoneBtn">Call Number</button>
              <button type="button" class="wa-mgr-btn" id="addCopyCodeBtn">Copy offer code</button>
              <button type="button" class="wa-mgr-btn" id="addFlowBtn">Flow</button>
            </div>
          </div>
          <script type="application/json" id="publishedFlowsJson"><?= json_encode($publishedFlows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>

          <div id="tplButtonsList" class="d-flex flex-column gap-2 mt-2"></div>
          <div id="tplButtonsEmpty" class="small text-muted border rounded p-3 text-center mt-2">
            No buttons added yet. Add up to 3 buttons to boost customer engagement.
          </div>
        </div>
        <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
          <a class="btn btn-light" href="<?= site_url('admin/whatsapp/templates' . (!empty($vendor_id) ? '?vendor_id=' . (int)$vendor_id : '')) ?>">Cancel</a>
          <div class="d-flex flex-wrap gap-2">
            <button type="submit" name="submit_action" value="draft" class="wa-mgr-btn">Save draft</button>
            <button type="submit" name="submit_action" value="submit" class="wa-mgr-btn wa-mgr-btn-primary" <?= $metaLocked ? 'disabled title="Create a new template name to resubmit"' : '' ?>>
              Submit to Meta
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Right Column: Sticky Live WhatsApp Mobile Preview -->
    <div class="wa-mgr-tpl-preview wa-tpl-preview-sticky">
      <div class="wa-mgr-tpl-preview-label">WhatsApp preview</div>
      <div class="card sk-table-card mb-0 border-0 shadow-none bg-transparent">
        <div class="card-header bg-transparent px-0">
          <div>
            <h5 class="card-title mb-0">Message bubble</h5>
            <small class="text-muted">Updates as you edit</small>
          </div>
          <span class="wa-mgr-pill <?= $statusNow === 'APPROVED' ? 'wa-mgr-pill-approved' : ($statusNow === 'PENDING' ? 'wa-mgr-pill-pending' : ($statusNow === 'REJECTED' || $statusNow === 'FAILED' ? 'wa-mgr-pill-rejected' : 'wa-mgr-pill-draft')) ?>"><?= htmlspecialchars($statusNow) ?></span>
        </div>
        <div class="card-body">
          <div class="wa-phone-mock">
            <div class="wa-phone-notch"></div>
            <div class="wa-phone-screen">
              <div class="wa-phone-topbar">
                <div class="wa-phone-topbar-avatar"><i class="mdi mdi-storefront-outline"></i></div>
                <div class="min-w-0">
                  <div class="fw-semibold text-truncate" style="font-size:13.5px;">Talk AI Business</div>
                  <div style="font-size:11px;opacity:.82;" id="prevMetaSubtitle">UTILITY · en</div>
                </div>
              </div>
              <div class="wa-phone-chat">
                <div class="wa-msg-card">
                  <div class="wa-msg-media d-none" id="prevMediaBox"></div>
                  <div class="wa-msg-header-text d-none" id="prevHeaderText"></div>
                  <div class="wa-msg-body-text" id="prevBodyText">Your WhatsApp message will appear here…</div>
                  <div class="wa-msg-footer-text d-none" id="prevFooterText"></div>
                  <div class="wa-msg-time">
                    <span><?= date('H:i') ?></span>
                    <i class="mdi mdi-check-all text-info" style="font-size:13px;"></i>
                  </div>
                  <div class="wa-msg-buttons d-none" id="prevButtonsBox"></div>
                </div>
              </div>
            </div>
          </div>

          <div class="mt-3 p-3 rounded border bg-body-tertiary small">
            <div class="fw-semibold mb-1"><i class="mdi mdi-shield-check-outline text-primary me-1"></i>Meta Submission Checklist</div>
            <ul class="mb-0 ps-3 text-muted">
              <li>Lowercase template name without spaces</li>
              <li>Plain text body (no HTML tags) &le; 1,024 chars</li>
              <li>Sequential placeholders (<code>{{1}}</code>, <code>{{2}}</code>…)</li>
              <li>Header matches selected type (Text or 1 Media file)</li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
</form>
</div>

<script>
(function () {
  var kindInput = document.getElementById('tplKind');
  var kindCards = document.querySelectorAll('#tplKindCards .wa-type-option');
  var mediaWrap = document.getElementById('tplMediaWrap');
  var mediaInput = document.getElementById('tplMediaInput');
  var mediaLabel = document.getElementById('tplMediaLabel');
  var mediaHint = document.getElementById('tplMediaHint');
  var savedNote = document.getElementById('tplMediaSavedNote');
  var headerWrap = document.getElementById('tplHeaderWrap');
  var headerInput = document.getElementById('tplHeaderInput');
  var headerCount = document.getElementById('tplHeaderCount');
  var footerInput = document.getElementById('tplFooterInput');
  var footerCount = document.getElementById('tplFooterCount');
  var bodyEl = document.getElementById('tplBody');
  var bodyCount = document.getElementById('tplBodyCount');
  var bodyWarning = document.getElementById('tplBodyWarning');
  var catEl = document.getElementById('tplCategory');
  var langEl = document.getElementById('tplLanguage');
  var slotsEl = document.getElementById('tplSlots');
  var emptyEl = document.getElementById('tplSlotsEmpty');
  var mapInput = document.getElementById('variableMap');
  var buttonsJsonInput = document.getElementById('buttonsJsonInput');
  var buttonsListEl = document.getElementById('tplButtonsList');
  var buttonsEmptyEl = document.getElementById('tplButtonsEmpty');
  var btnLimitBadge = document.getElementById('tplBtnLimitBadge');

  // Preview elements
  var prevSub = document.getElementById('prevMetaSubtitle');
  var prevMedia = document.getElementById('prevMediaBox');
  var prevHeader = document.getElementById('prevHeaderText');
  var prevBody = document.getElementById('prevBodyText');
  var prevFooter = document.getElementById('prevFooterText');
  var prevBtns = document.getElementById('prevButtonsBox');

  var modules = <?= json_encode($modules, JSON_UNESCAPED_UNICODE) ?>;
  var samples = <?= json_encode($sampleValues, JSON_UNESCAPED_UNICODE) ?>;
  var map = {};
  var buttons = [];
  try { map = JSON.parse(mapInput.value || '{}') || {}; } catch (e) { map = {}; }
  try { buttons = JSON.parse(buttonsJsonInput.value || '[]') || []; } catch (e) { buttons = []; }
  if (!Array.isArray(buttons)) buttons = [];

  var savedUrl = savedNote ? (savedNote.getAttribute('data-url') || '') : '';
  var objectUrl = '';
  var pendingField = '';

  function escHtml(s) {
    return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function clearObjectUrl() {
    if (objectUrl) {
      try { URL.revokeObjectURL(objectUrl); } catch (e) {}
      objectUrl = '';
    }
  }

  function updateCountersAndValidation() {
    if (headerCount && headerInput) headerCount.textContent = (headerInput.value || '').length + ' / 60';
    if (footerCount && footerInput) footerCount.textContent = (footerInput.value || '').length + ' / 60';
    var bLen = (bodyEl.value || '').length;
    if (bodyCount) bodyCount.textContent = bLen + ' / 1024';

    var warnings = [];
    if (/<[^>]+>/.test(bodyEl.value || '')) {
      warnings.push('Remove HTML tags — Meta only allows plain text in template bodies.');
    }
    var idxs = indexesFromBody();
    for (var i = 0; i < idxs.length; i++) {
      if (idxs[i] !== i + 1) {
        warnings.push('Variables should be numbered sequentially starting from {{1}}.');
        break;
      }
    }
    if (warnings.length) {
      bodyWarning.textContent = warnings.join(' ');
      bodyWarning.classList.remove('d-none');
    } else {
      bodyWarning.classList.add('d-none');
    }
  }

  function renderPreview() {
    if (prevSub) {
      prevSub.textContent = (catEl.value || 'UTILITY') + ' · ' + (langEl.value || 'en');
    }

    var k = kindInput.value || 'text';
    if (k === 'text') {
      prevMedia.classList.add('d-none');
      prevMedia.innerHTML = '';
      var hTxt = (headerInput.value || '').trim();
      if (hTxt !== '') {
        prevHeader.textContent = hTxt;
        prevHeader.classList.remove('d-none');
      } else {
        prevHeader.classList.add('d-none');
      }
    } else {
      prevHeader.classList.add('d-none');
      prevMedia.classList.remove('d-none');
      var file = mediaInput.files && mediaInput.files[0];
      var url = objectUrl || savedUrl;
      if (url && k === 'image') {
        prevMedia.innerHTML = '<img src="' + escHtml(url) + '" alt="Header preview">';
      } else if (url && k === 'video') {
        prevMedia.innerHTML = '<video src="' + escHtml(url) + '" controls playsinline></video>';
      } else if (k === 'document') {
        var docName = file ? file.name : (savedUrl ? 'Attached_Report.pdf' : 'Sample_Document.pdf');
        prevMedia.innerHTML = '<div class="wa-msg-doc-pill"><i class="mdi mdi-file-pdf-box"></i><div class="min-w-0"><div class="fw-semibold text-truncate" style="font-size:12.5px;">' + escHtml(docName) + '</div><div class="text-muted" style="font-size:11px;">PDF Document</div></div></div>';
      } else {
        var icon = k === 'video' ? 'mdi-video-outline' : 'mdi-image-outline';
        prevMedia.innerHTML = '<div class="wa-msg-media-placeholder"><i class="mdi ' + icon + ' fs-24 d-block mb-1"></i>' + escHtml(k.toUpperCase()) + ' HEADER PREVIEW</div>';
      }
    }

    var raw = bodyEl.value || '';
    if (raw.trim() === '') {
      prevBody.innerHTML = '<span class="text-muted">Your WhatsApp message will appear here…</span>';
    } else {
      var safe = escHtml(raw);
      safe = safe.replace(/\{\{\s*(\d+)\s*\}\}/g, function (_m, num) {
        var field = map[String(num)] || '';
        var sample = (field && samples[field]) ? samples[field] : ('Sample ' + num);
        return '<span class="wa-msg-var-sample">' + escHtml(sample) + '</span>';
      });
      safe = safe.replace(/\{\{\s*([a-zA-Z_][a-zA-Z0-9_]*)\s*\}\}/g, function (_m, key) {
        var sample = samples[key.toLowerCase()] || key;
        return '<span class="wa-msg-var-sample">' + escHtml(sample) + '</span>';
      });
      prevBody.innerHTML = safe;
    }

    var fTxt = (footerInput.value || '').trim();
    if (fTxt !== '') {
      prevFooter.textContent = fTxt;
      prevFooter.classList.remove('d-none');
    } else {
      prevFooter.classList.add('d-none');
    }

    var validBtns = buttons.filter(function (b) {
      if (b.type === 'COPY_CODE') return String(b.example || '').trim() !== '';
      if (b.type === 'FLOW') return String(b.flow_id || b.flow_name || '').trim() !== '' && String(b.text || '').trim() !== '';
      return String(b.text || '').trim() !== '';
    });
    if (validBtns.length) {
      prevBtns.classList.remove('d-none');
      prevBtns.innerHTML = validBtns.map(function (b) {
        var icon = b.type === 'URL' ? 'mdi-open-in-new'
          : (b.type === 'PHONE_NUMBER' ? 'mdi-phone-outline'
          : (b.type === 'COPY_CODE' ? 'mdi-content-copy'
          : (b.type === 'FLOW' ? 'mdi-sitemap' : 'mdi-reply')));
        var label = b.type === 'COPY_CODE' ? (b.text || 'Copy offer code') : (b.text || b.type);
        return '<div class="wa-msg-btn"><i class="mdi ' + icon + '"></i><span>' + escHtml(label) + '</span></div>';
      }).join('');
    } else {
      prevBtns.classList.add('d-none');
      prevBtns.innerHTML = '';
    }
  }

  function syncKind() {
    var k = kindInput.value || 'text';
    kindCards.forEach(function (card) {
      card.classList.toggle('active', card.getAttribute('data-kind') === k);
    });
    var needsMedia = (k === 'image' || k === 'video' || k === 'document');
    mediaWrap.style.display = needsMedia ? '' : 'none';
    headerWrap.style.display = k === 'text' ? '' : 'none';
    if (k === 'document') {
      mediaLabel.textContent = 'Header PDF Document';
      mediaHint.textContent = 'Upload a sample PDF (used by Meta when reviewing the template).';
      mediaInput.setAttribute('accept', '.pdf,application/pdf');
    } else if (k === 'video') {
      mediaLabel.textContent = 'Header Video';
      mediaHint.textContent = 'Upload an MP4/3GP video banner for this template.';
      mediaInput.setAttribute('accept', 'video/*');
    } else if (k === 'image') {
      mediaLabel.textContent = 'Header Image';
      mediaHint.textContent = 'Upload a JPG or PNG banner image for this template.';
      mediaInput.setAttribute('accept', 'image/*');
    }
    renderPreview();
  }

  kindCards.forEach(function (card) {
    card.addEventListener('click', function () {
      kindInput.value = card.getAttribute('data-kind') || 'text';
      syncKind();
    });
  });

  mediaInput.addEventListener('change', function () {
    clearObjectUrl();
    var file = mediaInput.files && mediaInput.files[0];
    if (file) {
      objectUrl = URL.createObjectURL(file);
    }
    renderPreview();
  });

  function indexesFromBody() {
    var text = bodyEl.value || '';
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

  function persistMap() {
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

  function renderSlots() {
    var idxs = indexesFromBody();
    slotsEl.innerHTML = '';
    emptyEl.style.display = idxs.length ? 'none' : '';
    idxs.forEach(function (n) {
      var key = String(n);
      var field = map[key] || '';
      var sample = field ? (samples[field] || 'Sample') : '';
      var slot = document.createElement('div');
      slot.className = 'wa-slot' + (field ? ' filled' : '');
      slot.dataset.index = key;
      slot.innerHTML =
        '<span class="wa-slot-num">{{' + n + '}}</span>' +
        '<div class="wa-slot-val">' +
          (field ? ('<div>' + escHtml(labelFor(field)) + '</div><div class="small text-muted fw-normal">Example: ' + escHtml(sample) + '</div>')
                 : 'Drop a customer field here') +
        '</div>' +
        (field ? '<button type="button" class="btn-close wa-slot-clear" aria-label="Clear"></button>' : '');
      slot.addEventListener('dragover', function (e) { e.preventDefault(); slot.classList.add('over'); });
      slot.addEventListener('dragleave', function () { slot.classList.remove('over'); });
      slot.addEventListener('drop', function (e) {
        e.preventDefault();
        slot.classList.remove('over');
        assign(key, e.dataTransfer.getData('text/plain') || pendingField);
      });
      slot.addEventListener('click', function (e) {
        if (e.target.classList.contains('wa-slot-clear')) {
          assign(key, '');
          return;
        }
        if (pendingField) assign(key, pendingField);
      });
      slotsEl.appendChild(slot);
    });
    persistMap();
    updateCountersAndValidation();
    renderPreview();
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
    var start = bodyEl.selectionStart || bodyEl.value.length;
    var end = bodyEl.selectionEnd || start;
    bodyEl.value = bodyEl.value.slice(0, start) + token + bodyEl.value.slice(end);
    bodyEl.focus();
    bodyEl.selectionStart = bodyEl.selectionEnd = start + token.length;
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

  function persistButtons() {
    buttonsJsonInput.value = JSON.stringify(buttons);
    btnLimitBadge.textContent = buttons.length + ' / 3 buttons';
    buttonsEmptyEl.style.display = buttons.length ? 'none' : '';
    renderPreview();
  }

  var publishedFlows = [];
  try {
    publishedFlows = JSON.parse(document.getElementById('publishedFlowsJson').textContent || '[]') || [];
  } catch (e) { publishedFlows = []; }

  function renderButtons() {
    buttonsListEl.innerHTML = '';
    buttons.forEach(function (btn, idx) {
      var row = document.createElement('div');
      row.className = 'wa-btn-builder-row';
      var typeLabel = btn.type === 'URL' ? 'CTA · Website'
        : (btn.type === 'PHONE_NUMBER' ? 'CTA · Phone'
        : (btn.type === 'COPY_CODE' ? 'CTA · Copy code'
        : (btn.type === 'FLOW' ? 'CTA · Flow' : 'Quick Reply')));
      var extraField = '';
      if (btn.type === 'URL') {
        extraField = '<div class="col-md-6"><label class="form-label mb-1">Destination URL</label><input type="url" class="form-control form-control-sm wa-b-url" placeholder="https://example.com" value="' + escHtml(btn.url || '') + '"></div>';
      } else if (btn.type === 'PHONE_NUMBER') {
        extraField = '<div class="col-md-6"><label class="form-label mb-1">Phone Number</label><input type="text" class="form-control form-control-sm wa-b-phone" placeholder="+919876543210" value="' + escHtml(btn.phone_number || '') + '"></div>';
      } else if (btn.type === 'COPY_CODE') {
        extraField = '<div class="col-md-6"><label class="form-label mb-1">Offer code example</label><input type="text" maxlength="15" class="form-control form-control-sm wa-b-code" placeholder="SAVE20" value="' + escHtml(btn.example || '') + '"></div>';
      } else if (btn.type === 'FLOW') {
        var opts = publishedFlows.map(function (f) {
          return '<option value="' + escHtml(f.id) + '"' + ((btn.flow_id === f.id) ? ' selected' : '') + '>' + escHtml(f.name) + ' (' + escHtml(f.id) + ')</option>';
        }).join('');
        var actVal = btn.flow_action || '';
        extraField = '<div class="col-md-4"><label class="form-label mb-1">Published Flow</label><select class="form-select form-select-sm wa-b-flow"><option value="">Select Flow</option>' + opts + '</select></div>'
          + '<div class="col-md-3"><label class="form-label mb-1">Launch Mode</label><select class="form-select form-select-sm wa-b-flow-action">'
          + '<option value="">Auto (from Flow)</option>'
          + '<option value="data_exchange"' + (actVal === 'data_exchange' ? ' selected' : '') + '>Data Exchange (Endpoint INIT)</option>'
          + '<option value="navigate"' + (actVal === 'navigate' ? ' selected' : '') + '>Navigate (Static Screen)</option>'
          + '</select></div>';
      }
      var hideLabel = btn.type === 'COPY_CODE';
      row.innerHTML =
        '<div class="d-flex justify-content-between align-items-center mb-2">' +
          '<span class="badge badge-label-primary">' + escHtml(typeLabel) + '</span>' +
          '<button type="button" class="btn btn-sm btn-label-danger btn-icon wa-b-del" title="Remove button"><i class="mdi mdi-close"></i></button>' +
        '</div>' +
        '<div class="row g-2">' +
          (hideLabel ? '' : ('<div class="' + (btn.type === 'FLOW' ? 'col-md-5' : (extraField ? 'col-md-6' : 'col-12')) + '">' +
            '<label class="form-label mb-1">Button Label (max 25 chars)</label>' +
            '<input type="text" maxlength="25" class="form-control form-control-sm wa-b-text" placeholder="e.g. Track Order" value="' + escHtml(btn.text || '') + '">' +
          '</div>')) +
          extraField +
        '</div>';

      var textEl = row.querySelector('.wa-b-text');
      if (textEl) {
        textEl.addEventListener('input', function (e) {
          buttons[idx].text = e.target.value;
          persistButtons();
        });
      }
      var urlEl = row.querySelector('.wa-b-url');
      if (urlEl) {
        urlEl.addEventListener('input', function (e) {
          buttons[idx].url = e.target.value;
          persistButtons();
        });
      }
      var phoneEl = row.querySelector('.wa-b-phone');
      if (phoneEl) {
        phoneEl.addEventListener('input', function (e) {
          buttons[idx].phone_number = e.target.value;
          persistButtons();
        });
      }
      var codeEl = row.querySelector('.wa-b-code');
      if (codeEl) {
        codeEl.addEventListener('input', function (e) {
          buttons[idx].example = e.target.value;
          buttons[idx].text = buttons[idx].text || 'Copy offer code';
          persistButtons();
        });
      }
      var flowEl = row.querySelector('.wa-b-flow');
      var flowActionEl = row.querySelector('.wa-b-flow-action');
      if (flowEl) {
        flowEl.addEventListener('change', function (e) {
          buttons[idx].flow_id = e.target.value;
          var match = publishedFlows.filter(function (f) { return f.id === e.target.value; })[0];
          if (match) {
            buttons[idx].flow_name = match.name;
            buttons[idx].flow_action = match.needs_endpoint ? 'data_exchange' : 'navigate';
            if (flowActionEl) flowActionEl.value = buttons[idx].flow_action;
          }
          persistButtons();
        });
      }
      if (flowActionEl) {
        flowActionEl.addEventListener('change', function (e) {
          buttons[idx].flow_action = e.target.value;
          persistButtons();
        });
      }
      row.querySelector('.wa-b-del').addEventListener('click', function () {
        buttons.splice(idx, 1);
        renderButtons();
      });
      buttonsListEl.appendChild(row);
    });
    persistButtons();
  }

  function addButton(type) {
    if (buttons.length >= 3) {
      if (typeof skToast === 'function') skToast('Maximum 3 buttons supported per template.', 'error');
      return;
    }
    var item = { type: type, text: '' };
    if (type === 'URL') item.url = 'https://';
    if (type === 'PHONE_NUMBER') item.phone_number = '+91';
    if (type === 'COPY_CODE') { item.text = 'Copy offer code'; item.example = ''; }
    if (type === 'FLOW') { item.text = 'Open'; item.flow_id = ''; }
    buttons.push(item);
    renderButtons();
  }

  document.getElementById('addQuickReplyBtn').addEventListener('click', function () { addButton('QUICK_REPLY'); });
  document.getElementById('addUrlBtn').addEventListener('click', function () { addButton('URL'); });
  document.getElementById('addPhoneBtn').addEventListener('click', function () { addButton('PHONE_NUMBER'); });
  document.getElementById('addCopyCodeBtn').addEventListener('click', function () { addButton('COPY_CODE'); });
  document.getElementById('addFlowBtn').addEventListener('click', function () { addButton('FLOW'); });

  [headerInput, footerInput, bodyEl, catEl, langEl].forEach(function (el) {
    if (!el) return;
    el.addEventListener('input', function () {
      updateCountersAndValidation();
      renderPreview();
    });
  });

  syncKind();
  renderSlots();
  renderButtons();
})();
</script>
