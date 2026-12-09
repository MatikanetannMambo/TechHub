<?php
$buyerActivePages = [
    'home.php' => 'home',
    'shops.php' => 'shops',
    'categories.php' => 'shops',
    'orders.php' => 'orders',
    'bidding.php' => 'bidding',
    'place-bid.php' => 'bidding',
    'my-bids.php' => 'bidding',
    'manage-bidding.php' => 'bidding',
    'trading.php' => 'trading',
    'make-trade-offer.php' => 'trading',
    'my-trades.php' => 'trading',
    'manage-trading.php' => 'trading',
    'account.php' => 'account',
    'cart.php' => 'cart',
    'product-details.php' => 'shops',
    'contact.php' => 'contact',
    'privacy.php' => 'privacy',
    'terms.php' => 'terms',
    'reviews.php' => 'reviews',
];
$buyerCurrentPage = basename($_SERVER['SCRIPT_NAME']);
$buyerActivePage = $buyerActivePages[$buyerCurrentPage] ?? '';
$buyerNavItems = [
    'home' => ['Home', 'buyer/home.php'],
    'shops' => ['Browse &amp; shops', 'buyer/shops.php'],
    'orders' => ['Orders', 'buyer/orders.php'],
    'bidding' => ['Bidding', 'buyer/manage-bidding.php'],
    'trading' => ['Trading', 'buyer/manage-trading.php'],
    'account' => ['Account', 'buyer/account.php'],
    'cart' => [ui_icon('cart', 15) . ' Cart <span class="buyer-cart-count" data-cart-count aria-label="0 items">0</span>', 'buyer/cart.php'],
];
?>
<header class="buyer-header" data-buyer-id="<?php echo isset($currentUser['id']) ? (int) $currentUser['id'] : 0; ?>">
  <a class="buyer-logo" href="<?php echo url('buyer/home.php'); ?>">TECH<span>HUB</span></a>
  <form class="buyer-search" method="get" action="<?php echo htmlspecialchars(url('buyer/shops.php'), ENT_QUOTES, 'UTF-8'); ?>">
    <span aria-hidden="true"><?php echo ui_icon('search', 16); ?></span>
    <input type="search" name="q" value="<?php echo isset($_GET['q']) && is_string($_GET['q']) ? htmlspecialchars($_GET['q'], ENT_QUOTES, 'UTF-8') : ''; ?>" placeholder="Search products, categories or shops" aria-label="Search products, categories or shops">
    <button type="submit" aria-label="Search">Search</button>
  </form>
  <div class="buyer-header-actions">
    <div class="buyer-account-actions">
      <a class="buyer-profile-link" href="<?php echo url('buyer/account.php'); ?>">Profile</a>
      <a class="buyer-profile-link" href="<?php echo url('index.php?switch=1'); ?>">Switch account</a>
      <form method="post" action="<?php echo htmlspecialchars(url('auth/logout.php'), ENT_QUOTES, 'UTF-8'); ?>" style="display:inline;margin:0;">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(function_exists('csrf_token') ? csrf_token() : '', ENT_QUOTES, 'UTF-8'); ?>">
        <button type="submit" class="buyer-logout-link" style="background:transparent;cursor:pointer;font-family:inherit;">Log out</button>
      </form>
    </div>
  </div>
</header>
<nav class="buyer-nav" aria-label="Buyer navigation">
  <?php foreach ($buyerNavItems as $key => $item): ?>
    <a href="<?php echo url($item[1]); ?>"<?php echo $buyerActivePage === $key ? ' class="active" aria-current="page"' : ''; ?>><?php echo $item[0]; ?></a>
  <?php endforeach; ?>
</nav>
<script src="<?php echo htmlspecialchars(url('includes/cart.js'), ENT_QUOTES, 'UTF-8'); ?>" defer></script>
<script src="<?php echo htmlspecialchars(url('includes/interaction.js'), ENT_QUOTES, 'UTF-8'); ?>" defer></script>
