<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/services/product-service.php';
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
  .btn-signin { background-color: #2e8b57; color: #fff; border: none; padding: 8px 18px; border-radius: 4px; font-size: 13px; cursor: pointer; text-decoration: none; display: inline-block; white-space: nowrap; }
  .nav { background-color: #fff; display: flex; align-items: center; padding: 14px 40px; gap: 28px; font-size: 14px; border-bottom: 1px solid #e5e5e5; }
  .nav a { text-decoration: none; color: #333; }
  .nav a.active { font-weight: bold; }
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
  .hero-image { display: block; width: 260px; height: 150px; border-radius: 8px; object-fit: cover; flex-shrink: 0; }
  .section { margin-bottom: 40px; }
  .section-head { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 16px; }
  .section-head h2 { font-size: 20px; }
  .section-head a { font-size: 12px; color: #2e8b57; text-decoration: none; }
  .cat-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; }
  .cat-card { background: #fff; border-radius: 8px; padding: 16px; text-decoration: none; color: #222; box-shadow: 0 1px 3px rgba(0,0,0,0.05); display: flex; align-items: center; gap: 12px; }
  .cat-icon { font-size: 22px; color: #2e8b57; }
  .cat-info strong { display: block; font-size: 14px; margin-bottom: 2px; }
  .cat-info span { font-size: 11px; color: #2e8b57; }
  .shop-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
  .shop-card { background: #fff; border-left: 3px solid #2e8b57; border-radius: 6px; padding: 18px 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
  .shop-card h3 { font-size: 15px; margin-bottom: 8px; }
  .shop-card p { font-size: 12px; color: #666; line-height: 1.5; margin-bottom: 12px; }
  .shop-card a { font-size: 12px; color: #2e8b57; text-decoration: none; font-weight: bold; }
  .feat-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; }
  .feat-card { background: #fff; border-radius: 8px; padding: 14px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); position: relative; text-decoration: none; color: #222; display: block; }
  .feat-tag { position: absolute; top: 10px; left: 10px; background: #2e8b57; color: #fff; font-size: 10px; padding: 3px 8px; border-radius: 3px; z-index: 1; }
  .feat-img { background: #eee; border-radius: 6px; height: 130px; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #999; font-size: 34px; margin-bottom: 12px; overflow: hidden; }
  .feat-img img { width: 100%; height: 100%; object-fit: contain; }
  .feat-img small { font-size: 11px; color: #aaa; margin-top: 6px; }
  .feat-name { font-size: 14px; font-weight: bold; margin-bottom: 6px; }
  .feat-price { font-size: 18px; color: #2e8b57; font-weight: bold; margin-bottom: 4px; }
  .feat-usage { font-size: 11px; color: #888; margin-bottom: 8px; }
  .feat-link { font-size: 12px; color: #2e8b57; text-decoration: none; }
  .footer { background-color: #1f3d2b; color: #fff; padding: 40px; display: flex; gap: 60px; justify-content: space-between; margin-top: 40px; }
  .footer-col h4 { font-size: 14px; margin-bottom: 14px; }
  .footer-col a, .footer-col p { display: block; color: #cfd8d2; font-size: 13px; text-decoration: none; margin-bottom: 8px; }
  .btn-learn { background-color: #f0a500; color: #1f3d2b; border: none; padding: 10px 18px; border-radius: 4px; font-size: 13px; font-weight: bold; cursor: pointer; }
</style>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/site-typography.css'), ENT_QUOTES, 'UTF-8'); ?>">
<script src="<?php echo htmlspecialchars(url('includes/interaction.js'), ENT_QUOTES, 'UTF-8'); ?>" defer></script>
</head>
<body>
  <div class="header">
    <div class="logo">TECH<span class="light">HUB</span></div>
    <div class="header-center"><div class="search-bar"><span><?php echo ui_icon('search', 16); ?></span><input type="text" placeholder="Search products, categories or shops"></div></div>
    <a href="<?php echo url('index.php'); ?>" class="btn-signin">Sign in / Register</a>
  </div>

  <div class="nav">
    <a href="<?php echo url('public/home.php'); ?>">Home</a>
    <a href="<?php echo url('public/shops.php'); ?>">Shops</a>
    <a href="<?php echo url('public/categories.php'); ?>" class="active">Categories</a>
    <a href="<?php echo url('public/manage-bidding.php'); ?>">Manage Bidding</a>
    <a href="<?php echo url('public/manage-trading.php'); ?>">Manage Trading</a>
    <a href="<?php echo url('index.php?next=buyer/cart.php'); ?>" class="nav-right"><?php echo ui_icon('cart', 15); ?> Cart</a>
  </div>

  <div class="wrapper">
    <div class="hero">
      <div class="hero-left">
        <div class="breadcrumb">Home / Categories</div>
        <h1>Find your next device</h1>
        <p>Explore new arrivals, used products and featured listings. Browse freely with no account needed.</p>
        <div class="hero-buttons">
          <a href="<?php echo url('public/shops.php'); ?>" class="btn-solid">Browse Shops</a>
          <a href="#" class="btn-outline">Explore Categories</a>
        </div>
      </div>
      <img class="hero-image" src="<?php echo htmlspecialchars(url('assets/category-hero-v2.jpg'), ENT_QUOTES, 'UTF-8'); ?>" alt="Assorted consumer electronics including phones, headphones, tablets, and cameras">
    </div>

    <div class="section">
      <div class="section-head"><h2>Categories</h2><a href="#">View all categories →</a></div>
      <div class="cat-row">
        <a href="<?php echo url('public/shops.php?category=Smartphones'); ?>" class="cat-card"><span class="cat-icon"><?php echo ui_icon('smartphone', 22); ?></span><div class="cat-info"><strong>Smartphones</strong><span>Browse products →</span></div></a>
        <a href="<?php echo url('public/shops.php?category=Laptops'); ?>" class="cat-card"><span class="cat-icon"><?php echo ui_icon('laptop', 22); ?></span><div class="cat-info"><strong>Laptops</strong><span>Browse products →</span></div></a>
        <a href="<?php echo url('public/shops.php?category=Tablets'); ?>" class="cat-card"><span class="cat-icon"><?php echo ui_icon('tablet', 22); ?></span><div class="cat-info"><strong>Tablets</strong><span>Browse products →</span></div></a>
        <a href="<?php echo url('public/shops.php?category=Cameras'); ?>" class="cat-card"><span class="cat-icon"><?php echo ui_icon('camera', 22); ?></span><div class="cat-info"><strong>Cameras</strong><span>Browse products →</span></div></a>
      </div>
    </div>

    <div class="section">
      <div class="section-head"><h2>Shops</h2><a href="<?php echo url('public/shops.php'); ?>">View all shops →</a></div>
      <div class="shop-row">
        <div class="shop-card"><h3>New Arrival</h3><p>Freshly listed devices, added in the last 7 days.</p><a href="<?php echo url('public/shops.php'); ?>">Browse new arrivals →</a></div>
        <div class="shop-card"><h3>Used Products</h3><p>Compare condition ratings and product specifications before buying.</p><a href="<?php echo url('public/shops.php'); ?>">Browse used products →</a></div>
        <div class="shop-card"><h3>Featured</h3><p>Editor-selected products and top-rated listings this week.</p><a href="<?php echo url('public/shops.php'); ?>">Browse featured →</a></div>
      </div>
    </div>

    <div class="section">
      <div class="section-head"><h2>Featured Products</h2><a href="#">Browse featured →</a></div>
      <?php if (!$featuredProducts): ?>
        <p style="color:#666;font-size:13px;">No featured products are currently listed.</p>
      <?php else: ?>
      <div class="feat-row">
        <?php foreach ($featuredProducts as $id => $product): ?>
          <a href="<?php echo url('public/product-details.php?id=' . urlencode($id)); ?>" class="feat-card">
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

  <div class="footer">
    <div class="footer-col"><h4>Privacy & Legal</h4><a href="<?php echo url('public/privacy.php'); ?>">Privacy Policy</a><a href="<?php echo url('public/terms.php'); ?>">Terms of Service</a><a href="<?php echo url('public/home.php'); ?>">Home</a></div>
    <div class="footer-col"><h4>Contact Us</h4><a href="<?php echo url('public/contact.php'); ?>">Contact Us</a><a href="mailto:hello@techhub.com">hello@techhub.com</a><?php include __DIR__ . '/../includes/social-media-links.php'; ?></div>
    <div class="footer-col"><h4>Reviews</h4><a href="<?php echo url('public/reviews.php'); ?>">View Reviews</a><a href="<?php echo url('public/submit-review.php'); ?>">Submit a Review</a></div>
    <div class="footer-col"><h4>About TechHub</h4><a href="<?php echo url('public/about.php#mission'); ?>">Our Mission</a><a href="<?php echo url('public/about.php#vision'); ?>">Our Vision</a><a href="<?php echo url('public/about.php'); ?>" class="btn-learn" style="text-decoration:none; display:inline-block;">Learn More</a></div>
  </div>
</body>
</html>