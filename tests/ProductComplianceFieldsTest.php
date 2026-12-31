<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/product-images.php';

function assertProductComplianceSame($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

$fields = normalize_product_compliance_fields([
    'hsn_code' => ' 1001 ',
    'barcode_number' => ' 8901234567890 ',
    'manufacturing_date' => '2026-01-10',
    'expiry_date' => '2027-01-10',
    'batch_number' => 'BATCH-001',
    'country_of_origin' => 'India',
]);
assertProductComplianceSame('1001', $fields['hsn_code'], 'HSN code should be normalized.');
assertProductComplianceSame('8901234567890', $fields['barcode_number'], 'Barcode should normalize to digits.');
assertProductComplianceSame('2026-01-10', $fields['manufacturing_date'], 'Manufacturing date should remain ISO-formatted.');
assertProductComplianceSame('2027-01-10', $fields['expiry_date'], 'Expiry date should remain ISO-formatted.');
assertProductComplianceSame('BATCH-001', $fields['batch_number'], 'Batch number should be preserved.');
assertProductComplianceSame('India', $fields['country_of_origin'], 'Country of origin should be preserved.');

$invalidCaptured = false;
try {
    normalize_product_compliance_fields([
        'hsn_code' => '123',
        'manufacturing_date' => '2026-12-31',
        'expiry_date' => '2026-12-30',
    ]);
} catch (InvalidArgumentException) {
    $invalidCaptured = true;
}
assertProductComplianceSame(true, $invalidCaptured, 'Invalid HSN, date ordering, or date format should be rejected.');

$invalidBarcodeCaptured = false;
try {
    normalize_product_compliance_fields(['barcode_number' => '123']);
} catch (InvalidArgumentException) {
    $invalidBarcodeCaptured = true;
}
assertProductComplianceSame(true, $invalidBarcodeCaptured, 'Short barcodes should be rejected.');

$today = new DateTimeImmutable('2026-12-29');
assertProductComplianceSame('expired', product_shelf_life_status('2026-12-28', $today)['status'], 'Past expiry dates should be expired.');
assertProductComplianceSame('expiring', product_shelf_life_status('2027-01-10', $today)['status'], 'Dates inside 30 days should be expiring.');
assertProductComplianceSame('ok', product_shelf_life_status('2027-03-01', $today)['status'], 'Dates outside 30 days should be healthy.');
assertProductComplianceSame('unknown', product_shelf_life_status(null, $today)['status'], 'Missing expiry date should remain unknown.');

$galleryJson = normalize_product_image_gallery(
    "https://example.com/one.jpg\nhttps://example.com/two.jpg\nhttps://example.com/one.jpg",
    'https://example.com/primary.jpg'
);
assertProductComplianceSame(
    ['https://example.com/primary.jpg', 'https://example.com/one.jpg', 'https://example.com/two.jpg'],
    product_gallery_urls(['image_url' => 'https://example.com/primary.jpg', 'image_gallery_json' => $galleryJson]),
    'Product galleries should be primary-first and deduplicated.'
);

assertProductComplianceSame(
    true,
    product_is_expired('2026-12-28', new DateTimeImmutable('2026-12-29')),
    'Products past their expiry date must be unavailable for sale.'
);
assertProductComplianceSame(
    false,
    product_is_expired('2026-12-29', new DateTimeImmutable('2026-12-29')),
    'A product expiring today remains valid through its expiry date.'
);

assertProductComplianceSame('Acme Foods', normalize_product_brand('  Acme Foods  '), 'Product brands should be trimmed.');
assertProductComplianceSame(null, normalize_product_brand('  '), 'Blank product brands should remain unset.');
foreach ([[], str_repeat('x', 101), "Brand\x01Name"] as $invalidBrand) {
    $rejected = false;
    try {
        normalize_product_brand($invalidBrand);
    } catch (InvalidArgumentException) {
        $rejected = true;
    }
    assertProductComplianceSame(true, $rejected, 'Invalid product brands should be rejected.');
}

$sellerDashboard = file_get_contents(__DIR__ . '/../app/pages/seller-dashboard.php');
if (!is_string($sellerDashboard)
    || !str_contains($sellerDashboard, 'name,brand,category,description')
    || !str_contains($sellerDashboard, 'barcode_number=?,brand=?,category=?')
    || !str_contains($sellerDashboard, 'name="brand"')
    || !str_contains($sellerDashboard, 'data-brand=')) {
    throw new RuntimeException('Seller product create/edit and master catalog selection must preserve product brands.');
}

fwrite(STDOUT, "Product compliance field checks passed.\n");
