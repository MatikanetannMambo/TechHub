<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/trade-service.php';
$currentUser = require_role('buyer');
$availableTrades = get_open_trade_listings();
$myTrades = get_buyer_trade_offers((int) $currentUser['id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Trading</title>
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
  .trade-card { background: #fff; border-radius: 8px; padding: 18px; display: flex; align-items: center; gap: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 12px; }
  .trade-img { width: 70px; height: 70px; background: #eee; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 30px; color: #999; flex-shrink: 0; overflow: hidden; }
  .trade-img img { width: 100%; height: 100%; object-fit: contain; }
  .trade-info { flex: 1; }
  .trade-info strong { display: block; font-size: 14px; margin-bottom: 4px; }
  .trade-info p { font-size: 12px; color: #666; margin-bottom: 2px; }
  .trade-info .meta { font-size: 11px; color: #999; }
  .btn-offer { background: #1f3d2b; color: #fff; border: none; padding: 10px 18px; border-radius: 4px; font-size: 12px; font-weight: bold; cursor: pointer; text-decoration: none; display: inline-block; flex-shrink: 0; }
  .my-trades-table { background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
  table { width: 100%; border-collapse: collapse; font-size: 13px; }
  thead { background: #1f3d2b; color: #fff; }
  thead th { text-align: left; padding: 12px 16px; font-size: 12px; font-weight: bold; }
  tbody td { padding: 14px 16px; border-bottom: 1px solid #eee; color: #333; }
  tbody tr:last-child td { border-bottom: none; }
  .badge-pending { background: #fdf3dc; color: #b8860b; padding: 3px 10px; border-radius: 10px; font-size: 11px; }
  .badge-accepted { background: #e6f2ec; color: #2e8b57; padding: 3px 10px; border-radius: 10px; font-size: 11px; }
  .badge-rejected { background: #fbeaea; color: #c9302c; padding: 3px 10px; border-radius: 10px; font-size: 11px; }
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
    <div class="breadcrumb">Home / Trading</div>
    <h1 class="page-title">Trading</h1>
    <p class="page-sub">Browse items open for trade and manage your trade offers.</p>

    <div class="tabs">
      <a href="<?php echo url('buyer/trading.php'); ?>" class="tab active">Available trades</a>
      <a href="<?php echo url('buyer/make-trade-offer.php'); ?>" class="tab">Make trade offer</a>
      <a href="<?php echo url('buyer/my-trades.php'); ?>" class="tab">My trade</a>
    </div>

    <div class="section">
      <h2>Available trades</h2>
      <?php if (!$availableTrades): ?><p style="color:#666;font-size:13px;">No open trade listings right now.</p><?php endif; ?>
      <?php foreach ($availableTrades as $t): ?>
        <div class="trade-card">
          <div class="trade-img"><img src="<?php echo htmlspecialchars(url($t['image_path'] ?: 'assets/techhub-logo.jpg'), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($t['product_name'], ENT_QUOTES, 'UTF-8'); ?>"></div>
          <div class="trade-info">
            <strong><?php echo htmlspecialchars($t['product_name'], ENT_QUOTES, 'UTF-8'); ?></strong>
            <p>Looking for: <?php echo htmlspecialchars($t['looking_for'], ENT_QUOTES, 'UTF-8'); ?></p>
            <span class="meta">Owner: <?php echo htmlspecialchars($t['shop_name'] ?: $t['owner_name'], ENT_QUOTES, 'UTF-8'); ?> · Condition: <?php echo htmlspecialchars($t['condition_label'], ENT_QUOTES, 'UTF-8'); ?></span>
          </div>
          <a href="<?php echo url('buyer/make-trade-offer.php?id=' . (int) $t['id']); ?>" class="btn-offer">Make offer</a>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="section">
      <h2>My trades</h2>
      <div class="my-trades-table">
        <table>
          <thead><tr><th>Product</th><th>You offered</th><th>Status</th><th>Action</th></tr></thead>
          <tbody>
            <?php if (!$myTrades): ?><tr><td colspan="4">You have not submitted any trade offers yet.</td></tr><?php endif; ?>
            <?php foreach ($myTrades as $t): ?>
              <?php $st = ucfirst((string) $t['status']); ?>
              <tr>
                <td><?php echo e($t['product_name']); ?></td>
                <td><?php echo e($t['offered_item_text']); ?></td>
                <td>
                  <?php $badge = 'badge-pending'; if ($st === 'Accepted') $badge = 'badge-accepted'; if ($st === 'Rejected') $badge = 'badge-rejected'; ?>
                  <span class="<?php echo $badge; ?>"><?php echo e($st); ?></span>
                </td>
                <td><a href="<?php echo url('buyer/my-trades.php?id=' . (int) $t['id']); ?>" class="table-link">View details →</a></td>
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