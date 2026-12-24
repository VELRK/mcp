<?php
$page_title = 'WhatsApp Inbox';
$page_subtitle = 'Live customer conversations, approved template replies, and Meta Business Agent handoff.';
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    'Inbox',
];
$page_actions = '<a href="' . site_url('admin/whatsapp/templates') . '" class="btn btn-sm btn-light"><i class="mdi mdi-file-document-outline me-1"></i>Templates</a>'
    . '<a href="' . site_url('admin/whatsapp/campaigns') . '" class="btn btn-sm btn-light"><i class="mdi mdi-bullhorn-outline me-1"></i>Campaigns</a>'
    . '<a href="' . site_url('admin/meta/agent') . '" class="btn btn-sm btn-primary"><i class="mdi mdi-robot-outline me-1"></i>Meta Business Agent</a>';
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>

<?php if (empty($ready)): ?>
<div class="alert alert-warning d-flex align-items-center gap-2">
  <i class="mdi mdi-alert-outline fs-18"></i>
  <div>
    Connect <strong>Meta WhatsApp Cloud API</strong> in Settings &rarr; WhatsApp Cloud.
    Webhook URL: <code class="user-select-all"><?= htmlspecialchars($webhook_url) ?></code>
  </div>
</div>
<?php endif; ?>

<style>
#waApp.main-chat-content { align-items: stretch; }
#waApp .chat-area { min-width: 0; display: flex; flex: 1 1 0%; }
#waApp .chat-contact { width: 305px; flex-shrink: 0; }
@media (max-width: 991.98px) {
  #waApp .chat-contact { width: 100%; }
  #waApp .chat-contact > .chat-wrapper { height: 320px !important; min-height: 260px !important; }
}
#waApp .chat-area > .chat-wrapper,
#waApp .chat-contact > .chat-wrapper {
  display: flex;
  flex-direction: column;
  width: 100%;
  height: calc(100vh - 205px);
  min-height: 440px;
  overflow: hidden !important;
}
#waApp .chat-area .chat-conversation,
#waApp #waList {
  flex: 1 1 auto;
  min-height: 0 !important;
  max-height: none !important;
  height: auto !important;
  overflow: auto;
}
#waApp .chat-conversation {
  background: #efeae2 url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23cfc8be' fill-opacity='0.22'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
}
[data-bs-theme="dark"] #waApp .chat-conversation {
  background-color: #0b141a;
  background-image: none;
}
#waApp #waComposer { flex: 0 0 auto; background: var(--sk-surface); }
#waApp #waSendBtn { position: relative; z-index: 2; flex: 0 0 auto; }
#waApp #waBody { resize: none; max-height: 120px; }
#waApp .wa-card {
  width: 280px;
  max-width: 100%;
  background: #fff;
  color: #111b21;
  border-radius: 10px;
  overflow: hidden;
  box-shadow: 0 1px 2px rgba(11, 20, 26, .12);
  margin-bottom: 2px;
}
#waApp .chat-item { width: 100%; justify-content: flex-start; }
#waApp .chat-item.chat-item-end { justify-content: flex-end; text-align: left; }
#waApp .chat-item .chat-content { max-width: min(78%, 420px); width: auto; align-items: stretch; }
#waApp .chat-item-start .chat-bubble {
  background: #fff !important;
  color: #111b21 !important;
  border-radius: 0 10px 10px 10px !important;
  box-shadow: 0 1px 1px rgba(11, 20, 26, .08);
}
#waApp .chat-item-end .chat-bubble {
  background: #d9fdd3 !important;
  color: #111b21 !important;
  border-radius: 10px 0 10px 10px !important;
  box-shadow: 0 1px 1px rgba(11, 20, 26, .08);
}
#waApp .chat-item-end .wa-card { background: #d9fdd3; }
#waApp .wa-quote {
  margin: 4px 6px 0;
  padding: 4px 8px;
  border-left: 3px solid #06cf9c;
  border-radius: 6px;
  background: rgba(11, 20, 26, .06);
  color: #3b4a54;
  font-size: 12px;
}
#waApp .wa-react {
  font-size: 28px;
  line-height: 1.1;
  background: #fff;
  border-radius: 16px;
  padding: 4px 8px;
  box-shadow: 0 1px 1px rgba(11, 20, 26, .15);
}
#waApp .wa-tick { letter-spacing: -2px; color: #667781; }
#waApp .wa-tick-read { color: #53bdeb; }
#waApp .wa-tick-fail { color: #e5484d; letter-spacing: 0; }
#waApp .wa-card-media { width: 100%; max-height: 240px; object-fit: cover; display: block; background: #ece5dd; }
#waApp .wa-card-header { font-weight: 600; padding: 6px 8px 0; }
#waApp .wa-card-body { padding: 6px 8px 4px; white-space: pre-wrap; word-break: break-word; }
#waApp .wa-card-footer { color: #667781; font-size: 12px; padding: 0 8px 6px; }
#waApp .wa-card-vars { color: #667781; font-size: 11px; padding: 0 8px 6px; }
#waApp .wa-card-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  text-align: center;
  color: #027eb5;
  background: rgba(255, 255, 255, .45);
  padding: 10px 10px;
  border: 0;
  border-top: 1px solid rgba(11, 20, 26, .12);
  font-weight: 600;
  text-decoration: none;
  width: 100%;
}
#waApp .wa-flow-ico { font-size: 16px; line-height: 1; }
#waApp .wa-card-row { padding: 7px 8px; border-top: 1px solid rgba(11, 20, 26, .06); }
#waApp .wa-card-row small { display: block; color: #667781; }
#waApp .wa-card-product { display: flex; gap: 8px; align-items: center; padding: 7px 8px; border-top: 1px solid rgba(11, 20, 26, .06); }
#waApp .wa-card-product img { width: 44px; height: 44px; object-fit: cover; border-radius: 4px; flex: 0 0 auto; }
#waApp .wa-doc, #waApp .wa-doc-link {
  display: flex;
  align-items: center;
  gap: 10px;
  margin: 4px;
  padding: 8px 10px;
  border-radius: 8px;
  background: rgba(255, 255, 255, .72);
  color: inherit;
  text-decoration: none;
}
#waApp .wa-doc-ext {
  flex: 0 0 auto;
  min-width: 36px;
  background: #e53935;
  color: #fff;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: .02em;
  border-radius: 4px;
  padding: 8px 6px;
  text-align: center;
}
#waApp .wa-doc-name { font-weight: 600; word-break: break-word; }
#waApp .rich-list-item.active { background: var(--sk-primary-soft); }
</style>

<div class="d-flex flex-wrap flex-lg-nowrap gap-3 main-chat-content" id="waApp"
     data-conv-url="<?= site_url('admin/whatsapp/conversations') ?>"
     data-thread-url="<?= site_url('admin/whatsapp/thread') ?>"
     data-send-url="<?= site_url('admin/whatsapp/send') ?>"
     data-start-url="<?= site_url('admin/whatsapp/start') ?>"
     data-control-url="<?= site_url('admin/whatsapp/thread_control') ?>"
     data-flow-send-url="<?= site_url('admin/whatsapp/flow-studio/send-one') ?>"
     data-window-url="<?= site_url('admin/whatsapp/flow-studio/window-check') ?>">
  <div class="chat-contact">
    <div class="card chat-wrapper overflow-hidden mb-0">
      <div class="d-flex gap-2 p-3 border-bottom">
        <div class="position-relative flex-grow-1">
          <i class="mdi mdi-magnify position-absolute top-50 translate-middle-y text-muted" style="left:11px;pointer-events:none;z-index:2;"></i>
          <input type="search" id="waSearch" class="form-control form-control-sm" style="padding-left:2.2rem !important;" placeholder="Search conversations...">
        </div>
        <button type="button" class="btn btn-primary btn-sm btn-icon flex-shrink-0" data-bs-toggle="modal" data-bs-target="#waStartModal" aria-label="New chat" title="New chat">
          <i class="mdi mdi-plus"></i>
        </button>
      </div>
      <div class="px-3 py-2 border-bottom bg-body-tertiary d-flex justify-content-between align-items-center">
        <span class="text-muted text-uppercase fw-bold" style="font-size:0.68rem;letter-spacing:0.06em;">Conversations</span>
      </div>
      <div class="rich-list rounded-0 rich-list-action" id="waList"></div>
    </div>
  </div>

  <div class="w-100 chat-area">
    <div class="card chat-wrapper overflow-hidden mb-0">
      <div class="px-3 py-3 d-flex flex-wrap gap-2 align-items-center justify-content-between border-bottom" id="waHead">
        <div class="d-flex align-items-center gap-3">
          <div class="avatar-sm avatar avatar-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center" id="waHeadInitial">WA</div>
          <div>
            <span class="mb-0 text-body d-block lh-1 fw-semibold" id="waHeadName">Select a chat</span>
            <small class="text-muted" id="waHeadPhone"></small>
            <small class="d-block mt-1" id="waThreadOwner"></small>
          </div>
        </div>
        <div class="d-flex flex-wrap gap-2" id="waControlBtns">
          <button type="button" class="btn btn-sm btn-outline-primary" id="waWindowBtn" disabled>
            <i class="mdi mdi-clock-check-outline me-1"></i>24h Window &amp; Flow Check
          </button>
          <button type="button" class="btn btn-sm btn-outline-success" id="waReleaseBtn" disabled>
            <i class="mdi mdi-robot-outline me-1"></i>Release to AI
          </button>
        </div>
      </div>
      <div class="px-3 py-2 border-bottom bg-body-tertiary d-none align-items-center justify-content-between flex-wrap gap-2 small" id="waWindowBar">
        <div id="waWindowBarSummary"></div>
        <button type="button" class="btn btn-sm btn-light border" id="waWindowInspectLink">Inspect Details &amp; Test</button>
      </div>
      <div class="chat-conversation">
        <div class="p-3 p-md-4 h-100">
          <div class="chat" id="waThread">
            <div class="text-center text-muted py-5 wa-thread-empty">Choose a conversation or start a new chat.</div>
          </div>
        </div>
      </div>
      <form id="waComposer" enctype="multipart/form-data">
        <input type="hidden" name="conversation_id" id="waConvId" value="">
        <input type="hidden" name="type" id="waType" value="text">
        <div class="px-3 pt-2 pb-1 border-top">
          <select id="waTemplate" class="form-select form-select-sm">
            <option value="">Send approved template…</option>
            <?php foreach (($templates ?? []) as $t): ?>
              <option value="<?= (int) $t['id'] ?>"><?= htmlspecialchars($t['name']) ?> (<?= htmlspecialchars($t['kind']) ?> · <?= htmlspecialchars($t['status']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div id="waMediaPreview" class="px-3 pt-2 d-none">
          <div class="d-flex align-items-center gap-2 border rounded px-2 py-1 bg-body-tertiary">
            <img id="waMediaThumb" alt="" class="rounded d-none" style="width:36px;height:36px;object-fit:cover;">
            <span id="waMediaName" class="small text-truncate"></span>
            <button type="button" class="btn btn-sm btn-link text-danger p-0 ms-auto" id="waMediaClear">Remove</button>
          </div>
        </div>
        <div class="px-3 py-2 bg-body-tertiary border-top mt-2">
          <div class="d-flex align-items-end gap-2">
            <label class="btn btn-light btn-sm btn-icon mb-0 flex-shrink-0" title="Attach media" for="waMedia" style="width:38px;height:38px;">
              <i class="mdi mdi-paperclip fs-18"></i>
            </label>
            <input type="file" name="media" id="waMedia" class="d-none" accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.xls,.xlsx,.txt">
            <textarea name="body" id="waBody" class="form-control" placeholder="Type a message..." rows="1"></textarea>
            <button type="submit" class="btn btn-primary btn-sm btn-icon flex-shrink-0" id="waSendBtn" <?= empty($ready) ? 'disabled' : '' ?> aria-label="Send" title="Send" style="width:38px;height:38px;">
              <i class="mdi mdi-send fs-16"></i>
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="waStartModal" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" id="waStartForm">
      <div class="modal-header">
        <h6 class="modal-title fw-semibold">Start New Chat</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Phone (10-digit Indian mobile)</label>
          <input type="text" name="phone" class="form-control" inputmode="numeric" placeholder="9876543210" required>
        </div>
        <div>
          <label class="form-label">Name (optional)</label>
          <input type="text" name="name" class="form-control" placeholder="Customer name">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Open chat</button>
      </div>
    </form>
  </div>
</div>

<div class="modal fade" id="waWindowModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title fw-semibold"><i class="mdi mdi-clock-check-outline me-1"></i>24-Hour Customer Service Window &amp; Flow Eligibility</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-2 mb-3 small" id="waWinDetails">
          <div class="col-md-6"><div class="border rounded p-2 h-100"><div class="text-muted">Customer Number</div><div class="fw-semibold" id="waWinPhone">—</div></div></div>
          <div class="col-md-6"><div class="border rounded p-2 h-100"><div class="text-muted">Current Window Status</div><div class="fw-semibold" id="waWinStatus">—</div></div></div>
          <div class="col-md-6"><div class="border rounded p-2 h-100"><div class="text-muted">Last Incoming Message Time</div><div class="fw-semibold" id="waWinLastIn">—</div></div></div>
          <div class="col-md-6"><div class="border rounded p-2 h-100"><div class="text-muted">24-Hour Window Expiry Time</div><div class="fw-semibold" id="waWinExpires">—</div></div></div>
          <div class="col-md-6"><div class="border rounded p-2 h-100"><div class="text-muted">Available Sending Methods</div><ul class="mb-0 ps-3 mt-1" id="waWinMethods"></ul></div></div>
          <div class="col-md-6"><div class="border rounded p-2 h-100"><div class="text-muted">Template Approval Status</div><div class="mt-1" id="waWinTplStatus">—</div></div></div>
        </div>

        <div class="border rounded p-3 bg-light mb-3">
          <div class="row g-2 align-items-end">
            <div class="col-md-6">
              <label class="form-label small fw-semibold mb-1">Test 1 — Published Flow (Standalone without template)</label>
              <select id="waWinFlowSelect" class="form-select form-select-sm">
                <option value="">— Select published Flow —</option>
                <?php foreach (($flows ?? []) as $fl): if (empty($fl['meta_flow_id'])) continue; ?>
                  <option value="<?= (int)$fl['id'] ?>"><?= htmlspecialchars((string)$fl['name']) ?> (<?= htmlspecialchars((string)$fl['meta_status']) ?> · <?= htmlspecialchars((string)$fl['meta_flow_id']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <button type="button" class="btn btn-sm btn-outline-primary w-100" id="waWinTestStandaloneBtn">
                <i class="mdi mdi-sitemap me-1"></i>Test Standalone Flow (No Template)
              </button>
            </div>
            <div class="col-md-6 mt-2">
              <label class="form-label small fw-semibold mb-1">Test 2 — Approved Template (for 24h+ or Flow button)</label>
              <select id="waWinTplSelect" class="form-select form-select-sm">
                <option value="">— Select template —</option>
                <?php foreach (($templates ?? []) as $t): ?>
                  <option value="<?= (int)$t['id'] ?>"><?= htmlspecialchars((string)$t['name']) ?> · <?= htmlspecialchars((string)$t['status']) ?> (<?= htmlspecialchars((string)$t['kind']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6 mt-2">
              <button type="button" class="btn btn-sm btn-outline-success w-100" id="waWinTestTemplateBtn">
                <i class="mdi mdi-file-check-outline me-1"></i>Test Approved Template Send
              </button>
            </div>
          </div>
        </div>

        <div class="small">
          <div class="mb-2"><strong>Exact Failure Reason (if any):</strong> <span id="waWinFailReason" class="text-danger">None</span></div>
          <div><strong>Actual Meta Cloud API Response:</strong></div>
          <pre id="waWinApiResp" class="bg-dark text-light p-2 rounded small mb-0 mt-1" style="max-height:220px;overflow:auto;white-space:pre-wrap">Select a test above or inspect webhook status.</pre>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  var app = document.getElementById('waApp');
  if (!app) return;
  var convUrl = app.dataset.convUrl;
  var threadUrl = app.dataset.threadUrl;
  var sendUrl = app.dataset.sendUrl;
  var startUrl = app.dataset.startUrl;
  var controlUrl = app.dataset.controlUrl;
  var flowSendUrl = app.dataset.flowSendUrl;
  var windowUrl = app.dataset.windowUrl;
  var activeId = 0;
  var lastMsgId = 0;
  var currentWindow = null;

  function setThreadOwner(owner) {
    var el = document.getElementById('waThreadOwner');
    var take = document.getElementById('waTakeBtn');
    var release = document.getElementById('waReleaseBtn');
    var label = owner || 'meta_agent';
    var map = { meta_agent: 'Owner: Meta Business Agent', app: 'Owner: App / teammate', human: 'Owner: Human handoff' };
    if (el) {
      el.textContent = map[label] || ('Owner: ' + label);
      el.className = 'd-block mt-1 small ' + (label === 'meta_agent' ? 'text-success' : 'text-primary');
    }
    if (take) take.disabled = !activeId || label === 'app' || label === 'human';
    if (release) release.disabled = !activeId || label === 'meta_agent';
  }
  function threadControl(action) {
    if (!activeId || !controlUrl) return;
    var fd = new FormData();
    fd.append('conversation_id', String(activeId));
    fd.append('action', action);
    fetch(controlUrl, { method: 'POST', body: fd, headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.success) { alert(d.message || 'Thread control failed'); return; }
        setThreadOwner(d.thread_owner || (action === 'release' ? 'meta_agent' : 'app'));
      });
  }
  var takeBtn = document.getElementById('waTakeBtn');
  var releaseBtn = document.getElementById('waReleaseBtn');
  if (takeBtn) takeBtn.addEventListener('click', function () { threadControl('take'); });
  if (releaseBtn) releaseBtn.addEventListener('click', function () { threadControl('release'); });

  function esc(s) {
    return String(s || '').replace(/[&<>"']/g, function (c) {
      return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]);
    });
  }
  function clock(s) {
    var raw = String(s || '');
    var t = raw.slice(11, 16);
    if (t.length < 5) return '';
    var h = parseInt(t.slice(0, 2), 10);
    if (isNaN(h)) return t;
    var m = t.slice(3, 5);
    var ap = h >= 12 ? 'pm' : 'am';
    h = h % 12;
    if (h === 0) h = 12;
    return h + ':' + m + ' ' + ap;
  }
  function initials(name, phone) {
    var n = (name || phone || 'WA').trim();
    return n.slice(0, 2).toUpperCase();
  }
  function renderList(rows) {
    var box = document.getElementById('waList');
    var target = box.querySelector('.simplebar-content') || box;
    if (!rows.length) {
      target.innerHTML = '<div class="p-4 text-muted text-center small">No chats yet.</div>';
      return;
    }
    target.innerHTML = rows.map(function (r) {
      var unread = Number(r.unread || 0);
      return '<a href="#" class="rich-list-item px-3 py-2 border-bottom align-items-start' + (Number(r.id) === activeId ? ' active' : '') + '" data-id="' + r.id + '">'
        + '<div class="rich-list-prepend"><div class="avatar-xs avatar avatar-circle bg-primary-subtle text-primary fw-semibold d-flex align-items-center justify-content-center">'
        + esc(initials(r.name, r.phone)) + '</div></div>'
        + '<div class="rich-list-content"><h6 class="rich-list-title fs-13">' + esc(r.name || r.phone) + '</h6>'
        + '<span class="rich-list-subtitle fs-12">' + esc(r.last_message || '') + '</span></div>'
        + '<div class="rich-list-append gap-1 flex-column align-items-end"><small class="text-muted" style="font-size:11px;">' + esc(clock(r.last_at)) + '</small>'
        + (unread ? '<span class="badge bg-primary rounded-pill fs-11">' + unread + '</span>' : '')
        + '</div></a>';
    }).join('');
    target.querySelectorAll('[data-id]').forEach(function (el) {
      el.addEventListener('click', function (e) { e.preventDefault(); openThread(Number(el.dataset.id)); });
    });
  }
  function waFmt(s) {
    var t = esc(s);
    t = t.replace(/```([^`\n]+)```/g, '<code>$1</code>');
    t = t.replace(/(^|[\s>])\*(\S(?:[^\n]*?\S)?)\*(?=$|[\s<])/g, '$1<strong>$2</strong>');
    t = t.replace(/(^|[\s>])_(\S(?:[^\n]*?\S)?)_(?=$|[\s<])/g, '$1<em>$2</em>');
    t = t.replace(/(^|[\s>])~(\S(?:[^\n]*?\S)?)~(?=$|[\s<])/g, '$1<s>$2</s>');
    return t.replace(/\n/g, '<br>');
  }
  function waTick(m) {
    if (String(m.direction || '') !== 'out') return '';
    var status = String(m.status || '');
    if (status === 'read') return ' <span class="wa-tick wa-tick-read" title="Read">✓✓</span>';
    if (status === 'delivered') return ' <span class="wa-tick" title="Delivered">✓✓</span>';
    if (status === 'failed') {
      var err = String(m.error_text || 'Failed');
      return ' <span class="wa-tick wa-tick-fail" title="' + esc(err) + '">!</span>';
    }
    if (status === 'received') return '';
    return ' <span class="wa-tick" title="Sent">✓</span>';
  }
  function waQuote(view) {
    if (!view || !view.quote) return '';
    return '<div class="wa-quote">' + waFmt(view.quote) + '</div>';
  }
  function waDocChip(url, filename) {
    var name = filename || 'Document.pdf';
    var ext = String(name.split('.').pop() || 'PDF').replace(/[^a-z0-9]/gi, '').slice(0, 4).toUpperCase() || 'PDF';
    var inner = '<span class="wa-doc-ext">' + esc(ext) + '</span><span class="wa-doc-name">' + esc(name) + '</span>';
    if (url && url.indexOf('http') === 0) {
      return '<a class="wa-doc-link" href="' + esc(url) + '" target="_blank" rel="noopener">' + inner + '</a>';
    }
    return '<div class="wa-doc">' + inner + '</div>';
  }
  function waMediaHtml(kind, url, filename) {
    if (kind === 'document') return waDocChip(url, filename);
    if (!url || url.indexOf('http') !== 0) return '';
    if (kind === 'image' || kind === 'sticker') {
      return '<img src="' + esc(url) + '" alt="" class="wa-card-media">';
    }
    if (kind === 'video') {
      return '<video src="' + esc(url) + '" controls playsinline class="wa-card-media"></video>';
    }
    if (kind === 'audio') {
      return '<audio src="' + esc(url) + '" controls class="w-100 px-2 py-2"></audio>';
    }
    return '<img src="' + esc(url) + '" alt="" class="wa-card-media">';
  }
  function bubbleHtml(m) {
    var end = String(m.direction || '') === 'out';
    var view = m.view || null;
    var inner = '';
    if (view && view.kind === 'reaction') {
      var emoji = String(view.emoji || view.text || '');
      inner = '<div class="wa-react">' + (emoji ? esc(emoji) : '👍') + '</div>' + waQuote(view);
    } else if (view && view.kind && view.kind !== 'text' && view.kind !== 'reply') {
      var kind = String(view.kind);
      var mediaKind = (kind === 'image' || kind === 'video' || kind === 'audio' || kind === 'document' || kind === 'sticker') ? kind : 'image';
      if (kind === 'template' && view.filename) mediaKind = 'document';
      var media = waMediaHtml(mediaKind, view.media_url || m.media_url || '', view.filename || '');
      if (kind !== 'image' && kind !== 'video' && kind !== 'audio' && kind !== 'document' && kind !== 'sticker' && kind !== 'template' && !(view.media_url || m.media_url)) {
        media = '';
      }
      if (kind === 'template' && !(view.media_url || m.media_url) && !view.filename) {
        media = '';
      }
      var products = (view.products || []).map(function (p) {
        return '<div class="wa-card-product">'
          + (p.image ? '<img src="' + esc(p.image) + '" alt="">' : '')
          + '<div><div>' + waFmt(p.title || p.id || 'Product') + '</div>'
          + (p.id ? '<small class="text-muted">' + esc(p.id) + '</small>' : '')
          + '</div></div>';
      }).join('');
      var rows = (view.rows || []).map(function (r) {
        return '<div class="wa-card-row"><div>' + esc(r.title || '') + '</div>'
          + (r.description ? '<small>' + esc(r.description) + '</small>' : '')
          + '</div>';
      }).join('');
      var buttons = (view.buttons || []).map(function (b) {
        var icon = (kind === 'flow' || b.flow) ? '<span class="wa-flow-ico">▣</span>' : '';
        if (b.url) {
          return '<a class="wa-card-btn" href="' + esc(b.url) + '" target="_blank" rel="noopener">' + icon + esc(b.title || 'Open') + '</a>';
        }
        return '<div class="wa-card-btn">' + icon + esc(b.title || '') + '</div>';
      }).join('');
      var vars = (view.variables || []).map(function (v) {
        return '{{' + esc(String(v.n || '')) + '}} ' + esc(String(v.value || ''));
      }).join(' · ');
      inner = '<div class="wa-card">'
        + waQuote(view)
        + media
        + (view.header ? '<div class="wa-card-header">' + waFmt(view.header) + '</div>' : '')
        + (view.text ? '<div class="wa-card-body">' + waFmt(view.text) + '</div>' : '')
        + (view.footer ? '<div class="wa-card-footer">' + waFmt(view.footer) + '</div>' : '')
        + (vars ? '<div class="wa-card-vars">' + vars + '</div>' : '')
        + products
        + rows
        + buttons
        + '</div>';
    } else {
      var url = String((view && view.media_url) || m.media_url || '');
      var http = url.indexOf('http') === 0;
      var type = String((view && view.kind) || m.type || '');
      var media = '';
      if (http && (type === 'image' || type === 'sticker')) {
        media = '<img src="' + esc(url) + '" alt="" class="rounded mb-2" style="max-width:220px;">';
      } else if (http && type === 'video') {
        media = '<video src="' + esc(url) + '" controls playsinline class="rounded mb-2" style="max-width:220px;"></video>';
      } else if (http && type === 'audio') {
        media = '<audio src="' + esc(url) + '" controls class="mb-2"></audio>';
      } else if (type === 'document') {
        media = waDocChip(http ? url : '', (view && view.filename) || '');
      }
      var label = String((view && view.text) || m.body || '');
      var skipText = media && (label === '' || label.toLowerCase() === type || type === 'document');
      var vars = ((view && view.variables) || []).map(function (v) {
        return '{{' + esc(String(v.n || '')) + '}} ' + esc(String(v.value || ''));
      }).join(' · ');
      inner = waQuote(view) + media + (skipText ? '' : (label ? '<p class="chat-bubble">' + waFmt(label) + (vars ? '<span class="d-block text-muted mt-1" style="font-size:11px;">' + vars + '</span>' : '') + '</p>' : ''));
    }
    var failNote = '';
    if (end && String(m.status || '') === 'failed') {
      var errTxt = String(m.error_text || 'Message failed to deliver.');
      if (errTxt.toLowerCase().indexOf('re-engagement') !== -1 && currentWindow) {
        if (currentWindow.window_open) {
          errTxt += ' (Window currently open until ' + (currentWindow.window_expires_display || '') + ' — check message timestamp)';
        } else {
          errTxt += ' (Last incoming: ' + (currentWindow.last_inbound_display || 'None') + '; Window expired: ' + (currentWindow.window_expires_display || 'N/A') + ' — send an approved Template)';
        }
      }
      failNote = '<div class="small text-danger mt-1" style="font-size:11px;max-width:320px;text-align:right;">! ' + esc(errTxt) + '</div>';
    }
    return '<div class="chat-item ' + (end ? 'chat-item-end' : 'chat-item-start') + '" data-mid="' + m.id + '">'
      + '<div class="chat-content">' + inner
      + '<span class="chat-time text-muted fs-12">' + esc(clock(m.created_at)) + waTick(m) + '</span>'
      + failNote
      + '</div></div>';
  }
  function renderWindowState(w) {
    currentWindow = w || null;
    var bar = document.getElementById('waWindowBar');
    var sum = document.getElementById('waWindowBarSummary');
    var wbtn = document.getElementById('waWindowBtn');
    if (wbtn) wbtn.disabled = !activeId;
    if (!w) {
      if (bar) { bar.classList.add('d-none'); bar.classList.remove('d-flex'); }
      return;
    }
    if (bar && sum) {
      var isOpen = !!w.window_open;
      var badge = isOpen
        ? '<span class="badge bg-success-subtle text-success me-2">24h Window OPEN (' + esc(w.remaining_human || '') + ' left)</span>'
        : '<span class="badge bg-danger-subtle text-danger me-2">24h Window CLOSED</span>';
      var tSummary = w.template_summary || {};
      sum.innerHTML = badge
        + '<span class="text-muted">Last reply: <strong>' + esc(w.last_inbound_display || 'None') + '</strong> · '
        + 'Expires: <strong>' + esc(w.window_expires_display || 'N/A') + '</strong> · '
        + 'Approved Templates: <strong>' + Number(tSummary.approved_count || 0) + '</strong> (Flow templates approved: <strong>' + Number(tSummary.flow_approved_count || 0) + '</strong>)</span>';
      bar.classList.remove('d-none');
      bar.classList.add('d-flex');
    }
    var pEl = document.getElementById('waWinPhone');
    if (pEl) pEl.textContent = w.customer_phone || '—';
    var sEl = document.getElementById('waWinStatus');
    if (sEl) sEl.innerHTML = w.window_open
      ? '<span class="badge bg-success-subtle text-success">' + esc(w.status_label || 'OPEN') + '</span>'
      : '<span class="badge bg-danger-subtle text-danger">' + esc(w.status_label || 'CLOSED') + '</span>';
    var lEl = document.getElementById('waWinLastIn');
    if (lEl) lEl.textContent = w.last_inbound_display || 'None recorded';
    var eEl = document.getElementById('waWinExpires');
    if (eEl) eEl.textContent = w.window_expires_display || 'N/A';
    var mEl = document.getElementById('waWinMethods');
    if (mEl) {
      mEl.innerHTML = (w.available_methods || []).map(function (m) {
        return '<li>' + esc(m) + '</li>';
      }).join('') || '<li>—</li>';
    }
    var tEl = document.getElementById('waWinTplStatus');
    if (tEl) {
      var ts = w.template_summary || {};
      var ft = (ts.flow_templates || []).map(function (f) {
        return '<div><code>' + esc(f.name) + '</code> — <span class="badge ' + (f.status === 'APPROVED' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning') + '">' + esc(f.status) + '</span></div>';
      }).join('');
      tEl.innerHTML = '<div>Approved total: <strong>' + Number(ts.approved_count || 0) + '</strong> · Pending: <strong>' + Number(ts.pending_count || 0) + '</strong> · Approved Flow-button templates: <strong>' + Number(ts.flow_approved_count || 0) + '</strong></div>'
        + (ft || '<div class="text-muted">No FLOW-button templates configured yet.</div>');
    }
    var fEl = document.getElementById('waWinFailReason');
    if (fEl) {
      if (w.last_failure && w.last_failure.error_text) {
        fEl.textContent = w.last_failure.error_text + ' (wamid: ' + (w.last_failure.wamid || '—') + ' @ ' + (w.last_failure.created_at || '') + ')';
      } else if (!w.window_open) {
        fEl.textContent = w.reason || '24h window closed';
      } else {
        fEl.textContent = 'None (24h window open)';
      }
    }
  }

  function renderThread(payload, append) {
    if (payload.window_status) renderWindowState(payload.window_status);
    var thread = document.getElementById('waThread');
    var msgs = payload.messages || [];
    if (!append) {
      thread.innerHTML = msgs.length ? msgs.map(bubbleHtml).join('') : '<div class="text-center text-muted py-5 wa-thread-empty">No messages yet.</div>';
      lastMsgId = msgs.length ? Number(msgs[msgs.length - 1].id) : 0;
    } else if (msgs.length) {
      appendBubbles(msgs);
    }
    scrollThread();
    if (payload.conversation) {
      var name = payload.conversation.name || payload.conversation.phone;
      document.getElementById('waHeadName').textContent = name;
      document.getElementById('waHeadPhone').textContent = payload.conversation.phone;
      document.getElementById('waHeadInitial').textContent = initials(payload.conversation.name, payload.conversation.phone);
      document.getElementById('waConvId').value = payload.conversation.id;
      setThreadOwner(payload.thread_owner || payload.conversation.thread_owner || 'meta_agent');
    }
  }
  function scrollThread() {
    var thread = document.getElementById('waThread');
    var scroller = thread.closest('.simplebar-content-wrapper') || thread.closest('.chat-conversation') || thread.parentElement;
    if (scroller) scroller.scrollTop = scroller.scrollHeight;
  }
  function appendBubbles(msgs) {
    var thread = document.getElementById('waThread');
    var empty = thread.querySelector('.wa-thread-empty');
    if (empty) empty.remove();
    msgs.forEach(function (m) {
      var id = Number(m.id);
      if (!id || thread.querySelector('[data-mid="' + id + '"]')) {
        if (id) lastMsgId = Math.max(lastMsgId, id);
        return;
      }
      thread.insertAdjacentHTML('beforeend', bubbleHtml(m));
      lastMsgId = Math.max(lastMsgId, id);
    });
    scrollThread();
  }
  function clearMedia() {
    var input = document.getElementById('waMedia');
    input.value = '';
    document.getElementById('waType').value = document.getElementById('waTemplate').value ? 'template' : 'text';
    document.getElementById('waMediaPreview').classList.add('d-none');
    document.getElementById('waMediaThumb').classList.add('d-none');
    document.getElementById('waMediaThumb').removeAttribute('src');
    document.getElementById('waMediaName').textContent = '';
  }
  function loadList() {
    var q = document.getElementById('waSearch').value;
    fetch(convUrl + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (d) { if (d.success) renderList(d.conversations || []); });
  }
  function openThread(id) {
    activeId = id;
    lastMsgId = 0;
    fetch(threadUrl + '/' + id, { headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (d) { if (d.success) { renderThread(d, false); loadList(); } });
  }
  function poll() {
    if (!activeId) { loadList(); return; }
    fetch(threadUrl + '/' + activeId + '?after=' + lastMsgId, { headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (d) { if (d.success) renderThread(d, true); loadList(); });
  }
  document.getElementById('waSearch').addEventListener('input', loadList);
  document.getElementById('waMedia').addEventListener('change', function () {
    var f = this.files && this.files[0];
    var type = document.getElementById('waTemplate').value ? 'template' : 'text';
    var preview = document.getElementById('waMediaPreview');
    var thumb = document.getElementById('waMediaThumb');
    if (!f) { clearMedia(); return; }
    var mime = f.type || '';
    if (mime.indexOf('video') === 0) type = 'video';
    else if (mime.indexOf('audio') === 0) type = 'audio';
    else if (mime.indexOf('image') === 0) type = 'image';
    else type = 'document';
    document.getElementById('waType').value = type;
    document.getElementById('waMediaName').textContent = f.name;
    preview.classList.remove('d-none');
    if (type === 'image') {
      var reader = new FileReader();
      reader.onload = function () { thumb.src = reader.result; thumb.classList.remove('d-none'); };
      reader.readAsDataURL(f);
    } else {
      thumb.classList.add('d-none');
      thumb.removeAttribute('src');
    }
  });
  document.getElementById('waMediaClear').addEventListener('click', clearMedia);
  document.getElementById('waBody').addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      var form = document.getElementById('waComposer');
      if (typeof form.requestSubmit === 'function') form.requestSubmit();
      else form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    }
  });
  var sending = false;
  document.getElementById('waComposer').addEventListener('submit', function (e) {
    e.preventDefault();
    if (sending) return;
    if (!activeId) { alert('Select a chat first.'); return; }
    var tpl = document.getElementById('waTemplate').value;
    var hasFile = document.getElementById('waMedia').files && document.getElementById('waMedia').files.length;
    if (tpl && !hasFile) document.getElementById('waType').value = 'template';
    var body = document.getElementById('waBody').value.trim();
    if (!tpl && !hasFile && body === '') { alert('Type a message or attach a file.'); return; }
    var fd = new FormData(this);
    if (tpl) fd.set('template_id', tpl);
    var btn = document.getElementById('waSendBtn');
    var icon = btn.innerHTML;
    sending = true;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-label="Sending"></span>';
    fetch(sendUrl, { method: 'POST', body: fd, headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.text(); })
      .then(function (t) {
        try { return JSON.parse(t); } catch (err) { return { success: false, message: 'Send failed.' }; }
      })
      .then(function (d) {
        if (d.chat_message) appendBubbles([d.chat_message]);
        if (d.thread_owner) setThreadOwner(d.thread_owner);
        if (!d.success) { alert(d.message || 'Send failed'); return; }
        document.getElementById('waBody').value = '';
        document.getElementById('waTemplate').value = '';
        clearMedia();
        loadList();
      })
      .catch(function () { alert('Send failed.'); })
      .then(function () {
        sending = false;
        btn.disabled = <?= empty($ready) ? 'true' : 'false' ?>;
        btn.innerHTML = icon;
      });
  });
  document.getElementById('waStartForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var fd = new FormData(this);
    fetch(startUrl, { method: 'POST', body: fd, headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.success) { alert(d.message || 'Could not start chat'); return; }
        bootstrap.Modal.getOrCreateInstance(document.getElementById('waStartModal')).hide();
        openThread(Number(d.conversation.id));
      });
  });
  function openWindowModal() {
    if (!activeId) return;
    if (currentWindow) renderWindowState(currentWindow);
    var m = document.getElementById('waWindowModal');
    if (m && window.bootstrap) bootstrap.Modal.getOrCreateInstance(m).show();
  }
  var winBtn = document.getElementById('waWindowBtn');
  var winLink = document.getElementById('waWindowInspectLink');
  if (winBtn) winBtn.addEventListener('click', openWindowModal);
  if (winLink) winLink.addEventListener('click', openWindowModal);

  var testStandaloneBtn = document.getElementById('waWinTestStandaloneBtn');
  if (testStandaloneBtn) testStandaloneBtn.addEventListener('click', function () {
    if (!activeId || !currentWindow) return;
    var flowId = document.getElementById('waWinFlowSelect').value;
    if (!flowId) { alert('Select a published Flow first.'); return; }
    var respEl = document.getElementById('waWinApiResp');
    var failEl = document.getElementById('waWinFailReason');
    respEl.textContent = 'Calling Meta Cloud API (standalone interactive Flow without template)…';
    testStandaloneBtn.disabled = true;
    var fd = new FormData();
    fd.append('flow_id', flowId);
    fd.append('phone', currentWindow.customer_phone || '');
    fd.append('channel', 'interactive');
    fd.append('ajax', '1');
    fetch(flowSendUrl, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        respEl.textContent = JSON.stringify(d, null, 2);
        if (!d.ok) {
          failEl.textContent = d.error || 'Failed';
        } else {
          failEl.textContent = 'Accepted synchronously by Meta (checking webhook status in 4s…)';
          setTimeout(function () {
            fetch(threadUrl + '/' + activeId, { headers: { 'Accept': 'application/json' } })
              .then(function (r) { return r.json(); })
              .then(function (td) {
                if (td && td.window_status) {
                  renderWindowState(td.window_status);
                  if (td.window_status.last_failure) {
                    failEl.textContent = 'Webhook status failed: ' + td.window_status.last_failure.error_text + ' (wamid: ' + td.window_status.last_failure.wamid + ')';
                  }
                }
                if (td && td.success) renderThread(td, false);
              });
          }, 4000);
        }
      })
      .catch(function (e) { respEl.textContent = e.message || 'Request failed'; })
      .finally(function () { testStandaloneBtn.disabled = false; });
  });

  var testTplBtn = document.getElementById('waWinTestTemplateBtn');
  if (testTplBtn) testTplBtn.addEventListener('click', function () {
    if (!activeId) return;
    var tplId = document.getElementById('waWinTplSelect').value;
    if (!tplId) { alert('Select a template first.'); return; }
    var respEl = document.getElementById('waWinApiResp');
    var failEl = document.getElementById('waWinFailReason');
    respEl.textContent = 'Calling Meta Cloud API (approved template)…';
    testTplBtn.disabled = true;
    var fd = new FormData();
    fd.append('conversation_id', String(activeId));
    fd.append('type', 'template');
    fd.append('template_id', tplId);
    fetch(sendUrl, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        respEl.textContent = JSON.stringify(d, null, 2);
        if (!d.success) failEl.textContent = d.message || 'Template send failed';
        else {
          failEl.textContent = 'None (template sent — checking webhook status in 3s…)';
          setTimeout(function () {
            fetch(threadUrl + '/' + activeId, { headers: { 'Accept': 'application/json' } })
              .then(function (r) { return r.json(); })
              .then(function (td) { if (td && td.success) renderThread(td, false); });
          }, 3000);
        }
      })
      .catch(function (e) { respEl.textContent = e.message || 'Request failed'; })
      .finally(function () { testTplBtn.disabled = false; });
  });

  loadList();
  setInterval(poll, 5000);
})();
</script>
