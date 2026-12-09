<?php require_once __DIR__ . '/../includes/config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>TechHub - Home</title>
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
  .wrapper { max-width: 1200px; margin: 0 auto; padding: 40px; }
  .page-title h1 { font-size: 36px; margin-bottom: 8px; }
  .page-title p { font-size: 13px; color: #666; margin-bottom: 30px; }
  .home-card { background: #fff; border-radius: 10px; padding: 40px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 24px; }
  .home-card h2 { font-size: 26px; margin-bottom: 6px; }
  .home-card .sub { font-size: 13px; color: #2e8b57; margin-bottom: 22px; }
  .home-card p { font-size: 14px; color: #444; line-height: 1.7; margin-bottom: 16px; }
  .learn-more { display: inline-block; margin-top: 10px; font-size: 13px; color: #2e8b57; text-decoration: none; font-weight: bold; }
  .explore-card { background: #fff; border-radius: 10px; padding: 40px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
  .explore-card h2 { font-size: 22px; margin-bottom: 16px; }
  .explore-card p { font-size: 14px; color: #444; line-height: 1.7; }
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
    <div class="header-center">
      <div class="search-bar">
        <span><?php echo ui_icon('search', 16); ?></span>
        <input type="text" placeholder="Search products, categories or shops">
      </div>
    </div>
    <a href="<?php echo url('index.php'); ?>" class="btn-signin">Sign in / Register</a>
  </div>

  <div class="nav">
    <a href="<?php echo url('public/home.php'); ?>" class="active">Home</a>
    <a href="<?php echo url('public/shops.php'); ?>">Shops</a>
    <a href="<?php echo url('public/categories.php'); ?>">Categories</a>
    <a href="<?php echo url('public/manage-bidding.php'); ?>">Manage Bidding</a>
    <a href="<?php echo url('public/manage-trading.php'); ?>">Manage Trading</a>
    <a href="<?php echo url('index.php?next=buyer/cart.php'); ?>" class="nav-right"><?php echo ui_icon('cart', 15); ?> Cart</a>
  </div>

  <div class="wrapper">
    <div class="page-title">
      <h1>Home</h1>
    </div>

    <div class="home-card">
      <h2>Welcome to the TechHub Marketplace</h2>
      <p class="sub">Public introduction and overview</p>
      <p>TechHub is a curated B2B marketplace connecting technology vendors, resellers and enterprise buyers. Browse hardware, software licences, managed services and specialist peripherals, all in one place.</p>
      <p>Whether you're sourcing bulk devices for your organisation or listing products as a verified supplier, TechHub provides transparent pricing, verified seller profiles and streamlined procurement workflows.</p>
      <a href="<?php echo url('public/about.php'); ?>" class="learn-more">Learn More → About us</a>
    </div>

    <div class="explore-card">
      <h2>Explore the website</h2>
      <p>Use the footer to view reviews, learn about us or contact us. Browse freely without signing in. Administration is available through Admin log in.</p>
    </div>
  </div>

  <div class="footer">
    <div class="footer-col">
      <h4>Privacy & Legal</h4>
      <a href="<?php echo url('public/privacy.php'); ?>">Privacy Policy</a>
      <a href="<?php echo url('public/terms.php'); ?>">Terms of Service</a>
      <a href="<?php echo url('public/home.php'); ?>">Home</a>
    </div>
    <div class="footer-col">
      <h4>Contact Us</h4>
      <a href="<?php echo url('public/contact.php'); ?>">Contact Us</a>
      <a href="mailto:hello@techhub.com">hello@techhub.com</a>
      <?php include __DIR__ . '/../includes/social-media-links.php'; ?>
    </div>
    <div class="footer-col">
      <h4>Reviews</h4>
      <a href="<?php echo url('public/reviews.php'); ?>">View Reviews</a>
      <a href="<?php echo url('public/submit-review.php'); ?>">Submit a Review</a>
    </div>
    <div class="footer-col">
      <h4>About TechHub</h4>
      <a href="<?php echo url('public/about.php#mission'); ?>">Our Mission</a>
      <a href="<?php echo url('public/about.php#vision'); ?>">Our Vision</a>
      <a href="<?php echo url('public/about.php'); ?>" class="btn-learn" style="text-decoration:none; display:inline-block;">Learn More</a>
    </div>
  </div>

</body>
</html>