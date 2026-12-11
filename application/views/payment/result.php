<?php
$ok = !empty($success);
$pending = !empty($pending);
$title = $ok ? 'Payment Successful' : ($pending ? 'Payment Processing' : 'Payment Failed');
$orderNumber = htmlspecialchars((string)($order_number ?? ''));
$message = htmlspecialchars((string)($message ?? ''));
$ordersUrl = htmlspecialchars((string)($orders_url ?? '/account-orders'));
$homeUrl = htmlspecialchars((string)($home_url ?? '/'));
$heading = $ok
    ? 'Thank you — payment received'
    : ($pending ? 'Payment is still processing' : 'Payment was not completed');
$iconClass = $ok ? 'ok' : ($pending ? 'wait' : 'fail');
$icon = $ok ? '✓' : ($pending ? '…' : '!');
$defaultMsg = $ok
    ? 'Your order is confirmed. You can track it in My Orders.'
    : ($pending
        ? 'Touch ’n Go / FPX sometimes takes a few minutes. Do not pay again. We will confirm the order automatically when Curlec captures the payment.'
        : 'You can try again from My Orders. If money was deducted, it is usually returned in 5–7 working days.');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $title ?> | Talk AI Pilot</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; min-height: 100vh; font-family: 'Inter', system-ui, sans-serif; background: #f8fafc; color: #0f172a; display: flex; align-items: center; justify-content: center; padding: 20px; }
    .card { width: 100%; max-width: 460px; background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 32px 28px; text-align: center; box-shadow: 0 10px 30px rgba(15, 23, 42, .06); }
    .icon { width: 72px; height: 72px; border-radius: 50%; margin: 0 auto 18px; display: flex; align-items: center; justify-content: center; font-size: 32px; font-weight: 700; }
    .ok { background: #d1fae5; color: #047857; }
    .wait { background: #fef3c7; color: #b45309; }
    .fail { background: #fee2e2; color: #b91c1c; }
    h1 { font-size: 21px; font-weight: 700; margin: 0 0 8px; letter-spacing: -0.02em; }
    p { color: #64748b; font-size: 14px; line-height: 1.55; margin: 0 0 24px; }
    .order-pill { display: inline-block; margin-top: 8px; padding: 4px 10px; border-radius: 999px; background: #f1f5f9; color: #0f172a; font-weight: 600; font-size: 13px; }
    .actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; }
    .btn { display: inline-flex; align-items: center; justify-content: center; background: #059669; color: #fff; text-decoration: none; padding: 11px 22px; border-radius: 10px; font-weight: 600; font-size: 14px; }
    .btn:hover { background: #047857; }
    .btn-ghost { background: #fff; color: #334155; border: 1px solid #cbd5e1; }
    .btn-ghost:hover { background: #f8fafc; }
  </style>
</head>
<body>
  <div class="card">
    <div class="icon <?= $iconClass ?>"><?= $icon ?></div>
    <h1><?= $heading ?></h1>
    <p>
      <?= $message ?: $defaultMsg ?>
      <?php if ($orderNumber): ?><br><span class="order-pill">Order <?= $orderNumber ?></span><?php endif; ?>
    </p>
    <div class="actions">
      <a class="btn" href="<?= $ordersUrl ?>">My Orders</a>
      <a class="btn btn-ghost" href="<?= $homeUrl ?>">Back to shop</a>
    </div>
  </div>
  <?php if ($ok): ?>
  <script>
  (function () {
    var lines = <?= json_encode(array_values($cart_clear_lines ?? [])) ?>;
    try { localStorage.setItem('sk_paid_cart_clear', JSON.stringify(lines || [])); } catch (e) {}
    try {
      var raw = localStorage.getItem('2Deal-store');
      if (!raw) return;
      var data = JSON.parse(raw);
      if (!data || !data.state || !Array.isArray(data.state.cartProducts)) return;
      var ids = {};
      (lines || []).forEach(function (l) {
        if (l && l.product_id) ids[String(l.product_id)] = true;
      });
      data.state.cartProducts = Object.keys(ids).length
        ? data.state.cartProducts.filter(function (p) { return !ids[String(p.id)]; })
        : data.state.cartProducts;
      data.state.totalPrice = (data.state.cartProducts || []).reduce(function (sum, p) {
        return sum + (Number(p.price) || 0) * (Number(p.quantity) || 1);
      }, 0);
      localStorage.setItem('2Deal-store', JSON.stringify(data));
    } catch (e) {}
  })();
  </script>
  <?php endif; ?>
</body>
</html>
