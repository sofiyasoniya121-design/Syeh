<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/product-images.php';

function assertTrue(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$first = product_image_details([
    'name' => 'Fortune Chakki Fresh Whole Wheat Atta 5 kg',
    'category' => 'Atta & Flour',
    'sku' => 'AE-GRC-1002',
    'image_url' => null,
]);
$second = product_image_details([
    'name' => 'Pillsbury Chakki Fresh Atta 5 kg',
    'category' => 'Atta & Flour',
    'sku' => 'AE-GRC-1003',
    'image_url' => null,
]);

assertTrue(str_starts_with($first['url'], '/product-image.php?'), 'Missing product fallback illustration.');
assertTrue(str_starts_with($second['url'], '/product-image.php?'), 'Missing second product fallback illustration.');
assertTrue($first['url'] !== $second['url'], 'Different products must not share the same fallback illustration URL.');

echo "Product image uniqueness checks passed.\n";
