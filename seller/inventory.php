<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/product-service.php';
$currentUser = require_role('seller');
$sellerId = (int) $currentUser['id'];
$sellerProducts = get_seller_products($sellerId);
$inventoryItems = [];
foreach ($sellerProducts as $id => $product) {
  $inventoryItems[] = ['id' => $id, 'name' => $product['name'], 'category' => $product['category'], 'stock' => (int) $product['stock_quantity']];
}
$selectedInventoryId = $_POST['product_id'] ?? ($_GET['product'] ?? '');
$selectedInventoryItem = null;
foreach ($inventoryItems as $item) {
  if ($item['id'] === $selectedInventoryId) { $selectedInventoryItem = $item; break; }
}
$stockNotice = get_flash('seller_stock_notice') ?? '';
$stockError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $newStock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
  if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    $stockError = 'Your session expired. Please refresh and try again.';
  } elseif (!$selectedInventoryItem || $newStock === false || $newStock < 0) {
    $stockError = 'Choose a product and enter a valid stock quantity of zero or more.';
  } else {
    $res = update_seller_stock($sellerId, (string) $selectedInventoryItem['id'], (int) $newStock);
    if ($res['ok']) {
      set_flash('seller_stock_notice', 'Stock updated.');
      redirect('seller/inventory.php?product=' . rawurlencode((string) $selectedInventoryItem['id']));
    }
    $stockError = $res['error'];
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Seller Inventory</title>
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
  .table-card { background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
  table { width: 100%; border-collapse: collapse; font-size: 13px; }
  thead { background: #1f3d2b; color: #fff; }
  thead th { text-align: left; padding: 14px 16px; font-size: 12px; font-weight: bold; }
  tbody td { padding: 14px 16px; border-bottom: 1px solid #eee; color: #333; }
  tbody tr:last-child td { border-bottom: none; }
  .table-link { color: #2e8b57; text-decoration: none; font-size: 12px; font-weight: bold; }
  .stock-card { max-width: 560px; margin-bottom: 20px; padding: 22px; border-radius: 8px; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,.05); }
  .stock-card label { display: block; margin: 0 0 6px; font-size: 13px; font-weight: bold; }
  .stock-card input { width: 100%; padding: 10px; margin-bottom: 14px; border: 1px solid #ddd; border-radius: 4px; }
  .stock-card button { padding: 10px 16px; border: 0; border-radius: 4px; background: #1f3d2b; color: #fff; font-weight: bold; cursor: pointer; }
  .stock-notice { padding: 12px 14px; border: 1px solid #b8dcc8; border-radius: 5px; margin-bottom: 18px; background: #e6f2ec; color: #2e8b57; font-size: 12px; line-height: 1.5; }
  .stock-error { border-color: #f5c6cb; background: #fbeaea; color: #c9302c; }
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
      <a href="<?php echo url('seller/bidding.php'); ?>">Bidding</a>
      <a href="<?php echo url('seller/trading.php'); ?>">Trading</a>
      <a href="<?php echo url('seller/inventory.php'); ?>" class="active">Inventory</a>
      <a href="<?php echo url('seller/account.php'); ?>">Account</a>
    </div>
  </div>

  <div class="main-content">
    <div class="topbar">
      <a href="<?php echo url('seller/dashboard.php'); ?>" class="home-link">Dashboard</a>
      <form method="post" action="<?php echo htmlspecialchars(url('auth/logout.php'), ENT_QUOTES, 'UTF-8'); ?>" style="display:inline;margin:0;"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>"><button type="submit" class="logout" style="background:transparent;border:0;padding:0;cursor:pointer;font-family:inherit;">Log out</button></form>
    </div>

    <div class="content-area">
      <h1 class="page-title">Inventory</h1>
      <p class="page-sub">Manage your available stock.</p>

      <?php if ($stockNotice): ?><div class="stock-notice"><?php echo htmlspecialchars($stockNotice, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
      <?php if ($stockError): ?><div class="stock-notice stock-error"><?php echo htmlspecialchars($stockError, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
      <?php if ($selectedInventoryItem): ?>
        <form class="stock-card" method="post" action="<?php echo htmlspecialchars(url('seller/inventory.php'), ENT_QUOTES, 'UTF-8'); ?>">
          <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
          <h2>Update <?php echo htmlspecialchars($selectedInventoryItem['name'], ENT_QUOTES, 'UTF-8'); ?> stock</h2>
          <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($selectedInventoryItem['id'], ENT_QUOTES, 'UTF-8'); ?>">
          <label for="stock">Current quantity</label>
          <input id="stock" type="number" min="0" name="stock" value="<?php echo $selectedInventoryItem['stock'] !== null ? (int) $selectedInventoryItem['stock'] : ''; ?>" placeholder="Enter stock quantity" required>
          <button type="submit">Save stock</button>
        </form>
      <?php endif; ?>
      <div class="table-card">
        <table>
          <thead><tr><th>Product Name</th><th>Category</th><th>Current Stock</th><th>Status</th><th>Action</th></tr></thead>
          <tbody>
            <?php foreach ($inventoryItems as $item): ?>
            <tr><td><?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?></td><td><?php echo htmlspecialchars($item['category'], ENT_QUOTES, 'UTF-8'); ?></td><td><?php echo $item['stock'] === null ? 'Not provided' : (int) $item['stock']; ?></td><td><?php echo $item['stock'] === null ? 'Not provided' : ($item['stock'] === 0 ? '<span style="color:#d9534f;">Out of Stock</span>' : ($item['stock'] < 3 ? 'Low Stock' : 'In Stock')); ?></td><td><a href="<?php echo url('seller/inventory.php?product=' . urlencode($item['id'])); ?>" class="table-link">Update Stock →</a></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php include '../includes/seller-footer.php'; ?>
  </div>
</body>
</html>