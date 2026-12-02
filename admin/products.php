<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/services/admin-service.php';
$currentUser = require_role('admin');
$activeAdminPage = 'products';

$productView = $_GET['view'] ?? 'listing';
if (!in_array($productView, ['listing', 'categories'], true)) { $productView = 'listing'; }

$notice = get_flash('admin_products_notice') ?? '';
$error = '';
if (is_post()) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please refresh and try again.';
    } else {
        $pid = (int) ($_POST['product_id'] ?? 0);
        $newStatus = (string) ($_POST['product_status'] ?? '');
        $assignSellerId = isset($_POST['assign_seller_id']) && $_POST['assign_seller_id'] !== '' ? (int) $_POST['assign_seller_id'] : null;
        $res = moderate_product_admin((int) $currentUser['id'], $pid, $newStatus, $assignSellerId);
        if ($res['ok']) {
            set_flash('admin_products_notice', 'Product moderation updated.');
            redirect('admin/products.php?view=' . urlencode($productView) . '&product=' . $pid . '#product-details');
        }
        $error = $res['error'];
    }
}

$allProducts = get_all_products_admin();
$sellers = get_all_users_admin('seller');
$selectedId = (int) ($_GET['product'] ?? ($allProducts[0]['id'] ?? 0));
$selectedProduct = null;
foreach ($allProducts as $p) {
    if ((int) $p['id'] === $selectedId) { $selectedProduct = $p; break; }
}
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>TechHub - Manage Products</title>
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/admin-layout.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head><body>
<?php include '../includes/admin-layout.php'; ?>
<h1>Manage Products</h1>
<p class="admin-subtitle">Approve, reject, delist, or assign seller ownership for marketplace listings.</p>
<?php if ($notice): ?><div class="admin-notice" role="status"><?php echo e($notice); ?></div><?php endif; ?>
<?php if ($error): ?><div class="admin-notice" role="alert"><?php echo e($error); ?></div><?php endif; ?>
<nav class="admin-tabs" aria-label="Product management views">
  <a href="<?php echo url('admin/products.php?view=listing#product-listing'); ?>"<?php echo $productView === 'listing' ? ' aria-current="page"' : ''; ?>>Product listing</a>
  <a href="<?php echo url('admin/products.php?view=categories#categories'); ?>"<?php echo $productView === 'categories' ? ' aria-current="page"' : ''; ?>>Categories</a>
</nav>
<section id="product-listing">
  <h2 style="margin:0 0 12px;font-size:17px;">View listings</h2>
  <div class="admin-table-wrap"><table class="admin-table">
    <thead><tr><th>Product</th><th>Category</th><th>Owner</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach ($allProducts as $p): ?>
      <tr>
        <td><?php echo e($p['name']); ?></td>
        <td><?php echo e($p['category_name']); ?></td>
        <td><?php echo e($p['shop_name'] ?: ($p['seller_name'] ?? 'Unassigned legacy item')); ?></td>
        <td><span class="admin-badge<?php echo $p['status'] === 'active' ? '' : ' pending'; ?>"><?php echo e(ucfirst($p['status'])); ?></span></td>
        <td><a class="admin-link" href="<?php echo url('admin/products.php?view=' . urlencode($productView) . '&product=' . (int) $p['id'] . '#product-details'); ?>">View details →</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<div class="admin-detail-grid">
  <section class="admin-detail-panel" id="product-details">
    <h2>Product details</h2>
    <?php if ($selectedProduct): ?>
      <p><strong>Product:</strong> <?php echo e($selectedProduct['name']); ?></p>
      <p><strong>Category:</strong> <?php echo e($selectedProduct['category_name']); ?></p>
      <p><strong>Price:</strong> ₱<?php echo number_format((float) $selectedProduct['price']); ?></p>
      <p><strong>Owner:</strong> <?php echo e($selectedProduct['shop_name'] ?: ($selectedProduct['seller_name'] ?? 'Unassigned legacy item')); ?></p>
      <form method="post" action="<?php echo htmlspecialchars(url('admin/products.php?view=' . urlencode($productView) . '#product-details'), ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <input type="hidden" name="product_id" value="<?php echo (int) $selectedProduct['id']; ?>">
        <div class="admin-form-field">
          <label for="product-status">Product status</label>
          <select id="product-status" name="product_status">
            <?php foreach (['active', 'pending', 'rejected', 'delisted'] as $st): ?>
              <option value="<?php echo $st; ?>"<?php echo $selectedProduct['status'] === $st ? ' selected' : ''; ?>><?php echo ucfirst($st); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="admin-form-field">
          <label for="assign-seller">Assign seller (optional)</label>
          <select id="assign-seller" name="assign_seller_id">
            <option value="">Keep current owner</option>
            <?php foreach ($sellers as $s): ?>
              <option value="<?php echo (int) $s['id']; ?>"<?php echo (int) ($selectedProduct['seller_id'] ?? 0) === (int) $s['id'] ? ' selected' : ''; ?>><?php echo e($s['full_name'] . ' (' . $s['email'] . ')'); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button class="admin-action" type="submit">Update product</button>
      </form>
    <?php else: ?>
      <p>Select a listing above to view product details and status controls.</p>
    <?php endif; ?>
  </section>
  <section class="admin-detail-panel" id="categories">
    <h2>Categories</h2>
    <ul><li>Smartphones</li><li>Laptops</li><li>Tablets</li><li>Cameras</li></ul>
  </section>
</div>
<?php include '../includes/admin-layout-end.php'; ?>
</body></html>
