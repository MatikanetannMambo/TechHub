<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/product-service.php';
$currentUser = require_role('buyer');
$products = get_active_products();

$cartCatalog = [];
foreach ($products as $id => $product) {
  $cartCatalog[$id] = [
    'name' => $product['name'],
    'price' => (int) $product['price'],
    'image' => url($product['images'][0]),
    'detailsUrl' => url('buyer/product-details.php?id=' . rawurlencode($id)),
  ];
}
$cartCatalogJson = json_encode($cartCatalog, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Your Cart</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }
  body { background-color: #f5f3ef; color: #222; }
  .header { background-color: #1f3d2b; display: flex; align-items: center; padding: 14px 40px; gap: 20px; }
  .logo { color: #fff; font-size: 22px; font-weight: bold; letter-spacing: 1px; white-space: nowrap; }
  .logo .light { font-weight: normal; opacity: 0.85; }
  .header-center { flex: 1; display: flex; justify-content: center; }
  .search-bar { width: 100%; max-width: 620px; background: #fff; border-radius: 4px; display: flex; align-items: center; padding: 8px 12px; gap: 8px; }
  .search-bar input { border: none; outline: none; width: 100%; font-size: 14px; }
  .header-user { display: flex; align-items: center; gap: 12px; font-size: 13px; color: #fff; white-space: nowrap; }
  .header-user a { color: #f0a500; text-decoration: none; }
  .nav { background-color: #fff; display: flex; align-items: center; padding: 14px 40px; gap: 28px; font-size: 14px; border-bottom: 1px solid #e5e5e5; }
  .nav a { text-decoration: none; color: #333; }
  .nav a.active { color: #2e8b57; font-weight: bold; }
  .nav-right { margin-left: auto; }
  .wrapper { max-width: 1100px; margin: 0 auto; padding: 40px; }
  .breadcrumb { font-size: 12px; color: #999; margin-bottom: 10px; }
  .page-title { font-size: 32px; margin-bottom: 8px; }
  .page-sub { font-size: 14px; color: #666; margin-bottom: 30px; }
  .cart-item { background: #fff; border-radius: 8px; padding: 18px; display: flex; align-items: center; gap: 18px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 12px; }
  .cart-img { width: 80px; height: 80px; background: #eee; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 34px; color: #999; flex-shrink: 0; overflow: hidden; }
  .cart-img img { width: 100%; height: 100%; object-fit: contain; }
  .cart-info { flex: 1; }
  .cart-info strong { display: block; font-size: 15px; margin-bottom: 4px; }
  .cart-info p { font-size: 13px; color: #666; margin-bottom: 6px; }
  .remove-link { font-size: 12px; color: #d9534f; text-decoration: none; }
  .qty-control { display: flex; align-items: center; gap: 10px; background: #f7f7f7; border: 1px solid #ddd; border-radius: 4px; padding: 6px 10px; }
  .qty-control button { background: none; border: none; font-size: 16px; color: #555; cursor: pointer; padding: 0 4px; }
  .qty-control span { font-size: 14px; min-width: 20px; text-align: center; }
  .cart-line-total { font-size: 15px; font-weight: bold; color: #2e8b57; min-width: 90px; text-align: right; }
  .action-row { display: flex; justify-content: space-between; margin-top: 20px; margin-bottom: 30px; }
  .btn-secondary { background: transparent; border: 1px solid #2e8b57; color: #2e8b57; padding: 10px 20px; border-radius: 4px; font-size: 13px; font-weight: bold; cursor: pointer; text-decoration: none; display: inline-block; }
  .btn-quiet { background: #fff; border: 1px solid #ddd; color: #333; padding: 10px 20px; border-radius: 4px; font-size: 13px; cursor: pointer; }
  .subtotal-card { background: #fff; border-radius: 8px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
  .subtotal-row { display: flex; justify-content: space-between; align-items: center; font-size: 18px; font-weight: bold; padding-bottom: 14px; margin-bottom: 14px; border-bottom: 1px solid #f0f0f0; }
  .subtotal-row span:last-child { color: #2e8b57; }
  .subtotal-note { font-size: 12px; color: #999; margin-bottom: 20px; }
  .btn-checkout { width: 100%; background-color: #1f3d2b; color: #fff; border: none; padding: 14px; border-radius: 4px; font-size: 15px; font-weight: bold; cursor: pointer; text-decoration: none; display: block; text-align: center; }
  .cart-action-status { display: none; margin: 0 0 18px; padding: 11px 14px; border: 1px solid #b8dcc8; border-radius: 5px; background: #e6f2ec; color: #2e8b57; font-size: 13px; line-height: 1.5; }
  .cart-action-status.is-visible { display: block; }
  .footer { background-color: #1f3d2b; color: #fff; padding: 40px; display: flex; gap: 60px; justify-content: space-between; margin-top: 40px; }
  .footer-col h4 { font-size: 14px; margin-bottom: 14px; }
  .footer-col a, .footer-col p { display: block; color: #cfd8d2; font-size: 13px; text-decoration: none; margin-bottom: 8px; }
  .btn-learn { background-color: #f0a500; color: #1f3d2b; border: none; padding: 10px 18px; border-radius: 4px; font-size: 13px; font-weight: bold; cursor: pointer; }
</style>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/buyer-header.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body>
  <?php include '../includes/buyer-header.php'; ?>

  <div class="wrapper">
    <div class="breadcrumb">Home / Cart</div>
    <h1 class="page-title">Your cart</h1>
    <p class="page-sub">Selected items — update quantity or remove an item.</p>
    <p class="cart-action-status" id="cart-action-status" role="status" aria-live="polite"></p>
    <div class="cart-columns" aria-hidden="true"><span>Selected item</span><span>Quantity</span><span>Total</span></div>
    <div id="cart-items" data-browse-url="<?php echo htmlspecialchars(url('buyer/shops.php'), ENT_QUOTES, 'UTF-8'); ?>" aria-live="polite">
      <p class="cart-empty">Loading your cart…</p>
    </div>

    <div class="action-row">
      <a href="<?php echo url('buyer/shops.php'); ?>" class="btn-secondary">Continue browsing →</a>
    </div>

    <div class="subtotal-card">
      <div class="subtotal-row"><span>Subtotal</span><span id="cart-subtotal">₱0</span></div>
      <p class="subtotal-note">Shipping and applicable charges are shown at checkout.</p>
      <button class="btn-checkout" type="button" data-checkout data-checkout-url="<?php echo htmlspecialchars(url('buyer/checkout.php'), ENT_QUOTES, 'UTF-8'); ?>">Checkout →</button>
      <p class="cart-action-status cart-checkout-note" id="cart-checkout-status" role="status" aria-live="polite"></p>
    </div>
  </div>

  <?php include '../includes/buyer-footer.php'; ?>
  <script type="application/json" id="cart-product-catalog"><?php echo $cartCatalogJson; ?></script>
</body>
</html>