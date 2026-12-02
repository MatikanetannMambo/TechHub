<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/order-service.php';
$currentUser = require_role('buyer');

$rawOrders = get_buyer_orders((int) $currentUser['id']);
$orders = [];
foreach ($rawOrders as $row) {
  $qtySum = 0;
  foreach ($row['items'] as $it) {
    $qtySum += (int) $it['quantity'];
  }
  $orders[] = [
    'code' => $row['order_number'],
    'items' => $qtySum,
    'date' => date('M d, Y', strtotime((string) $row['created_at'])),
    'total' => (float) $row['total_amount'],
    'status' => ucfirst((string) $row['status']),
    'raw_status' => (string) $row['status'],
    'payment_method' => payment_method_label((string) ($row['payment_method'] ?? 'cod')),
    'payment_status' => payment_status_label((string) ($row['payment_status'] ?? 'awaiting_collection')),
    'payment_reference' => (string) ($row['payment_reference'] ?? ''),
    'seller' => $row['shop_name'] ?: $row['seller_name'],
  ];
}
$selectedCode = isset($_GET['order']) && is_string($_GET['order']) ? $_GET['order'] : ($orders[0]['code'] ?? '');
$trackedOrder = null;
foreach ($orders as $o) {
  if ($o['code'] === $selectedCode) { $trackedOrder = $o; break; }
}
$orderNotice = get_flash('buyer_order_notice') ?? '';
$justPlaced = isset($_GET['placed']) && $_GET['placed'] === '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Your Orders</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }
  body { background-color: #f5f3ef; color: #222; }
  .header { background-color: #1f3d2b; display: flex; align-items: center; padding: 14px 40px; gap: 20px; }
  .logo { color: #fff; font-size: 22px; font-weight: bold; letter-spacing: 1px; white-space: nowrap; }
  .logo .light { font-weight: normal; opacity: 0.85; }
  .header-center { flex: 1; display: flex; justify-content: center; }
  .search-bar { width: 100%; max-width: 620px; background: #fff; border-radius: 4px; display: flex; align-items: center; padding: 8px 12px; gap: 8px; }
  .search-bar input { border: none; outline: none; width: 100%; font-size: 14px; }
  .header-user { display: flex; align-items: center; gap: 12px; font-size: 13px; color: #fff; white-space: nowrap; }
  .header-user a { color: #f0a500; text-decoration: none; }
  .nav { background-color: #fff; display: flex; align-items: center; padding: 14px 40px; gap: 28px; font-size: 14px; border-bottom: 1px solid #e5e5e5; }
  .nav a { text-decoration: none; color: #333; }
  .nav a.active { color: #2e8b57; font-weight: bold; }
  .nav-right { margin-left: auto; }
  .wrapper { max-width: 1100px; margin: 0 auto; padding: 40px; }
  .breadcrumb { font-size: 12px; color: #999; margin-bottom: 10px; }
  .page-title { font-size: 32px; margin-bottom: 8px; }
  .page-sub { font-size: 14px; color: #666; margin-bottom: 30px; }
  .tabs { display: flex; gap: 8px; margin-bottom: 24px; }
  .tab { padding: 8px 18px; font-size: 13px; border-radius: 4px; background: #fff; border: 1px solid #e0e0e0; color: #333; cursor: pointer; text-decoration: none; }
  .tab.active { background: #1f3d2b; color: #fff; border-color: #1f3d2b; }
  .order-row { background: #fff; border-radius: 8px; padding: 18px; display: flex; align-items: center; gap: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 12px; }
  .order-info { flex: 1; }
  .order-info strong { display: block; font-size: 15px; margin-bottom: 4px; }
  .order-info span { font-size: 12px; color: #888; }
  .badge-placed { background: #e6f2ec; color: #2e8b57; font-size: 11px; padding: 4px 10px; border-radius: 10px; }
  .badge-processing { background: #fdf3dc; color: #b8860b; font-size: 11px; padding: 4px 10px; border-radius: 10px; }
  .badge-shipped { background: #e6efff; color: #2a5dbf; font-size: 11px; padding: 4px 10px; border-radius: 10px; }
  .badge-delivered { background: #eaeaea; color: #555; font-size: 11px; padding: 4px 10px; border-radius: 10px; }
  .track-link { font-size: 12px; color: #2e8b57; text-decoration: none; font-weight: bold; }
  .track-card { background: #fff; border-radius: 8px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-top: 24px; margin-bottom: 24px; }
  .track-card h3 { font-size: 16px; margin-bottom: 16px; }
  .track-steps { display: flex; align-items: center; gap: 10px; font-size: 13px; color: #333; margin-bottom: 14px; flex-wrap: wrap; }
  .track-steps span.done { color: #2e8b57; font-weight: bold; }
  .track-steps span.current { background: #e6f2ec; color: #2e8b57; padding: 4px 10px; border-radius: 10px; font-weight: bold; }
  .track-steps .arrow { color: #ccc; }
  .track-note { font-size: 12px; color: #888; }
  .btn-review { background: transparent; border: 1px solid #2e8b57; color: #2e8b57; padding: 10px 20px; border-radius: 4px; font-size: 13px; font-weight: bold; cursor: pointer; text-decoration: none; display: inline-block; }
  .footer { background-color: #1f3d2b; color: #fff; padding: 40px; display: flex; gap: 60px; justify-content: space-between; margin-top: 40px; }
  .footer-col h4 { font-size: 14px; margin-bottom: 14px; }
  .footer-col a, .footer-col p { display: block; color: #cfd8d2; font-size: 13px; text-decoration: none; margin-bottom: 8px; }
  .btn-learn { background-color: #f0a500; color: #1f3d2b; border: none; padding: 10px 18px; border-radius: 4px; font-size: 13px; font-weight: bold; cursor: pointer; }
</style>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/buyer-header.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body>
  <?php include '../includes/buyer-header.php'; ?>

  <div class="wrapper">
    <div class="breadcrumb">Home / Orders</div>
    <h1 class="page-title">Your orders</h1>
    <p class="page-sub">Order history and tracking stay on this page.</p>
    <?php if ($orderNotice !== ''): ?>
      <div style="background:#e6f2ec;color:#2e8b57;border:1px solid #b8dcc8;padding:12px 14px;border-radius:6px;margin-bottom:18px;font-size:13px;" role="status"><?php echo e($orderNotice); ?></div>
    <?php endif; ?>

    <div class="tabs">
      <a href="<?php echo url('buyer/orders.php'); ?>" class="tab active">Order history</a>
      <a href="#tracking" class="tab">Track order</a>
    </div>

    <?php if (!$orders): ?>
      <div class="order-row"><div class="order-info"><strong>No orders yet</strong><span>Place an order from your cart to track it here.</span></div></div>
    <?php else: ?>
    <?php foreach ($orders as $o): ?>
      <div class="order-row">
        <div class="order-info">
          <strong><?php echo e($o['code']); ?> · <?php echo (int) $o['items']; ?> item<?php echo $o['items'] === 1 ? '' : 's'; ?> (<?php echo e($o['seller']); ?>)</strong>
          <span><?php echo e($o['date']); ?> · ₱<?php echo number_format($o['total']); ?> · <?php echo e($o['payment_method']); ?> · <?php echo e($o['payment_status']); ?><?php if ($o['payment_reference'] !== ''): ?> · Ref: <?php echo e($o['payment_reference']); ?><?php endif; ?></span>
        </div>
        <?php
          $badgeClass = 'badge-placed';
          if ($o['status'] === 'Processing') $badgeClass = 'badge-processing';
          if ($o['status'] === 'Shipped')    $badgeClass = 'badge-shipped';
          if ($o['status'] === 'Delivered')  $badgeClass = 'badge-delivered';
        ?>
        <span class="<?php echo $badgeClass; ?>"><?php echo e($o['status']); ?></span>
        <a href="<?php echo url('buyer/orders.php?order=' . urlencode($o['code']) . '#tracking'); ?>" class="track-link">Track order →</a>
      </div>
    <?php endforeach; ?>
    <?php endif; ?>

    <?php if ($trackedOrder): ?>
    <?php
      $steps = ['placed' => 'Placed', 'processing' => 'Processing', 'shipped' => 'Shipped', 'delivered' => 'Delivered'];
      $stepKeys = array_keys($steps);
      $currentIdx = array_search($trackedOrder['raw_status'], $stepKeys, true);
    ?>
    <div class="track-card" id="tracking">
      <h3>Track <?php echo e($trackedOrder['code']); ?></h3>
      <div class="track-steps">
        <?php if ($trackedOrder['raw_status'] === 'cancelled'): ?>
          <span class="current">Cancelled</span>
        <?php else: ?>
          <?php foreach ($stepKeys as $idx => $key): ?>
            <?php if ($idx > 0): ?><span class="arrow">→</span><?php endif; ?>
            <?php $cls = ($currentIdx !== false && $idx < $currentIdx) ? 'done' : (($currentIdx === $idx) ? 'current' : ''); ?>
            <span class="<?php echo $cls; ?>"><?php echo $steps[$key]; ?></span>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
      <p class="track-note">Current: <?php echo e($trackedOrder['status']); ?> · Seller: <?php echo e($trackedOrder['seller']); ?> · Payment: <?php echo e($trackedOrder['payment_method']); ?> (<?php echo e($trackedOrder['payment_status']); ?>)<?php if ($trackedOrder['payment_reference'] !== ''): ?> · Ref: <?php echo e($trackedOrder['payment_reference']); ?><?php endif; ?></p>
    </div>
    <?php endif; ?>

    <a href="<?php echo url('buyer/submit-review.php'); ?>" class="btn-review">Delivered item? Submit review →</a>
  </div>

  <?php include '../includes/buyer-footer.php'; ?>
  <?php if ($justPlaced): ?>
  <script>try { var h = document.querySelector('[data-buyer-id]'); var bid = h && h.dataset.buyerId ? h.dataset.buyerId : '0'; window.localStorage.removeItem('techhubBuyerCartV1_u' + bid); } catch (e) {}</script>
  <?php endif; ?>
</body>
</html>