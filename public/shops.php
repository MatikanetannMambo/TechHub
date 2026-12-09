<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/services/product-service.php';

$categories = array_column(get_active_categories(), 'name');
$conditionOptions = get_active_product_conditions();
$parsed = parse_shop_filters($_GET, $categories, $conditionOptions);
$activeCategory = $parsed['category'];
$searchTerm = $parsed['q'];
$minPrice = $parsed['min_price'];
$maxPrice = $parsed['max_price'];
$usageRange = $parsed['usage'];
$selectedConditions = $parsed['conditions'];
$sortOrder = $parsed['sort'];
$filterError = $parsed['filter_error'];

$filtered = $filterError !== '' ? [] : get_active_products([
  'category' => $activeCategory,
  'q' => $searchTerm,
  'min_price' => $minPrice,
  'max_price' => $maxPrice,
  'usage' => $usageRange,
  'conditions' => $selectedConditions,
  'sort' => $sortOrder,
]);
$resultCount = count($filtered);
$heading = $searchTerm !== '' ? $searchTerm : ($activeCategory !== '' ? $activeCategory : 'All products');
$baseFilterParams = array_filter([
  'q' => $searchTerm,
  'min_price' => $minPrice !== null ? (string) $minPrice : '',
  'max_price' => $maxPrice !== null ? (string) $maxPrice : '',
  'usage' => $usageRange,
  'sort' => $sortOrder !== 'newest' ? $sortOrder : '',
], static fn($v) => $v !== '');
if ($selectedConditions !== []) {
  $baseFilterParams['condition'] = $selectedConditions;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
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
  .btn-signin { background-color: #2e8b57; color: #fff; border: none; padding: 8px 18px; border-radius: 4px; font-size: 13px; cursor: pointer; text-decoration: none; display: inline-block; white-space: nowrap; }
  .nav { background-color: #fff; display: flex; align-items: center; padding: 14px 40px; gap: 28px; font-size: 14px; border-bottom: 1px solid #e5e5e5; }
  .nav a { text-decoration: none; color: #333; }
  .nav a.active { font-weight: bold; }
  .nav-right { margin-left: auto; }
  .page-head { padding: 24px 40px 0; max-width: 1400px; margin: 0 auto; }
  .breadcrumb { font-size: 12px; color: #999; margin-bottom: 10px; }
  .page-head h1 { font-size: 36px; margin-bottom: 6px; }
  .page-head .subtext { font-size: 13px; color: #666; }
  .tabs { display: flex; gap: 8px; padding: 20px 40px 0; max-width: 1400px; margin: 0 auto; }
  .tab { padding: 8px 18px; font-size: 13px; border-radius: 4px; background: #fff; border: 1px solid #e0e0e0; color: #333; cursor: pointer; text-decoration: none; }
  .tab.active { background: #1f3d2b; color: #fff; border-color: #1f3d2b; }
  .layout { display: flex; gap: 24px; padding: 20px 40px 40px; max-width: 1400px; margin: 0 auto; align-items: flex-start; }
  .sidebar { background: #fff; border-radius: 8px; padding: 20px; width: 220px; flex-shrink: 0; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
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
  .btn-apply { width: 100%; background-color: #1f3d2b; color: #fff; border: none; padding: 10px; border-radius: 4px; font-size: 13px; font-weight: bold; cursor: pointer; margin-bottom: 10px; }
  .clear-link { display: block; text-align: center; font-size: 12px; color: #2e8b57; text-decoration: none; }
  .results { flex: 1; }
  .results-top { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 16px; }
  .results-top h3 { font-size: 16px; margin-bottom: 8px; }
  .filter-tags { display: flex; gap: 8px; flex-wrap: wrap; }
  .tag { background: #fff; border: 1px solid #ddd; border-radius: 20px; padding: 4px 12px; font-size: 12px; color: #555; text-decoration: none; }
  .sort { font-size: 12px; color: #555; display: flex; align-items: center; gap: 8px; }
  .sort select { padding: 6px 10px; border: 1px solid #ddd; border-radius: 4px; background: #fff; font-size: 12px; outline: none; }
  .grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
  .product-card { background: #fff; border-radius: 8px; padding: 14px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
  .product-tag { font-size: 10px; color: #2e8b57; letter-spacing: 0.5px; margin-bottom: 10px; text-transform: uppercase; }
  .product-img { background: #eee; border-radius: 6px; height: 150px; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #999; font-size: 40px; margin-bottom: 12px; }
  .product-img img { width: 100%; height: 100%; object-fit: contain; }
  .product-img small { font-size: 11px; color: #aaa; margin-top: 6px; }
  .product-name { font-size: 15px; font-weight: bold; margin-bottom: 8px; }
  .product-meta { display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; }
  .price { font-size: 18px; color: #2e8b57; font-weight: bold; }
  .badge { font-size: 11px; color: #2e8b57; background: #e6f2ec; padding: 3px 8px; border-radius: 10px; }
  .bids { font-size: 12px; color: #888; margin-bottom: 8px; }
  .view-link { font-size: 12px; color: #2e8b57; text-decoration: none; }
  .no-results { background: #fff; border-radius: 8px; padding: 40px; text-align: center; color: #777; font-size: 14px; }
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
    <div class="header-center"><form class="search-bar" method="get" action="<?php echo htmlspecialchars(url('public/shops.php'), ENT_QUOTES, 'UTF-8'); ?>"><span><?php echo ui_icon('search', 16); ?></span><input type="text" name="q" value="<?php echo htmlspecialchars($searchTerm, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Search products, categories or shops" aria-label="Search products, categories or shops"></form></div>
    <a href="<?php echo url('index.php'); ?>" class="btn-signin">Sign in / Register</a>
  </div>

  <div class="nav">
    <a href="<?php echo url('public/home.php'); ?>">Home</a>
    <a href="<?php echo url('public/shops.php'); ?>" class="active">Shops</a>
    <a href="<?php echo url('public/categories.php'); ?>">Categories</a>
    <a href="<?php echo url('public/manage-bidding.php'); ?>">Manage Bidding</a>
    <a href="<?php echo url('public/manage-trading.php'); ?>">Manage Trading</a>
    <a href="<?php echo url('index.php?next=buyer/cart.php'); ?>" class="nav-right"><?php echo ui_icon('cart', 15); ?> Cart</a>
  </div>

  <div class="page-head">
    <div class="breadcrumb">Home / Shops<?php if ($activeCategory !== ''): ?> / <?php echo htmlspecialchars($activeCategory, ENT_QUOTES, 'UTF-8'); ?><?php endif; ?></div>
    <h1>Shops</h1>
    <p class="subtext">Browse products publicly. Refine your search by category, price, and condition.</p>
  </div>

  <div class="tabs">
    <a href="<?php echo url('public/shops.php'); ?>" class="tab active">All products</a>
  </div>

  <div class="layout">
    <form class="sidebar" method="get" action="<?php echo htmlspecialchars(url('public/shops.php'), ENT_QUOTES, 'UTF-8'); ?>">
      <?php if ($activeCategory !== ''): ?><input type="hidden" name="category" value="<?php echo htmlspecialchars($activeCategory, ENT_QUOTES, 'UTF-8'); ?>"><?php endif; ?>
      <?php if ($sortOrder !== 'newest'): ?><input type="hidden" name="sort" value="<?php echo htmlspecialchars($sortOrder, ENT_QUOTES, 'UTF-8'); ?>"><?php endif; ?>
      <div class="filter-block"><h4>Search</h4><input type="text" name="q" value="<?php echo htmlspecialchars($searchTerm, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Search products"></div>
      <div class="filter-block">
        <h4>Category</h4>
        <a href="<?php echo htmlspecialchars(url('public/shops.php') . ($baseFilterParams ? '?' . http_build_query($baseFilterParams) : ''), ENT_QUOTES, 'UTF-8'); ?>" class="cat-link <?php echo $activeCategory === '' ? 'active' : ''; ?>">All products</a>
        <?php foreach ($categories as $cat): ?>
          <?php $catParams = $baseFilterParams; $catParams['category'] = $cat; ?>
          <a href="<?php echo htmlspecialchars(url('public/shops.php') . '?' . http_build_query($catParams), ENT_QUOTES, 'UTF-8'); ?>" class="cat-link <?php echo $activeCategory === $cat ? 'active' : ''; ?>"><?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?></a>
        <?php endforeach; ?>
      </div>
      <div class="filter-block"><h4>Price</h4><div class="price-row"><input type="number" name="min_price" min="0" step="1" value="<?php echo $minPrice !== null ? htmlspecialchars((string) $minPrice, ENT_QUOTES, 'UTF-8') : ''; ?>" placeholder="₱0"><span>-</span><input type="number" name="max_price" min="0" step="1" value="<?php echo $maxPrice !== null ? htmlspecialchars((string) $maxPrice, ENT_QUOTES, 'UTF-8') : ''; ?>" placeholder="₱100,000"></div></div>
      <div class="filter-block">
        <h4>Usage Count</h4>
        <select name="usage" aria-label="Usage count">
          <option value=""<?php echo $usageRange === '' ? ' selected' : ''; ?>>All usage counts</option>
          <option value="0-10"<?php echo $usageRange === '0-10' ? ' selected' : ''; ?>>0 - 10 uses</option>
          <option value="11-50"<?php echo $usageRange === '11-50' ? ' selected' : ''; ?>>11 - 50 uses</option>
          <option value="51+"<?php echo $usageRange === '51+' ? ' selected' : ''; ?>>51+ uses</option>
          <option value="not-provided"<?php echo $usageRange === 'not-provided' ? ' selected' : ''; ?>>Not provided</option>
        </select>
      </div>
      <div class="filter-block">
        <h4>Condition</h4>
        <?php foreach ($conditionOptions as $condition): ?>
          <label class="check-row"><input type="checkbox" name="condition[]" value="<?php echo htmlspecialchars($condition, ENT_QUOTES, 'UTF-8'); ?>"<?php echo in_array($condition, $selectedConditions, true) ? ' checked' : ''; ?>> <?php echo htmlspecialchars($condition, ENT_QUOTES, 'UTF-8'); ?></label>
        <?php endforeach; ?>
      </div>
      <button class="btn-apply" type="submit">Apply filters</button>
      <a href="<?php echo url('public/shops.php'); ?>" class="clear-link">Clear all filters</a>
    </form>

    <div class="results">
      <?php if ($filterError !== ''): ?>
        <div class="no-results" role="alert" style="margin-bottom:16px;padding:16px;color:#c9302c;border:1px solid #f5c6cb;background:#fbeaea;"><?php echo htmlspecialchars($filterError, ENT_QUOTES, 'UTF-8'); ?></div>
      <?php endif; ?>
      <div class="results-top">
        <div>
          <h3><?php echo $resultCount; ?> result<?php echo $resultCount === 1 ? '' : 's'; ?> for "<?php echo htmlspecialchars($heading, ENT_QUOTES, 'UTF-8'); ?>"</h3>
          <div class="filter-tags">
            <?php if ($activeCategory !== ''): ?><a href="<?php echo htmlspecialchars(url('public/shops.php') . ($baseFilterParams ? '?' . http_build_query($baseFilterParams) : ''), ENT_QUOTES, 'UTF-8'); ?>" class="tag"><?php echo htmlspecialchars($activeCategory, ENT_QUOTES, 'UTF-8'); ?> ×</a><?php endif; ?>
            <?php if ($searchTerm !== ''): ?><span class="tag"><?php echo htmlspecialchars($searchTerm, ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>
            <?php if ($usageRange !== ''): ?><span class="tag">Usage: <?php echo htmlspecialchars($usageRange, ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>
          </div>
        </div>
        <form class="sort" method="get" action="<?php echo htmlspecialchars(url('public/shops.php'), ENT_QUOTES, 'UTF-8'); ?>">
          <?php if ($activeCategory !== ''): ?><input type="hidden" name="category" value="<?php echo htmlspecialchars($activeCategory, ENT_QUOTES, 'UTF-8'); ?>"><?php endif; ?>
          <?php if ($searchTerm !== ''): ?><input type="hidden" name="q" value="<?php echo htmlspecialchars($searchTerm, ENT_QUOTES, 'UTF-8'); ?>"><?php endif; ?>
          <?php if ($minPrice !== null): ?><input type="hidden" name="min_price" value="<?php echo htmlspecialchars((string) $minPrice, ENT_QUOTES, 'UTF-8'); ?>"><?php endif; ?>
          <?php if ($maxPrice !== null): ?><input type="hidden" name="max_price" value="<?php echo htmlspecialchars((string) $maxPrice, ENT_QUOTES, 'UTF-8'); ?>"><?php endif; ?>
          <?php if ($usageRange !== ''): ?><input type="hidden" name="usage" value="<?php echo htmlspecialchars($usageRange, ENT_QUOTES, 'UTF-8'); ?>"><?php endif; ?>
          <?php foreach ($selectedConditions as $condition): ?><input type="hidden" name="condition[]" value="<?php echo htmlspecialchars($condition, ENT_QUOTES, 'UTF-8'); ?>"><?php endforeach; ?>
          Sort:
          <select name="sort" onchange="this.form.submit()">
            <option value="newest"<?php echo $sortOrder === 'newest' ? ' selected' : ''; ?>>Newest first</option>
            <option value="price-low"<?php echo $sortOrder === 'price-low' ? ' selected' : ''; ?>>Price: low to high</option>
            <option value="price-high"<?php echo $sortOrder === 'price-high' ? ' selected' : ''; ?>>Price: high to low</option>
          </select>
        </form>
      </div>

      <?php if ($resultCount === 0): ?>
        <div class="no-results">No products found matching your criteria.</div>
      <?php else: ?>
        <div class="grid">
          <?php foreach ($filtered as $pid => $p): ?>
            <div class="product-card">
              <div class="product-tag"><?php echo htmlspecialchars($p['category'], ENT_QUOTES, 'UTF-8'); ?></div>
              <a class="product-img product-image-link" href="<?php echo url('public/product-details.php?id=' . urlencode((string) $pid)); ?>"><img src="<?php echo htmlspecialchars(url($p['images'][0]), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8'); ?>"></a>
              <div class="product-name"><?php echo htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8'); ?></div>
              <div class="product-meta"><span class="price">₱<?php echo number_format($p['price']); ?></span><span class="badge"><?php echo htmlspecialchars($p['condition'], ENT_QUOTES, 'UTF-8'); ?></span></div>
              <div class="bids"><?php echo (int) $p['stock_quantity'] > 0 ? ((int) $p['stock_quantity'] . ' in stock') : 'Out of stock'; ?></div>
              <a href="<?php echo url('public/product-details.php?id=' . urlencode((string) $pid)); ?>" class="view-link">View product details →</a>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="footer">
    <div class="footer-col"><h4>Privacy & Legal</h4><a href="<?php echo url('public/privacy.php'); ?>">Privacy Policy</a><a href="<?php echo url('public/terms.php'); ?>">Terms of Service</a><a href="<?php echo url('public/home.php'); ?>">Home</a></div>
    <div class="footer-col"><h4>Contact Us</h4><a href="<?php echo url('public/contact.php'); ?>">Contact Us</a><a href="mailto:hello@techhub.com">hello@techhub.com</a><?php include __DIR__ . '/../includes/social-media-links.php'; ?></div>
    <div class="footer-col"><h4>Reviews</h4><a href="<?php echo url('public/reviews.php'); ?>">View Reviews</a><a href="<?php echo url('public/submit-review.php'); ?>">Submit a Review</a></div>
    <div class="footer-col"><h4>About TechHub</h4><a href="<?php echo url('public/about.php#mission'); ?>">Our Mission</a><a href="<?php echo url('public/about.php#vision'); ?>">Our Vision</a><a href="<?php echo url('public/about.php'); ?>" class="btn-learn" style="text-decoration:none; display:inline-block;">Learn More</a></div>
  </div>
</body>
</html>