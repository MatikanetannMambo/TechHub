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
    'image' => url($product['images'][0]),
  ];
}
$cartCatalogJson = json_encode($cartCatalog, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

$error = '';
$recipientName = (string) $currentUser['full_name'];
$recipientPhone = (string) ($currentUser['phone'] ?? '');
$deliveryAddress = (string) ($currentUser['address'] ?? '');
$buyerNote = '';

if (is_post()) {
  $recipientName = trim((string) ($_POST['recipient_name'] ?? ''));
  $recipientPhone = trim((string) ($_POST['recipient_phone'] ?? ''));
  $deliveryAddress = trim((string) ($_POST['delivery_address'] ?? ''));
  $buyerNote = trim((string) ($_POST['buyer_note'] ?? ''));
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
    ]);
    if ($result['ok']) {
      unset($_SESSION['_checkout_token']);
      set_flash('buyer_order_notice', 'Order placed (' . implode(', ', $result['order_numbers']) . ').');
      redirect('buyer/orders.php?placed=1');
    }
    $error = $result['error'];
  }
}
if (empty($_SESSION['_checkout_token'])) {
  $_SESSION['_checkout_token'] = bin2hex(random_bytes(16));
}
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
</style>
</head>
<body>
  <?php include '../includes/buyer-header.php'; ?>
  <main class="wrapper">
    <p class="breadcrumb">Home / Cart / Checkout</p>
    <h1 class="page-title">Checkout</h1>
    <p class="page-sub">Confirm your delivery details to place your order. No payment is collected on this site.</p>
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
        <button class="btn-checkout" type="submit" id="place-order-btn">Place Order →</button>
        <a class="btn-secondary" href="<?php echo htmlspecialchars(url('buyer/cart.php'), ENT_QUOTES, 'UTF-8'); ?>">← Back to cart</a>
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
        left.textContent = item.name + ' × ' + qty;
        var right = document.createElement('span');
        right.textContent = '₱' + line.toLocaleString('en-PH');
        row.appendChild(left);
        row.appendChild(right);
        container.appendChild(row);
      });
      subtotalEl.textContent = '₱' + total.toLocaleString('en-PH');
      hiddenInput.value = JSON.stringify(validCart);
      var formEl = document.getElementById('checkout-form');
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
