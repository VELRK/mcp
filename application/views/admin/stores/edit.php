<?php
$timings = $store['store_timings'] ?? [];
$holidays = $store['holiday_settings']['dates'] ?? [];
$social = $store['social_links'] ?? [];
$delivery = $store['delivery_settings'] ?? [];
$page_title = $title ?? 'Store Settings';
$page_subtitle = 'Configure storefront identity, tax & invoice branding, timings, WhatsApp Business details, and delivery rules.';
$breadcrumb = [
    ['label' => 'My Store', 'url' => site_url('admin/dashboard')],
    'Store Settings',
];
$backBtn = (empty($impersonating) && ($admin['role'] ?? '') === 'superadmin')
    ? '<a href="' . site_url('admin/vendors/view/' . $vendor['id']) . '" class="btn btn-sm btn-light"><i class="mdi mdi-arrow-left me-1"></i>Back to Vendor</a>'
    : '';
$page_actions = $backBtn
    . '<a href="' . site_url('admin/stores/razorpay/' . (int)($vendor['id'] ?? 0)) . '" class="btn btn-sm btn-label-primary"><i class="mdi mdi-credit-card-outline me-1"></i>Razorpay keys</a>'
    . '<a href="' . site_url('admin/whatsapp/order-templates') . '" class="btn btn-sm btn-label-success"><i class="mdi mdi-whatsapp me-1"></i>Order templates</a>';
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>

<div class="alert alert-light border mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
  <div class="small mb-0">
    <i class="mdi mdi-whatsapp text-success me-1"></i>
    Customer order status WhatsApp alerts are sent with this shop's Meta templates.
  </div>
</div>

<form method="post" action="<?= site_url('admin/stores/update/'.$vendor['id']) ?>" enctype="multipart/form-data" class="row g-3">
  <div class="col-lg-8">
    <div class="card sk-table-card mb-3">
      <div class="card-header"><h5 class="card-title mb-0">Store Identity &amp; Invoice Details</h5></div>
      <div class="card-body row g-3">
        <div class="col-md-6">
          <label class="form-label">Store Name</label>
          <input type="text" name="store_name" class="form-control" value="<?= htmlspecialchars($store['store_name'] ?? '') ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Tax ID</label>
          <input type="text" name="gst_vat" class="form-control" value="<?= htmlspecialchars($store['gst_vat'] ?? '') ?>" placeholder="Shown on tax invoices">
        </div>
        <div class="col-md-6">
          <label class="form-label">PAN</label>
          <input type="text" name="pan_no" class="form-control" value="<?= htmlspecialchars($store['pan_no'] ?? '') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">State / Region Code</label>
          <input type="text" name="state_code" class="form-control" value="<?= htmlspecialchars($store['state_code'] ?? '') ?>" placeholder="Optional">
        </div>
        <div class="col-md-4">
          <label class="form-label">Invoice Prefix</label>
          <input type="text" name="invoice_prefix" class="form-control" value="<?= htmlspecialchars($store['invoice_prefix'] ?? 'INV') ?>" maxlength="20">
        </div>
        <div class="col-md-4">
          <label class="form-label">Business Reg. No.</label>
          <input type="text" name="business_reg_no" class="form-control" value="<?= htmlspecialchars($store['business_reg_no'] ?? '') ?>">
        </div>
        <div class="col-12">
          <label class="form-label">Invoice Footer Note</label>
          <textarea name="invoice_footer" class="form-control" rows="2" placeholder="Thank you for shopping with us."><?= htmlspecialchars($store['invoice_footer'] ?? '') ?></textarea>
        </div>
        <div class="col-12">
          <label class="form-label">Description</label>
          <input type="hidden" name="description" id="storeDescription" value="<?= htmlspecialchars($store['description'] ?? '', ENT_QUOTES) ?>">
          <div id="quill-store-description" style="min-height:140px;"></div>
        </div>
        <div class="col-md-6">
          <label class="form-label">Logo</label>
          <input type="file" name="logo" class="form-control" accept="image/*">
          <?php if (!empty($store['logo'])): ?><img src="<?= base_url($store['logo']) ?>" class="mt-2 rounded" height="60"><?php endif; ?>
        </div>
        <div class="col-md-6">
          <label class="form-label">Banner</label>
          <input type="file" name="banner" class="form-control" accept="image/*">
          <?php if (!empty($store['banner'])): ?><img src="<?= base_url($store['banner']) ?>" class="mt-2 rounded w-100" style="max-height:80px;object-fit:cover;"><?php endif; ?>
        </div>
      </div>
    </div>

    <div class="card sk-table-card mb-3">
      <div class="card-header"><h5 class="card-title mb-0">Contact &amp; Pickup</h5></div>
      <div class="card-body row g-3">
        <div class="col-md-6"><label class="form-label">Contact Email</label><input type="email" name="contact_email" class="form-control" value="<?= htmlspecialchars($store['contact_email'] ?? '') ?>"></div>
        <div class="col-md-6"><label class="form-label">Contact Phone</label><input type="text" name="contact_phone" class="form-control" value="<?= htmlspecialchars($store['contact_phone'] ?? '') ?>"></div>
        <div class="col-md-6"><label class="form-label">Address</label><input type="text" name="pickup_line1" class="form-control" value="<?= htmlspecialchars($store['pickup_line1'] ?? '') ?>"></div>
        <div class="col-md-6"><label class="form-label">Line 2</label><input type="text" name="pickup_line2" class="form-control" value="<?= htmlspecialchars($store['pickup_line2'] ?? '') ?>"></div>
        <div class="col-md-4"><label class="form-label">City</label><input type="text" name="pickup_city" class="form-control" value="<?= htmlspecialchars($store['pickup_city'] ?? '') ?>"></div>
        <div class="col-md-4"><label class="form-label">State</label><input type="text" name="pickup_state" class="form-control" value="<?= htmlspecialchars($store['pickup_state'] ?? '') ?>"></div>
        <div class="col-md-4"><label class="form-label">Pincode</label><input type="text" name="pickup_pincode" class="form-control" value="<?= htmlspecialchars($store['pickup_pincode'] ?? '') ?>"></div>
      </div>
    </div>

    <div class="card sk-table-card mb-3">
      <div class="card-header"><h5 class="card-title mb-0">Store Timings</h5></div>
      <div class="card-body p-0">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th>Day</th><th>Open</th><th>Close</th><th>Closed</th></tr></thead>
          <tbody>
            <?php foreach ($days as $day):
              $t = $timings[$day] ?? ['open'=>'09:00','close'=>'18:00','closed'=>false];
            ?>
            <tr>
              <td class="text-capitalize ps-3"><?= $day ?></td>
              <td><input type="time" name="timing_<?= $day ?>_open" class="form-control form-control-sm" value="<?= htmlspecialchars($t['open'] ?? '09:00') ?>"></td>
              <td><input type="time" name="timing_<?= $day ?>_close" class="form-control form-control-sm" value="<?= htmlspecialchars($t['close'] ?? '18:00') ?>"></td>
              <td class="text-center"><input type="checkbox" name="timing_<?= $day ?>_closed" value="1" <?= !empty($t['closed']) ? 'checked' : '' ?>></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card sk-table-card mb-3">
      <div class="card-header"><h5 class="card-title mb-0">Holidays</h5></div>
      <div class="card-body">
        <label class="form-label">Holiday dates (one per line, YYYY-MM-DD)</label>
        <textarea name="holiday_dates" class="form-control" rows="4"><?= htmlspecialchars(implode("\n", $holidays)) ?></textarea>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card sk-table-card mb-3">
      <div class="card-header"><h5 class="card-title mb-0">WhatsApp Business Account</h5></div>
      <div class="card-body">
        <?php $wa_account = $this->Sk_Vendor_whatsapp_account_model->resolve_for_vendor((int)$vendor['id']); ?>
        <div class="mb-3">
          <label class="form-label">Phone Number ID</label>
          <input type="text" name="wa_phone_number_id" class="form-control font-monospace" value="<?= htmlspecialchars($wa_account['phone_number_id'] ?? '') ?>" placeholder="WhatsApp phone number id">
        </div>
        <div class="mb-3">
          <label class="form-label">WABA ID</label>
          <input type="text" name="wa_waba_id" class="form-control font-monospace" value="<?= htmlspecialchars($wa_account['waba_id'] ?? '') ?>" placeholder="WhatsApp Business Account id">
        </div>
        <div class="mb-3">
          <label class="form-label">Display Phone</label>
          <input type="text" name="wa_display_phone" class="form-control" value="<?= htmlspecialchars($wa_account['display_phone'] ?? '') ?>" placeholder="+1 234 567 8900">
        </div>
        <div class="mb-0">
          <label class="form-label">Business ID</label>
          <input type="text" name="wa_business_id" class="form-control font-monospace" value="<?= htmlspecialchars($wa_account['business_id'] ?? '') ?>" placeholder="Facebook business id">
        </div>
      </div>
    </div>

    <div class="card sk-table-card mb-3">
      <div class="card-header"><h5 class="card-title mb-0">SEO</h5></div>
      <div class="card-body">
        <div class="mb-3"><label class="form-label">Meta Title</label><input type="text" name="meta_title" class="form-control" value="<?= htmlspecialchars($store['meta_title'] ?? '') ?>"></div>
        <div class="mb-0"><label class="form-label">Meta Description</label><textarea name="meta_desc" class="form-control" rows="3"><?= htmlspecialchars($store['meta_desc'] ?? '') ?></textarea></div>
      </div>
    </div>

    <div class="card sk-table-card mb-3">
      <div class="card-header"><h5 class="card-title mb-0">Social Links</h5></div>
      <div class="card-body">
        <?php foreach (['facebook','instagram','twitter','youtube','website'] as $net): ?>
        <div class="mb-2">
          <label class="form-label text-capitalize small"><?= $net ?></label>
          <input type="url" name="social_<?= $net ?>" class="form-control form-control-sm" value="<?= htmlspecialchars($social[$net] ?? '') ?>" placeholder="https://">
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="card sk-table-card mb-3">
      <div class="card-header"><h5 class="card-title mb-0">Delivery Settings</h5></div>
      <div class="card-body">
        <p class="small text-muted">Checkout uses these shop rules. Named state zones override tiers. Leave a rate blank to fall back (india → flat → platform).</p>
        <div class="mb-2"><label class="form-label small">Free shipping above (<?= htmlspecialchars(sk_currency_symbol($settings)) ?>)</label><input type="number" step="0.01" min="0" name="free_shipping_above" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($delivery['free_shipping_above'] ?? '')) ?>"><div class="form-text">Order goods at or above this amount get free tier delivery (product fixed charges still apply).</div></div>
        <div class="row g-2 mb-2">
          <div class="col-md-4"><label class="form-label small">Same state</label><input type="number" step="0.01" min="0" name="same_state_rate" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($delivery['same_state_rate'] ?? '')) ?>" placeholder="Seller state"></div>
          <div class="col-md-4"><label class="form-label small">Other state</label><input type="number" step="0.01" min="0" name="other_state_rate" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($delivery['other_state_rate'] ?? '')) ?>"></div>
          <div class="col-md-4"><label class="form-label small">India / default</label><input type="number" step="0.01" min="0" name="india_rate" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($delivery['india_rate'] ?? '')) ?>" placeholder="When state unknown"></div>
        </div>
        <div class="mb-2"><label class="form-label small">Legacy flat rate (<?= htmlspecialchars(sk_currency_symbol($settings)) ?>)</label><input type="number" step="0.01" min="0" name="flat_rate" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($delivery['flat_rate'] ?? '')) ?>"><div class="form-text">Used when tier rates are blank.</div></div>
        <div class="mb-2">
          <label class="form-label small">Named state overrides (optional)</label>
          <textarea name="delivery_zones" class="form-control form-control-sm" rows="5" placeholder="Tamil Nadu | 40 | 500&#10;Kerala | 60"><?php
            $this->load->helper('sk_delivery');
            echo htmlspecialchars(sk_delivery_zones_text(is_array($delivery['zones'] ?? null) ? $delivery['zones'] : []));
          ?></textarea>
          <div class="form-text">One zone per line: State | charge | free above. Beats same/other/india tiers when the buyer state matches.</div>
        </div>
        <div class="mb-2"><label class="form-label small">Processing days</label><input type="number" name="processing_days" class="form-control form-control-sm" value="<?= (int)($delivery['processing_days'] ?? 2) ?>"></div>
        <div class="form-check"><input type="checkbox" name="cod_enabled" value="1" class="form-check-input" id="cod" <?= !isset($delivery['cod_enabled']) || !empty($delivery['cod_enabled']) ? 'checked' : '' ?>><label class="form-check-label" for="cod">COD enabled</label></div>
      </div>
    </div>

    <button type="submit" class="btn btn-primary w-100">Save Store Settings</button>
  </div>
</form>
