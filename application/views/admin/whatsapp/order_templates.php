<?php
$page_title = 'Order & Shop Templates';
$breadcrumb = [
    ['label' => 'WhatsApp', 'url' => site_url('admin/whatsapp')],
    'Order Templates',
];
$this->load->view('admin/partials/page_title', compact('page_title', 'breadcrumb'));
?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div class="small text-muted">Order, payment, invoice, refund, support, and WhatsApp enrollment messages sent via Meta API to customers, shop owners, or platform admins.</div>
  <a class="btn btn-sm btn-light border" href="<?= site_url('admin/whatsapp/templates') ?><?= !empty($vendor_id) ? '?vendor_id='.(int)$vendor_id : '' ?>">All Templates</a>
</div>

<?php if (empty($vendor_id)): ?>
<div class="card sk-table-card">
  <div class="card-header">
    <h5 class="card-title mb-0">Select a Shop</h5>
  </div>
  <div class="card-body">
    <p class="text-muted mb-3">Choose a shop to inspect and customize its automated order notification templates.</p>
    <div class="list-group">
      <?php foreach ($vendors as $v): ?>
        <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="<?= site_url('admin/whatsapp/order-templates?vendor_id='.(int)$v['id']) ?>">
          <span class="fw-medium"><?= htmlspecialchars($v['store_name'] ?: ($v['business_name'] ?? ('Vendor #'.$v['id']))) ?></span>
          <i class="mdi mdi-chevron-right text-muted"></i>
        </a>
      <?php endforeach; ?>
      <?php if (empty($vendors)): ?>
        <div class="sk-empty-state"><i class="mdi mdi-store-outline"></i>No shops found.</div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php else: ?>
<?php if (empty($ready)): ?>
<div class="alert alert-warning">Connect this shop's WhatsApp number first. Templates are saved now and submitted to Meta as soon as the number is active.</div>
<?php endif; ?>
<div class="card sk-table-card">
  <div class="card-header">
    <h5 class="card-title mb-0">Automated Event Templates</h5>
    <span class="badge badge-label-secondary">Vendor #<?= (int)$vendor_id ?></span>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Template</th>
            <th>Recipient</th>
            <th>Trigger</th>
            <th>Message</th>
            <th>Meta Status</th>
            <th class="text-end">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php
            $byEvent = [];
            foreach ($templates as $t) {
                $byEvent[(string)$t['event_key']] = $t;
            }
            $labels = [
                'order_created'   => 'Order created',
                'order_updated'   => 'Order updated',
                'order_cancelled' => 'Order cancelled',
                'order_delivered' => 'Order delivered',
            ];
          ?>
          <?php foreach ($defs as $def):
              $t = $byEvent[$def['event_key']] ?? null;
              $st = strtoupper((string)($t['status'] ?? 'MISSING'));
              $cls = $st === 'APPROVED' ? 'badge-label-success' : ($st === 'REJECTED' || $st === 'FAILED' ? 'badge-label-danger' : 'badge-label-warning');
          ?>
          <tr>
            <td><code><?= htmlspecialchars($def['name']) ?></code></td>
            <td class="small"><?= htmlspecialchars($def['audience'] ?? 'Customer') ?></td>
            <td class="small fw-medium"><?= htmlspecialchars($def['trigger'] ?? ($labels[$def['event_key']] ?? $def['event_key'])) ?></td>
            <td class="small text-muted" style="max-width:320px;"><?= htmlspecialchars(mb_substr((string)($t['body_text'] ?? $def['body']), 0, 110)) ?></td>
            <td><span class="badge <?= $cls ?>"><?= htmlspecialchars($st) ?></span></td>
            <td class="text-end text-nowrap">
              <?php if ($t): ?>
              <a class="btn btn-sm btn-label-primary" href="<?= site_url('admin/whatsapp/templates/edit/'.$t['id']) ?>?vendor_id=<?= (int)$vendor_id ?>">Edit</a>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php endif; ?>
