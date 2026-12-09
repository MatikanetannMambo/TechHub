<?php require_once __DIR__ . '/../includes/config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>TechHub - About Us</title>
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
  .nav-right { margin-left: auto; }
  .wrapper { max-width: 900px; margin: 0 auto; padding: 40px; }
  .breadcrumb { font-size: 12px; color: #999; margin-bottom: 10px; }
  .page-title { font-size: 36px; margin-bottom: 8px; }
  .page-sub { font-size: 14px; color: #666; margin-bottom: 30px; }
  .content-card { background: #fff; border-radius: 10px; padding: 40px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 24px; }
  .content-card h2 { font-size: 20px; margin-bottom: 14px; color: #1f3d2b; }
  .content-card p { font-size: 14px; color: #444; line-height: 1.7; margin-bottom: 12px; }
  .content-card p:last-child { margin-bottom: 0; }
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
    <a href="<?php echo url('public/categories.php'); ?>">Categories</a>
    <a href="<?php echo url('public/manage-bidding.php'); ?>">Manage Bidding</a>
    <a href="<?php echo url('public/manage-trading.php'); ?>">Manage Trading</a>
    <a href="<?php echo url('index.php?next=buyer/cart.php'); ?>" class="nav-right"><?php echo ui_icon('cart', 15); ?> Cart</a>
  </div>

  <div class="wrapper">
    <div class="breadcrumb">Home / About Us</div>
    <h1 class="page-title">About TechHub</h1>
    <p class="page-sub">Connecting tech buyers, sellers and traders in one open marketplace.</p>

    <div class="content-card">
      <h2>The Platform</h2>
      <p>TechHub connects tech buyers, sellers and traders in an open marketplace built to make discovering your next device simple.</p>
      <p>TechHub brings together individual sellers, established shops, and everyday buyers on a single, easy-to-use platform. Whether you are looking for the latest smartphone, a trusted repair service, or a place to sell your pre-loved devices, TechHub gives you the tools to browse, compare, bid, trade, and transact with confidence.</p>
      <p>Browse clear listings, compare condition and usage, and connect with buyers and sellers. TechHub brings shopping, bidding and trading into one shared marketplace.</p>
    </div>

    <div class="content-card">
      <h2 id="mission">Mission</h2>
      <p><strong>Democratising access to technology across every community.</strong></p>
      <p>We exist to remove the barriers that make buying and selling technology complicated, expensive, or risky. TechHub is designed so that anyone, regardless of location or budget, can discover genuine products, connect with reputable sellers, and complete transactions they feel good about.</p>
      <p>We champion fair pricing, honest listings, and a marketplace culture rooted in respect and responsibility.</p>
    </div>

    <div class="content-card">
      <h2 id="vision">Vision</h2>
      <p><strong>The most trusted tech marketplace for the next generation of buyers and sellers.</strong></p>
      <p>We are building toward a future where the TechHub community sets the standard for how technology changes hands: a world where trust is the default, opportunity is shared, and innovation reaches people who need it most.</p>
      <p>Every feature we build, every policy we write, and every partnership we form moves us closer to a marketplace that people are genuinely proud to be part of.</p>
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