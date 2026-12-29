<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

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

fwrite(STDOUT, "Product compliance field checks passed.\n");
