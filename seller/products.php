<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/product-service.php';
$currentUser = require_role('seller');
$sellerId = (int) $currentUser['id'];
$products = get_seller_products($sellerId);

$viewOptions = ['all', 'available', 'status'];
$activeView = isset($_GET['view']) && is_string($_GET['view']) && in_array($_GET['view'], $viewOptions, true) ? $_GET['view'] : 'all';
$firstProductId = (string) (array_key_first($products) ?? '');
$categoryOptions = array_column(get_active_categories(), 'name');
$conditionOptions = ['New', 'Like new', 'Used - Very Good', 'Used - Good', 'Fair'];
$requestedEditId = $_GET['edit'] ?? ($_POST['edit_id'] ?? '');
if ($requestedEditId === '' && (!isset($_GET['form']) || $_GET['form'] !== 'add')) {
  $requestedEditId = $firstProductId;
}
$editId = is_string($requestedEditId) && isset($products[$requestedEditId]) ? $requestedEditId : '';
$editingProduct = $editId !== '' ? get_seller_product_by_slug($sellerId, $editId) : null;
$saveNotice = get_flash('seller_product_notice') ?? '';
$saveError = '';
$formProductName = $editingProduct['name'] ?? '';
$formCategory = $editingProduct['category'] ?? '';
$formPrice = isset($editingProduct['price']) ? (string) $editingProduct['price'] : '';
$formCondition = $editingProduct['condition'] ?? '';
$formUsageCount = isset($editingProduct['usage_count']) && $editingProduct['usage_count'] !== null ? (string) $editingProduct['usage_count'] : '';
$formUsage = '';
$formDescription = $editingProduct['description'] ?? '';
$formSpecifications = [];
if ($editingProduct && !empty($editingProduct['specifications'])) {
  foreach ($editingProduct['specifications'] as $feature => $specification) {
    $formSpecifications[] = ['feature' => (string) $feature, 'specification' => (string) $specification];
  }
} else {
  $formSpecifications = [['feature' => '', 'specification' => ''], ['feature' => '', 'specification' => '']];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $formProductName = isset($_POST['product_name']) && is_string($_POST['product_name']) ? trim($_POST['product_name']) : '';
  $formCategory = isset($_POST['category']) && is_string($_POST['category']) ? $_POST['category'] : '';
  $formPrice = isset($_POST['price']) && is_string($_POST['price']) ? $_POST['price'] : '';
  $formCondition = isset($_POST['condition']) && is_string($_POST['condition']) ? $_POST['condition'] : '';
  $formUsageCount = isset($_POST['usage_count']) && is_string($_POST['usage_count']) ? trim($_POST['usage_count']) : '';
  $formUsage = isset($_POST['usage_details']) && is_string($_POST['usage_details']) ? trim($_POST['usage_details']) : '';
  $formDescription = isset($_POST['description']) && is_string($_POST['description']) ? trim($_POST['description']) : '';
  $postedFeatures = $_POST['spec_feature'] ?? [];
  $postedSpecifications = $_POST['specification'] ?? [];
  $formSpecifications = [];
  if (is_array($postedFeatures) && is_array($postedSpecifications)) {
    $rowCount = min(count($postedFeatures), count($postedSpecifications), 12);
    for ($index = 0; $index < $rowCount; $index++) {
      $feature = is_string($postedFeatures[$index] ?? null) ? trim($postedFeatures[$index]) : '';
      $specification = is_string($postedSpecifications[$index] ?? null) ? trim($postedSpecifications[$index]) : '';
      if ($feature !== '' || $specification !== '') {
        $formSpecifications[] = ['feature' => $feature, 'specification' => $specification];
      }
    }
  }
  if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    $saveError = 'Your session expired. Please refresh and try again.';
  } else {
    $postedEditSlug = isset($_POST['edit_id']) && is_string($_POST['edit_id']) ? trim($_POST['edit_id']) : null;
    $result = save_seller_product($sellerId, $postedEditSlug, [
      'name' => $formProductName,
      'category' => $formCategory,
      'price' => $formPrice,
      'condition' => $formCondition,
      'usage_count' => $formUsageCount,
      'description' => $formDescription,
      'specifications' => $formSpecifications,
    ]);
    if ($result['ok']) {
      set_flash('seller_product_notice', 'Product listing saved and queued for admin review.');
      redirect('seller/products.php?edit=' . rawurlencode((string) $result['slug']));
    }
    $saveError = $result['error'];
  }
  if (count($formSpecifications) < 2) {
    $formSpecifications[] = ['feature' => '', 'specification' => ''];
  }
}

$visibleProducts = $products;
if ($activeView === 'available') {
  $visibleProducts = array_filter($products, static fn($p) => (int) $p['stock_quantity'] > 0);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Product Listing</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }
  body { background: #fff; color: #222; display: flex; min-height: 100vh; }
  body { background: #fff !important; }
  .sidebar { width: 220px; background: #fff; border-right: 1px solid #e5e5e5; display: flex; flex-direction: column; flex-shrink: 0; }
  .sidebar .logo { padding: 24px; font-size: 22px; font-weight: bold; color: #1f3d2b; border-bottom: 1px solid #eee; }
  .sidebar .logo span { font-weight: normal; opacity: .6; }
  .sidebar-nav { padding: 20px 0; }
  .sidebar-nav a { display: block; padding: 12px 24px; font-size: 14px; color: #555; text-decoration: none; border-left: 3px solid transparent; }
  .sidebar-nav a:hover { background: #f9f9f9; color: #2e8b57; }
  .sidebar-nav a.active { background: #e6f2ec; color: #2e8b57; font-weight: bold; border-left-color: #2e8b57; }
  .main-content { min-width: 0; flex: 1; display: flex; flex-direction: column; }
  .topbar { background: #fff; padding: 16px 40px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e5e5e5; }
  .topbar .home-link { font-size: 14px; color: #555; text-decoration: none; font-weight: bold; }
  .topbar .logout { font-size: 13px; color: #f0a500; text-decoration: none; font-weight: bold; }
  .content-area { width: 100%; max-width: 1250px; margin: 0 auto; padding: 32px 24px 40px; flex: 1; }
  .page-heading { display: flex; justify-content: space-between; align-items: center; gap: 18px; margin-bottom: 16px; }
  .page-heading h1 { font-size: 28px; margin-bottom: 4px; }
  .content-area .page-heading h1 { color: #222; }
  .page-heading p { color: #666; font-size: 13px; }
  .btn-add { padding: 9px 16px; border: 1px solid #555; background: #fff; color: #222; font-size: 13px; text-decoration: none; white-space: nowrap; }
  .product-tabs { display: flex; gap: 2px; margin-bottom: 14px; border-bottom: 1px solid #ddd; }
  .product-tabs a { padding: 9px 14px; color: #333; font-size: 12px; text-decoration: none; }
  .product-tabs a.active { background: #e5e5e5; font-weight: bold; }
  .table-card, .form-card { border: 1px solid #d7d7d7; background: #fff; }
  .table-scroll { overflow-x: auto; }
  table { width: 100%; min-width: 560px; border-collapse: collapse; font-size: 12px; }
  thead { background: #e5e5e5; color: #222; }
  .content-area .table-card table thead, .content-area .table-card table thead tr { background: #e5e5e5; color: #222; }
  th, td { padding: 10px 12px; border-bottom: 1px solid #d7d7d7; text-align: left; }
  tbody tr:last-child td { border-bottom: 0; }
  .table-link { color: #333; font-size: 12px; text-decoration: none; }
  .table-link:hover { text-decoration: underline; }
  .table-actions { white-space: nowrap; }
  .table-actions span { padding: 0 4px; color: #777; }
  .empty-state, .demo-note { margin-top: 12px; padding: 11px 13px; border: 1px solid #d7d7d7; background: #f7f7f7; color: #555; font-size: 12px; line-height: 1.5; }
  .form-card { margin-top: 16px; padding: 14px; }
  .form-card h2 { margin-bottom: 12px; font-size: 17px; }
  .form-tabs { display: flex; gap: 2px; margin-bottom: 12px; border-bottom: 1px solid #ddd; }
  .form-tabs a { padding: 8px 12px; color: #333; font-size: 12px; text-decoration: none; }
  .form-tabs a.active { background: #e5e5e5; font-weight: bold; }
  .form-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
  .form-row label { display: block; margin-bottom: 5px; font-size: 12px; }
  .form-row input, .form-row select, .form-row textarea { width: 100%; min-height: 36px; padding: 7px 9px; border: 1px solid #ccc; background: #fff; color: #333; font-size: 12px; }
  .form-row textarea { min-height: 72px; resize: vertical; }
  .form-row small { display: block; margin-top: 5px; color: #666; font-size: 10px; line-height: 1.45; }
  .form-section { margin-top: 16px; }
  .form-section-heading { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 8px; }
  .form-section-heading h3 { font-size: 13px; }
  .form-help { margin: 5px 0 10px; color: #666; font-size: 11px; line-height: 1.5; }
  .specification-list { display: grid; gap: 8px; }
  .specification-row { display: grid; grid-template-columns: minmax(0, .8fr) minmax(0, 1.2fr) auto; gap: 8px; align-items: end; }
  .specification-row .form-row { min-width: 0; }
  .specification-row input { width: 100%; min-height: 36px; padding: 7px 9px; border: 1px solid #ccc; }
  .btn-add-spec, .btn-remove-spec { min-height: 36px; padding: 7px 10px; border: 1px solid #aaa; background: #fff; color: #333; font-size: 11px; cursor: pointer; }
  .btn-remove-spec { color: #8b3030; }
  .form-guidance { margin-bottom: 12px; padding: 10px 12px; border: 1px solid #ddd; background: #f7f7f7; color: #555; font-size: 11px; line-height: 1.5; }
  .form-actions { display: flex; gap: 8px; margin-top: 10px; }
  .btn-save, .btn-cancel { min-height: 34px; padding: 7px 14px; border: 1px solid #555; font-size: 12px; text-decoration: none; cursor: pointer; }
  .btn-save { background: #222; color: #fff; }
  .btn-cancel { background: #fff; color: #222; }
  @media (max-width: 800px) {
    .page-heading { align-items: flex-start; }
    .content-area { padding: 26px 18px 36px; }
  }
  @media (max-width: 520px) {
    .page-heading h1 { font-size: 24px; }
    .form-grid { grid-template-columns: 1fr; }
    .specification-row { grid-template-columns: 1fr; }
    .topbar { padding: 14px 18px; }
  }
</style>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/seller-layout.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body>
  <div class="sidebar">
    <div class="logo">TECH<span>HUB</span></div>
    <nav class="sidebar-nav" aria-label="Seller navigation">
      <a href="<?php echo url('seller/dashboard.php'); ?>">Dashboard</a>
      <a href="<?php echo url('seller/products.php'); ?>" class="active" aria-current="page">Product listing</a>
      <a href="<?php echo url('seller/product-details.php'); ?>">Product details</a>
      <a href="<?php echo url('seller/orders.php'); ?>">Orders</a>
      <a href="<?php echo url('seller/bidding.php'); ?>">Bidding</a>
      <a href="<?php echo url('seller/trading.php'); ?>">Trading</a>
      <a href="<?php echo url('seller/inventory.php'); ?>">Inventory</a>
      <a href="<?php echo url('seller/account.php'); ?>">Account</a>
    </nav>
  </div>
  <div class="main-content">
    <div class="topbar">
      <a href="<?php echo url('seller/dashboard.php'); ?>" class="home-link">Dashboard</a>
      <form method="post" action="<?php echo htmlspecialchars(url('auth/logout.php'), ENT_QUOTES, 'UTF-8'); ?>" style="display:inline;margin:0;"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>"><button type="submit" class="logout" style="background:transparent;border:0;padding:0;cursor:pointer;font-family:inherit;">Log out</button></form>
    </div>
    <main class="content-area">
      <div class="page-heading">
        <div><h1>Product listing</h1><p>Manage your listed products.</p></div>
        <a href="<?php echo htmlspecialchars(url('seller/products.php') . '?form=add#product-form', ENT_QUOTES, 'UTF-8'); ?>" class="btn-add">Add product</a>
      </div>
      <?php if ($saveNotice !== ''): ?><div class="demo-note" role="status"><?php echo htmlspecialchars($saveNotice, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
      <?php if ($saveError !== ''): ?><div class="demo-note" style="background:#fbeaea;border-color:#f5c6cb;color:#c9302c;" role="alert"><?php echo htmlspecialchars($saveError, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
      <nav class="product-tabs" aria-label="Product listing views">
        <a href="<?php echo url('seller/products.php'); ?>" class="<?php echo $activeView === 'all' ? 'active' : ''; ?>"<?php echo $activeView === 'all' ? ' aria-current="page"' : ''; ?>>All products</a>
        <a href="<?php echo url('seller/products.php?view=available'); ?>" class="<?php echo $activeView === 'available' ? 'active' : ''; ?>"<?php echo $activeView === 'available' ? ' aria-current="page"' : ''; ?>>Available</a>
        <a href="<?php echo url('seller/products.php?view=status'); ?>" class="<?php echo $activeView === 'status' ? 'active' : ''; ?>"<?php echo $activeView === 'status' ? ' aria-current="page"' : ''; ?>>Product status</a>
      </nav>
      <section class="table-card" aria-label="Products">
        <div class="table-scroll">
          <table>
            <thead><tr><th>Product</th><th>Available</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
              <?php foreach ($visibleProducts as $id => $product): ?>
                <tr>
                  <td><?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                  <td><?php echo (int) $product['stock_quantity']; ?></td>
                  <td><?php echo htmlspecialchars(ucfirst((string) $product['status']), ENT_QUOTES, 'UTF-8'); ?></td>
                  <td class="table-actions">
                    <a href="<?php echo htmlspecialchars(url('seller/products.php') . '?' . http_build_query(['edit' => $id]) . '#product-form', ENT_QUOTES, 'UTF-8'); ?>" class="table-link">Edit</a>
                    <span aria-hidden="true">·</span>
                    <a href="<?php echo htmlspecialchars(url('seller/product-details.php') . '?' . http_build_query(['id' => $id]), ENT_QUOTES, 'UTF-8'); ?>" class="table-link">View details →</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
      <?php if ($activeView === 'available'): ?>
        <p class="empty-state">Availability information is not provided yet, so products cannot be filtered by available stock.</p>
      <?php elseif ($activeView === 'status'): ?>
        <p class="empty-state">Product status information is not provided yet. Status is shown as “Not provided” for each product.</p>
      <?php endif; ?>
      <section class="form-card" id="product-form" aria-labelledby="product-form-heading">
        <h2 id="product-form-heading">Add / Edit product</h2>
        <nav class="form-tabs" aria-label="Product form mode">
          <a href="<?php echo htmlspecialchars(url('seller/products.php') . '?form=add#product-form', ENT_QUOTES, 'UTF-8'); ?>" class="<?php echo !$editingProduct ? 'active' : ''; ?>"<?php echo !$editingProduct ? ' aria-current="page"' : ''; ?>>Add product</a>
          <a href="<?php echo htmlspecialchars(url('seller/products.php') . '?' . http_build_query(['edit' => $editId !== '' ? $editId : $firstProductId]) . '#product-form', ENT_QUOTES, 'UTF-8'); ?>" class="<?php echo $editingProduct ? 'active' : ''; ?>"<?php echo $editingProduct ? ' aria-current="page"' : ''; ?>>Edit product</a>
        </nav>
        <form method="post" action="<?php echo htmlspecialchars(url('seller/products.php') . ($editId !== '' ? '?' . http_build_query(['edit' => $editId]) : '?form=add') . '#product-form', ENT_QUOTES, 'UTF-8'); ?>">
          <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
          <?php if ($editId !== ''): ?><input type="hidden" name="edit_id" value="<?php echo htmlspecialchars($editId, ENT_QUOTES, 'UTF-8'); ?>"><?php endif; ?>
          <p class="form-guidance">Add accurate specifications and describe the product’s actual condition and usage. These details help buyers compare items.</p>
          <div class="form-grid">
            <div class="form-row">
              <label for="product-name">Product name</label>
              <input id="product-name" name="product_name" type="text" value="<?php echo htmlspecialchars($formProductName, ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. iPhone 13" required>
            </div>
            <div class="form-row">
              <label for="product-category">Category</label>
              <select id="product-category" name="category" required>
                <option value="">Choose a category</option>
                <?php foreach ($categoryOptions as $category): ?>
                  <option value="<?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $formCategory === $category ? ' selected' : ''; ?>><?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-row">
              <label for="product-price">Price (₱)</label>
              <input id="product-price" name="price" type="number" min="0" step="1" value="<?php echo htmlspecialchars($formPrice, ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. 18900" required>
            </div>
            <div class="form-row">
              <label for="product-condition">Condition</label>
              <select id="product-condition" name="condition" required>
                <option value="">Choose a condition</option>
                <?php foreach ($conditionOptions as $condition): ?>
                  <option value="<?php echo htmlspecialchars($condition, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $formCondition === $condition ? ' selected' : ''; ?>><?php echo htmlspecialchars($condition, ENT_QUOTES, 'UTF-8'); ?></option>
                <?php endforeach; ?>
              </select>
              <small>Like new: minimal wear. Very Good: light wear. Good: visible wear but functional. Fair: noticeable wear; disclose defects below.</small>
            </div>
            <div class="form-row">
              <label for="usage-count">Usage count (optional)</label>
              <input id="usage-count" name="usage_count" type="number" min="0" step="1" value="<?php echo htmlspecialchars($formUsageCount, ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. 12">
              <small>Enter the approximate number of uses as a whole number, or leave blank if unknown.</small>
            </div>
            <div class="form-row">
              <label for="usage-details">Usage details</label>
              <input id="usage-details" name="usage_details" type="text" value="<?php echo htmlspecialchars($formUsage, ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. Used for 8 months">
              <small>Share approximate age, usage duration, or other relevant history.</small>
            </div>
            <div class="form-row">
              <label for="availability">Availability / stock</label>
              <input id="availability" type="text" value="Not provided" disabled>
            </div>
          </div>
          <section class="form-section" aria-labelledby="specifications-heading">
            <div class="form-section-heading">
              <h3 id="specifications-heading">Specifications</h3>
              <button class="btn-add-spec" type="button" id="add-specification">Add specification</button>
            </div>
            <p class="form-help">Add useful details such as color, storage, processor, screen size, battery, or included accessories.</p>
            <div class="specification-list" id="specification-list">
              <?php foreach ($formSpecifications as $specificationRow): ?>
                <div class="specification-row">
                  <div class="form-row">
                    <label>Feature</label>
                    <input name="spec_feature[]" type="text" value="<?php echo htmlspecialchars($specificationRow['feature'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. Storage" aria-label="Specification feature">
                  </div>
                  <div class="form-row">
                    <label>Specification</label>
                    <input name="specification[]" type="text" value="<?php echo htmlspecialchars($specificationRow['specification'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. 128GB" aria-label="Specification detail">
                  </div>
                  <button class="btn-remove-spec" type="button">Remove</button>
                </div>
              <?php endforeach; ?>
            </div>
          </section>
          <section class="form-section">
            <div class="form-row">
              <label for="product-description">Description and condition notes</label>
              <textarea id="product-description" name="description" rows="4" placeholder="Describe functionality, scratches or wear, repairs, included accessories, and any known issues." required><?php echo htmlspecialchars($formDescription, ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>
          </section>
          <div class="form-actions">
            <button class="btn-save" type="submit">Save product</button>
            <a class="btn-cancel" href="<?php echo url('seller/products.php'); ?>">Cancel</a>
          </div>
        </form>
      </section>
    </main>
    <?php include '../includes/seller-footer.php'; ?>
  </div>
  <script>
    (function () {
      var list = document.getElementById('specification-list');
      var addButton = document.getElementById('add-specification');

      function updateRemoveButtons() {
        var rows = list.querySelectorAll('.specification-row');
        rows.forEach(function (row) {
          row.querySelector('.btn-remove-spec').disabled = rows.length <= 1;
        });
      }

      addButton.addEventListener('click', function () {
        if (list.querySelectorAll('.specification-row').length >= 12) {
          return;
        }
        var row = document.createElement('div');
        row.className = 'specification-row';
        row.innerHTML = '<div class="form-row"><label>Feature</label><input name="spec_feature[]" type="text" placeholder="e.g. Storage" aria-label="Specification feature"></div><div class="form-row"><label>Specification</label><input name="specification[]" type="text" placeholder="e.g. 128GB" aria-label="Specification detail"></div><button class="btn-remove-spec" type="button">Remove</button>';
        list.appendChild(row);
        updateRemoveButtons();
        row.querySelector('input').focus();
      });

      list.addEventListener('click', function (event) {
        var removeButton = event.target.closest('.btn-remove-spec');
        if (removeButton && list.querySelectorAll('.specification-row').length > 1) {
          removeButton.closest('.specification-row').remove();
          updateRemoveButtons();
        }
      });

      updateRemoveButtons();
    }());
  </script>
</body>
</html>
