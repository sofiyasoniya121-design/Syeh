<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

function assertPincodeSame(bool $expected, bool $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

putenv('DELIVERY_SERVICE_PINCODES');
putenv('DELIVERY_SERVICE_PIN_PREFIXES');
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
