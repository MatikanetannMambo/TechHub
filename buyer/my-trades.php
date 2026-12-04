<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/trade-service.php';
$currentUser = require_role('buyer');
$tradeNotice = get_flash('buyer_trade_notice') ?? '';
$tradeError = '';

if (is_post()) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $tradeError = 'Your session expired. Please refresh and try again.';
    } elseif (($_POST['action'] ?? '') === 'withdraw') {
        $offerId = (int) ($_POST['offer_id'] ?? 0);
        $res = withdraw_trade_offer((int) $currentUser['id'], $offerId);
        if ($res['ok']) {
            set_flash('buyer_trade_notice', 'Trade offer withdrawn.');
            redirect('buyer/my-trades.php');
        }
        $tradeError = $res['error'];
    }
}

$myTrades = get_buyer_trade_offers((int) $currentUser['id']);

$selectedTrade = null;
$selectedId = (int) ($_GET['id'] ?? 0);
foreach ($myTrades as $trade) {
    if ((int) $trade['id'] === $selectedId) {
        $selectedTrade = $trade;
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - My Trades</title>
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
  .badge-pending, .badge-accepted, .badge-rejected { padding: 3px 10px; border-radius: 10px; font-size: 11px; }
  .badge-pending { background: #fdf3dc; color: #b8860b; }
  .badge-accepted { background: #e6f2ec; color: #2e8b57; }
  .badge-rejected { background: #fbeaea; color: #c9302c; }
  .table-link { color: #2e8b57; text-decoration: none; font-size: 12px; }
  .detail-card { padding: 22px; }
  .detail-card h2 { font-size: 17px; margin-bottom: 12px; }
  .detail-card p { font-size: 13px; color: #555; line-height: 1.6; margin-bottom: 8px; }
  .detail-card .muted { color: #777; margin-bottom: 16px; }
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
    <div class="breadcrumb"><a href="<?php echo url('buyer/trading.php'); ?>">Trading</a> / My trade offers</div>
    <h1 class="page-title">My trade offers</h1>
    <p class="page-sub">Keep track of the offers you have sent to other sellers.</p>
    <div class="tabs">
      <a href="<?php echo url('buyer/trading.php'); ?>" class="tab">Available trades</a>
      <a href="<?php echo url('buyer/make-trade-offer.php'); ?>" class="tab">Make trade offer</a>
      <a href="<?php echo url('buyer/my-trades.php'); ?>" class="tab active">My trade</a>
    </div>
    <?php if ($tradeNotice !== ''): ?><div class="notice" role="status"><?php echo e($tradeNotice); ?></div><?php endif; ?>
    <?php if ($tradeError !== ''): ?><div class="notice" role="alert" style="background:#fbeaea;color:#c9302c;border-color:#f5c6cb;"><?php echo e($tradeError); ?></div><?php endif; ?>
    <?php if ($selectedTrade): ?>
      <div class="detail-card">
        <h2>Offer for <?php echo htmlspecialchars($selectedTrade['product_name'], ENT_QUOTES, 'UTF-8'); ?></h2>
        <p>You offered: <strong><?php echo htmlspecialchars($selectedTrade['offered_item_text'], ENT_QUOTES, 'UTF-8'); ?></strong></p>
        <p>Status: <strong><?php echo htmlspecialchars(ucfirst((string) $selectedTrade['status']), ENT_QUOTES, 'UTF-8'); ?></strong></p>
        <?php if ($selectedTrade['status'] === 'pending'): ?>
          <form method="post" action="<?php echo htmlspecialchars(url('buyer/my-trades.php'), ENT_QUOTES, 'UTF-8'); ?>" style="display:inline;margin-right:8px;">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <input type="hidden" name="action" value="withdraw">
            <input type="hidden" name="offer_id" value="<?php echo (int) $selectedTrade['id']; ?>">
            <button class="btn" type="submit" style="background:#c9302c;border:0;cursor:pointer;">Withdraw offer</button>
          </form>
        <?php endif; ?>
        <a class="btn" href="<?php echo url('buyer/trading.php'); ?>">Browse available trades</a>
      </div>
    <?php endif; ?>
    <div class="table-card">
      <table>
        <thead><tr><th>Product</th><th>You offered</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
          <?php if (!$myTrades): ?><tr><td colspan="4">You have not submitted any trade offers yet.</td></tr><?php endif; ?>
          <?php foreach ($myTrades as $trade): ?>
            <?php $st = ucfirst((string) $trade['status']); $badge = 'badge-pending'; if ($st === 'Accepted') $badge = 'badge-accepted'; if ($st === 'Rejected') $badge = 'badge-rejected'; ?>
            <tr>
              <td><?php echo htmlspecialchars($trade['product_name'], ENT_QUOTES, 'UTF-8'); ?></td>
              <td><?php echo htmlspecialchars($trade['offered_item_text'], ENT_QUOTES, 'UTF-8'); ?></td>
              <td><span class="<?php echo $badge; ?>"><?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?></span></td>
              <td><a class="table-link" href="<?php echo url('buyer/my-trades.php?id=' . (int) $trade['id']); ?>">View details →</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </main>
  <?php include '../includes/buyer-footer.php'; ?>
</body>
</html>
