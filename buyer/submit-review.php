<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/review-service.php';
$currentUser = require_role('buyer');
$buyerId = (int) $currentUser['id'];
$eligibleItems = get_eligible_order_items_for_review($buyerId);

$error = '';
$selectedOrderItemId = (int) ($_POST['order_item_id'] ?? 0);
$rating = (int) ($_POST['rating'] ?? 5);
$reviewText = trim((string) ($_POST['review_text'] ?? ''));

if (is_post()) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please refresh and try again.';
    } else {
        $res = submit_review($buyerId, $selectedOrderItemId, $rating, $reviewText);
        if ($res['ok']) {
            set_flash('buyer_review_notice', 'Your review has been submitted and is pending moderation.');
            redirect('buyer/reviews.php');
        }
        $error = $res['error'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Submit a Review</title>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/buyer-header.css'), ENT_QUOTES, 'UTF-8'); ?>">
<style>
  * { box-sizing: border-box; }
  body { margin: 0; background: #f5f3ef; color: #222; font-family: Arial, Helvetica, sans-serif; }
  .review-page { max-width: 900px; min-height: 330px; margin: 0 auto; padding: 40px; }
  .breadcrumb { margin-bottom: 10px; color: #999; font-size: 12px; }
  h1 { margin: 0 0 10px; font-size: 32px; }
  .notice { margin: 22px 0; padding: 16px; border: 1px solid #b8dcc8; border-radius: 6px; background: #e6f2ec; color: #245b3d; font-size: 14px; line-height: 1.6; }
  .notice-error { border-color: #f5c6cb; background: #fbeaea; color: #c9302c; }
  .review-card { background: #fff; border-radius: 8px; padding: 28px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-top: 18px; }
  .field { margin-bottom: 16px; }
  .field label { display: block; font-size: 13px; font-weight: bold; margin-bottom: 6px; }
  .field select, .field textarea { width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; background: #f7f7f7; }
  .back-link { display: inline-block; padding: 10px 16px; border-radius: 4px; background: #1f3d2b; color: #fff; font-size: 13px; font-weight: bold; text-decoration: none; border: 0; cursor: pointer; }
  .back-link:hover { background: #2e8b57; }
  @media (max-width: 760px) { .review-page { padding: 28px 18px; } }
</style>
</head>
<body>
  <?php include '../includes/buyer-header.php'; ?>
  <main class="review-page">
    <p class="breadcrumb">Home / Reviews / Submit a Review</p>
    <h1>Submit a Review</h1>
    <?php if ($error !== ''): ?><p class="notice notice-error" role="alert"><?php echo e($error); ?></p><?php endif; ?>
    <?php if (!$eligibleItems): ?>
      <p class="notice" role="status">You have no delivered order items eligible for review yet. Once an order is delivered, you can submit one review per item.</p>
      <a class="back-link" href="<?php echo url('buyer/reviews.php'); ?>">Back to Reviews</a>
    <?php else: ?>
      <div class="review-card">
        <form method="post" action="<?php echo htmlspecialchars(url('buyer/submit-review.php'), ENT_QUOTES, 'UTF-8'); ?>">
          <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
          <div class="field">
            <label for="order_item_id">Delivered item</label>
            <select id="order_item_id" name="order_item_id" required>
              <option value="">Choose a delivered item</option>
              <?php foreach ($eligibleItems as $item): ?>
                <option value="<?php echo (int) $item['order_item_id']; ?>"<?php echo (int) $item['order_item_id'] === $selectedOrderItemId ? ' selected' : ''; ?>>
                  <?php echo e($item['product_name_snapshot'] . ' (' . $item['order_number'] . ')'); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="rating">Rating</label>
            <select id="rating" name="rating" required>
              <?php for ($r = 5; $r >= 1; $r--): ?>
                <option value="<?php echo $r; ?>"<?php echo $rating === $r ? ' selected' : ''; ?>><?php echo str_repeat('★', $r) . str_repeat('☆', 5 - $r) . " ({$r}/5)"; ?></option>
              <?php endfor; ?>
            </select>
          </div>
          <div class="field">
            <label for="review_text">Your review</label>
            <textarea id="review_text" name="review_text" rows="4" minlength="10" maxlength="2000" required placeholder="Share your experience with the product and seller."><?php echo e($reviewText); ?></textarea>
          </div>
          <button class="back-link" type="submit">Submit Review</button>
          <a class="back-link" style="margin-left:8px;background:#fff;color:#2e8b57;border:1px solid #2e8b57;" href="<?php echo url('buyer/reviews.php'); ?>">Cancel</a>
        </form>
      </div>
    <?php endif; ?>
  </main>
  <?php include '../includes/buyer-footer.php'; ?>
</body>
</html>
