<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/auction-service.php';
$currentUser = require_role('buyer');
$availableBids = get_active_auctions();
$myBids = get_buyer_bids((int) $currentUser['id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Bidding</title>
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
  .section { margin-bottom: 36px; }
  .section h2 { font-size: 18px; margin-bottom: 16px; }
  .bid-card { background: #fff; border-radius: 8px; padding: 18px; display: flex; align-items: center; gap: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 12px; }
  .bid-img { width: 70px; height: 70px; background: #eee; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 30px; color: #999; flex-shrink: 0; overflow: hidden; }
  .bid-img img { width: 100%; height: 100%; object-fit: contain; }
  .bid-info { flex: 1; }
  .bid-info strong { display: block; font-size: 14px; margin-bottom: 4px; }
  .bid-info p { font-size: 12px; color: #666; margin-bottom: 2px; }
  .bid-info .meta { font-size: 11px; color: #999; }
  .bid-action { text-align: right; flex-shrink: 0; }
  .bid-current { font-size: 16px; font-weight: bold; color: #2e8b57; display: block; margin-bottom: 4px; }
  .bid-time { font-size: 11px; color: #999; display: block; margin-bottom: 8px; }
  .btn-place { background: #1f3d2b; color: #fff; border: none; padding: 8px 16px; border-radius: 4px; font-size: 12px; font-weight: bold; cursor: pointer; text-decoration: none; display: inline-block; }
  .my-bids-table { background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
  table { width: 100%; border-collapse: collapse; font-size: 13px; }
  thead { background: #1f3d2b; color: #fff; }
  thead th { text-align: left; padding: 12px 16px; font-size: 12px; font-weight: bold; }
  tbody td { padding: 14px 16px; border-bottom: 1px solid #eee; color: #333; }
  tbody tr:last-child td { border-bottom: none; }
  .badge-active { background: #e6f2ec; color: #2e8b57; padding: 3px 10px; border-radius: 10px; font-size: 11px; }
  .badge-outbid { background: #fdf3dc; color: #b8860b; padding: 3px 10px; border-radius: 10px; font-size: 11px; }
  .badge-closed { background: #eee; color: #777; padding: 3px 10px; border-radius: 10px; font-size: 11px; }
  .table-link { color: #2e8b57; text-decoration: none; font-size: 12px; }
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
    <div class="breadcrumb">Home / Bidding</div>
    <h1 class="page-title">Bidding</h1>
    <p class="page-sub">Browse items open for bidding and track your bids.</p>

    <div class="tabs">
      <a href="<?php echo url('buyer/bidding.php'); ?>" class="tab active">Available bids</a>
      <a href="#my-bids" class="tab">Placed bids</a>
      <a href="<?php echo url('buyer/my-bids.php'); ?>" class="tab">My bids</a>
    </div>

    <div class="section">
      <h2>Available bids</h2>
      <?php if (!$availableBids): ?>
        <p style="color:#666;font-size:13px;">No active auctions right now.</p>
      <?php endif; ?>
      <?php foreach ($availableBids as $b): ?>
        <div class="bid-card">
          <div class="bid-img"><img src="<?php echo htmlspecialchars(url($b['image_path'] ?: 'assets/techhub-logo.jpg'), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($b['product_name'], ENT_QUOTES, 'UTF-8'); ?>"></div>
          <div class="bid-info">
            <strong><?php echo e($b['product_name']); ?></strong>
            <p>Condition: <?php echo e($b['condition_label']); ?></p>
            <span class="meta"><?php echo (int) $b['bid_count']; ?> bids so far</span>
          </div>
          <div class="bid-action">
            <span class="bid-current">₱<?php echo number_format((float) $b['current_bid']); ?></span>
            <span class="bid-time">Closes <?php echo e(date('M d, Y g:i A', strtotime((string) $b['ends_at']))); ?></span>
            <a href="<?php echo url('buyer/place-bid.php?id=' . (int) $b['id']); ?>" class="btn-place">Place bid</a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="section" id="my-bids">
      <h2>My bids</h2>
      <div class="my-bids-table">
        <table>
          <thead><tr><th>Product</th><th>Your bid</th><th>Status</th><th>Action</th></tr></thead>
          <tbody>
            <?php if (!$myBids): ?>
              <tr><td colspan="4">You have not placed any bids yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($myBids as $b): ?>
              <?php
                $isActive = $b['auction_status'] === 'active';
                $isLeading = (float) $b['my_highest_bid'] >= (float) $b['current_bid'];
                $statusLabel = !$isActive ? ($b['winner_user_id'] == $currentUser['id'] ? 'Won' : 'Closed') : ($isLeading ? 'Active' : 'Outbid');
              ?>
              <tr>
                <td><?php echo e($b['product_name']); ?></td>
                <td>₱<?php echo number_format((float) $b['my_highest_bid']); ?></td>
                <td>
                  <?php $badge = 'badge-active'; if ($statusLabel === 'Outbid') $badge = 'badge-outbid'; if ($statusLabel === 'Closed') $badge = 'badge-closed'; ?>
                  <span class="<?php echo $badge; ?>"><?php echo e($statusLabel); ?></span>
                </td>
                <td><a href="<?php echo url('buyer/my-bids.php?id=' . (int) $b['auction_id']); ?>" class="table-link">View details →</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <?php include '../includes/buyer-footer.php'; ?>
</body>
</html>