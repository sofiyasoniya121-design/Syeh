<?php
declare(strict_types=1);

function validate_order_delivery_preferences(
    string $giftMessage,
    string $requestedDate,
    ?DateTimeImmutable $today = null
): array {
    $giftMessage = trim($giftMessage);
    if (preg_match('/\A.{0,500}\z/us', $giftMessage) !== 1
        || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $giftMessage) === 1) {
        throw new InvalidArgumentException('Keep the gift message within 500 characters and remove control characters.');
    }

    $requestedDate = trim($requestedDate);
    if ($requestedDate === '') {
        return ['gift_message' => $giftMessage, 'requested_delivery_date' => null];
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedDate)) {
        throw new InvalidArgumentException('Choose a valid preferred delivery date.');
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $requestedDate);
    $today = ($today ?? new DateTimeImmutable('today'))->setTime(0, 0);
    if (!$date || $date->format('Y-m-d') !== $requestedDate || $date < $today || $date > $today->modify('+180 days')) {
        throw new InvalidArgumentException('Choose a date from today through the next 180 days.');
    }

    return ['gift_message' => $giftMessage, 'requested_delivery_date' => $date->format('Y-m-d')];
}

function order_delivery_preferences_table_missing(PDOException $exception): bool
{
    $sqlState = (string)($exception->errorInfo[0] ?? $exception->getCode());
    $driverCode = (int)($exception->errorInfo[1] ?? 0);
    return $sqlState === '42S02' || $driverCode === 1146;
}

function order_delivery_preferences_map(PDO $pdo, array $orderIds): array
{
    $orderIds = array_values(array_unique(array_filter(array_map('intval', $orderIds), static fn(int $id): bool => $id > 0)));
    if (!$orderIds) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $stmt = $pdo->prepare(
        "SELECT order_id,gift_message,requested_delivery_date
         FROM order_delivery_preferences
         WHERE order_id IN ($placeholders)"
    );
    $stmt->execute($orderIds);
    $preferences = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $preference) {
        $preferences[(int)$preference['order_id']] = $preference;
    }
    return $preferences;
}
