<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/trade-service.php';
require_once __DIR__ . '/../includes/services/product-service.php';
$currentUser = require_role('seller');
$sellerId = (int) $currentUser['id'];
$sellerTradeOffers = get_seller_trade_offers($sellerId);
$sellerTradeListings = get_seller_trade_listings($sellerId);
$sellerActiveProducts = get_seller_products($sellerId, 'active');

$view = $_GET['view'] ?? 'offers';
if (!in_array($view, ['offers', 'status', 'listings'], true)) {
  $view = 'offers';
}
$selectedId = (int) (is_post() ? ($_POST['id'] ?? 0) : ($_GET['id'] ?? ($sellerTradeOffers[0]['id'] ?? 0)));
$selectedOffer = null;
$notice = get_flash('seller_trade_notice') ?? '';
$error = '';
$formProductSlug = '';
$formLookingFor = '';
$formDescription = '';
if (is_post()) {
  $action = (string) ($_POST['action'] ?? '');
  if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    $error = 'Your session expired. Please refresh and try again.';
  } elseif ($action === 'create_listing') {
    $view = 'listings';
    $formProductSlug = trim((string) ($_POST['product_slug'] ?? ''));
    $formLookingFor = trim((string) ($_POST['looking_for'] ?? ''));
    $formDescription = trim((string) ($_POST['description'] ?? ''));
    $res = create_trade_listing($sellerId, $formProductSlug, $formLookingFor, $formDescription);
    if ($res['ok']) {
      set_flash('seller_trade_notice', 'Trade listing published.');
      redirect('seller/trading.php?view=listings');
    }
    $error = $res['error'];
  } elseif ($action === 'close_listing') {
    $view = 'listings';
    $listingId = (int) ($_POST['listing_id'] ?? 0);
    $res = close_seller_trade_listing($sellerId, $listingId);
    if ($res['ok']) {
      set_flash('seller_trade_notice', 'Trade listing closed.');
      redirect('seller/trading.php?view=listings');
    }
    $error = $res['error'];
  } else {
    $res = respond_to_trade_offer($sellerId, $selectedId, $action);
    if ($res['ok']) {
      set_flash('seller_trade_notice', 'Trade offer ' . ($action === 'accept' ? 'accepted' : 'rejected') . '.');
      redirect('seller/trading.php?view=' . urlencode($view) . '&id=' . $selectedId);
    }
    $error = $res['error'];
  }
}
foreach ($sellerTradeOffers as $offer) {
  if ((int) $offer['id'] === $selectedId) {
    $selectedOffer = $offer;
    break;
  }
}
$badgeFor = function ($status) {
  return 'badge-' . strtolower($status);
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Seller Trading</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }
  body { background-color: #f5f3ef; color: #222; display: flex; min-height: 100vh; }
  .sidebar { width: 220px; background-color: #fff; border-right: 1px solid #e5e5e5; display: flex; flex-direction: column; flex-shrink: 0; }
  .sidebar .logo { padding: 24px; font-size: 22px; font-weight: bold; color: #1f3d2b; border-bottom: 1px solid #eee; }
  .sidebar .logo span { font-weight: normal; opacity: 0.6; }
  .sidebar-nav { padding: 20px 0; }
  .sidebar-nav a { display: block; padding: 12px 24px; font-size: 14px; color: #555; text-decoration: none; border-left: 3px solid transparent; }
  .sidebar-nav a:hover { background-color: #f9f9f9; color: #2e8b57; }
  .sidebar-nav a.active { background-color: #e6f2ec; color: #2e8b57; font-weight: bold; border-left-color: #2e8b57; }
  .main-content { flex: 1; display: flex; flex-direction: column; }
  .topbar { background-color: #fff; padding: 16px 40px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e5e5e5; }
  .topbar .home-link { font-size: 14px; color: #555; text-decoration: none; font-weight: bold; }
  .topbar .logout { font-size: 13px; color: #f0a500; text-decoration: none; font-weight: bold; }
  .content-area { padding: 40px; flex: 1; }
  .page-title { font-size: 32px; margin-bottom: 8px; }
  .page-sub { font-size: 14px; color: #666; margin-bottom: 24px; }
  .tabs { display: flex; gap: 8px; margin-bottom: 24px; }
  .tab { padding: 8px 18px; font-size: 13px; border-radius: 4px; background: #fff; border: 1px solid #e0e0e0; color: #333; cursor: pointer; text-decoration: none; }
  .tab.active { background: #1f3d2b; color: #fff; border-color: #1f3d2b; }
  .table-card { background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 24px; }
  table { width: 100%; border-collapse: collapse; font-size: 13px; }
  thead { background: #1f3d2b; color: #fff; }
  thead th { text-align: left; padding: 14px 16px; font-size: 12px; font-weight: bold; }
  tbody td { padding: 14px 16px; border-bottom: 1px solid #eee; color: #333; }
  tbody tr:last-child td { border-bottom: none; }
  .badge-pending { background: #fdf3dc; color: #b8860b; padding: 4px 10px; border-radius: 10px; font-size: 11px; }
  .badge-accepted { background: #e6f2ec; color: #2e8b57; padding: 4px 10px; border-radius: 10px; font-size: 11px; }
  .badge-rejected { background: #fbeaea; color: #c9302c; padding: 4px 10px; border-radius: 10px; font-size: 11px; }
  .detail-card { background: #fff; border-radius: 8px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
  .detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 24px; }
  .detail-box h4 { font-size: 14px; margin-bottom: 4px; }
  .detail-box p { font-size: 12px; color: #666; }
  .btn-accept { background-color: #1f3d2b; color: #fff; border: none; padding: 10px 20px; border-radius: 4px; font-size: 13px; font-weight: bold; cursor: pointer; margin-right: 10px; }
  .btn-reject { background: transparent; border: 1px solid #1f3d2b; color: #1f3d2b; padding: 10px 20px; border-radius: 4px; font-size: 13px; font-weight: bold; cursor: pointer; }
  .notice { padding: 12px 14px; border-radius: 5px; font-size: 12px; line-height: 1.5; margin-bottom: 16px; }
  .notice-info { background: #e6f2ec; color: #2e8b57; border: 1px solid #b8dcc8; }
  .notice-error { background: #fbeaea; color: #c9302c; border: 1px solid #f5c6cb; }
  .detail-box .value { color: #333; font-weight: bold; margin-bottom: 4px; }
  .detail-box .description { margin-top: 4px; }
  .table-link { color: #2e8b57; font-size: 12px; font-weight: bold; text-decoration: none; }
  @media (max-width: 800px) { .sidebar { width: 180px; } .content-area { padding: 24px 18px; overflow-x: auto; } .topbar { padding: 14px 18px; } table { min-width: 650px; } .detail-grid { grid-template-columns: 1fr; } }
</style>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/seller-layout.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body>
  <div class="sidebar">
    <div class="logo">TECH<span>HUB</span></div>
    <div class="sidebar-nav">
      <a href="<?php echo url('seller/dashboard.php'); ?>">Dashboard</a>
      <a href="<?php echo url('seller/products.php'); ?>">Product listing</a>
      <a href="<?php echo url('seller/product-details.php'); ?>">Product details</a>
      <a href="<?php echo url('seller/orders.php'); ?>">Orders</a>
      <a href="<?php echo url('seller/bidding.php'); ?>">Bidding</a>
      <a href="<?php echo url('seller/trading.php'); ?>" class="active">Trading</a>
      <a href="<?php echo url('seller/inventory.php'); ?>">Inventory</a>
      <a href="<?php echo url('seller/account.php'); ?>">Account</a>
    </div>
  </div>

  <div class="main-content">
    <div class="topbar">
      <a href="<?php echo url('seller/dashboard.php'); ?>" class="home-link">Dashboard</a>
      <form method="post" action="<?php echo htmlspecialchars(url('auth/logout.php'), ENT_QUOTES, 'UTF-8'); ?>" style="display:inline;margin:0;"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>"><button type="submit" class="logout" style="background:transparent;border:0;padding:0;cursor:pointer;font-family:inherit;">Log out</button></form>
    </div>

    <div class="content-area">
      <h1 class="page-title">Manage Trading</h1>
      <p class="page-sub">Review incoming offers for your products and manage their status.</p>
      <div class="tabs">
        <a href="<?php echo url('seller/trading.php?view=offers'); ?>" class="tab <?php echo $view === 'offers' ? 'active' : ''; ?>">View trade offers</a>
        <a href="<?php echo url('seller/trading.php?view=status'); ?>" class="tab <?php echo $view === 'status' ? 'active' : ''; ?>">Trade status</a>
        <a href="<?php echo url('seller/trading.php?view=listings'); ?>" class="tab <?php echo $view === 'listings' ? 'active' : ''; ?>">My trade listings</a>
      </div>
      <?php if ($notice): ?><div class="notice notice-info"><?php echo htmlspecialchars($notice, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
      <?php if ($error): ?><div class="notice notice-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>

      <?php if ($view === 'listings'): ?>
        <div class="detail-card" style="margin-bottom:24px;">
          <h3 style="font-size:16px; margin-bottom:14px;">Create Trade Listing</h3>
          <form method="post" action="<?php echo htmlspecialchars(url('seller/trading.php?view=listings'), ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <input type="hidden" name="action" value="create_listing">
            <div style="margin-bottom:14px;">
              <label for="product_slug" style="display:block;font-size:12px;font-weight:bold;margin-bottom:6px;">Active product</label>
              <select id="product_slug" name="product_slug" required style="width:100%;padding:10px 12px;border:1px solid #ddd;border-radius:4px;background:#f7f7f7;font-size:13px;">
                <option value="">Select an active product</option>
                <?php foreach ($sellerActiveProducts as $slug => $p): ?>
                  <option value="<?php echo htmlspecialchars($slug, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $formProductSlug === $slug ? ' selected' : ''; ?>><?php echo htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div style="margin-bottom:14px;">
              <label for="looking_for" style="display:block;font-size:12px;font-weight:bold;margin-bottom:6px;">Looking for</label>
              <input id="looking_for" name="looking_for" type="text" maxlength="255" value="<?php echo htmlspecialchars($formLookingFor, ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. iPad Air M2 or equivalent tablet" required style="width:100%;padding:10px 12px;border:1px solid #ddd;border-radius:4px;background:#f7f7f7;font-size:13px;">
            </div>
            <div style="margin-bottom:16px;">
              <label for="trade_description" style="display:block;font-size:12px;font-weight:bold;margin-bottom:6px;">Notes (optional)</label>
              <textarea id="trade_description" name="description" rows="3" maxlength="1000" placeholder="Add preferred condition or meetup details." style="width:100%;padding:10px 12px;border:1px solid #ddd;border-radius:4px;background:#f7f7f7;font-size:13px;"><?php echo htmlspecialchars($formDescription, ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>
            <button class="btn-accept" type="submit">Publish trade listing</button>
          </form>
        </div>

        <div class="table-card">
          <table>
            <thead><tr><th>Listing</th><th>Product</th><th>Looking for</th><th>Pending offers</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php if (!$sellerTradeListings): ?><tr><td colspan="6">You have not created any trade listings yet.</td></tr><?php endif; ?>
              <?php foreach ($sellerTradeListings as $tl): ?>
                <?php $tlStatus = ucfirst((string) $tl['status']); ?>
                <tr>
                  <td>#<?php echo (int) $tl['id']; ?></td>
                  <td><?php echo htmlspecialchars($tl['product_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars($tl['looking_for'], ENT_QUOTES, 'UTF-8'); ?></td>
                  <td><?php echo (int) $tl['pending_offers_count']; ?></td>
                  <td><span class="badge-<?php echo $tl['status'] === 'open' ? 'accepted' : 'pending'; ?>"><?php echo htmlspecialchars($tlStatus, ENT_QUOTES, 'UTF-8'); ?></span></td>
                  <td>
                    <?php if (in_array($tl['status'], ['open', 'paused'], true)): ?>
                      <form method="post" action="<?php echo htmlspecialchars(url('seller/trading.php?view=listings'), ENT_QUOTES, 'UTF-8'); ?>" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                        <input type="hidden" name="action" value="close_listing">
                        <input type="hidden" name="listing_id" value="<?php echo (int) $tl['id']; ?>">
                        <button class="btn-reject" type="submit" style="padding:6px 12px;font-size:11px;">Close listing</button>
                      </form>
                    <?php else: ?>
                      <span style="color:#888;font-size:12px;">Closed</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>

      <div class="table-card">
        <table>
          <thead><tr><th>Trade</th><th>Your product</th><th>Offered item</th><th>Buyer</th><th>Trade status</th><th>Action</th></tr></thead>
          <tbody>
            <?php if (!$sellerTradeOffers): ?><tr><td colspan="6">No incoming trade offers yet.</td></tr><?php endif; ?>
            <?php foreach ($sellerTradeOffers as $offer): ?>
              <?php $st = ucfirst((string) $offer['status']); ?>
              <tr>
                <td>#<?php echo (int) $offer['id']; ?></td>
                <td><?php echo htmlspecialchars($offer['product_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($offer['offered_item_text'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($offer['buyer_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><span class="<?php echo $badgeFor($st); ?>"><?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?></span></td>
                <td><a class="table-link" href="<?php echo url('seller/trading.php?view=' . urlencode($view) . '&id=' . (int) $offer['id']); ?>">View details →</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="detail-card">
        <?php if ($selectedOffer): ?>
          <?php $selSt = ucfirst((string) $selectedOffer['status']); ?>
          <h3 style="font-size:16px; margin-bottom:16px;">Trade offer #<?php echo (int) $selectedOffer['id']; ?></h3>
          <div class="detail-grid">
            <div class="detail-box"><h4>Your product</h4><p class="value"><?php echo htmlspecialchars($selectedOffer['product_name'], ENT_QUOTES, 'UTF-8'); ?></p><p class="description">Looking for: <?php echo htmlspecialchars($selectedOffer['looking_for'], ENT_QUOTES, 'UTF-8'); ?></p></div>
            <div class="detail-box"><h4>Offered item</h4><p class="value"><?php echo htmlspecialchars($selectedOffer['offered_item_text'], ENT_QUOTES, 'UTF-8'); ?></p><p class="description">Item-for-item trade proposal</p></div>
          </div>
          <p style="font-size:12px; margin-bottom:8px;">Buyer: <strong><?php echo htmlspecialchars($selectedOffer['buyer_name'], ENT_QUOTES, 'UTF-8'); ?></strong></p>
          <p style="font-size:12px; color:#666; margin-bottom:12px;">Message: <?php echo htmlspecialchars($selectedOffer['message'] ?? 'No message', ENT_QUOTES, 'UTF-8'); ?></p>
          <p style="font-size:12px; margin-bottom:12px;">Trade status: <span class="<?php echo $badgeFor($selSt); ?>"><?php echo htmlspecialchars($selSt, ENT_QUOTES, 'UTF-8'); ?></span></p>
          <?php if ($selSt === 'Pending'): ?>
            <form method="post" action="<?php echo htmlspecialchars(url('seller/trading.php?view=' . urlencode($view) . '&id=' . (int) $selectedOffer['id']), ENT_QUOTES, 'UTF-8'); ?>" style="display:inline;">
              <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
              <input type="hidden" name="id" value="<?php echo (int) $selectedOffer['id']; ?>">
              <input type="hidden" name="action" value="accept">
              <button class="btn-accept" type="submit">Accept trade</button>
            </form>
            <form method="post" action="<?php echo htmlspecialchars(url('seller/trading.php?view=' . urlencode($view) . '&id=' . (int) $selectedOffer['id']), ENT_QUOTES, 'UTF-8'); ?>" style="display:inline;">
              <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
              <input type="hidden" name="id" value="<?php echo (int) $selectedOffer['id']; ?>">
              <input type="hidden" name="action" value="reject">
              <button class="btn-reject" type="submit">Reject trade</button>
            </form>
          <?php endif; ?>
        <?php else: ?>
          <h3 style="font-size:16px; margin-bottom:12px;">Trade offer details</h3>
          <p style="font-size:12px; color:#666;">Select an offer above to review both products and the buyer's message.</p>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
    <?php include '../includes/seller-footer.php'; ?>
  </div>
</body>
</html>