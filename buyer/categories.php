<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/product-service.php';
$currentUser = require_role('buyer');
$products = get_active_products();
$featuredIds = ['a', 'laptop-a', 'tablet-a', 'camera-a'];
$featuredProducts = [];
foreach ($featuredIds as $fid) {
  if (isset($products[$fid])) {
    $featuredProducts[$fid] = $products[$fid];
  }
}
if (!$featuredProducts && $products) {
  $featuredProducts = array_slice($products, 0, 4, true);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Categories</title>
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
  .wrapper { max-width: 1400px; margin: 0 auto; padding: 30px 40px 40px; }
  .hero { background-color: #1f3d2b; border-radius: 10px; padding: 34px 40px; color: #fff; display: flex; justify-content: space-between; align-items: center; gap: 30px; margin-bottom: 40px; }
  .hero-left { max-width: 560px; }
  .hero .breadcrumb { font-size: 12px; color: #b9cfc1; margin-bottom: 14px; }
  .hero h1 { font-size: 32px; margin-bottom: 10px; }
  .hero p { font-size: 13px; color: #cfd8d2; line-height: 1.5; margin-bottom: 20px; }
  .hero-buttons { display: flex; gap: 10px; }
  .btn-solid { background-color: #2e8b57; color: #fff; border: none; padding: 10px 20px; border-radius: 4px; font-size: 13px; font-weight: bold; cursor: pointer; text-decoration: none; display: inline-block; }
  .btn-outline { background: transparent; border: 1px solid #fff; color: #fff; padding: 10px 20px; border-radius: 4px; font-size: 13px; font-weight: bold; cursor: pointer; text-decoration: none; display: inline-block; }
  .hero-image { width: 300px; height: 170px; background: linear-gradient(145deg, #315e46, #173827); border: 1px solid rgba(255,255,255,0.18); border-radius: 8px; display: flex; align-items: center; justify-content: center; gap: 12px; color: #fff; font-size: 48px; flex-shrink: 0; box-shadow: inset 0 -8px 20px rgba(0,0,0,.12); }
  .hero-image span { display: grid; width: 72px; height: 92px; place-items: center; border: 1px solid rgba(255,255,255,.35); border-radius: 8px; background: rgba(255,255,255,.12); }
  .hero-image span:first-child { transform: translateY(8px); }
  .hero-image span:last-child { transform: translateY(5px); }
  .section { margin-bottom: 40px; }
  .section-head { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 16px; }
  .section-head h2 { font-size: 20px; }
  .section-head a { font-size: 12px; color: #2e8b57; text-decoration: none; }
  .cat-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; }
  .cat-card { background: #fff; border-radius: 8px; padding: 16px; text-decoration: none; color: #222; box-shadow: 0 1px 3px rgba(0,0,0,0.05); display: flex; align-items: center; gap: 12px; }
  .cat-icon { font-size: 22px; color: #2e8b57; }
  .cat-info strong { display: block; font-size: 14px; margin-bottom: 2px; }
  .cat-info span { font-size: 11px; color: #2e8b57; }
  .shop-row { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
  .shop-card { display: block; padding: 18px; border: 1px solid #e5e5e5; border-left: 4px solid #2e8b57; border-radius: 8px; background: #fff; color: #222; text-decoration: none; }
  .shop-card:nth-child(2) { border-left-color: #f0a500; }
  .shop-card:nth-child(3) { border-left-color: #1f3d2b; }
  .shop-card:hover { border-color: #2e8b57; box-shadow: 0 4px 12px rgba(0,0,0,.08); }
  .shop-card strong { display: block; margin-bottom: 5px; font-size: 14px; }
  .shop-card span { display: block; color: #666; font-size: 11px; line-height: 1.5; }
  .shop-card .shop-action { margin-top: 8px; color: #2e8b57; font-weight: bold; }
  .feat-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; }
  .feat-card { background: #fff; border-radius: 8px; padding: 14px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); position: relative; text-decoration: none; color: #222; display: block; }
  .feat-tag { position: absolute; top: 10px; left: 10px; background: #2e8b57; color: #fff; font-size: 10px; padding: 3px 8px; border-radius: 3px; z-index: 1; }
  .feat-img { background: linear-gradient(145deg, #e6f2ec, #f7f4ee); border-radius: 6px; height: 130px; display: flex; align-items: center; justify-content: center; color: #1f3d2b; font-size: 54px; margin-bottom: 12px; overflow: hidden; }
  .feat-img img { width: 100%; height: 100%; object-fit: contain; }
  .feat-name { font-size: 14px; font-weight: bold; margin-bottom: 6px; }
  .feat-price { font-size: 18px; color: #2e8b57; font-weight: bold; margin-bottom: 4px; }
  .feat-usage { font-size: 11px; color: #888; margin-bottom: 8px; }
  .feat-link { font-size: 12px; color: #2e8b57; text-decoration: none; }
  .footer { background-color: #1f3d2b; color: #fff; padding: 40px; display: flex; gap: 60px; justify-content: space-between; margin-top: 40px; }
  .footer-col h4 { font-size: 14px; margin-bottom: 14px; }
  .footer-col a, .footer-col p { display: block; color: #cfd8d2; font-size: 13px; text-decoration: none; margin-bottom: 8px; }
  .btn-learn { background-color: #f0a500; color: #1f3d2b; border: none; padding: 10px 18px; border-radius: 4px; font-size: 13px; font-weight: bold; cursor: pointer; }
  @media (max-width: 900px) { .cat-row { grid-template-columns: repeat(3, minmax(0, 1fr)); } .feat-row { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
  @media (max-width: 640px) { .wrapper { padding: 20px 18px; } .hero { padding: 24px; flex-direction: column; align-items: stretch; } .hero-image { width: 100%; } .cat-row, .shop-row, .feat-row { grid-template-columns: 1fr; } }
</style>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/buyer-header.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body>
  <?php include '../includes/buyer-header.php'; ?>

  <div class="wrapper">
    <div class="hero">
      <div class="hero-left">
        <div class="breadcrumb">Home / Categories</div>
        <h1>Find your next device</h1>
        <p>Explore new arrivals, used products and featured listings.</p>
        <div class="hero-buttons">
          <a href="<?php echo url('buyer/shops.php'); ?>" class="btn-solid">Browse Shops</a>
          <a href="#categories" class="btn-outline">Explore Categories</a>
        </div>
      </div>
      <div class="hero-image" aria-hidden="true"><span><?php echo ui_icon('laptop', 36); ?></span><span><?php echo ui_icon('smartphone', 36); ?></span><span><?php echo ui_icon('headphones', 36); ?></span></div>
    </div>

    <div class="section" id="categories">
      <div class="section-head"><h2>Categories</h2><a href="#categories">View all categories →</a></div>
      <div class="cat-row">
        <a href="<?php echo url('buyer/shops.php?category=Smartphones'); ?>" class="cat-card"><span class="cat-icon"><?php echo ui_icon('smartphone', 22); ?></span><div class="cat-info"><strong>Smartphones</strong><span>Browse products →</span></div></a>
        <a href="<?php echo url('buyer/shops.php?category=Laptops'); ?>" class="cat-card"><span class="cat-icon"><?php echo ui_icon('laptop', 22); ?></span><div class="cat-info"><strong>Laptops</strong><span>Browse products →</span></div></a>
        <a href="<?php echo url('buyer/shops.php?category=Tablets'); ?>" class="cat-card"><span class="cat-icon"><?php echo ui_icon('tablet', 22); ?></span><div class="cat-info"><strong>Tablets</strong><span>Browse products →</span></div></a>
        <a href="<?php echo url('buyer/shops.php?category=Cameras'); ?>" class="cat-card"><span class="cat-icon"><?php echo ui_icon('camera', 22); ?></span><div class="cat-info"><strong>Cameras</strong><span>Browse products →</span></div></a>
      </div>
    </div>

    <div class="section">
      <div class="section-head"><h2>Shops</h2><a href="<?php echo url('buyer/shops.php'); ?>">View all shops →</a></div>
      <div class="shop-row">
        <a class="shop-card" href="<?php echo url('buyer/shops.php?listing=new-arrivals'); ?>"><strong>New arrivals</strong><span>Freshly listed devices and the latest additions.</span><span class="shop-action">Browse new arrivals →</span></a>
        <a class="shop-card" href="<?php echo url('buyer/shops.php?listing=used'); ?>"><strong>Used products</strong><span>Compare condition ratings and product specifications before buying.</span><span class="shop-action">Browse used products →</span></a>
        <a class="shop-card" href="<?php echo url('buyer/shops.php?listing=featured'); ?>"><strong>Featured</strong><span>Editor-selected picks and popular listings this week.</span><span class="shop-action">Browse featured →</span></a>
      </div>
    </div>

    <div class="section">
      <div class="section-head"><h2>Featured Products</h2><a href="<?php echo url('buyer/shops.php'); ?>">Browse featured →</a></div>
      <?php if (!$featuredProducts): ?>
        <p style="color:#666;font-size:13px;">No featured products are currently listed.</p>
      <?php else: ?>
      <div class="feat-row">
        <?php foreach ($featuredProducts as $id => $product): ?>
          <a href="<?php echo url('buyer/product-details.php?id=' . urlencode($id)); ?>" class="feat-card">
            <span class="feat-tag"><?php echo htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8'); ?></span>
            <div class="feat-img"><img src="<?php echo htmlspecialchars(url($product['images'][0]), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>"></div>
            <div class="feat-name"><?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="feat-price">₱<?php echo number_format($product['price']); ?></div>
            <div class="feat-usage"><?php echo htmlspecialchars($product['condition'], ENT_QUOTES, 'UTF-8'); ?></div>
            <span class="feat-link">View product details →</span>
          </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <?php include '../includes/buyer-footer.php'; ?>
</body>
</html>