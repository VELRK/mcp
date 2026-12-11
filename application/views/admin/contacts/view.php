<?php
$c = $contact;
$page_title = 'Contact #' . (int)$c['id'];
$page_subtitle = !empty($c['created_at']) ? 'Received ' . date('d M Y, h:i A', strtotime($c['created_at'])) : 'Enquiry detail';
$breadcrumb = [
    ['label' => 'Contacts', 'url' => site_url('admin/contacts')],
    '#' . (int)$c['id'],
];
$page_actions = '<a href="' . site_url('admin/contacts') . '" class="btn btn-light btn-sm"><i class="mdi mdi-arrow-left me-1"></i>Back to list</a>';
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>

<div class="card sk-table-card" style="max-width:740px;">
  <div class="card-header">
    <h5 class="card-title mb-0">Enquiry Details</h5>
    <div class="d-flex gap-1">
      <span class="badge badge-label-secondary"><?= ucfirst($c['status'] ?? 'new') ?></span>
      <span class="badge badge-label-info"><?= htmlspecialchars(strtoupper($c['source'] ?? 'app')) ?></span>
    </div>
  </div>
  <div class="card-body">
    <div class="row g-3 mb-4">
      <div class="col-md-6">
        <div class="text-muted small mb-1">Name</div>
        <div class="fw-semibold"><?= htmlspecialchars($c['name'] ?? '') ?></div>
      </div>
      <div class="col-md-6">
        <div class="text-muted small mb-1">Phone</div>
        <div><?= !empty($c['phone']) ? htmlspecialchars($c['phone']) : '—' ?></div>
      </div>
      <div class="col-md-6">
        <div class="text-muted small mb-1">Email</div>
        <?php if (site_enquiry_is_phone_only_email($c['email'] ?? '')): ?>
          <div class="text-muted">Not collected (homepage WhatsApp lead)</div>
        <?php else: ?>
          <a href="mailto:<?= htmlspecialchars($c['email'] ?? '') ?>"><?= htmlspecialchars($c['email'] ?? '') ?></a>
        <?php endif; ?>
      </div>
      <div class="col-md-6">
        <div class="text-muted small mb-1">Business &amp; Industry</div>
        <div>
          <?= !empty($c['business_name']) ? htmlspecialchars($c['business_name']) : '—' ?>
          <?php if (!empty($c['industry'])): ?>
            <span class="text-muted small"> · <?= htmlspecialchars($c['industry']) ?></span>
          <?php endif; ?>
        </div>
      </div>
      <div class="col-12">
        <div class="text-muted small mb-1">Subject</div>
        <div class="fw-medium"><?= !empty($c['subject']) ? htmlspecialchars($c['subject']) : '—' ?></div>
      </div>
      <div class="col-12">
        <div class="text-muted small mb-1">Message</div>
        <div class="p-3 bg-body-tertiary border rounded" style="white-space:pre-wrap;"><?= htmlspecialchars($c['message'] ?? '') ?></div>
      </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <?php $phoneDigits = preg_replace('/\D+/', '', (string)($c['phone'] ?? '')); ?>
      <?php if (site_enquiry_is_phone_only_email($c['email'] ?? '') && $phoneDigits !== ''): ?>
        <a href="https://wa.me/<?= htmlspecialchars($phoneDigits, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary btn-sm" target="_blank" rel="noopener"><i class="mdi mdi-whatsapp me-1"></i>WhatsApp this lead</a>
      <?php else: ?>
        <a href="mailto:<?= htmlspecialchars($c['email'] ?? '') ?>?subject=Re:%20<?= rawurlencode($c['subject'] ?? 'Your enquiry') ?>" class="btn btn-primary btn-sm"><i class="mdi mdi-email-outline me-1"></i>Reply by email</a>
      <?php endif; ?>
      <button type="button" class="btn btn-label-danger btn-sm" onclick="if(confirm('Delete?')) fetch('<?= site_url('shopkart/contacts/delete/'.(int)$c['id']) ?>',{method:'POST'}).then(()=>location.href='<?= site_url('shopkart/contacts') ?>')"><i class="mdi mdi-trash-can-outline me-1"></i>Delete</button>
    </div>
  </div>
</div>
