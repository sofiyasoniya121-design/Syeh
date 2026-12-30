<?php
declare(strict_types=1);

$migration = file_get_contents(__DIR__ . '/../bug-fix/migrations/037-return-pickup-workflow.sql');
if (!is_string($migration)
    || !str_contains($migration, 'pickup_status')
    || !str_contains($migration, 'pickup_scheduled_at')
    || !str_contains($migration, 'pickup_tracking_id')
    || !str_contains($migration, 'pickup_note')) {
    throw new RuntimeException('The return-pickup migration must define status, schedule, tracking, and note fields.');
}

$sellerSource = file_get_contents(__DIR__ . '/../app/pages/seller-dashboard.php');
if (!is_string($sellerSource)
    || !str_contains($sellerSource, 'update_return_pickup')
    || !str_contains($sellerSource, 'pickup_tracking_id')
    || !str_contains($sellerSource, 'picked_up')
    || !str_contains($sellerSource, 'received')) {
    throw new RuntimeException('Seller return pickup controls must update and display all pickup states.');
}

fwrite(STDOUT, "Return pickup workflow checks passed.\n");
