<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

function assertPincodeSame(bool $expected, bool $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

function assertDeliveryFeeSame(float $expected, float $actual, string $message): void
{
    if (abs($expected - $actual) > 0.001) {
        throw new RuntimeException($message);
    }
}

putenv('DELIVERY_SERVICE_PINCODES');
putenv('DELIVERY_SERVICE_PIN_PREFIXES');
putenv('DELIVERY_FREE_THRESHOLD');
putenv('DELIVERY_ZONE_FEES');
assertDeliveryFeeSame(0.0, delivery_fee_for_pincode('247667', 500.0), 'The default delivery fee should remain free.');

putenv('DELIVERY_ZONE_FEES=247:49,249:59');
putenv('DELIVERY_FREE_THRESHOLD=500');
assertDeliveryFeeSame(49.0, delivery_fee_for_pincode('247667', 499.0), 'A matching zone prefix should apply its configured fee.');
assertDeliveryFeeSame(0.0, delivery_fee_for_pincode('247667', 500.0), 'The free-delivery threshold should waive the zone fee.');
assertDeliveryFeeSame(0.0, delivery_fee_for_pincode('110001', 499.0), 'Unconfigured zones should preserve the default free fee.');

putenv('DELIVERY_FREE_THRESHOLD');
putenv('DELIVERY_ZONE_FEES');
assertPincodeSame(true, delivery_pincode_is_serviceable('247667'), 'Without a serviceability configuration, valid PIN codes should remain accepted.');
assertPincodeSame(false, delivery_pincode_is_serviceable('24766'), 'Malformed PIN codes must not be serviceable.');

putenv('DELIVERY_SERVICE_PINCODES=247667,249403');
putenv('DELIVERY_SERVICE_PIN_PREFIXES');
assertPincodeSame(true, delivery_pincode_is_serviceable('247667'), 'Exact configured PIN codes should be accepted.');
assertPincodeSame(false, delivery_pincode_is_serviceable('247001'), 'PIN codes outside the exact allowlist should be rejected.');

putenv('DELIVERY_SERVICE_PINCODES');
putenv('DELIVERY_SERVICE_PIN_PREFIXES=247,249');
assertPincodeSame(true, delivery_pincode_is_serviceable('247667'), 'Configured PIN prefixes should be accepted.');
assertPincodeSame(false, delivery_pincode_is_serviceable('110001'), 'PIN prefixes outside the allowlist should be rejected.');

putenv('DELIVERY_SERVICE_PINCODES');
putenv('DELIVERY_SERVICE_PIN_PREFIXES');

fwrite(STDOUT, "Delivery PIN code serviceability checks passed.\n");
