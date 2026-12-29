<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/inventory-cycle-counts.php';

function assertCycleCountValue($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

$count = normalize_inventory_cycle_count([
    'product_id' => '42',
    'counted_stock' => '0',
    'reason' => 'Physical shelf count',
]);
assertCycleCountValue(42, $count['product_id'], 'Cycle counts must normalize the product ID.');
assertCycleCountValue(0, $count['counted_stock'], 'A zero physical count must be valid.');
assertCycleCountValue('Physical shelf count', $count['reason'], 'Cycle count reasons must be preserved.');

foreach ([
    ['product_id' => '0', 'counted_stock' => '2', 'reason' => 'Count'],
    ['product_id' => '42', 'counted_stock' => '-1', 'reason' => 'Count'],
    ['product_id' => '42', 'counted_stock' => '4294967296', 'reason' => 'Count'],
    ['product_id' => '42', 'counted_stock' => '2.5', 'reason' => 'Count'],
    ['product_id' => '42', 'counted_stock' => '2', 'reason' => ''],
    ['product_id' => '42', 'counted_stock' => '2', 'reason' => ['invalid']],
] as $invalidInput) {
    $rejected = false;
    try {
        normalize_inventory_cycle_count($invalidInput);
    } catch (InvalidArgumentException) {
        $rejected = true;
    }
    assertCycleCountValue(true, $rejected, 'Invalid physical counts and missing reasons must be rejected.');
}

$migration = file_get_contents(__DIR__ . '/../bug-fix/migrations/034-inventory-cycle-counts.sql');
$sellerPage = file_get_contents(__DIR__ . '/../app/pages/seller-dashboard.php');
if (!is_string($migration)
    || !str_contains($migration, 'previous_stock')
    || !str_contains($migration, 'counted_stock')
    || !str_contains($migration, 'reason VARCHAR(500)')
    || !str_contains($migration, 'idx_inventory_cycle_product_history')
    || !is_string($sellerPage)
    || !str_contains($sellerPage, "WHERE id=? AND vendor_id=? AND status<>'deleted' FOR UPDATE")
    || !str_contains($sellerPage, 'INSERT INTO inventory_cycle_counts')
    || !str_contains($sellerPage, 'cycle_count_stock')) {
    throw new RuntimeException('Seller cycle counts must lock owned products and save an auditable stock history.');
}

fwrite(STDOUT, "Inventory cycle count checks passed.\n");
