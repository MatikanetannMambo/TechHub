<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/product-service.php';
require_once __DIR__ . '/../includes/services/auction-service.php';
$currentUser = require_role('seller');
$sellerId = (int) $currentUser['id'];
$products = get_seller_products($sellerId, 'active');

$productId = $_POST['product_id'] ?? '';
$startingBid = $_POST['starting_bid'] ?? '';
$duration = $_POST['duration'] ?? '';
$error = '';
$created = false;
$durations = ['1 day', '3 days', '5 days', '7 days'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $startingBidValue = filter_var($startingBid, FILTER_VALIDATE_INT);
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please refresh and try again.';
    } elseif ($startingBidValue === false || $startingBidValue < 100) {
        $error = 'Enter a starting bid of at least ₱100.';
    } else {
        $res = create_auction($sellerId, (string) $productId, (float) $startingBidValue, (string) $duration);
        if ($res['ok']) {
            set_flash('seller_bid_notice', 'Auction created and queued for admin activation.');
            redirect('seller/bidding.php');
        }
        $error = $res['error'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Create Bidding</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }
  body { background: #f5f3ef; color: #222; display: flex; min-height: 100vh; }
  .sidebar { width: 220px; background: #fff; border-right: 1px solid #e5e5e5; flex-shrink: 0; }
  .logo { padding: 24px; font-size: 22px; font-weight: bold; color: #1f3d2b; border-bottom: 1px solid #eee; }
  .logo span { font-weight: normal; opacity: .6; }
  .sidebar-nav { padding: 20px 0; }
  .sidebar-nav a { display: block; padding: 12px 24px; font-size: 14px; color: #555; text-decoration: none; border-left: 3px solid transparent; }
  .sidebar-nav a.active { background: #e6f2ec; color: #2e8b57; font-weight: bold; border-left-color: #2e8b57; }
  .main { flex: 1; min-width: 0; display: flex; flex-direction: column; }
  .topbar { background: #fff; padding: 16px 40px; display: flex; justify-content: space-between; border-bottom: 1px solid #e5e5e5; }
  .topbar a { text-decoration: none; font-size: 13px; }
  .home-link { color: #555; font-weight: bold; }
  .logout { color: #f0a500; font-weight: bold; }
  .content { width: 100%; max-width: 950px; margin: 0 auto; padding: 40px; flex: 1; }
  h1 { font-size: 30px; margin-bottom: 7px; }
  .sub { color: #666; font-size: 13px; margin-bottom: 20px; }
  .tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 20px; }
  .tab { background: #fff; color: #333; text-decoration: none; border: 1px solid #e0e0e0; border-radius: 4px; padding: 9px 14px; font-size: 12px; }
  .tab.active { background: #1f3d2b; border-color: #1f3d2b; color: #fff; }
  .card { background: #fff; border-radius: 8px; padding: 26px; box-shadow: 0 1px 3px rgba(0,0,0,.05); }
  .notice { padding: 12px 14px; border-radius: 5px; margin-bottom: 18px; font-size: 12px; line-height: 1.5; }
  .info { background: #e6f2ec; color: #2e8b57; border: 1px solid #b8dcc8; }
  .error { background: #fbeaea; color: #c9302c; border: 1px solid #f5c6cb; }
  .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
  .field { margin-bottom: 18px; }
  label { display: block; font-size: 12px; font-weight: bold; margin-bottom: 7px; }
  select, input { width: 100%; border: 1px solid #ddd; border-radius: 4px; background: #f7f7f7; padding: 11px 12px; font-size: 13px; }
  .help { color: #777; font-size: 11px; line-height: 1.5; margin: 7px 0 16px; }
  .btn { display: inline-block; background: #1f3d2b; color: #fff; border: 0; border-radius: 4px; padding: 11px 18px; font-size: 12px; font-weight: bold; text-decoration: none; cursor: pointer; }
  .outline { display: inline-block; border: 1px solid #2e8b57; color: #2e8b57; border-radius: 4px; padding: 10px 18px; font-size: 12px; text-decoration: none; margin-left: 8px; }
  @media (max-width: 720px) { body { display: block; } .sidebar { width: 100%; } .sidebar-nav { display: flex; flex-wrap: wrap; padding: 8px; } .sidebar-nav a { padding: 9px 12px; } .content { padding: 24px 18px; } .topbar { padding: 14px 18px; } .grid { grid-template-columns: 1fr; gap: 0; } }
</style>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/seller-layout.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body>
  <aside class="sidebar">
    <div class="logo">TECH<span>HUB</span></div>
    <nav class="sidebar-nav">
      <a href="<?php echo url('seller/dashboard.php'); ?>">Dashboard</a><a href="<?php echo url('seller/products.php'); ?>">Product listing</a>
      <a href="<?php echo url('seller/product-details.php'); ?>">Product details</a><a href="<?php echo url('seller/orders.php'); ?>">Orders</a>
      <a href="<?php echo url('seller/bidding.php'); ?>" class="active">Bidding</a><a href="<?php echo url('seller/trading.php'); ?>">Trading</a>
      <a href="<?php echo url('seller/inventory.php'); ?>">Inventory</a><a href="<?php echo url('seller/account.php'); ?>">Account</a>
    </nav>
  </aside>
  <div class="main">
    <header class="topbar"><a class="home-link" href="<?php echo url('seller/dashboard.php'); ?>">Dashboard</a><form method="post" action="<?php echo htmlspecialchars(url('auth/logout.php'), ENT_QUOTES, 'UTF-8'); ?>" style="display:inline;margin:0;"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>"><button type="submit" class="logout" style="background:transparent;border:0;padding:0;cursor:pointer;font-family:inherit;">Log out</button></form></header>
    <main class="content">
      <h1>Create Bidding</h1>
      <p class="sub">Set up an auction for an item in your inventory.</p>
      <div class="tabs">
        <a class="tab active" href="<?php echo url('seller/create-bidding.php'); ?>">Create Bidding</a>
        <a class="tab" href="<?php echo url('seller/bidding.php'); ?>">List Bids</a>
        <a class="tab" href="<?php echo url('seller/manage-bids.php'); ?>">Manage Bids</a>
        <a class="tab" href="<?php echo url('seller/winning-bids.php'); ?>">Winning Bids</a>
      </div>
      <div class="card">
        <?php if ($created): ?>
          <div class="notice info">Auction creation is not available yet. No auction was created.</div>
          <a class="btn" href="<?php echo url('seller/bidding.php'); ?>">View bidding events</a>
          <a class="outline" href="<?php echo url('seller/create-bidding.php'); ?>">Create another</a>
        <?php else: ?>
          <?php if ($error): ?><div class="notice error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
          <div class="notice info">Auction creation is not available yet. Submitted details will not be saved.</div>
          <form method="post" action="<?php echo htmlspecialchars(url('seller/create-bidding.php'), ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <div class="grid">
              <div class="field">
                <label for="product_id">Product</label>
                <select name="product_id" id="product_id" required>
                  <option value="">Select an active product</option>
                  <?php foreach ($products as $id => $p): ?>
                    <option value="<?php echo htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $productId === $id ? 'selected' : ''; ?>><?php echo htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="field">
                <label for="starting_bid">Starting bid (₱)</label>
                <input id="starting_bid" name="starting_bid" type="number" min="100" step="100" value="<?php echo htmlspecialchars((string) $startingBid, ENT_QUOTES, 'UTF-8'); ?>" required>
              </div>
            </div>
            <div class="field">
              <label for="duration">Auction duration</label>
              <select id="duration" name="duration" required>
                <option value="">Choose a duration</option>
                <?php foreach ($durations as $option): ?>
                  <option value="<?php echo htmlspecialchars($option, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $duration === $option ? 'selected' : ''; ?>><?php echo htmlspecialchars($option, ENT_QUOTES, 'UTF-8'); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <p class="help">Backend integration can later persist this product, starting amount, and end time as an auction record.</p>
            <button class="btn" type="submit">Create auction</button>
            <a class="outline" href="<?php echo url('seller/bidding.php'); ?>">Cancel</a>
          </form>
        <?php endif; ?>
      </div>
    </main>
    <?php include '../includes/seller-footer.php'; ?>
  </div>
</body>
</html>
