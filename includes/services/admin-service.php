<?php
/**
 * Admin management, moderation, reporting, and activity logging service.
 */

function log_activity(?int $actorUserId, string $actionKey, string $entityType, ?int $entityId, string $summary, ?string $metadata = null): void
{
    $stmt = db()->prepare(
        'INSERT INTO activity_logs (actor_user_id, action_key, entity_type, entity_id, summary, metadata_text)
         VALUES (:actor, :key, :etype, :eid, :summary, :meta)'
    );
    $stmt->execute([
        ':actor' => $actorUserId,
        ':key' => $actionKey,
        ':etype' => $entityType,
        ':eid' => $entityId,
        ':summary' => mb_substr($summary, 0, 500),
        ':meta' => $metadata,
    ]);
}

function get_admin_dashboard_stats(): array
{
    $pdo = db();
    $orderSum = (float) $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status <> 'cancelled'")->fetchColumn();
    $userStats = $pdo->query(
        "SELECT COUNT(*) AS total_users,
                COALESCE(SUM(role = 'buyer'), 0) AS buyers_count,
                COALESCE(SUM(role = 'seller'), 0) AS sellers_count
         FROM users"
    )->fetch() ?: [];
    $productStats = $pdo->query(
        "SELECT COALESCE(SUM(status = 'active'), 0) AS active_products,
                COALESCE(SUM(status = 'pending'), 0) AS pending_products,
                COALESCE(SUM(status IN ('delisted', 'rejected')), 0) AS delisted_products
         FROM products"
    )->fetch() ?: [];

    return [
        'recorded_order_value' => $orderSum,
        'total_users' => (int) ($userStats['total_users'] ?? 0),
        'buyers_count' => (int) ($userStats['buyers_count'] ?? 0),
        'sellers_count' => (int) ($userStats['sellers_count'] ?? 0),
        'active_products' => (int) ($productStats['active_products'] ?? 0),
        'pending_products' => (int) ($productStats['pending_products'] ?? 0),
        'delisted_products' => (int) ($productStats['delisted_products'] ?? 0),
    ];
}

function get_recent_activity_logs(int $limit = 15): array
{
    $stmt = db()->prepare(
        'SELECT al.*, u.full_name AS actor_name
         FROM activity_logs al
         LEFT JOIN users u ON u.id = al.actor_user_id
         ORDER BY al.created_at DESC, al.id DESC
         LIMIT :lim'
    );
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function get_all_users_admin(?string $roleFilter = null): array
{
    $sql = 'SELECT u.id, u.full_name, u.email, u.role, u.status, u.phone, u.last_login_at, u.created_at, sp.shop_name
            FROM users u
            LEFT JOIN seller_profiles sp ON sp.user_id = u.id';
    $params = [];
    if ($roleFilter !== null && in_array($roleFilter, ['buyer', 'seller', 'admin'], true)) {
        $sql .= ' WHERE u.role = :role';
        $params[':role'] = $roleFilter;
    }
    $sql .= ' ORDER BY u.created_at DESC, u.id DESC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function create_seller_account_admin(
    int $adminId,
    string $fullName,
    string $shopName,
    string $email,
    string $password,
    string $contactPhone = '',
    string $status = 'active'
): array {
    $res = create_seller_account($fullName, $shopName, $email, $password, $contactPhone, $status, false);
    if (!$res['ok'] || !$res['user']) {
        return $res;
    }

    $created = $res['user'];
    log_activity(
        $adminId,
        'user.seller_created',
        'user',
        (int) $created['id'],
        "Created seller account {$created['full_name']} ({$shopName})"
    );
    return $res;
}

function update_user_status_admin(int $adminId, int $targetUserId, string $newStatus): array
{
    if (!in_array($newStatus, ['active', 'pending', 'suspended'], true)) {
        return ['ok' => false, 'error' => 'Invalid account status.'];
    }
    if ($adminId === $targetUserId && $newStatus !== 'active') {
        return ['ok' => false, 'error' => 'You cannot suspend your own admin account.'];
    }

    $stmt = db()->prepare('SELECT id, full_name, role, status FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $targetUserId]);
    $user = $stmt->fetch();
    if (!$user) {
        return ['ok' => false, 'error' => 'User account not found.'];
    }

    db()->prepare('UPDATE users SET status = :status WHERE id = :id')
        ->execute([':status' => $newStatus, ':id' => $targetUserId]);

    if ($newStatus !== 'active' && function_exists('revoke_all_user_remembered_logins')) {
        revoke_all_user_remembered_logins($targetUserId);
    }

    log_activity($adminId, 'user.status_updated', 'user', $targetUserId, "Changed {$user['full_name']} status to {$newStatus}");
    return ['ok' => true, 'error' => ''];
}

function get_all_products_admin(): array
{
    return db()->query(
        'SELECT p.*, c.name AS category_name, u.full_name AS seller_name, sp.shop_name
         FROM products p
         INNER JOIN categories c ON c.id = p.category_id
         LEFT JOIN users u ON u.id = p.seller_id
         LEFT JOIN seller_profiles sp ON sp.user_id = p.seller_id
         ORDER BY p.created_at DESC, p.id DESC'
    )->fetchAll();
}

function moderate_product_admin(int $adminId, int $productId, string $newStatus, ?int $assignSellerId = null): array
{
    if (!in_array($newStatus, ['pending', 'active', 'rejected', 'delisted'], true)) {
        return ['ok' => false, 'error' => 'Invalid product status.'];
    }

    $stmt = db()->prepare('SELECT id, name, seller_id, status FROM products WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $productId]);
    $product = $stmt->fetch();
    if (!$product) {
        return ['ok' => false, 'error' => 'Product not found.'];
    }

    $sellerIdToSave = $product['seller_id'] !== null ? (int) $product['seller_id'] : null;
    if ($assignSellerId !== null && $assignSellerId > 0) {
        $sStmt = db()->prepare("SELECT id FROM users WHERE id = :id AND role = 'seller' LIMIT 1");
        $sStmt->execute([':id' => $assignSellerId]);
        if (!$sStmt->fetchColumn()) {
            return ['ok' => false, 'error' => 'Selected seller account is invalid.'];
        }
        $sellerIdToSave = $assignSellerId;
    }

    db()->prepare('UPDATE products SET status = :status, seller_id = :sid WHERE id = :id')
        ->execute([':status' => $newStatus, ':sid' => $sellerIdToSave, ':id' => $productId]);

    log_activity($adminId, 'product.moderated', 'product', $productId, "Updated {$product['name']} status to {$newStatus}");
    return ['ok' => true, 'error' => ''];
}

function get_all_orders_admin(): array
{
    $orders = db()->query(
        'SELECT o.*, ub.full_name AS buyer_name, us.full_name AS seller_name, sp.shop_name
         FROM orders o
         INNER JOIN users ub ON ub.id = o.buyer_id
         INNER JOIN users us ON us.id = o.seller_id
         LEFT JOIN seller_profiles sp ON sp.user_id = o.seller_id
         ORDER BY o.created_at DESC, o.id DESC'
    )->fetchAll();

    if (!$orders) {
        return [];
    }
    $ids = array_map(static fn($o) => (int) $o['id'], $orders);
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $itStmt = db()->prepare("SELECT order_id, product_name_snapshot, quantity FROM order_items WHERE order_id IN ({$ph})");
    $itStmt->execute($ids);
    $byOrder = [];
    foreach ($itStmt->fetchAll() as $it) {
        $byOrder[(int) $it['order_id']][] = $it;
    }
    foreach ($orders as &$o) {
        $o['items'] = $byOrder[(int) $o['id']] ?? [];
    }
    return $orders;
}

function override_order_status_admin(int $adminId, string $orderNumber, string $newStatus, string $reason = 'Admin override'): array
{
    if (!in_array($newStatus, ['placed', 'processing', 'shipped', 'delivered', 'cancelled'], true)) {
        return ['ok' => false, 'error' => 'Invalid order status.'];
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT id, status FROM orders WHERE order_number = :num FOR UPDATE');
        $stmt->execute([':num' => $orderNumber]);
        $order = $stmt->fetch();
        if (!$order) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Order not found.'];
        }

        $oldStatus = $order['status'];
        if ($oldStatus === $newStatus) {
            $pdo->rollBack();
            return ['ok' => true, 'error' => ''];
        }

        $pdo->prepare('UPDATE orders SET status = :status WHERE id = :id')
            ->execute([':status' => $newStatus, ':id' => (int) $order['id']]);

        if ($newStatus === 'cancelled' && $oldStatus !== 'cancelled') {
            $itemsStmt = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = :oid AND product_id IS NOT NULL');
            $itemsStmt->execute([':oid' => (int) $order['id']]);
            $restock = $pdo->prepare('UPDATE products SET stock_quantity = stock_quantity + :qty WHERE id = :pid');
            foreach ($itemsStmt->fetchAll() as $it) {
                $restock->execute([':qty' => (int) $it['quantity'], ':pid' => (int) $it['product_id']]);
            }
        }

        $pdo->prepare(
            'INSERT INTO order_status_history (order_id, old_status, new_status, changed_by, note)
             VALUES (:oid, :old, :new, :by, :note)'
        )->execute([
            ':oid' => (int) $order['id'],
            ':old' => $oldStatus,
            ':new' => $newStatus,
            ':by' => $adminId,
            ':note' => trim($reason) !== '' ? trim($reason) : 'Admin override',
        ]);

        $pdo->commit();
        log_activity($adminId, 'order.status_override', 'order', (int) $order['id'], "Order {$orderNumber} changed from {$oldStatus} to {$newStatus}");
        return ['ok' => true, 'error' => ''];
    } catch (Throwable $e) {
        $pdo->rollBack();
        return ['ok' => false, 'error' => 'Unable to update order status.'];
    }
}

function get_all_auctions_admin(): array
{
    if (function_exists('finalize_expired_auctions')) {
        finalize_expired_auctions();
    }
    return db()->query(
        'SELECT a.*, p.name AS product_name, u.full_name AS seller_name,
                (SELECT ub.full_name FROM bids b INNER JOIN users ub ON ub.id = b.bidder_id WHERE b.auction_id = a.id ORDER BY b.amount DESC, b.id ASC LIMIT 1) AS top_bidder_name
         FROM auctions a
         INNER JOIN products p ON p.id = a.product_id
         INNER JOIN users u ON u.id = a.seller_id
         ORDER BY a.created_at DESC, a.id DESC'
    )->fetchAll();
}

function moderate_auction_admin(int $adminId, int $auctionId, string $newStatus): array
{
    if (!in_array($newStatus, ['pending', 'active', 'paused', 'closed', 'cancelled'], true)) {
        return ['ok' => false, 'error' => 'Invalid auction status.'];
    }
    $stmt = db()->prepare('SELECT id, status, paused_at, ends_at FROM auctions WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $auctionId]);
    $auction = $stmt->fetch();
    if (!$auction) {
        return ['ok' => false, 'error' => 'Auction not found.'];
    }

    if ($newStatus === 'paused' && $auction['status'] === 'active') {
        db()->prepare("UPDATE auctions SET status = 'paused', paused_at = NOW() WHERE id = :id")->execute([':id' => $auctionId]);
    } elseif ($newStatus === 'active' && $auction['status'] === 'paused' && $auction['paused_at']) {
        $pausedSeconds = max(0, time() - strtotime((string) $auction['paused_at']));
        $newEnds = date('Y-m-d H:i:s', strtotime((string) $auction['ends_at']) + $pausedSeconds);
        db()->prepare("UPDATE auctions SET status = 'active', paused_at = NULL, ends_at = :ends WHERE id = :id")
            ->execute([':ends' => $newEnds, ':id' => $auctionId]);
    } else {
        db()->prepare('UPDATE auctions SET status = :status WHERE id = :id')
            ->execute([':status' => $newStatus, ':id' => $auctionId]);
    }

    log_activity($adminId, 'auction.moderated', 'auction', $auctionId, "Auction #{$auctionId} set to {$newStatus}");
    return ['ok' => true, 'error' => ''];
}

function get_all_trades_admin(): array
{
    return db()->query(
        'SELECT o.*, tl.looking_for, tl.status AS listing_status,
                p.name AS product_name, ub.full_name AS buyer_name, us.full_name AS seller_name
         FROM trade_offers o
         INNER JOIN trade_listings tl ON tl.id = o.trade_listing_id
         INNER JOIN products p ON p.id = tl.product_id
         INNER JOIN users ub ON ub.id = o.buyer_id
         INNER JOIN users us ON us.id = tl.seller_id
         ORDER BY o.created_at DESC, o.id DESC'
    )->fetchAll();
}

function moderate_trade_offer_admin(int $adminId, int $offerId, string $newStatus): array
{
    if (!in_array($newStatus, ['pending', 'accepted', 'rejected', 'cancelled'], true)) {
        return ['ok' => false, 'error' => 'Invalid trade status.'];
    }
    $stmt = db()->prepare('SELECT id FROM trade_offers WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $offerId]);
    if (!$stmt->fetchColumn()) {
        return ['ok' => false, 'error' => 'Trade offer not found.'];
    }
    db()->prepare('UPDATE trade_offers SET status = :status, responded_by = :by, responded_at = NOW() WHERE id = :id')
        ->execute([':status' => $newStatus, ':by' => $adminId, ':id' => $offerId]);

    log_activity($adminId, 'trade.moderated', 'trade_offer', $offerId, "Trade offer #{$offerId} set to {$newStatus}");
    return ['ok' => true, 'error' => ''];
}

function get_all_reviews_admin(): array
{
    return db()->query(
        'SELECT r.*, p.name AS product_name, u.full_name AS reviewer_name
         FROM reviews r
         INNER JOIN products p ON p.id = r.product_id
         INNER JOIN users u ON u.id = r.buyer_id
         ORDER BY r.created_at DESC, r.id DESC'
    )->fetchAll();
}

function moderate_review_admin(int $adminId, int $reviewId, string $newStatus): array
{
    if (!in_array($newStatus, ['pending', 'published', 'hidden', 'rejected'], true)) {
        return ['ok' => false, 'error' => 'Invalid review status.'];
    }
    $stmt = db()->prepare('SELECT id FROM reviews WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $reviewId]);
    if (!$stmt->fetchColumn()) {
        return ['ok' => false, 'error' => 'Review not found.'];
    }

    db()->prepare('UPDATE reviews SET status = :status, moderated_by = :by, moderated_at = NOW() WHERE id = :id')
        ->execute([':status' => $newStatus, ':by' => $adminId, ':id' => $reviewId]);

    log_activity($adminId, 'review.moderated', 'review', $reviewId, "Review #{$reviewId} set to {$newStatus}");
    return ['ok' => true, 'error' => ''];
}

function get_sales_reports_admin(): array
{
    $pdo = db();
    $totals = $pdo->query(
        "SELECT COALESCE(SUM(CASE WHEN status <> 'cancelled' THEN total_amount ELSE 0 END), 0) AS recorded_value,
                COUNT(*) AS order_count,
                (SELECT COUNT(*) FROM reviews WHERE status = 'pending') AS pending_reviews
         FROM orders"
    )->fetch();

    $monthly = $pdo->query(
        "SELECT DATE_FORMAT(created_at, '%M %Y') AS period_label,
                COUNT(*) AS order_count,
                COALESCE(SUM(CASE WHEN status <> 'cancelled' THEN total_amount ELSE 0 END), 0) AS recorded_value
         FROM orders
         GROUP BY DATE_FORMAT(created_at, '%Y-%m'), DATE_FORMAT(created_at, '%M %Y')
         ORDER BY DATE_FORMAT(created_at, '%Y-%m') DESC
         LIMIT 12"
    )->fetchAll();

    return [
        'recorded_value' => (float) ($totals['recorded_value'] ?? 0),
        'order_count' => (int) ($totals['order_count'] ?? 0),
        'pending_reviews' => (int) ($totals['pending_reviews'] ?? 0),
        'monthly' => $monthly,
    ];
}
