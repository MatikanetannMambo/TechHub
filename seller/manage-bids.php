<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/auction-service.php';
$currentUser = require_role('seller');
$sellerId = (int) $currentUser['id'];
$sellerAuctions = get_seller_auctions($sellerId);

$selectedId = (int) (is_post() ? ($_POST['id'] ?? 0) : ($_GET['id'] ?? ($sellerAuctions[0]['id'] ?? 0)));
$selectedAuction = null;
foreach ($sellerAuctions as $auction) {
    if ((int) $auction['id'] === $selectedId) {
        $selectedAuction = $auction;
        break;
    }
}
$message = get_flash('seller_manage_bid_notice') ?? '';
$error = '';
if (is_post()) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please refresh and try again.';
    } elseif (!$selectedAuction) {
        $error = 'Select a valid auction before managing it.';
    } elseif (($_POST['action'] ?? '') === 'end') {
        $res = end_seller_auction($sellerId, $selectedId);
        if ($res['ok']) {
            set_flash('seller_manage_bid_notice', 'Auction closed.');
            redirect('seller/manage-bids.php?id=' . $selectedId);
        }
        $error = $res['error'];
    } else {
        $error = 'Choose a valid auction action.';
    }
}
$history = $selectedAuction ? get_auction_bid_history($selectedId) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Manage Bids</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }
  body { background: #f5f3ef; color: #222; display: flex; min-height: 100vh; }
  .sidebar { width: 220px; background: #fff; border-right: 1px solid #e5e5e5; flex-shrink: 0; }
  .logo { padding: 24px; font-size: 22px; font-weight: bold; color: #1f3d2b; border-bottom: 1px solid #eee; }
  .logo span { font-weight: normal; opacity: .6; }
  .sidebar-nav { padding: 20px 0; }
  .sidebar-nav a { display: block; padding: 12px 24px; font-size: 14px; color: #555; text-decoration: none; border-left: 3px solid transparent; }
  .sidebar-nav a.active { background: #e6f2ec; color: #2e8b57; font-weight: bold; border-left-color: #2e8b57; }
  .main { flex: 1; min-width: 0; display: flex; flex-direction: column; }
  .topbar { background: #fff; padding: 16px 40px; display: flex; justify-content: space-between; border-bottom: 1px solid #e5e5e5; }
  .topbar a { text-decoration: none; font-size: 13px; }
  .home-link { color: #555; font-weight: bold; }
  .logout { color: #f0a500; font-weight: bold; }
  .content { max-width: 1100px; width: 100%; margin: 0 auto; padding: 36px 40px; flex: 1; }
  h1 { font-size: 30px; margin-bottom: 7px; }
  .sub { color: #666; font-size: 13px; margin-bottom: 20px; }
  .tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 18px; }
  .tab { background: #fff; color: #333; text-decoration: none; border: 1px solid #e0e0e0; border-radius: 4px; padding: 9px 14px; font-size: 12px; }
  .tab.active { background: #1f3d2b; border-color: #1f3d2b; color: #fff; }
  .notice { padding: 12px 14px; border-radius: 5px; margin-bottom: 16px; font-size: 12px; line-height: 1.5; }
  .info { background: #e6f2ec; color: #2e8b57; border: 1px solid #b8dcc8; }
  .error { background: #fbeaea; color: #c9302c; border: 1px solid #f5c6cb; }
  .layout { display: grid; grid-template-columns: 1.6fr 1fr; gap: 18px; align-items: start; }
  .card { background: #fff; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,.05); overflow: hidden; margin-bottom: 18px; }
  .card.pad { padding: 20px; }
  .card h2 { font-size: 15px; margin-bottom: 14px; }
  table { width: 100%; border-collapse: collapse; font-size: 12px; }
  thead { background: #1f3d2b; color: #fff; }
  th { padding: 12px; text-align: left; font-size: 11px; }
  td { padding: 12px; border-bottom: 1px solid #eee; }
  tbody tr:last-child td { border-bottom: 0; }
  .status { display: inline-block; padding: 3px 9px; border-radius: 10px; color: #2e8b57; background: #e6f2ec; font-size: 10px; }
  .status.closed { color: #777; background: #eee; }
  .link { color: #2e8b57; font-size: 11px; text-decoration: none; }
  .product-icon { width: 46px; height: 46px; background: #eee; border-radius: 6px; display: grid; place-items: center; font-size: 24px; margin-bottom: 12px; overflow: hidden; }
  .product-icon img { width: 100%; height: 100%; object-fit: contain; }
  .summary { font-size: 12px; color: #555; line-height: 1.8; }
  .summary strong { color: #2e8b57; }
  .btn { display: inline-block; background: #1f3d2b; color: #fff; border: 0; border-radius: 4px; padding: 10px 14px; font-size: 12px; font-weight: bold; text-decoration: none; cursor: pointer; }
  .btn-danger { background: #fff; color: #c9302c; border: 1px solid #c9302c; }
  .help { font-size: 10px; color: #888; line-height: 1.5; margin-top: 12px; }
  @media (max-width: 800px) { body { display: block; } .sidebar { width: 100%; } .sidebar-nav { display: flex; flex-wrap: wrap; padding: 8px; } .sidebar-nav a { padding: 9px 12px; } .content { padding: 24px 18px; } .topbar { padding: 14px 18px; } .layout { grid-template-columns: 1fr; } .card { overflow-x: auto; } }
</style>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/seller-layout.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body>
  <aside class="sidebar">
    <div class="logo">TECH<span>HUB</span></div>
    <nav class="sidebar-nav">
      <a href="<?php echo url('seller/dashboard.php'); ?>">Dashboard</a><a href="<?php echo url('seller/products.php'); ?>">Product listing</a>
      <a href="<?php echo url('seller/product-details.php'); ?>">Product details</a><a href="<?php echo url('seller/orders.php'); ?>">Orders</a>
      <a href="<?php echo url('seller/bidding.php'); ?>" class="active">Bidding</a><a href="<?php echo url('seller/trading.php'); ?>">Trading</a>
      <a href="<?php echo url('seller/inventory.php'); ?>">Inventory</a><a href="<?php echo url('seller/account.php'); ?>">Account</a>
    </nav>
  </aside>
  <div class="main">
    <header class="topbar"><a class="home-link" href="<?php echo url('seller/dashboard.php'); ?>">Dashboard</a><form method="post" action="<?php echo htmlspecialchars(url('auth/logout.php'), ENT_QUOTES, 'UTF-8'); ?>" style="display:inline;margin:0;"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>"><button type="submit" class="logout" style="background:transparent;border:0;padding:0;cursor:pointer;font-family:inherit;">Log out</button></form></header>
    <main class="content">
      <h1>Manage Bids</h1>
      <p class="sub">Review auction activity and manage your listed bidding events.</p>
      <div class="tabs">
        <a class="tab" href="<?php echo url('seller/create-bidding.php'); ?>">Create Bidding</a>
        <a class="tab" href="<?php echo url('seller/bidding.php'); ?>">List Bids</a>
        <a class="tab active" href="<?php echo url('seller/manage-bids.php'); ?>">Manage Bids</a>
        <a class="tab" href="<?php echo url('seller/winning-bids.php'); ?>">Winning Bids</a>
      </div>
      <?php if ($message): ?><div class="notice info"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
      <?php if ($error): ?><div class="notice error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
      <div class="layout">
        <div class="card">
          <table>
            <thead><tr><th>Product</th><th>Highest bid</th><th>Closes</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php if (!$sellerAuctions): ?><tr><td colspan="5">No auctions found.</td></tr><?php endif; ?>
              <?php foreach ($sellerAuctions as $auction): ?>
                <tr>
                  <td><?php echo htmlspecialchars($auction['product_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                  <td>₱<?php echo number_format((float) $auction['current_bid']); ?></td>
                  <td><?php echo htmlspecialchars(date('M d, Y g:i A', strtotime((string) $auction['ends_at'])), ENT_QUOTES, 'UTF-8'); ?></td>
                  <td><span class="status <?php echo $auction['status'] === 'active' ? '' : 'closed'; ?>"><?php echo htmlspecialchars(ucfirst((string) $auction['status']), ENT_QUOTES, 'UTF-8'); ?></span></td>
                  <td><a class="link" href="<?php echo url('seller/manage-bids.php?id=' . (int) $auction['id']); ?>">View bids →</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <aside class="card pad">
          <?php if ($selectedAuction): ?>
            <h2><?php echo htmlspecialchars($selectedAuction['product_name'], ENT_QUOTES, 'UTF-8'); ?></h2>
            <div class="product-icon"><img src="<?php echo htmlspecialchars(url($selectedAuction['image_path'] ?: 'assets/techhub-logo.jpg'), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($selectedAuction['product_name'], ENT_QUOTES, 'UTF-8'); ?>"></div>
            <div class="summary">Starting bid: ₱<?php echo number_format((float) $selectedAuction['starting_bid']); ?><br>Highest bid: <strong>₱<?php echo number_format((float) $selectedAuction['current_bid']); ?></strong><br>Closes: <?php echo htmlspecialchars(date('M d, Y g:i A', strtotime((string) $selectedAuction['ends_at'])), ENT_QUOTES, 'UTF-8'); ?><br>Status: <?php echo htmlspecialchars(ucfirst((string) $selectedAuction['status']), ENT_QUOTES, 'UTF-8'); ?></div>
            <?php if (in_array($selectedAuction['status'], ['active', 'paused'], true)): ?>
              <form method="post" action="<?php echo htmlspecialchars(url('seller/manage-bids.php?id=' . $selectedId), ENT_QUOTES, 'UTF-8'); ?>" onsubmit="return confirm('End this auction?');">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <input type="hidden" name="id" value="<?php echo $selectedId; ?>">
                <input type="hidden" name="action" value="end">
                <button class="btn btn-danger" type="submit" style="margin-top:14px;">End auction</button>
              </form>
            <?php endif; ?>
          <?php else: ?>
            <h2>Auction Details</h2><p class="help">Choose an auction from the list to see its bidder activity and management options.</p>
          <?php endif; ?>
        </aside>
      </div>
      <?php if ($selectedAuction): ?>
        <h2 style="font-size:15px;margin:8px 0 12px;">Bid history — <?php echo htmlspecialchars($selectedAuction['product_name'], ENT_QUOTES, 'UTF-8'); ?></h2>
        <div class="card">
          <table>
            <thead><tr><th>Bidder</th><th>Bid amount</th><th>Placed</th><th>Result</th></tr></thead>
            <tbody>
              <?php foreach ($history as $index => $bid): ?>
                <tr>
                  <td><?php echo htmlspecialchars($bid['bidder_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                  <td>₱<?php echo number_format((float) $bid['amount']); ?></td>
                  <td><?php echo htmlspecialchars(date('M d, Y g:i A', strtotime((string) $bid['created_at'])), ENT_QUOTES, 'UTF-8'); ?></td>
                  <td><?php echo $index === 0 ? 'Highest bid' : 'Bid received'; ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$history): ?><tr><td colspan="4">No bids were found for this auction.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </main>
    <?php include '../includes/seller-footer.php'; ?>
  </div>
</body>
</html>
