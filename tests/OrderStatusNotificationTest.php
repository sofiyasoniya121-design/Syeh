<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/order-status-notifications.php';

function assertOrderNotification(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$content = order_status_email_content('AE-2026-001', 'shipped');
assertOrderNotification(str_contains($content['subject'], 'Shipped'), 'The subject should identify the order status.');
assertOrderNotification(str_contains($content['body'], 'AE-2026-001'), 'The body should identify the order.');
assertOrderNotification(str_contains($content['body'], 'now shipped'), 'The body should state the new order status.');
assertOrderNotification(order_status_email_preference_enabled(null), 'Accounts without a saved preference should receive order emails by default.');
assertOrderNotification(order_status_email_preference_enabled(['order_email_enabled' => 1]), 'Enabled order email preferences should allow notifications.');
assertOrderNotification(!order_status_email_preference_enabled(['order_email_enabled' => 0]), 'Disabled order email preferences should suppress notifications.');

foreach ([
    ["AE-001\r\nBcc: attacker@example.test", 'shipped'],
    ['AE-001', "shipped\r\nBcc: attacker@example.test"],
    ['AE-001', 'unknown'],
] as [$orderNumber, $status]) {
    try {
        order_status_email_content($orderNumber, $status);
        throw new RuntimeException('Invalid email content input should be rejected.');
    } catch (InvalidArgumentException $e) {
    }
}

fwrite(STDOUT, "Order status notification checks passed.\n");
