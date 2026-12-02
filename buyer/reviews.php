<?php require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/review-service.php';
$currentUser = require_role('buyer');
$reviews = get_published_reviews();
$reviewNotice = get_flash('buyer_review_notice') ?? ''; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Reviews</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }
  body { background: #f5f3ef; color: #222; }
  .wrapper { max-width: 1100px; margin: 0 auto; padding: 40px; }
  .breadcrumb { margin-bottom: 10px; color: #999; font-size: 12px; }
  .page-title { margin-bottom: 8px; font-size: 36px; }
  .page-sub { margin-bottom: 20px; color: #666; font-size: 14px; }
  .review-actions { display: flex; gap: 8px; margin-bottom: 24px; }
  .review-action { display: inline-block; padding: 8px 18px; border: 1px solid #ddd; border-radius: 4px; background: #fff; color: #333; font-size: 13px; text-decoration: none; }
  .review-action.active { border-color: #1f3d2b; background: #1f3d2b; color: #fff; font-weight: bold; }
  .review-card { margin-bottom: 14px; padding: 22px; border-radius: 8px; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,.05); }
  .review-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
  .reviewer { font-size: 14px; font-weight: bold; }
  .stars { color: #f0a500; font-size: 14px; }
  .review-text { margin-bottom: 10px; color: #555; font-size: 13px; line-height: 1.6; }
  .review-meta { color: #999; font-size: 11px; }
  .review-notice { display: none; margin-top: 24px; padding: 14px 16px; border: 1px solid #b8dcc8; border-radius: 6px; background: #e6f2ec; color: #2e8b57; font-size: 13px; line-height: 1.5; scroll-margin-top: 20px; }
  .review-notice:target { display: block; }
  @media (max-width: 760px) { .wrapper { padding: 28px 18px; } }
</style>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/buyer-header.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body>
  <?php include '../includes/buyer-header.php'; ?>
  <main class="wrapper">
    <p class="breadcrumb">Home / Reviews</p>
    <h1 class="page-title">Reviews</h1>
    <p class="page-sub">What buyers are saying about TechHub sellers and products.</p>
    <nav class="review-actions" aria-label="Review actions">
      <a href="<?php echo url('buyer/reviews.php'); ?>" class="review-action active" aria-current="page">View Reviews</a>
      <a href="<?php echo url('buyer/submit-review.php'); ?>" class="review-action">Submit a Review</a>
    </nav>

    <?php if ($reviewNotice !== ''): ?>
      <p class="review-notice" style="display:block;margin-top:0;margin-bottom:18px;" role="status"><?php echo e($reviewNotice); ?></p>
    <?php endif; ?>
    <section aria-label="Buyer reviews">
      <?php if (!$reviews): ?>
        <article class="review-card"><p class="review-text">No published reviews yet.</p></article>
      <?php endif; ?>
      <?php foreach ($reviews as $rev): ?>
        <?php $stars = str_repeat('★', (int) $rev['rating']) . str_repeat('☆', 5 - (int) $rev['rating']); ?>
        <article class="review-card">
          <div class="review-head"><span class="reviewer"><?php echo e($rev['reviewer_name']); ?></span><span class="stars" aria-label="<?php echo (int) $rev['rating']; ?> out of 5 stars"><?php echo $stars; ?></span></div>
          <p class="review-text"><?php echo e($rev['review_text']); ?></p>
          <p class="review-meta"><?php echo e($rev['product_name']); ?> · <?php echo e(date('M d, Y', strtotime((string) $rev['created_at']))); ?></p>
        </article>
      <?php endforeach; ?>
    </section>
  </main>
  <?php include '../includes/buyer-footer.php'; ?>
</body>
</html>
