<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
$currentUser = require_role('seller');
$profile = get_seller_profile((int) $currentUser['id']);
$saveNotice = get_flash('seller_account_notice') ?? '';
$saveError = '';
$shopName = $profile['shop_name'] ?? $currentUser['full_name'];
$email = $currentUser['email'];
$phone = $profile['contact_phone'] ?? ($currentUser['phone'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $shopName = trim((string) ($_POST['shop_name'] ?? ''));
  $email = trim((string) ($_POST['email'] ?? ''));
  $phone = trim((string) ($_POST['phone'] ?? ''));
  if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    $saveError = 'Your session expired. Please refresh and try again.';
  } else {
    $res = update_seller_account((int) $currentUser['id'], $shopName, $email, $phone, (string) ($profile['description'] ?? ''));
    if ($res['ok']) {
      set_flash('seller_account_notice', 'Shop profile updated.');
      redirect('seller/account.php');
    }
    $saveError = $res['error'];
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Seller Account</title>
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
  .form-card { background: #fff; border-radius: 8px; padding: 32px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); max-width: 600px; }
  .form-row { margin-bottom: 20px; }
  .form-row label { display: block; font-size: 13px; font-weight: bold; margin-bottom: 6px; color: #333; }
  .form-row input { width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; background: #f7f7f7; outline: none; }
  .btn-save { background-color: #1f3d2b; color: #fff; border: none; padding: 12px 24px; border-radius: 4px; font-size: 14px; font-weight: bold; cursor: pointer; margin-top: 10px; }
  .demo-note { padding: 12px 14px; border: 1px solid #b8dcc8; border-radius: 5px; margin-bottom: 18px; background: #e6f2ec; color: #2e8b57; font-size: 12px; line-height: 1.5; }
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
      <a href="<?php echo url('seller/trading.php'); ?>">Trading</a>
      <a href="<?php echo url('seller/inventory.php'); ?>">Inventory</a>
      <a href="<?php echo url('seller/account.php'); ?>" class="active">Account</a>
    </div>
  </div>

  <div class="main-content">
    <div class="topbar">
      <a href="<?php echo url('seller/dashboard.php'); ?>" class="home-link">Dashboard</a>
      <div style="display:flex;align-items:center;gap:14px;">
        <a href="<?php echo url('index.php?switch=1'); ?>" class="home-link" style="font-size:13px;">Switch account</a>
        <form method="post" action="<?php echo htmlspecialchars(url('auth/logout.php'), ENT_QUOTES, 'UTF-8'); ?>" style="display:inline;margin:0;"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>"><button type="submit" class="logout" style="background:transparent;border:0;padding:0;cursor:pointer;font-family:inherit;">Log out</button></form>
      </div>
    </div>

    <div class="content-area">
      <h1 class="page-title">Account Settings</h1>
      <p class="page-sub">Manage your seller profile and shop details.</p>

      <?php if ($saveNotice): ?><div class="demo-note"><?php echo htmlspecialchars($saveNotice, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
      <?php if ($saveError): ?><div class="demo-note" style="background:#fbeaea;border-color:#f5c6cb;color:#c9302c;"><?php echo htmlspecialchars($saveError, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
      <div class="form-card">
        <form method="post" action="<?php echo htmlspecialchars(url('seller/account.php'), ENT_QUOTES, 'UTF-8'); ?>">
          <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
          <div class="form-row"><label for="shop-name">Shop Name</label><input id="shop-name" name="shop_name" type="text" value="<?php echo e($shopName); ?>" required></div>
          <div class="form-row"><label for="seller-email">Email Address</label><input id="seller-email" name="email" type="email" value="<?php echo e($email); ?>" required></div>
          <div class="form-row"><label for="seller-phone">Phone Number</label><input id="seller-phone" name="phone" type="text" value="<?php echo e($phone); ?>"></div>
          <button class="btn-save" type="submit">Save Changes</button>
        </form>
      </div>
    </div>
    <?php include '../includes/seller-footer.php'; ?>
  </div>
</body>
</html>