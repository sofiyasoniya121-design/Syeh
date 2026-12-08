<?php
declare(strict_types=1);

require_once __DIR__ . '/PhonePeGateway.php';
require_once __DIR__ . '/CashfreeGateway.php';

final class GatewayFactory
{
    public static function make(string $provider): ?PaymentGateway
    {
        return match (strtolower($provider)) {
            'phonepe' => new PhonePeGateway(),
            'cashfree' => new CashfreeGateway(),
            default => null,
        };
    }
}
