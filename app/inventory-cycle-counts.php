<?php
declare(strict_types=1);

function normalize_inventory_cycle_count(array $input): array
{
    foreach (['product_id', 'counted_stock'] as $field) {
        if (isset($input[$field]) && !is_scalar($input[$field])) {
            throw new InvalidArgumentException('Choose a product and enter a valid physical count.');
        }
    }
    $productId = filter_var($input['product_id'] ?? null, FILTER_VALIDATE_INT);
    $countedStock = filter_var($input['counted_stock'] ?? null, FILTER_VALIDATE_INT);
    $reasonInput = $input['reason'] ?? '';
    if (!is_scalar($reasonInput)) {
        throw new InvalidArgumentException('Enter a short reason for this stock count.');
    }
    $reason = trim((string)$reasonInput);
    if ($productId === false || $productId < 1
        || $countedStock === false || $countedStock < 0 || $countedStock > 4294967295
        || $reason === '' || strlen($reason) > 500
        || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $reason)) {
        throw new InvalidArgumentException('Choose a product, enter a valid physical count, and provide a reason of up to 500 characters.');
    }

    return [
        'product_id' => $productId,
        'counted_stock' => $countedStock,
        'reason' => $reason,
    ];
}
