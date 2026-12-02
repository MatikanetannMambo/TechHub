<?php require_once __DIR__ . '/../includes/config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>TechHub - Forgot Password</title>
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
  .page-head { padding: 30px 40px 10px; max-width: 1200px; margin: 0 auto; }
  .breadcrumb { font-size: 12px; color: #999; margin-bottom: 14px; }
  .page-head h1 { font-size: 40px; margin-bottom: 8px; }
  .page-head .subtext { font-size: 14px; color: #666; }
  .container { display: flex; gap: 40px; padding: 30px 40px 40px; max-width: 1200px; margin: 0 auto; }
  .reset-card { background: #fff; border-radius: 8px; padding: 32px; width: 420px; flex-shrink: 0; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
  .reset-card h2 { font-size: 22px; margin-bottom: 8px; }
  .reset-card .subtext { font-size: 13px; color: #666; margin-bottom: 24px; line-height: 1.5; }
  .reset-card label { display: block; font-size: 13px; font-weight: bold; margin-bottom: 6px; }
  .reset-card input { width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; margin-bottom: 16px; background: #f7f7f7; }
  .btn-send { width: 100%; background-color: #2e8b57; color: #fff; border: none; padding: 12px; border-radius: 4px; font-size: 15px; font-weight: bold; cursor: pointer; margin-bottom: 20px; }
  .back-login { font-size: 13px; color: #2e8b57; text-decoration: none; display: inline-block; }
  .after-card { background: #fff; border-radius: 8px; padding: 32px; flex: 1; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
  .after-card h2 { font-size: 22px; margin-bottom: 20px; }
  .info-box { background: #e6f2ec; border: 1px solid #b8dcc8; border-radius: 6px; padding: 16px; display: flex; align-items: flex-start; gap: 12px; margin-bottom: 14px; }
  .info-icon { font-size: 18px; color: #2e8b57; line-height: 1; }
  .info-box strong { display: block; font-size: 13px; color: #2e8b57; margin-bottom: 4px; }
  .info-box p { font-size: 12px; color: #2e8b57; line-height: 1.5; }
  .warning-box { background: #fdf6e3; border: 1px solid #f0d98a; border-radius: 6px; padding: 14px 16px; display: flex; align-items: flex-start; gap: 12px; margin-bottom: 24px; }
  .warning-icon { font-size: 16px; color: #c9a227; line-height: 1; }
  .warning-box p { font-size: 12px; color: #8a6d1f; line-height: 1.5; }
  .btn-continue { background: transparent; border: 1px solid #2e8b57; color: #2e8b57; padding: 12px 22px; border-radius: 4px; font-size: 14px; font-weight: bold; cursor: pointer; text-decoration: none; display: inline-block; }
  .footer { background-color: #1f3d2b; color: #fff; padding: 40px; display: flex; gap: 60px; justify-content: space-between; margin-top: 40px; }
  .footer-col h4 { font-size: 14px; margin-bottom: 14px; }
  .footer-col a, .footer-col p { display: block; color: #cfd8d2; font-size: 13px; text-decoration: none; margin-bottom: 8px; }
  .btn-learn { background-color: #f0a500; color: #1f3d2b; border: none; padding: 10px 18px; border-radius: 4px; font-size: 13px; font-weight: bold; cursor: pointer; }
</style>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/site-typography.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body>

  <div class="header">
    <div class="logo">TECH<span class="light">HUB</span></div>
    <div class="header-center">
      <div class="search-bar"><span>🔍</span><input type="text" placeholder="Search products, categories or shops"></div>
    </div>
    <a href="<?php echo url('index.php'); ?>" class="btn-signin">Sign in / Register</a>
  </div>

  <div class="nav">
    <a href="<?php echo url('public/home.php'); ?>">Home</a>
    <a href="<?php echo url('public/shops.php'); ?>">Shops</a>
    <a href="<?php echo url('public/categories.php'); ?>">Categories</a>
    <a href="<?php echo url('public/manage-bidding.php'); ?>">Manage Bidding</a>
    <a href="<?php echo url('public/manage-trading.php'); ?>">Manage Trading</a>
    <a href="<?php echo url('index.php?next=buyer/cart.php'); ?>" class="nav-right">Cart 🛒</a>
  </div>

  <div class="page-head">
    <div class="breadcrumb">Home / Profile log in / Forgot password</div>
    <h1>Forgot Password</h1>
    <p class="subtext">Recover access to your TechHub account.</p>
  </div>

  <div class="container">
    <div class="reset-card">
      <h2>Reset Your Password</h2>
      <p class="subtext">Enter the email address associated with your TechHub account and we'll send you instructions to reset your password.</p>
      <label>Email address</label>
      <input type="text" placeholder="Enter your email address">
      <button class="btn-send">Send Reset Link</button>
      <a href="<?php echo url('index.php'); ?>" class="back-login">← Back to log in</a>
    </div>

    <div class="after-card">
      <h2>After Requesting a Reset</h2>
      <div class="info-box">
        <span class="info-icon">📧</span>
        <div><strong>Check your inbox</strong><p>If an account exists for this email, a reset link will be sent. Check your inbox and follow the instructions to set a new password.</p></div>
      </div>
      <div class="warning-box">
        <span class="warning-icon">⚠️</span>
        <p>For your privacy, we don't confirm whether an account exists for a given email.</p>
      </div>
      <a href="<?php echo url('index.php'); ?>" class="btn-continue">Continue Browsing</a>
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