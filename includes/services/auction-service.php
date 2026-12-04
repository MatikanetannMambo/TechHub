<?php
/**
 * Auction & bidding service with transactional row locking and automatic expiry.
 */

function finalize_expired_auctions(): void
{
    $pdo = db();
    $dueStmt = $pdo->query("SELECT id FROM auctions WHERE status = 'active' AND ends_at <= NOW()");
    $dueIds = $dueStmt->fetchAll(PDO::FETCH_COLUMN);

    foreach ($dueIds as $rawId) {
        $auctionId = (int) $rawId;
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare(
                "SELECT id, status, (ends_at <= NOW()) AS is_expired FROM auctions WHERE id = :id FOR UPDATE"
            );
            $lock->execute([':id' => $auctionId]);
            $auction = $lock->fetch();
            if (!$auction || $auction['status'] !== 'active' || (int) $auction['is_expired'] !== 1) {
                $pdo->rollBack();
                continue;
            }

            $topStmt = $pdo->prepare(
                'SELECT bidder_id, amount FROM bids WHERE auction_id = :aid ORDER BY amount DESC, id ASC LIMIT 1'
            );
            $topStmt->execute([':aid' => $auctionId]);
            $topBid = $topStmt->fetch();

            if ($topBid) {
                $pdo->prepare(
                    "UPDATE auctions
                     SET status = 'ended', winner_user_id = :winner, winning_bid_amount = :win_amt, closed_at = NOW()
                     WHERE id = :id"
                )->execute([
                    ':winner' => (int) $topBid['bidder_id'],
                    ':win_amt' => $topBid['amount'],
                    ':id' => $auctionId,
                ]);
            } else {
                $pdo->prepare(
                    "UPDATE auctions SET status = 'ended_no_bids', closed_at = NOW() WHERE id = :id"
                )->execute([':id' => $auctionId]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('[TechHub Auction Finalize] ' . $e->getMessage());
        }
    }
}

function get_active_auctions(): array
{
    finalize_expired_auctions();
    $sql = "SELECT a.*, p.slug AS product_slug, p.name AS product_name, p.condition_label,
                   (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY sort_order ASC, id ASC LIMIT 1) AS image_path,
                   (SELECT COUNT(*) FROM bids b WHERE b.auction_id = a.id) AS bid_count
            FROM auctions a
            INNER JOIN products p ON p.id = a.product_id
            WHERE a.status = 'active' AND a.ends_at > NOW()
            ORDER BY a.ends_at ASC";
    return db()->query($sql)->fetchAll();
}

function get_auction_by_id(int $auctionId): ?array
{
    finalize_expired_auctions();
    $stmt = db()->prepare(
        "SELECT a.*, (a.ends_at <= NOW()) AS is_expired, p.slug AS product_slug, p.name AS product_name, p.condition_label,
                (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY sort_order ASC, id ASC LIMIT 1) AS image_path,
                (SELECT COUNT(*) FROM bids b WHERE b.auction_id = a.id) AS bid_count
         FROM auctions a
         INNER JOIN products p ON p.id = a.product_id
         WHERE a.id = :id LIMIT 1"
    );
    $stmt->execute([':id' => $auctionId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function get_buyer_bids(int $buyerId): array
{
    finalize_expired_auctions();
    $stmt = db()->prepare(
        "SELECT a.id AS auction_id, a.current_bid, a.ends_at, a.status AS auction_status, a.winner_user_id,
                p.slug AS product_slug, p.name AS product_name,
                (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY sort_order ASC, id ASC LIMIT 1) AS image_path,
                MAX(b.amount) AS my_highest_bid
         FROM bids b
         INNER JOIN auctions a ON a.id = b.auction_id
         INNER JOIN products p ON p.id = a.product_id
         WHERE b.bidder_id = :buyer_id
         GROUP BY a.id
         ORDER BY MAX(b.created_at) DESC"
    );
    $stmt->execute([':buyer_id' => $buyerId]);
    return $stmt->fetchAll();
}

function get_seller_auctions(int $sellerId): array
{
    finalize_expired_auctions();
    $stmt = db()->prepare(
        "SELECT a.*, p.slug AS product_slug, p.name AS product_name,
                (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY sort_order ASC, id ASC LIMIT 1) AS image_path,
                u.full_name AS winner_name,
                (SELECT COUNT(*) FROM bids b WHERE b.auction_id = a.id) AS bid_count
         FROM auctions a
         INNER JOIN products p ON p.id = a.product_id
         LEFT JOIN users u ON u.id = a.winner_user_id
         WHERE a.seller_id = :seller_id
         ORDER BY a.created_at DESC, a.id DESC"
    );
    $stmt->execute([':seller_id' => $sellerId]);
    return $stmt->fetchAll();
}

function get_auction_bid_history(int $auctionId): array
{
    $stmt = db()->prepare(
        'SELECT b.id, b.amount, b.created_at, u.full_name AS bidder_name
         FROM bids b
         INNER JOIN users u ON u.id = b.bidder_id
         WHERE b.auction_id = :aid
         ORDER BY b.amount DESC, b.id ASC'
    );
    $stmt->execute([':aid' => $auctionId]);
    return $stmt->fetchAll();
}

function create_auction(int $sellerId, string $productSlug, float $startingBid, string $durationLabel): array
{
    $durations = [
        '1 day' => '+1 day',
        '3 days' => '+3 days',
        '5 days' => '+5 days',
        '7 days' => '+7 days',
    ];
    if (!isset($durations[$durationLabel])) {
        return ['ok' => false, 'error' => 'Choose a valid auction duration.'];
    }
    if ($startingBid < 100) {
        return ['ok' => false, 'error' => 'Starting bid must be at least ₱100.'];
    }

    $pdo = db();
    $pStmt = $pdo->prepare("SELECT id, seller_id, status, stock_quantity FROM products WHERE slug = :slug LIMIT 1");
    $pStmt->execute([':slug' => $productSlug]);
    $product = $pStmt->fetch();
    if (!$product || (int) $product['seller_id'] !== $sellerId) {
        return ['ok' => false, 'error' => 'You can only create an auction for your own product.'];
    }
    if ($product['status'] !== 'active') {
        return ['ok' => false, 'error' => 'Only active approved products can be auctioned.'];
    }
    if ((int) $product['stock_quantity'] <= 0) {
        return ['ok' => false, 'error' => 'Out-of-stock products cannot be auctioned.'];
    }

    $dupStmt = $pdo->prepare(
        "SELECT 1 FROM auctions WHERE product_id = :pid AND status IN ('pending', 'active', 'paused') LIMIT 1"
    );
    $dupStmt->execute([':pid' => (int) $product['id']]);
    if ($dupStmt->fetchColumn()) {
        return ['ok' => false, 'error' => 'This product already has an active or pending auction.'];
    }

    $endsAt = (new DateTimeImmutable('now'))->modify($durations[$durationLabel])->format('Y-m-d H:i:s');
    $ins = $pdo->prepare(
        "INSERT INTO auctions (product_id, seller_id, starting_bid, current_bid, ends_at, status)
         VALUES (:pid, :sid, :start, :cur, :ends, 'pending')"
    );
    $ins->execute([
        ':pid' => (int) $product['id'],
        ':sid' => $sellerId,
        ':start' => number_format($startingBid, 2, '.', ''),
        ':cur' => number_format($startingBid, 2, '.', ''),
        ':ends' => $endsAt,
    ]);

    return ['ok' => true, 'error' => '', 'auction_id' => (int) $pdo->lastInsertId()];
}

function place_bid(int $buyerId, int $auctionId, int $amount): array
{
    finalize_expired_auctions();
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare('SELECT *, (ends_at <= NOW()) AS is_expired FROM auctions WHERE id = :id FOR UPDATE');
        $stmt->execute([':id' => $auctionId]);
        $auction = $stmt->fetch();
        if (!$auction) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Auction not found.'];
        }
        if ($auction['status'] !== 'active' || (int) $auction['is_expired'] === 1) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'This auction is no longer accepting bids.'];
        }
        if ((int) $auction['seller_id'] === $buyerId) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'You cannot bid on your own auction.'];
        }

        $current = (int) round((float) $auction['current_bid']);
        $minBid = $current + 100;
        if ($amount < $minBid || ($amount - $current) % 100 !== 0) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Enter a bid of at least ₱' . number_format($minBid) . ' in ₱100 increments.'];
        }

        $pdo->prepare('INSERT INTO bids (auction_id, bidder_id, amount) VALUES (:aid, :bidder, :amt)')
            ->execute([
                ':aid' => $auctionId,
                ':bidder' => $buyerId,
                ':amt' => number_format((float) $amount, 2, '.', ''),
            ]);

        $pdo->prepare('UPDATE auctions SET current_bid = :amt WHERE id = :id')
            ->execute([':amt' => number_format((float) $amount, 2, '.', ''), ':id' => $auctionId]);

        $pdo->commit();
        return ['ok' => true, 'error' => ''];
    } catch (Throwable $e) {
        $pdo->rollBack();
        return ['ok' => false, 'error' => 'Unable to place bid right now.'];
    }
}

function end_seller_auction(int $sellerId, int $auctionId): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT id, seller_id, status FROM auctions WHERE id = :id FOR UPDATE');
        $stmt->execute([':id' => $auctionId]);
        $auction = $stmt->fetch();
        if (!$auction || (int) $auction['seller_id'] !== $sellerId) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Auction not found for your account.'];
        }
        if (!in_array($auction['status'], ['active', 'paused'], true)) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Only active or paused auctions can be ended.'];
        }

        $topStmt = $pdo->prepare('SELECT bidder_id, amount FROM bids WHERE auction_id = :aid ORDER BY amount DESC, id ASC LIMIT 1');
        $topStmt->execute([':aid' => $auctionId]);
        $topBid = $topStmt->fetch();

        if ($topBid) {
            $pdo->prepare("UPDATE auctions SET status = 'ended', winner_user_id = :w, winning_bid_amount = :a, closed_at = NOW() WHERE id = :id")
                ->execute([':w' => (int) $topBid['bidder_id'], ':a' => $topBid['amount'], ':id' => $auctionId]);
        } else {
            $pdo->prepare("UPDATE auctions SET status = 'ended_no_bids', closed_at = NOW() WHERE id = :id")
                ->execute([':id' => $auctionId]);
        }

        $pdo->commit();
        return ['ok' => true, 'error' => ''];
    } catch (Throwable $e) {
        $pdo->rollBack();
        return ['ok' => false, 'error' => 'Unable to end auction.'];
    }
}
