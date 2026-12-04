<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/product-service.php';
$currentUser = require_role('buyer');

$requestedId = isset($_GET['id']) && is_string($_GET['id']) ? trim($_GET['id']) : '';
$product = $requestedId !== '' ? get_product_by_slug($requestedId) : null;
if ($requestedId === '' && !$product) {
  $allActive = get_active_products();
  if ($allActive) {
    $firstSlug = (string) array_key_first($allActive);
    $product = get_product_by_slug($firstSlug);
  }
}
$id = $product ? (string) $product['slug'] : $requestedId;
if (!$product && $requestedId !== '') {
  http_response_code(404);
}
$related = $product ? get_active_products(['category' => $product['category']]) : [];
if ($product) {
  unset($related[$id]);
  $related = array_slice($related, 0, 4, true);
}
$pageTitle = $product ? $product['name'] : 'Product Not Found';
$inStock = $product && (int) $product['stock_quantity'] > 0;
$shopDisplayName = $product && !empty($product['shop_name']) ? (string) $product['shop_name'] : 'TechHub Marketplace';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - <?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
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
  .wrapper { max-width: 1200px; margin: 0 auto; padding: 30px 40px 40px; }
  .breadcrumb { font-size: 12px; color: #999; margin-bottom: 10px; }
  .page-title { font-size: 32px; margin-bottom: 20px; }
  .product-card { background: #fff; border-radius: 8px; padding: 30px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); display: flex; gap: 30px; margin-bottom: 24px; }
  .product-gallery { width: 340px; flex-shrink: 0; }
  .product-main-img { background: #eee; border-radius: 8px; height: 260px; display: flex; align-items: center; justify-content: center; font-size: 80px; color: #999; margin-bottom: 12px; overflow: hidden; }
  .product-main-img img { width: 100%; height: 100%; object-fit: contain; }
  .thumb-row { display: flex; gap: 10px; }
  .thumb { background: #eee; border: 0; border-radius: 6px; width: 70px; height: 70px; padding: 0; overflow: hidden; cursor: pointer; }
  .thumb img { width: 100%; height: 100%; object-fit: contain; }
  .product-info { flex: 1; }
  .product-info h1 { font-size: 28px; margin-bottom: 8px; }
  .condition-badge { display: inline-block; background: #e6f2ec; color: #2e8b57; font-size: 11px; padding: 4px 10px; border-radius: 10px; margin-bottom: 14px; }
  .product-price { font-size: 30px; color: #2e8b57; font-weight: bold; margin-bottom: 10px; }
  .meta-row { display: flex; gap: 14px; align-items: center; margin-bottom: 16px; font-size: 12px; color: #666; }
  .meta-badge { background: #e6f2ec; color: #2e8b57; padding: 3px 10px; border-radius: 10px; }
  .product-desc { font-size: 13px; color: #555; line-height: 1.6; margin-bottom: 20px; }
  .btn-stack { display: flex; flex-direction: column; gap: 10px; margin-bottom: 12px; }
  .btn-primary { background-color: #2e8b57; color: #fff; border: none; padding: 14px; border-radius: 4px; font-size: 14px; font-weight: bold; cursor: pointer; text-decoration: none; text-align: center; display: block; }
  .btn-secondary { background: transparent; border: 1px solid #2e8b57; color: #2e8b57; padding: 14px; border-radius: 4px; font-size: 14px; font-weight: bold; cursor: pointer; text-decoration: none; text-align: center; display: block; }
  .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px; }
  .info-card { background: #fff; border-radius: 8px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
  .info-card h3 { font-size: 16px; margin-bottom: 16px; }
  .spec-row { display: flex; justify-content: space-between; font-size: 13px; padding: 8px 0; border-bottom: 1px solid #f0f0f0; }
  .spec-row:last-child { border-bottom: none; }
  .spec-row span:first-child { color: #888; }
  .spec-row span:last-child { color: #333; font-weight: bold; }
  .seller-name { font-size: 14px; font-weight: bold; margin-bottom: 4px; }
  .seller-verified { font-size: 11px; color: #2e8b57; margin-bottom: 10px; }
  .seller-desc { font-size: 12px; color: #666; line-height: 1.5; margin-bottom: 16px; }
  .btn-shop { background: transparent; border: 1px solid #2e8b57; color: #2e8b57; padding: 8px 16px; border-radius: 4px; font-size: 12px; font-weight: bold; cursor: pointer; text-decoration: none; display: inline-block; }
  .more-section { margin-top: 20px; }
  .more-head { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 16px; }
  .more-head h2 { font-size: 20px; }
  .more-head a { font-size: 12px; color: #2e8b57; text-decoration: none; }
  .more-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; }
  .more-card { background: #fff; border-radius: 8px; padding: 14px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); text-decoration: none; color: #222; display: block; }
  .more-img { background: #eee; border-radius: 6px; height: 120px; display: flex; align-items: center; justify-content: center; font-size: 40px; color: #999; margin-bottom: 10px; overflow: hidden; }
  .more-img img { width: 100%; height: 100%; object-fit: contain; }
  .more-name { font-size: 13px; font-weight: bold; margin-bottom: 6px; }
  .more-price { font-size: 12px; color: #2e8b57; }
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
    <?php if (!$product): ?>
      <div class="breadcrumb">Home / Browse Shops / Product Not Found</div>
      <h1 class="page-title">Product Not Found</h1>
      <div class="info-card" style="text-align:center;padding:36px;">
        <p style="font-size:15px;color:#555;margin-bottom:18px;">This product is unavailable or no products are currently listed in the catalogue.</p>
        <a href="<?php echo url('buyer/shops.php'); ?>" class="btn-primary" style="display:inline-block;padding:12px 22px;">Browse available products →</a>
      </div>
    <?php else: ?>
    <div class="breadcrumb">Home / Browse Shops / <?php echo htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8'); ?> / <?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?></div>
    <h1 class="page-title">Product Details</h1>

    <div class="product-card">
      <div class="product-gallery">
        <div class="product-main-img"><img id="product-main-image" src="<?php echo htmlspecialchars(url($product['images'][0]), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>"></div>
        <div class="thumb-row">
          <?php foreach ($product['images'] as $image): ?>
            <button type="button" class="thumb" data-product-image="<?php echo htmlspecialchars(url($image), ENT_QUOTES, 'UTF-8'); ?>" aria-label="View another <?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?> image"><img src="<?php echo htmlspecialchars(url($image), ENT_QUOTES, 'UTF-8'); ?>" alt=""></button>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="product-info">
        <h1><?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?></h1>
        <span class="condition-badge"><?php echo htmlspecialchars($product['condition'], ENT_QUOTES, 'UTF-8'); ?></span>
        <div class="product-price">₱<?php echo number_format($product['price']); ?></div>
        <div class="meta-row">
          <span class="meta-badge"><?php echo htmlspecialchars($product['condition'], ENT_QUOTES, 'UTF-8'); ?></span>
          <span><?php echo htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8'); ?></span>
          <span><?php echo $inStock ? ((int) $product['stock_quantity'] . ' in stock') : 'Out of stock'; ?></span>
        </div>
        <div class="product-quantity">
          <span>Quantity</span>
          <div class="quantity-stepper" aria-label="Quantity">
            <button type="button" aria-label="Decrease quantity" data-product-quantity-change="decrease"<?php echo !$inStock ? ' disabled' : ''; ?>>−</button>
            <span id="product-quantity-value" aria-live="polite">1</span>
            <button type="button" aria-label="Increase quantity" data-product-quantity-change="increase"<?php echo !$inStock ? ' disabled' : ''; ?>>+</button>
          </div>
        </div>
        <p class="product-action-status" id="product-action-status" role="status" aria-live="polite"></p>

        <div class="btn-stack">
          <!-- REAL BUYER ACTIONS -->
          <?php if ($inStock): ?>
            <button type="button" class="btn-primary" data-cart-add data-product-id="<?php echo htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?>" data-product-name="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>" data-product-price="<?php echo (int) $product['price']; ?>" data-product-image="<?php echo htmlspecialchars(url($product['images'][0]), ENT_QUOTES, 'UTF-8'); ?>" data-quantity-selector="#product-quantity-value">Add to Cart</button>
          <?php else: ?>
            <button type="button" class="btn-primary" disabled style="opacity:0.6;cursor:not-allowed;">Out of Stock</button>
          <?php endif; ?>
          <a href="<?php echo url('buyer/place-bid.php?id=' . urlencode($id)); ?>" class="btn-secondary">Place Bid</a>
          <a href="<?php echo url('buyer/trading.php'); ?>" class="btn-secondary">Make Trade Offer</a>
          <a href="<?php echo url('buyer/reviews.php'); ?>" class="btn-secondary">View reviews</a>
        </div>
      </div>
    </div>

    <section class="product-description-card" aria-labelledby="description-heading">
      <h2 id="description-heading">Product description</h2>
      <p class="product-desc"><?php echo htmlspecialchars($product['description'], ENT_QUOTES, 'UTF-8'); ?></p>
    </section>

    <div class="info-grid">
      <div class="info-card">
        <h3>Specifications</h3>
        <?php foreach ($product['specifications'] as $label => $value): ?>
          <div class="spec-row"><span><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></span><span><?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?></span></div>
        <?php endforeach; ?>
        <div class="spec-row"><span>Condition</span><span><?php echo htmlspecialchars($product['condition'], ENT_QUOTES, 'UTF-8'); ?></span></div>
        <div class="spec-row"><span>Usage Count</span><span><?php echo $product['usage_count'] !== null ? ((int) $product['usage_count'] . ((int) $product['usage_count'] === 1 ? ' use' : ' uses')) : 'Not provided'; ?></span></div>
      </div>
      <div class="info-card">
        <h3>Seller Info</h3>
        <p class="seller-name"><?php echo htmlspecialchars($shopDisplayName, ENT_QUOTES, 'UTF-8'); ?></p>
        <p class="seller-verified"><?php echo ui_icon('check', 14); ?> Verified TechHub seller</p>
        <p class="seller-desc">Top-rated used electronics seller. Fast shipping and reliable customer support. All items are tested before listing.</p>
        <a href="<?php echo url('buyer/shops.php'); ?>" class="btn-shop">More items by Shop</a>
      </div>
    </div>

    <?php if (!empty($related)): ?>
      <div class="more-section">
        <div class="more-head"><h2>More in <?php echo htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8'); ?></h2><a href="<?php echo htmlspecialchars(url('buyer/shops.php?category=' . urlencode($product['category'])), ENT_QUOTES, 'UTF-8'); ?>">View category →</a></div>
        <div class="more-grid">
          <?php foreach ($related as $rid => $r): ?>
            <a href="<?php echo url('buyer/product-details.php?id=' . $rid); ?>" class="more-card">
              <div class="more-img"><img src="<?php echo htmlspecialchars(url($r['images'][0]), ENT_QUOTES, 'UTF-8'); ?>" alt=""></div>
              <div class="more-name"><?php echo htmlspecialchars($r['name'], ENT_QUOTES, 'UTF-8'); ?></div>
              <div class="more-price">₱<?php echo number_format($r['price']); ?></div>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
    <?php endif; ?>
  </div>

  <?php include '../includes/buyer-footer.php'; ?>
  <script>
    const mainProductImage = document.getElementById('product-main-image');
    document.querySelectorAll('[data-product-image]').forEach(function (thumbnail) {
      thumbnail.addEventListener('click', function () {
        mainProductImage.src = thumbnail.dataset.productImage;
      });
    });
    const productQuantityValue = document.getElementById('product-quantity-value');
    document.querySelectorAll('[data-product-quantity-change]').forEach(function (action) {
      action.addEventListener('click', function () {
        const currentQuantity = Number(productQuantityValue.textContent);
        const change = action.dataset.productQuantityChange === 'increase' ? 1 : -1;
        productQuantityValue.textContent = String(Math.max(1, currentQuantity + change));
      });
    });
  </script>
</body>
</html>