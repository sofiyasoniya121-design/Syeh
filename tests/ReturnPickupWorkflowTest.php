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

$payoutMigration = file_get_contents(__DIR__ . '/../bug-fix/migrations/038-seller-payout-schedule.sql');
if (!is_string($payoutMigration)
    || !str_contains($payoutMigration, 'payout_schedule_enabled')
    || !str_contains($payoutMigration, 'payout_schedule_minimum')
    || !str_contains($payoutMigration, 'payout_schedule_day')) {
    throw new RuntimeException('The payout schedule migration must define enablement, minimum amount, and preferred day.');
}
if (!str_contains($sellerSource, 'update_payout_schedule')
    || !str_contains($sellerSource, 'payout_schedule_minimum')
    || !str_contains($sellerSource, 'payout_schedule_day')) {
    throw new RuntimeException('Seller payout schedule controls must save all schedule preferences.');
}

fwrite(STDOUT, "Return pickup workflow checks passed.\n");
