<?php
declare(strict_types=1);

function order_status_email_content(string $orderNumber, string $status): array
{
    $orderNumber = trim($orderNumber);
    if ($orderNumber === '' || strlen($orderNumber) > 64 || preg_match('/[\r\n\x00-\x1F\x7F]/', $orderNumber)) {
        throw new InvalidArgumentException('A valid order number is required.');
    }

    $statusLabels = [
        'awaiting_payment' => 'waiting for payment',
        'placed' => 'received',
        'confirmed' => 'confirmed',
        'packed' => 'packed',
        'shipped' => 'shipped',
        'delivered' => 'delivered',
        'cancelled' => 'cancelled',
        'returned' => 'returned',
        'refunded' => 'refunded',
    ];
    if (!isset($statusLabels[$status])) {
        throw new InvalidArgumentException('The order status is not supported for notifications.');
    }

    $brand = trim((string)(business_profile()['brand'] ?? 'Alien Enterprise'));
    $label = $statusLabels[$status];

    return [
        'subject' => $brand . ' order update: ' . ucfirst($label),
        'body' => "Your order {$orderNumber} is now {$label}.\n\nKeep this message for your records. If you checked out using an account, sign in and open Orders for the latest details.",
    ];
}

function order_status_email_preference_enabled(?array $preference): bool
{
    return $preference === null || (int)($preference['order_email_enabled'] ?? 1) === 1;
}

function user_notification_preferences_table_missing(PDOException $exception): bool
{
    $sqlState = (string)($exception->errorInfo[0] ?? $exception->getCode());
    $driverCode = (int)($exception->errorInfo[1] ?? 0);
    return $sqlState === '42S02' || $driverCode === 1146;
}

function send_order_status_email(string $email, string $orderNumber, string $status, ?int $userId = null): bool
{
    if (filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false) {
        error_log('Order status email notification skipped because the customer email address is invalid.');
        return false;
    }

    try {
        if ($userId !== null && $userId > 0) {
            try {
                $preferenceStmt = db()->prepare('SELECT order_email_enabled FROM user_notification_preferences WHERE user_id=?');
                $preferenceStmt->execute([$userId]);
                $preference = $preferenceStmt->fetch(PDO::FETCH_ASSOC) ?: null;
                if (!order_status_email_preference_enabled($preference)) {
                    error_log('Order status email notification skipped by customer preference for order ' . trim($orderNumber) . '.');
                    return true;
                }
            } catch (PDOException $e) {
                if (!user_notification_preferences_table_missing($e)) {
                    throw $e;
                }
                error_log('Order email preferences are unavailable until migration 020 is applied; preserving existing notification behavior.');
            }
        }

        $content = order_status_email_content($orderNumber, $status);
        $sent = send_email_message(trim($email), $content['subject'], $content['body']);
        if (!$sent) {
            error_log('Order status email notification was not delivered for order ' . trim($orderNumber) . '.');
        }
        return $sent;
    } catch (Throwable $e) {
        error_log('Order status email notification failed: ' . $e->getMessage());
        return false;
    }
}
