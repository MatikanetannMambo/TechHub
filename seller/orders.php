<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/order-service.php';
$currentUser = require_role('seller');
$sellerId = (int) $currentUser['id'];
$rawOrders = get_seller_orders($sellerId);
$orders = [];
foreach ($rawOrders as $row) {
  $names = array_map(static fn($it) => $it['product_name_snapshot'] . ' × ' . $it['quantity'], $row['items']);
  $orders[] = [
    'id' => $row['order_number'],
    'buyer' => $row['buyer_name'],
    'product' => implode(', ', $names),
    'total' => (float) $row['total_amount'],
    'status' => ucfirst((string) $row['status']),
    'raw_status' => (string) $row['status'],
    'payment_method' => payment_method_label((string) ($row['payment_method'] ?? 'cod')),
    'payment_status' => payment_status_label((string) ($row['payment_status'] ?? 'awaiting_collection')),
    'payment_reference' => (string) ($row['payment_reference'] ?? ''),
  ];
}
$view = $_GET['view'] ?? 'orders';
if (!in_array($view, ['orders', 'details', 'status'], true)) { $view = 'orders'; }
$selectedOrderId = $_POST['order_id'] ?? ($_GET['id'] ?? '');
$selectedOrder = null;
foreach ($orders as $order) {
  if ($order['id'] === $selectedOrderId) { $selectedOrder = $order; break; }
}
$notice = get_flash('seller_order_notice') ?? '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $newStatus = strtolower(trim((string) ($_POST['status'] ?? '')));
  if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    $error = 'Your session expired. Please refresh and try again.';
  } elseif (!$selectedOrder) {
    $error = 'Choose a valid order.';
  } else {
    $res = update_seller_order_status($sellerId, (string) $selectedOrder['id'], $newStatus);
    if ($res['ok']) {
      set_flash('seller_order_notice', 'Order status updated.');
      redirect('seller/orders.php?view=status&id=' . urlencode((string) $selectedOrder['id']));
    }
    $error = $res['error'];
  }
  $view = 'status';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Seller Orders</title>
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
  .badge-pending { background: #fdf3dc; color: #b8860b; padding: 4px 10px; border-radius: 10px; font-size: 11px; }
  .badge-shipped { background: #e6efff; color: #2a5dbf; padding: 4px 10px; border-radius: 10px; font-size: 11px; }
  .table-link { color: #2e8b57; text-decoration: none; font-size: 12px; font-weight: bold; }
  .demo-note { padding: 12px 14px; border: 1px solid #b8dcc8; border-radius: 5px; margin-bottom: 18px; background: #e6f2ec; color: #2e8b57; font-size: 12px; line-height: 1.5; }
  .demo-error { border-color: #f5c6cb; background: #fbeaea; color: #c9302c; }
  .order-card { max-width: 640px; padding: 24px; border-radius: 8px; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,.05); }
  .order-card p { margin: 0 0 14px; font-size: 13px; }
  .order-card label { display: block; margin: 0 0 6px; font-size: 13px; font-weight: bold; }
  .order-card select { width: 100%; margin: 0 0 16px; padding: 10px; border: 1px solid #ddd; border-radius: 4px; background: #f7f7f7; }
  .order-card button { padding: 10px 16px; border: 0; border-radius: 4px; background: #1f3d2b; color: #fff; cursor: pointer; font-weight: bold; }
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
      <a href="<?php echo url('seller/orders.php'); ?>" class="active">Orders</a>
      <a href="<?php echo url('seller/bidding.php'); ?>">Bidding</a>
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
      <h1 class="page-title">Orders</h1>
      <p class="page-sub">Manage orders received from buyers.</p>

      <p class="page-sub">Manage orders received from buyers. Online payments shown as mock are simulated (no real funds collected).</p>
      <?php if ($notice): ?><div class="demo-note"><?php echo htmlspecialchars($notice, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
      <?php if ($error): ?><div class="demo-note demo-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
      <div class="tabs">
        <a href="<?php echo url('seller/orders.php?view=orders'); ?>" class="tab <?php echo $view === 'orders' ? 'active' : ''; ?>">View orders</a>
        <a href="<?php echo url('seller/orders.php?view=details' . ($selectedOrder ? '&id=' . urlencode($selectedOrder['id']) : '')); ?>" class="tab <?php echo $view === 'details' ? 'active' : ''; ?>">Order details</a>
        <a href="<?php echo url('seller/orders.php?view=status' . ($selectedOrder ? '&id=' . urlencode($selectedOrder['id']) : '')); ?>" class="tab <?php echo $view === 'status' ? 'active' : ''; ?>">Update status</a>
      </div>
      <?php if ($view === 'orders'): ?>
      <div class="table-card">
        <table>
          <thead><tr><th>Order #</th><th>Buyer</th><th>Product</th><th>Total</th><th>Payment</th><th>Status</th><th>Action</th></tr></thead>
          <tbody>
            <?php foreach ($orders as $order): ?>
            <tr><td><?php echo htmlspecialchars($order['id'], ENT_QUOTES, 'UTF-8'); ?></td><td><?php echo htmlspecialchars($order['buyer'], ENT_QUOTES, 'UTF-8'); ?></td><td><?php echo htmlspecialchars($order['product'], ENT_QUOTES, 'UTF-8'); ?></td><td>₱<?php echo number_format($order['total']); ?></td><td><?php echo htmlspecialchars($order['payment_method'] . ' — ' . $order['payment_status'], ENT_QUOTES, 'UTF-8'); ?><?php if ($order['payment_reference'] !== ''): ?><br><small>Ref: <?php echo htmlspecialchars($order['payment_reference'], ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?></td><td><span class="<?php echo $order['status'] === 'Pending' ? 'badge-pending' : 'badge-shipped'; ?>"><?php echo htmlspecialchars($order['status'], ENT_QUOTES, 'UTF-8'); ?></span></td><td><a href="<?php echo url('seller/orders.php?view=details&id=' . urlencode($order['id'])); ?>" class="table-link">View details →</a></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php elseif ($view === 'details'): ?>
        <div class="order-card">
          <?php if ($selectedOrder): ?>
            <h2><?php echo htmlspecialchars($selectedOrder['id'], ENT_QUOTES, 'UTF-8'); ?></h2>
            <p><strong>Buyer:</strong> <?php echo htmlspecialchars($selectedOrder['buyer'], ENT_QUOTES, 'UTF-8'); ?></p>
            <p><strong>Product:</strong> <?php echo htmlspecialchars($selectedOrder['product'], ENT_QUOTES, 'UTF-8'); ?></p>
            <p><strong>Total:</strong> ₱<?php echo number_format($selectedOrder['total']); ?></p>
            <p><strong>Payment Method:</strong> <?php echo htmlspecialchars($selectedOrder['payment_method'], ENT_QUOTES, 'UTF-8'); ?></p>
            <p><strong>Payment Status:</strong> <?php echo htmlspecialchars($selectedOrder['payment_status'], ENT_QUOTES, 'UTF-8'); ?></p>
            <?php if ($selectedOrder['payment_reference'] !== ''): ?>
              <p><strong>Mock Transaction Ref:</strong> <?php echo htmlspecialchars($selectedOrder['payment_reference'], ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>
            <p><strong>Status:</strong> <?php echo htmlspecialchars($selectedOrder['status'], ENT_QUOTES, 'UTF-8'); ?></p>
            <a class="table-link" href="<?php echo url('seller/orders.php?view=status&id=' . urlencode($selectedOrder['id'])); ?>">Update this order →</a>
          <?php else: ?>
            <p>Select an order from the orders list to review its details.</p>
            <a class="table-link" href="<?php echo url('seller/orders.php?view=orders'); ?>">Back to orders →</a>
          <?php endif; ?>
        </div>
      <?php else: ?>
        <div class="order-card">
          <?php if ($selectedOrder): ?>
            <h2>Update <?php echo htmlspecialchars($selectedOrder['id'], ENT_QUOTES, 'UTF-8'); ?></h2>
            <p><?php echo htmlspecialchars($selectedOrder['product'], ENT_QUOTES, 'UTF-8'); ?> · Current status: <?php echo htmlspecialchars($selectedOrder['status'], ENT_QUOTES, 'UTF-8'); ?></p>
            <form method="post" action="<?php echo htmlspecialchars(url('seller/orders.php?view=status'), ENT_QUOTES, 'UTF-8'); ?>">
              <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
              <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($selectedOrder['id'], ENT_QUOTES, 'UTF-8'); ?>">
              <label for="status">New status</label>
              <select id="status" name="status">
                <?php foreach (['placed' => 'Placed', 'processing' => 'Processing', 'shipped' => 'Shipped', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'] as $val => $lbl): ?>
                  <option value="<?php echo $val; ?>"<?php echo $selectedOrder['raw_status'] === $val ? ' selected' : ''; ?>><?php echo $lbl; ?></option>
                <?php endforeach; ?>
              </select>
              <button type="submit">Save status</button>
            </form>
          <?php else: ?>
            <p>Select an order before updating its status.</p>
            <a class="table-link" href="<?php echo url('seller/orders.php?view=orders'); ?>">Choose an order →</a>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
    <?php include '../includes/seller-footer.php'; ?>
  </div>
</body>
</html>