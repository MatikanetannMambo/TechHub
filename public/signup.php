<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';

$nextInput = is_post() ? ($_POST['next'] ?? '') : ($_GET['next'] ?? '');
$next = buyer_destination($nextInput);
$error = '';
$nameValue = '';
$emailValue = '';
$shopNameValue = '';
$accountRole = 'buyer';

$existingUser = current_user();
if ($existingUser !== null) {
    redirect(role_dashboard_path($existingUser['role'], $next));
}

if (is_post()) {
    $nameValue = trim((string) ($_POST['name'] ?? ''));
    $emailValue = trim((string) ($_POST['email'] ?? ''));
    $accountRole = ($_POST['account_role'] ?? 'buyer') === 'seller' ? 'seller' : 'buyer';
    $shopNameValue = trim((string) ($_POST['shop_name'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please refresh and try again.';
    } elseif ($nameValue === '' || !filter_var($emailValue, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Enter your name, a valid email address, and a password.';
    } elseif ($accountRole === 'seller' && $shopNameValue === '') {
        $error = 'Enter a shop name for your seller account.';
    } elseif ($password !== $passwordConfirmation) {
        $error = 'The password confirmation does not match.';
    } elseif (!isset($_POST['agree'])) {
        $error = 'Please agree to the Terms of Service and Privacy Policy to continue.';
    } else {
        $rememberMe = !empty($_POST['remember_me']);
        if ($accountRole === 'seller') {
            $result = register_seller($nameValue, $shopNameValue, $emailValue, $password, $rememberMe);
            if ($result['ok']) {
                redirect('seller/dashboard.php');
            }
        } else {
            $result = register_buyer($nameValue, $emailValue, $password, $rememberMe);
            if ($result['ok']) {
                redirect($next ?: 'buyer/home.php');
            }
        }
        $error = $result['error'];
    }
}

$loginUrl = url('index.php' . ($next !== '' ? '?next=' . rawurlencode($next) : ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>TechHub - Sign Up</title>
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
  .register-card { background: #fff; border-radius: 8px; padding: 32px; width: 360px; flex-shrink: 0; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
  .register-card h2 { font-size: 22px; margin-bottom: 20px; }
  .register-card label { display: block; font-size: 13px; font-weight: bold; margin-bottom: 6px; }
  .register-card input[type="text"], .register-card input[type="email"], .register-card input[type="password"], .register-card select { width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; margin-bottom: 16px; background: #f7f7f7; }
  .checkbox-row { display: flex; align-items: flex-start; gap: 8px; font-size: 12px; color: #555; margin-bottom: 18px; line-height: 1.4; }
  .checkbox-row input { margin-top: 2px; }
  .checkbox-row a { color: #2e8b57; text-decoration: none; }
  .btn-create { width: 100%; background-color: #2e8b57; color: #fff; border: none; padding: 12px; border-radius: 4px; font-size: 15px; font-weight: bold; cursor: pointer; margin-bottom: 16px; }
  .form-error { background: #fbeaea; color: #c9302c; border: 1px solid #f5c6cb; border-radius: 4px; padding: 10px; margin-bottom: 16px; font-size: 13px; }
  .demo-note { color: #666; font-size: 12px; line-height: 1.5; margin-bottom: 16px; }
  .already { font-size: 13px; color: #555; }
  .already a { color: #2e8b57; text-decoration: none; font-weight: bold; }
  .actions-card { background: #fff; border-radius: 8px; padding: 32px; flex: 1; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
  .actions-card h2 { font-size: 22px; margin-bottom: 8px; }
  .actions-card .desc { font-size: 13px; color: #666; margin-bottom: 20px; line-height: 1.5; }
  .action-item { background: #e6f2ec; border-radius: 6px; padding: 14px 16px; display: flex; align-items: center; gap: 14px; margin-bottom: 12px; }
  .action-icon { font-size: 20px; color: #2e8b57; }
  .action-item strong { display: block; font-size: 14px; margin-bottom: 2px; }
  .action-item span.desc { font-size: 12px; color: #666; }
  .btn-return { background: transparent; border: 1px solid #2e8b57; color: #2e8b57; padding: 12px 22px; border-radius: 4px; font-size: 14px; font-weight: bold; cursor: pointer; margin-top: 12px; text-decoration: none; display: inline-block; }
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
    <a href="<?php echo htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8'); ?>" class="btn-signin">Sign in / Register</a>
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
    <div class="breadcrumb">Home / Sign in / Register / Sign up</div>
    <h1>Sign Up</h1>
    <p class="subtext">Create an account to take part in bidding, trading and other account actions.</p>
  </div>

  <div class="container">
    <div class="register-card">
      <h2>Register</h2>
      <?php if ($error !== ''): ?><div class="form-error"><?php echo e($error); ?></div><?php endif; ?>
      <form method="post" action="">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <input type="hidden" name="next" value="<?php echo e($next); ?>">
        <label for="register-role">Account Type</label>
        <select id="register-role" name="account_role">
          <option value="buyer"<?php echo $accountRole === 'buyer' ? ' selected' : ''; ?>>Buyer</option>
          <option value="seller"<?php echo $accountRole === 'seller' ? ' selected' : ''; ?>>Seller</option>
        </select>
        <div id="seller-shop-wrap" style="<?php echo $accountRole === 'seller' ? '' : 'display:none;'; ?>">
          <label for="register-shop-name">Shop Name</label>
          <input id="register-shop-name" name="shop_name" type="text" value="<?php echo e($shopNameValue); ?>" placeholder="Enter your shop name"<?php echo $accountRole === 'seller' ? ' required' : ''; ?>>
        </div>
        <label for="register-name">Name</label>
        <input id="register-name" name="name" type="text" value="<?php echo e($nameValue); ?>" placeholder="Enter your name" required>
        <label for="register-email">Email</label>
        <input id="register-email" name="email" type="email" value="<?php echo e($emailValue); ?>" placeholder="Enter your email" required>
        <label for="register-password">Password</label>
        <input id="register-password" name="password" type="password" placeholder="Create a password" required>
        <label for="register-password-confirmation">Confirm Password</label>
        <input id="register-password-confirmation" name="password_confirmation" type="password" placeholder="Re-enter your password" required>
        <div class="checkbox-row">
          <input id="register-remember" name="remember_me" type="checkbox" value="1">
          <span><label for="register-remember" style="display:inline; font-weight:normal;">Remember me on this browser (30 days)</label></span>
        </div>
        <div class="checkbox-row">
          <input id="register-agree" name="agree" type="checkbox" required>
          <span><label for="register-agree" style="display:inline; font-weight:normal;">I agree to the</label> <a href="<?php echo url('public/terms.php'); ?>">Terms of Service</a> and have read the <a href="<?php echo url('public/privacy.php'); ?>">Privacy Policy</a></span>
        </div>
        <button type="submit" class="btn-create">Create Account</button>
      </form>
      <div class="already">
        Already registered? <a href="<?php echo htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8'); ?>">Log in →</a>
      </div>
      <script>
        (function () {
          var roleSelect = document.getElementById('register-role');
          var shopWrap = document.getElementById('seller-shop-wrap');
          var shopInput = document.getElementById('register-shop-name');
          if (!roleSelect || !shopWrap || !shopInput) return;
          function syncRoleField() {
            var isSeller = roleSelect.value === 'seller';
            shopWrap.style.display = isSeller ? '' : 'none';
            shopInput.required = isSeller;
          }
          roleSelect.addEventListener('change', syncRoleField);
          syncRoleField();
        }());
      </script>
    </div>

    <div class="actions-card">
      <h2>Your Account Actions</h2>
      <p class="desc">Once registered, your TechHub account unlocks the full marketplace experience.</p>
      <div class="action-item"><span class="action-icon"><?php echo ui_icon('cart', 20); ?></span><div><strong>Add to Cart</strong><span class="desc">Build your basket and check out seamlessly.</span></div></div>
      <div class="action-item"><span class="action-icon"><?php echo ui_icon('tag', 20); ?></span><div><strong>Manage Bidding</strong><span class="desc">Place, track and manage all your bids in one place.</span></div></div>
      <div class="action-item"><span class="action-icon"><?php echo ui_icon('repeat', 20); ?></span><div><strong>Trade &amp; Exchange</strong><span class="desc">View and negotiate trade offers with other members.</span></div></div>
      <div class="action-item"><span class="action-icon"><?php echo ui_icon('check', 20); ?></span><div><strong>Submit Reviews</strong><span class="desc">Share your experience and rate sellers and products.</span></div></div>
      <a href="<?php echo url('public/home.php'); ?>" class="btn-return">Return to public home</a>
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