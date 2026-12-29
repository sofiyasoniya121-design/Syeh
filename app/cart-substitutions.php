<?php
declare(strict_types=1);

function customer_cart_substitution_suggestions(PDO $pdo, array $cartItems): array
{
    $cartProductIds = [];
    foreach ($cartItems as $item) {
        $productId = filter_var($item['id'] ?? null, FILTER_VALIDATE_INT);
        if ($productId !== false && $productId > 0) {
            $cartProductIds[] = (int)$productId;
        }
    }
    $cartProductIds = array_values(array_unique($cartProductIds));
    if (!$cartProductIds) {
        return [];
    }

    $excludedPlaceholders = implode(',', array_fill(0, count($cartProductIds), '?'));
    $suggestions = [];
    foreach ($cartItems as $item) {
        if (!empty($item['available'])) {
            continue;
        }
        $sourceId = filter_var($item['id'] ?? null, FILTER_VALIDATE_INT);
        $category = trim((string)($item['category'] ?? ''));
        if ($sourceId === false || $sourceId < 1 || $category === '') {
            continue;
        }

        $stmt = $pdo->prepare(
            "SELECT p.id,p.name,p.price,p.stock,p.unit,v.shop_name
             FROM products p
             INNER JOIN vendors v ON v.id=p.vendor_id
             WHERE p.category=? AND p.id<>? AND p.id NOT IN ($excludedPlaceholders)
               AND p.stock>0 AND p.status='approved' AND p.deleted_at IS NULL
               AND (p.expiry_date IS NULL OR p.expiry_date>=CURRENT_DATE)
               AND v.status='approved' AND v.store_open=1
             ORDER BY ABS(p.price-?),p.rating_avg DESC,p.view_count DESC,p.id DESC
             LIMIT 3"
        );
        $stmt->execute(array_merge(
            [$category, (int)$sourceId],
            $cartProductIds,
            [(float)($item['price'] ?? 0)]
        ));
        $suggestions[(int)$sourceId] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    return $suggestions;
}
