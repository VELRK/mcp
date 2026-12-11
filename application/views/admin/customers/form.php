<?php
$c = $customer ?? null;
$a = $address ?? [];
$isEdit = !empty($c['id']);
$action = $isEdit
    ? site_url('admin/customers/update/' . (int)$c['id'])
    : site_url('admin/customers/store');
$page_title = $isEdit ? 'Edit Customer' : 'Add Customer';
$page_subtitle = $isEdit ? 'Update customer profile, contact information, and default address.' : 'Create a new customer record for your store.';
$breadcrumb = [
    ['label' => 'Customers', 'url' => site_url('admin/customers')],
    $page_title,
];
$page_actions = '';
if ($isEdit) {
    $page_actions .= '<a href="' . site_url('admin/customers/view/'.$c['id']) . '" class="btn btn-sm btn-label-primary"><i class="mdi mdi-eye-outline me-1"></i>View</a>';
}
$page_actions .= '<a href="' . site_url('admin/customers') . '" class="btn btn-sm btn-light"><i class="mdi mdi-arrow-left me-1"></i>Back</a>';
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>

<?php if (!empty($form_error)): ?>
<div class="alert alert-danger mb-3 py-2"><?= htmlspecialchars((string)$form_error) ?></div>
<?php endif; ?>

<?php if (!$isEdit && !empty($vendor_id)): ?>
<div class="alert alert-light border mb-3 py-2 small">
  This customer will be saved to your shop
  <strong><?= htmlspecialchars((string)(($vendor_name ?? '') !== '' ? $vendor_name : ('Shop #' . (int)$vendor_id))) ?></strong>
  from the <code>vendors</code> table (<code>vendors.id = <?= (int)$vendor_id ?></code>).
  WhatsApp Business Agent chat uses that same shop id.
</div>
<?php endif; ?>

<form method="post" action="<?= $action ?>" class="card sk-table-card">
  <?php if (!empty($a['id'])): ?>
  <input type="hidden" name="address_id" value="<?= (int)$a['id'] ?>">
  <?php endif; ?>
  <div class="card-header">
    <h5 class="card-title mb-0">Customer Information</h5>
  </div>
  <div class="card-body">
    <h6 class="fw-semibold mb-3 text-muted text-uppercase small">Basic Details</h6>
    <div class="row g-3 mb-4">
      <div class="col-md-6">
        <label class="form-label">Full Name <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control" required
               value="<?= htmlspecialchars($c['name'] ?? '') ?>"
               placeholder="Customer full name">
      </div>
      <div class="col-md-6">
        <label class="form-label">Phone</label>
        <?php
          $phoneRaw = preg_replace('/\D/', '', (string)($c['phone'] ?? ''));
          $phoneShow = (strlen($phoneRaw) === 12 && strpos($phoneRaw, '91') === 0) ? substr($phoneRaw, 2) : (string)($c['phone'] ?? '');
          $addrRaw = preg_replace('/\D/', '', (string)($a['phone'] ?? ''));
          $addrShow = $addrRaw === '' ? $phoneShow : ((strlen($addrRaw) === 12 && strpos($addrRaw, '91') === 0) ? substr($addrRaw, 2) : (string)$a['phone']);
        ?>
        <input type="text" name="phone" class="form-control" inputmode="numeric" maxlength="14"
               value="<?= htmlspecialchars($phoneShow) ?>"
               placeholder="9876543210">
        <div class="form-text">10-digit Indian mobile number. Do not add 0 or +91.</div>
      </div>
      <div class="col-md-6">
        <label class="form-label">Email <span class="text-muted fw-normal">(optional)</span></label>
        <input type="email" name="email" class="form-control"
               value="<?= htmlspecialchars($c['email'] ?? '') ?>"
               placeholder="customer@example.com">
      </div>
      <div class="col-md-6">
        <label class="form-label">Status</label>
        <div class="form-check form-switch mt-2">
          <input class="form-check-input" type="checkbox" name="status" id="custStatus" value="1"
            <?= array_key_exists('status', (array)$c) ? (!empty($c['status']) ? 'checked' : '') : 'checked' ?>>
          <label class="form-check-label" for="custStatus">Active (uncheck to block)</label>
        </div>
      </div>
      <?php if ($isEdit): ?>
      <div class="col-md-6">
        <label class="form-label">New Password <span class="text-muted fw-normal">(optional)</span></label>
        <input type="password" name="password" class="form-control" autocomplete="new-password"
               placeholder="Leave blank to keep current password" minlength="6">
      </div>
      <?php endif; ?>
    </div>

    <hr class="my-4">
    <h6 class="fw-semibold mb-3 text-muted text-uppercase small">Address <span class="fw-normal text-lowercase">(optional)</span></h6>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Company name</label>
        <input type="text" name="company_name" class="form-control"
               value="<?= htmlspecialchars($a['company_name'] ?? '') ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Address label</label>
        <input type="text" name="address_label" class="form-control"
               value="<?= htmlspecialchars($a['label'] ?? 'Home') ?>"
               placeholder="Home / Office">
      </div>
      <div class="col-12">
        <label class="form-label">Address line 1</label>
        <input type="text" name="line1" class="form-control"
               value="<?= htmlspecialchars($a['line1'] ?? '') ?>"
               placeholder="Street, building, unit">
      </div>
      <div class="col-12">
        <label class="form-label">Address line 2</label>
        <input type="text" name="line2" class="form-control"
               value="<?= htmlspecialchars($a['line2'] ?? '') ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">City</label>
        <input type="text" name="city" class="form-control"
               value="<?= htmlspecialchars($a['city'] ?? '') ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">State</label>
        <input type="text" name="state" class="form-control"
               value="<?= htmlspecialchars($a['state'] ?? '') ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">PIN code</label>
        <input type="text" name="pincode" class="form-control"
               value="<?= htmlspecialchars($a['pincode'] ?? '') ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Country</label>
        <input type="text" name="country" class="form-control"
               value="<?= htmlspecialchars(($a['country'] ?? '') !== '' && ($a['country'] ?? '') !== 'Malaysia' ? $a['country'] : 'India') ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Address phone</label>
        <input type="text" name="address_phone" class="form-control"
               value="<?= htmlspecialchars($addrShow) ?>"
               placeholder="9876543210">
      </div>
    </div>
  </div>
  <div class="card-footer d-flex gap-2">
    <button type="submit" class="btn btn-primary fw-semibold px-4">
      <i class="mdi mdi-check me-1"></i><?= $isEdit ? 'Save Customer' : 'Create Customer' ?>
    </button>
    <a href="<?= site_url($isEdit ? 'admin/customers/view/'.$c['id'] : 'admin/customers') ?>" class="btn btn-light">Cancel</a>
  </div>
</form>
