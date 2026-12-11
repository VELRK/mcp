<?php
$store = $vendor['store'] ?? [];
$status_badges = [
  'pending' => 'badge-label-warning', 'approved' => 'badge-label-success', 'rejected' => 'badge-label-danger',
  'suspended' => 'badge-label-secondary', 'inactive' => 'badge-label-dark',
];
$page_title = $vendor['business_name'] ?? 'Vendor';
$breadcrumb = [
    ['label' => 'Vendors', 'url' => site_url('admin/vendors')],
    $page_title,
];
$this->load->view('admin/partials/page_title', compact('page_title', 'breadcrumb'));
?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div>
    <span class="badge <?= $status_badges[$vendor['status']] ?? 'badge-label-secondary' ?>"><?= ucfirst($vendor['status']) ?></span>
    <span class="badge badge-label-secondary ms-1"><?= ucfirst($vendor['verification_status']) ?></span>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="<?= site_url('admin/vendors/edit/'.$vendor['id']) ?>" class="btn btn-label-primary btn-sm"><i class="mdi mdi-pencil-outline me-1"></i>Edit</a>
    <a href="<?= site_url('admin/stores/edit/'.$vendor['id']) ?>" class="btn btn-light border btn-sm"><i class="mdi mdi-storefront-outline me-1"></i>Store</a>
    <a href="<?= site_url('admin/stores/razorpay/'.$vendor['id']) ?>" class="btn btn-label-info btn-sm"><i class="mdi mdi-credit-card-outline me-1"></i>Razorpay</a>
    <?php if ($vendor['status'] === 'pending'): ?>
    <a href="<?= site_url('admin/vendors/approve/'.$vendor['id']) ?>" class="btn btn-success btn-sm">Approve</a>
    <?php endif; ?>
    <?php if ($vendor['status'] === 'approved'): ?>
    <a href="<?= site_url('admin/vendors/suspend/'.$vendor['id']) ?>" class="btn btn-label-warning btn-sm">Suspend</a>
    <a href="<?= site_url('admin/vendors/login_as/'.$vendor['id']) ?>" class="btn btn-primary btn-sm">Login as Vendor</a>
    <?php elseif ($vendor['status'] === 'suspended'): ?>
    <a href="<?= site_url('admin/vendors/activate/'.$vendor['id']) ?>" class="btn btn-success btn-sm">Activate</a>
    <?php endif; ?>
    <button type="button" class="btn btn-light border btn-sm" data-bs-toggle="modal" data-bs-target="#resetPwdModal">Reset Password</button>
    <?php if ($vendor['status'] !== 'rejected'): ?>
    <button type="button" class="btn btn-label-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectModal">Reject</button>
    <?php endif; ?>
    <button type="button" class="btn btn-label-danger btn-sm"
            onclick="skConfirmDelete('<?= site_url('admin/vendors/delete/'.$vendor['id']) ?>','<?= htmlspecialchars($vendor['business_name']) ?>')">
      Delete
    </button>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="card sk-table-card mb-3">
      <div class="card-header"><h5 class="card-title mb-0">Vendor Details</h5></div>
      <div class="card-body row g-3">
        <div class="col-md-6"><small class="text-muted d-block">Owner</small><?= htmlspecialchars($vendor['owner_name']) ?></div>
        <div class="col-md-6"><small class="text-muted d-block">Email</small><?= htmlspecialchars($vendor['email']) ?></div>
        <div class="col-md-6"><small class="text-muted d-block">Phone</small><?= htmlspecialchars($vendor['phone'] ?: '—') ?></div>
        <div class="col-md-6"><small class="text-muted d-block">Commission</small><?= number_format((float)$vendor['commission_rate'], 2) ?>%</div>
        <div class="col-md-6"><small class="text-muted d-block">Razorpay Route</small>
          <?= htmlspecialchars((string)($razorpay_account['onboarding_status'] ?? 'not_linked')) ?>
          — transfers are blocked until Razorpay links this vendor account
        </div>
        <div class="col-md-6"><small class="text-muted d-block">Subscription</small><?= ucfirst($vendor['subscription_plan'] ?? 'basic') ?></div>
        <div class="col-md-6"><small class="text-muted d-block">Rating</small><?= number_format((float)$vendor['rating'], 2) ?> (<?= (int)$vendor['rating_count'] ?>)</div>
        <?php if (!empty($vendor['notes'])): ?>
        <div class="col-12"><small class="text-muted d-block">Notes</small><?= nl2br(htmlspecialchars($vendor['notes'])) ?></div>
        <?php endif; ?>
        <?php if ($vendor['status'] === 'rejected' && !empty($vendor['rejection_reason'])): ?>
        <div class="col-12"><small class="text-muted d-block">Rejection Reason</small><span class="text-danger"><?= htmlspecialchars($vendor['rejection_reason']) ?></span></div>
        <?php endif; ?>
      </div>
    </div>

    <div class="card sk-table-card mb-3">
      <div class="card-header"><h5 class="card-title mb-0">Store</h5></div>
      <div class="card-body row g-3">
        <div class="col-md-6"><small class="text-muted d-block">Store Name</small><?= htmlspecialchars($store['store_name'] ?? '—') ?></div>
        <div class="col-md-6"><small class="text-muted d-block">Tax ID</small><?= htmlspecialchars($store['gst_vat'] ?? '—') ?></div>
        <div class="col-md-6"><small class="text-muted d-block">Business Reg.</small><?= htmlspecialchars($store['business_reg_no'] ?? '—') ?></div>
        <div class="col-12"><small class="text-muted d-block">Description</small><?= nl2br(htmlspecialchars($store['description'] ?? '—')) ?></div>
        <div class="col-12"><small class="text-muted d-block">Pickup</small>
          <?= htmlspecialchars(trim(($store['pickup_line1'] ?? '').', '.($store['pickup_city'] ?? '').', '.($store['pickup_state'] ?? '').' - '.($store['pickup_pincode'] ?? ''), ', -')) ?: '—' ?>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card sk-table-card mb-3">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="card-title mb-0"><i class="mdi mdi-whatsapp text-success me-2"></i>WhatsApp Numbers</h5>
    <span class="badge badge-label-secondary"><?= count($wa_accounts ?? []) ?></span>
  </div>
      <div class="card-body">
        <?php
        $wa_accounts = $wa_accounts ?? [];
        $cfg = $cfg ?? [];
        $appId = (string)($cfg['app_id'] ?? '');
        $configId = (string)($cfg['config_id'] ?? '1661379532355089');
        $hasSecret = !empty($cfg['app_secret']);
        ?>
        <?php if ($wa_accounts): ?>
          <?php foreach ($wa_accounts as $acc): ?>
            <?php $isInactive = (($acc['status'] ?? '') === 'inactive'); ?>
            <div class="border rounded p-2 mb-2 <?= !empty($acc['is_default']) && !$isInactive ? 'border-success' : '' ?>">
              <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                <strong><?= htmlspecialchars($acc['display_phone'] ?: 'WhatsApp Number') ?></strong>
                <div class="d-flex gap-1 align-items-center flex-wrap">
                  <?php if ($isInactive): ?>
                    <span class="badge bg-secondary">Inactive</span>
                  <?php elseif (!empty($acc['is_default'])): ?>
                    <span class="badge bg-success">Active</span>
                  <?php endif; ?>
                </div>
              </div>
              <div class="small text-muted mb-1">Phone ID: <span class="font-monospace text-body"><?= htmlspecialchars($acc['phone_number_id']) ?></span></div>
              <div class="small text-muted mb-2">WABA: <span class="font-monospace text-body"><?= htmlspecialchars($acc['waba_id'] ?: '—') ?></span>
                <?php if (($acc['onboarding_mode'] ?? '') === 'coexistence'): ?>
                  <span class="badge bg-success ms-1">Coexistence</span>
                  <span><?= htmlspecialchars((string)($acc['coexistence_status'] ?? '')) ?></span>
                <?php elseif (($acc['onboarding_mode'] ?? '') === 'cloud'): ?>
                  <span class="ms-1">Cloud API</span>
                <?php endif; ?>
              </div>
              <div class="d-flex flex-wrap gap-1">
                <?php if (!$isInactive): ?>
                  <button type="button" class="btn btn-primary btn-sm wa-vendor-embed-btn"
                          data-account-id="<?= (int)$acc['id'] ?>"
                          data-vendor-id="<?= (int)$vendor['id'] ?>"
                          <?= ($appId === '' || !$hasSecret) ? 'disabled' : '' ?>>
                    <i class="mdi mdi-facebook me-1"></i>Reconnect
                  </button>
                  <button type="button" class="btn btn-outline-success btn-sm wa-vendor-coex-btn"
                          title="Coexistence for this existing number"
                          data-account-id="<?= (int)$acc['id'] ?>"
                          data-vendor-id="<?= (int)$vendor['id'] ?>"
                          <?= ($appId === '' || !$hasSecret) ? 'disabled' : '' ?>>
                    <i class="mdi mdi-whatsapp me-1"></i>Coexistence
                  </button>
                  <button type="button" class="btn btn-outline-primary btn-sm wa-vendor-catalog-btn"
                          data-account-id="<?= (int)$acc['id'] ?>"
                          data-label="<?= htmlspecialchars(trim(($acc['display_phone'] ?: 'this number')), ENT_QUOTES) ?>"
                          <?= ($appId === '' || !$hasSecret) ? 'disabled' : '' ?>>
                    <i class="mdi mdi-store-outline me-1"></i>Sign in catalog
                  </button>
                  <a href="<?= site_url('admin/whatsapp/templates?vendor_id='.(int)$vendor['id']) ?>" class="btn btn-success btn-sm">Templates</a>
                  <a href="<?= site_url('admin/meta/agent?vendor_id='.(int)$vendor['id']) ?>" class="btn btn-outline-success btn-sm">Meta Agent</a>
                  <a href="<?= site_url('admin/vendors/whatsapp_report/'.$acc['id']) ?>" class="btn btn-outline-secondary btn-sm">Report</a>
                  <?php if (empty($acc['is_default'])): ?>
                    <form method="post" action="<?= site_url('admin/vendors/set_whatsapp_account_default/'.$vendor['id']) ?>" class="d-inline">
                      <input type="hidden" name="wa_account_id" value="<?= (int)$acc['id'] ?>">
                      <button type="submit" class="btn btn-outline-success btn-sm">Set default</button>
                    </form>
                  <?php endif; ?>
                  <form method="post" action="<?= site_url('admin/whatsapp_requests/set_account_status/'.(int)$acc['id']) ?>" class="d-inline">
                    <input type="hidden" name="status" value="inactive">
                    <button type="submit" class="btn btn-outline-secondary btn-sm">Inactive</button>
                  </form>
                <?php else: ?>
                  <button type="button" class="btn btn-primary btn-sm wa-vendor-embed-btn"
                          data-account-id="<?= (int)$acc['id'] ?>"
                          data-vendor-id="<?= (int)$vendor['id'] ?>"
                          <?= ($appId === '' || !$hasSecret) ? 'disabled' : '' ?>>
                    <i class="mdi mdi-facebook me-1"></i>Reconnect
                  </button>
                  <button type="button" class="btn btn-outline-success btn-sm wa-vendor-coex-btn"
                          title="Coexistence for this existing number"
                          data-account-id="<?= (int)$acc['id'] ?>"
                          data-vendor-id="<?= (int)$vendor['id'] ?>"
                          <?= ($appId === '' || !$hasSecret) ? 'disabled' : '' ?>>
                    <i class="mdi mdi-whatsapp me-1"></i>Coexistence
                  </button>
                  <form method="post" action="<?= site_url('admin/whatsapp_requests/set_account_status/'.(int)$acc['id']) ?>" class="d-inline">
                    <input type="hidden" name="status" value="active">
                    <button type="submit" class="btn btn-outline-success btn-sm">Mark active</button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="text-muted small mb-2">No WhatsApp number connected yet. Use Embed Login to exchange token and save Phone ID / WABA.</div>
        <?php endif; ?>

        <div class="d-grid gap-2 mb-2">
          <button type="button" class="btn btn-primary btn-sm wa-vendor-embed-btn"
                  data-account-id="0"
                  data-vendor-id="<?= (int)$vendor['id'] ?>"
                  <?= ($appId === '' || !$hasSecret) ? 'disabled' : '' ?>>
            <i class="mdi mdi-facebook me-1"></i> Embed Login (connect number)
          </button>
          <button type="button" class="btn btn-outline-success btn-sm wa-vendor-coex-btn"
                  title="Coexistence for a new number or an existing WhatsApp Business app number"
                  data-account-id="0"
                  data-vendor-id="<?= (int)$vendor['id'] ?>"
                  <?= ($appId === '' || !$hasSecret) ? 'disabled' : '' ?>>
            <i class="mdi mdi-whatsapp me-1"></i> Coexistence (new or existing number)
          </button>
          <a href="<?= site_url('admin/whatsapp_requests/pending') ?>" class="btn btn-outline-secondary btn-sm">All WA requests</a>
        </div>
        <div class="small text-muted" id="waVendorLoginStatus"></div>
        <?php if ($appId === '' || !$hasSecret): ?>
          <div class="alert alert-warning small mb-0 mt-2">
            Save App ID + Secret on <a href="<?= site_url('admin/meta') ?>">Meta connect</a> first.
          </div>
        <?php endif; ?>

        <hr class="my-3">
        <div class="small text-muted mb-2">Manual add (optional fallback)</div>
        <form method="post" action="<?= site_url('admin/vendors/add_whatsapp_account/'.$vendor['id']) ?>">
          <div class="mb-2">
            <label class="form-label small">Phone Number ID</label>
            <input type="text" name="wa_phone_number_id" class="form-control form-control-sm font-monospace" placeholder="WhatsApp phone number id">
          </div>
          <div class="mb-2">
            <label class="form-label small">WABA ID</label>
            <input type="text" name="wa_waba_id" class="form-control form-control-sm font-monospace" placeholder="WhatsApp Business Account id">
          </div>
          <div class="mb-2">
            <label class="form-label small">Display Phone</label>
            <input type="text" name="wa_display_phone" class="form-control form-control-sm" placeholder="+91 98765 43210">
          </div>
          <div class="mb-2">
            <label class="form-label small">Business ID</label>
            <input type="text" name="wa_business_id" class="form-control form-control-sm font-monospace" placeholder="Facebook business id">
          </div>
          <div class="form-check mb-3">
            <input type="checkbox" class="form-check-input" id="wa_make_default_<?= (int)$vendor['id'] ?>" name="wa_make_default" value="1" checked>
            <label class="form-check-label" for="wa_make_default_<?= (int)$vendor['id'] ?>">Set as active/default</label>
          </div>
          <button type="submit" class="btn btn-outline-primary btn-sm w-100">Add WhatsApp Number</button>
        </form>
      </div>
    </div>

    <div class="card sk-table-card">
      <div class="card-header"><h5 class="card-title mb-0">Timeline</h5></div>
      <div class="card-body small">
        <div class="mb-2">Created: <?= date('d M Y, H:i', strtotime($vendor['created_at'])) ?></div>
        <?php if ($vendor['approved_at']): ?><div class="mb-2 text-success">Approved: <?= date('d M Y, H:i', strtotime($vendor['approved_at'])) ?></div><?php endif; ?>
        <?php if ($vendor['rejected_at']): ?><div class="text-danger">Rejected: <?= date('d M Y, H:i', strtotime($vendor['rejected_at'])) ?></div><?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php if ($appId !== ''): ?>
<div id="fb-root"></div>
<script>
window.skVendorWaSignup = {};
window.skVendorWaCtx = { vendorId: <?= (int)$vendor['id'] ?>, accountId: 0 };
window.addEventListener('message', function (event) {
  if (event.origin !== 'https://www.facebook.com' && event.origin !== 'https://web.facebook.com') return;
  try {
    var payload = typeof event.data === 'string' ? JSON.parse(event.data) : event.data;
    if (payload && payload.type === 'WA_EMBEDDED_SIGNUP') {
      window.skVendorWaSignup = payload.data || {};
      window.skVendorWaSignupEvent = payload.event || '';
      if (window.skVendorWaCoexActive && payload.event === 'CANCEL') {
        skVendorWaStatus('Coexistence signup was cancelled.');
      }
      if (window.skVendorWaCoexActive && payload.event === 'ERROR') {
        skVendorWaStatus('Coexistence signup hit an error in the Facebook window.');
      }
    }
  } catch (e) {}
});
function skVendorWaStatus(msg) {
  var el = document.getElementById('waVendorLoginStatus');
  if (el) el.textContent = msg || '';
}
function skVendorWaSignupReady(signup) {
  if (!signup) return false;
  return !!(signup.waba_id || signup.phone_number_id || signup.whatsapp_business_account_id
    || (signup.waba_ids && signup.waba_ids.length)
    || (signup.phone_number_ids && signup.phone_number_ids.length));
}
function skVendorWaPostCode(code) {
  var started = Date.now();
  function send() {
    if (!skVendorWaSignupReady(window.skVendorWaSignup) && Date.now() - started < 5000) {
      skVendorWaStatus('Waiting for WhatsApp phone / WABA from Facebook…');
      setTimeout(send, 250);
      return;
    }
    skVendorWaStatus('Exchanging token… saving Phone ID / WABA…');
    var body = new URLSearchParams();
    body.set('code', code);
    body.set('request_id', '0');
    body.set('account_id', String(window.skVendorWaCtx.accountId || 0));
    body.set('vendor_id', String(window.skVendorWaCtx.vendorId || 0));
    body.set('signup', JSON.stringify(Object.assign({}, window.skVendorWaSignup || {}, {
      vendor_id: window.skVendorWaCtx.vendorId
    })));
    fetch(<?= json_encode(site_url('admin/whatsapp_requests/exchange')) ?>, {
      method: 'POST',
      headers: { 'Accept': 'application/json' },
      body: body,
      credentials: 'same-origin'
    }).then(function (r) { return r.json(); }).then(function (res) {
      if (res && res.ok) {
        skVendorWaStatus(res.message || 'Saved.');
        return;
      }
      skVendorWaStatus((res && res.error) ? res.error : 'Embed login failed.');
    }).catch(function () {
      skVendorWaStatus('Network error during token exchange.');
    });
  }
  send();
}
function skVendorWaOnLogin(response) {
  var auth = response && response.authResponse ? response.authResponse : {};
  if (auth.code) {
    skVendorWaPostCode(auth.code);
    return;
  }
  skVendorWaStatus('No authorization code returned.');
}
function skVendorWaLaunchCatalog(btn) {
  var accountId = parseInt(btn.getAttribute('data-account-id') || '0', 10) || 0;
  var label = btn.getAttribute('data-label') || 'this number';
  skVendorWaStatus('Opening Commerce Manager sign-in for ' + label + '…');
  if (!window.FB) {
    skVendorWaStatus('Facebook SDK loading… try again.');
    return;
  }
  FB.login(function (response) {
    var auth = response && response.authResponse ? response.authResponse : {};
    if (!auth.accessToken && !auth.code) {
      skVendorWaStatus('Catalog sign-in was cancelled.');
      return;
    }
    skVendorWaStatus('Saving catalog login and updating Commerce Manager for ' + label + '…');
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
      skVendorWaStatus((res && (res.message || res.error)) ? (res.message || res.error) : 'Catalog sign-in failed.');
    }).catch(function () {
      skVendorWaStatus('Network error during catalog sign-in.');
    });
  }, {
    scope: 'catalog_management,business_management',
    auth_type: 'rerequest'
  });
}
function skVendorWaLaunch(btn) {
  window.skVendorWaCtx.accountId = parseInt(btn.getAttribute('data-account-id') || '0', 10) || 0;
  window.skVendorWaCtx.vendorId = parseInt(btn.getAttribute('data-vendor-id') || '0', 10) || <?= (int)$vendor['id'] ?>;
  if (!window.FB) {
    skVendorWaStatus('Facebook SDK loading… try again.');
    return;
  }
  skVendorWaStatus('Opening Facebook Embed Login…');
  FB.login(skVendorWaOnLogin, {
    config_id: <?= json_encode($configId) ?>,
    response_type: 'code',
    override_default_response_type: true,
    extras: { setup: {}, featureType: '', sessionInfoVersion: '3' }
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
  document.querySelectorAll('.wa-vendor-embed-btn').forEach(function (btn) {
    btn.addEventListener('click', function () { skVendorWaLaunch(btn); });
  });
  document.querySelectorAll('.wa-vendor-coex-btn').forEach(function (btn) {
    btn.addEventListener('click', function () { skVendorWaLaunchCoexistence(btn); });
  });
  document.querySelectorAll('.wa-vendor-catalog-btn').forEach(function (btn) {
    btn.addEventListener('click', function () { skVendorWaLaunchCatalog(btn); });
  });
};

function skVendorWaPostCoexistenceCode(code) {
  var started = Date.now();
  function send() {
    if (!skVendorWaSignupReady(window.skVendorWaSignup) && Date.now() - started < 8000) {
      skVendorWaStatus('Waiting for the WhatsApp Business account from Facebook…');
      setTimeout(send, 250);
      return;
    }
    skVendorWaStatus('Saving the number and starting coexistence sync…');
    var body = new URLSearchParams();
    body.set('code', code);
    body.set('event', window.skVendorWaSignupEvent || '');
    body.set('request_id', '0');
    body.set('account_id', String(window.skVendorWaCtx.accountId || 0));
    body.set('vendor_id', String(window.skVendorWaCtx.vendorId || 0));
    body.set('signup', JSON.stringify(Object.assign({}, window.skVendorWaSignup || {}, {
      vendor_id: window.skVendorWaCtx.vendorId,
      event: window.skVendorWaSignupEvent || ''
    })));
    fetch(<?= json_encode(site_url('admin/whatsapp_requests/coexistence_exchange')) ?>, {
      method: 'POST',
      headers: { 'Accept': 'application/json' },
      body: body,
      credentials: 'same-origin'
    }).then(function (r) { return r.json(); }).then(function (res) {
      window.skVendorWaCoexActive = false;
      if (res && res.ok) {
        skVendorWaStatus(res.message || 'Coexistence connected.');
        setTimeout(function () { window.location.reload(); }, 1600);
        return;
      }
      skVendorWaStatus((res && res.error) ? res.error : 'Coexistence login failed.');
    }).catch(function () {
      window.skVendorWaCoexActive = false;
      skVendorWaStatus('Network error during coexistence exchange.');
    });
  }
  send();
}
function skVendorWaOnCoexistenceLogin(response) {
  var auth = response && response.authResponse ? response.authResponse : {};
  if (auth.code) {
    skVendorWaPostCoexistenceCode(auth.code);
    return;
  }
  window.skVendorWaCoexActive = false;
  skVendorWaStatus('No authorization code returned.');
}
function skVendorWaLaunchCoexistence(btn) {
  window.skVendorWaCoexActive = true;
  window.skVendorWaSignup = {};
  window.skVendorWaSignupEvent = '';
  window.skVendorWaCtx.accountId = parseInt(btn.getAttribute('data-account-id') || '0', 10) || 0;
  window.skVendorWaCtx.vendorId = parseInt(btn.getAttribute('data-vendor-id') || '0', 10) || <?= (int)$vendor['id'] ?>;
  if (!window.FB) {
    skVendorWaStatus('Facebook SDK loading… try again.');
    return;
  }
  skVendorWaStatus('Opening Coexistence. Choose a new number or the existing WhatsApp Business app number, and keep that app open.');
  FB.login(skVendorWaOnCoexistenceLogin, {
    config_id: <?= json_encode($configId) ?>,
    response_type: 'code',
    override_default_response_type: true,
    extras: {
      setup: {},
      featureType: 'whatsapp_business_app_onboarding',
      sessionInfoVersion: '3',
      version: 'v4'
    }
  });
}
</script>
<script async defer crossorigin="anonymous" src="https://connect.facebook.net/en_US/sdk.js"></script>
<?php endif; ?>

<div class="modal fade" id="resetPwdModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" action="<?= site_url('admin/vendors/reset_password/'.$vendor['id']) ?>" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Reset Vendor Password</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <label class="form-label">New password</label>
        <input type="text" name="new_password" class="form-control" value="password" required>
        <small class="text-muted">Default: <code>password</code> — share this with the vendor.</small>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Reset Password</button>
      </div>
    </form>
  </div>
</div>

<div class="modal fade" id="rejectModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" action="<?= site_url('admin/vendors/reject/'.$vendor['id']) ?>" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Reject Vendor</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <label class="form-label">Reason</label>
        <textarea name="reason" class="form-control" rows="3" required placeholder="Reason for rejection..."></textarea>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-danger">Reject Vendor</button>
      </div>
    </form>
  </div>
</div>

<a href="<?= site_url('admin/vendors') ?>" class="btn btn-light btn-sm mt-2"><i class="mdi mdi-arrow-left me-1"></i>Back to vendors</a>
