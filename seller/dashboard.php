<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/order-service.php';
$currentUser = require_role('seller');
$sellerProfile = get_seller_profile((int) $currentUser['id']);
$shopName = $sellerProfile['shop_name'] ?? $currentUser['full_name'];
$sellerOrders = array_slice(get_seller_orders((int) $currentUser['id']), 0, 5);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Seller Dashboard</title>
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
  .page-sub { font-size: 14px; color: #666; margin-bottom: 30px; }
  .dash-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 40px; }
  .dash-card { background: #fff; border-radius: 8px; padding: 24px; display: flex; justify-content: space-between; align-items: center; text-decoration: none; color: #222; box-shadow: 0 1px 3px rgba(0,0,0,0.05); transition: 0.2s; }
  .dash-card:hover { transform: translateY(-2px); box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
  .dash-card strong { font-size: 15px; }
  .dash-card span.arrow { color: #2e8b57; font-size: 18px; }
  .section-title { font-size: 18px; margin-bottom: 16px; font-weight: bold; }
  .table-card { background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
  table { width: 100%; border-collapse: collapse; font-size: 13px; }
  thead { background: #1f3d2b; color: #fff; }
  thead th { text-align: left; padding: 14px 16px; font-size: 12px; font-weight: bold; }
  tbody td { padding: 14px 16px; border-bottom: 1px solid #eee; color: #333; }
  tbody tr:last-child td { border-bottom: none; }
  .badge-pending { background: #fdf3dc; color: #b8860b; padding: 4px 10px; border-radius: 10px; font-size: 11px; }
  .badge-completed { background: #e6f2ec; color: #2e8b57; padding: 4px 10px; border-radius: 10px; font-size: 11px; }
  .table-link { color: #2e8b57; text-decoration: none; font-size: 12px; font-weight: bold; }
</style>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/seller-layout.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body>
  <div class="sidebar">
    <div class="logo">TECH<span>HUB</span></div>
    <div class="sidebar-nav">
      <a href="<?php echo url('seller/dashboard.php'); ?>" class="active">Dashboard</a>
      <a href="<?php echo url('seller/products.php'); ?>">Product listing</a>
      <a href="<?php echo url('seller/product-details.php'); ?>">Product details</a>
      <a href="<?php echo url('seller/orders.php'); ?>">Orders</a>
      <a href="<?php echo url('seller/bidding.php'); ?>">Bidding</a>
      <a href="<?php echo url('seller/trading.php'); ?>">Trading</a>
      <a href="<?php echo url('seller/inventory.php'); ?>">Inventory</a>
      <a href="<?php echo url('seller/account.php'); ?>">Account</a>
    </div>
  </div>

  <div class="main-content">
    <div class="topbar">
      <a href="<?php echo url('seller/dashboard.php'); ?>" class="home-link">Dashboard</a>
      <div style="display:flex;align-items:center;gap:14px;">
        <a href="<?php echo url('index.php?switch=1'); ?>" class="home-link" style="font-size:13px;">Switch account</a>
        <form method="post" action="<?php echo htmlspecialchars(url('auth/logout.php'), ENT_QUOTES, 'UTF-8'); ?>" style="display:inline;margin:0;"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>"><button type="submit" class="logout" style="background:transparent;border:0;padding:0;cursor:pointer;font-family:inherit;">Log out</button></form>
      </div>
    </div>
    <div class="content-area">
      <h1 class="page-title">Seller dashboard</h1>
      <p class="page-sub">Signed in as <strong><?php echo e($shopName); ?></strong> (<?php echo e($currentUser['email']); ?>)</p>

      <div class="dash-grid">
        <a href="<?php echo url('seller/products.php'); ?>" class="dash-card"><strong>Product listing</strong><span class="arrow">→</span></a>
        <a href="<?php echo url('seller/product-details.php'); ?>" class="dash-card"><strong>Product details</strong><span class="arrow">→</span></a>
        <a href="<?php echo url('seller/orders.php'); ?>" class="dash-card"><strong>Orders</strong><span class="arrow">→</span></a>
        <a href="<?php echo url('seller/bidding.php'); ?>" class="dash-card"><strong>Bidding</strong><span class="arrow">→</span></a>
        <a href="<?php echo url('seller/trading.php'); ?>" class="dash-card"><strong>Trading</strong><span class="arrow">→</span></a>
        <a href="<?php echo url('seller/inventory.php'); ?>" class="dash-card"><strong>Inventory</strong><span class="arrow">→</span></a>
        <a href="<?php echo url('seller/account.php'); ?>" class="dash-card"><strong>Account</strong><span class="arrow">→</span></a>
      </div>

      <div class="section-title">Orders</div>
      <div class="table-card">
        <table>
          <thead><tr><th>Order</th><th>Product</th><th>Status</th><th>Action</th></tr></thead>
          <tbody>
            <?php if (!$sellerOrders): ?>
              <tr><td colspan="4">No orders for this shop yet.</td></tr>
            <?php else: ?>
              <?php foreach ($sellerOrders as $ord): ?>
                <?php
                  $firstItem = $ord['items'][0]['product_name_snapshot'] ?? 'Order items';
                  $itemCount = count($ord['items'] ?? []);
                  $productLabel = $itemCount > 1 ? $firstItem . ' (+' . ($itemCount - 1) . ' more)' : $firstItem;
                  $isDone = in_array($ord['status'], ['delivered'], true);
                ?>
                <tr>
                  <td><?php echo e($ord['order_number']); ?></td>
                  <td><?php echo e($productLabel); ?></td>
                  <td><span class="<?php echo $isDone ? 'badge-completed' : 'badge-pending'; ?>"><?php echo e(ucfirst($ord['status'])); ?></span></td>
                  <td><a href="<?php echo url('seller/orders.php'); ?>" class="table-link">View orders →</a></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php include '../includes/seller-footer.php'; ?>
  </div>
</body>
</html>