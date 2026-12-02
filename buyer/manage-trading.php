<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/trade-service.php';
$currentUser = require_role('buyer');
$myTrades = get_buyer_trade_offers((int) $currentUser['id']);

$selectedId = (int) ($_GET['id'] ?? ($myTrades[0]['id'] ?? 0));
$selectedTrade = null;
foreach ($myTrades as $trade) {
    if ((int) $trade['id'] === $selectedId) {
        $selectedTrade = $trade;
        break;
    }
}
$badgeFor = function ($status) {
    return strtolower($status) . '-badge';
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Manage Trading</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }
  body { background: #f5f3ef; color: #222; }
  .header { background: #1f3d2b; display: flex; align-items: center; padding: 14px 40px; gap: 20px; }
  .logo { color: #fff; font-size: 22px; font-weight: bold; letter-spacing: 1px; white-space: nowrap; }
  .logo .light { font-weight: normal; opacity: .85; }
  .header-center { flex: 1; display: flex; justify-content: center; }
  .search-bar { width: 100%; max-width: 620px; background: #fff; border-radius: 4px; display: flex; align-items: center; padding: 8px 12px; gap: 8px; }
  .search-bar input { border: 0; outline: 0; width: 100%; font-size: 14px; }
  .header-user { display: flex; gap: 12px; font-size: 13px; white-space: nowrap; }
  .header-user a { color: #f0a500; text-decoration: none; }
  .nav { background: #fff; display: flex; align-items: center; padding: 14px 40px; gap: 28px; font-size: 14px; border-bottom: 1px solid #e5e5e5; }
  .nav a { text-decoration: none; color: #333; }
  .nav a.active { color: #2e8b57; font-weight: bold; }
  .nav-right { margin-left: auto; }
  .wrapper { max-width: 1180px; margin: 0 auto; padding: 28px 40px 48px; }
  .breadcrumb { font-size: 12px; color: #999; margin-bottom: 10px; }
  .page-title { font-size: 30px; margin-bottom: 5px; }
  .page-sub { font-size: 13px; color: #666; margin-bottom: 16px; }
  .notice { padding: 11px 14px; border-radius: 5px; font-size: 12px; line-height: 1.5; margin-bottom: 16px; background: #e6f2ec; color: #2e8b57; border: 1px solid #b8dcc8; }
  .tabs { display: flex; gap: 8px; margin-bottom: 16px; flex-wrap: wrap; }
  .tab { display: inline-block; padding: 8px 14px; font-size: 12px; border-radius: 4px; background: #fff; border: 1px solid #e0e0e0; color: #333; text-decoration: none; }
  .tab.active { background: #1f3d2b; border-color: #1f3d2b; color: #fff; }
  .manage-grid { display: grid; grid-template-columns: minmax(0, 2.5fr) minmax(230px, .85fr); gap: 18px; align-items: start; }
  .table-card, .detail-card, .empty-card { background: #fff; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,.05); }
  .table-card { overflow: hidden; }
  table { width: 100%; border-collapse: collapse; font-size: 12px; }
  thead { background: #1f3d2b; color: #fff; }
  th { text-align: left; padding: 12px; font-size: 11px; }
  td { padding: 12px; border-bottom: 1px solid #eee; }
  tbody tr:last-child td { border-bottom: 0; }
  .badge { display: inline-block; padding: 3px 9px; border-radius: 10px; font-size: 10px; white-space: nowrap; }
  .pending-badge { color: #a77300; background: #fdf3dc; }
  .accepted-badge { color: #2e8b57; background: #e6f2ec; }
  .rejected-badge { color: #c9302c; background: #fbeaea; }
  .link { color: #2e8b57; text-decoration: none; font-size: 11px; }
  .detail-card { padding: 18px; }
  .detail-card h2 { font-size: 15px; margin-bottom: 14px; }
  .product-heading { display: flex; gap: 10px; align-items: center; margin-bottom: 14px; }
  .product-icon { width: 44px; height: 44px; border-radius: 6px; background: #eee; display: grid; place-items: center; font-size: 22px; overflow: hidden; }
  .product-icon img { width: 100%; height: 100%; object-fit: contain; }
  .product-heading strong { display: block; font-size: 12px; margin-bottom: 4px; }
  .product-heading small { display: block; color: #666; font-size: 10px; margin-top: 2px; }
  .detail-row { border-top: 1px solid #eee; padding: 10px 0; font-size: 11px; }
  .detail-row span { display: block; color: #888; font-size: 10px; margin-bottom: 4px; }
  .message { color: #555; line-height: 1.5; }
  .side-note { color: #888; font-size: 10px; line-height: 1.5; margin-top: 12px; }
  .empty-card { padding: 24px; color: #666; font-size: 13px; }
  .btn { display: inline-block; margin-top: 12px; padding: 10px 14px; text-align: center; border-radius: 4px; background: #1f3d2b; color: #fff; text-decoration: none; font-size: 12px; font-weight: bold; }
  .footer { background: #1f3d2b; color: #fff; padding: 36px 40px; display: flex; justify-content: space-between; gap: 32px; }
  .footer-col h4 { font-size: 13px; margin-bottom: 12px; }
  .footer-col a, .footer-col p { display: block; color: #cfd8d2; font-size: 12px; text-decoration: none; margin-bottom: 7px; }
  @media (max-width: 760px) { .header, .nav { padding-left: 18px; padding-right: 18px; } .nav { flex-wrap: wrap; gap: 14px; } .wrapper { padding: 24px 18px; } .manage-grid { grid-template-columns: 1fr; } .table-card { overflow-x: auto; } table { min-width: 560px; } .footer { flex-wrap: wrap; padding: 28px 18px; } }
</style>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/buyer-header.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body>
  <?php include '../includes/buyer-header.php'; ?>
  <main class="wrapper">
    <div class="breadcrumb">Home / Profile / Manage trading</div>
    <h1 class="page-title">Manage Trading</h1>
    <p class="page-sub">Review your trade offers and follow their status.</p>
    <div class="tabs">
      <a href="<?php echo url('buyer/trading.php'); ?>" class="tab">View trades</a>
      <a href="<?php echo url('buyer/make-trade-offer.php'); ?>" class="tab">Make a trade offer</a>
      <a href="<?php echo url('buyer/manage-trading.php'); ?>" class="tab active">Manage trading</a>
      <a href="<?php echo url('buyer/manage-trading.php#activity'); ?>" class="tab">Trade activities</a>
    </div>
    <div class="manage-grid">
      <div>
        <?php if ($myTrades): ?>
          <div class="table-card">
            <table>
              <thead><tr><th>Product</th><th>Your offer</th><th>Status</th><th>Action</th></tr></thead>
              <tbody>
                <?php foreach ($myTrades as $trade): ?>
                  <?php $st = ucfirst((string) $trade['status']); ?>
                  <tr>
                    <td><?php echo htmlspecialchars($trade['product_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($trade['offered_item_text'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><span class="badge <?php echo $badgeFor($st); ?>"><?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?></span></td>
                    <td><a class="link" href="<?php echo url('buyer/manage-trading.php?id=' . (int) $trade['id']); ?>">View details →</a></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="empty-card">You have not made any trade offers yet. Browse available trades to get started.</div>
        <?php endif; ?>
        <div id="activity">
          <h2 style="font-size:14px;margin:20px 0 10px;">Trade activities</h2>
          <?php foreach ($myTrades as $trade): ?>
            <?php $st = ucfirst((string) $trade['status']); ?>
            <div class="detail-card" style="padding:12px 14px;margin-bottom:8px;display:flex;align-items:center;gap:12px;">
              <div style="font-size:18px;color:#2e8b57;">↔</div>
              <div style="flex:1;"><strong style="display:block;font-size:12px;margin-bottom:3px;">Offer for <?php echo htmlspecialchars($trade['product_name'], ENT_QUOTES, 'UTF-8'); ?></strong><small style="font-size:10px;color:#888;">You offered <?php echo htmlspecialchars($trade['offered_item_text'], ENT_QUOTES, 'UTF-8'); ?></small></div>
              <span class="badge <?php echo $badgeFor($st); ?>"><?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <aside class="detail-card">
        <h2>Trade Offer Details</h2>
        <?php if ($selectedTrade): ?>
          <?php $selSt = ucfirst((string) $selectedTrade['status']); ?>
          <div class="product-heading">
            <div class="product-icon"><img src="<?php echo htmlspecialchars(url($selectedTrade['image_path'] ?: 'assets/techhub-logo.jpg'), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($selectedTrade['product_name'], ENT_QUOTES, 'UTF-8'); ?>"></div>
            <div><strong><?php echo htmlspecialchars($selectedTrade['product_name'], ENT_QUOTES, 'UTF-8'); ?></strong><small>Requested item</small></div>
          </div>
          <div class="detail-row"><span>Your offered item</span><?php echo htmlspecialchars($selectedTrade['offered_item_text'], ENT_QUOTES, 'UTF-8'); ?></div>
          <div class="detail-row"><span>Offer status</span><span class="badge <?php echo $badgeFor($selSt); ?>"><?php echo htmlspecialchars($selSt, ENT_QUOTES, 'UTF-8'); ?></span></div>
          <div class="detail-row message"><span>Next step</span><?php if ($selSt === 'Pending'): ?>Wait for the seller to review your offer.<?php elseif ($selSt === 'Accepted'): ?>The seller accepted your offer. Contact the seller to arrange the exchange.<?php else: ?>The seller declined this offer. You can browse other trade listings.<?php endif; ?></div>
          <a class="btn" href="<?php echo url('buyer/my-trades.php?id=' . (int) $selectedTrade['id']); ?>">Open offer details</a>
        <?php else: ?>
          <p class="side-note">Select an offer from the table to view the product, offered item, status, and next step.</p>
        <?php endif; ?>
      </aside>
    </div>
  </main>
  <?php include '../includes/buyer-footer.php'; ?>
</body>
</html>
