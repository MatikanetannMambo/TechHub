<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/admin-service.php';
$currentUser = require_role('admin');
$activeAdminPage = 'reviews';

$reviewNotice = get_flash('admin_reviews_notice') ?? '';
$reviewError = '';
if (is_post()) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $reviewError = 'Your session expired. Please refresh and try again.';
    } else {
        $revId = (int) ($_POST['review_id'] ?? 0);
        $newStatus = (string) ($_POST['review_status'] ?? '');
        $res = moderate_review_admin((int) $currentUser['id'], $revId, $newStatus);
        if ($res['ok']) {
            set_flash('admin_reviews_notice', 'Review moderation status updated.');
            redirect('admin/reviews.php?review=' . $revId . '#manage-review');
        }
        $reviewError = $res['error'];
    }
}

$reviews = get_all_reviews_admin();
$selectedId = (int) ($_GET['review'] ?? ($reviews[0]['id'] ?? 0));
$selectedReview = null;
foreach ($reviews as $r) {
    if ((int) $r['id'] === $selectedId) { $selectedReview = $r; break; }
}
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Manage Reviews</title>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/admin-layout.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head><body>
<?php include '../includes/admin-layout.php'; ?>
<h1>Manage Reviews</h1>
<p class="admin-subtitle">Moderate verified buyer feedback before publishing.</p>
<?php if ($reviewNotice): ?><div class="admin-notice" role="status"><?php echo e($reviewNotice); ?></div><?php endif; ?>
<?php if ($reviewError): ?><div class="admin-notice" role="alert"><?php echo e($reviewError); ?></div><?php endif; ?>
<section aria-labelledby="view-reviews-heading">
<h2 id="view-reviews-heading" style="margin:0 0 12px;font-size:17px;">View reviews</h2>
<div class="admin-table-wrap"><table class="admin-table">
<thead><tr><th>Reviewer</th><th>Product</th><th>Rating</th><th>Review</th><th>Status</th><th>Action</th></tr></thead>
<tbody>
<?php if (!$reviews): ?><tr><td colspan="6">No reviews submitted yet.</td></tr><?php endif; ?>
<?php foreach ($reviews as $review): ?>
<?php $stars = str_repeat('★', (int) $review['rating']) . str_repeat('☆', 5 - (int) $review['rating']); ?>
<tr>
  <td><?php echo e($review['reviewer_name']); ?></td>
  <td><?php echo e($review['product_name']); ?></td>
  <td><?php echo $stars; ?></td>
  <td><?php echo e($review['review_text']); ?></td>
  <td><span class="admin-badge<?php echo $review['status'] === 'published' ? '' : ' pending'; ?>"><?php echo e(ucfirst($review['status'])); ?></span></td>
  <td><a class="admin-link" href="<?php echo url('admin/reviews.php?review=' . (int) $review['id'] . '#manage-review'); ?>">Manage →</a></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
</section>
<?php if ($selectedReview): ?>
<div class="admin-detail-grid">
  <section class="admin-detail-panel" id="manage-review">
    <h2>Moderate review #<?php echo (int) $selectedReview['id']; ?></h2>
    <p><strong>Reviewer:</strong> <?php echo e($selectedReview['reviewer_name']); ?> · <strong>Product:</strong> <?php echo e($selectedReview['product_name']); ?></p>
    <p><?php echo e($selectedReview['review_text']); ?></p>
    <form method="post" action="<?php echo htmlspecialchars(url('admin/reviews.php#manage-review'), ENT_QUOTES, 'UTF-8'); ?>">
      <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
      <input type="hidden" name="review_id" value="<?php echo (int) $selectedReview['id']; ?>">
      <div class="admin-form-field"><label for="review-status">Review status</label><select id="review-status" name="review_status">
        <?php foreach (['pending', 'published', 'hidden', 'rejected'] as $status): ?>
          <option value="<?php echo $status; ?>"<?php echo $selectedReview['status'] === $status ? ' selected' : ''; ?>><?php echo ucfirst($status); ?></option>
        <?php endforeach; ?>
      </select></div>
      <button class="admin-action" type="submit">Update review status</button>
    </form>
  </section>
</div>
<?php endif; ?>
<?php include '../includes/admin-layout-end.php'; ?>
</body></html>
