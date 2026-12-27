<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/order-delivery-preferences.php';

function assertOrderDeliverySame($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

function assertOrderDeliveryInvalid(callable $callback, string $message): void
{
    try {
        $callback();
    } catch (InvalidArgumentException) {
        return;
    }
    throw new RuntimeException($message);
}

$today = new DateTimeImmutable('2026-12-27');
assertOrderDeliverySame(
    ['gift_message' => 'Happy birthday!', 'requested_delivery_date' => '2026-12-27'],
    validate_order_delivery_preferences("  Happy birthday!  ", '2026-12-27', $today),
    'Valid gift messages and today as the preferred date should be preserved.'
);
assertOrderDeliverySame(
    ['gift_message' => str_repeat('न', 500), 'requested_delivery_date' => null],
    validate_order_delivery_preferences(str_repeat('न', 500), '', $today),
    'The gift-message limit should count Unicode characters rather than bytes.'
);
assertOrderDeliverySame(
    ['gift_message' => '', 'requested_delivery_date' => '2027-06-25'],
    validate_order_delivery_preferences('', '2027-06-25', $today),
    'The maximum preferred date boundary should be accepted.'
);
assertOrderDeliverySame(
    [],
    order_delivery_preferences_map(new class extends PDO {
        public function __construct() {}
    }, [0, -1]),
    'Invalid order IDs should not trigger a preference query.'
);

assertOrderDeliveryInvalid(
    static fn() => validate_order_delivery_preferences(str_repeat('x', 501), '', $today),
    'Gift messages longer than 500 characters must be rejected.'
);
assertOrderDeliveryInvalid(
    static fn() => validate_order_delivery_preferences("hello\0world", '', $today),
    'Control characters must be rejected from gift messages.'
);
assertOrderDeliveryInvalid(
    static fn() => validate_order_delivery_preferences('', '2026-12-26', $today),
    'Past preferred delivery dates must be rejected.'
);
assertOrderDeliveryInvalid(
    static fn() => validate_order_delivery_preferences('', '2026-06-31', $today),
    'Impossible preferred delivery dates must be rejected.'
);
assertOrderDeliveryInvalid(
    static fn() => validate_order_delivery_preferences('', '2027-06-26', $today),
    'Dates more than 180 days ahead must be rejected.'
);

$missingTable = new PDOException();
$missingTable->errorInfo = ['42S02', 1146, 'Table does not exist'];
assertOrderDeliverySame(true, order_delivery_preferences_table_missing($missingTable), 'The app should identify a missing preference migration.');

fwrite(STDOUT, "Order delivery preference checks passed.\n");
