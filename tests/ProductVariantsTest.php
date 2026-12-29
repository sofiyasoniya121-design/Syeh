<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

function assertVariantValue($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

$noVariant = normalize_product_variant_fields([]);
assertVariantValue(null, $noVariant['variant_group_key'], 'Listings without variants must remain ungrouped.');
assertVariantValue(null, $noVariant['variant_label'], 'Listings without variants must have no label.');

$variant = normalize_product_variant_fields([
    'variant_group_key' => ' Basmati-Rice ',
    'variant_label' => '1 kg pack',
]);
assertVariantValue('basmati-rice', $variant['variant_group_key'], 'Variant group keys should normalize consistently.');
assertVariantValue('1 kg pack', $variant['variant_label'], 'Variant labels should be preserved.');

foreach ([
    ['variant_group_key' => 'basmati-rice'],
    ['variant_label' => '1 kg pack'],
    ['variant_group_key' => 'bad key', 'variant_label' => '1 kg pack'],
    ['variant_group_key' => 'basmati-rice', 'variant_label' => str_repeat('x', 81)],
    ['variant_group_key' => ['basmati-rice'], 'variant_label' => '1 kg pack'],
] as $invalidInput) {
    $rejected = false;
    try {
        normalize_product_variant_fields($invalidInput);
    } catch (InvalidArgumentException) {
        $rejected = true;
    }
    assertVariantValue(true, $rejected, 'Incomplete or invalid variant details must be rejected.');
}

$migration = file_get_contents(__DIR__ . '/../bug-fix/migrations/033-product-variants.sql');
$productPage = file_get_contents(__DIR__ . '/../app/pages/product.php');
if (!is_string($migration)
    || !str_contains($migration, 'variant_group_key')
    || !str_contains($migration, 'variant_label')
    || !str_contains($migration, 'uq_product_vendor_variant_label')
    || !is_string($productPage)
    || !str_contains($productPage, "p.vendor_id=? AND p.variant_group_key=?")
    || !str_contains($productPage, "p.status='approved' AND p.deleted_at IS NULL AND v.status='approved'")) {
    throw new RuntimeException('Product variants must be indexed and limited to approved listings from the same seller.');
}

fwrite(STDOUT, "Product variant checks passed.\n");
