<?php
$c = $contact;
$page_title = 'Contact #' . (int)$c['id'];
$breadcrumb = [
    ['label' => 'Contacts', 'url' => site_url('admin/contacts')],
    '#' . (int)$c['id'],
];
$this->load->view('admin/partials/page_title', compact('page_title', 'breadcrumb'));
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <small class="text-muted"><?= !empty($c['created_at']) ? date('d M Y, h:i A', strtotime($c['created_at'])) : '' ?></small>
  <a href="<?= site_url('admin/contacts') ?>" class="btn btn-light border btn-sm"><i class="mdi mdi-arrow-left me-1"></i>Back to list</a>
</div>

<div class="card sk-table-card" style="max-width:720px;">
  <div class="card-header"><h5 class="card-title mb-0">Enquiry Details</h5></div>
  <div class="card-body">
    <div class="row g-3 mb-3">
      <div class="col-md-6">
        <div class="text-muted small">Name</div>
        <div class="fw-semibold"><?= htmlspecialchars($c['name'] ?? '') ?></div>
      </div>
      <div class="col-md-6">
        <div class="text-muted small">Status</div>
        <span class="badge badge-label-secondary"><?= ucfirst($c['status'] ?? 'new') ?></span>
        <span class="badge badge-label-info ms-1"><?= htmlspecialchars(strtoupper($c['source'] ?? 'app')) ?></span>
      </div>
      <div class="col-md-6">
        <div class="text-muted small">Email</div>
        <?php if (site_enquiry_is_phone_only_email($c['email'] ?? '')): ?>
          <div>Not collected (homepage WhatsApp lead)</div>
        <?php else: ?>
          <a href="mailto:<?= htmlspecialchars($c['email'] ?? '') ?>"><?= htmlspecialchars($c['email'] ?? '') ?></a>
        <?php endif; ?>
      </div>
      <div class="col-md-6">
        <div class="text-muted small">Phone</div>
        <div><?= !empty($c['phone']) ? htmlspecialchars($c['phone']) : '—' ?></div>
      </div>
      <div class="col-md-6">
        <div class="text-muted small">Business</div>
        <div><?= !empty($c['business_name']) ? htmlspecialchars($c['business_name']) : '—' ?></div>
      </div>
      <div class="col-md-6">
        <div class="text-muted small">Industry</div>
        <div><?= !empty($c['industry']) ? htmlspecialchars($c['industry']) : '—' ?></div>
      </div>
      <div class="col-12">
        <div class="text-muted small">Subject</div>
        <div><?= !empty($c['subject']) ? htmlspecialchars($c['subject']) : '—' ?></div>
      </div>
      <div class="col-12">
        <div class="text-muted small mb-1">Message</div>
        <div class="p-3 bg-body-tertiary border rounded" style="white-space:pre-wrap;"><?= htmlspecialchars($c['message'] ?? '') ?></div>
      </div>
    </div>
    <div class="d-flex gap-2">
      <?php $phoneDigits = preg_replace('/\D+/', '', (string)($c['phone'] ?? '')); ?>
      <?php if (site_enquiry_is_phone_only_email($c['email'] ?? '') && $phoneDigits !== ''): ?>
        <a href="https://wa.me/<?= htmlspecialchars($phoneDigits, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-success btn-sm" target="_blank" rel="noopener">WhatsApp this lead</a>
      <?php else: ?>
        <a href="mailto:<?= htmlspecialchars($c['email'] ?? '') ?>?subject=Re:%20<?= rawurlencode($c['subject'] ?? 'Your enquiry') ?>" class="btn btn-success btn-sm">Reply by email</a>
      <?php endif; ?>
      <button type="button" class="btn btn-outline-danger btn-sm" onclick="if(confirm('Delete?')) fetch('<?= site_url('shopkart/contacts/delete/'.(int)$c['id']) ?>',{method:'POST'}).then(()=>location.href='<?= site_url('shopkart/contacts') ?>')">Delete</button>
    </div>
  </div>
</div>
