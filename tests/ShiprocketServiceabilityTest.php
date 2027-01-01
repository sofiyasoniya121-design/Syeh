<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/shipping/ShiprocketServiceability.php';

$requests = [];
$transport = static function (string $method, string $path, ?string $token, ?array $body) use (&$requests): array {
    $requests[] = [$method, $path, $token, $body];
    if ($path === '/auth/login') {
        return ['token' => 'test-token'];
    }
    return [
        'data' => [
            'available_courier_companies' => [
                [
                    'courier_company_id' => 12,
                    'courier_name' => 'Sample Courier',
                    'rate' => '75.50',
                    'freight_charge' => '70',
                    'cod_charges' => '5.50',
                    'etd' => '2 days',
                ],
                ['courier_company_id' => 0, 'courier_name' => 'Invalid'],
                ['courier_company_id' => 14, 'courier_name' => 'Unrated', 'rate' => 'N/A'],
            ],
        ],
    ];
};

$service = new ShiprocketServiceability('api@example.test', 'test-password', Closure::fromCallable($transport));
$quotes = $service->quote('247667', '110001', 1.25, true);
if (count($requests) !== 2
    || $requests[0][0] !== 'POST'
    || $requests[0][1] !== '/auth/login'
    || ($requests[0][3]['email'] ?? '') !== 'api@example.test'
    || $requests[1][0] !== 'GET'
    || $requests[1][2] !== 'test-token'
    || !str_contains($requests[1][1], 'pickup_postcode=247667')
    || !str_contains($requests[1][1], 'delivery_postcode=110001')
    || !str_contains($requests[1][1], 'weight=1.250')
    || !str_contains($requests[1][1], 'cod=1')
    || count($quotes) !== 2
    || $quotes[0]['rate'] !== 75.5
    || $quotes[1]['rate'] !== null) {
    throw new RuntimeException('Shiprocket quotes must authenticate, request read-only serviceability, and sanitize courier rates.');
}
$sellerDashboard = file_get_contents(__DIR__ . '/../app/pages/seller-dashboard.php');
if (!is_string($sellerDashboard)
    || !str_contains($sellerDashboard, "WHERE s.id=? AND s.vendor_id=? AND s.status='order_placed'")
    || !str_contains($sellerDashboard, 'Compare courier rates (quote only)')
    || !str_contains($sellerDashboard, 'Get no-charge courier quote')) {
    throw new RuntimeException('Seller quotes must be limited to their unshipped shipments and clearly marked as quote-only.');
}

foreach ([
    ['', '110001', 1.0, false],
    ['247667', '12345', 1.0, false],
    ['247667', '110001', 0.0, false],
    ['247667', '110001', INF, false],
] as [$pickup, $delivery, $weight, $cod]) {
    try {
        $service->quote($pickup, $delivery, $weight, $cod);
        throw new RuntimeException('Invalid quote input was accepted.');
    } catch (InvalidArgumentException) {
    }
}

$unconfigured = new ShiprocketServiceability('', '');
try {
    $unconfigured->quote('247667', '110001', 1.0, false);
    throw new RuntimeException('An unconfigured Shiprocket client was accepted.');
} catch (RuntimeException $e) {
    if ($e->getMessage() !== 'Shiprocket quote service is not configured.') {
        throw $e;
    }
}

fwrite(STDOUT, "Shiprocket serviceability checks passed.\n");
