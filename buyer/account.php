<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
$currentUser = require_role('buyer');

$user = [
  'name'    => (string) $currentUser['full_name'],
  'email'   => (string) $currentUser['email'],
  'phone'   => (string) ($currentUser['phone'] ?? ''),
  'address' => (string) ($currentUser['address'] ?? ''),
];
$accountView = $_GET['view'] ?? 'manage';
if (!in_array($accountView, ['profile', 'manage'], true)) {
  $accountView = 'manage';
}
$profileStatus = get_flash('buyer_account_notice') ?? '';
$profileError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $user['name'] = trim((string) ($_POST['name'] ?? ''));
  $user['email'] = trim((string) ($_POST['email'] ?? ''));
  $user['phone'] = trim((string) ($_POST['phone'] ?? ''));
  $user['address'] = trim((string) ($_POST['address'] ?? ''));
  if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    $profileError = 'Your session expired. Please refresh and try again.';
  } else {
    $res = update_buyer_account((int) $currentUser['id'], $user['name'], $user['email'], $user['phone'], $user['address']);
    if ($res['ok']) {
      set_flash('buyer_account_notice', 'Profile updated.');
      redirect('buyer/account.php?view=manage');
    }
    $profileError = $res['error'];
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Your Account</title>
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
  .account-card { background: #fff; border-radius: 8px; padding: 32px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 24px; }
  .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px 24px; margin-bottom: 24px; }
  .form-field label { display: block; font-size: 12px; font-weight: bold; color: #333; margin-bottom: 6px; }
  .form-field input { width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; background: #f7f7f7; outline: none; }
  .form-field input:focus { border-color: #2e8b57; background: #fff; }
  .btn-row { display: flex; gap: 12px; align-items: center; }
  .btn-save { background-color: #1f3d2b; color: #fff; border: none; padding: 10px 22px; border-radius: 4px; font-size: 13px; font-weight: bold; cursor: pointer; }
  .btn-cancel { background: #fff; border: 1px solid #ddd; color: #333; padding: 10px 22px; border-radius: 4px; font-size: 13px; cursor: pointer; }
  .activity-card { background: #fff; border-radius: 8px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 24px; }
  .activity-card h3 { font-size: 16px; margin-bottom: 14px; }
  .activity-links { display: flex; gap: 12px; flex-wrap: wrap; }
  .activity-link { padding: 10px 16px; border: 1px solid #ddd; border-radius: 6px; font-size: 13px; text-decoration: none; color: #333; background: #fafafa; }
  .activity-link:hover { border-color: #2e8b57; color: #2e8b57; }
  .save-note { display: block; min-height: 18px; margin-top: 12px; color: #2e8b57; font-size: 12px; }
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
    <div class="breadcrumb">Home / Account</div>
    <h1 class="page-title">Your account</h1>
    <p class="page-sub">Manage your profile and review your account activity.</p>

    <div class="tabs">
      <a href="<?php echo url('buyer/account.php?view=profile'); ?>" class="tab <?php echo $accountView === 'profile' ? 'active' : ''; ?>"<?php echo $accountView === 'profile' ? ' aria-current="page"' : ''; ?>>Profile</a>
      <a href="<?php echo url('buyer/account.php?view=manage'); ?>" class="tab <?php echo $accountView === 'manage' ? 'active' : ''; ?>"<?php echo $accountView === 'manage' ? ' aria-current="page"' : ''; ?>>Manage profile</a>
    </div>

    <?php if ($accountView === 'manage'): ?>
      <form class="account-card" id="buyer-profile-form" method="post" action="<?php echo htmlspecialchars(url('buyer/account.php?view=manage'), ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <div class="form-grid">
          <div class="form-field"><label for="profile-name">Name</label><input id="profile-name" name="name" type="text" value="<?php echo htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8'); ?>" required></div>
          <div class="form-field"><label for="profile-email">Email</label><input id="profile-email" name="email" type="email" value="<?php echo htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'); ?>" required></div>
          <div class="form-field"><label for="profile-phone">Phone</label><input id="profile-phone" name="phone" type="text" value="<?php echo htmlspecialchars($user['phone'], ENT_QUOTES, 'UTF-8'); ?>"></div>
          <div class="form-field"><label for="profile-address">Address</label><input id="profile-address" name="address" type="text" value="<?php echo htmlspecialchars($user['address'], ENT_QUOTES, 'UTF-8'); ?>"></div>
        </div>
        <div class="btn-row">
          <button class="btn-save" type="submit" id="save-profile">Save profile</button>
          <button class="btn-cancel" type="reset" id="cancel-profile">Cancel changes</button>
        </div>
        <p class="save-note" id="profile-status" role="status" aria-live="polite"<?php echo $profileError !== '' ? ' style="color:#c9302c;"' : ''; ?>><?php echo e($profileError !== '' ? $profileError : $profileStatus); ?></p>
      </form>
    <?php else: ?>
      <section class="account-card" aria-label="Buyer profile">
        <div class="form-grid">
          <div class="form-field"><label>Name</label><p><?php echo htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8'); ?></p></div>
          <div class="form-field"><label>Email</label><p><?php echo htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'); ?></p></div>
          <div class="form-field"><label>Phone</label><p><?php echo htmlspecialchars($user['phone'], ENT_QUOTES, 'UTF-8'); ?></p></div>
          <div class="form-field"><label>Address</label><p><?php echo htmlspecialchars($user['address'], ENT_QUOTES, 'UTF-8'); ?></p></div>
        </div>
      </section>
    <?php endif; ?>

    <div class="activity-card">
      <h3>Buyer activity</h3>
      <div class="activity-links">
        <a href="<?php echo url('buyer/orders.php'); ?>" class="activity-link">Orders →</a>
        <a href="<?php echo url('buyer/bidding.php'); ?>" class="activity-link">My bids → Bidding</a>
        <a href="<?php echo url('buyer/trading.php'); ?>" class="activity-link">My trades → Trading</a>
      </div>
    </div>

  </div>

  <?php include '../includes/buyer-footer.php'; ?>
  <script>
    if (document.getElementById('buyer-profile-form')) {
    const profileForm = document.getElementById('buyer-profile-form');
    const profileStatus = document.getElementById('profile-status');
    document.getElementById('cancel-profile').addEventListener('click', function () {
      profileStatus.textContent = 'Profile changes were discarded.';
    });
    profileForm.addEventListener('input', function () {
      profileStatus.textContent = '';
    });
    }
  </script>
</body>
</html>