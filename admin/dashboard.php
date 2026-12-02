<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/admin-service.php';
$currentUser = require_role('admin');
$activeAdminPage = 'dashboard';
$stats = get_admin_dashboard_stats();
$activities = get_recent_activity_logs(8);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Admin Dashboard</title>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/admin-layout.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body>
<?php include '../includes/admin-layout.php'; ?>
      <p class="admin-breadcrumb">Admin / Dashboard</p>
      <h1>Dashboard</h1>
      <div class="admin-dashboard-grid">
        <a class="admin-dashboard-stat sales" href="<?php echo url('admin/reports.php?view=sales#sales-reports'); ?>">
          <h2>Recorded Order Value</h2>
          <strong>₱<?php echo number_format($stats['recorded_order_value']); ?></strong>
          <div class="admin-dashboard-bars" aria-hidden="true"><span style="--bar-height:35%"></span><span style="--bar-height:48%"></span><span style="--bar-height:42%"></span><span style="--bar-height:68%"></span><span style="--bar-height:60%"></span><span style="--bar-height:82%"></span><span style="--bar-height:100%"></span></div>
          <span class="admin-stat-note">Total recorded order value (non-cancelled)</span>
        </a>
        <a class="admin-dashboard-stat users" href="<?php echo url('admin/users.php'); ?>">
          <h2>User Statistics</h2>
          <strong><?php echo number_format($stats['total_users']); ?></strong>
          <span class="admin-stat-breakdown">Buyers: <strong><?php echo number_format($stats['buyers_count']); ?></strong><br>Sellers: <strong><?php echo number_format($stats['sellers_count']); ?></strong></span>
          <span class="admin-stat-distribution users-distribution" aria-hidden="true"><span></span><span></span></span>
        </a>
        <a class="admin-dashboard-stat products" href="<?php echo url('admin/products.php'); ?>">
          <h2>Product Statistics</h2>
          <strong><?php echo number_format($stats['active_products']); ?></strong>
          <span class="admin-stat-breakdown">Active listing: <strong><?php echo number_format($stats['active_products']); ?></strong><br>Pending review: <strong><?php echo number_format($stats['pending_products']); ?></strong><br>Delisted / Rejected: <strong><?php echo number_format($stats['delisted_products']); ?></strong></span>
          <span class="admin-stat-distribution product-distribution" aria-hidden="true"><span></span><span></span><span></span></span>
        </a>
      </div>
      <section class="admin-dashboard-activity" aria-labelledby="marketplace-activity-heading">
        <div class="admin-dashboard-activity-heading">
          <h2 id="marketplace-activity-heading">Marketplace Activity</h2>
          <a href="<?php echo url('admin/reports.php?view=marketplace#marketplace-reports'); ?>">View all →</a>
        </div>
        <div class="admin-table-wrap">
          <table class="admin-table">
            <thead><tr><th>Activity</th><th>Description</th><th>Type</th><th>Date / Time</th></tr></thead>
            <tbody>
              <?php if (!$activities): ?>
                <tr><td colspan="4">No recorded activity logs yet.</td></tr>
              <?php endif; ?>
              <?php foreach ($activities as $act): ?>
                <tr>
                  <td><?php echo e($act['action_key']); ?></td>
                  <td><?php echo e($act['summary']); ?></td>
                  <td><?php echo e(ucfirst((string) $act['entity_type'])); ?></td>
                  <td><?php echo e(date('d M Y, H:i', strtotime((string) $act['created_at']))); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <a class="admin-dashboard-load-more" href="<?php echo url('admin/reports.php?view=marketplace#marketplace-reports'); ?>">Load more activity →</a>
      </section>
<?php include '../includes/admin-layout-end.php'; ?>
</body>
</html>
