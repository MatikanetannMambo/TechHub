<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/product-service.php';
$currentUser = require_role('buyer');
$sortOrder = isset($_GET['sort']) && is_string($_GET['sort']) && in_array($_GET['sort'], ['newest', 'price-low', 'price-high'], true) ? $_GET['sort'] : 'newest';
$products = get_active_products(['sort' => $sortOrder === 'newest' ? 'newest' : 'default']);

$categories = array_column(get_active_categories(), 'name');
$conditionOptions = array_values(array_unique(array_column($products, 'condition')));
$activeCategory = isset($_GET['category']) && is_string($_GET['category']) && in_array($_GET['category'], $categories, true) ? $_GET['category'] : '';
$searchTerm = isset($_GET['q']) && is_string($_GET['q']) ? substr(trim($_GET['q']), 0, 100) : '';
$minPriceInput = $_GET['min_price'] ?? null;
$maxPriceInput = $_GET['max_price'] ?? null;
$minPrice = is_string($minPriceInput) ? filter_var($minPriceInput, FILTER_VALIDATE_INT) : false;
$maxPrice = is_string($maxPriceInput) ? filter_var($maxPriceInput, FILTER_VALIDATE_INT) : false;
$minPrice = is_int($minPrice) && $minPrice >= 0 ? $minPrice : null;
$maxPrice = is_int($maxPrice) && $maxPrice >= 0 ? $maxPrice : null;
$usageRange = isset($_GET['usage']) && is_string($_GET['usage']) && in_array($_GET['usage'], ['0-10', '11-50', '51+'], true) ? $_GET['usage'] : '';
$requestedConditions = $_GET['condition'] ?? [];
$selectedConditions = [];
if (is_array($requestedConditions)) {
  foreach ($requestedConditions as $condition) {
    if (is_string($condition) && in_array($condition, $conditionOptions, true)) {
      $selectedConditions[] = $condition;
    }
  }
}
$selectedConditions = array_values(array_unique($selectedConditions));
$listing = isset($_GET['listing']) && is_string($_GET['listing']) && in_array($_GET['listing'], ['new-arrivals', 'used', 'featured'], true) ? $_GET['listing'] : 'used';
$sortOrder = isset($_GET['sort']) && is_string($_GET['sort']) && in_array($_GET['sort'], ['newest', 'price-low', 'price-high'], true) ? $_GET['sort'] : 'newest';
$featuredIds = ['a', 'laptop-a', 'tablet-a', 'camera-a'];
$newArrivalIds = ['f', 'laptop-c', 'tablet-c', 'camera-c'];
$filtered = [];
foreach ($products as $pid => $product) {
  if ($activeCategory !== '' && $product['category'] !== $activeCategory) { continue; }
  if ($searchTerm !== '' && stripos($product['name'] . ' ' . $product['category'], $searchTerm) === false) { continue; }
  if ($minPrice !== null && $product['price'] < $minPrice) { continue; }
  if ($maxPrice !== null && $product['price'] > $maxPrice) { continue; }
  if ($selectedConditions && !in_array($product['condition'], $selectedConditions, true)) { continue; }
  if ($listing === 'featured' && !in_array($pid, $featuredIds, true) && !empty($product['is_legacy_catalog_item'])) { continue; }
  if ($listing === 'new-arrivals' && !in_array($pid, $newArrivalIds, true) && !empty($product['is_legacy_catalog_item'])) { continue; }
  $usageCount = null;
  if (!empty($product['usage']) && preg_match('/^\d+/', $product['usage'], $usageMatch)) {
    $usageCount = (int)$usageMatch[0];
  }
  if ($usageCount !== null && $usageRange === '0-10' && $usageCount > 10) { continue; }
  if ($usageCount !== null && $usageRange === '11-50' && ($usageCount < 11 || $usageCount > 50)) { continue; }
  if ($usageCount !== null && $usageRange === '51+' && $usageCount < 51) { continue; }
  $filtered[$pid] = $product;
}
if ($sortOrder === 'price-low') {
  uasort($filtered, static function ($left, $right) { return $left['price'] <=> $right['price']; });
} elseif ($sortOrder === 'price-high') {
  uasort($filtered, static function ($left, $right) { return $right['price'] <=> $left['price']; });
}
$resultCount = count($filtered);
$heading = $searchTerm !== '' ? $searchTerm : ($activeCategory !== '' ? $activeCategory : 'All products');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Shops</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }
  body { background-color: #f5f3ef; color: #222; }
  .header { background-color: #1f3d2b; display: flex; align-items: center; padding: 14px 40px; gap: 20px; }
  .logo { color: #fff; font-size: 22px; font-weight: bold; letter-spacing: 1px; white-space: nowrap; }
  .logo .light { font-weight: normal; opacity: 0.85; }
  .header-center { flex: 1; display: flex; justify-content: center; }
  .search-bar { width: 100%; max-width: 620px; background: #fff; border-radius: 4px; display: flex; align-items: center; padding: 8px 12px; gap: 8px; }
  .search-bar input { border: none; outline: none; width: 100%; font-size: 14px; }
  .header-user { display: flex; align-items: center; gap: 12px; font-size: 13px; color: #fff; white-space: nowrap; }
  .header-user a { color: #f0a500; text-decoration: none; }
  .nav { background-color: #fff; display: flex; align-items: center; padding: 14px 40px; gap: 28px; font-size: 14px; border-bottom: 1px solid #e5e5e5; }
  .nav a { text-decoration: none; color: #333; }
  .nav a.active { color: #2e8b57; font-weight: bold; }
  .nav-right { margin-left: auto; }
  .page-head { padding: 24px 40px 0; max-width: 1400px; margin: 0 auto; }
  .breadcrumb { font-size: 12px; color: #999; margin-bottom: 10px; }
  .page-head h1 { font-size: 32px; margin-bottom: 6px; color: #1f3d2b; }
  .page-head .subtext { font-size: 13px; color: #666; }
  .category-pills { display: flex; flex-wrap: wrap; gap: 9px; margin-top: 16px; }
  .category-pills a { padding: 8px 15px; border: 1px solid #b9cfc1; border-radius: 20px; background: #fff; color: #2e8b57; font-size: 12px; font-weight: bold; text-decoration: none; }
  .category-pills a:hover, .category-pills a.active { border-color: #064b3a; background: #064b3a; color: #fff; }
  .browse-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 16px; padding-bottom: 10px; border-bottom: 1px solid #e5e5e5; }
  .browse-tabs a { padding: 9px 14px; border: 1px solid #e5e5e5; border-radius: 4px; background: #fff; color: #555; font-size: 12px; text-decoration: none; }
  .browse-tabs a:hover, .browse-tabs a.active { border-color: #cde4d8; background: #e6f2ec; color: #1f3d2b; font-weight: bold; }
  .layout { display: flex; gap: 24px; padding: 20px 40px 40px; max-width: 1400px; margin: 0 auto; align-items: flex-start; }
  .sidebar { background: #fff; border: 1px solid #e5e5e5; border-radius: 8px; padding: 20px; width: 220px; flex-shrink: 0; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
  .filter-block { margin-bottom: 22px; }
  .filter-block h4 { font-size: 11px; letter-spacing: 1px; color: #777; margin-bottom: 10px; text-transform: uppercase; }
  .filter-block input[type="text"], .filter-block select { width: 100%; padding: 8px 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 13px; background: #f7f7f7; outline: none; }
  .price-row { display: flex; align-items: center; gap: 6px; }
  .price-row input { width: 100%; padding: 6px 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 12px; background: #f7f7f7; outline: none; }
  .price-row span { font-size: 12px; color: #777; }
  .check-row { display: flex; align-items: center; gap: 8px; font-size: 13px; color: #333; margin-bottom: 8px; }
  .check-row input { margin: 0; }
  .cat-link { display: block; font-size: 13px; color: #333; text-decoration: none; padding: 6px 0; }
  .cat-link.active { color: #2e8b57; font-weight: bold; }
  .cat-link:hover { color: #2e8b57; }
  .btn-apply { width: 100%; background-color: #2e8b57; color: #fff; border: none; padding: 10px; border-radius: 4px; font-size: 13px; font-weight: bold; cursor: pointer; margin-bottom: 10px; }
  .clear-link { display: block; text-align: center; font-size: 12px; color: #2e8b57; text-decoration: none; }
  .results { flex: 1; }
  .results-top { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 16px; }
  .results-top h3 { font-size: 16px; margin-bottom: 8px; }
  .filter-tags { display: flex; gap: 8px; flex-wrap: wrap; }
  .tag { background: #fff; border: 1px solid #ddd; border-radius: 20px; padding: 4px 12px; font-size: 12px; color: #555; text-decoration: none; }
  .grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
  .product-card { background: #fff; border-radius: 8px; padding: 14px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
  .product-tag { font-size: 10px; color: #2e8b57; letter-spacing: 0.5px; margin-bottom: 10px; text-transform: uppercase; }
  .product-img { background: linear-gradient(145deg, #e6f2ec, #f7f4ee); border-radius: 6px; height: 132px; display: flex; align-items: center; justify-content: center; color: #1f3d2b; font-size: 54px; margin-bottom: 12px; overflow: hidden; }
  .product-img img { width: 100%; height: 100%; object-fit: contain; }
  .product-name { font-size: 15px; font-weight: bold; margin-bottom: 8px; }
  .product-meta { display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; }
  .price { font-size: 18px; color: #2e8b57; font-weight: bold; }
  .badge { font-size: 11px; color: #2e8b57; background: #e6f2ec; padding: 3px 8px; border-radius: 10px; }
  .bids { font-size: 12px; color: #888; margin-bottom: 8px; }
  .view-link { font-size: 12px; color: #2e8b57; text-decoration: none; }
  .sort-control { display: flex; align-items: center; gap: 8px; font-size: 12px; color: #555; }
  .sort-control select { padding: 7px 10px; border: 1px solid #d5ded8; border-radius: 4px; background: #fff; color: #333; font-size: 12px; }
  .no-results { padding: 32px; border: 1px solid #e5e5e5; border-radius: 8px; background: #fff; text-align: center; }
  .no-results h2 { margin-bottom: 8px; color: #1f3d2b; font-size: 18px; }
  .no-results p { margin-bottom: 16px; color: #666; font-size: 13px; }
  .no-results a { display: inline-block; padding: 9px 14px; border-radius: 4px; background: #2e8b57; color: #fff; font-size: 12px; font-weight: bold; text-decoration: none; }
  .shop-directory { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-top: 24px; }
  .shop-directory-card { display: flex; align-items: center; gap: 12px; padding: 14px; border: 1px solid #dbece2; border-radius: 10px; background: #fff; color: #222; text-decoration: none; }
  .shop-directory-card:hover { border-color: #2e8b57; box-shadow: 0 3px 10px rgba(31,61,43,.08); }
  .shop-directory-icon { display: grid; width: 36px; height: 36px; flex: 0 0 36px; place-items: center; border-radius: 50%; background: #e6f2ec; color: #2e8b57; font-weight: bold; }
  .shop-directory-card strong, .shop-directory-card small { display: block; }
  .shop-directory-card strong { margin-bottom: 3px; font-size: 12px; }
  .shop-directory-card small { color: #777; font-size: 10px; }
  .shop-directory-card .shop-directory-link { margin-left: auto; color: #2e8b57; font-size: 10px; white-space: nowrap; }
  @media (max-width: 900px) { .layout { padding-right: 24px; padding-left: 24px; } .grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
  @media (max-width: 640px) { .layout { display: block; padding: 18px; } .sidebar { width: 100%; margin-bottom: 20px; } .page-head { padding: 20px 18px 0; } .grid { grid-template-columns: 1fr; } .results-top { align-items: flex-start; } }
  .footer { background-color: #1f3d2b; color: #fff; padding: 40px; display: flex; gap: 60px; justify-content: space-between; margin-top: 40px; }
  .footer-col h4 { font-size: 14px; margin-bottom: 14px; }
  .footer-col a, .footer-col p { display: block; color: #cfd8d2; font-size: 13px; text-decoration: none; margin-bottom: 8px; }
  .btn-learn { background-color: #f0a500; color: #1f3d2b; border: none; padding: 10px 18px; border-radius: 4px; font-size: 13px; font-weight: bold; cursor: pointer; }
</style>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/buyer-header.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body>
  <?php include '../includes/buyer-header.php'; ?>

  <div class="page-head">
    <div class="breadcrumb">Home / Browse &amp; Shops<?php if ($activeCategory !== ''): ?> / <?php echo htmlspecialchars($activeCategory, ENT_QUOTES, 'UTF-8'); ?><?php endif; ?></div>
    <h1>Browse &amp; Shops</h1>
    <p class="subtext">Discover tech gear, accessories, and collectibles from verified sellers.</p>
    <nav class="category-pills" aria-label="Browse product categories">
      <?php $categoryQuery = $_GET; unset($categoryQuery['category'], $categoryQuery['min_price'], $categoryQuery['max_price'], $categoryQuery['usage'], $categoryQuery['condition'], $categoryQuery['sort']); $categoryQuery['listing'] = $listing; ?>
      <a href="<?php echo htmlspecialchars(url('buyer/shops.php') . '?' . http_build_query($categoryQuery), ENT_QUOTES, 'UTF-8'); ?>" class="<?php echo $activeCategory === '' ? 'active' : ''; ?>"<?php echo $activeCategory === '' ? ' aria-current="page"' : ''; ?>>All categories</a>
      <?php foreach ($categories as $category): ?>
        <?php $categoryQuery['category'] = $category; ?>
        <a href="<?php echo htmlspecialchars(url('buyer/shops.php') . '?' . http_build_query($categoryQuery), ENT_QUOTES, 'UTF-8'); ?>" class="<?php echo $activeCategory === $category ? 'active' : ''; ?>"<?php echo $activeCategory === $category ? ' aria-current="page"' : ''; ?>><?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?></a>
      <?php endforeach; ?>
    </nav>
    <nav class="browse-tabs" aria-label="Browse marketplace">
      <a href="#shop-listings" class="active" aria-current="page">Items</a>
      <a href="#shop-directory">Shops listing</a>
      <a href="<?php echo url('buyer/bidding.php'); ?>">Available bids</a>
      <a href="<?php echo url('buyer/trading.php'); ?>">Available trades</a>
    </nav>
  </div>

  <div class="layout">
    <form class="sidebar" method="get" action="<?php echo htmlspecialchars(url('buyer/shops.php'), ENT_QUOTES, 'UTF-8'); ?>">
      <input type="hidden" name="listing" value="<?php echo htmlspecialchars($listing, ENT_QUOTES, 'UTF-8'); ?>">
      <?php if ($activeCategory !== ''): ?><input type="hidden" name="category" value="<?php echo htmlspecialchars($activeCategory, ENT_QUOTES, 'UTF-8'); ?>"><?php endif; ?>
      <div class="filter-block"><h4>Search</h4><input type="text" name="q" value="<?php echo htmlspecialchars($searchTerm, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Search products" aria-label="Search products"></div>
      <div class="filter-block"><h4>Price</h4><div class="price-row"><input type="number" name="min_price" min="0" value="<?php echo $minPrice !== null ? $minPrice : ''; ?>" placeholder="₱0" aria-label="Minimum price"><span>–</span><input type="number" name="max_price" min="0" value="<?php echo $maxPrice !== null ? $maxPrice : ''; ?>" placeholder="₱100,000" aria-label="Maximum price"></div></div>
      <div class="filter-block"><h4>Usage Count</h4><select name="usage" disabled aria-describedby="usage-count-note"><option>Not provided</option></select><small id="usage-count-note">Usage counts were not included in the product details.</small></div>
      <div class="filter-block">
        <h4>Condition</h4>
        <?php foreach ($conditionOptions as $condition): ?>
          <label class="check-row"><input type="checkbox" name="condition[]" value="<?php echo htmlspecialchars($condition, ENT_QUOTES, 'UTF-8'); ?>"<?php echo in_array($condition, $selectedConditions, true) ? ' checked' : ''; ?>> <?php echo htmlspecialchars($condition, ENT_QUOTES, 'UTF-8'); ?></label>
        <?php endforeach; ?>
      </div>
      <button class="btn-apply" type="submit">Apply filters</button>
      <a href="<?php echo htmlspecialchars(url('buyer/shops.php') . '?' . http_build_query(['listing' => $listing]), ENT_QUOTES, 'UTF-8'); ?>" class="clear-link">Clear all filters</a>
    </form>

    <div class="results" id="shop-listings">
      <p class="cart-action-status" id="cart-action-status" role="status" aria-live="polite"></p>
      <div class="results-top">
        <div>
          <h3><?php echo $resultCount; ?> result<?php echo $resultCount === 1 ? '' : 's'; ?> for "<?php echo htmlspecialchars($heading, ENT_QUOTES, 'UTF-8'); ?>"</h3>
          <div class="filter-tags">
            <?php if ($activeCategory !== ''): ?><a href="<?php echo htmlspecialchars(url('buyer/shops.php') . '?' . http_build_query(['listing' => $listing]), ENT_QUOTES, 'UTF-8'); ?>" class="tag"><?php echo htmlspecialchars($activeCategory, ENT_QUOTES, 'UTF-8'); ?> ×</a><?php endif; ?>
            <?php if ($searchTerm !== ''): ?><span class="tag"><?php echo htmlspecialchars($searchTerm, ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>
          </div>
        </div>
        <form class="sort-control" method="get" action="<?php echo htmlspecialchars(url('buyer/shops.php'), ENT_QUOTES, 'UTF-8'); ?>">
          <?php foreach (['listing' => $listing, 'category' => $activeCategory, 'q' => $searchTerm, 'min_price' => $minPrice, 'max_price' => $maxPrice, 'usage' => $usageRange] as $filterName => $filterValue): ?>
            <?php if ($filterValue !== '' && $filterValue !== null): ?><input type="hidden" name="<?php echo htmlspecialchars($filterName, ENT_QUOTES, 'UTF-8'); ?>" value="<?php echo htmlspecialchars((string)$filterValue, ENT_QUOTES, 'UTF-8'); ?>"><?php endif; ?>
          <?php endforeach; ?>
          <?php foreach ($selectedConditions as $condition): ?><input type="hidden" name="condition[]" value="<?php echo htmlspecialchars($condition, ENT_QUOTES, 'UTF-8'); ?>"><?php endforeach; ?>
          <label for="sort-order">Sort</label>
          <select name="sort" id="sort-order" onchange="this.form.submit()">
            <option value="newest"<?php echo $sortOrder === 'newest' ? ' selected' : ''; ?>>Newest first</option>
            <option value="price-low"<?php echo $sortOrder === 'price-low' ? ' selected' : ''; ?>>Price: low to high</option>
            <option value="price-high"<?php echo $sortOrder === 'price-high' ? ' selected' : ''; ?>>Price: high to low</option>
          </select>
        </form>
      </div>

      <?php if ($resultCount === 0): ?>
        <div class="no-results"><h2>No matching products</h2><p>Try changing your search or filters to see more listings.</p><a href="<?php echo htmlspecialchars(url('buyer/shops.php') . '?' . http_build_query(['listing' => $listing]), ENT_QUOTES, 'UTF-8'); ?>">Clear filters</a></div>
      <?php else: ?>
        <div class="grid">
          <?php foreach ($filtered as $pid => $p): ?>
            <div class="product-card">
              <div class="product-tag">Used products</div>
              <div class="product-img"><img src="<?php echo htmlspecialchars(url($p['images'][0]), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8'); ?>"></div>
              <div class="product-name"><?php echo htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8'); ?></div>
              <div class="product-meta"><span class="price">₱<?php echo number_format($p['price']); ?></span><span class="badge"><?php echo htmlspecialchars($p['condition'], ENT_QUOTES, 'UTF-8'); ?></span></div>
              <div class="bids"><?php echo (int) $p['stock_quantity'] > 0 ? ((int) $p['stock_quantity'] . ' in stock') : 'Out of stock'; ?></div>
              <a href="<?php echo url('buyer/product-details.php?id=' . urlencode((string) $pid)); ?>" class="view-link">View product details →</a>
              <?php if ((int) $p['stock_quantity'] > 0): ?>
                <button class="cart-add-button" type="button" data-cart-add data-product-id="<?php echo htmlspecialchars((string) $pid, ENT_QUOTES, 'UTF-8'); ?>" data-product-name="<?php echo htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8'); ?>" data-product-price="<?php echo (int) $p['price']; ?>" data-product-image="<?php echo htmlspecialchars(url($p['images'][0]), ENT_QUOTES, 'UTF-8'); ?>">Add to Cart</button>
              <?php else: ?>
                <button class="cart-add-button" type="button" disabled style="opacity:0.6;cursor:not-allowed;">Out of Stock</button>
              <?php endif; ?>
              <div class="shop-strip">
                <strong><?php echo htmlspecialchars($p['shop_name'] ?: 'TechHub Marketplace', ENT_QUOTES, 'UTF-8'); ?></strong>
                <a href="#shop-listings">View items →</a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <section class="shop-directory" id="shop-directory" aria-label="Shop listings">
        <a class="shop-directory-card" href="#shop-listings">
          <span class="shop-directory-icon" aria-hidden="true">T</span>
          <span><strong>TechnoHub Pro</strong><small>Gadgets · Verified seller</small></span>
          <span class="shop-directory-link">View items →</span>
        </a>
      </section>
    </div>
  </div>

  <?php include '../includes/buyer-footer.php'; ?>
</body>
</html>