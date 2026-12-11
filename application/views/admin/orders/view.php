<?php $currency = sk_currency_symbol($settings);

$page_title = 'Order ' . ($order['order_number'] ?? '');
$page_subtitle = !empty($order['created_at']) ? 'Placed on ' . date('d M Y, h:i A', strtotime($order['created_at'])) : 'Order fulfillment & payment details';
$breadcrumb = [
    ['label' => 'Order List', 'url' => site_url('admin/orders')],
    $order['order_number'] ?? 'Overview',
];
$page_actions = '<a href="' . site_url('admin/orders/invoice/'.$order['id']) . '" target="_blank" class="btn btn-sm btn-light"><i class="mdi mdi-printer-outline me-1"></i>Invoice</a>'
    . '<button type="button" class="btn btn-sm btn-primary" id="btnSendInvoice" onclick="sendInvoice(' . (int)$order['id'] . ')"><i class="mdi mdi-email-outline me-1"></i>Email Invoice</button>'
    . '<a href="' . site_url('admin/orders') . '" class="btn btn-sm btn-light"><i class="mdi mdi-arrow-left me-1"></i>Back</a>';
$this->load->view('admin/partials/page_title', compact('page_title', 'page_subtitle', 'breadcrumb', 'page_actions'));
?>

<div class="row g-3">
  <!-- Order Items & Payment -->
  <div class="col-lg-8">
    <div class="card sk-table-card mb-3">
      <div class="card-header">
        <h5 class="card-title mb-0">Order Items</h5>
        <span class="badge badge-label-secondary"><?= count($order['items'] ?? []) ?> items</span>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table mb-0 align-middle">
            <thead><tr><th>Product</th><th>Price</th><th>Qty</th><th class="text-end">Subtotal</th></tr></thead>
            <tbody>
              <?php foreach ($order['items'] as $item): ?>
              <tr>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <?php if ($item['thumbnail']): ?>
                      <img src="<?= base_url($item['thumbnail']) ?>" width="40" height="40" class="rounded border" style="object-fit:cover;">
                    <?php endif; ?>
                    <div>
                      <div class="fw-medium"><?= htmlspecialchars($item['product_name']) ?></div>
                      <?php if ($item['product_sku']): ?>
                        <small class="text-muted">SKU: <code><?= htmlspecialchars($item['product_sku']) ?></code></small>
                      <?php endif; ?>
                    </div>
                  </div>
                </td>
                <td><?= $currency . number_format($item['price'],2) ?></td>
                <td><?= $item['quantity'] ?></td>
                <td class="text-end fw-semibold"><?= $currency . number_format($item['subtotal'],2) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot class="border-top">
              <tr><td colspan="3" class="text-end fw-semibold">Subtotal</td><td class="text-end"><?= $currency . number_format($order['subtotal'],2) ?></td></tr>
              <?php
              $this->load->helper('sk_invoice');
              $disc = sk_order_discount_breakdown($order, $settings ?? []);
              if (($disc['promo'] ?? 0) > 0 || ($disc['affiliate'] ?? 0) > 0):
                $promoAmt = (float)($disc['promo'] ?? 0) + (float)($disc['affiliate'] ?? 0);
                $promoLabel = $disc['promo_code'] ?: ($disc['affiliate_promo'] ?? 'Promo');
              ?>
              <tr><td colspan="3" class="text-end text-success">Discount (<?= htmlspecialchars($promoLabel) ?>)</td><td class="text-end text-success">-<?= $currency . number_format($promoAmt, 2) ?></td></tr>
              <?php endif; ?>
              <?php if (($disc['wallet'] ?? 0) > 0): ?>
              <tr><td colspan="3" class="text-end text-success">Wallet payment discount<?= !empty($disc['wallet_percent']) ? ' (' . rtrim(rtrim(number_format((float)$disc['wallet_percent'], 2), '0'), '.') . '%)' : '' ?></td><td class="text-end text-success">-<?= $currency . number_format($disc['wallet'], 2) ?></td></tr>
              <?php endif; ?>
              <tr><td colspan="3" class="text-end text-muted">Shipping</td><td class="text-end"><?= $currency . number_format($order['shipping'],2) ?></td></tr>
              <tr><td colspan="3" class="text-end text-muted">Tax</td><td class="text-end"><?= $currency . number_format($order['tax'],2) ?></td></tr>
              <tr><td colspan="3" class="text-end fw-bold fs-6">Total</td><td class="text-end fw-bold fs-6 text-primary"><?= $currency . number_format($order['total'],2) ?></td></tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>

    <?php if ($order['payment']): $pay = $order['payment']; ?>
    <div class="card sk-table-card">
      <div class="card-header"><h5 class="card-title mb-0">Payment Details</h5></div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-sm-6"><small class="text-muted d-block mb-1">Razorpay Order ID</small><code class="small"><?= htmlspecialchars($pay['razorpay_order_id'] ?? '-') ?></code></div>
          <div class="col-sm-6"><small class="text-muted d-block mb-1">Payment ID</small><code class="small"><?= htmlspecialchars($pay['razorpay_payment_id'] ?? '-') ?></code></div>
          <div class="col-sm-6"><small class="text-muted d-block mb-1">Amount</small><span class="fw-semibold"><?= $currency . number_format($pay['amount'],2) ?></span></div>
          <div class="col-sm-6"><small class="text-muted d-block mb-1">Status</small>
            <span class="badge <?= ($pay['status'] ?? '') === 'paid' ? 'badge-label-success' : (($pay['status'] ?? '') === 'failed' ? 'badge-label-danger' : 'badge-label-warning') ?>"><?= ucfirst($pay['status']) ?></span>
          </div>
        </div>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <!-- Right column -->
  <div class="col-lg-4">
    <?php
    $status_steps = [
      ['key' => 'pending',    'label' => 'Placed',     'icon' => 'mdi-receipt-text-outline', 'time' => $order['created_at'] ?? null],
      ['key' => 'confirmed',  'label' => 'Confirmed',  'icon' => 'mdi-check-circle-outline', 'time' => $order['confirmed_at'] ?? null],
      ['key' => 'processing', 'label' => 'Packing',    'icon' => 'mdi-package-variant',      'time' => $order['processing_at'] ?? $order['jt_shipment_created_at'] ?? null],
      ['key' => 'shipped',    'label' => 'Shipped',    'icon' => 'mdi-truck-outline',        'time' => $order['shipped_at'] ?? null],
      ['key' => 'delivered',  'label' => 'Delivered',  'icon' => 'mdi-home-outline',         'time' => $order['delivered_at'] ?? null],
    ];
    $step_keys   = array_column($status_steps, 'key');
    $progress_status = ($order['status'] === 'payment_attempt') ? 'pending' : $order['status'];
    $current_idx = array_search($progress_status, $step_keys);
    $is_terminal = in_array($order['status'], ['cancelled', 'returned']);
    $is_payment_attempt = ($order['status'] === 'payment_attempt');
    ?>
    <div class="card sk-table-card mb-3">
      <div class="card-header">
        <h5 class="card-title mb-0"><i class="mdi mdi-timeline-check-outline me-2 text-primary"></i>Order Progress</h5>
      </div>
      <div class="card-body py-3">
        <?php if ($is_terminal): ?>
          <div class="alert <?= $order['status']==='cancelled' ? 'alert-danger' : 'alert-warning' ?> d-flex align-items-center gap-2 mb-0 py-2">
            <i class="mdi <?= $order['status']==='cancelled'?'mdi-close-circle-outline':'mdi-backup-restore' ?> fs-5"></i>
            <span class="fw-semibold"><?= $order['status']==='cancelled' ? 'Order Cancelled' : 'Return Requested' ?></span>
          </div>
        <?php elseif ($is_payment_attempt): ?>
          <div class="alert alert-warning d-flex align-items-center gap-2 mb-0 py-2">
            <i class="mdi mdi-cart-off fs-5"></i>
            <span class="fw-semibold">Abandoned — customer started checkout but did not complete payment</span>
          </div>
        <?php else: ?>
          <div class="d-flex align-items-center w-100">
            <?php foreach ($status_steps as $i => $step):
              $done   = ($current_idx !== false) && $i < $current_idx;
              $active = ($current_idx !== false) && $i === $current_idx;
            ?>
              <div class="d-flex align-items-center <?= $i < count($status_steps) - 1 ? 'flex-grow-1' : '' ?>">
                <div class="text-center" style="min-width:50px;">
                  <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto mb-1"
                    style="width:36px;height:36px;
                      background:<?= ($done||$active) ? 'var(--sk-primary)' : 'var(--sk-surface-subtle)' ?>;
                      color:<?= ($done||$active) ? '#fff' : 'var(--sk-text-muted)' ?>;
                      border:2px solid <?= ($done||$active) ? 'var(--sk-primary)' : 'var(--sk-border)' ?>;
                      <?= $active ? 'box-shadow:0 0 0 4px rgba(var(--bs-primary-rgb),0.16);' : '' ?>
                      font-size:15px;">
                    <i class="mdi <?= $done ? 'mdi-check' : $step['icon'] ?>"></i>
                  </div>
                  <small style="display:block;font-size:10px;white-space:nowrap;color:<?= ($done||$active) ? 'var(--sk-text)' : 'var(--sk-text-muted)' ?>;font-weight:<?= ($done||$active) ? 600 : 400 ?>;">
                    <?= $step['label'] ?>
                  </small>
                  <?php if (!empty($step['time']) && ($done || $active)): ?>
                  <small style="display:block;font-size:9px;color:var(--sk-text-muted);margin-top:2px;"><?= htmlspecialchars(date('d M H:i', strtotime($step['time']))) ?></small>
                  <?php endif; ?>
                </div>
                <?php if ($i < count($status_steps) - 1): ?>
                  <div class="flex-grow-1" style="height:2px;margin-bottom:20px;background:<?= $done ? 'var(--sk-primary)' : 'var(--sk-border)' ?>;"></div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Update Status -->
    <div class="card sk-table-card mb-3">
      <div class="card-header"><h5 class="card-title mb-0">Update Status</h5></div>
      <div class="card-body">
        <div class="mb-3">
          <label class="form-label">Order Status</label>
          <select id="orderStatus" class="form-select">
            <?php
            $admin_statuses = [
              'payment_attempt' => 'Abandoned',
              'pending' => 'Pending',
              'confirmed' => 'Confirmed',
              'processing' => 'Ready to Pick Up (Processing)',
              'shipped' => 'Shipped',
              'delivered' => 'Delivered',
              'cancelled' => 'Cancelled',
              'returned' => 'Returned',
            ];
            foreach ($admin_statuses as $s => $label): ?>
              <option value="<?= $s ?>" <?= $order['status']===$s?'selected':'' ?>><?= $label ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Tracking Number</label>
          <input type="text" id="trackingNum" class="form-control" value="<?= htmlspecialchars($order['tracking_number'] ?? '') ?>">
        </div>
        <button onclick="updateStatus(<?= $order['id'] ?>)" class="btn btn-primary w-100 fw-semibold">
          Update Status
        </button>
      </div>
    </div>

    <?php
      $invoiceVoid = strtolower((string)($order['invoice_status'] ?? 'active')) === 'void';
      $payState = strtolower((string)($order['payment_status'] ?? 'pending'));
      $refundState = strtolower((string)($order['refund_status'] ?? ''));
      $canRefund = strtolower((string)($order['payment_method'] ?? '')) === 'razorpay'
          && $payState === 'paid'
          && !in_array($refundState, ['initiated', 'completed'], true);
    ?>
    <div class="card sk-table-card mb-3">
      <div class="card-header"><h5 class="card-title mb-0">Invoice &amp; Refund</h5></div>
      <div class="card-body">
        <div class="d-flex justify-content-between py-1 small">
          <span class="text-muted">Invoice</span>
          <span class="badge <?= $invoiceVoid ? 'badge-label-danger' : 'badge-label-success' ?>"><?= $invoiceVoid ? 'Void / inactive' : 'Active' ?></span>
        </div>
        <?php if ($invoiceVoid && !empty($order['invoice_voided_at'])): ?>
        <p class="mb-2 small text-muted">Voided <?= htmlspecialchars(date('d M Y, h:i A', strtotime($order['invoice_voided_at']))) ?></p>
        <?php endif; ?>
        <div class="d-flex justify-content-between py-1 small mb-2">
          <span class="text-muted">Payment</span>
          <span class="badge badge-label-secondary"><?= htmlspecialchars(ucfirst($payState)) ?></span>
        </div>
        <?php if ($refundState !== ''): ?>
        <div class="d-flex justify-content-between py-1 small mb-2">
          <span class="text-muted">Razorpay refund</span>
          <span>
            <span class="badge badge-label-info"><?= htmlspecialchars(ucfirst($refundState)) ?></span>
            <?php if (!empty($order['refund_amount'])): ?>
              <?= $currency . number_format((float)$order['refund_amount'], 2) ?>
            <?php endif; ?>
          </span>
        </div>
        <?php endif; ?>
        <?php if (!empty($order['shipping_detail'])): ?>
        <p class="mb-3 small text-muted">Delivery: <?= htmlspecialchars($order['shipping_detail']) ?></p>
        <?php endif; ?>
        <div class="d-grid gap-2">
          <?php if (!$invoiceVoid): ?>
          <button type="button" class="btn btn-outline-danger btn-sm" onclick="voidInvoice(<?= (int)$order['id'] ?>)">Void invoice</button>
          <?php endif; ?>
          <?php if ($canRefund): ?>
          <button type="button" class="btn btn-light btn-sm" onclick="initiateRefund(<?= (int)$order['id'] ?>)">Initiate Razorpay refund</button>
          <?php endif; ?>
          <?php if (($order['status'] ?? '') !== 'cancelled'): ?>
          <button type="button" class="btn btn-danger btn-sm" onclick="cancelOrder(<?= (int)$order['id'] ?>)">Cancel order</button>
          <?php endif; ?>
        </div>
        <?php if (($order['status'] ?? '') !== 'cancelled'): ?>
        <p class="small text-muted mt-2 mb-0">Cancel voids the invoice. A paid Razorpay order also starts the refund.</p>
        <?php endif; ?>
      </div>
    </div>

    <!-- Customer Info -->
    <div class="card sk-table-card mb-3">
      <div class="card-header"><h5 class="card-title mb-0">Customer</h5></div>
      <div class="card-body">
        <p class="mb-1 fw-semibold"><?= htmlspecialchars($order['customer_name'] ?? '-') ?></p>
        <p class="mb-2 text-muted small"><?= htmlspecialchars($order['customer_email'] ?? '-') ?></p>
        <?php
          $src = strtolower(trim((string) ($order['order_source'] ?? 'unknown')));
          $srcBadge = $src === 'web' ? 'primary' : ($src === 'app' ? 'success' : 'secondary');
        ?>
        <p class="mb-1 small">
          <span class="text-muted">Source:</span>
          <span class="badge badge-label-<?= $srcBadge ?>"><?= htmlspecialchars(Sk_Order_model::source_label($src)) ?></span>
        </p>
        <?php if (!empty($order['invoice_emailed_at'])): ?>
        <p class="mb-0 small text-success"><i class="mdi mdi-check-circle-outline me-1"></i>Invoice emailed: <?= date('d M Y, h:i A', strtotime($order['invoice_emailed_at'])) ?></p>
        <?php endif; ?>
      </div>
    </div>

    <!-- Shipping Address -->
    <div class="card sk-table-card">
      <div class="card-header"><h5 class="card-title mb-0">Shipping Address</h5></div>
      <div class="card-body small">
        <strong><?= htmlspecialchars($order['shipping_name'] ?? '') ?></strong><br>
        <?= htmlspecialchars($order['shipping_phone'] ?? '') ?><br>
        <?= htmlspecialchars($order['shipping_line1'] ?? '') ?><br>
        <?php if ($order['shipping_line2']): ?><?= htmlspecialchars($order['shipping_line2']) ?><br><?php endif; ?>
        <?= htmlspecialchars($order['shipping_city'] ?? '') ?>, <?= htmlspecialchars($order['shipping_state'] ?? '') ?> - <?= htmlspecialchars($order['shipping_pincode'] ?? '') ?><br>
        <?= htmlspecialchars($order['shipping_country'] ?? '') ?>
      </div>
    </div>
  </div>
</div>

<div id="statusToast" class="position-fixed bottom-0 end-0 p-3" style="z-index:9999">
  <div class="toast align-items-center text-bg-success border-0" role="alert" data-bs-autohide="true" data-bs-delay="2000">
    <div class="d-flex">
      <div class="toast-body fw-semibold"><i class="mdi mdi-check-circle-outline me-2"></i>Order status updated!</div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
    </div>
  </div>
</div>

<script>
function sendInvoice(orderId) {
  var btn = document.getElementById('btnSendInvoice');
  if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Sending…'; }
  $.post('<?= site_url('admin/orders/send_invoice') ?>/' + orderId, {}, function(res) {
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="mdi mdi-email-outline me-1"></i>Email Invoice'; }
    if (typeof skToast === 'function') skToast(res.message || (res.success ? 'Invoice sent.' : 'Failed to send invoice.'), res.success ? 'success' : 'error');
    else alert(res.message || (res.success ? 'Invoice sent.' : 'Failed to send invoice.'));
    if (res.success) setTimeout(function(){ location.reload(); }, 900);
  }, 'json').fail(function() {
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="mdi mdi-email-outline me-1"></i>Email Invoice'; }
    if (typeof skToast === 'function') skToast('Network error. Please try again.', 'error');
    else alert('Network error. Please try again.');
  });
}
function postOrderAction(url, orderId, confirmText) {
  if (confirmText && !confirm(confirmText)) return;
  $.post(url + '/' + orderId, {}, function(res) {
    if (typeof skToast === 'function') skToast(res.message || (res.success ? 'Saved.' : 'Could not update the order.'), res.success ? 'success' : 'error');
    else alert(res.message || (res.success ? 'Saved.' : 'Could not update the order.'));
    if (res.success) setTimeout(function(){ location.reload(); }, 900);
  }, 'json').fail(function() {
    if (typeof skToast === 'function') skToast('Network error. Please try again.', 'error');
    else alert('Network error. Please try again.');
  });
}
function voidInvoice(orderId) {
  postOrderAction('<?= site_url('shopkart/orders/void_invoice') ?>', orderId, 'Void this invoice? An unpaid payment invoice becomes inactive.');
}
function initiateRefund(orderId) {
  postOrderAction('<?= site_url('shopkart/orders/initiate_refund') ?>', orderId, 'Start a Razorpay refund and void this invoice?');
}
function cancelOrder(orderId) {
  if (!confirm('Cancel this order, void the invoice, and start a Razorpay refund if it was paid?')) return;
  $.post('<?= site_url('shopkart/orders/update_status') ?>/' + orderId, { status: 'cancelled' }, function(res) {
    if (typeof skToast === 'function') skToast(res.message || (res.success ? 'Order cancelled.' : 'Could not cancel the order.'), res.success ? 'success' : 'error');
    else alert(res.message || (res.success ? 'Order cancelled.' : 'Could not cancel the order.'));
    if (res.success) setTimeout(function(){ location.reload(); }, 900);
  }, 'json').fail(function() {
    if (typeof skToast === 'function') skToast('Network error. Please try again.', 'error');
    else alert('Network error. Please try again.');
  });
}
function updateStatus(orderId) {
  var btn      = document.querySelector('[onclick="updateStatus(' + orderId + ')"]');
  var status   = document.getElementById('orderStatus').value;
  var tracking = document.getElementById('trackingNum').value;
  if (btn) { btn.disabled = true; btn.textContent = 'Saving…'; }
  $.post('<?= site_url('admin/orders/update_status') ?>/' + orderId, {
    status: status, tracking_number: tracking
  }, function(res) {
    if (res.success) {
      var toastBody = document.querySelector('#statusToast .toast-body');
      if (toastBody) {
        toastBody.innerHTML = '<i class="mdi mdi-check-circle-outline me-2"></i>' + (res.message || 'Order status updated!');
      }
      var toast = new bootstrap.Toast(document.querySelector('#statusToast .toast'));
      toast.show();
      setTimeout(function() { location.reload(); }, 1800);
    } else {
      if (btn) { btn.disabled = false; btn.textContent = 'Update Status'; }
      if (typeof skToast === 'function') skToast(res.message || 'Failed to update status.', 'error');
      else alert(res.message || 'Failed to update status.');
    }
  }, 'json').fail(function() {
    if (btn) { btn.disabled = false; btn.textContent = 'Update Status'; }
    if (typeof skToast === 'function') skToast('Network error. Please try again.', 'error');
    else alert('Network error. Please try again.');
  });
}
</script>
