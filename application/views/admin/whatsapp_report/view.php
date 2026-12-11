<?php
$log = $log ?? [];
$page_title = 'WhatsApp Log #' . (int)($log['id'] ?? 0);
$page_subtitle = 'Template delivery status, payload, and raw Meta API response.';
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    ['label' => 'Delivery Report', 'url' => site_url('admin/whatsapp-report')],
    'Log #' . (int)($log['id'] ?? 0),
];
$resendBtn = !empty($log['order_id'])
    ? '<a href="' . site_url('admin/whatsapp-report/resend/' . $log['id'] . '?back=view') . '" class="btn btn-sm btn-primary" onclick="return confirm(\'Resend WhatsApp for this order status again?\');"><i class="mdi mdi-refresh me-1"></i>Resend</a>'
    : '';
$page_actions = $resendBtn . '<a href="' . site_url('admin/whatsapp-report') . '" class="btn btn-sm btn-light"><i class="mdi mdi-arrow-left me-1"></i>Back to report</a>';
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
$badge = [
  'sent' => 'badge-label-primary',
  'delivered' => 'badge-label-success',
  'read' => 'badge-label-success',
  'failed' => 'badge-label-danger',
][$log['delivery_status'] ?? ''] ?? 'badge-label-secondary';
?>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card sk-table-card">
      <div class="card-header"><h5 class="card-title mb-0">Delivery Summary</h5></div>
      <div class="card-body p-0">
        <table class="table table-sm mb-0">
          <tr><th style="width:36%" class="ps-3">Status</th><td><span class="badge <?= $badge ?>"><?= htmlspecialchars(ucfirst($log['delivery_status'] ?? '')) ?></span></td></tr>
          <tr><th class="ps-3">Time</th><td><?= htmlspecialchars($log['created_at'] ?? '') ?></td></tr>
          <tr><th class="ps-3">Order</th>
            <td>
              <?php if (!empty($log['order_id'])): ?>
                <a href="<?= site_url('admin/orders/view/'.$log['order_id']) ?>" class="fw-semibold"><?= htmlspecialchars($log['order_number'] ?: '#'.$log['order_id']) ?></a>
              <?php else: ?>—<?php endif; ?>
            </td>
          </tr>
          <tr><th class="ps-3">Phone</th><td><?= htmlspecialchars($log['phone'] ?: '—') ?> <span class="text-muted small">(<?= htmlspecialchars($log['phone_source'] ?: 'none') ?>)</span></td></tr>
          <tr><th class="ps-3">Status trigger</th><td><?= htmlspecialchars($log['status_trigger'] ?: '—') ?></td></tr>
          <tr><th class="ps-3">Template</th><td><code><?= htmlspecialchars($log['template_name'] ?: '—') ?></code></td></tr>
          <tr><th class="ps-3">Channel</th><td><?= htmlspecialchars($log['channel'] ?: '—') ?></td></tr>
          <tr><th class="ps-3">HTTP</th><td><?= $log['http_code'] !== null && $log['http_code'] !== '' ? (int)$log['http_code'] : '—' ?></td></tr>
          <tr><th class="ps-3">Reason</th><td class="text-break"><?= htmlspecialchars($log['reason'] ?: '—') ?></td></tr>
          <tr><th class="ps-3">API message</th><td class="text-break"><?= htmlspecialchars($log['api_message'] ?: '—') ?></td></tr>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card sk-table-card mb-3">
      <div class="card-header"><h5 class="card-title mb-0">Message Body</h5></div>
      <div class="card-body">
        <pre class="mb-0 small" style="white-space:pre-wrap;"><?= htmlspecialchars($log['message_body'] ?: '(none)') ?></pre>
      </div>
    </div>
    <div class="card sk-table-card">
      <div class="card-header"><h5 class="card-title mb-0">API Response</h5></div>
      <div class="card-body">
        <pre class="mb-0 small" style="white-space:pre-wrap;max-height:320px;overflow:auto;"><?php
          $raw = $log['api_response'] ?? '';
          if ($raw) {
              $decoded = json_decode($raw, true);
              echo htmlspecialchars($decoded ? json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : $raw);
          } else {
              echo '(empty)';
          }
        ?></pre>
      </div>
    </div>
  </div>
</div>
