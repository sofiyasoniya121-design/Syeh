<?php
declare(strict_types=1);

function customer_cart_normalize(array $cart): array
{
    $normalized = [];
    foreach ($cart as $key => $entry) {
        $productId = filter_var($key, FILTER_VALIDATE_INT);
        $quantity = is_array($entry) ? filter_var($entry['qty'] ?? null, FILTER_VALIDATE_INT) : false;
        if ($productId === false || $productId < 1 || $quantity === false || $quantity < 1) {
            continue;
        }
        $normalized[(int)$productId] = ['id' => (int)$productId, 'qty' => min(20, (int)$quantity)];
    }
    return $normalized;
}

function customer_cart_merge(array $storedCart, array $localCart, ?array $baseline = null): array
{
    $stored = customer_cart_normalize($storedCart);
    $local = customer_cart_normalize($localCart);

    if ($baseline === null) {
        foreach ($local as $productId => $item) {
            $storedQuantity = (int)($stored[$productId]['qty'] ?? 0);
            $stored[$productId] = ['id' => $productId, 'qty' => min(20, $storedQuantity + (int)$item['qty'])];
        }
        return $stored;
    }

    $baseline = customer_cart_normalize($baseline);
    $productIds = array_unique(array_merge(array_keys($baseline), array_keys($local)));
    foreach ($productIds as $productId) {
        $localQuantity = (int)($local[$productId]['qty'] ?? 0);
        $baselineQuantity = (int)($baseline[$productId]['qty'] ?? 0);
        if ($localQuantity === $baselineQuantity) {
            continue;
        }
        if ($localQuantity === 0) {
            unset($stored[$productId]);
        } else {
            $stored[$productId] = ['id' => (int)$productId, 'qty' => $localQuantity];
        }
    }
    return $stored;
}

function customer_cart_saved_items(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT product_id,quantity FROM customer_cart_items WHERE user_id=? ORDER BY product_id');
    $stmt->execute([$userId]);
    $cart = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
        $productId = (int)$item['product_id'];
        $quantity = (int)$item['quantity'];
        if ($productId > 0 && $quantity > 0) {
            $cart[$productId] = ['id' => $productId, 'qty' => min(20, $quantity)];
        }
    }
    return $cart;
}

function customer_cart_sync(PDO $pdo, int $userId, array $localCart): array
{
    if ($userId < 1) {
        throw new InvalidArgumentException('A valid customer account is required to synchronize a cart.');
    }

    $local = customer_cart_normalize($localCart);
    $snapshotOwner = (int)($_SESSION['_customer_cart_user_id'] ?? 0);
    $baseline = $snapshotOwner === $userId && is_array($_SESSION['_customer_cart_snapshot'] ?? null)
        ? customer_cart_normalize($_SESSION['_customer_cart_snapshot'])
        : null;
    if ($baseline === null && $snapshotOwner > 0 && $snapshotOwner !== $userId) {
        $local = [];
    }

    if ($baseline !== null && $local === $baseline) {
        $saved = customer_cart_saved_items($pdo, $userId);
        $_SESSION['cart'] = $saved;
        $_SESSION['_customer_cart_user_id'] = $userId;
        $_SESSION['_customer_cart_snapshot'] = $saved;
        return $saved;
    }

    $pdo->beginTransaction();
    try {
        $userLock = $pdo->prepare('SELECT id FROM users WHERE id=? FOR UPDATE');
        $userLock->execute([$userId]);
        if (!$userLock->fetchColumn()) {
            throw new RuntimeException('The customer account could not be verified for cart synchronization.');
        }

        $existingCart = customer_cart_saved_items($pdo, $userId);
        $mergedCart = customer_cart_merge($existingCart, $local, $baseline);
        $deleteStmt = $pdo->prepare('DELETE FROM customer_cart_items WHERE user_id=? AND product_id=?');
        foreach ($existingCart as $productId => $item) {
            if (!isset($mergedCart[$productId])) {
                $deleteStmt->execute([$userId, $productId]);
            }
        }

        $saveStmt = $pdo->prepare(
            'INSERT INTO customer_cart_items (user_id,product_id,quantity) VALUES (?,?,?)
             ON DUPLICATE KEY UPDATE quantity=VALUES(quantity)'
        );
        foreach ($mergedCart as $productId => $item) {
            if ((int)($existingCart[$productId]['qty'] ?? 0) !== (int)$item['qty']) {
                $saveStmt->execute([$userId, $productId, (int)$item['qty']]);
            }
        }

        $pdo->commit();
        $_SESSION['cart'] = $mergedCart;
        $_SESSION['_customer_cart_user_id'] = $userId;
        $_SESSION['_customer_cart_snapshot'] = $mergedCart;
        return $mergedCart;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
