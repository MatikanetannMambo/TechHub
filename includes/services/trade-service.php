<?php
/**
 * Item-for-item trade listing and offer service.
 * Intentionally has no cash top-up or payment logic.
 */

function get_open_trade_listings(): array
{
    $sql = "SELECT tl.*, p.slug AS product_slug, p.name AS product_name, p.condition_label,
                   u.full_name AS owner_name, sp.shop_name,
                   (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY sort_order ASC, id ASC LIMIT 1) AS image_path
            FROM trade_listings tl
            INNER JOIN products p ON p.id = tl.product_id
            INNER JOIN users u ON u.id = tl.seller_id
            LEFT JOIN seller_profiles sp ON sp.user_id = tl.seller_id
            WHERE tl.status = 'open'
            ORDER BY tl.created_at DESC, tl.id DESC";
    return db()->query($sql)->fetchAll();
}

function get_buyer_trade_offers(int $buyerId): array
{
    $stmt = db()->prepare(
        "SELECT o.*, tl.looking_for, tl.status AS listing_status,
                p.slug AS product_slug, p.name AS product_name,
                (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY sort_order ASC, id ASC LIMIT 1) AS image_path
         FROM trade_offers o
         INNER JOIN trade_listings tl ON tl.id = o.trade_listing_id
         INNER JOIN products p ON p.id = tl.product_id
         WHERE o.buyer_id = :buyer_id
         ORDER BY o.created_at DESC, o.id DESC"
    );
    $stmt->execute([':buyer_id' => $buyerId]);
    return $stmt->fetchAll();
}

function get_seller_trade_offers(int $sellerId): array
{
    $stmt = db()->prepare(
        "SELECT o.*, tl.looking_for, tl.status AS listing_status, tl.product_id,
                p.slug AS product_slug, p.name AS product_name,
                u.full_name AS buyer_name,
                (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY sort_order ASC, id ASC LIMIT 1) AS image_path
         FROM trade_offers o
         INNER JOIN trade_listings tl ON tl.id = o.trade_listing_id
         INNER JOIN products p ON p.id = tl.product_id
         INNER JOIN users u ON u.id = o.buyer_id
         WHERE tl.seller_id = :seller_id
         ORDER BY o.created_at DESC, o.id DESC"
    );
    $stmt->execute([':seller_id' => $sellerId]);
    return $stmt->fetchAll();
}

function submit_trade_offer(int $buyerId, int $listingId, string $offeredItemText, string $message = ''): array
{
    $offered = trim($offeredItemText);
    $msg = trim($message);

    if ($offered === '' || mb_strlen($offered) > 255) {
        return ['ok' => false, 'error' => 'Describe the item you are offering (up to 255 characters).'];
    }

    $pdo = db();
    $stmt = $pdo->prepare("SELECT id, seller_id, status FROM trade_listings WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $listingId]);
    $listing = $stmt->fetch();

    if (!$listing) {
        return ['ok' => false, 'error' => 'Trade listing not found.'];
    }
    if ($listing['status'] !== 'open') {
        return ['ok' => false, 'error' => 'This trade listing is no longer open.'];
    }
    if ((int) $listing['seller_id'] === $buyerId) {
        return ['ok' => false, 'error' => 'You cannot submit a trade offer on your own listing.'];
    }

    $ins = $pdo->prepare(
        "INSERT INTO trade_offers (trade_listing_id, buyer_id, offered_item_text, message, status)
         VALUES (:lid, :bid, :item, :msg, 'pending')"
    );
    $ins->execute([
        ':lid' => $listingId,
        ':bid' => $buyerId,
        ':item' => $offered,
        ':msg' => $msg !== '' ? $msg : null,
    ]);

    return ['ok' => true, 'error' => '', 'offer_id' => (int) $pdo->lastInsertId()];
}

function respond_to_trade_offer(int $sellerId, int $offerId, string $decision): array
{
    if (!in_array($decision, ['accept', 'reject'], true)) {
        return ['ok' => false, 'error' => 'Choose whether to accept or reject the offer.'];
    }

    $pdo = db();
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            'SELECT o.id, o.trade_listing_id, o.status AS offer_status, tl.seller_id, tl.status AS listing_status
             FROM trade_offers o
             INNER JOIN trade_listings tl ON tl.id = o.trade_listing_id
             WHERE o.id = :oid
             FOR UPDATE'
        );
        $stmt->execute([':oid' => $offerId]);
        $row = $stmt->fetch();

        if (!$row || (int) $row['seller_id'] !== $sellerId) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Trade offer not found for your account.'];
        }
        if ($row['offer_status'] !== 'pending') {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Only pending offers can be accepted or rejected.'];
        }

        if ($decision === 'accept') {
            if ($row['listing_status'] !== 'open') {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'This trade listing is already closed.'];
            }

            $pdo->prepare("UPDATE trade_offers SET status = 'accepted', responded_by = :by, responded_at = NOW() WHERE id = :id")
                ->execute([':by' => $sellerId, ':id' => $offerId]);

            $pdo->prepare("UPDATE trade_offers SET status = 'rejected', responded_by = :by, responded_at = NOW() WHERE trade_listing_id = :lid AND id <> :id AND status = 'pending'")
                ->execute([':by' => $sellerId, ':lid' => (int) $row['trade_listing_id'], ':id' => $offerId]);

            $pdo->prepare("UPDATE trade_listings SET status = 'closed', accepted_offer_id = :oid WHERE id = :lid")
                ->execute([':oid' => $offerId, ':lid' => (int) $row['trade_listing_id']]);
        } else {
            $pdo->prepare("UPDATE trade_offers SET status = 'rejected', responded_by = :by, responded_at = NOW() WHERE id = :id")
                ->execute([':by' => $sellerId, ':id' => $offerId]);
        }

        $pdo->commit();
        return ['ok' => true, 'error' => ''];
    } catch (Throwable $e) {
        $pdo->rollBack();
        return ['ok' => false, 'error' => 'Unable to update trade offer right now.'];
    }
}
