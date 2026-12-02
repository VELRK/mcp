<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pay <?= htmlspecialchars((string)($order['order_number'] ?? '')) ?></title>
  <style>
    body { margin: 0; font-family: Arial, sans-serif; background: #f4f7f6; color: #14221c; }
    .card { max-width: 420px; margin: 40px auto; background: #fff; border-radius: 16px; padding: 24px; box-shadow: 0 8px 24px rgba(0,0,0,.08); }
    h1 { font-size: 22px; margin: 0 0 8px; }
    p { line-height: 1.5; }
    .amount { font-size: 28px; font-weight: 700; margin: 16px 0; }
    button { width: 100%; height: 48px; border: 0; border-radius: 10px; background: #059669; color: #fff; font-size: 16px; font-weight: 700; cursor: pointer; }
    .error { color: #b42318; }
  </style>
</head>
<body>
  <div class="card">
    <h1>Order <?= htmlspecialchars((string)($order['order_number'] ?? '')) ?></h1>
    <?php if (!empty($paid)): ?>
      <p>This order is already paid. Thank you.</p>
    <?php elseif (!empty($error)): ?>
      <p class="error"><?= htmlspecialchars((string)$error) ?></p>
    <?php else: ?>
      <p>Pay this order with UPI, card, or netbanking.</p>
      <div class="amount">₹<?= number_format((float)($order['total'] ?? 0), 2) ?></div>
      <button type="button" id="pay-now">Pay now</button>
      <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
      <script>
        var options = {
          key: <?= json_encode((string)($key_id ?? '')) ?>,
          amount: <?= (int)($amount_paise ?? 0) ?>,
          currency: <?= json_encode((string)($currency ?? 'INR')) ?>,
          name: 'Talk AI Pilot',
          description: <?= json_encode('Order ' . (string)($order['order_number'] ?? '')) ?>,
          order_id: <?= json_encode((string)($rzp_order_id ?? '')) ?>,
          callback_url: <?= json_encode((string)($callback ?? '')) ?>,
          redirect: true,
          prefill: {
            name: <?= json_encode((string)($order['shipping_name'] ?? '')) ?>,
            contact: <?= json_encode((string)($order['shipping_phone'] ?? '')) ?>
          },
          theme: { color: '#059669' }
        };
        var rzp = new Razorpay(options);
        document.getElementById('pay-now').onclick = function () { rzp.open(); };
        rzp.open();
      </script>
    <?php endif; ?>
  </div>
</body>
</html>
