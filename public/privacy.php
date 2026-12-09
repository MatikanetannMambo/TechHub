<?php require_once __DIR__ . '/../includes/config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>TechHub - Privacy Policy</title>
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
  .content-card { background: #fff; border-radius: 10px; padding: 40px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
  .content-card h2 { font-size: 18px; margin-top: 28px; margin-bottom: 12px; color: #1f3d2b; }
  .content-card h2:first-child { margin-top: 0; }
  .content-card p { font-size: 14px; color: #444; line-height: 1.7; margin-bottom: 12px; }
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
    <div class="breadcrumb">Home / Privacy Policy</div>
    <h1 class="page-title">Privacy Policy</h1>
    <p class="page-sub">How TechHub handles and protects your information.</p>

    <div class="content-card">
      <h2>1. Information We Collect</h2>
      <p><strong>Personal Identification Information</strong></p>
      <p>We may collect personal information such as your name, email address, mailing address, phone number, and payment details when you register on TechHub, place a listing, complete a trade, or interact with our platform. This information is collected only when you voluntarily provide it.</p>
      <p><strong>Non-Personal Identification Information</strong></p>
      <p>We may collect non-personal information about users whenever they interact with our site. This may include browser type, device type, operating system, Internet Service Provider, and other technical details about how you access and use TechHub.</p>

      <h2>2. How We Use Your Information</h2>
      <p>TechHub collects and uses your personal information to personalize your experience, improve our platform, process transactions, send periodic emails regarding your activity, administer contracts or promotions, and respond to customer service requests.</p>
      <p>We do not sell, trade, or rent your personal information to third parties for their marketing purposes without your consent.</p>

      <h2>3. How We Protect Your Information</h2>
      <p>We implement appropriate data collection, storage, and processing practices and security measures to protect against unauthorized access, alteration, disclosure, or destruction of your personal information, username, password, and data stored on our platform. Sensitive data is transmitted via SSL-secured channels.</p>

      <h2>4. Cookies and Tracking Technologies</h2>
      <p>TechHub uses cookies to enhance user experience. Cookies are placed on your device to remember your preferences and track usage patterns. You may choose to set your browser to refuse cookies, however, some features of our platform may not function correctly without them.</p>
      <p>We also use analytics tools to understand aggregate user behavior.</p>

      <h2>5. Your Rights and Choices</h2>
      <p>You have the right to access, correct, or request deletion of your personal data at any time by contacting us at <strong>privacy@techhub.example</strong>. You may also opt out of marketing communications through the unsubscribe link in any email.</p>
      <p>Residents in applicable jurisdictions may exercise additional rights under local data protection laws.</p>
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