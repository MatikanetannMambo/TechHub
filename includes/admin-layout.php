<?php
$adminPages = [
    'dashboard' => ['Dashboard', 'admin/dashboard.php'],
    'users' => ['Manage Users', 'admin/users.php'],
    'products' => ['Manage Products', 'admin/products.php'],
    'orders' => ['Manage Orders', 'admin/orders.php'],
    'bidding' => ['Manage Bidding', 'admin/bidding.php'],
    'trading' => ['Manage Trading', 'admin/trading.php'],
    'reviews' => ['Reviews', 'admin/reviews.php'],
    'reports' => ['Reports', 'admin/reports.php'],
];
?>
<script src="<?php echo htmlspecialchars(url('includes/interaction.js'), ENT_QUOTES, 'UTF-8'); ?>" defer></script>
<div class="admin-shell">
  <header class="admin-masthead">
    <a class="admin-logo" href="<?php echo url('admin/dashboard.php'); ?>">TECH<span>HUB</span></a>
    <div style="display:flex;align-items:center;gap:14px;">
      <a class="admin-logout" href="<?php echo url('index.php?switch=1'); ?>" style="text-decoration:none;">Switch account</a>
      <form method="post" action="<?php echo htmlspecialchars(url('auth/logout.php'), ENT_QUOTES, 'UTF-8'); ?>" style="display:inline;margin:0;">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(function_exists('csrf_token') ? csrf_token() : '', ENT_QUOTES, 'UTF-8'); ?>">
        <button type="submit" class="admin-logout" style="background:transparent;border:0;padding:0;cursor:pointer;font-family:inherit;">Log out → Home</button>
      </form>
    </div>
  </header>
  <div class="admin-layout">
  <aside class="admin-sidebar">
    <nav class="admin-nav" aria-label="Admin navigation">
      <p class="admin-nav-label">NAVIGATION</p>
      <?php foreach ($adminPages as $key => $page): ?>
        <a href="<?php echo url($page[1]); ?>"<?php echo $activeAdminPage === $key ? ' class="active" aria-current="page"' : ''; ?>><?php echo htmlspecialchars($page[0], ENT_QUOTES, 'UTF-8'); ?></a>
      <?php endforeach; ?>
    </nav>
  </aside>
  <div class="admin-main">
    <main class="admin-content">
