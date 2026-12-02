<?php
/**
 * Repeatable CLI seed script for the 15 legacy products in public/products.php.
 * Preserves original slugs, image paths, and specifications.
 * Sets seller_id = NULL and is_legacy_catalog_item = 1 (never invents owners).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}

require_once __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../public/products.php';

if (!isset($products) || !is_array($products)) {
    fwrite(STDERR, "Could not load \$products array from public/products.php.\n");
    exit(1);
}

$pdo = db();

// Ensure categories exist
$categorySeeds = [
    ['smartphones', 'Smartphones', 1],
    ['laptops', 'Laptops', 2],
    ['tablets', 'Tablets', 3],
    ['cameras', 'Cameras', 4],
];

$catUpsert = $pdo->prepare(
    'INSERT INTO categories (slug, name, sort_order)
     VALUES (:slug, :name, :sort_order)
     ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order)'
);
foreach ($categorySeeds as [$slug, $name, $order]) {
    $catUpsert->execute([':slug' => $slug, ':name' => $name, ':sort_order' => $order]);
}

$categoryRows = $pdo->query('SELECT id, name FROM categories')->fetchAll();
$categoryMap = [];
foreach ($categoryRows as $row) {
    $categoryMap[strtolower($row['name'])] = (int) $row['id'];
}

$findProduct = $pdo->prepare('SELECT id FROM products WHERE slug = :slug LIMIT 1');
$insertProduct = $pdo->prepare(
    'INSERT INTO products
     (slug, seller_id, category_id, name, condition_label, price, description, icon, stock_quantity, status, is_legacy_catalog_item)
     VALUES
     (:slug, NULL, :category_id, :name, :condition_label, :price, :description, :icon, 1, \'active\', 1)'
);
$updateProduct = $pdo->prepare(
    'UPDATE products
     SET category_id = :category_id,
         name = :name,
         condition_label = :condition_label,
         price = :price,
         description = :description,
         icon = :icon,
         is_legacy_catalog_item = 1
     WHERE id = :id'
);

$deleteImages = $pdo->prepare('DELETE FROM product_images WHERE product_id = :product_id');
$insertImage = $pdo->prepare(
    'INSERT INTO product_images (product_id, image_path, alt_text, sort_order)
     VALUES (:product_id, :image_path, :alt_text, :sort_order)'
);

$deleteSpecs = $pdo->prepare('DELETE FROM product_specs WHERE product_id = :product_id');
$insertSpec = $pdo->prepare(
    'INSERT INTO product_specs (product_id, spec_label, spec_value, sort_order)
     VALUES (:product_id, :spec_label, :spec_value, :sort_order)'
);

$pdo->beginTransaction();

try {
    $inserted = 0;
    $updated = 0;
    $imageCount = 0;
    $specCount = 0;

    foreach ($products as $slug => $item) {
        $catKey = strtolower((string) ($item['category'] ?? ''));
        if (!isset($categoryMap[$catKey])) {
            throw new RuntimeException("Unknown category '{$item['category']}' for product '{$slug}'.");
        }
        $categoryId = $categoryMap[$catKey];

        $findProduct->execute([':slug' => $slug]);
        $existingId = $findProduct->fetchColumn();

        if ($existingId) {
            $productId = (int) $existingId;
            $updateProduct->execute([
                ':id' => $productId,
                ':category_id' => $categoryId,
                ':name' => (string) $item['name'],
                ':condition_label' => (string) $item['condition'],
                ':price' => number_format((float) $item['price'], 2, '.', ''),
                ':description' => (string) $item['description'],
                ':icon' => (string) ($item['icon'] ?? ''),
            ]);
            $updated++;
        } else {
            $insertProduct->execute([
                ':slug' => (string) $slug,
                ':category_id' => $categoryId,
                ':name' => (string) $item['name'],
                ':condition_label' => (string) $item['condition'],
                ':price' => number_format((float) $item['price'], 2, '.', ''),
                ':description' => (string) $item['description'],
                ':icon' => (string) ($item['icon'] ?? ''),
            ]);
            $productId = (int) $pdo->lastInsertId();
            $inserted++;
        }

        $deleteImages->execute([':product_id' => $productId]);
        foreach (($item['images'] ?? []) as $index => $imgPath) {
            $insertImage->execute([
                ':product_id' => $productId,
                ':image_path' => (string) $imgPath,
                ':alt_text' => (string) $item['name'],
                ':sort_order' => (int) $index,
            ]);
            $imageCount++;
        }

        $deleteSpecs->execute([':product_id' => $productId]);
        $specOrder = 0;
        foreach (($item['specifications'] ?? []) as $label => $value) {
            $insertSpec->execute([
                ':product_id' => $productId,
                ':spec_label' => (string) $label,
                ':spec_value' => (string) $value,
                ':sort_order' => $specOrder++,
            ]);
            $specCount++;
        }
    }

    $pdo->commit();
    fwrite(
        STDOUT,
        "Seed complete: {$inserted} inserted, {$updated} updated, {$imageCount} images, {$specCount} specs.\n"
    );
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, "Seed failed: " . $e->getMessage() . "\n");
    exit(1);
}
