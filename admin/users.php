<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/admin-service.php';
$currentUser = require_role('admin');
$activeAdminPage = 'users';

$userView = $_GET['view'] ?? 'buyers';
if (!in_array($userView, ['buyers', 'sellers', 'activity'], true)) { $userView = 'buyers'; }
$roleFilter = $userView === 'sellers' ? 'seller' : ($userView === 'buyers' ? 'buyer' : null);

$notice = get_flash('admin_users_notice') ?? '';
$error = '';
$sellerForm = [
    'full_name' => '',
    'shop_name' => '',
    'email' => '',
    'phone' => '',
    'status' => 'active',
];
if (is_post()) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please refresh and try again.';
    } elseif (($_POST['form_action'] ?? '') === 'create_seller') {
        $sellerForm['full_name'] = trim((string) ($_POST['full_name'] ?? ''));
        $sellerForm['shop_name'] = trim((string) ($_POST['shop_name'] ?? ''));
        $sellerForm['email'] = trim((string) ($_POST['email'] ?? ''));
        $sellerForm['phone'] = trim((string) ($_POST['phone'] ?? ''));
        $sellerForm['status'] = (string) ($_POST['status'] ?? 'active');
        $password = (string) ($_POST['password'] ?? '');

        $res = create_seller_account_admin(
            (int) $currentUser['id'],
            $sellerForm['full_name'],
            $sellerForm['shop_name'],
            $sellerForm['email'],
            $password,
            $sellerForm['phone'],
            $sellerForm['status']
        );
        if ($res['ok'] && $res['user']) {
            set_flash('admin_users_notice', 'Seller account created.');
            redirect('admin/users.php?view=sellers&user=' . (int) $res['user']['id']);
        }
        $error = $res['error'];
    } else {
        $targetId = (int) ($_POST['user_id'] ?? 0);
        $newStatus = (string) ($_POST['user_status'] ?? '');
        $res = update_user_status_admin((int) $currentUser['id'], $targetId, $newStatus);
        if ($res['ok']) {
            set_flash('admin_users_notice', 'Account status updated.');
            redirect('admin/users.php?view=' . urlencode($userView) . '&user=' . $targetId);
        }
        $error = $res['error'];
    }
}

$users = get_all_users_admin($roleFilter);
$selectedUserId = (int) ($_GET['user'] ?? 0);
$selectedUser = null;
foreach ($users as $u) {
    if ((int) $u['id'] === $selectedUserId) { $selectedUser = $u; break; }
}
$activityLogs = get_recent_activity_logs(20);
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Manage Users</title>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/admin-layout.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head><body>
<?php include '../includes/admin-layout.php'; ?>
<h1>Manage Users</h1>
<p class="admin-subtitle">Review buyer and seller accounts and manage account status.</p>
<?php if ($notice): ?><div class="admin-notice" role="status"><?php echo e($notice); ?></div><?php endif; ?>
<?php if ($error): ?><div class="admin-notice" role="alert"><?php echo e($error); ?></div><?php endif; ?>
<?php if ($selectedUser): ?>
<div class="admin-card" style="margin-bottom:18px;">
  <h2>Account details: <?php echo e($selectedUser['full_name']); ?></h2>
  <p><strong>Email:</strong> <?php echo e($selectedUser['email']); ?> · <strong>Role:</strong> <?php echo e(ucfirst($selectedUser['role'])); ?><?php if (!empty($selectedUser['shop_name'])): ?> · <strong>Shop:</strong> <?php echo e($selectedUser['shop_name']); ?><?php endif; ?> · <strong>Status:</strong> <?php echo e(ucfirst($selectedUser['status'])); ?></p>
  <form method="post" action="<?php echo htmlspecialchars(url('admin/users.php?view=' . urlencode($userView)), ENT_QUOTES, 'UTF-8'); ?>">
    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
    <input type="hidden" name="user_id" value="<?php echo (int) $selectedUser['id']; ?>">
    <div class="admin-form-field">
      <label for="user-status">Account status</label>
      <select id="user-status" name="user_status">
        <?php foreach (['active', 'pending', 'suspended'] as $st): ?>
          <option value="<?php echo $st; ?>"<?php echo $selectedUser['status'] === $st ? ' selected' : ''; ?>><?php echo ucfirst($st); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button class="admin-action" type="submit">Update account status</button>
  </form>
</div>
<?php endif; ?>
<nav class="admin-tabs" aria-label="User management views">
  <a href="<?php echo url('admin/users.php?view=buyers'); ?>"<?php echo $userView === 'buyers' ? ' aria-current="page"' : ''; ?>>Buyers</a>
  <a href="<?php echo url('admin/users.php?view=sellers'); ?>"<?php echo $userView === 'sellers' ? ' aria-current="page"' : ''; ?>>Sellers</a>
  <a href="<?php echo url('admin/users.php?view=activity'); ?>"<?php echo $userView === 'activity' ? ' aria-current="page"' : ''; ?>>Activity logs</a>
</nav>
<?php if ($userView === 'sellers'): ?>
<section class="admin-card" style="margin-bottom:18px;" aria-labelledby="create-seller-heading">
  <h2 id="create-seller-heading" style="margin-bottom:10px;">Create Seller Account</h2>
  <form method="post" action="<?php echo htmlspecialchars(url('admin/users.php?view=sellers'), ENT_QUOTES, 'UTF-8'); ?>">
    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
    <input type="hidden" name="form_action" value="create_seller">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;">
      <div class="admin-form-field">
        <label for="seller-full-name">Owner / Full Name</label>
        <input id="seller-full-name" name="full_name" type="text" value="<?php echo e($sellerForm['full_name']); ?>" required>
      </div>
      <div class="admin-form-field">
        <label for="seller-shop-name">Shop Name</label>
        <input id="seller-shop-name" name="shop_name" type="text" value="<?php echo e($sellerForm['shop_name']); ?>" required>
      </div>
      <div class="admin-form-field">
        <label for="seller-email">Email</label>
        <input id="seller-email" name="email" type="email" value="<?php echo e($sellerForm['email']); ?>" required>
      </div>
      <div class="admin-form-field">
        <label for="seller-password">Temporary Password (min 8 chars)</label>
        <input id="seller-password" name="password" type="password" minlength="8" required>
      </div>
      <div class="admin-form-field">
        <label for="seller-phone">Contact Phone (optional)</label>
        <input id="seller-phone" name="phone" type="text" value="<?php echo e($sellerForm['phone']); ?>">
      </div>
      <div class="admin-form-field">
        <label for="seller-status">Initial Status</label>
        <select id="seller-status" name="status">
          <?php foreach (['active', 'pending', 'suspended'] as $st): ?>
            <option value="<?php echo $st; ?>"<?php echo $sellerForm['status'] === $st ? ' selected' : ''; ?>><?php echo ucfirst($st); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <button class="admin-action" type="submit" style="margin-top:10px;">Create seller account</button>
  </form>
</section>
<?php endif; ?>
<?php if ($userView !== 'activity'): ?>
<section aria-labelledby="user-list-heading">
<h2 id="user-list-heading" style="margin:0 0 12px;font-size:17px;">Users</h2>
<div class="admin-table-wrap"><table class="admin-table">
<thead><tr><th>User</th><th>User type</th><th>Last login</th><th>Status</th><th>Action</th></tr></thead>
<tbody>
<?php if (!$users): ?><tr><td colspan="5">No accounts found for this view.</td></tr><?php endif; ?>
<?php foreach ($users as $user): ?>
<tr>
  <td><?php echo e($user['full_name']); ?><?php if (!empty($user['shop_name'])): ?> <small style="color:#2e8b57;">(<?php echo e($user['shop_name']); ?>)</small><?php endif; ?><br><small><?php echo e($user['email']); ?></small></td>
  <td><?php echo e(ucfirst($user['role'])); ?></td>
  <td><?php echo $user['last_login_at'] ? e(date('M d, Y H:i', strtotime((string) $user['last_login_at']))) : 'Never'; ?></td>
  <td><span class="admin-badge<?php echo $user['status'] === 'active' ? '' : ' pending'; ?>"><?php echo e(ucfirst($user['status'])); ?></span></td>
  <td><a class="admin-link" href="<?php echo url('admin/users.php?view=' . urlencode($userView) . '&user=' . (int) $user['id']); ?>">View account →</a></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
</section>
<?php else: ?>
<section class="admin-card" aria-labelledby="activity-log-heading">
  <h2 id="activity-log-heading">Activity logs</h2>
  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead><tr><th>Actor</th><th>Action</th><th>Summary</th><th>Date / time</th></tr></thead>
      <tbody>
      <?php if (!$activityLogs): ?><tr><td colspan="4">No activity logs recorded yet.</td></tr><?php endif; ?>
      <?php foreach ($activityLogs as $log): ?>
        <tr><td><?php echo e($log['actor_name'] ?? 'System'); ?></td><td><?php echo e($log['action_key']); ?></td><td><?php echo e($log['summary']); ?></td><td><?php echo e(date('M d, Y H:i', strtotime((string) $log['created_at']))); ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php endif; ?>
<?php include '../includes/admin-layout-end.php'; ?>
</body></html>
