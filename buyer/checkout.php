<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/product-service.php';
require_once __DIR__ . '/../includes/services/order-service.php';

$currentUser = require_role('buyer');
$products = get_active_products();
$cartCatalog = [];
foreach ($products as $id => $product) {
  $cartCatalog[$id] = [
    'name' => $product['name'],
    'price' => (float) $product['price'],
    'stock' => (int) $product['stock_quantity'],
    'image' => url($product['images'][0]),
  ];
}
$cartCatalogJson = json_encode($cartCatalog, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

$error = '';
$recipientName = (string) $currentUser['full_name'];
$recipientPhone = (string) ($currentUser['phone'] ?? '');
$deliveryAddress = (string) ($currentUser['address'] ?? '');
$buyerNote = '';
$paymentMethod = 'cod';

if (is_post()) {
  $recipientName = trim((string) ($_POST['recipient_name'] ?? ''));
  $recipientPhone = trim((string) ($_POST['recipient_phone'] ?? ''));
  $deliveryAddress = trim((string) ($_POST['delivery_address'] ?? ''));
  $buyerNote = trim((string) ($_POST['buyer_note'] ?? ''));
  $paymentMethod = trim((string) ($_POST['payment_method'] ?? 'cod'));
  $mockOutcome = trim((string) ($_POST['mock_outcome'] ?? 'success'));
  $cartJson = (string) ($_POST['cart_json'] ?? '{}');
  $cartMap = json_decode($cartJson, true);

  if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    $error = 'Your session expired. Please refresh and try again.';
  } elseif (empty($_SESSION['_checkout_token']) || !hash_equals((string) $_SESSION['_checkout_token'], (string) ($_POST['checkout_token'] ?? ''))) {
    $error = 'This checkout form was already submitted or expired. Please review your orders or refresh.';
  } elseif (!is_array($cartMap)) {
    $error = 'Invalid cart data. Please return to your cart and try again.';
  } else {
    $result = create_orders_from_cart((int) $currentUser['id'], $cartMap, [
      'recipient_name' => $recipientName,
      'recipient_phone' => $recipientPhone,
      'delivery_address' => $deliveryAddress,
      'buyer_note' => $buyerNote,
      'payment_method' => $paymentMethod,
      'mock_outcome' => $mockOutcome,
    ]);
    unset($_SESSION['_checkout_token']);
    if ($result['ok']) {
      set_flash('buyer_order_notice', 'Order placed (' . implode(', ', $result['order_numbers']) . ' - ' . payment_status_label((string) $result['payment_status']) . ').');
      redirect('buyer/orders.php?placed=1');
    }
    $error = $result['error'];
  }
}
$_SESSION['_checkout_token'] = bin2hex(random_bytes(16));
$checkoutToken = (string) $_SESSION['_checkout_token'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Checkout</title>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/buyer-header.css'), ENT_QUOTES, 'UTF-8'); ?>">
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }
  body { background-color: #f5f3ef; color: #222; }
  .wrapper { max-width: 900px; margin: 0 auto; padding: 40px; }
  .breadcrumb { font-size: 12px; color: #999; margin-bottom: 10px; }
  .page-title { font-size: 32px; margin-bottom: 8px; }
  .page-sub { font-size: 14px; color: #666; margin-bottom: 24px; }
  .checkout-card { background: #fff; border-radius: 8px; padding: 28px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 20px; }
  .field { margin-bottom: 16px; }
  .field label { display: block; font-size: 13px; font-weight: bold; margin-bottom: 6px; }
  .field input, .field textarea { width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; background: #f7f7f7; }
  .checkout-summary-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f0f0f0; font-size: 14px; }
  .checkout-total { display: flex; justify-content: space-between; padding-top: 14px; font-size: 18px; font-weight: bold; color: #2e8b57; }
  .notice-error { background: #fbeaea; color: #c9302c; border: 1px solid #f5c6cb; padding: 12px 14px; border-radius: 5px; font-size: 13px; margin-bottom: 18px; }
  .btn-checkout { background-color: #1f3d2b; color: #fff; border: none; padding: 12px 24px; border-radius: 4px; font-size: 14px; font-weight: bold; cursor: pointer; }
  .btn-secondary { display: inline-block; border: 1px solid #2e8b57; color: #2e8b57; padding: 11px 20px; border-radius: 4px; font-size: 13px; font-weight: bold; text-decoration: none; margin-left: 10px; }
  .payment-group { margin: 20px 0; }
  .payment-group-title { font-size: 14px; font-weight: bold; margin-bottom: 10px; color: #1f3d2b; }
  .payment-options { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 10px; }
  .payment-option { display: flex; align-items: center; gap: 10px; padding: 12px 14px; border: 1px solid #ddd; border-radius: 6px; background: #fafafa; cursor: pointer; transition: border-color .15s, background .15s; }
  .payment-option input { width: auto; margin-top: 3px; }
  .payment-option.is-selected { border-color: #2e8b57; background: #e6f2ec; }
  .payment-badge { display: inline-flex; align-items: center; justify-content: center; width: 76px; height: 38px; flex-shrink: 0; border: 1px solid #e1e5e2; border-radius: 5px; background: #fff; color: #1f3d2b; font-size: 11px; font-weight: bold; letter-spacing: 0.3px; }
  .payment-badge.cod { gap: 4px; color: #1f3d2b; }
  .payment-badge.cod svg { width: 30px; height: 24px; flex: 0 0 auto; }
  .payment-badge.cod span { font-size: 10px; letter-spacing: 0.2px; }
  .payment-badge.visa { color: #1a1f71; font-size: 16px; font-style: italic; letter-spacing: -0.5px; }
  .payment-badge.mastercard { border-color: #eee; }
  .mastercard-mark { display: flex; align-items: center; justify-content: center; }
  .mastercard-mark i { display: block; width: 22px; height: 22px; border-radius: 50%; background: #eb001b; }
  .mastercard-mark i + i { margin-left: -8px; background: #f79e1b; mix-blend-mode: multiply; }
  .payment-badge.gcash { color: #007dfe; font-size: 14px; letter-spacing: -0.4px; }
  .payment-badge.maya { color: #00a85a; font-size: 15px; letter-spacing: -0.4px; }
  .payment-option strong { display: block; font-size: 13px; color: #222; }
  .payment-option small { display: block; font-size: 11px; color: #666; margin-top: 2px; line-height: 1.4; }
  .mock-panel { display: none; margin-top: 18px; padding: 18px; border: 1px solid #b8dcc8; border-radius: 6px; background: #f4faf7; }
  .mock-panel.is-visible { display: block; }
  .mock-panel h3 { font-size: 15px; color: #1f3d2b; margin-bottom: 6px; }
  .mock-panel p { font-size: 12px; color: #444; line-height: 1.5; margin-bottom: 14px; }
  .mock-actions { display: flex; flex-wrap: wrap; gap: 10px; }
  .btn-mock-fail { background: #c9302c; color: #fff; border: none; padding: 10px 16px; border-radius: 4px; font-size: 13px; font-weight: bold; cursor: pointer; }
  .btn-mock-cancel { background: #fff; color: #333; border: 1px solid #ccc; padding: 10px 16px; border-radius: 4px; font-size: 13px; font-weight: bold; cursor: pointer; }
  @media (max-width: 640px) { .wrapper { padding: 20px 18px; } .btn-secondary { margin-left: 0; margin-top: 10px; } }
</style>
</head>
<body>
  <?php include '../includes/buyer-header.php'; ?>
  <main class="wrapper">
    <p class="breadcrumb">Home / Cart / Checkout</p>
    <h1 class="page-title">Checkout</h1>
    <p class="page-sub">Confirm your delivery details and select a payment method. Online payment methods are simulated (no real money is collected).</p>
    <?php if ($error !== ''): ?><div class="notice-error" role="alert"><?php echo e($error); ?></div><?php endif; ?>

    <section class="checkout-card" aria-label="Order summary">
      <div id="checkout-items">Loading cart items…</div>
      <div class="checkout-total"><span>Order Total</span><span id="checkout-subtotal">₱0</span></div>
    </section>

    <section class="checkout-card" aria-label="Delivery details">
      <form method="post" action="<?php echo htmlspecialchars(url('buyer/checkout.php'), ENT_QUOTES, 'UTF-8'); ?>" id="checkout-form">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <input type="hidden" name="checkout_token" value="<?php echo e($checkoutToken); ?>">
        <input type="hidden" name="cart_json" id="cart-json-input" value="{}">
        <input type="hidden" name="mock_outcome" id="mock-outcome-input" value="success">
        <div class="field">
          <label for="recipient_name">Recipient Name</label>
          <input id="recipient_name" name="recipient_name" type="text" value="<?php echo e($recipientName); ?>" required>
        </div>
        <div class="field">
          <label for="recipient_phone">Phone Number</label>
          <input id="recipient_phone" name="recipient_phone" type="text" value="<?php echo e($recipientPhone); ?>">
        </div>
        <div class="field">
          <label for="delivery_address">Delivery Address</label>
          <textarea id="delivery_address" name="delivery_address" rows="3" required><?php echo e($deliveryAddress); ?></textarea>
        </div>
        <div class="field">
          <label for="buyer_note">Order Note (optional)</label>
          <input id="buyer_note" name="buyer_note" type="text" value="<?php echo e($buyerNote); ?>">
        </div>
        <div class="payment-group">
          <p class="payment-group-title">Payment Method</p>
          <div class="payment-options" id="payment-options">
            <label class="payment-option<?php echo $paymentMethod === 'cod' ? ' is-selected' : ''; ?>">
              <input type="radio" name="payment_method" value="cod"<?php echo $paymentMethod === 'cod' ? ' checked' : ''; ?>>
              <span class="payment-badge cod" aria-hidden="true">
                <svg viewBox="0 0 32 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <path d="M2.5 4.5h16v12h-16zM18.5 8h6l5 5v3.5h-11V8Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                  <path d="M21 8v5h8M7 19a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5ZM24 19a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z" fill="#fff" stroke="currentColor" stroke-width="1.7"/>
                  <circle cx="10.5" cy="10.5" r="3.3" fill="#e6f2ec" stroke="currentColor" stroke-width="1.2"/>
                  <path d="M11.5 8.5c-.3-.3-.7-.5-1.2-.5-.8 0-1.3.4-1.3 1s.5.9 1.4 1.1c.8.2 1.3.5 1.3 1.1s-.5 1.1-1.4 1.1c-.5 0-1-.2-1.4-.6M10.4 7.4v6.2" stroke="currentColor" stroke-width=".8" stroke-linecap="round"/>
                </svg>
                <span>COD</span>
              </span>
              <span><strong>Cash on Delivery (COD)</strong><small>Pay upon delivery. Status: Awaiting collection.</small></span>
            </label>
            <label class="payment-option<?php echo $paymentMethod === 'card_visa' ? ' is-selected' : ''; ?>">
              <input type="radio" name="payment_method" value="card_visa"<?php echo $paymentMethod === 'card_visa' ? ' checked' : ''; ?>>
              <span class="payment-badge visa" aria-hidden="true">VISA</span>
              <span><strong>Visa (Mock Only)</strong><small>Simulated card confirmation. No card number needed.</small></span>
            </label>
            <label class="payment-option<?php echo $paymentMethod === 'card_mastercard' ? ' is-selected' : ''; ?>">
              <input type="radio" name="payment_method" value="card_mastercard"<?php echo $paymentMethod === 'card_mastercard' ? ' checked' : ''; ?>>
              <span class="payment-badge mastercard" aria-hidden="true"><span class="mastercard-mark"><i></i><i></i></span></span>
              <span><strong>Mastercard (Mock Only)</strong><small>Simulated card confirmation. No card number needed.</small></span>
            </label>
            <label class="payment-option<?php echo $paymentMethod === 'ewallet_gcash' ? ' is-selected' : ''; ?>">
              <input type="radio" name="payment_method" value="ewallet_gcash"<?php echo $paymentMethod === 'ewallet_gcash' ? ' checked' : ''; ?>>
              <span class="payment-badge gcash" aria-hidden="true">GCash</span>
              <span><strong>GCash (Mock Only)</strong><small>Simulated e-wallet confirmation. No PIN/OTP needed.</small></span>
            </label>
            <label class="payment-option<?php echo $paymentMethod === 'ewallet_maya' ? ' is-selected' : ''; ?>">
              <input type="radio" name="payment_method" value="ewallet_maya"<?php echo $paymentMethod === 'ewallet_maya' ? ' checked' : ''; ?>>
              <span class="payment-badge maya" aria-hidden="true">Maya</span>
              <span><strong>Maya (Mock Only)</strong><small>Simulated e-wallet confirmation. No PIN/OTP needed.</small></span>
            </label>
          </div>
        </div>
        <div class="mock-panel" id="mock-payment-panel" aria-live="polite">
          <h3>Simulated Payment Confirmation: <span id="mock-method-label"></span></h3>
          <p><strong>Notice:</strong> This is a simulated payment flow. No real money is collected and no real card numbers, PINs, or OTPs are requested. Choose a reproducible test outcome below:</p>
          <div class="mock-actions">
            <button type="button" class="btn-checkout" data-mock-submit="success">Confirm Simulated Payment (Success)</button>
            <button type="button" class="btn-mock-fail" data-mock-submit="failed">Simulate Payment Failure</button>
            <button type="button" class="btn-mock-cancel" data-mock-submit="cancelled">Cancel Payment</button>
          </div>
        </div>
        <div style="margin-top:18px;" id="primary-checkout-actions">
          <button class="btn-checkout" type="submit" id="place-order-btn">Place Order →</button>
          <a class="btn-secondary" href="<?php echo htmlspecialchars(url('buyer/cart.php'), ENT_QUOTES, 'UTF-8'); ?>">← Back to cart</a>
        </div>
      </form>
    </section>
  </main>
  <?php include '../includes/buyer-footer.php'; ?>
  <script type="application/json" id="checkout-catalog"><?php echo $cartCatalogJson; ?></script>
  <script>
    (function () {
      var catalog = JSON.parse(document.getElementById('checkout-catalog').textContent || '{}');
      var headerNode = document.querySelector('[data-buyer-id]');
      var buyerId = headerNode && headerNode.dataset.buyerId ? headerNode.dataset.buyerId : '0';
      var storageKey = 'techhubBuyerCartV1_u' + buyerId;
      var saved = window.localStorage.getItem(storageKey);
      var cart = {};
      try { cart = saved ? JSON.parse(saved) : {}; } catch (e) { cart = {}; }
      var container = document.getElementById('checkout-items');
      var subtotalEl = document.getElementById('checkout-subtotal');
      var hiddenInput = document.getElementById('cart-json-input');
      var submitBtn = document.getElementById('place-order-btn');
      var ids = Object.keys(cart).filter(function (id) { return Object.prototype.hasOwnProperty.call(catalog, id) && cart[id] > 0; });
      if (ids.length === 0) {
        container.textContent = 'Your cart is empty.';
        submitBtn.disabled = true;
        return;
      }
      var validCart = {};
      var total = 0;
      container.replaceChildren();
      ids.forEach(function (id) {
        var qty = Number(cart[id]);
        var item = catalog[id];
        var line = item.price * qty;
        total += line;
        validCart[id] = qty;
        var row = document.createElement('div');
        row.className = 'checkout-summary-row';
        var left = document.createElement('span');
        left.textContent = item.name + ' × ' + qty + (item.stock !== undefined && qty > item.stock ? ' (Exceeds available stock: ' + item.stock + ')' : '');
        var right = document.createElement('span');
        right.textContent = '₱' + line.toLocaleString('en-PH');
        row.appendChild(left);
        row.appendChild(right);
        container.appendChild(row);
      });
      subtotalEl.textContent = '₱' + total.toLocaleString('en-PH');
      hiddenInput.value = JSON.stringify(validCart);
      var formEl = document.getElementById('checkout-form');
      var mockPanel = document.getElementById('mock-payment-panel');
      var mockLabel = document.getElementById('mock-method-label');
      var mockOutcomeInput = document.getElementById('mock-outcome-input');
      var primaryActions = document.getElementById('primary-checkout-actions');
      var methodNames = {
        cod: 'Cash on Delivery (COD)',
        card_visa: 'Visa (Mock)',
        card_mastercard: 'Mastercard (Mock)',
        ewallet_gcash: 'GCash (Mock)',
        ewallet_maya: 'Maya (Mock)'
      };
      function syncPaymentUI() {
        var selected = formEl ? formEl.querySelector('input[name="payment_method"]:checked') : null;
        var val = selected ? selected.value : 'cod';
        document.querySelectorAll('#payment-options .payment-option').forEach(function (opt) {
          var inp = opt.querySelector('input');
          opt.classList.toggle('is-selected', Boolean(inp && inp.checked));
        });
        if (val !== 'cod') {
          mockLabel.textContent = methodNames[val] || val;
          mockPanel.classList.add('is-visible');
          primaryActions.style.display = 'none';
        } else {
          mockOutcomeInput.value = 'success';
          mockPanel.classList.remove('is-visible');
          primaryActions.style.display = 'block';
        }
      }
      document.querySelectorAll('#payment-options input[name="payment_method"]').forEach(function (radio) {
        radio.addEventListener('change', syncPaymentUI);
      });
      syncPaymentUI();

      var mockButtons = document.querySelectorAll('[data-mock-submit]');
      mockButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
          if (formEl && !formEl.reportValidity()) {
            return;
          }
          mockOutcomeInput.value = btn.dataset.mockSubmit;
          mockButtons.forEach(function (b) { b.disabled = true; });
          formEl.submit();
        });
      });

      if (formEl) {
        formEl.addEventListener('submit', function () {
          submitBtn.disabled = true;
          submitBtn.textContent = 'Placing Order…';
        });
      }
    }());
  </script>
</body>
</html>
