<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
$currentUser = require_role('buyer');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Buyer Home</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }
  body { background: #f5f3ef; color: #222; }
  .header { background: #1f3d2b; display: flex; align-items: center; padding: 14px 40px; gap: 20px; }
  .logo { color: #fff; font-size: 22px; font-weight: bold; letter-spacing: 1px; white-space: nowrap; }
  .logo span { font-weight: normal; opacity: .85; }
  .header-center { flex: 1; display: flex; justify-content: center; }
  .search { width: 100%; max-width: 620px; display: flex; align-items: center; gap: 8px; background: #fff; border-radius: 4px; padding: 8px 12px; }
  .search input { width: 100%; border: 0; outline: 0; font-size: 14px; }
  .header-user { font-size: 13px; }
  .header-user a { color: #f0a500; text-decoration: none; }
  .nav { display: flex; align-items: center; gap: 24px; padding: 14px 40px; background: #fff; border-bottom: 1px solid #e5e5e5; font-size: 14px; flex-wrap: wrap; }
  .nav a { color: #333; text-decoration: none; }
  .nav a.active { color: #2e8b57; font-weight: bold; }
  .nav-right { margin-left: auto; }
  .wrapper { max-width: 1200px; margin: 0 auto; padding: 38px 40px 48px; }
  .eyebrow { color: #2e8b57; font-size: 12px; font-weight: bold; margin-bottom: 8px; }
  h1 { font-size: 34px; margin-bottom: 8px; }
  .subtitle { font-size: 14px; color: #666; margin-bottom: 26px; line-height: 1.6; }
  .welcome { background: #fff; border-radius: 10px; padding: 32px; box-shadow: 0 1px 3px rgba(0,0,0,.05); margin-bottom: 22px; }
  .welcome h2 { font-size: 21px; margin-bottom: 8px; }
  .welcome p { color: #555; font-size: 13px; line-height: 1.7; max-width: 760px; }
  .grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
  .card { min-height: 150px; display: flex; flex-direction: column; background: #fff; border-radius: 8px; padding: 22px; box-shadow: 0 1px 3px rgba(0,0,0,.05); text-decoration: none; color: #222; transition: transform .15s, box-shadow .15s; }
  .card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,.1); }
  .card-icon { font-size: 24px; margin-bottom: 12px; }
  .card h2 { font-size: 16px; margin-bottom: 6px; }
  .card p { color: #666; font-size: 12px; line-height: 1.5; }
  .card .arrow { margin-top: auto; padding-top: 12px; color: #2e8b57; font-size: 12px; font-weight: bold; }
  .footer { background: #1f3d2b; color: #fff; padding: 36px 40px; display: flex; justify-content: space-between; gap: 32px; }
  .footer h3 { font-size: 13px; margin-bottom: 12px; }
  .footer a { display: block; color: #cfd8d2; font-size: 12px; text-decoration: none; margin-bottom: 7px; }
  @media (max-width: 760px) { .header, .nav { padding-left: 18px; padding-right: 18px; } .nav { gap: 14px; } .wrapper { padding: 28px 18px; } .grid { grid-template-columns: 1fr; } .footer { flex-wrap: wrap; padding: 28px 18px; } }
</style>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/buyer-header.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body>
  <?php include '../includes/buyer-header.php'; ?>
  <main class="wrapper">
    <p class="eyebrow">BUYER MARKETPLACE</p>
    <h1>Welcome to TechHub</h1>
    <p class="subtitle">Browse products, manage orders, and keep track of your bidding and trade activity from your buyer home.</p>
    <section class="welcome">
      <h2>Your marketplace, all in one place</h2>
      <p>Explore gadget listings, compare product details, and use the buyer tools to follow your orders, bids, and trade offers. Choose a section below to continue.</p>
    </section>
    <div class="grid">
      <a class="card" href="<?php echo url('buyer/shops.php'); ?>"><span class="card-icon"><?php echo ui_icon('shop', 24); ?></span><h2>Browse products</h2><p>Explore listed gadgets and shops by category.</p><span class="arrow">Browse shops →</span></a>
      <a class="card" href="<?php echo url('buyer/shops.php'); ?>"><span class="card-icon"><?php echo ui_icon('search', 24); ?></span><h2>Browse &amp; shops</h2><p>Browse available products and filter by gadget category.</p><span class="arrow">Browse products →</span></a>
      <a class="card" href="<?php echo url('buyer/orders.php'); ?>"><span class="card-icon"><?php echo ui_icon('package', 24); ?></span><h2>My orders</h2><p>Review your order list and order statuses.</p><span class="arrow">View orders →</span></a>
      <a class="card" href="<?php echo url('buyer/manage-bidding.php'); ?>"><span class="card-icon"><?php echo ui_icon('tag', 24); ?></span><h2>Manage Bidding</h2><p>Review your bids, open auctions, and bidding activities.</p><span class="arrow">Open bidding →</span></a>
      <a class="card" href="<?php echo url('buyer/manage-trading.php'); ?>"><span class="card-icon"><?php echo ui_icon('repeat', 24); ?></span><h2>Manage Trading</h2><p>Review your trade offers and check their current status.</p><span class="arrow">Open trading →</span></a>
      <a class="card" href="<?php echo url('buyer/account.php'); ?>"><span class="card-icon"><?php echo ui_icon('user', 24); ?></span><h2>My account</h2><p>View your buyer profile and account activity.</p><span class="arrow">Open account →</span></a>
    </div>
  </main>
  <?php include '../includes/buyer-footer.php'; ?>
</body>
</html>
