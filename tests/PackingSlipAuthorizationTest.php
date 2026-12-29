<?php
declare(strict_types=1);

$packingSlipPage = file_get_contents(__DIR__ . '/../app/pages/packing-slip.php');
$sellerDashboard = file_get_contents(__DIR__ . '/../app/pages/seller-dashboard.php');
$index = file_get_contents(__DIR__ . '/../index.php');
if (!is_string($packingSlipPage) || !is_string($sellerDashboard) || !is_string($index)) {
    throw new RuntimeException('Packing slip source could not be read.');
}

foreach ([
    [$packingSlipPage, "require_role(['seller'], 'seller-login')"],
    [$packingSlipPage, 'current_vendor_id($pdo)'],
    [$packingSlipPage, 'WHERE o.id=? AND s.vendor_id=?'],
    [$packingSlipPage, 'WHERE oi.order_id=? AND oi.vendor_id=?'],
    [$packingSlipPage, "s.status NOT IN ('cancelled','returned','refunded')"],
    [$packingSlipPage, 'not a carrier-issued shipping label'],
    [$sellerDashboard, 'app_url(\'packing-slip\', [\'order_id\' => (int)$order[\'order_id\']])'],
    [$index, "'invoice', 'packing-slip'"],
    [$index, "'content-manager', 'invoice', 'packing-slip'"],
] as [$source, $required]) {
    if (!str_contains($source, $required)) {
        throw new RuntimeException('Seller packing slip safeguard is missing: ' . $required);
    }
}
if (str_contains($packingSlipPage, 'oi.price') || str_contains($packingSlipPage, 'payment_reference')) {
    throw new RuntimeException('Packing slips must not expose payment references or item prices.');
}

fwrite(STDOUT, "Seller packing slip authorization checks passed.\n");
