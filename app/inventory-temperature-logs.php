<?php
declare(strict_types=1);

function normalize_product_temperature_log(array $input): array
{
    foreach (['product_id', 'temperature_c', 'note'] as $field) {
        if (isset($input[$field]) && !is_scalar($input[$field])) {
            throw new InvalidArgumentException('Choose a product and enter a valid temperature reading.');
        }
    }

    $productId = filter_var($input['product_id'] ?? null, FILTER_VALIDATE_INT);
    $temperature = filter_var($input['temperature_c'] ?? null, FILTER_VALIDATE_FLOAT);
    $note = trim((string)($input['note'] ?? ''));
    if ($productId === false || $productId < 1
        || $temperature === false || !is_finite((float)$temperature)
        || $temperature < -80 || $temperature > 100
        || strlen($note) > 500
        || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $note)) {
        throw new InvalidArgumentException('Enter a temperature from -80 to 100 °C and an optional note up to 500 characters.');
    }

    return [
        'product_id' => $productId,
        'temperature_c' => round((float)$temperature, 2),
        'note' => $note !== '' ? $note : null,
    ];
}

function record_seller_product_temperature(PDO $pdo, int $vendorId, int $actorUserId, array $reading): void
{
    if ($vendorId < 1 || $actorUserId < 1) {
        throw new InvalidArgumentException('A valid seller account is required.');
    }
    $reading = normalize_product_temperature_log($reading);

    $pdo->beginTransaction();
    try {
        $productLock = $pdo->prepare(
            "SELECT p.id
             FROM products p
             INNER JOIN vendors v ON v.id=p.vendor_id
             WHERE p.id=? AND p.vendor_id=? AND p.status<>'deleted'
               AND v.user_id=? AND v.status='approved'
             LIMIT 1 FOR UPDATE"
        );
        $productLock->execute([(int)($reading['product_id'] ?? 0), $vendorId, $actorUserId]);
        if (!$productLock->fetchColumn()) {
            throw new RuntimeException('Product was not found or does not belong to your approved store.');
        }

        $insert = $pdo->prepare(
            'INSERT INTO product_temperature_logs (vendor_id,product_id,actor_user_id,temperature_c,note) VALUES (?,?,?,?,?)'
        );
        $insert->execute([
            $vendorId,
            (int)$reading['product_id'],
            $actorUserId,
            (float)$reading['temperature_c'],
            $reading['note'],
        ]);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function seller_product_temperature_logs(PDO $pdo, int $vendorId): array
{
    if ($vendorId < 1) {
        throw new InvalidArgumentException('A valid seller account is required.');
    }

    $stmt = $pdo->prepare(
        "SELECT logs.product_id,products.name,logs.temperature_c,logs.note,logs.recorded_at
         FROM product_temperature_logs logs
         INNER JOIN products ON products.id=logs.product_id AND products.vendor_id=logs.vendor_id
         WHERE logs.vendor_id=? AND products.status<>'deleted'
         ORDER BY logs.recorded_at DESC,logs.id DESC
         LIMIT 20"
    );
    $stmt->execute([$vendorId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
