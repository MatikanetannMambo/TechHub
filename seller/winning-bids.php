<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/auction-service.php';
$currentUser = require_role('seller');
$sellerAuctions = get_seller_auctions((int) $currentUser['id']);

$winningAuctions = array_values(array_filter($sellerAuctions, function ($auction) {
    return $auction['status'] === 'ended' && !empty($auction['winner_user_id']);
}));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Winning Bids</title>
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
  .content { max-width: 1100px; width: 100%; margin: 0 auto; padding: 36px 40px; flex: 1; }
  h1 { font-size: 30px; margin-bottom: 7px; }
  .sub { color: #666; font-size: 13px; margin-bottom: 20px; }
  .tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 18px; }
  .tab { background: #fff; color: #333; text-decoration: none; border: 1px solid #e0e0e0; border-radius: 4px; padding: 9px 14px; font-size: 12px; }
  .tab.active { background: #1f3d2b; border-color: #1f3d2b; color: #fff; }
  .notice { background: #e6f2ec; color: #2e8b57; border: 1px solid #b8dcc8; padding: 12px 14px; border-radius: 5px; margin-bottom: 16px; font-size: 12px; }
  .card { background: #fff; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,.05); overflow: hidden; }
  table { width: 100%; border-collapse: collapse; font-size: 12px; }
  thead { background: #1f3d2b; color: #fff; }
  th { padding: 13px; text-align: left; font-size: 11px; }
  td { padding: 13px; border-bottom: 1px solid #eee; }
  tbody tr:last-child td { border-bottom: 0; }
  .winner { color: #2e8b57; font-weight: bold; }
  .link { color: #2e8b57; text-decoration: none; font-size: 11px; }
  .empty { padding: 24px; color: #666; font-size: 13px; }
  @media (max-width: 800px) { body { display: block; } .sidebar { width: 100%; } .sidebar-nav { display: flex; flex-wrap: wrap; padding: 8px; } .sidebar-nav a { padding: 9px 12px; } .content { padding: 24px 18px; overflow-x: auto; } .topbar { padding: 14px 18px; } table { min-width: 650px; } }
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
      <h1>Winning Bids</h1>
      <p class="sub">Review closed auctions and their winning offers.</p>
      <div class="tabs">
        <a class="tab" href="<?php echo url('seller/create-bidding.php'); ?>">Create Bidding</a>
        <a class="tab" href="<?php echo url('seller/bidding.php'); ?>">List Bids</a>
        <a class="tab" href="<?php echo url('seller/manage-bids.php'); ?>">Manage Bids</a>
        <a class="tab active" href="<?php echo url('seller/winning-bids.php'); ?>">Winning Bids</a>
      </div>
      <div class="notice">Example closed-auction results are shown below. Order and payment processing are not available here yet.</div>
      <div class="card">
        <?php if ($winningAuctions): ?>
          <table>
            <thead><tr><th>Product</th><th>Starting bid</th><th>Winning bid</th><th>Winning bidder</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach ($winningAuctions as $auction): ?>
                <tr>
                  <td><?php echo htmlspecialchars($auction['product_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                  <td>₱<?php echo number_format((float) $auction['starting_bid']); ?></td>
                  <td class="winner">₱<?php echo number_format((float) $auction['winning_bid_amount']); ?></td>
                  <td><?php echo $auction['winner_name'] ? htmlspecialchars($auction['winner_name'], ENT_QUOTES, 'UTF-8') : 'None'; ?></td>
                  <td>Won</td>
                  <td><a class="link" href="<?php echo url('seller/manage-bids.php?id=' . (int) $auction['id']); ?>">View auction →</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php else: ?>
          <div class="empty">There are no completed auctions with winning bids yet.</div>
        <?php endif; ?>
      </div>
    </main>
    <?php include '../includes/seller-footer.php'; ?>
  </div>
</body>
</html>
