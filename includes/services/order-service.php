<?php
/**
 * Order creation, status workflow, and cancellation service.
 * Stores order value snapshots only; no payment processing is performed.
 */

function create_orders_from_cart(int $buyerId, array $cartMap, array $delivery): array
{
    $recipientName = trim((string) ($delivery['recipient_name'] ?? ''));
    $recipientPhone = trim((string) ($delivery['recipient_phone'] ?? ''));
    $deliveryAddress = trim((string) ($delivery['delivery_address'] ?? ''));
    $buyerNote = trim((string) ($delivery['buyer_note'] ?? ''));

    if ($recipientName === '' || $deliveryAddress === '') {
        return ['ok' => false, 'error' => 'Enter a recipient name and delivery address.', 'order_numbers' => []];
    }

    $cleanCart = [];
    foreach ($cartMap as $slug => $qty) {
        if (!is_string($slug) || !preg_match('/^[a-z0-9-]+$/', $slug)) {
            continue;
        }
        $intQty = filter_var($qty, FILTER_VALIDATE_INT);
        if ($intQty !== false && $intQty > 0) {
            $cleanCart[$slug] = ($cleanCart[$slug] ?? 0) + (int) $intQty;
        }
    }

    if (!$cleanCart) {
        return ['ok' => false, 'error' => 'Your cart is empty.', 'order_numbers' => []];
    }

    $pdo = db();
    $pdo->beginTransaction();

    try {
        $slugs = array_keys($cleanCart);
        $placeholders = implode(',', array_fill(0, count($slugs), '?'));
        $stmt = $pdo->prepare(
            "SELECT id, slug, seller_id, name, condition_label, price, stock_quantity, status
             FROM products
             WHERE slug IN ({$placeholders})
             FOR UPDATE"
        );
        $stmt->execute($slugs);
        $dbProducts = [];
        foreach ($stmt->fetchAll() as $row) {
            $dbProducts[$row['slug']] = $row;
        }

        $groupsBySeller = [];
        foreach ($cleanCart as $slug => $qty) {
            if (!isset($dbProducts[$slug])) {
                throw new RuntimeException('One or more items in your cart are no longer available.');
            }
            $p = $dbProducts[$slug];
            if ($p['status'] !== 'active') {
                throw new RuntimeException("{$p['name']} is not currently available for purchase.");
            }
            if ($p['seller_id'] === null) {
                throw new RuntimeException("{$p['name']} does not have an assigned seller yet and cannot be ordered.");
            }
            if ((int) $p['seller_id'] === $buyerId) {
                throw new RuntimeException("You cannot order your own listing ({$p['name']}).");
            }
            if ((int) $p['stock_quantity'] < $qty) {
                throw new RuntimeException("Insufficient stock for {$p['name']}.");
            }

            $sellerId = (int) $p['seller_id'];
            $groupsBySeller[$sellerId][] = [
                'product_id' => (int) $p['id'],
                'slug' => $p['slug'],
                'name' => $p['name'],
                'condition' => $p['condition_label'],
                'unit_price' => (float) $p['price'],
                'quantity' => $qty,
                'line_total' => round(((float) $p['price']) * $qty, 2),
            ];
        }

        $decStock = $pdo->prepare(
            'UPDATE products SET stock_quantity = stock_quantity - :qty WHERE id = :id AND stock_quantity >= :qty_check'
        );
        $insOrder = $pdo->prepare(
            "INSERT INTO orders
             (order_number, buyer_id, seller_id, recipient_name, recipient_phone, delivery_address, subtotal, total_amount, status, buyer_note)
             VALUES
             (:order_number, :buyer_id, :seller_id, :recipient_name, :recipient_phone, :delivery_address, :subtotal, :total_amount, 'placed', :buyer_note)"
        );
        $insItem = $pdo->prepare(
            'INSERT INTO order_items
             (order_id, product_id, product_name_snapshot, product_slug_snapshot, condition_snapshot, unit_price, quantity, line_total)
             VALUES
             (:order_id, :product_id, :name, :slug, :condition, :unit_price, :quantity, :line_total)'
        );
        $insHist = $pdo->prepare(
            "INSERT INTO order_status_history (order_id, old_status, new_status, changed_by, note)
             VALUES (:order_id, NULL, 'placed', :changed_by, 'Order placed')"
        );

        $orderNumbers = [];
        foreach ($groupsBySeller as $sellerId => $items) {
            $subtotal = 0.0;
            foreach ($items as $item) {
                $subtotal += $item['line_total'];
                $decStock->execute([
                    ':qty' => $item['quantity'],
                    ':id' => $item['product_id'],
                    ':qty_check' => $item['quantity'],
                ]);
                if ($decStock->rowCount() !== 1) {
                    throw new RuntimeException("Insufficient stock for {$item['name']}.");
                }
            }

            $orderNumber = 'ORD-' . strtoupper(bin2hex(random_bytes(4)));
            $insOrder->execute([
                ':order_number' => $orderNumber,
                ':buyer_id' => $buyerId,
                ':seller_id' => $sellerId,
                ':recipient_name' => $recipientName,
                ':recipient_phone' => $recipientPhone !== '' ? $recipientPhone : null,
                ':delivery_address' => $deliveryAddress,
                ':subtotal' => number_format($subtotal, 2, '.', ''),
                ':total_amount' => number_format($subtotal, 2, '.', ''),
                ':buyer_note' => $buyerNote !== '' ? $buyerNote : null,
            ]);
            $orderId = (int) $pdo->lastInsertId();

            foreach ($items as $item) {
                $insItem->execute([
                    ':order_id' => $orderId,
                    ':product_id' => $item['product_id'],
                    ':name' => $item['name'],
                    ':slug' => $item['slug'],
                    ':condition' => $item['condition'],
                    ':unit_price' => number_format($item['unit_price'], 2, '.', ''),
                    ':quantity' => $item['quantity'],
                    ':line_total' => number_format($item['line_total'], 2, '.', ''),
                ]);
            }

            $insHist->execute([':order_id' => $orderId, ':changed_by' => $buyerId]);
            $orderNumbers[] = $orderNumber;
        }

        $pdo->commit();
        return ['ok' => true, 'error' => '', 'order_numbers' => $orderNumbers];
    } catch (Throwable $e) {
        $pdo->rollBack();
        return ['ok' => false, 'error' => $e->getMessage(), 'order_numbers' => []];
    }
}

function hydrate_order_items(array $orders): array
{
    if (!$orders) {
        return [];
    }
    $orderIds = array_map(static fn($o) => (int) $o['id'], $orders);
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $stmt = db()->prepare(
        "SELECT order_id, product_id, product_name_snapshot, product_slug_snapshot, unit_price, quantity, line_total
         FROM order_items WHERE order_id IN ({$placeholders}) ORDER BY id ASC"
    );
    $stmt->execute($orderIds);
    $byOrder = [];
    foreach ($stmt->fetchAll() as $item) {
        $byOrder[(int) $item['order_id']][] = $item;
    }
    foreach ($orders as &$order) {
        $order['items'] = $byOrder[(int) $order['id']] ?? [];
    }
    return $orders;
}

function get_buyer_orders(int $buyerId): array
{
    $stmt = db()->prepare(
        'SELECT o.*, u.full_name AS seller_name, sp.shop_name
         FROM orders o
         INNER JOIN users u ON u.id = o.seller_id
         LEFT JOIN seller_profiles sp ON sp.user_id = o.seller_id
         WHERE o.buyer_id = :buyer_id
         ORDER BY o.created_at DESC, o.id DESC'
    );
    $stmt->execute([':buyer_id' => $buyerId]);
    return hydrate_order_items($stmt->fetchAll());
}

function get_seller_orders(int $sellerId): array
{
    $stmt = db()->prepare(
        'SELECT o.*, u.full_name AS buyer_name
         FROM orders o
         INNER JOIN users u ON u.id = o.buyer_id
         WHERE o.seller_id = :seller_id
         ORDER BY o.created_at DESC, o.id DESC'
    );
    $stmt->execute([':seller_id' => $sellerId]);
    return hydrate_order_items($stmt->fetchAll());
}

function update_seller_order_status(int $sellerId, string $orderNumber, string $newStatus): array
{
    $allowedTransitions = [
        'placed' => ['processing', 'cancelled'],
        'processing' => ['shipped', 'cancelled'],
        'shipped' => ['delivered'],
        'delivered' => [],
        'cancelled' => [],
    ];
    $newStatus = strtolower(trim($newStatus));

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT id, seller_id, status FROM orders WHERE order_number = :num FOR UPDATE');
        $stmt->execute([':num' => $orderNumber]);
        $order = $stmt->fetch();
        if (!$order || (int) $order['seller_id'] !== $sellerId) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Order not found for your account.'];
        }

        $oldStatus = $order['status'];
        if (!in_array($newStatus, $allowedTransitions[$oldStatus] ?? [], true)) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => "Cannot change order status from {$oldStatus} to {$newStatus}."];
        }

        $pdo->prepare('UPDATE orders SET status = :status WHERE id = :id')
            ->execute([':status' => $newStatus, ':id' => (int) $order['id']]);

        if ($newStatus === 'cancelled') {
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
            ':by' => $sellerId,
            ':note' => 'Updated by seller',
        ]);

        $pdo->commit();
        return ['ok' => true, 'error' => ''];
    } catch (Throwable $e) {
        $pdo->rollBack();
        return ['ok' => false, 'error' => 'Unable to update order status.'];
    }
}
