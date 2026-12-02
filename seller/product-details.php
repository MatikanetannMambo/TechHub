<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/product-service.php';
$currentUser = require_role('seller');

$selectedProductId = isset($_GET['id']) && is_string($_GET['id']) ? $_GET['id'] : '';
$selectedProduct = $selectedProductId !== '' ? get_seller_product_by_slug((int) $currentUser['id'], $selectedProductId) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Product Details</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }
  body { min-height: 100vh; display: flex; background: #fff; color: #222; }
  body { background: #fff !important; }
  .sidebar { width: 220px; flex: 0 0 220px; background: #fff; border-right: 1px solid #e5e5e5; }
  .sidebar .logo { padding: 24px; border-bottom: 1px solid #eee; color: #1f3d2b; font-size: 22px; font-weight: bold; }
  .sidebar .logo span { font-weight: normal; opacity: .6; }
  .sidebar-nav { padding: 20px 0; }
  .sidebar-nav a { display: block; padding: 12px 24px; border-left: 3px solid transparent; color: #555; font-size: 14px; text-decoration: none; }
  .sidebar-nav a:hover { background: #f9f9f9; color: #2e8b57; }
  .sidebar-nav a.active { border-left-color: #2e8b57; background: #e6f2ec; color: #2e8b57; font-weight: bold; }
  .main-content { min-width: 0; flex: 1; display: flex; flex-direction: column; }
  .topbar { display: flex; justify-content: space-between; align-items: center; padding: 16px 40px; border-bottom: 1px solid #e5e5e5; }
  .topbar a { font-size: 13px; font-weight: bold; text-decoration: none; }
  .home-link { color: #555; }
  .logout { color: #f0a500; }
  .content-area { width: 100%; max-width: 1250px; margin: 0 auto; padding: 30px 24px 40px; flex: 1; }
  .page-title { margin-bottom: 12px; font-size: 28px; }
  .content-area > .page-title { color: #222; }
  .product-name { margin-bottom: 18px; color: #666; font-size: 13px; }
  .detail-grid { display: grid; grid-template-columns: minmax(220px, .9fr) minmax(0, 1.35fr); gap: 18px; }
  .images-panel h2, .detail-card h2, .description-card h2 { margin-bottom: 10px; font-size: 15px; }
  .main-image { display: grid; height: 240px; place-items: center; overflow: hidden; border: 1px solid #ddd; background: #eee; }
  .main-image img { width: 100%; height: 100%; object-fit: contain; }
  .thumbnails { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; margin-top: 8px; }
  .thumbnail { height: 58px; padding: 0; overflow: hidden; border: 1px solid #ddd; background: #eee; cursor: pointer; }
  .thumbnail img { width: 100%; height: 100%; object-fit: contain; }
  .detail-card { margin-bottom: 12px; padding: 16px; border: 1px solid #ddd; background: #fff; }
  .detail-card p { color: #666; font-size: 12px; line-height: 1.5; }
  .spec-table { width: 100%; border-collapse: collapse; font-size: 12px; }
  .spec-table th { background: #e5e5e5; text-align: left; }
  .detail-card .spec-table thead, .detail-card .spec-table thead tr { background: #e5e5e5; color: #222; }
  .spec-table th, .spec-table td { padding: 9px 10px; border-bottom: 1px solid #ddd; }
  .spec-table tr:last-child td { border-bottom: 0; }
  .description-card { margin-top: 16px; padding: 16px; border: 1px solid #ddd; background: #fff; }
  .description-card p { color: #555; font-size: 13px; line-height: 1.65; }
  .empty-detail { padding: 20px; border: 1px solid #ddd; background: #f7f7f7; font-size: 13px; line-height: 1.6; }
  .empty-detail a { color: #1f3d2b; font-weight: bold; }
  @media (max-width: 800px) {
    .detail-grid { grid-template-columns: 1fr; }
    .content-area { padding: 26px 18px 36px; }
    .main-image { height: 220px; }
    .topbar { padding: 14px 18px; }
  }
  @media (max-width: 520px) {
    body { display: block; }
    .sidebar { width: 100%; }
    .sidebar-nav { display: flex; flex-wrap: wrap; padding: 8px; }
    .sidebar-nav a { padding: 9px 12px; border: 0; }
    .sidebar-nav a.active { border: 0; }
  }
</style>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/seller-layout.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body>
  <aside class="sidebar">
    <div class="logo">TECH<span>HUB</span></div>
    <nav class="sidebar-nav" aria-label="Seller navigation">
      <a href="<?php echo url('seller/dashboard.php'); ?>">Dashboard</a>
      <a href="<?php echo url('seller/products.php'); ?>">Product listing</a>
      <a href="<?php echo htmlspecialchars(url('seller/product-details.php') . ($selectedProductId !== '' ? '?' . http_build_query(['id' => $selectedProductId]) : ''), ENT_QUOTES, 'UTF-8'); ?>" class="active" aria-current="page">Product details</a>
      <a href="<?php echo url('seller/orders.php'); ?>">Orders</a>
      <a href="<?php echo url('seller/bidding.php'); ?>">Bidding</a>
      <a href="<?php echo url('seller/trading.php'); ?>">Trading</a>
      <a href="<?php echo url('seller/inventory.php'); ?>">Inventory</a>
      <a href="<?php echo url('seller/account.php'); ?>">Account</a>
    </nav>
  </aside>
  <div class="main-content">
    <div class="topbar">
      <a href="<?php echo url('seller/dashboard.php'); ?>" class="home-link">Dashboard</a>
      <form method="post" action="<?php echo htmlspecialchars(url('auth/logout.php'), ENT_QUOTES, 'UTF-8'); ?>" style="display:inline;margin:0;"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>"><button type="submit" class="logout" style="background:transparent;border:0;padding:0;cursor:pointer;font-family:inherit;">Log out</button></form>
    </div>
    <main class="content-area">
      <h1 class="page-title">Product details</h1>
      <?php if ($selectedProduct): ?>
        <p class="product-name"><?php echo htmlspecialchars($selectedProduct['name'], ENT_QUOTES, 'UTF-8'); ?></p>
        <div class="detail-grid">
          <section class="images-panel" aria-labelledby="images-heading">
            <h2 id="images-heading">Images</h2>
            <div class="main-image"><img id="seller-product-image" src="<?php echo htmlspecialchars(url($selectedProduct['images'][0]), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($selectedProduct['name'], ENT_QUOTES, 'UTF-8'); ?>"></div>
            <div class="thumbnails" aria-label="Product image gallery">
              <?php foreach ($selectedProduct['images'] as $imageIndex => $image): ?>
                <button class="thumbnail" type="button" data-seller-product-image="<?php echo htmlspecialchars(url($image), ENT_QUOTES, 'UTF-8'); ?>" aria-label="View product image <?php echo (int) ($imageIndex + 1); ?>">
                  <img src="<?php echo htmlspecialchars(url($image), ENT_QUOTES, 'UTF-8'); ?>" alt="">
                </button>
              <?php endforeach; ?>
            </div>
          </section>
          <div>
            <section class="detail-card">
              <h2>Condition / Usage</h2>
              <p>Condition: <?php echo htmlspecialchars($selectedProduct['condition'], ENT_QUOTES, 'UTF-8'); ?></p>
              <p>Usage information: Not provided</p>
            </section>
            <section class="detail-card">
              <h2>Features / Spec</h2>
              <div class="table-scroll">
                <table class="spec-table">
                  <thead><tr><th>Feature</th><th>Specification</th></tr></thead>
                  <tbody>
                    <?php foreach ($selectedProduct['specifications'] as $feature => $specification): ?>
                      <tr><td><?php echo htmlspecialchars($feature, ENT_QUOTES, 'UTF-8'); ?></td><td><?php echo htmlspecialchars($specification, ENT_QUOTES, 'UTF-8'); ?></td></tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </section>
          </div>
        </div>
        <section class="description-card">
          <h2>Description</h2>
          <p><?php echo htmlspecialchars($selectedProduct['description'], ENT_QUOTES, 'UTF-8'); ?></p>
        </section>
      <?php else: ?>
        <p class="product-name">Select a product from your listing to view its details.</p>
        <div class="empty-detail">
          <p>Product details open from the product listing. Choose <strong>View details</strong> on a product row to see its images, condition, specifications, and description.</p>
          <p><a href="<?php echo url('seller/products.php'); ?>">Go to product listing →</a></p>
        </div>
      <?php endif; ?>
    </main>
    <?php include '../includes/seller-footer.php'; ?>
  </div>
  <script>
    const sellerProductImage = document.getElementById('seller-product-image');
    document.querySelectorAll('[data-seller-product-image]').forEach(function (thumbnail) {
      thumbnail.addEventListener('click', function () {
        sellerProductImage.src = thumbnail.dataset.sellerProductImage;
      });
    });
  </script>
</body>
</html>
