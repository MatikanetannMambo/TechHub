<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/admin-service.php';
require_once __DIR__ . '/../includes/services/order-service.php';
$currentUser = require_role('admin');
$activeAdminPage = 'orders';

$notice = get_flash('admin_orders_notice') ?? '';
$error = '';
if (is_post()) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please refresh and try again.';
    } else {
        $orderNum = trim((string) ($_POST['order'] ?? ''));
        $newStatus = trim((string) ($_POST['order_status'] ?? ''));
        $reason = trim((string) ($_POST['reason'] ?? 'Admin override'));
        $res = override_order_status_admin((int) $currentUser['id'], $orderNum, $newStatus, $reason);
        if ($res['ok']) {
            set_flash('admin_orders_notice', 'Order status updated.');
            redirect('admin/orders.php?order=' . urlencode($orderNum) . '#order-details');
        }
        $error = $res['error'];
    }
}

$orders = get_all_orders_admin();
$selectedOrderNum = (string) ($_GET['order'] ?? ($orders[0]['order_number'] ?? ''));
$selectedOrder = null;
foreach ($orders as $o) {
    if ($o['order_number'] === $selectedOrderNum) { $selectedOrder = $o; break; }
}
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Manage Orders</title>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/admin-layout.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head><body>
<?php include '../includes/admin-layout.php'; ?>
<h1>Manage Orders</h1>
<p class="admin-subtitle">Review marketplace order records and perform authorized status updates.</p>
<?php if ($notice): ?><div class="admin-notice" role="status"><?php echo e($notice); ?></div><?php endif; ?>
<?php if ($error): ?><div class="admin-notice" role="alert"><?php echo e($error); ?></div><?php endif; ?>
<h2 style="margin:0 0 12px;font-size:17px;">View orders</h2>
<div class="admin-table-wrap"><table class="admin-table">
<thead><tr><th>Order</th><th>Buyer</th><th>Payment</th><th>Status</th><th>Action</th></tr></thead>
<tbody>
<?php if (!$orders): ?><tr><td colspan="5">No orders have been placed yet.</td></tr><?php endif; ?>
<?php foreach ($orders as $order): ?>
<tr>
  <td><?php echo e($order['order_number']); ?></td>
  <td><?php echo e($order['buyer_name']); ?></td>
  <td><?php echo e(payment_method_label((string) ($order['payment_method'] ?? 'cod'))); ?> · <?php echo e(payment_status_label((string) ($order['payment_status'] ?? 'awaiting_collection'))); ?></td>
  <td><span class="admin-badge<?php echo $order['status'] === 'placed' ? ' pending' : ''; ?>"><?php echo e(ucfirst($order['status'])); ?></span></td>
  <td><a class="admin-link" href="<?php echo url('admin/orders.php?order=' . urlencode($order['order_number']) . '#order-details'); ?>">View details →</a></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php if ($selectedOrder): ?>
<div class="admin-detail-grid">
  <section class="admin-detail-panel" id="order-details">
    <h2>Order details — <?php echo e($selectedOrder['order_number']); ?></h2>
    <?php foreach ($selectedOrder['items'] as $it): ?>
      <p><strong>Item:</strong> <?php echo e($it['product_name_snapshot']); ?> × <?php echo (int) $it['quantity']; ?></p>
    <?php endforeach; ?>
    <p><strong>Buyer:</strong> <?php echo e($selectedOrder['buyer_name']); ?></p>
    <p><strong>Seller:</strong> <?php echo e($selectedOrder['shop_name'] ?: $selectedOrder['seller_name']); ?></p>
    <p><strong>Date:</strong> <?php echo e(date('M d, Y', strtotime((string) $selectedOrder['created_at']))); ?></p>
    <p><strong>Recorded Total:</strong> ₱<?php echo number_format((float) $selectedOrder['total_amount']); ?></p>
    <p><strong>Payment Method:</strong> <?php echo e(payment_method_label((string) ($selectedOrder['payment_method'] ?? 'cod'))); ?></p>
    <p><strong>Payment Status:</strong> <?php echo e(payment_status_label((string) ($selectedOrder['payment_status'] ?? 'awaiting_collection'))); ?></p>
    <?php if (!empty($selectedOrder['payment_reference'])): ?>
      <p><strong>Mock Transaction Ref:</strong> <?php echo e($selectedOrder['payment_reference']); ?></p>
    <?php endif; ?>
  </section>
  <section class="admin-detail-panel">
    <h2>Update status</h2>
    <form method="post" action="<?php echo htmlspecialchars(url('admin/orders.php#order-details'), ENT_QUOTES, 'UTF-8'); ?>">
      <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
      <input type="hidden" name="order" value="<?php echo e($selectedOrder['order_number']); ?>">
      <div class="admin-form-field">
        <label for="order-status">Order status</label>
        <select id="order-status" name="order_status">
          <?php foreach (['placed', 'processing', 'shipped', 'delivered', 'cancelled'] as $st): ?>
            <option value="<?php echo $st; ?>"<?php echo $selectedOrder['status'] === $st ? ' selected' : ''; ?>><?php echo ucfirst($st); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button class="admin-action" type="submit">Update status</button>
    </form>
  </section>
</div>
<?php endif; ?>
<?php include '../includes/admin-layout-end.php'; ?>
</body></html>
