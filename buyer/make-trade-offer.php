<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/trade-service.php';
$currentUser = require_role('buyer');
$availableTrades = get_open_trade_listings();

$selectedId = (int) (is_post() ? ($_POST['target_id'] ?? 0) : ($_GET['id'] ?? 0));
$selectedTrade = null;
foreach ($availableTrades as $trade) {
    if ((int) $trade['id'] === $selectedId) {
        $selectedTrade = $trade;
        break;
    }
}

$error = '';
$submitted = false;
$offeredItem = trim((string) ($_POST['offered_item'] ?? ''));
$message = trim((string) ($_POST['message'] ?? ''));
if (is_post()) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please refresh and try again.';
    } elseif (!$selectedTrade) {
        $error = 'Choose an available trade listing.';
    } else {
        $res = submit_trade_offer((int) $currentUser['id'], $selectedId, $offeredItem, $message);
        if ($res['ok']) {
            set_flash('buyer_trade_notice', 'Trade offer submitted.');
            redirect('buyer/my-trades.php?id=' . (int) $res['offer_id']);
        }
        $error = $res['error'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Make a Trade Offer</title>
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
  .wrapper { max-width: 900px; margin: 0 auto; padding: 40px; }
  .breadcrumb { font-size: 12px; color: #999; margin-bottom: 10px; }
  .breadcrumb a { color: #2e8b57; text-decoration: none; }
  .page-title { font-size: 32px; margin-bottom: 8px; }
  .page-sub { font-size: 14px; color: #666; margin-bottom: 24px; }
  .tabs { display: flex; gap: 8px; margin-bottom: 24px; }
  .tab { padding: 8px 18px; font-size: 13px; border-radius: 4px; background: #fff; border: 1px solid #e0e0e0; color: #333; text-decoration: none; }
  .tab.active { background: #1f3d2b; color: #fff; border-color: #1f3d2b; }
  .card { background: #fff; border-radius: 8px; padding: 28px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
  .field { margin-bottom: 18px; }
  label { display: block; font-size: 13px; font-weight: bold; margin-bottom: 7px; }
  select, textarea { width: 100%; padding: 11px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; background: #f7f7f7; color: #333; }
  textarea { min-height: 100px; resize: vertical; }
  .help { font-size: 12px; color: #666; line-height: 1.5; margin-top: 7px; }
  .btn { display: inline-block; background: #1f3d2b; color: #fff; padding: 11px 18px; border: 0; border-radius: 4px; font-size: 13px; font-weight: bold; text-decoration: none; cursor: pointer; }
  .btn-outline { display: inline-block; border: 1px solid #2e8b57; color: #2e8b57; padding: 10px 18px; border-radius: 4px; font-size: 13px; font-weight: bold; text-decoration: none; margin-left: 8px; }
  .notice { padding: 12px 14px; border-radius: 5px; font-size: 13px; margin-bottom: 18px; line-height: 1.5; }
  .success { background: #e6f2ec; color: #2e8b57; border: 1px solid #b8dcc8; }
  .unavailable { background: #fdf3dc; color: #8a6500; border: 1px solid #f2d890; }
  .error { background: #fbeaea; color: #c9302c; border: 1px solid #f5c6cb; }
  .footer { background-color: #1f3d2b; color: #fff; padding: 40px; display: flex; gap: 60px; justify-content: space-between; margin-top: 40px; }
  .footer-col h4 { font-size: 14px; margin-bottom: 14px; }
  .footer-col a, .footer-col p { display: block; color: #cfd8d2; font-size: 13px; text-decoration: none; margin-bottom: 8px; }
  @media (max-width: 760px) { .header, .nav { padding-left: 18px; padding-right: 18px; } .nav { flex-wrap: wrap; gap: 14px; } .wrapper { padding: 28px 18px; } .footer { flex-wrap: wrap; gap: 28px; } }
</style>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/buyer-header.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body>
  <?php include '../includes/buyer-header.php'; ?>
  <main class="wrapper">
    <div class="breadcrumb"><a href="<?php echo url('buyer/trading.php'); ?>">Trading</a> / Make a trade offer</div>
    <h1 class="page-title">Make a trade offer</h1>
    <p class="page-sub">Choose a trade listing and the item you would like to offer.</p>
    <div class="tabs">
      <a href="<?php echo url('buyer/trading.php'); ?>" class="tab">Available trades</a>
      <a href="<?php echo url('buyer/make-trade-offer.php'); ?>" class="tab active">Make trade offer</a>
      <a href="<?php echo url('buyer/my-trades.php'); ?>" class="tab">My trade</a>
    </div>
    <div class="card">
      <?php if ($submitted): ?>
        <div class="notice unavailable" role="status">Trade offer submission is currently unavailable. Your offer was not sent.</div>
        <p class="help" style="margin-bottom:18px;">You offered <?php echo htmlspecialchars($offeredItem, ENT_QUOTES, 'UTF-8'); ?> for <?php echo htmlspecialchars($products[$selectedTrade['id']]['name'], ENT_QUOTES, 'UTF-8'); ?>.</p>
        <a class="btn" href="<?php echo url('buyer/my-trades.php'); ?>">View my trades</a>
        <a class="btn-outline" href="<?php echo url('buyer/trading.php'); ?>">Browse trades</a>
      <?php else: ?>
        <?php if ($error): ?><div class="notice error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
        <form method="post" action="<?php echo htmlspecialchars(url('buyer/make-trade-offer.php'), ENT_QUOTES, 'UTF-8'); ?>">
          <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
          <div class="field">
            <label for="target_id">Trade listing</label>
            <select id="target_id" name="target_id" required>
              <option value="">Choose an item to trade for</option>
              <?php foreach ($availableTrades as $trade): ?>
                <option value="<?php echo (int) $trade['id']; ?>" <?php echo (int) $trade['id'] === $selectedId ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($trade['product_name'] . ' — looking for ' . $trade['looking_for'], ENT_QUOTES, 'UTF-8'); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="offered_item">Your item to offer</label>
            <input id="offered_item" name="offered_item" type="text" maxlength="255" value="<?php echo htmlspecialchars($offeredItem, ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. iPhone 13 128GB (Good condition)" required style="width:100%;padding:11px 12px;border:1px solid #ddd;border-radius:4px;font-size:14px;background:#f7f7f7;">
          </div>
          <div class="field">
            <label for="message">Message to the seller <span style="font-weight:normal;color:#777;">(optional)</span></label>
            <textarea id="message" name="message" maxlength="500" placeholder="Add details about the condition or your offer."><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></textarea>
          </div>
          <button class="btn" type="submit">Submit trade offer</button>
          <a class="btn-outline" href="<?php echo url('buyer/trading.php'); ?>">Cancel</a>
        </form>
      <?php endif; ?>
    </div>
  </main>
  <?php include '../includes/buyer-footer.php'; ?>
</body>
</html>
