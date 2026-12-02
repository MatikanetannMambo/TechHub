<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/auction-service.php';
$currentUser = require_role('buyer');

$id = (int) (is_post() ? ($_POST['id'] ?? 0) : ($_GET['id'] ?? 0));
$auction = $id > 0 ? get_auction_by_id($id) : null;
if ($auction && ($auction['status'] !== 'active' || strtotime((string) $auction['ends_at']) <= time())) {
    $auction = null;
}

$error = '';
$submitted = false;
if (is_post() && $auction) {
    $amount = filter_var($_POST['amount'] ?? '', FILTER_VALIDATE_INT);
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please refresh and try again.';
    } elseif ($amount === false) {
        $error = 'Enter a valid bid amount.';
    } else {
        $res = place_bid((int) $currentUser['id'], $id, (int) $amount);
        if ($res['ok']) {
            set_flash('buyer_bid_notice', 'Your bid of ₱' . number_format((int) $amount) . ' has been placed.');
            redirect('buyer/my-bids.php?id=' . $id);
        }
        $error = $res['error'];
    }
}
$currentAmount = $auction ? (int) round((float) $auction['current_bid']) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Place a Bid</title>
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
  .page-title { font-size: 32px; margin-bottom: 8px; }
  .page-sub { font-size: 14px; color: #666; margin-bottom: 24px; }
  .card { background: #fff; border-radius: 8px; padding: 28px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
  .product-row { display: flex; align-items: center; gap: 16px; padding-bottom: 22px; margin-bottom: 22px; border-bottom: 1px solid #eee; }
  .product-icon { width: 64px; height: 64px; border-radius: 6px; background: #eee; display: flex; align-items: center; justify-content: center; font-size: 30px; overflow: hidden; }
  .product-icon img { width: 100%; height: 100%; object-fit: contain; }
  .product-row h2 { font-size: 18px; margin-bottom: 5px; }
  .product-row p, .help { font-size: 12px; color: #666; }
  .field { margin-bottom: 18px; }
  label { display: block; font-size: 13px; font-weight: bold; margin-bottom: 7px; }
  input[type="number"] { width: 100%; padding: 11px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; background: #f7f7f7; }
  .help { margin-top: 7px; }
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
    <div class="breadcrumb"><a href="<?php echo url('buyer/bidding.php'); ?>">Bidding</a> / Place a bid</div>
    <h1 class="page-title">Place a bid</h1>
    <p class="page-sub">Enter your offer for this active bidding event.</p>
    <?php if (!$auction): ?>
      <div class="card">
        <div class="notice error">This product does not have an active bidding event.</div>
        <a class="btn" href="<?php echo url('buyer/bidding.php'); ?>">Browse available bids</a>
      </div>
    <?php else: ?>
      <div class="card">
        <?php if ($submitted): ?>
          <div class="notice unavailable" role="status">Bid submission is currently unavailable. No bid was placed.</div>
        <?php elseif ($error): ?>
          <div class="notice error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <div class="product-row">
          <div class="product-icon"><img src="<?php echo htmlspecialchars(url($auction['image_path'] ?: 'assets/techhub-logo.jpg'), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($auction['product_name'], ENT_QUOTES, 'UTF-8'); ?>"></div>
          <div>
            <h2><?php echo htmlspecialchars($auction['product_name'], ENT_QUOTES, 'UTF-8'); ?></h2>
            <p>Current bid: ₱<?php echo number_format($currentAmount); ?> · <?php echo (int) $auction['bid_count']; ?> bids · Closes <?php echo htmlspecialchars(date('M d, Y g:i A', strtotime((string) $auction['ends_at'])), ENT_QUOTES, 'UTF-8'); ?></p>
          </div>
        </div>
        <?php if (!$submitted): ?>
          <form method="post" action="<?php echo htmlspecialchars(url('buyer/place-bid.php'), ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <input type="hidden" name="id" value="<?php echo (int) $auction['id']; ?>">
            <div class="field">
              <label for="amount">Your bid (₱)</label>
              <input id="amount" name="amount" type="number" min="<?php echo $currentAmount + 100; ?>" step="100" required>
              <p class="help">Your bid must be at least ₱<?php echo number_format($currentAmount + 100); ?> in ₱100 increments.</p>
            </div>
            <button class="btn" type="submit">Submit bid</button>
            <a class="btn-outline" href="<?php echo url('buyer/bidding.php'); ?>">Cancel</a>
          </form>
        <?php else: ?>
          <a class="btn" href="<?php echo url('buyer/my-bids.php'); ?>">View my bids</a>
          <a class="btn-outline" href="<?php echo url('buyer/bidding.php'); ?>">Back to bidding</a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </main>
  <?php include '../includes/buyer-footer.php'; ?>
</body>
</html>
