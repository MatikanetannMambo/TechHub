<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/services/auction-service.php';
$availableBids = get_active_auctions();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Manage Bidding</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }
  body { background: #f5f3ef; color: #222; }
  .header { background: #1f3d2b; display: flex; align-items: center; padding: 14px 40px; gap: 20px; }
  .logo { color: #fff; font-size: 22px; font-weight: bold; letter-spacing: 1px; white-space: nowrap; }
  .logo span { font-weight: normal; opacity: .85; }
  .header-center { flex: 1; display: flex; justify-content: center; }
  .search { width: 100%; max-width: 620px; display: flex; gap: 8px; align-items: center; padding: 8px 12px; background: #fff; border-radius: 4px; }
  .search input { width: 100%; border: 0; outline: 0; font-size: 14px; }
  .sign-in { padding: 9px 16px; background: #2e8b57; color: #fff; border-radius: 4px; text-decoration: none; font-size: 13px; white-space: nowrap; }
  .nav { display: flex; align-items: center; gap: 26px; padding: 14px 40px; background: #fff; border-bottom: 1px solid #e5e5e5; font-size: 14px; }
  .nav a { color: #333; text-decoration: none; }
  .nav a.active { color: #2e8b57; font-weight: bold; }
  .nav-right { margin-left: auto; }
  .wrapper { max-width: 1120px; margin: 0 auto; padding: 36px 40px 48px; }
  .breadcrumb { color: #999; font-size: 12px; margin-bottom: 10px; }
  h1 { font-size: 32px; margin-bottom: 7px; }
  .subtitle { color: #666; font-size: 14px; margin-bottom: 22px; }
  .notice { padding: 12px 15px; margin-bottom: 20px; border-radius: 5px; border: 1px solid #b8dcc8; background: #e6f2ec; color: #2e8b57; font-size: 12px; line-height: 1.5; }
  .tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 20px; }
  .tab { padding: 9px 15px; border: 1px solid #e0e0e0; border-radius: 4px; background: #fff; color: #333; font-size: 12px; text-decoration: none; }
  .tab.active { background: #1f3d2b; border-color: #1f3d2b; color: #fff; }
  .section-title { font-size: 17px; margin-bottom: 12px; }
  .auction-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
  .auction-card { padding: 18px; background: #fff; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,.05); display: grid; grid-template-columns: 60px 1fr; gap: 14px; align-items: center; }
  .product-icon { width: 60px; height: 60px; border-radius: 7px; background: #eee; display: grid; place-items: center; font-size: 32px; overflow: hidden; }
  .product-icon img { width: 100%; height: 100%; object-fit: contain; }
  .product-info h2 { font-size: 15px; margin-bottom: 5px; }
  .product-info p { color: #666; font-size: 12px; line-height: 1.5; }
  .bid-current { color: #2e8b57 !important; font-weight: bold; font-size: 15px !important; margin: 5px 0; }
  .badge { display: inline-block; margin-top: 6px; padding: 4px 10px; background: #e6f2ec; color: #2e8b57; border-radius: 10px; font-size: 10px; }
  .actions { grid-column: 1 / -1; display: flex; flex-wrap: wrap; gap: 9px; border-top: 1px solid #eee; padding-top: 12px; }
  .btn { display: inline-block; padding: 9px 13px; border-radius: 4px; background: #1f3d2b; color: #fff; text-decoration: none; font-size: 12px; font-weight: bold; }
  .btn-outline { background: #fff; color: #2e8b57; border: 1px solid #2e8b57; }
  .empty { padding: 20px; background: #fff; border-radius: 8px; color: #666; font-size: 13px; }
  .footer { display: flex; justify-content: space-between; gap: 32px; padding: 36px 40px; background: #1f3d2b; color: #fff; }
  .footer h3 { font-size: 13px; margin-bottom: 12px; }
  .footer a { display: block; margin-bottom: 7px; color: #cfd8d2; text-decoration: none; font-size: 12px; }
  @media (max-width: 720px) { .header, .nav { padding-left: 18px; padding-right: 18px; } .nav { flex-wrap: wrap; gap: 14px; } .wrapper { padding: 28px 18px; } .auction-grid { grid-template-columns: 1fr; } .footer { flex-wrap: wrap; padding: 28px 18px; } }
</style>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/site-typography.css'), ENT_QUOTES, 'UTF-8'); ?>">
<script src="<?php echo htmlspecialchars(url('includes/interaction.js'), ENT_QUOTES, 'UTF-8'); ?>" defer></script>
</head>
<body>
  <header class="header">
    <div class="logo">TECH<span>HUB</span></div>
    <div class="header-center"><div class="search"><span><?php echo ui_icon('search', 16); ?></span><input type="search" placeholder="Search products, categories or shops"></div></div>
    <a class="sign-in" href="<?php echo url('index.php'); ?>">Sign in / Register</a>
  </header>
  <nav class="nav">
    <a href="<?php echo url('public/home.php'); ?>">Home</a>
    <a href="<?php echo url('public/shops.php'); ?>">Shops</a>
    <a href="<?php echo url('public/categories.php'); ?>">Categories</a>
    <a class="active" href="<?php echo url('public/manage-bidding.php'); ?>">Manage Bidding</a>
    <a href="<?php echo url('public/manage-trading.php'); ?>">Manage Trading</a>
    <a class="nav-right" href="<?php echo url('index.php?next=buyer/cart.php'); ?>"><?php echo ui_icon('cart', 15); ?> Cart</a>
  </nav>
  <main class="wrapper">
    <div class="breadcrumb">Home / Manage bidding</div>
    <h1>Manage Bidding</h1>
    <p class="subtitle">Browse current auctions and see how bidding works on TechHub.</p>
    <div class="notice">Example auction listings and amounts are shown. Bidding is not available yet. Sign in to access buyer tools.</div>
    <div class="tabs">
      <a class="tab" href="<?php echo url('index.php?next=buyer/manage-bidding.php'); ?>">View bids · Sign in</a>
      <a class="tab active" href="<?php echo url('public/manage-bidding.php'); ?>">Manage bidding</a>
      <a class="tab" href="<?php echo url('index.php?next=buyer/manage-bidding.php'); ?>">Bidding activities · Sign in</a>
    </div>
    <h2 class="section-title">Active bidding events</h2>
    <?php if ($availableBids): ?>
      <div class="auction-grid">
        <?php foreach ($availableBids as $auction): ?>
          <article class="auction-card">
            <div class="product-icon"><img src="<?php echo htmlspecialchars(url($auction['image_path'] ?: 'assets/techhub-logo.jpg'), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($auction['product_name'], ENT_QUOTES, 'UTF-8'); ?>"></div>
            <div class="product-info">
              <h2><?php echo htmlspecialchars($auction['product_name'], ENT_QUOTES, 'UTF-8'); ?></h2>
              <p><?php echo htmlspecialchars($auction['condition_label'], ENT_QUOTES, 'UTF-8'); ?></p>
              <p class="bid-current">Current bid: ₱<?php echo number_format((float) $auction['current_bid']); ?></p>
              <p><?php echo (int) $auction['bid_count']; ?> bids · Closes <?php echo htmlspecialchars(date('M d, Y g:i A', strtotime((string) $auction['ends_at'])), ENT_QUOTES, 'UTF-8'); ?></p>
              <span class="badge">Auction open</span>
            </div>
            <div class="actions">
              <a class="btn" href="<?php echo url('index.php?next=buyer/place-bid.php%3Fid%3D' . (int) $auction['id']); ?>">Sign in to place bid</a>
              <a class="btn btn-outline" href="<?php echo url('public/product-details.php?id=' . urlencode($auction['product_slug'])); ?>">View product</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty">There are no active bidding events at the moment.</div>
    <?php endif; ?>
    <h2 class="section-title" style="margin-top:24px;">Manage your bids</h2>
    <div class="empty">After signing in, buyers can view their placed bids, check auction status, and update a bid while its auction is active.</div>
    <a class="btn" style="margin-top:12px;" href="<?php echo url('index.php?next=buyer/manage-bidding.php'); ?>">Sign in to manage bids</a>
  </main>
  <footer class="footer">
    <div><h3>Privacy &amp; Legal</h3><a href="<?php echo url('public/privacy.php'); ?>">Privacy Policy</a><a href="<?php echo url('public/terms.php'); ?>">Terms of Service</a></div>
    <div><h3>Contact Us</h3><a href="<?php echo url('public/contact.php'); ?>">Contact Us</a><?php include __DIR__ . '/../includes/social-media-links.php'; ?></div>
    <div><h3>Reviews</h3><a href="<?php echo url('public/reviews.php'); ?>">View Reviews</a><a href="<?php echo url('public/submit-review.php'); ?>">Submit a Review</a></div>
    <div><h3>About TechHub</h3><a href="<?php echo url('public/about.php#mission'); ?>">Our Mission</a><a href="<?php echo url('public/about.php#vision'); ?>">Our Vision</a></div>
  </footer>
</body>
</html>
