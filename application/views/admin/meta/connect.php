<?php
$cfg = $cfg ?? [];
$redirect = $redirect_uri ?? sk_wa_meta_redirect_uri();
$webhook = $webhook_uri ?? sk_wa_meta_webhook_uri();
$appId = htmlspecialchars((string)($cfg['app_id'] ?? ''), ENT_QUOTES, 'UTF-8');
$configId = htmlspecialchars((string)($cfg['config_id'] ?? '1661379532355089'), ENT_QUOTES, 'UTF-8');
$version = htmlspecialchars((string)($cfg['api_version'] ?? 'v21.0'), ENT_QUOTES, 'UTF-8');
$oauth = htmlspecialchars((string)($oauth_url ?? '#'), ENT_QUOTES, 'UTF-8');
$cfgAppId = (string)($cfg['app_id'] ?? '1775381900284261');
$cfgConfigId = (string)($cfg['config_id'] ?? '1661379532355089');
$page_title = 'Meta Connect';
$page_subtitle = 'Configure Facebook App OAuth Redirect URI, webhook callbacks, and WhatsApp Embedded Signup credentials.';
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    'Meta Connect',
];
$page_actions = '<a href="' . site_url('admin/meta/agent') . '" class="btn btn-sm btn-light"><i class="mdi mdi-robot-outline me-1"></i>Business Agent</a>';
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card sk-table-card">
      <div class="card-header"><h5 class="card-title mb-0"><i class="mdi mdi-link-variant me-2 text-primary"></i>Paste These URLs in Meta Developer</h5></div>
      <div class="card-body">
        <p class="small text-muted mb-3">Facebook App → Facebook Login → Settings, and WhatsApp → Configuration.</p>
        <label class="form-label">Redirect URI</label>
        <div class="input-group mb-3">
          <input class="form-control font-monospace" id="metaRedirect" readonly value="<?= htmlspecialchars($redirect) ?>">
          <button type="button" class="btn btn-outline-secondary" data-copy="#metaRedirect">Copy</button>
        </div>
        <label class="form-label">WhatsApp webhook callback</label>
        <div class="input-group mb-2">
          <input class="form-control font-monospace" id="metaWebhook" readonly value="<?= htmlspecialchars($webhook) ?>">
          <button type="button" class="btn btn-outline-secondary" data-copy="#metaWebhook">Copy</button>
        </div>
        <div class="form-text mb-0">
          Callback fields: <code>messages</code>, <code>standby</code>, <code>messaging_handovers</code>.
          Verify token: <a href="<?= site_url('admin/settings?tab=wacloud') ?>">Settings → WhatsApp Cloud</a>.
          AI replies: <a href="<?= site_url('admin/meta/agent') ?>">Meta Business Agent</a>.
          Same pattern as XCRM Node: webhook is public; Embedded Signup exchanges code <em>without</em> redirect_uri.
        </div>
      </div>
    </div>

    <div class="card sk-table-card mt-3">
      <div class="card-header"><h5 class="card-title mb-0">Meta App + Embedded Signup Config</h5></div>
      <div class="card-body">
        <p class="small text-muted mb-3">
          Read from server <code>.env</code> (<code>WA_CLOUD_APP_ID</code>, <code>WA_CLOUD_APP_SECRET</code>,
          <code>WA_CLOUD_CONFIG_ID</code>, <code>WA_CLOUD_API_VERSION</code>).
          Use login configuration <strong>ES Config</strong>
          (<code>config_id=<?= htmlspecialchars($cfgConfigId ?: '1661379532355089') ?></code>).
          Phone / WABA / tokens are filled after login — not typed here.
        </p>
        <dl class="row small mb-0">
          <dt class="col-sm-4">Facebook App ID</dt>
          <dd class="col-sm-8 font-monospace">
            <?php if ($cfgAppId !== ''): ?>
              <?= htmlspecialchars($cfgAppId) ?>
            <?php else: ?>
              <span class="text-danger">Missing WA_CLOUD_APP_ID in .env</span>
            <?php endif; ?>
          </dd>
          <dt class="col-sm-4">App secret</dt>
          <dd class="col-sm-8">
            <?php if (!empty($cfg['app_secret'])): ?>
              <span class="text-success">Loaded from .env</span>
            <?php else: ?>
              <span class="text-danger">Missing WA_CLOUD_APP_SECRET in .env</span>
            <?php endif; ?>
          </dd>
          <dt class="col-sm-4">Embedded Signup config ID</dt>
          <dd class="col-sm-8 font-monospace"><?= htmlspecialchars($cfgConfigId !== '' ? $cfgConfigId : '—') ?></dd>
          <dt class="col-sm-4">Graph API version</dt>
          <dd class="col-sm-8 font-monospace"><?= htmlspecialchars((string)($cfg['api_version'] ?? 'v21.0')) ?></dd>
        </dl>
      </div>
    </div>

    <div class="card sk-table-card mt-3">
      <div class="card-header"><h5 class="card-title mb-0">Embedded Signup + Token Exchange</h5></div>
      <div class="card-body">
        <p class="small text-muted mb-3">
          1) User clicks login → Meta returns a short-lived <code>code</code>.<br>
          2) Our server exchanges that <code>code</code> for an access token (App Secret stays server-side).<br>
          3) We upgrade to a long-lived token, then save Phone Number ID / WABA from the signup session.
        </p>
        <?php if ($appId === '' || empty($cfg['app_secret'])): ?>
          <div class="alert alert-warning mb-0">
            Set <code>WA_CLOUD_APP_ID</code> and <code>WA_CLOUD_APP_SECRET</code> in server <code>.env</code>, then reload this page.
          </div>
        <?php else: ?>
          <div id="fb-root"></div>
          <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
            <button type="button" class="btn btn-primary" id="skMetaEmbedLoginBtn">
              <i class="mdi mdi-facebook me-1"></i> Login with Facebook (Embedded Signup)
            </button>
            <a class="btn btn-outline-primary" href="<?= $oauth ?>">
              <i class="mdi mdi-open-in-new me-1"></i> Continue with Facebook (redirect)
            </a>
          </div>
          <pre class="small bg-body-tertiary border rounded p-2 mb-2" id="metaSessionLog" style="min-height:4.5rem;white-space:pre-wrap">Session logging response will appear here (WABA ID / Phone Number IDs)…</pre>
          <div id="metaLoginStatus" class="small text-muted"></div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card sk-table-card">
      <div class="card-header"><h5 class="card-title mb-0">Saved from Meta (Dynamic)</h5></div>
      <div class="card-body">
        <dl class="row small mb-0">
          <dt class="col-5">Config ID</dt>
          <dd class="col-7 font-monospace"><?= $configId ?: '—' ?></dd>
          <dt class="col-5">Phone Number ID</dt>
          <dd class="col-7 font-monospace"><?= htmlspecialchars((string)($cfg['phone_number_id'] ?? '')) ?: '—' ?></dd>
          <dt class="col-5">WABA ID</dt>
          <dd class="col-7 font-monospace"><?= htmlspecialchars((string)($cfg['waba_id'] ?? '')) ?: '—' ?></dd>
          <dt class="col-5">Display phone</dt>
          <dd class="col-7"><?= htmlspecialchars((string)($cfg['display_phone'] ?? '')) ?: '—' ?></dd>
          <dt class="col-5">Token expiry</dt>
          <dd class="col-7"><?= htmlspecialchars((string)($cfg['token_expires'] ?? '')) ?: '—' ?></dd>
          <dt class="col-5">Status</dt>
          <dd class="col-7"><?= !empty($connected) ? '<span class="badge badge-label-success">Connected</span>' : '<span class="badge badge-label-secondary">Not connected</span>' ?></dd>
        </dl>
      </div>
    </div>
    <div class="card sk-table-card mt-3">
      <div class="card-header"><h5 class="card-title mb-0">What “Exchange Token” Means</h5></div>
      <div class="card-body small">
        <p class="mb-2">Meta does <strong>not</strong> give you a permanent token in the browser. After Embedded Signup it only gives a one-time <code>code</code>.</p>
        <p class="mb-2">Our backend calls Graph:</p>
        <code class="d-block mb-2" style="word-break:break-all">GET /oauth/access_token?client_id=…&amp;client_secret=…&amp;redirect_uri=…&amp;code=…</code>
        <p class="mb-0">That is the PHP cURL step in Meta’s docs. We already run it in <code>admin/meta/exchange</code> and <code>admin/meta/callback</code> — you do not paste the code manually.</p>
      </div>
    </div>
  </div>
</div>

<script>
window.skMetaSignup = {};
window.addEventListener('message', function (event) {
  if (event.origin !== 'https://www.facebook.com' && event.origin !== 'https://web.facebook.com') return;
  try {
    var payload = typeof event.data === 'string' ? JSON.parse(event.data) : event.data;
    if (payload && payload.type === 'WA_EMBEDDED_SIGNUP') {
      window.skMetaSignup = payload.data || {};
      var log = document.getElementById('metaSessionLog');
      if (log) {
        log.textContent = JSON.stringify(payload, null, 2);
      }
    }
  } catch (e) {}
});

function skMetaPostCode(code) {
  var box = document.getElementById('metaLoginStatus');
  if (box) box.textContent = 'Exchanging authorization code for access token (server-side)…';
  var body = new URLSearchParams();
  body.set('code', code);
  body.set('signup', JSON.stringify(window.skMetaSignup || {}));
  fetch(<?= json_encode(site_url('admin/meta/exchange')) ?>, {
    method: 'POST',
    headers: { 'Accept': 'application/json' },
    body: body
  }).then(function (r) { return r.json(); }).then(function (res) {
    if (res && res.ok) {
      if (box) box.textContent = res.message || 'Token saved.';
      window.location = <?= json_encode(site_url('admin/meta')) ?>;
      return;
    }
    if (box) box.textContent = (res && res.error) ? res.error : 'Token exchange failed.';
  }).catch(function () {
    if (box) box.textContent = 'Network error during token exchange.';
  });
}

function skMetaLaunchEmbeddedSignup() {
  if (!window.FB) {
    var box = document.getElementById('metaLoginStatus');
    if (box) box.textContent = 'Facebook SDK still loading… try again in a second.';
    return;
  }
  FB.login(function (response) {
    var auth = response && response.authResponse ? response.authResponse : {};
    if (auth.code) {
      skMetaPostCode(auth.code);
      return;
    }
    var box = document.getElementById('metaLoginStatus');
    if (box) box.textContent = 'Login cancelled or no authorization code returned.';
  }, {
    config_id: <?= json_encode($cfgConfigId) ?>,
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
    appId: <?= json_encode($cfgAppId) ?>,
    cookie: true,
    xfbml: false,
    version: <?= json_encode((string)($cfg['api_version'] ?? 'v21.0')) ?>
  });
  var btn = document.getElementById('skMetaEmbedLoginBtn');
  if (btn) btn.addEventListener('click', skMetaLaunchEmbeddedSignup);
};
</script>
<?php if ($appId !== ''): ?>
<script async defer crossorigin="anonymous" src="https://connect.facebook.net/en_US/sdk.js"></script>
<?php endif; ?>
<script>
document.querySelectorAll('[data-copy]').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var el = document.querySelector(btn.getAttribute('data-copy'));
    if (!el) return;
    navigator.clipboard.writeText(el.value || '').then(function () {
      btn.textContent = 'Copied';
      setTimeout(function () { btn.textContent = 'Copy'; }, 1200);
    });
  });
});
</script>
