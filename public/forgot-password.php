<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';

$emailValue = '';
$error = '';
$notice = '';

if (is_post()) {
  $emailValue = trim((string) ($_POST['email'] ?? ''));
  if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    $error = 'Your session expired. Please refresh and try again.';
  } elseif (!filter_var($emailValue, FILTER_VALIDATE_EMAIL)) {
    $error = 'Enter a valid email address.';
  } else {
    try {
      $user = find_user_by_email($emailValue);
      if ($user && $user['status'] === 'active') {
        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $stmt = db()->prepare(
          'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
           VALUES (:uid, :hash, DATE_ADD(NOW(), INTERVAL 1 HOUR))'
        );
        $stmt->execute([
          ':uid' => (int) $user['id'],
          ':hash' => $tokenHash,
        ]);
      }
      $notice = 'If an account exists for that email address, password reset instructions have been recorded.';
      $emailValue = '';
    } catch (Throwable $e) {
      error_log('[TechHub Reset] ' . $e->getMessage());
      $error = 'Unable to process your request right now. Please try again later.';
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>TechHub - Forgot Password</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }
  body { background-color: #f5f3ef; color: #222; }
  .header { background-color: #1f3d2b; display: flex; align-items: center; padding: 14px 40px; gap: 20px; }
  .logo { color: #fff; font-size: 22px; font-weight: bold; letter-spacing: 1px; white-space: nowrap; }
  .logo .light { font-weight: normal; opacity: 0.85; }
  .header-center { flex: 1; display: flex; justify-content: center; }
  .search-bar { width: 100%; max-width: 620px; background: #fff; border-radius: 4px; display: flex; align-items: center; padding: 8px 12px; gap: 8px; }
  .search-bar input { border: none; outline: none; width: 100%; font-size: 14px; }
  .btn-signin { background-color: #2e8b57; color: #fff; border: none; padding: 8px 18px; border-radius: 4px; font-size: 13px; cursor: pointer; text-decoration: none; display: inline-block; white-space: nowrap; }
  .nav { background-color: #fff; display: flex; align-items: center; padding: 14px 40px; gap: 28px; font-size: 14px; border-bottom: 1px solid #e5e5e5; }
  .nav a { text-decoration: none; color: #333; }
  .nav-right { margin-left: auto; }
  .page-head { padding: 30px 40px 10px; max-width: 1200px; margin: 0 auto; }
  .breadcrumb { font-size: 12px; color: #999; margin-bottom: 14px; }
  .page-head h1 { font-size: 40px; margin-bottom: 8px; }
  .page-head .subtext { font-size: 14px; color: #666; }
  .container { display: flex; gap: 40px; padding: 30px 40px 40px; max-width: 1200px; margin: 0 auto; }
  .reset-card { background: #fff; border-radius: 8px; padding: 32px; width: 420px; flex-shrink: 0; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
  .reset-card h2 { font-size: 22px; margin-bottom: 8px; }
  .reset-card .subtext { font-size: 13px; color: #666; margin-bottom: 24px; line-height: 1.5; }
  .reset-card label { display: block; font-size: 13px; font-weight: bold; margin-bottom: 6px; }
  .reset-card input { width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; margin-bottom: 16px; background: #f7f7f7; }
  .btn-send { width: 100%; background-color: #2e8b57; color: #fff; border: none; padding: 12px; border-radius: 4px; font-size: 15px; font-weight: bold; cursor: pointer; margin-bottom: 20px; }
  .back-login { font-size: 13px; color: #2e8b57; text-decoration: none; display: inline-block; }
  .after-card { background: #fff; border-radius: 8px; padding: 32px; flex: 1; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
  .after-card h2 { font-size: 22px; margin-bottom: 20px; }
  .info-box { background: #e6f2ec; border: 1px solid #b8dcc8; border-radius: 6px; padding: 16px; display: flex; align-items: flex-start; gap: 12px; margin-bottom: 14px; }
  .info-icon { font-size: 18px; color: #2e8b57; line-height: 1; }
  .info-box strong { display: block; font-size: 13px; color: #2e8b57; margin-bottom: 4px; }
  .info-box p { font-size: 12px; color: #2e8b57; line-height: 1.5; }
  .warning-box { background: #fdf6e3; border: 1px solid #f0d98a; border-radius: 6px; padding: 14px 16px; display: flex; align-items: flex-start; gap: 12px; margin-bottom: 24px; }
  .warning-icon { font-size: 16px; color: #c9a227; line-height: 1; }
  .warning-box p { font-size: 12px; color: #8a6d1f; line-height: 1.5; }
  .btn-continue { background: transparent; border: 1px solid #2e8b57; color: #2e8b57; padding: 12px 22px; border-radius: 4px; font-size: 14px; font-weight: bold; cursor: pointer; text-decoration: none; display: inline-block; }
  .footer { background-color: #1f3d2b; color: #fff; padding: 40px; display: flex; gap: 60px; justify-content: space-between; margin-top: 40px; }
  .footer-col h4 { font-size: 14px; margin-bottom: 14px; }
  .footer-col a, .footer-col p { display: block; color: #cfd8d2; font-size: 13px; text-decoration: none; margin-bottom: 8px; }
  .btn-learn { background-color: #f0a500; color: #1f3d2b; border: none; padding: 10px 18px; border-radius: 4px; font-size: 13px; font-weight: bold; cursor: pointer; }
</style>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/site-typography.css'), ENT_QUOTES, 'UTF-8'); ?>">
<script src="<?php echo htmlspecialchars(url('includes/interaction.js'), ENT_QUOTES, 'UTF-8'); ?>" defer></script>
</head>
<body>

  <div class="header">
    <div class="logo">TECH<span class="light">HUB</span></div>
    <div class="header-center">
      <div class="search-bar"><span><?php echo ui_icon('search', 16); ?></span><input type="text" placeholder="Search products, categories or shops"></div>
    </div>
    <a href="<?php echo url('index.php'); ?>" class="btn-signin">Sign in / Register</a>
  </div>

  <div class="nav">
    <a href="<?php echo url('public/home.php'); ?>">Home</a>
    <a href="<?php echo url('public/shops.php'); ?>">Shops</a>
    <a href="<?php echo url('public/categories.php'); ?>">Categories</a>
    <a href="<?php echo url('public/manage-bidding.php'); ?>">Manage Bidding</a>
    <a href="<?php echo url('public/manage-trading.php'); ?>">Manage Trading</a>
    <a href="<?php echo url('index.php?next=buyer/cart.php'); ?>" class="nav-right"><?php echo ui_icon('cart', 15); ?> Cart</a>
  </div>

  <div class="page-head">
    <div class="breadcrumb">Home / Profile log in / Forgot password</div>
    <h1>Forgot Password</h1>
    <p class="subtext">Recover access to your TechHub account.</p>
  </div>

  <div class="container">
    <div class="reset-card">
      <h2>Reset Your Password</h2>
      <p class="subtext">Enter the email address associated with your TechHub account and we'll send you instructions to reset your password.</p>
      <?php if ($error !== ''): ?>
        <div style="background:#fbeaea;color:#c9302c;border:1px solid #f5c6cb;padding:10px 12px;border-radius:4px;font-size:13px;margin-bottom:16px;" role="alert"><?php echo e($error); ?></div>
      <?php endif; ?>
      <?php if ($notice !== ''): ?>
        <div style="background:#e6f2ec;color:#2e8b57;border:1px solid #b8dcc8;padding:10px 12px;border-radius:4px;font-size:13px;margin-bottom:16px;" role="status"><?php echo e($notice); ?></div>
      <?php endif; ?>
      <form method="post" action="">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <label for="reset-email">Email address</label>
        <input id="reset-email" type="email" name="email" value="<?php echo e($emailValue); ?>" placeholder="Enter your email address" required>
        <button class="btn-send" type="submit">Send Reset Link</button>
      </form>
      <a href="<?php echo url('index.php'); ?>" class="back-login">← Back to log in</a>
    </div>

    <div class="after-card">
      <h2>After Requesting a Reset</h2>
      <div class="info-box">
        <span class="info-icon"><?php echo ui_icon('mail', 18); ?></span>
        <div><strong>Check your inbox</strong><p>If an account exists for this email, a reset link will be sent. Check your inbox and follow the instructions to set a new password.</p></div>
      </div>
      <div class="warning-box">
        <span class="warning-icon"><?php echo ui_icon('alert', 16); ?></span>
        <p>For your privacy, we don't confirm whether an account exists for a given email.</p>
      </div>
      <a href="<?php echo url('index.php'); ?>" class="btn-continue">Continue Browsing</a>
    </div>
  </div>

  <div class="footer">
    <div class="footer-col">
      <h4>Privacy & Legal</h4>
      <a href="<?php echo url('public/privacy.php'); ?>">Privacy Policy</a>
      <a href="<?php echo url('public/terms.php'); ?>">Terms of Service</a>
      <a href="<?php echo url('public/home.php'); ?>">Home</a>
    </div>
    <div class="footer-col">
      <h4>Contact Us</h4>
      <a href="<?php echo url('public/contact.php'); ?>">Contact Us</a>
      <a href="mailto:hello@techhub.com">hello@techhub.com</a>
      <?php include __DIR__ . '/../includes/social-media-links.php'; ?>
    </div>
    <div class="footer-col">
      <h4>Reviews</h4>
      <a href="<?php echo url('public/reviews.php'); ?>">View Reviews</a>
      <a href="<?php echo url('public/submit-review.php'); ?>">Submit a Review</a>
    </div>
    <div class="footer-col">
      <h4>About TechHub</h4>
      <a href="<?php echo url('public/about.php#mission'); ?>">Our Mission</a>
      <a href="<?php echo url('public/about.php#vision'); ?>">Our Vision</a>
      <a href="<?php echo url('public/about.php'); ?>" class="btn-learn" style="text-decoration:none; display:inline-block;">Learn More</a>
    </div>
  </div>

</body>
</html>