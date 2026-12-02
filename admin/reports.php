<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/admin-service.php';
$currentUser = require_role('admin');
$activeAdminPage = 'reports';
$reportView = $_GET['view'] ?? 'sales';
if (!in_array($reportView, ['sales', 'marketplace'], true)) { $reportView = 'sales'; }
$salesData = get_sales_reports_admin();
$activityLogs = get_recent_activity_logs(20);
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Reports</title>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/admin-layout.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head><body>
<?php include '../includes/admin-layout.php'; ?>
<h1>Reports</h1>
<p class="admin-subtitle">Database-backed order value totals and marketplace activity logs.</p>
<div class="admin-grid">
  <section class="admin-stat"><h2>Recorded order value</h2><strong>₱<?php echo number_format($salesData['recorded_value']); ?></strong></section>
  <section class="admin-stat"><h2>Total orders</h2><strong><?php echo number_format($salesData['order_count']); ?></strong></section>
  <section class="admin-stat"><h2>Pending reviews</h2><strong><?php echo number_format($salesData['pending_reviews']); ?></strong></section>
</div>
<nav class="admin-tabs" aria-label="Report sections">
  <a href="<?php echo url('admin/reports.php?view=sales#sales-reports'); ?>"<?php echo $reportView === 'sales' ? ' aria-current="page"' : ''; ?>>Order value reports</a>
  <a href="<?php echo url('admin/reports.php?view=marketplace#marketplace-reports'); ?>"<?php echo $reportView === 'marketplace' ? ' aria-current="page"' : ''; ?>>Marketplace activity</a>
</nav>
<section class="admin-card" id="sales-reports">
  <h2>Recorded order value by period</h2>
  <p>Totals represent recorded order value snapshots (no payment is collected on TechHub).</p>
  <div class="admin-table-wrap"><table class="admin-table">
    <thead><tr><th>Period</th><th>Orders</th><th>Recorded Order Value</th></tr></thead>
    <tbody>
    <?php if (!$salesData['monthly']): ?><tr><td colspan="3">No order records yet.</td></tr><?php endif; ?>
    <?php foreach ($salesData['monthly'] as $row): ?>
      <tr><td><?php echo e($row['period_label']); ?></td><td><?php echo (int) $row['order_count']; ?> orders</td><td>₱<?php echo number_format((float) $row['recorded_value']); ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<section class="admin-card" id="marketplace-reports" style="margin-top:18px;">
  <h2>Recent marketplace activity</h2>
  <div class="admin-table-wrap"><table class="admin-table">
    <thead><tr><th>Actor</th><th>Action</th><th>Summary</th><th>Date / time</th></tr></thead>
    <tbody>
    <?php if (!$activityLogs): ?><tr><td colspan="4">No activity recorded yet.</td></tr><?php endif; ?>
    <?php foreach ($activityLogs as $log): ?>
      <tr><td><?php echo e($log['actor_name'] ?? 'System'); ?></td><td><?php echo e($log['action_key']); ?></td><td><?php echo e($log['summary']); ?></td><td><?php echo e(date('M d, Y H:i', strtotime((string) $log['created_at']))); ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php include '../includes/admin-layout-end.php'; ?>
</body></html>
