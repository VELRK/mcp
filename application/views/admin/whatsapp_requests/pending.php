<?php
$requests = $requests ?? [];
$pending_count = (int)($pending_count ?? count($requests));
$active_accounts = $active_accounts ?? [];
$inactive_accounts = $inactive_accounts ?? [];
$cfg = $cfg ?? [];
$appId = (string)($cfg['app_id'] ?? '');
$configId = (string)($cfg['config_id'] ?? '1661379532355089');
$hasSecret = !empty($cfg['app_secret']);
$selected = (int)($selected_request_id ?? 0);
$page_title = 'WhatsApp Numbers & Requests';
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    'Vendor Numbers',
];
$this->load->view('admin/partials/page_title', compact('page_title', 'breadcrumb'));
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div class="small text-muted">
    Reconnect signs in WhatsApp. Sign in catalog updates Commerce Manager for that number only.
    Coexistence is separate: use it for a new Cloud API number or an existing WhatsApp Business app number.
    <?php if ($pending_count > 0): ?>
      <span class="badge badge-label-danger ms-1"><?= $pending_count ?> pending</span>
    <?php endif; ?>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="<?= site_url('admin/whatsapp/templates') ?>" class="btn btn-sm btn-label-primary">
      <i class="mdi mdi-file-document-outline me-1"></i> Templates
    </a>
    <a href="<?= site_url('admin/meta') ?>" class="btn btn-sm btn-light border">
      <i class="mdi mdi-facebook me-1"></i> Meta app
    </a>
  </div>
</div>

<?php if ($appId === '' || !$hasSecret): ?>
  <div class="alert alert-warning">
    Save <strong>App ID</strong> and <strong>App Secret</strong> on
    <a href="<?= site_url('admin/meta') ?>">Facebook / WhatsApp login</a> before using Embed Login.
  </div>
<?php endif; ?>

<div class="card sk-table-card mb-3">
  <div class="card-header">
    <h5 class="card-title mb-0">Pending Requests <span class="badge badge-label-danger ms-1"><?= $pending_count ?></span></h5>
    <span class="small text-muted" id="waLoginStatus"></span>
  </div>
  <div class="card-body p-0">
    <?php if (empty($requests)): ?>
      <div class="sk-empty-state"><i class="mdi mdi-check-circle-outline"></i>No pending requests.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>ID</th>
              <th>Vendor</th>
              <th>Requested phone</th>
              <th>Note</th>
              <th>Created</th>
              <th class="text-end">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($requests as $r): ?>
              <tr id="req-row-<?= (int)$r['id'] ?>" class="<?= (int)$r['id'] === $selected ? 'table-warning' : '' ?>">
                <td>#<?= (int)$r['id'] ?></td>
                <td>
                  <a href="<?= site_url('admin/vendors/view/'.(int)$r['vendor_id']) ?>" class="fw-semibold">
                    <?= htmlspecialchars($r['vendor_name'] ?? ('Vendor #'.(int)$r['vendor_id'])) ?>
                  </a>
                  <?php if (!empty($r['vendor_email'])): ?>
                    <div class="small text-muted"><?= htmlspecialchars($r['vendor_email']) ?></div>
                  <?php endif; ?>
                </td>
                <td class="font-monospace small"><?= htmlspecialchars($r['display_phone'] ?: $r['phone_number_id'] ?: '—') ?></td>
                <td class="small"><?= htmlspecialchars($r['note'] ?? '') ?></td>
                <td class="small text-muted"><?= htmlspecialchars($r['created_at'] ?? '') ?></td>
                <td class="text-end text-nowrap">
                  <button type="button"
                          class="btn btn-sm btn-primary wa-embed-btn"
                          data-request-id="<?= (int)$r['id'] ?>"
                          data-account-id="0"
                          data-vendor-id="<?= (int)$r['vendor_id'] ?>"
                          data-vendor-name="<?= htmlspecialchars($r['vendor_name'] ?? '', ENT_QUOTES) ?>"
                          <?= ($appId === '' || !$hasSecret) ? 'disabled' : '' ?>>
                    <i class="bi bi-facebook me-1"></i> Embed Login
                  </button>
                  <button type="button"
                          class="btn btn-sm btn-outline-success wa-coex-btn"
                          title="Coexistence: new Cloud API number or existing WhatsApp Business app number"
                          data-request-id="<?= (int)$r['id'] ?>"
                          data-account-id="0"
                          data-vendor-id="<?= (int)$r['vendor_id'] ?>"
                          data-vendor-name="<?= htmlspecialchars($r['vendor_name'] ?? '', ENT_QUOTES) ?>"
                          <?= ($appId === '' || !$hasSecret) ? 'disabled' : '' ?>>
                    <i class="bi bi-whatsapp me-1"></i> Coexistence
                  </button>
                  <form method="post" action="<?= site_url('admin/whatsapp_requests/reject/'.$r['id']) ?>" class="d-inline">
                    <button class="btn btn-sm btn-outline-danger" type="submit" onclick="return confirm('Reject this request?');">Reject</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="card sk-table-card mb-3">
  <div class="card-header">
    <h5 class="card-title mb-0">Active Numbers <span class="badge badge-label-success ms-1"><?= count($active_accounts) ?></span></h5>
  </div>
  <div class="card-body p-0">
    <?php if (empty($active_accounts)): ?>
      <div class="sk-empty-state"><i class="mdi mdi-whatsapp"></i>No connected WhatsApp numbers yet.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Vendor</th>
              <th>Display</th>
              <th>Phone Number ID</th>
              <th>WABA ID</th>
              <th>Updated</th>
              <th class="text-end">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($active_accounts as $a): ?>
              <tr>
                <td>
                  <a href="<?= site_url('admin/vendors/view/'.(int)$a['vendor_id']) ?>" class="fw-semibold">
                    <?= htmlspecialchars($a['vendor_name'] ?? ('Vendor #'.(int)$a['vendor_id'])) ?>
                  </a>
                </td>
                <td>
                  <?= htmlspecialchars($a['display_phone'] ?: '—') ?>
                  <?php if (($a['onboarding_mode'] ?? '') === 'coexistence'): ?>
                    <div class="small"><span class="badge bg-success">Coexistence</span> <?= htmlspecialchars((string)($a['coexistence_status'] ?? '')) ?></div>
                  <?php elseif (($a['onboarding_mode'] ?? '') === 'cloud'): ?>
                    <div class="small text-muted">Cloud API</div>
                  <?php endif; ?>
                </td>
                <td class="font-monospace small"><?= htmlspecialchars($a['phone_number_id'] ?? '') ?></td>
                <td class="font-monospace small"><?= htmlspecialchars($a['waba_id'] ?: '—') ?></td>
                <td class="small text-muted"><?= htmlspecialchars($a['updated_at'] ?? '') ?></td>
                <td class="text-end text-nowrap">
                  <button type="button"
                          class="btn btn-sm btn-primary wa-embed-btn"
                          data-request-id="0"
                          data-account-id="<?= (int)$a['id'] ?>"
                          data-vendor-id="<?= (int)$a['vendor_id'] ?>"
                          data-vendor-name="<?= htmlspecialchars($a['vendor_name'] ?? '', ENT_QUOTES) ?>"
                          <?= ($appId === '' || !$hasSecret) ? 'disabled' : '' ?>>
                    <i class="bi bi-facebook me-1"></i> Reconnect
                  </button>
                  <button type="button"
                          class="btn btn-sm btn-outline-success wa-coex-btn"
                          title="Coexistence: keep this number on the WhatsApp Business app and Cloud API"
                          data-request-id="0"
                          data-account-id="<?= (int)$a['id'] ?>"
                          data-vendor-id="<?= (int)$a['vendor_id'] ?>"
                          data-vendor-name="<?= htmlspecialchars($a['vendor_name'] ?? '', ENT_QUOTES) ?>"
                          <?= ($appId === '' || !$hasSecret) ? 'disabled' : '' ?>>
                    <i class="bi bi-whatsapp me-1"></i> Coexistence
                  </button>
                  <button type="button"
                          class="btn btn-sm btn-outline-primary wa-catalog-btn"
                          data-account-id="<?= (int)$a['id'] ?>"
                          data-vendor-name="<?= htmlspecialchars(($a['vendor_name'] ?? '') . ' ' . ($a['display_phone'] ?? ''), ENT_QUOTES) ?>"
                          <?= ($appId === '' || !$hasSecret) ? 'disabled' : '' ?>>
                    <i class="bi bi-shop me-1"></i> Sign in catalog
                  </button>
                  <a class="btn btn-sm btn-success"
                     href="<?= site_url('admin/whatsapp/templates?vendor_id='.(int)$a['vendor_id']) ?>">
                    <i class="bi bi-file-earmark-plus me-1"></i> Templates
                  </a>
                  <form method="post" action="<?= site_url('admin/whatsapp_requests/set_account_status/'.(int)$a['id']) ?>" class="d-inline">
                    <input type="hidden" name="status" value="inactive">
                    <button type="submit" class="btn btn-sm btn-outline-secondary" onclick="return confirm('Mark this number inactive?');">Inactive</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="card sk-table-card mb-3">
  <div class="card-header">
    <h5 class="card-title mb-0">Inactive Numbers <span class="badge badge-label-secondary ms-1"><?= count($inactive_accounts) ?></span></h5>
  </div>
  <div class="card-body p-0">
    <?php if (empty($inactive_accounts)): ?>
      <div class="text-muted text-center py-4">No inactive numbers.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Vendor</th>
              <th>Display</th>
              <th>Phone Number ID</th>
              <th>WABA ID</th>
              <th class="text-end">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($inactive_accounts as $a): ?>
              <tr>
                <td><?= htmlspecialchars($a['vendor_name'] ?? ('Vendor #'.(int)$a['vendor_id'])) ?></td>
                <td>
                  <?= htmlspecialchars($a['display_phone'] ?: '—') ?>
                  <?php if (($a['onboarding_mode'] ?? '') === 'coexistence'): ?>
                    <div class="small"><span class="badge bg-success">Coexistence</span> <?= htmlspecialchars((string)($a['coexistence_status'] ?? '')) ?></div>
                  <?php elseif (($a['onboarding_mode'] ?? '') === 'cloud'): ?>
                    <div class="small text-muted">Cloud API</div>
                  <?php endif; ?>
                </td>
                <td class="font-monospace small"><?= htmlspecialchars($a['phone_number_id'] ?? '') ?></td>
                <td class="font-monospace small"><?= htmlspecialchars($a['waba_id'] ?: '—') ?></td>
                <td class="text-end text-nowrap">
                  <button type="button"
                          class="btn btn-sm btn-primary wa-embed-btn"
                          data-request-id="0"
                          data-account-id="<?= (int)$a['id'] ?>"
                          data-vendor-id="<?= (int)$a['vendor_id'] ?>"
                          data-vendor-name="<?= htmlspecialchars($a['vendor_name'] ?? '', ENT_QUOTES) ?>"
                          <?= ($appId === '' || !$hasSecret) ? 'disabled' : '' ?>>
                    <i class="bi bi-facebook me-1"></i> Reconnect Embed Login
                  </button>
                  <button type="button"
                          class="btn btn-sm btn-outline-success wa-coex-btn"
                          title="Coexistence: keep this number on the WhatsApp Business app and Cloud API"
                          data-request-id="0"
                          data-account-id="<?= (int)$a['id'] ?>"
                          data-vendor-id="<?= (int)$a['vendor_id'] ?>"
                          data-vendor-name="<?= htmlspecialchars($a['vendor_name'] ?? '', ENT_QUOTES) ?>"
                          <?= ($appId === '' || !$hasSecret) ? 'disabled' : '' ?>>
                    <i class="bi bi-whatsapp me-1"></i> Coexistence
                  </button>
                  <form method="post" action="<?= site_url('admin/whatsapp_requests/set_account_status/'.(int)$a['id']) ?>" class="d-inline">
                    <input type="hidden" name="status" value="active">
                    <button type="submit" class="btn btn-sm btn-outline-success">Mark active</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<pre class="small bg-body-tertiary border rounded p-2 mb-0" id="waSessionLog" style="min-height:3rem;white-space:pre-wrap">Session / exchange log…</pre>

<?php if ($appId !== ''): ?>
<div id="fb-root"></div>
<script>
window.skWaCtx = { requestId: <?= (int)$selected ?>, accountId: 0, vendorId: 0 };
window.skWaSignup = {};

window.addEventListener('message', function (event) {
  if (event.origin !== 'https://www.facebook.com' && event.origin !== 'https://web.facebook.com') return;
  try {
    var payload = typeof event.data === 'string' ? JSON.parse(event.data) : event.data;
    if (payload && payload.type === 'WA_EMBEDDED_SIGNUP') {
      window.skWaSignup = payload.data || {};
      window.skWaSignupEvent = payload.event || '';
      var log = document.getElementById('waSessionLog');
      if (log) log.textContent = JSON.stringify(payload, null, 2);
      if (window.skWaCoexActive && payload.event === 'CANCEL') {
        skWaStatus('Coexistence signup was cancelled.');
      }
      if (window.skWaCoexActive && payload.event === 'ERROR') {
        skWaStatus('Coexistence signup hit an error in the Facebook window.');
      }
    }
  } catch (e) {}
});

function skWaStatus(msg) {
  var el = document.getElementById('waLoginStatus');
  if (el) el.textContent = msg || '';
}

function skWaSignupReady(signup) {
  if (!signup) return false;
  return !!(signup.waba_id || signup.phone_number_id || signup.whatsapp_business_account_id
    || (signup.waba_ids && signup.waba_ids.length)
    || (signup.phone_number_ids && signup.phone_number_ids.length));
}
function skWaPostCode(code) {
  if (!window.skWaCtx.requestId && !window.skWaCtx.accountId && !window.skWaCtx.vendorId) {
    skWaStatus('Click Embed Login on a pending or inactive row first.');
    return;
  }
  var started = Date.now();
  function send() {
    if (!skWaSignupReady(window.skWaSignup) && Date.now() - started < 5000) {
      skWaStatus('Waiting for WhatsApp phone / WABA from Facebook…');
      setTimeout(send, 250);
      return;
    }
    skWaStatus('Exchanging code → saving Phone ID / WABA…');
    var signup = Object.assign({}, window.skWaSignup || {}, {
      vendor_id: window.skWaCtx.vendorId || 0
    });
    var body = new URLSearchParams();
    body.set('code', code);
    body.set('request_id', String(window.skWaCtx.requestId || 0));
    body.set('account_id', String(window.skWaCtx.accountId || 0));
    body.set('vendor_id', String(window.skWaCtx.vendorId || 0));
    body.set('signup', JSON.stringify(signup));
  fetch(<?= json_encode(site_url('admin/whatsapp_requests/exchange')) ?>, {
    method: 'POST',
    headers: { 'Accept': 'application/json' },
    body: body,
    credentials: 'same-origin'
  }).then(function (r) { return r.json(); }).then(function (res) {
    if (res && res.ok) {
      skWaStatus(res.message || 'Saved.');
      var log = document.getElementById('waSessionLog');
      if (log) log.textContent = res.message || 'Saved.';
      if (window.skWaCtx.requestId) {
        var url = (res.saved && res.saved.templates_url)
          ? res.saved.templates_url
          : <?= json_encode(site_url('admin/whatsapp_requests/pending')) ?>;
        window.location = url;
      }
      return;
    }
    skWaStatus((res && res.error) ? res.error : 'Embed login failed.');
    }).catch(function () {
      skWaStatus('Network error during token exchange.');
    });
  }
  send();
}

function skWaOnLogin(response) {
  var auth = response && response.authResponse ? response.authResponse : {};
  if (auth.code) {
    skWaPostCode(auth.code);
    return;
  }
  skWaStatus('Facebook did not return an authorization code.');
}

function skWaLaunchCatalog(btn) {
  var accountId = parseInt(btn.getAttribute('data-account-id') || '0', 10) || 0;
  var name = btn.getAttribute('data-vendor-name') || 'this account';
  skWaStatus('Opening Commerce Manager sign-in for ' + name + '…');
  if (!window.FB) {
    skWaStatus('Facebook SDK still loading… try again.');
    return;
  }
  FB.login(function (response) {
    var auth = response && response.authResponse ? response.authResponse : {};
    if (!auth.accessToken && !auth.code) {
      skWaStatus('Catalog sign-in was cancelled.');
      return;
    }
    skWaStatus('Saving catalog login and updating Commerce Manager for ' + name + '…');
    var body = new URLSearchParams();
    body.set('account_id', String(accountId));
    if (auth.accessToken) body.set('access_token', auth.accessToken);
    if (auth.code) body.set('code', auth.code);
    var csrfNameMeta = document.querySelector('meta[name="csrf-token-name"]');
    var csrfHashMeta = document.querySelector('meta[name="csrf-token"]');
    if (csrfNameMeta && csrfHashMeta) {
      body.set(csrfNameMeta.getAttribute('content') || 'csrf_token', csrfHashMeta.getAttribute('content') || '');
    }
    fetch(<?= json_encode(site_url('admin/whatsapp_requests/catalog_exchange')) ?>, {
      method: 'POST',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: body,
      credentials: 'same-origin'
    }).then(function (r) { return r.json(); }).then(function (res) {
      if (res && res.csrf_hash && csrfHashMeta) csrfHashMeta.setAttribute('content', res.csrf_hash);
      var log = document.getElementById('waSessionLog');
      var text = (res && (res.message || res.error)) ? (res.message || res.error) : 'Catalog sign-in failed.';
      skWaStatus(text);
      if (log) log.textContent = text;
    }).catch(function () {
      skWaStatus('Network error during catalog sign-in.');
    });
  }, {
    scope: 'catalog_management,business_management',
    auth_type: 'rerequest'
  });
}

function skWaLaunchEmbed(btn) {
  window.skWaCtx = {
    requestId: parseInt(btn.getAttribute('data-request-id') || '0', 10) || 0,
    accountId: parseInt(btn.getAttribute('data-account-id') || '0', 10) || 0,
    vendorId: parseInt(btn.getAttribute('data-vendor-id') || '0', 10) || 0
  };
  var name = btn.getAttribute('data-vendor-name') || '';
  skWaStatus('Opening Embed Login for ' + (name || ('vendor #' + window.skWaCtx.vendorId)) + '…');

  if (!window.FB) {
    skWaStatus('Facebook SDK still loading… try again.');
    return;
  }
  FB.login(skWaOnLogin, {
    config_id: <?= json_encode($configId) ?>,
    response_type: 'code',
    override_default_response_type: true,
    extras: {
      setup: {},
      featureType: '',
      sessionInfoVersion: '3'
    }
  });
}

window.fbAsyncInit = function () {
  if (!window.FB) return;
  FB.init({
    appId: <?= json_encode($appId) ?>,
    cookie: true,
    xfbml: false,
    version: <?= json_encode((string)($cfg['api_version'] ?? 'v21.0')) ?>
  });
  document.querySelectorAll('.wa-embed-btn').forEach(function (btn) {
    btn.addEventListener('click', function () { skWaLaunchEmbed(btn); });
  });
  document.querySelectorAll('.wa-coex-btn').forEach(function (btn) {
    btn.addEventListener('click', function () { skWaLaunchCoexistence(btn); });
  });
  document.querySelectorAll('.wa-catalog-btn').forEach(function (btn) {
    btn.addEventListener('click', function () { skWaLaunchCatalog(btn); });
  });
};

function skWaPostCoexistenceCode(code) {
  if (!window.skWaCtx.requestId && !window.skWaCtx.accountId && !window.skWaCtx.vendorId) {
    skWaStatus('Click Coexistence on a pending or existing number first.');
    return;
  }
  var started = Date.now();
  function send() {
    if (!skWaSignupReady(window.skWaSignup) && Date.now() - started < 8000) {
      skWaStatus('Waiting for the WhatsApp Business account from Facebook…');
      setTimeout(send, 250);
      return;
    }
    skWaStatus('Saving the number and starting coexistence sync…');
    var signup = Object.assign({}, window.skWaSignup || {}, {
      vendor_id: window.skWaCtx.vendorId || 0,
      event: window.skWaSignupEvent || ''
    });
    var body = new URLSearchParams();
    body.set('code', code);
    body.set('event', window.skWaSignupEvent || '');
    body.set('request_id', String(window.skWaCtx.requestId || 0));
    body.set('account_id', String(window.skWaCtx.accountId || 0));
    body.set('vendor_id', String(window.skWaCtx.vendorId || 0));
    body.set('signup', JSON.stringify(signup));
    fetch(<?= json_encode(site_url('admin/whatsapp_requests/coexistence_exchange')) ?>, {
      method: 'POST',
      headers: { 'Accept': 'application/json' },
      body: body,
      credentials: 'same-origin'
    }).then(function (r) { return r.json(); }).then(function (res) {
      window.skWaCoexActive = false;
      var log = document.getElementById('waSessionLog');
      if (res && res.ok) {
        skWaStatus(res.message || 'Coexistence connected.');
        if (log) log.textContent = res.message || 'Coexistence connected.';
        setTimeout(function () { window.location.reload(); }, 1600);
        return;
      }
      var err = (res && res.error) ? res.error : 'Coexistence login failed.';
      skWaStatus(err);
      if (log) log.textContent = err;
    }).catch(function () {
      window.skWaCoexActive = false;
      skWaStatus('Network error during coexistence exchange.');
    });
  }
  send();
}

function skWaOnCoexistenceLogin(response) {
  var auth = response && response.authResponse ? response.authResponse : {};
  if (auth.code) {
    skWaPostCoexistenceCode(auth.code);
    return;
  }
  window.skWaCoexActive = false;
  skWaStatus('Facebook did not return an authorization code.');
}

function skWaLaunchCoexistence(btn) {
  window.skWaCoexActive = true;
  window.skWaSignup = {};
  window.skWaSignupEvent = '';
  window.skWaCtx = {
    requestId: parseInt(btn.getAttribute('data-request-id') || '0', 10) || 0,
    accountId: parseInt(btn.getAttribute('data-account-id') || '0', 10) || 0,
    vendorId: parseInt(btn.getAttribute('data-vendor-id') || '0', 10) || 0
  };
  var name = btn.getAttribute('data-vendor-name') || '';
  skWaStatus('Opening Coexistence for ' + (name || ('vendor #' + window.skWaCtx.vendorId)) + '. Choose a new number or the existing WhatsApp Business app number, and keep that app open.');
  if (!window.FB) {
    skWaStatus('Facebook SDK still loading… try again.');
    return;
  }
  var coexExtras = {
    setup: {},
    featureType: 'whatsapp_business_app_onboarding',
    sessionInfoVersion: '3',
    version: 'v4'
  };
  var log = document.getElementById('waSessionLog');
  if (log) log.textContent = 'Coexistence launch extras: ' + JSON.stringify(coexExtras);
  FB.login(skWaOnCoexistenceLogin, {
    config_id: <?= json_encode($configId) ?>,
    response_type: 'code',
    override_default_response_type: true,
    extras: coexExtras
  });
}
</script>
<script async defer crossorigin="anonymous" src="https://connect.facebook.net/en_US/sdk.js"></script>
<?php endif; ?>
