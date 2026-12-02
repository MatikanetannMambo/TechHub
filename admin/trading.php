<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/admin-service.php';
$currentUser = require_role('admin');
$activeAdminPage = 'trading';

$notice = get_flash('admin_trading_notice') ?? '';
$error = '';
if (is_post()) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please refresh and try again.';
    } else {
        $offerId = (int) ($_POST['trade_offer_id'] ?? 0);
        $newStatus = (string) ($_POST['trade_status'] ?? '');
        $res = moderate_trade_offer_admin((int) $currentUser['id'], $offerId, $newStatus);
        if ($res['ok']) {
            set_flash('admin_trading_notice', 'Trade offer status updated.');
            redirect('admin/trading.php?trade=' . $offerId . '#manage-trade');
        }
        $error = $res['error'];
    }
}

$trades = get_all_trades_admin();
$selectedId = (int) ($_GET['trade'] ?? ($trades[0]['id'] ?? 0));
$selectedTrade = null;
foreach ($trades as $t) {
    if ((int) $t['id'] === $selectedId) { $selectedTrade = $t; break; }
}
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Manage Trading</title>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/admin-layout.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head><body>
<?php include '../includes/admin-layout.php'; ?>
<h1>Manage Trading</h1>
<p class="admin-subtitle">Monitor item-for-item trade offers across the marketplace.</p>
<?php if ($notice): ?><div class="admin-notice" role="status"><?php echo e($notice); ?></div><?php endif; ?>
<?php if ($error): ?><div class="admin-notice" role="alert"><?php echo e($error); ?></div><?php endif; ?>
<div class="admin-table-wrap"><table class="admin-table">
<thead><tr><th>Offer</th><th>Listing Product</th><th>Offered Item</th><th>Buyer</th><th>Status</th><th>Action</th></tr></thead>
<tbody>
<?php if (!$trades): ?><tr><td colspan="6">No trade offers submitted yet.</td></tr><?php endif; ?>
<?php foreach ($trades as $t): ?>
<tr>
  <td>#<?php echo (int) $t['id']; ?></td>
  <td><?php echo e($t['product_name']); ?></td>
  <td><?php echo e($t['offered_item_text']); ?></td>
  <td><?php echo e($t['buyer_name']); ?></td>
  <td><span class="admin-badge<?php echo $t['status'] === 'pending' ? ' pending' : ''; ?>"><?php echo e(ucfirst($t['status'])); ?></span></td>
  <td><a class="admin-link" href="<?php echo url('admin/trading.php?trade=' . (int) $t['id'] . '#manage-trade'); ?>">Manage →</a></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php if ($selectedTrade): ?>
<section class="admin-detail-panel" id="manage-trade" style="margin-top:18px;">
  <h2>Manage trade offer #<?php echo (int) $selectedTrade['id']; ?></h2>
  <p><strong>Listing:</strong> <?php echo e($selectedTrade['product_name']); ?> (Seller: <?php echo e($selectedTrade['seller_name']); ?>)</p>
  <p><strong>Offered item:</strong> <?php echo e($selectedTrade['offered_item_text']); ?> (Buyer: <?php echo e($selectedTrade['buyer_name']); ?>)</p>
  <form method="post" action="<?php echo htmlspecialchars(url('admin/trading.php#manage-trade'), ENT_QUOTES, 'UTF-8'); ?>">
    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
    <input type="hidden" name="trade_offer_id" value="<?php echo (int) $selectedTrade['id']; ?>">
    <div class="admin-form-field">
      <label for="trade-status">Offer status</label>
      <select id="trade-status" name="trade_status">
        <?php foreach (['pending', 'accepted', 'rejected', 'cancelled'] as $st): ?>
          <option value="<?php echo $st; ?>"<?php echo $selectedTrade['status'] === $st ? ' selected' : ''; ?>><?php echo ucfirst($st); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button class="admin-action" type="submit">Update trade offer</button>
  </form>
</section>
<?php endif; ?>
<?php include '../includes/admin-layout-end.php'; ?>
</body></html>
