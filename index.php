<?php 
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';

$error = '';
$notice = '';
$nextInput = is_post() ? ($_POST['next'] ?? '') : ($_GET['next'] ?? '');
$next = buyer_destination($nextInput);
$emailValue = '';
$isSwitchMode = isset($_GET['switch']) && $_GET['switch'] === '1';
$isAddAccountMode = isset($_GET['add_account']) && $_GET['add_account'] === '1';
$isLoggedOutRedirect = isset($_GET['logged_out']) && $_GET['logged_out'] === '1';

$existingUser = current_user();
if ($existingUser !== null && !$isSwitchMode && !$isAddAccountMode && !is_post()) {
    redirect(role_dashboard_path($existingUser['role'], $next));
}

if ($existingUser === null && !$isSwitchMode && !$isAddAccountMode && !$isLoggedOutRedirect && !is_post()) {
    $rememberedForAuto = get_valid_remembered_accounts();
    if (count($rememberedForAuto) === 1 && !$rememberedForAuto[0]['requires_password']) {
        $autoRes = restore_remembered_account_by_selector($rememberedForAuto[0]['selector']);
        if ($autoRes['ok'] && !empty($autoRes['user'])) {
            redirect(role_dashboard_path($autoRes['user']['role'], $next));
        }
    }
}

if (is_post()) {
    $formAction = (string) ($_POST['form_action'] ?? 'login');

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please refresh and try again.';
    } elseif ($formAction === 'switch_account') {
        $selector = (string) ($_POST['selector'] ?? '');
        $res = restore_remembered_account_by_selector($selector);
        if ($res['ok'] && !empty($res['user'])) {
            redirect(role_dashboard_path($res['user']['role'], $next));
        }
        if (!empty($res['requires_password']) && !empty($res['email'])) {
            $emailValue = (string) $res['email'];
            $notice = $res['error'];
        } else {
            $error = $res['error'] ?: 'Unable to switch to that account.';
        }
    } elseif ($formAction === 'remove_account') {
        $selector = (string) ($_POST['selector'] ?? '');
        remove_saved_account_by_selector($selector);
        redirect('index.php?switch=1' . ($next !== '' ? '&next=' . rawurlencode($next) : ''));
    } elseif ($formAction === 'logout_all') {
        logout_all_accounts();
        redirect('index.php?logged_out=1');
    } else {
        $emailValue = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $rememberMe = !empty($_POST['remember_me']);
        $result = attempt_login($emailValue, $password, $rememberMe);
        if ($result['ok'] && $result['user']) {
            redirect(role_dashboard_path($result['user']['role'], $next));
        }
        $error = $result['error'];
    }
}

$rememberedAccounts = get_valid_remembered_accounts();
$signupUrl = url('public/signup.php' . ($next !== '' ? '?next=' . rawurlencode($next) : ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>TechHub - Sign In</title>
<style>
  /* [KEEP YOUR EXISTING CSS HERE - I didn't change the CSS] */
  * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }
  body { background-color: #f5f3ef; color: #222; }
  .header { background-color: #1f3d2b; display: flex; align-items: center; padding: 14px 40px; gap: 20px; }
  .logo { color: #fff; font-size: 22px; font-weight: bold; letter-spacing: 1px; white-space: nowrap; }
  .logo .light { font-weight: normal; opacity: 0.85; }
  .header .logo { display: inline-flex; width: 170px; height: 56px; align-items: center; justify-content: center; overflow: hidden; padding: 2px; border-radius: 4px; background: #173e29; font-size: 0; line-height: 0; }
  .header .logo::before { width: 100%; height: 100%; background: url("assets/techhub-logo-new.png") center / contain no-repeat; content: ""; }
  .header-center { flex: 1; display: flex; justify-content: center; }
  .search-bar { width: 100%; max-width: 620px; background: #fff; border-radius: 4px; display: flex; align-items: center; padding: 8px 12px; gap: 8px; }
  .search-bar input { border: none; outline: none; width: 100%; font-size: 14px; }
  .btn-signin { background-color: #2e8b57; color: #fff; border: none; padding: 8px 18px; border-radius: 4px; font-size: 13px; cursor: pointer; text-decoration: none; display: inline-block; white-space: nowrap; }
  .nav { background-color: #fff; display: flex; align-items: center; padding: 14px 40px; gap: 28px; font-size: 14px; border-bottom: 1px solid #e5e5e5; }
  .nav a { text-decoration: none; color: #333; }
  .nav a.active { font-weight: bold; }
  .nav-right { margin-left: auto; }
  .container { display: flex; gap: 40px; padding: 40px; max-width: 1200px; margin: 0 auto; }
  .signin-card { background: #fff; border-radius: 8px; padding: 32px; width: 360px; flex-shrink: 0; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
  .breadcrumb { font-size: 12px; color: #999; margin-bottom: 16px; }
  .signin-card h2 { font-size: 24px; margin-bottom: 6px; }
  .signin-card .subtext { font-size: 13px; color: #777; margin-bottom: 24px; }
  .signin-card label { display: block; font-size: 13px; font-weight: bold; margin-bottom: 6px; }
  .signin-card input { width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; margin-bottom: 16px; background: #f7f7f7; }
  .forgot { font-size: 13px; color: #2e8b57; text-decoration: none; display: inline-block; margin-bottom: 20px; }
  .btn-login { width: 100%; background-color: #2e8b57; color: #fff; border: none; padding: 12px; border-radius: 4px; font-size: 15px; font-weight: bold; cursor: pointer; }
  .divider { text-align: center; font-size: 12px; color: #999; margin: 20px 0; position: relative; }
  .divider::before, .divider::after { content: ""; position: absolute; top: 50%; width: 40%; height: 1px; background: #e5e5e5; }
  .divider::before { left: 0; } .divider::after { right: 0; }
  .create-account { text-align: center; font-size: 13px; color: #555; }
  .create-account a { color: #2e8b57; text-decoration: none; font-weight: bold; }
  .content { flex: 1; padding-top: 10px; }
  .content h1 { font-size: 30px; margin-bottom: 12px; }
  .content .desc { font-size: 14px; color: #666; margin-bottom: 24px; line-height: 1.5; }
  .returning-label { font-size: 13px; font-weight: bold; margin-bottom: 10px; }
  .returning-box { background: #e6f2ec; border: 1px solid #b8dcc8; border-radius: 6px; padding: 14px 16px; font-size: 13px; color: #2e8b57; margin-bottom: 28px; }
  .error-msg { background: #fbeaea; color: #c9302c; padding: 10px; border-radius: 4px; font-size: 13px; margin-bottom: 16px; border: 1px solid #f5c6cb; text-align: center; }
  .notice-msg { background: #e6f2ec; color: #1f3d2b; padding: 10px; border-radius: 4px; font-size: 13px; margin-bottom: 16px; border: 1px solid #b8dcc8; text-align: center; }
  .remember-row { display: flex; align-items: center; gap: 8px; margin-bottom: 14px; font-size: 13px; color: #444; }
  .remember-row input[type="checkbox"] { width: auto; margin: 0; accent-color: #2e8b57; }
  .remember-row label { margin: 0; font-weight: normal; cursor: pointer; }
  .chooser-card { background: #fff; border-radius: 8px; padding: 24px; margin-bottom: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #e5e5e5; }
  .chooser-card h2 { font-size: 20px; margin-bottom: 4px; }
  .chooser-sub { font-size: 13px; color: #666; margin-bottom: 16px; }
  .chooser-list { display: flex; flex-direction: column; gap: 10px; margin-bottom: 14px; }
  .chooser-item { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 14px; border: 1px solid #e5e5e5; border-radius: 6px; background: #fafaf8; }
  .chooser-item.active-acc { border-color: #2e8b57; background: #e6f2ec; }
  .chooser-meta { display: flex; align-items: center; gap: 12px; min-width: 0; }
  .chooser-avatar { width: 36px; height: 36px; border-radius: 50%; background: #1f3d2b; color: #fff; font-weight: bold; font-size: 14px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
  .chooser-name { font-size: 14px; font-weight: bold; color: #222; }
  .chooser-email { font-size: 12px; color: #666; }
  .chooser-badges { display: flex; align-items: center; gap: 6px; margin-top: 2px; }
  .chooser-badge { font-size: 11px; padding: 2px 8px; border-radius: 10px; background: #e5e5e5; color: #333; font-weight: bold; }
  .chooser-badge.active { background: #2e8b57; color: #fff; }
  .chooser-actions { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
  .btn-switch { background: #2e8b57; color: #fff; border: none; padding: 7px 12px; border-radius: 4px; font-size: 12px; font-weight: bold; cursor: pointer; }
  .btn-remove { background: transparent; color: #c9302c; border: 1px solid #e5c6c6; padding: 6px 10px; border-radius: 4px; font-size: 12px; cursor: pointer; }
  .chooser-footer { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; padding-top: 8px; border-top: 1px solid #eee; font-size: 12px; }
  .btn-logout-all { background: transparent; border: none; color: #c9302c; font-size: 12px; font-weight: bold; cursor: pointer; text-decoration: underline; }
  .footer { background-color: #1f3d2b; color: #fff; padding: 40px; display: flex; gap: 60px; justify-content: space-between; margin-top: 40px; }
  .footer-col h4 { font-size: 14px; margin-bottom: 14px; }
  .footer-col a, .footer-col p { display: block; color: #cfd8d2; font-size: 13px; text-decoration: none; margin-bottom: 8px; }
  .btn-learn { background-color: #f0a500; color: #1f3d2b; border: none; padding: 10px 18px; border-radius: 4px; font-size: 13px; font-weight: bold; cursor: pointer; }
</style>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/interaction.css'), ENT_QUOTES, 'UTF-8'); ?>">
<script src="<?php echo htmlspecialchars(url('includes/interaction.js'), ENT_QUOTES, 'UTF-8'); ?>" defer></script>
</head>
<body>

  <!-- HEADER -->
  <div class="header">
    <div class="logo">TECH<span class="light">HUB</span></div>
    <div class="header-center">
      <div class="search-bar">
        <span><?php echo ui_icon('search', 16); ?></span>
        <input type="text" placeholder="Search products, categories or shops">
      </div>
    </div>
    <a href="<?php echo htmlspecialchars($signupUrl, ENT_QUOTES, 'UTF-8'); ?>" class="btn-signin">Sign in / Register</a>
  </div>

  <!-- NAV -->
  <div class="nav">
    <a href="<?php echo url('public/home.php'); ?>">Home</a>
    <a href="<?php echo url('public/shops.php'); ?>">Shops</a>
    <a href="<?php echo url('public/categories.php'); ?>">Categories</a>
    <a href="<?php echo url('public/manage-bidding.php'); ?>">Manage Bidding</a>
    <a href="<?php echo url('public/manage-trading.php'); ?>">Manage Trading</a>
    <a href="<?php echo url('buyer/cart.php'); ?>" class="nav-right"><?php echo ui_icon('cart', 15); ?> Cart</a>
  </div>

  <!-- MAIN -->
  <div class="container">
    <div class="signin-card">
      <div class="breadcrumb">Home / Sign in / Log in</div>
      <h2><?php echo $existingUser ? 'Add or Switch Account' : 'Sign In to TechHub'; ?></h2>
      <p class="subtext"><?php echo $existingUser ? 'Sign in with another account to switch your active session.' : 'Access your account to shop, bid, trade and review.'; ?></p>

      <?php if ($error): ?>
        <div class="error-msg"><?php echo e($error); ?></div>
      <?php endif; ?>
      <?php if ($notice): ?>
        <div class="notice-msg"><?php echo e($notice); ?></div>
      <?php endif; ?>

      <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <input type="hidden" name="form_action" value="login">
        <input type="hidden" name="next" value="<?php echo e($next); ?>">
        <label for="login-email">Email address</label>
        <input id="login-email" type="email" name="email" value="<?php echo e($emailValue); ?>" placeholder="Enter your email" required>

        <label for="login-password">Password</label>
        <input id="login-password" type="password" name="password" placeholder="Enter your password" required>

        <div class="remember-row">
          <input id="login-remember" type="checkbox" name="remember_me" value="1">
          <label for="login-remember">Remember me on this browser (30 days)</label>
        </div>

        <a href="<?php echo url('public/forgot-password.php'); ?>" class="forgot">Forgot your password?</a>

        <button type="submit" class="btn-login"><?php echo $existingUser ? 'Sign In &amp; Switch' : 'Log In'; ?></button>
      </form>

      <?php if ($existingUser): ?>
        <div style="margin-top:12px;text-align:center;font-size:13px;">
          <a href="<?php echo url(role_dashboard_path($existingUser['role'], $next)); ?>" style="color:#2e8b57;font-weight:bold;text-decoration:none;">← Return to <?php echo e($existingUser['full_name']); ?>'s dashboard</a>
        </div>
      <?php endif; ?>

      <div class="divider">or</div>

      <div class="create-account">
        New to TechHub? <a href="<?php echo htmlspecialchars($signupUrl, ENT_QUOTES, 'UTF-8'); ?>">Create an account →</a>
      </div>
    </div>

    <div class="content">
      <?php if ($rememberedAccounts): ?>
        <div class="chooser-card">
          <h2>Choose an account</h2>
          <p class="chooser-sub">Select a saved account to continue to TechHub. Only one account is active at a time.</p>
          <div class="chooser-list">
            <?php foreach ($rememberedAccounts as $acc): ?>
              <?php
                $isActiveAcc = $existingUser !== null && (int) $existingUser['id'] === (int) $acc['user_id'];
                $initial = strtoupper(mb_substr($acc['display_name'], 0, 1));
              ?>
              <div class="chooser-item<?php echo $isActiveAcc ? ' active-acc' : ''; ?>">
                <div class="chooser-meta">
                  <div class="chooser-avatar"><?php echo e($initial); ?></div>
                  <div>
                    <div class="chooser-name"><?php echo e($acc['display_name']); ?></div>
                    <div class="chooser-email"><?php echo e($acc['masked_email']); ?></div>
                    <div class="chooser-badges">
                      <span class="chooser-badge"><?php echo e(ucfirst($acc['role'])); ?></span>
                      <?php if ($isActiveAcc): ?><span class="chooser-badge active">Active</span><?php else: ?><span class="chooser-badge">Saved</span><?php endif; ?>
                      <?php if ($acc['requires_password']): ?><span class="chooser-badge">Password required</span><?php endif; ?>
                    </div>
                  </div>
                </div>
                <div class="chooser-actions">
                  <?php if (!$isActiveAcc): ?>
                    <form method="post" action="" style="margin:0;">
                      <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                      <input type="hidden" name="form_action" value="switch_account">
                      <input type="hidden" name="selector" value="<?php echo e($acc['selector']); ?>">
                      <input type="hidden" name="next" value="<?php echo e($next); ?>">
                      <button type="submit" class="btn-switch"><?php echo $acc['requires_password'] ? 'Verify &amp; Switch' : 'Switch'; ?></button>
                    </form>
                  <?php endif; ?>
                  <form method="post" action="" style="margin:0;">
                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                    <input type="hidden" name="form_action" value="remove_account">
                    <input type="hidden" name="selector" value="<?php echo e($acc['selector']); ?>">
                    <button type="submit" class="btn-remove">Remove</button>
                  </form>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <div class="chooser-footer">
            <span>Up to 5 remembered accounts saved on this browser.</span>
            <form method="post" action="" style="margin:0;">
              <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
              <input type="hidden" name="form_action" value="logout_all">
              <button type="submit" class="btn-logout-all">Log out all accounts</button>
            </form>
          </div>
        </div>
      <?php endif; ?>

      <h1>Browse first. Sign in when ready.</h1>
      <p class="desc">An account is required to add to cart, manage bidding, manage trading, and submit reviews. You can explore the marketplace freely without signing in.</p>
      <div class="returning-label">Returning to your action</div>
      <div class="returning-box">
        ● Product details → Add to cart. After signing in, we'll continue with your selected action.
      </div>
    </div>
  </div>

  <!-- FOOTER -->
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
      <?php include __DIR__ . '/includes/social-media-links.php'; ?>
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