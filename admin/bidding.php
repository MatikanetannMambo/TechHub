<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/auction-service.php';
require_once __DIR__ . '/../includes/services/admin-service.php';
$currentUser = require_role('admin');
$activeAdminPage = 'bidding';

$bidStatusNotice = get_flash('admin_bidding_notice') ?? '';
$bidStatusError = '';
if (is_post()) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $bidStatusError = 'Your session expired. Please refresh and try again.';
    } else {
        $postedBidId = (int) ($_POST['bid'] ?? 0);
        $postedStatus = (string) ($_POST['auction_status'] ?? '');
        $res = moderate_auction_admin((int) $currentUser['id'], $postedBidId, $postedStatus);
        if ($res['ok']) {
            set_flash('admin_bidding_notice', 'Auction status updated.');
            redirect('admin/bidding.php?bid=' . $postedBidId . '#manage-bid');
        }
        $bidStatusError = $res['error'];
    }
}

$auctions = get_all_auctions_admin();
$selectedBidId = (int) ($_GET['bid'] ?? ($auctions[0]['id'] ?? 0));
$selectedAuction = null;
foreach ($auctions as $a) {
    if ((int) $a['id'] === $selectedBidId) { $selectedAuction = $a; break; }
}
$selectedHistory = $selectedAuction ? get_auction_bid_history($selectedBidId) : [];
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Manage Bidding</title>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/admin-layout.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head><body>
<?php include '../includes/admin-layout.php'; ?>
<h1>Manage Bidding</h1>
<p class="admin-subtitle">Monitor seller auctions, activate pending auctions, and review bid history.</p>
<?php if ($bidStatusNotice): ?><div class="admin-notice" role="status"><?php echo e($bidStatusNotice); ?></div><?php endif; ?>
<?php if ($bidStatusError): ?><div class="admin-notice" role="alert"><?php echo e($bidStatusError); ?></div><?php endif; ?>
<section class="admin-bidding-section">
<h2>View bids</h2>
<div class="admin-table-wrap"><table class="admin-table admin-bidding-table">
<thead><tr><th>Auction</th><th>Product</th><th>Top Bidder</th><th>Current Bid</th><th>Status</th><th>Action</th></tr></thead>
<tbody>
<?php if (!$auctions): ?><tr><td colspan="6">No auctions created yet.</td></tr><?php endif; ?>
<?php foreach ($auctions as $auction): ?>
<tr>
  <td>#<?php echo (int) $auction['id']; ?></td>
  <td><?php echo e($auction['product_name']); ?></td>
  <td><?php echo e($auction['top_bidder_name'] ?? 'No bidder yet'); ?></td>
  <td>₱<?php echo number_format((float) $auction['current_bid']); ?></td>
  <td><span class="admin-badge<?php echo $auction['status'] === 'active' ? '' : ' pending'; ?>"><?php echo e(ucfirst($auction['status'])); ?></span></td>
  <td><a class="admin-link" href="<?php echo url('admin/bidding.php?bid=' . (int) $auction['id'] . '#manage-bid'); ?>">Manage →</a></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
</section>
<?php if ($selectedAuction): ?>
<section class="admin-bidding-panel" id="manage-bid">
  <h2>Manage bidding</h2>
  <p><strong>Auction:</strong> #<?php echo (int) $selectedAuction['id']; ?> · <strong>Product:</strong> <?php echo e($selectedAuction['product_name']); ?></p>
  <p><strong>Current status:</strong> <?php echo e(ucfirst($selectedAuction['status'])); ?> · <strong>Ends:</strong> <?php echo e(date('M d, Y g:i A', strtotime((string) $selectedAuction['ends_at']))); ?></p>
  <form method="post" action="<?php echo htmlspecialchars(url('admin/bidding.php#manage-bid'), ENT_QUOTES, 'UTF-8'); ?>">
    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
    <input type="hidden" name="bid" value="<?php echo (int) $selectedAuction['id']; ?>">
    <div class="admin-form-field"><label for="auction-status">Auction status</label><select id="auction-status" name="auction_status">
      <?php foreach (['pending', 'active', 'paused', 'closed', 'cancelled'] as $status): ?>
        <option value="<?php echo $status; ?>"<?php echo $selectedAuction['status'] === $status ? ' selected' : ''; ?>><?php echo ucfirst($status); ?></option>
      <?php endforeach; ?>
    </select></div>
    <button class="admin-action" type="submit">Update auction status</button>
  </form>
</section>
<section class="admin-bidding-section">
  <h2>Bid history</h2>
  <div class="admin-table-wrap"><table class="admin-table">
    <thead><tr><th>Bidder</th><th>Amount</th><th>Placed at</th></tr></thead>
    <tbody>
    <?php if (!$selectedHistory): ?><tr><td colspan="3">No bids placed on this auction.</td></tr><?php endif; ?>
    <?php foreach ($selectedHistory as $h): ?>
      <tr><td><?php echo e($h['bidder_name']); ?></td><td>₱<?php echo number_format((float) $h['amount']); ?></td><td><?php echo e(date('M d, Y g:i A', strtotime((string) $h['created_at']))); ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php endif; ?>
<?php include '../includes/admin-layout-end.php'; ?>
</body></html>
