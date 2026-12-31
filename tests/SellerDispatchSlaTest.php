<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$now = 1767000000;
if (seller_dispatch_sla_state('order_placed', date('Y-m-d H:i:s', $now - 3600), $now) !== 'due') {
    throw new RuntimeException('An order within the 24-hour handling target should remain due.');
}
if (seller_dispatch_sla_state('order_placed', date('Y-m-d H:i:s', $now - 86401), $now) !== 'overdue') {
    throw new RuntimeException('An undispatched order past 24 hours should be marked overdue.');
}
if (seller_dispatch_sla_state('dispatched', date('Y-m-d H:i:s', $now - 86401), $now) !== 'not_pending') {
    throw new RuntimeException('Dispatched shipments should not retain an open dispatch timer.');
}
if (seller_dispatch_sla_state('order_placed', null, $now) !== 'unknown') {
    throw new RuntimeException('Missing order timestamps should not be treated as an SLA success.');
}
if (seller_dispatch_sla_score(10, 2) !== 80.0
    || seller_dispatch_sla_score(0, 0) !== null
    || seller_dispatch_sla_score(10, 12) !== 0.0) {
    throw new RuntimeException('Dispatch scoring should report late rates and safely handle empty or invalid counts.');
}

$sellerDashboard = file_get_contents(__DIR__ . '/../app/pages/seller-dashboard.php');
if (!is_string($sellerDashboard) || !str_contains($sellerDashboard, 'seller_dispatch_sla_state(')) {
    throw new RuntimeException('The seller order list must expose the dispatch target status.');
}

fwrite(STDOUT, "Seller dispatch SLA checks passed.\n");
