<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/auction-service.php';
$currentUser = require_role('seller');
$sellerAuctions = get_seller_auctions((int) $currentUser['id']);
$bidNotice = get_flash('seller_bid_notice') ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Seller Bidding</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }
  body { background-color: #f5f3ef; color: #222; display: flex; min-height: 100vh; }
  .sidebar { width: 220px; background-color: #fff; border-right: 1px solid #e5e5e5; display: flex; flex-direction: column; flex-shrink: 0; }
  .sidebar .logo { padding: 24px; font-size: 22px; font-weight: bold; color: #1f3d2b; border-bottom: 1px solid #eee; }
  .sidebar .logo span { font-weight: normal; opacity: 0.6; }
  .sidebar-nav { padding: 20px 0; }
  .sidebar-nav a { display: block; padding: 12px 24px; font-size: 14px; color: #555; text-decoration: none; border-left: 3px solid transparent; }
  .sidebar-nav a:hover { background-color: #f9f9f9; color: #2e8b57; }
  .sidebar-nav a.active { background-color: #e6f2ec; color: #2e8b57; font-weight: bold; border-left-color: #2e8b57; }
  .main-content { flex: 1; display: flex; flex-direction: column; }
  .topbar { background-color: #fff; padding: 16px 40px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e5e5e5; }
  .topbar .home-link { font-size: 14px; color: #555; text-decoration: none; font-weight: bold; }
  .topbar .logout { font-size: 13px; color: #f0a500; text-decoration: none; font-weight: bold; }
  .content-area { padding: 40px; flex: 1; }
  .page-title { font-size: 32px; margin-bottom: 8px; }
  .page-sub { font-size: 14px; color: #666; margin-bottom: 24px; }
  .tabs { display: flex; gap: 8px; margin-bottom: 24px; }
  .tab { padding: 8px 18px; font-size: 13px; border-radius: 4px; background: #fff; border: 1px solid #e0e0e0; color: #333; cursor: pointer; text-decoration: none; }
  .tab.active { background: #1f3d2b; color: #fff; border-color: #1f3d2b; }
  .table-card { background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
  table { width: 100%; border-collapse: collapse; font-size: 13px; }
  thead { background: #1f3d2b; color: #fff; }
  thead th { text-align: left; padding: 14px 16px; font-size: 12px; font-weight: bold; }
  tbody td { padding: 14px 16px; border-bottom: 1px solid #eee; color: #333; }
  tbody tr:last-child td { border-bottom: none; }
  .badge-active { background: #e6f2ec; color: #2e8b57; padding: 4px 10px; border-radius: 10px; font-size: 11px; }
  .badge-won { background: #e6f2ec; color: #2e8b57; padding: 4px 10px; border-radius: 10px; font-size: 11px; }
  .table-link { color: #2e8b57; text-decoration: none; font-size: 12px; font-weight: bold; }
</style>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/seller-layout.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body>
  <div class="sidebar">
    <div class="logo">TECH<span>HUB</span></div>
    <div class="sidebar-nav">
      <a href="<?php echo url('seller/dashboard.php'); ?>">Dashboard</a>
      <a href="<?php echo url('seller/products.php'); ?>">Product listing</a>
      <a href="<?php echo url('seller/product-details.php'); ?>">Product details</a>
      <a href="<?php echo url('seller/orders.php'); ?>">Orders</a>
      <a href="<?php echo url('seller/bidding.php'); ?>" class="active">Bidding</a>
      <a href="<?php echo url('seller/trading.php'); ?>">Trading</a>
      <a href="<?php echo url('seller/inventory.php'); ?>">Inventory</a>
      <a href="<?php echo url('seller/account.php'); ?>">Account</a>
    </div>
  </div>

  <div class="main-content">
    <div class="topbar">
      <a href="<?php echo url('seller/dashboard.php'); ?>" class="home-link">Dashboard</a>
      <form method="post" action="<?php echo htmlspecialchars(url('auth/logout.php'), ENT_QUOTES, 'UTF-8'); ?>" style="display:inline;margin:0;"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>"><button type="submit" class="logout" style="background:transparent;border:0;padding:0;cursor:pointer;font-family:inherit;">Log out</button></form>
    </div>

    <div class="content-area">
      <h1 class="page-title">Bidding</h1>
      <p class="page-sub">Manage your custom bidding events.</p>

      <div class="tabs">
        <a href="<?php echo url('seller/create-bidding.php'); ?>" class="tab">Create Bidding</a>
        <a href="<?php echo url('seller/bidding.php'); ?>" class="tab active">List Bids</a>
        <a href="<?php echo url('seller/manage-bids.php'); ?>" class="tab">Manage Bids</a>
        <a href="<?php echo url('seller/winning-bids.php'); ?>" class="tab">Winning Bids</a>
      </div>

      <?php if ($bidNotice !== ''): ?><div style="background:#e6f2ec;color:#2e8b57;border:1px solid #b8dcc8;padding:12px 14px;border-radius:6px;margin-bottom:18px;font-size:13px;" role="status"><?php echo e($bidNotice); ?></div><?php endif; ?>
      <div class="table-card">
        <table>
          <thead><tr><th>Product</th><th>Starting Bid</th><th>Highest Bid</th><th>Ends</th><th>Status</th><th>Action</th></tr></thead>
          <tbody>
            <?php if (!$sellerAuctions): ?>
              <tr><td colspan="6">You have not created any auctions yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($sellerAuctions as $auction): ?>
              <?php $statusClass = $auction['status'] === 'ended' ? 'badge-won' : 'badge-active'; ?>
              <tr>
                <td><?php echo htmlspecialchars($auction['product_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td>₱<?php echo number_format((float) $auction['starting_bid']); ?></td>
                <td>₱<?php echo number_format((float) $auction['current_bid']); ?></td>
                <td><?php echo htmlspecialchars(date('M d, Y g:i A', strtotime((string) $auction['ends_at'])), ENT_QUOTES, 'UTF-8'); ?></td>
                <td><span class="<?php echo $statusClass; ?>"><?php echo htmlspecialchars(ucfirst((string) $auction['status']), ENT_QUOTES, 'UTF-8'); ?></span></td>
                <td><a href="<?php echo url('seller/manage-bids.php?id=' . (int) $auction['id']); ?>" class="table-link">Manage →</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php include '../includes/seller-footer.php'; ?>
  </div>
</body>
</html>