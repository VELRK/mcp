<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pay <?= htmlspecialchars((string)($order['order_number'] ?? '')) ?> | Talk AI Pilot</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; min-height: 100vh; font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; background: #f8fafc; color: #0f172a; display: flex; align-items: center; justify-content: center; padding: 20px; }
    .card { width: 100%; max-width: 420px; background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 28px; box-shadow: 0 10px 30px rgba(15, 23, 42, .06); }
    .badge { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; background: rgba(16,185,129,.12); color: #047857; font-size: 12px; font-weight: 600; margin-bottom: 12px; }
    h1 { font-size: 20px; font-weight: 700; margin: 0 0 6px; letter-spacing: -0.02em; }
    p { color: #64748b; font-size: 14px; line-height: 1.5; margin: 0 0 18px; }
    .amount-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px; margin-bottom: 20px; text-align: center; }
    .amount-label { font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: .05em; font-weight: 600; }
    .amount { font-size: 32px; font-weight: 700; margin-top: 4px; color: #0f172a; }
    button { width: 100%; height: 46px; border: 0; border-radius: 10px; background: #059669; color: #fff; font-size: 15px; font-weight: 600; cursor: pointer; transition: background .15s ease; }
    button:hover { background: #047857; }
    .error { color: #b91c1c; background: rgba(239,68,68,.08); border: 1px solid rgba(239,68,68,.2); padding: 12px; border-radius: 10px; font-size: 14px; }
    .paid { color: #047857; background: rgba(16,185,129,.1); border: 1px solid rgba(16,185,129,.25); padding: 12px; border-radius: 10px; font-size: 14px; font-weight: 500; }
  </style>
</head>
<body>
  <div class="card">
    <div class="badge">Secure Checkout</div>
    <h1>Order <?= htmlspecialchars((string)($order['order_number'] ?? '')) ?></h1>
    <?php if (!empty($paid)): ?>
      <div class="paid">This order is already paid. Thank you for your purchase.</div>
    <?php elseif (!empty($error)): ?>
      <div class="error"><?= htmlspecialchars((string)$error) ?></div>
    <?php else: ?>
      <p>Complete your payment securely using UPI, cards, or netbanking via Razorpay.</p>
      <div class="amount-box">
        <div class="amount-label">Amount Due</div>
        <div class="amount">₹<?= number_format((float)($order['total'] ?? 0), 2) ?></div>
      </div>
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
