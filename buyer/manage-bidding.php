<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/auction-service.php';
$currentUser = require_role('buyer');
$buyerId = (int) $currentUser['id'];
$myBids = get_buyer_bids($buyerId);
$availableBids = get_active_auctions();

$view = $_GET['view'] ?? 'manage';
if (!in_array($view, ['manage', 'activities'], true)) {
    $view = 'manage';
}

$selectedId = (int) (is_post() ? ($_POST['id'] ?? 0) : ($_GET['id'] ?? ($myBids[0]['auction_id'] ?? 0)));
$selectedBid = null;
foreach ($myBids as $bid) {
    if ((int) $bid['auction_id'] === $selectedId) {
        $selectedBid = $bid;
        break;
    }
}
$selectedAuction = $selectedId > 0 ? get_auction_by_id($selectedId) : null;

$error = '';
$notice = get_flash('buyer_manage_bid_notice') ?? '';
$amount = $_POST['amount'] ?? '';
if (is_post()) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please refresh and try again.';
    } elseif (!$selectedAuction || $selectedAuction['status'] !== 'active') {
        $error = 'This bid cannot be updated because its auction is no longer active.';
    } else {
        $newAmount = filter_var($amount, FILTER_VALIDATE_INT);
        if ($newAmount === false) {
            $error = 'Enter a valid bid amount.';
        } else {
            $res = place_bid($buyerId, $selectedId, (int) $newAmount);
            if ($res['ok']) {
                set_flash('buyer_manage_bid_notice', 'New bid of ₱' . number_format((int) $newAmount) . ' placed.');
                redirect('buyer/manage-bidding.php?id=' . $selectedId);
            }
            $error = $res['error'];
        }
    }
}

$activities = [];
foreach ($myBids as $b) {
    $isAct = $b['auction_status'] === 'active';
    $isLead = (float) $b['my_highest_bid'] >= (float) $b['current_bid'];
    $st = !$isAct ? ($b['winner_user_id'] == $buyerId ? 'Won' : 'Closed') : ($isLead ? 'Active' : 'Outbid');
    $activities[] = [
        'icon' => $st === 'Active' || $st === 'Won' ? '✓' : ($st === 'Outbid' ? '⚠' : '×'),
        'title' => 'Bid ₱' . number_format((float) $b['my_highest_bid']) . ' - ' . $b['product_name'],
        'time' => date('M d, Y g:i A', strtotime((string) $b['ends_at'])),
        'status' => $st,
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Manage Bidding</title>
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
  .notice { padding: 11px 14px; border-radius: 5px; font-size: 12px; line-height: 1.5; margin-bottom: 16px; }
  .notice.info { background: #e6f2ec; color: #2e8b57; border: 1px solid #b8dcc8; }
  .notice.error { background: #fbeaea; color: #c9302c; border: 1px solid #f5c6cb; }
  .tabs { display: flex; gap: 8px; margin-bottom: 16px; flex-wrap: wrap; }
  .tab { display: inline-block; padding: 8px 14px; font-size: 12px; border-radius: 4px; background: #fff; border: 1px solid #e0e0e0; color: #333; text-decoration: none; }
  .tab.active { background: #1f3d2b; border-color: #1f3d2b; color: #fff; }
  .manage-grid { display: grid; grid-template-columns: minmax(0, 2.5fr) minmax(230px, .85fr); gap: 18px; align-items: start; }
  .table-card, .side-card, .activity-card { background: #fff; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,.05); overflow: hidden; }
  table { width: 100%; border-collapse: collapse; font-size: 12px; }
  thead { background: #1f3d2b; color: #fff; }
  th { text-align: left; padding: 12px; font-size: 11px; }
  td { padding: 12px; border-bottom: 1px solid #eee; }
  tbody tr:last-child td { border-bottom: 0; }
  .badge { display: inline-block; padding: 3px 9px; border-radius: 10px; font-size: 10px; white-space: nowrap; }
  .active-badge { color: #2e8b57; background: #e6f2ec; }
  .outbid-badge { color: #a77300; background: #fdf3dc; }
  .closed-badge { color: #777; background: #eee; }
  .link { color: #2e8b57; text-decoration: none; font-size: 11px; }
  .section-title { font-size: 14px; margin: 20px 0 10px; }
  .activity-card { display: flex; align-items: center; gap: 12px; padding: 12px 14px; margin-bottom: 8px; }
  .activity-icon { width: 22px; font-size: 17px; font-weight: bold; color: #2e8b57; text-align: center; }
  .activity-icon.outbid { color: #f0a500; }
  .activity-icon.closed { color: #8562c4; }
  .activity-copy { flex: 1; }
  .activity-copy strong { display: block; font-size: 12px; margin-bottom: 3px; }
  .activity-copy small { color: #888; font-size: 10px; }
  .side-card { padding: 18px; }
  .side-card h2 { font-size: 15px; margin-bottom: 14px; }
  .product-heading { display: flex; gap: 10px; align-items: center; margin-bottom: 12px; }
  .product-icon { width: 46px; height: 46px; border-radius: 6px; background: #eee; display: grid; place-items: center; font-size: 23px; overflow: hidden; }
  .product-icon img { width: 100%; height: 100%; object-fit: contain; }
  .product-heading strong { display: block; font-size: 12px; margin-bottom: 3px; }
  .product-heading small { display: block; font-size: 10px; color: #666; margin-top: 2px; }
  .green-text { color: #2e8b57; font-weight: bold; }
  .auction-note { background: #fdf3dc; border: 1px solid #f2d890; color: #9b710c; border-radius: 5px; padding: 9px; font-size: 10px; line-height: 1.5; margin: 10px 0; }
  .field label { display: block; font-size: 11px; font-weight: bold; margin: 12px 0 6px; }
  .field input { width: 100%; border: 1px solid #ddd; border-radius: 4px; padding: 9px; font-size: 12px; background: #f7f7f7; }
  .btn { display: block; width: 100%; margin-top: 9px; padding: 10px; text-align: center; border: 0; border-radius: 4px; background: #1f3d2b; color: #fff; text-decoration: none; font-size: 12px; font-weight: bold; cursor: pointer; }
  .side-note { color: #888; font-size: 9px; line-height: 1.5; margin-top: 9px; }
  .empty-card { background: #fff; border-radius: 8px; padding: 24px; color: #666; font-size: 13px; }
  .footer { background: #1f3d2b; color: #fff; padding: 36px 40px; display: flex; justify-content: space-between; gap: 32px; }
  .footer-col h4 { font-size: 13px; margin-bottom: 12px; }
  .footer-col a, .footer-col p { display: block; color: #cfd8d2; font-size: 12px; text-decoration: none; margin-bottom: 7px; }
  @media (max-width: 760px) { .header, .nav { padding-left: 18px; padding-right: 18px; } .nav { flex-wrap: wrap; gap: 14px; } .wrapper { padding: 24px 18px; } .manage-grid { grid-template-columns: 1fr; } .table-card { overflow-x: auto; } table { min-width: 540px; } .footer { flex-wrap: wrap; padding: 28px 18px; } }
</style>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/buyer-header.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body>
  <?php include '../includes/buyer-header.php'; ?>
  <main class="wrapper">
    <div class="breadcrumb">Home / Profile / Manage bidding</div>
    <h1 class="page-title">Manage Bidding</h1>
    <p class="page-sub">View bids, manage ongoing bids and review your bidding activities.</p>
    <?php if ($error): ?><div class="notice error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
    <?php if ($notice): ?><div class="notice info"><?php echo htmlspecialchars($notice, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
    <div class="tabs">
      <a href="<?php echo url('buyer/bidding.php'); ?>" class="tab">View bids</a>
      <a href="<?php echo url('buyer/manage-bidding.php'); ?>" class="tab <?php echo $view === 'manage' ? 'active' : ''; ?>">Manage bidding</a>
      <a href="<?php echo url('buyer/manage-bidding.php?view=activities'); ?>" class="tab <?php echo $view === 'activities' ? 'active' : ''; ?>">Bidding activities</a>
    </div>
    <?php if ($view === 'activities'): ?>
      <h2 class="section-title">Bidding Activities</h2>
      <?php foreach ($activities as $activity): ?>
        <div class="activity-card">
          <div class="activity-icon <?php echo strtolower($activity['status']); ?>"><?php echo htmlspecialchars($activity['icon'], ENT_QUOTES, 'UTF-8'); ?></div>
          <div class="activity-copy"><strong><?php echo htmlspecialchars($activity['title'], ENT_QUOTES, 'UTF-8'); ?></strong><small><?php echo htmlspecialchars($activity['time'], ENT_QUOTES, 'UTF-8'); ?></small></div>
          <span class="badge <?php echo strtolower($activity['status']); ?>-badge"><?php echo htmlspecialchars($activity['status'], ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="manage-grid">
        <div>
          <div class="table-card">
            <table>
              <thead><tr><th>Product</th><th>Your bid</th><th>Status</th><th>Action</th></tr></thead>
              <tbody>
                <?php if (!$myBids): ?><tr><td colspan="4">You have not placed any bids yet.</td></tr><?php endif; ?>
                <?php foreach ($myBids as $bid): ?>
                  <?php
                    $isAct = $bid['auction_status'] === 'active';
                    $isLead = (float) $bid['my_highest_bid'] >= (float) $bid['current_bid'];
                    $st = !$isAct ? ($bid['winner_user_id'] == $buyerId ? 'Won' : 'Closed') : ($isLead ? 'Active' : 'Outbid');
                    $badge = strtolower($st) . '-badge';
                  ?>
                  <tr>
                    <td><?php echo htmlspecialchars($bid['product_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>₱<?php echo number_format((float) $bid['my_highest_bid']); ?></td>
                    <td><span class="badge <?php echo $badge; ?>"><?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?></span></td>
                    <td><a class="link" href="<?php echo url('buyer/manage-bidding.php?id=' . (int) $bid['auction_id']); ?>">Manage →</a></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <h2 class="section-title">Bidding Activities</h2>
          <?php foreach ($activities as $activity): ?>
            <div class="activity-card">
              <div class="activity-icon <?php echo strtolower($activity['status']); ?>"><?php echo htmlspecialchars($activity['icon'], ENT_QUOTES, 'UTF-8'); ?></div>
              <div class="activity-copy"><strong><?php echo htmlspecialchars($activity['title'], ENT_QUOTES, 'UTF-8'); ?></strong><small><?php echo htmlspecialchars($activity['time'], ENT_QUOTES, 'UTF-8'); ?></small></div>
              <span class="badge <?php echo strtolower($activity['status']); ?>-badge"><?php echo htmlspecialchars($activity['status'], ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
          <?php endforeach; ?>
        </div>
        <aside class="side-card">
          <h2>Manage Bidding</h2>
          <?php if ($selectedBid && $selectedAuction && $selectedAuction['status'] === 'active'): ?>
            <?php $curAmt = (int) round((float) $selectedAuction['current_bid']); ?>
            <div class="product-heading">
              <div class="product-icon"><img src="<?php echo htmlspecialchars(url($selectedBid['image_path'] ?: 'assets/techhub-logo.jpg'), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($selectedBid['product_name'], ENT_QUOTES, 'UTF-8'); ?>"></div>
              <div><strong><?php echo htmlspecialchars($selectedBid['product_name'], ENT_QUOTES, 'UTF-8'); ?></strong><small>Your bid: <span class="green-text">₱<?php echo number_format((float) $selectedBid['my_highest_bid']); ?></span></small><small>Highest bid: <span class="green-text">₱<?php echo number_format($curAmt); ?></span></small></div>
            </div>
            <div class="auction-note"><?php echo ui_icon('alert', 14); ?> &nbsp; Current highest bid: ₱<?php echo number_format($curAmt); ?>. Auction closes <?php echo htmlspecialchars(date('M d, Y g:i A', strtotime((string) $selectedAuction['ends_at'])), ENT_QUOTES, 'UTF-8'); ?>.</div>
            <form method="post" action="<?php echo htmlspecialchars(url('buyer/manage-bidding.php?id=' . $selectedId), ENT_QUOTES, 'UTF-8'); ?>">
              <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
              <input type="hidden" name="id" value="<?php echo $selectedId; ?>">
              <div class="field">
                <label for="amount">Update your bid</label>
                <input id="amount" type="number" name="amount" min="<?php echo $curAmt + 100; ?>" step="100" value="<?php echo htmlspecialchars((string) $amount, ENT_QUOTES, 'UTF-8'); ?>" placeholder="₱<?php echo number_format($curAmt + 100); ?>" required>
              </div>
              <button class="btn" type="submit">Update Bid</button>
            </form>
          <?php elseif ($selectedBid): ?>
            <div class="product-heading"><div class="product-icon"><img src="<?php echo htmlspecialchars(url($selectedBid['image_path'] ?: 'assets/techhub-logo.jpg'), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($selectedBid['product_name'], ENT_QUOTES, 'UTF-8'); ?>"></div><div><strong><?php echo htmlspecialchars($selectedBid['product_name'], ENT_QUOTES, 'UTF-8'); ?></strong><small>Status: <?php echo htmlspecialchars(ucfirst((string) $selectedBid['auction_status']), ENT_QUOTES, 'UTF-8'); ?></small></div></div>
            <div class="auction-note">This bidding activity is closed and cannot be updated.</div>
          <?php else: ?>
            <p class="side-note">Choose an active bid from the table to view or update it.</p>
          <?php endif; ?>
        </aside>
      </div>
    <?php endif; ?>
  </main>
  <?php include '../includes/buyer-footer.php'; ?>
</body>
</html>
