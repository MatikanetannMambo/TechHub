<?php
/**
 * Verified buyer review and moderation service.
 */

function get_published_reviews(?string $productSlug = null): array
{
    $sql = "SELECT r.id, r.rating, r.review_text, r.created_at,
                   p.slug AS product_slug, p.name AS product_name,
                   u.full_name AS reviewer_name
            FROM reviews r
            INNER JOIN products p ON p.id = r.product_id
            INNER JOIN users u ON u.id = r.buyer_id
            WHERE r.status = 'published'";
    $params = [];
    if ($productSlug !== null && $productSlug !== '') {
        $sql .= ' AND p.slug = :slug';
        $params[':slug'] = $productSlug;
    }
    $sql .= ' ORDER BY r.created_at DESC, r.id DESC';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function get_eligible_order_items_for_review(int $buyerId): array
{
    $stmt = db()->prepare(
        "SELECT oi.id AS order_item_id, oi.product_id, oi.product_name_snapshot, oi.product_slug_snapshot,
                o.order_number, o.created_at AS order_date
         FROM order_items oi
         INNER JOIN orders o ON o.id = oi.order_id
         LEFT JOIN reviews r ON r.order_item_id = oi.id
         WHERE o.buyer_id = :buyer_id
           AND o.status = 'delivered'
           AND oi.product_id IS NOT NULL
           AND r.id IS NULL
         ORDER BY o.created_at DESC, oi.id DESC"
    );
    $stmt->execute([':buyer_id' => $buyerId]);
    return $stmt->fetchAll();
}

function submit_review(int $buyerId, int $orderItemId, int $rating, string $reviewText): array
{
    $text = trim($reviewText);
    if ($rating < 1 || $rating > 5) {
        return ['ok' => false, 'error' => 'Select a rating between 1 and 5 stars.'];
    }
    if (mb_strlen($text) < 10 || mb_strlen($text) > 2000) {
        return ['ok' => false, 'error' => 'Review text must be between 10 and 2000 characters.'];
    }

    $pdo = db();
    $stmt = $pdo->prepare(
        "SELECT oi.id, oi.product_id, o.buyer_id, o.status
         FROM order_items oi
         INNER JOIN orders o ON o.id = oi.order_id
         WHERE oi.id = :oiid
         LIMIT 1"
    );
    $stmt->execute([':oiid' => $orderItemId]);
    $item = $stmt->fetch();

    if (!$item || (int) $item['buyer_id'] !== $buyerId) {
        return ['ok' => false, 'error' => 'You can only review items from your own orders.'];
    }
    if ($item['status'] !== 'delivered') {
        return ['ok' => false, 'error' => 'You can only review an item after the order is delivered.'];
    }
    if ($item['product_id'] === null) {
        return ['ok' => false, 'error' => 'This product is no longer available for review.'];
    }

    $dupStmt = $pdo->prepare('SELECT 1 FROM reviews WHERE order_item_id = :oiid LIMIT 1');
    $dupStmt->execute([':oiid' => $orderItemId]);
    if ($dupStmt->fetchColumn()) {
        return ['ok' => false, 'error' => 'You have already submitted a review for this order item.'];
    }

    $ins = $pdo->prepare(
        "INSERT INTO reviews (product_id, buyer_id, order_item_id, rating, review_text, status)
         VALUES (:pid, :bid, :oiid, :rating, :text, 'pending')"
    );
    $ins->execute([
        ':pid' => (int) $item['product_id'],
        ':bid' => $buyerId,
        ':oiid' => $orderItemId,
        ':rating' => $rating,
        ':text' => $text,
    ]);

    return ['ok' => true, 'error' => '', 'review_id' => (int) $pdo->lastInsertId()];
}
