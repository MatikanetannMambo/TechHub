<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
$u = current_user();
if ($u && $u['role'] === 'buyer') {
    redirect('buyer/submit-review.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Submit a Review</title>
<style>
  * { box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }
  body { margin: 0; background: #f5f3ef; color: #222; }
  .header { display: flex; align-items: center; gap: 20px; padding: 14px 40px; background: #1f3d2b; }
  .logo { color: #fff; font-size: 22px; font-weight: bold; letter-spacing: 1px; white-space: nowrap; }
  .logo span { font-weight: normal; opacity: .85; }
  .header-center { display: flex; flex: 1; justify-content: center; }
  .search-bar { display: flex; align-items: center; gap: 8px; width: 100%; max-width: 620px; padding: 8px 12px; border-radius: 4px; background: #fff; }
  .search-bar input { width: 100%; border: 0; outline: 0; font-size: 14px; }
  .btn-signin { display: inline-block; padding: 8px 18px; border-radius: 4px; background: #2e8b57; color: #fff; font-size: 13px; text-decoration: none; white-space: nowrap; }
  .nav { display: flex; align-items: center; gap: 28px; padding: 14px 40px; border-bottom: 1px solid #e5e5e5; background: #fff; font-size: 14px; }
  .nav a { color: #333; text-decoration: none; }
  .nav-right { margin-left: auto; }
  .review-page { max-width: 900px; min-height: 330px; margin: 0 auto; padding: 40px; }
  .breadcrumb { margin-bottom: 10px; color: #999; font-size: 12px; }
  h1 { margin: 0 0 10px; font-size: 32px; }
  .notice { margin: 22px 0; padding: 16px; border: 1px solid #b8dcc8; border-radius: 6px; background: #e6f2ec; color: #245b3d; font-size: 14px; line-height: 1.6; }
  .back-link { display: inline-block; padding: 10px 16px; border-radius: 4px; background: #1f3d2b; color: #fff; font-size: 13px; font-weight: bold; text-decoration: none; }
  .footer { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 32px; margin-top: 40px; padding: 36px 40px; background: #1f3d2b; color: #fff; }
  .footer-col h4 { margin-bottom: 14px; font-size: 14px; }
  .footer-col > a, .social-media-links a { display: block; margin-bottom: 8px; color: #cfd8d2; font-size: 13px; text-decoration: none; }
  .footer-col a:hover { color: #fff; text-decoration: underline; }
  @media (max-width: 760px) { .header { flex-wrap: wrap; padding: 14px 18px; } .header-center { flex-basis: 100%; order: 3; } .nav { flex-wrap: wrap; gap: 16px; padding: 14px 18px; } .review-page { padding: 28px 18px; } .footer { padding: 28px 18px; } }
</style>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/site-typography.css'), ENT_QUOTES, 'UTF-8'); ?>">
<script src="<?php echo htmlspecialchars(url('includes/interaction.js'), ENT_QUOTES, 'UTF-8'); ?>" defer></script>
</head>
<body>
  <header class="header">
    <div class="logo">TECH<span>HUB</span></div>
    <div class="header-center"><div class="search-bar"><span><?php echo ui_icon('search', 16); ?></span><input type="text" placeholder="Search products, categories or shops" aria-label="Search products, categories or shops"></div></div>
    <a href="<?php echo url('index.php'); ?>" class="btn-signin">Sign in / Register</a>
  </header>
  <nav class="nav" aria-label="Public navigation">
    <a href="<?php echo url('public/home.php'); ?>">Home</a>
    <a href="<?php echo url('public/shops.php'); ?>">Shops</a>
    <a href="<?php echo url('public/categories.php'); ?>">Categories</a>
    <a href="<?php echo url('public/manage-bidding.php'); ?>">Manage Bidding</a>
    <a href="<?php echo url('public/manage-trading.php'); ?>">Manage Trading</a>
    <a href="<?php echo url('index.php?next=buyer/cart.php'); ?>" class="nav-right"><?php echo ui_icon('cart', 15); ?> Cart</a>
  </nav>
  <main class="review-page">
    <p class="breadcrumb">Home / Reviews / Submit a Review</p>
    <h1>Submit a Review</h1>
    <p class="notice" role="status">Please sign in as a buyer with a delivered order to submit a review.</p>
    <a class="back-link" href="<?php echo url('index.php'); ?>">Sign in</a>
    <a class="back-link" style="margin-left:8px;background:#fff;color:#2e8b57;border:1px solid #2e8b57;" href="<?php echo url('public/reviews.php'); ?>">Back to Reviews</a>
  </main>
  <footer class="footer">
    <div class="footer-col"><h4>Privacy &amp; Legal</h4><a href="<?php echo url('public/privacy.php'); ?>">Privacy Policy</a><a href="<?php echo url('public/terms.php'); ?>">Terms of Service</a><a href="<?php echo url('public/home.php'); ?>">Home</a></div>
    <div class="footer-col"><h4>Contact Us</h4><a href="<?php echo url('public/contact.php'); ?>">Contact Us</a><a href="mailto:hello@techhub.com">hello@techhub.com</a><?php include __DIR__ . '/../includes/social-media-links.php'; ?></div>
    <div class="footer-col"><h4>Reviews</h4><a href="<?php echo url('public/reviews.php'); ?>">View Reviews</a><a href="<?php echo url('public/submit-review.php'); ?>">Submit a Review</a></div>
    <div class="footer-col"><h4>About TechHub</h4><a href="<?php echo url('public/about.php#mission'); ?>">Our Mission</a><a href="<?php echo url('public/about.php#vision'); ?>">Our Vision</a><a href="<?php echo url('public/about.php'); ?>">Learn More</a></div>
  </footer>
</body>
</html>
