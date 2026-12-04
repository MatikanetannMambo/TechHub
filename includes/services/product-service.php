<?php
/**
 * Product catalog query service.
 */

function get_active_categories(): array
{
    $stmt = db()->query(
        'SELECT id, slug, name, sort_order
         FROM categories
         WHERE is_active = 1
         ORDER BY sort_order ASC, name ASC'
    );
    return $stmt->fetchAll();
}

function get_active_product_conditions(): array
{
    $stmt = db()->query(
        "SELECT DISTINCT condition_label
         FROM products
         WHERE status = 'active'
         ORDER BY condition_label ASC"
    );
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function parse_shop_filters(array $query, array $validCategories, array $validConditions): array
{
    $rawCategory = isset($query['category']) && is_string($query['category']) ? trim($query['category']) : '';
    $activeCategory = '';
    if ($rawCategory !== '' && strtolower($rawCategory) !== 'all') {
        foreach ($validCategories as $catName) {
            if (strcasecmp($rawCategory, (string) $catName) === 0) {
                $activeCategory = (string) $catName;
                break;
            }
        }
    }

    $searchTerm = isset($query['q']) && is_string($query['q']) ? substr(trim($query['q']), 0, 100) : '';

    $filterError = '';
    $minPrice = null;
    $maxPrice = null;

    $minPriceInput = isset($query['min_price']) && is_string($query['min_price']) ? trim($query['min_price']) : '';
    if ($minPriceInput !== '') {
        $parsedMin = filter_var($minPriceInput, FILTER_VALIDATE_FLOAT);
        if ($parsedMin === false || $parsedMin < 0) {
            $filterError = 'Enter a valid non-negative minimum price.';
        } else {
            $minPrice = (float) $parsedMin;
        }
    }

    $maxPriceInput = isset($query['max_price']) && is_string($query['max_price']) ? trim($query['max_price']) : '';
    if ($maxPriceInput !== '') {
        $parsedMax = filter_var($maxPriceInput, FILTER_VALIDATE_FLOAT);
        if ($parsedMax === false || $parsedMax < 0) {
            $filterError = 'Enter a valid non-negative maximum price.';
        } else {
            $maxPrice = (float) $parsedMax;
        }
    }

    if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
        $filterError = 'Minimum price cannot be greater than maximum price.';
    }

    $allowedUsage = ['0-10', '11-50', '51+', 'not-provided'];
    $usageRange = isset($query['usage']) && is_string($query['usage']) && in_array($query['usage'], $allowedUsage, true)
        ? $query['usage']
        : '';

    $selectedConditions = [];
    if (isset($query['condition']) && is_array($query['condition'])) {
        foreach ($query['condition'] as $cond) {
            if (is_string($cond) && in_array($cond, $validConditions, true)) {
                $selectedConditions[] = $cond;
            }
        }
    }
    $selectedConditions = array_values(array_unique($selectedConditions));

    $sortOrder = isset($query['sort']) && is_string($query['sort']) && in_array($query['sort'], ['newest', 'price-low', 'price-high'], true)
        ? $query['sort']
        : 'newest';

    return [
        'category' => $activeCategory,
        'q' => $searchTerm,
        'min_price' => $minPrice,
        'max_price' => $maxPrice,
        'usage' => $usageRange,
        'conditions' => $selectedConditions,
        'sort' => $sortOrder,
        'filter_error' => $filterError,
    ];
}

function get_active_products(array $filters = []): array
{
    $sql = "SELECT p.id, p.slug, p.seller_id, p.name, p.condition_label, p.usage_count, p.price, p.description, p.icon,
                   p.stock_quantity, p.status, p.is_legacy_catalog_item, p.created_at,
                   c.slug AS category_slug, c.name AS category_name,
                   sp.shop_name
            FROM products p
            INNER JOIN categories c ON c.id = p.category_id
            LEFT JOIN seller_profiles sp ON sp.user_id = p.seller_id
            WHERE p.status = 'active'";

    $params = [];

    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $sql .= ' AND (p.name LIKE :q_name OR p.description LIKE :q_desc OR c.name LIKE :q_cat OR sp.shop_name LIKE :q_shop)';
        $like = '%' . $q . '%';
        $params[':q_name'] = $like;
        $params[':q_desc'] = $like;
        $params[':q_cat'] = $like;
        $params[':q_shop'] = $like;
    }

    $category = trim((string) ($filters['category'] ?? ''));
    if ($category !== '' && strtolower($category) !== 'all') {
        $sql .= ' AND (c.slug = :cat_slug OR c.name = :cat_name)';
        $params[':cat_slug'] = strtolower($category);
        $params[':cat_name'] = $category;
    }

    $conditions = $filters['conditions'] ?? [];
    if (is_array($conditions) && $conditions !== []) {
        $condPlaceholders = [];
        foreach (array_values($conditions) as $idx => $condValue) {
            if (is_string($condValue) && trim($condValue) !== '') {
                $paramName = ':cond_' . $idx;
                $condPlaceholders[] = $paramName;
                $params[$paramName] = trim($condValue);
            }
        }
        if ($condPlaceholders !== []) {
            $sql .= ' AND p.condition_label IN (' . implode(', ', $condPlaceholders) . ')';
        }
    } else {
        $condition = trim((string) ($filters['condition'] ?? ''));
        if ($condition !== '' && strtolower($condition) !== 'all') {
            $sql .= ' AND p.condition_label = :condition_label';
            $params[':condition_label'] = $condition;
        }
    }

    $usage = trim((string) ($filters['usage'] ?? ''));
    if ($usage === '0-10') {
        $sql .= ' AND p.usage_count IS NOT NULL AND p.usage_count <= 10';
    } elseif ($usage === '11-50') {
        $sql .= ' AND p.usage_count IS NOT NULL AND p.usage_count BETWEEN 11 AND 50';
    } elseif ($usage === '51+') {
        $sql .= ' AND p.usage_count IS NOT NULL AND p.usage_count >= 51';
    } elseif ($usage === 'not-provided') {
        $sql .= ' AND p.usage_count IS NULL';
    }

    if (isset($filters['min_price']) && $filters['min_price'] !== '' && is_numeric($filters['min_price'])) {
        $sql .= ' AND p.price >= :min_price';
        $params[':min_price'] = (float) $filters['min_price'];
    }

    if (isset($filters['max_price']) && $filters['max_price'] !== '' && is_numeric($filters['max_price'])) {
        $sql .= ' AND p.price <= :max_price';
        $params[':max_price'] = (float) $filters['max_price'];
    }

    $sortAllowlist = [
        'price_asc' => 'p.price ASC, p.id ASC',
        'price-low' => 'p.price ASC, p.id ASC',
        'price_desc' => 'p.price DESC, p.id ASC',
        'price-high' => 'p.price DESC, p.id ASC',
        'name_asc' => 'p.name ASC, p.id ASC',
        'newest' => 'p.created_at DESC, p.id DESC',
        'default' => 'p.id ASC',
    ];
    $sortKey = (string) ($filters['sort'] ?? 'default');
    $orderBy = $sortAllowlist[$sortKey] ?? $sortAllowlist['default'];
    $sql .= " ORDER BY {$orderBy}";

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    if (!$rows) {
        return [];
    }

    $productIds = array_map(static fn($r) => (int) $r['id'], $rows);
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));

    $imgStmt = db()->prepare(
        "SELECT product_id, image_path FROM product_images WHERE product_id IN ({$placeholders}) ORDER BY sort_order ASC, id ASC"
    );
    $imgStmt->execute($productIds);
    $imagesByProduct = [];
    foreach ($imgStmt->fetchAll() as $img) {
        $imagesByProduct[(int) $img['product_id']][] = $img['image_path'];
    }

    $result = [];
    foreach ($rows as $row) {
        $pid = (int) $row['id'];
        $result[$row['slug']] = [
            'id' => $pid,
            'slug' => $row['slug'],
            'seller_id' => $row['seller_id'] !== null ? (int) $row['seller_id'] : null,
            'shop_name' => $row['shop_name'],
            'name' => $row['name'],
            'category' => $row['category_name'],
            'category_slug' => $row['category_slug'],
            'price' => (float) $row['price'],
            'condition' => $row['condition_label'],
            'usage_count' => $row['usage_count'] !== null ? (int) $row['usage_count'] : null,
            'description' => $row['description'],
            'icon' => $row['icon'] ?? '📦',
            'stock_quantity' => (int) $row['stock_quantity'],
            'is_legacy_catalog_item' => (bool) $row['is_legacy_catalog_item'],
            'images' => $imagesByProduct[$pid] ?? ['assets/techhub-logo.jpg'],
        ];
    }

    return $result;
}

function get_product_by_slug(string $slug, bool $activeOnly = true): ?array
{
    $sql = 'SELECT p.id, p.slug, p.seller_id, p.name, p.condition_label, p.usage_count, p.price, p.description, p.icon,
                   p.stock_quantity, p.status, p.is_legacy_catalog_item,
                   c.slug AS category_slug, c.name AS category_name,
                   sp.shop_name
            FROM products p
            INNER JOIN categories c ON c.id = p.category_id
            LEFT JOIN seller_profiles sp ON sp.user_id = p.seller_id
            WHERE p.slug = :slug';
    if ($activeOnly) {
        $sql .= " AND p.status = 'active'";
    }
    $sql .= ' LIMIT 1';

    $stmt = db()->prepare($sql);
    $stmt->execute([':slug' => $slug]);
    $row = $stmt->fetch();

    if (!$row) {
        return null;
    }

    $pid = (int) $row['id'];

    $imgStmt = db()->prepare(
        'SELECT image_path FROM product_images WHERE product_id = :id ORDER BY sort_order ASC, id ASC'
    );
    $imgStmt->execute([':id' => $pid]);
    $images = $imgStmt->fetchAll(PDO::FETCH_COLUMN);

    $specStmt = db()->prepare(
        'SELECT spec_label, spec_value FROM product_specs WHERE product_id = :id ORDER BY sort_order ASC, id ASC'
    );
    $specStmt->execute([':id' => $pid]);
    $specs = [];
    foreach ($specStmt->fetchAll() as $spec) {
        $specs[$spec['spec_label']] = $spec['spec_value'];
    }

    return [
        'id' => $pid,
        'slug' => $row['slug'],
        'seller_id' => $row['seller_id'] !== null ? (int) $row['seller_id'] : null,
        'shop_name' => $row['shop_name'],
        'name' => $row['name'],
        'category' => $row['category_name'],
        'category_slug' => $row['category_slug'],
        'price' => (float) $row['price'],
        'condition' => $row['condition_label'],
        'usage_count' => $row['usage_count'] !== null ? (int) $row['usage_count'] : null,
        'description' => $row['description'],
        'icon' => $row['icon'] ?? '📦',
        'stock_quantity' => (int) $row['stock_quantity'],
        'status' => $row['status'],
        'is_legacy_catalog_item' => (bool) $row['is_legacy_catalog_item'],
        'images' => $images ?: ['assets/techhub-logo.jpg'],
        'specifications' => $specs,
    ];
}

function get_seller_products(int $sellerId, ?string $statusFilter = null): array
{
    $sql = 'SELECT p.id, p.slug, p.seller_id, p.name, p.condition_label, p.usage_count, p.price, p.description, p.icon,
                   p.stock_quantity, p.status, p.is_legacy_catalog_item, p.created_at,
                   c.slug AS category_slug, c.name AS category_name
            FROM products p
            INNER JOIN categories c ON c.id = p.category_id
            WHERE p.seller_id = :seller_id';
    $params = [':seller_id' => $sellerId];

    if ($statusFilter !== null && $statusFilter !== '') {
        $sql .= ' AND p.status = :status';
        $params[':status'] = $statusFilter;
    }

    $sql .= ' ORDER BY p.created_at DESC, p.id DESC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    if (!$rows) {
        return [];
    }

    $productIds = array_map(static fn($r) => (int) $r['id'], $rows);
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    $imgStmt = db()->prepare(
        "SELECT product_id, image_path FROM product_images WHERE product_id IN ({$placeholders}) ORDER BY sort_order ASC, id ASC"
    );
    $imgStmt->execute($productIds);
    $imagesByProduct = [];
    foreach ($imgStmt->fetchAll() as $img) {
        $imagesByProduct[(int) $img['product_id']][] = $img['image_path'];
    }

    $result = [];
    foreach ($rows as $row) {
        $pid = (int) $row['id'];
        $result[$row['slug']] = [
            'id' => $pid,
            'slug' => $row['slug'],
            'seller_id' => (int) $row['seller_id'],
            'name' => $row['name'],
            'category' => $row['category_name'],
            'category_slug' => $row['category_slug'],
            'price' => (float) $row['price'],
            'condition' => $row['condition_label'],
            'usage_count' => $row['usage_count'] !== null ? (int) $row['usage_count'] : null,
            'description' => $row['description'],
            'icon' => $row['icon'] ?? '📦',
            'stock_quantity' => (int) $row['stock_quantity'],
            'status' => $row['status'],
            'images' => $imagesByProduct[$pid] ?? ['assets/techhub-logo.jpg'],
        ];
    }

    return $result;
}

function get_seller_product_by_slug(int $sellerId, string $slug): ?array
{
    $product = get_product_by_slug($slug, false);
    if (!$product || (int) ($product['seller_id'] ?? 0) !== $sellerId) {
        return null;
    }
    return $product;
}

function generate_unique_product_slug(string $name): string
{
    $base = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
    if ($base === '') {
        $base = 'product';
    }
    $base = substr($base, 0, 90);
    $slug = $base;
    $suffix = 1;
    $stmt = db()->prepare('SELECT 1 FROM products WHERE slug = :slug LIMIT 1');
    while (true) {
        $stmt->execute([':slug' => $slug]);
        if (!$stmt->fetchColumn()) {
            return $slug;
        }
        $slug = $base . '-' . (++$suffix);
    }
}

function save_seller_product(int $sellerId, ?string $editSlug, array $input): array
{
    $name = trim((string) ($input['name'] ?? ''));
    $categoryName = trim((string) ($input['category'] ?? ''));
    $price = filter_var($input['price'] ?? null, FILTER_VALIDATE_FLOAT);
    $condition = trim((string) ($input['condition'] ?? ''));
    $usageCountRaw = isset($input['usage_count']) ? trim((string) $input['usage_count']) : '';
    $usageCount = null;
    if ($usageCountRaw !== '') {
        $parsedUsage = filter_var($usageCountRaw, FILTER_VALIDATE_INT);
        if ($parsedUsage === false || $parsedUsage < 0) {
            return ['ok' => false, 'error' => 'Enter a valid non-negative usage count or leave it blank.', 'slug' => $editSlug];
        }
        $usageCount = (int) $parsedUsage;
    }
    $description = trim((string) ($input['description'] ?? ''));
    $specs = is_array($input['specifications'] ?? null) ? $input['specifications'] : [];

    $allowedConditions = ['New', 'Like new', 'Used - Very Good', 'Used - Good', 'Fair'];
    if ($name === '' || mb_strlen($name) > 180) {
        return ['ok' => false, 'error' => 'Enter a valid product name (up to 180 characters).', 'slug' => $editSlug];
    }
    if ($price === false || $price <= 0) {
        return ['ok' => false, 'error' => 'Enter a valid price greater than zero.', 'slug' => $editSlug];
    }
    if (!in_array($condition, $allowedConditions, true)) {
        return ['ok' => false, 'error' => 'Select a valid product condition.', 'slug' => $editSlug];
    }
    if ($description === '') {
        return ['ok' => false, 'error' => 'Enter a product description.', 'slug' => $editSlug];
    }

    $catStmt = db()->prepare('SELECT id FROM categories WHERE name = :name AND is_active = 1 LIMIT 1');
    $catStmt->execute([':name' => $categoryName]);
    $categoryId = $catStmt->fetchColumn();
    if (!$categoryId) {
        return ['ok' => false, 'error' => 'Select a valid active category.', 'slug' => $editSlug];
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        if ($editSlug !== null && $editSlug !== '') {
            $existing = get_seller_product_by_slug($sellerId, $editSlug);
            if (!$existing) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'You can only edit your own product listings.', 'slug' => null];
            }
            $productId = (int) $existing['id'];
            $slug = $existing['slug'];

            $upd = $pdo->prepare(
                "UPDATE products
                 SET category_id = :category_id, name = :name, condition_label = :condition_label,
                     usage_count = :usage_count, price = :price, description = :description, status = 'pending'
                 WHERE id = :id AND seller_id = :seller_id"
            );
            $upd->execute([
                ':category_id' => (int) $categoryId,
                ':name' => $name,
                ':condition_label' => $condition,
                ':usage_count' => $usageCount,
                ':price' => number_format((float) $price, 2, '.', ''),
                ':description' => $description,
                ':id' => $productId,
                ':seller_id' => $sellerId,
            ]);
        } else {
            $slug = generate_unique_product_slug($name);
            $ins = $pdo->prepare(
                "INSERT INTO products
                 (slug, seller_id, category_id, name, condition_label, usage_count, price, description, icon, stock_quantity, status, is_legacy_catalog_item)
                 VALUES
                 (:slug, :seller_id, :category_id, :name, :condition_label, :usage_count, :price, :description, '📦', 1, 'pending', 0)"
            );
            $ins->execute([
                ':slug' => $slug,
                ':seller_id' => $sellerId,
                ':category_id' => (int) $categoryId,
                ':name' => $name,
                ':condition_label' => $condition,
                ':usage_count' => $usageCount,
                ':price' => number_format((float) $price, 2, '.', ''),
                ':description' => $description,
            ]);
            $productId = (int) $pdo->lastInsertId();

            $imgIns = $pdo->prepare(
                'INSERT INTO product_images (product_id, image_path, alt_text, sort_order) VALUES (:pid, :path, :alt, 0)'
            );
            $imgIns->execute([
                ':pid' => $productId,
                ':path' => 'assets/techhub-logo.jpg',
                ':alt' => $name,
            ]);
        }

        $pdo->prepare('DELETE FROM product_specs WHERE product_id = :pid')->execute([':pid' => $productId]);
        $specIns = $pdo->prepare(
            'INSERT INTO product_specs (product_id, spec_label, spec_value, sort_order) VALUES (:pid, :label, :val, :ord)'
        );
        $ord = 0;
        foreach ($specs as $row) {
            $label = trim((string) ($row['feature'] ?? ''));
            $val = trim((string) ($row['specification'] ?? ''));
            if ($label !== '' && $val !== '') {
                $specIns->execute([':pid' => $productId, ':label' => $label, ':val' => $val, ':ord' => $ord++]);
            }
        }

        $pdo->commit();
        return ['ok' => true, 'error' => '', 'slug' => $slug];
    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log('[TechHub Product] ' . $e->getMessage());
        return ['ok' => false, 'error' => 'Unable to save product listing right now.', 'slug' => $editSlug];
    }
}

function update_seller_stock(int $sellerId, string $slug, int $newStock): array
{
    if ($newStock < 0) {
        return ['ok' => false, 'error' => 'Stock quantity must be zero or more.'];
    }
    $product = get_seller_product_by_slug($sellerId, $slug);
    if (!$product) {
        return ['ok' => false, 'error' => 'Product not found or not owned by your account.'];
    }

    $stmt = db()->prepare(
        'UPDATE products SET stock_quantity = :stock WHERE id = :id AND seller_id = :seller_id'
    );
    $stmt->execute([
        ':stock' => $newStock,
        ':id' => (int) $product['id'],
        ':seller_id' => $sellerId,
    ]);

    return ['ok' => true, 'error' => ''];
}
