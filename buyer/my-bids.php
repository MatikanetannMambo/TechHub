<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/auction-service.php';
$currentUser = require_role('buyer');
$myBids = get_buyer_bids((int) $currentUser['id']);
$bidNotice = get_flash('buyer_bid_notice') ?? '';

$selectedBid = null;
$selectedId = (int) ($_GET['id'] ?? 0);
foreach ($myBids as $bid) {
    if ((int) $bid['auction_id'] === $selectedId) {
        $selectedBid = $bid;
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - My Bids</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }
  body { background-color: #f5f3ef; color: #222; }
  .header { background-color: #1f3d2b; display: flex; align-items: center; padding: 14px 40px; gap: 20px; }
  .logo { color: #fff; font-size: 22px; font-weight: bold; letter-spacing: 1px; white-space: nowrap; }
  .logo .light { font-weight: normal; opacity: 0.85; }
  .header-center { flex: 1; display: flex; justify-content: center; }
  .search-bar { width: 100%; max-width: 620px; background: #fff; border-radius: 4px; display: flex; align-items: center; padding: 8px 12px; gap: 8px; }
  .search-bar input { border: none; outline: none; width: 100%; font-size: 14px; }
  .header-user { font-size: 13px; white-space: nowrap; }
  .header-user a { color: #f0a500; text-decoration: none; }
  .nav { background-color: #fff; display: flex; align-items: center; padding: 14px 40px; gap: 28px; font-size: 14px; border-bottom: 1px solid #e5e5e5; }
  .nav a { text-decoration: none; color: #333; }
  .nav a.active { color: #2e8b57; font-weight: bold; }
  .nav-right { margin-left: auto; }
  .wrapper { max-width: 1100px; margin: 0 auto; padding: 40px; }
  .breadcrumb { font-size: 12px; color: #999; margin-bottom: 10px; }
  .breadcrumb a { color: #2e8b57; text-decoration: none; }
  .page-title { font-size: 32px; margin-bottom: 8px; }
  .page-sub { font-size: 14px; color: #666; margin-bottom: 24px; }
  .tabs { display: flex; gap: 8px; margin-bottom: 24px; }
  .tab { padding: 8px 18px; font-size: 13px; border-radius: 4px; background: #fff; border: 1px solid #e0e0e0; color: #333; text-decoration: none; }
  .tab.active { background: #1f3d2b; color: #fff; border-color: #1f3d2b; }
  .notice { background: #e6f2ec; color: #2e8b57; border: 1px solid #b8dcc8; border-radius: 5px; padding: 12px 14px; font-size: 13px; margin-bottom: 20px; }
  .table-card, .detail-card { background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 24px; }
  table { width: 100%; border-collapse: collapse; font-size: 13px; }
  thead { background: #1f3d2b; color: #fff; }
  thead th { text-align: left; padding: 12px 16px; font-size: 12px; }
  tbody td { padding: 14px 16px; border-bottom: 1px solid #eee; }
  tbody tr:last-child td { border-bottom: none; }
  .badge-active, .badge-outbid, .badge-closed { padding: 3px 10px; border-radius: 10px; font-size: 11px; }
  .badge-active { background: #e6f2ec; color: #2e8b57; }
  .badge-outbid { background: #fdf3dc; color: #b8860b; }
  .badge-closed { background: #eee; color: #777; }
  .table-link { color: #2e8b57; text-decoration: none; font-size: 12px; }
  .detail-card { padding: 22px; }
  .detail-card h2 { font-size: 17px; margin-bottom: 12px; }
  .detail-card p { font-size: 13px; color: #555; line-height: 1.6; margin-bottom: 16px; }
  .btn { display: inline-block; background: #1f3d2b; color: #fff; padding: 10px 16px; border-radius: 4px; text-decoration: none; font-size: 12px; font-weight: bold; }
  .footer { background-color: #1f3d2b; color: #fff; padding: 40px; display: flex; gap: 60px; justify-content: space-between; margin-top: 40px; }
  .footer-col h4 { font-size: 14px; margin-bottom: 14px; }
  .footer-col a, .footer-col p { display: block; color: #cfd8d2; font-size: 13px; text-decoration: none; margin-bottom: 8px; }
  @media (max-width: 760px) { .header, .nav { padding-left: 18px; padding-right: 18px; } .nav { flex-wrap: wrap; gap: 14px; } .wrapper { padding: 28px 18px; overflow-x: auto; } .footer { flex-wrap: wrap; gap: 28px; } }
</style>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/buyer-header.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body>
  <?php include '../includes/buyer-header.php'; ?>
  <main class="wrapper">
    <div class="breadcrumb"><a href="<?php echo url('buyer/bidding.php'); ?>">Bidding</a> / My bids</div>
    <h1 class="page-title">My bids</h1>
    <p class="page-sub">Review the bids you have placed and their current status.</p>
    <div class="tabs">
      <a href="<?php echo url('buyer/bidding.php'); ?>" class="tab">Available bids</a>
      <a href="<?php echo url('buyer/my-bids.php'); ?>" class="tab active">Placed bids</a>
    </div>
    <?php if ($bidNotice !== ''): ?>
      <div style="background:#e6f2ec;color:#2e8b57;border:1px solid #b8dcc8;padding:12px 14px;border-radius:6px;margin-bottom:16px;font-size:13px;" role="status"><?php echo e($bidNotice); ?></div>
    <?php endif; ?>
    <?php if ($selectedBid): ?>
      <?php
        $selActive = $selectedBid['auction_status'] === 'active';
        $selLeading = (float) $selectedBid['my_highest_bid'] >= (float) $selectedBid['current_bid'];
        $selStatus = !$selActive ? ($selectedBid['winner_user_id'] == $currentUser['id'] ? 'Won' : 'Closed') : ($selLeading ? 'Active' : 'Outbid');
      ?>
      <div class="detail-card">
        <h2><?php echo htmlspecialchars($selectedBid['product_name'], ENT_QUOTES, 'UTF-8'); ?></h2>
        <p>Your bid: ₱<?php echo number_format((float) $selectedBid['my_highest_bid']); ?> · Current highest: ₱<?php echo number_format((float) $selectedBid['current_bid']); ?> · Status: <?php echo htmlspecialchars($selStatus, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php if ($selActive): ?>
          <a class="btn" href="<?php echo url('buyer/place-bid.php?id=' . (int) $selectedBid['auction_id']); ?>">Place another bid</a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
    <div class="table-card">
      <table>
        <thead><tr><th>Product</th><th>Your bid</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
          <?php if (!$myBids): ?>
            <tr><td colspan="4">You have not placed any bids yet.</td></tr>
          <?php endif; ?>
          <?php foreach ($myBids as $bid): ?>
            <?php
              $isActive = $bid['auction_status'] === 'active';
              $isLeading = (float) $bid['my_highest_bid'] >= (float) $bid['current_bid'];
              $statusLabel = !$isActive ? ($bid['winner_user_id'] == $currentUser['id'] ? 'Won' : 'Closed') : ($isLeading ? 'Active' : 'Outbid');
              $badge = 'badge-active'; if ($statusLabel === 'Outbid') $badge = 'badge-outbid'; if ($statusLabel === 'Closed') $badge = 'badge-closed';
            ?>
            <tr>
              <td><?php echo htmlspecialchars($bid['product_name'], ENT_QUOTES, 'UTF-8'); ?></td>
              <td>₱<?php echo number_format((float) $bid['my_highest_bid']); ?></td>
              <td><span class="<?php echo $badge; ?>"><?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?></span></td>
              <td><a class="table-link" href="<?php echo url('buyer/my-bids.php?id=' . (int) $bid['auction_id']); ?>">View details →</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </main>
  <?php include '../includes/buyer-footer.php'; ?>
</body>
</html>
