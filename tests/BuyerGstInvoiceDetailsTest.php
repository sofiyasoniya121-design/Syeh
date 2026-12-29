<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/buyer-gst-details.php';

function assertBuyerGstValue($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

$emptyDetails = normalize_buyer_gst_invoice_details([]);
assertBuyerGstValue(null, $emptyDetails['buyer_gstin'], 'Business invoice details must remain optional.');

$businessDetails = normalize_buyer_gst_invoice_details([
    'buyer_gstin' => '05pczps9357a1zl',
    'buyer_business_name' => 'Example Foods',
    'buyer_business_address' => "12 Market Road\nDehradun",
]);
assertBuyerGstValue('05PCZPS9357A1ZL', $businessDetails['buyer_gstin'], 'GSTIN values should be normalized to uppercase.');
assertBuyerGstValue('Example Foods', $businessDetails['buyer_business_name'], 'Business names should be retained.');

foreach ([
    ['buyer_gstin' => 'not-a-gstin', 'buyer_business_name' => 'Example Foods', 'buyer_business_address' => '12 Market Road'],
    ['buyer_gstin' => '05PCZPS9357A1ZL', 'buyer_business_name' => '', 'buyer_business_address' => '12 Market Road'],
    ['buyer_gstin' => '05PCZPS9357A1ZL', 'buyer_business_name' => 'Example Foods', 'buyer_business_address' => ''],
    ['buyer_gstin' => '', 'buyer_business_name' => 'Example Foods', 'buyer_business_address' => '12 Market Road'],
    ['buyer_gstin' => ['invalid'], 'buyer_business_name' => 'Example Foods', 'buyer_business_address' => '12 Market Road'],
] as $invalidInput) {
    $rejected = false;
    try {
        normalize_buyer_gst_invoice_details($invalidInput);
    } catch (InvalidArgumentException) {
        $rejected = true;
    }
    assertBuyerGstValue(true, $rejected, 'Invalid or incomplete buyer GST invoice details must be rejected.');
}

$missingBuyerColumn = new PDOException('Unknown column buyer_gstin in field list');
$missingBuyerColumn->errorInfo = ['42S22', 1054, 'Unknown column'];
assertBuyerGstValue(true, buyer_gst_invoice_columns_missing($missingBuyerColumn), 'A missing GST migration column should be detected for a clear checkout error.');
$unrelatedMissingColumn = new PDOException('Unknown column unrelated_field in field list');
$unrelatedMissingColumn->errorInfo = ['42S22', 1054, 'Unknown column'];
assertBuyerGstValue(false, buyer_gst_invoice_columns_missing($unrelatedMissingColumn), 'Unrelated database errors must not be hidden as a GST migration issue.');

$migration = file_get_contents(__DIR__ . '/../bug-fix/migrations/035-buyer-gst-invoice-details.sql');
$checkoutPage = file_get_contents(__DIR__ . '/../app/pages/checkout.php');
$invoicePage = file_get_contents(__DIR__ . '/../app/pages/invoice.php');
$orderInsertMatches = [];
preg_match_all('/INSERT INTO orders \(([^)]+)\) VALUES \(([^)]+)\)/', (string)$checkoutPage, $orderInsertMatches, PREG_SET_ORDER);
$orderInsertPlaceholdersMatch = count($orderInsertMatches) === 2;
foreach ($orderInsertMatches as $orderInsertMatch) {
    if (substr_count($orderInsertMatch[1], ',') + 1 !== substr_count($orderInsertMatch[2], '?')) {
        $orderInsertPlaceholdersMatch = false;
    }
}
if (!is_string($migration)
    || !str_contains($migration, 'buyer_gstin')
    || !str_contains($migration, 'buyer_business_name')
    || !str_contains($migration, 'buyer_business_address')
    || !is_string($checkoutPage)
    || substr_count($checkoutPage, 'buyer_business_address,pincode') !== 2
    || !$orderInsertPlaceholdersMatch
    || !str_contains($checkoutPage, 'not verified against a government registry')
    || !is_string($invoicePage)
    || !str_contains($invoicePage, 'Business invoice details')
    || !str_contains($invoicePage, 'Buyer GSTIN:')) {
    throw new RuntimeException('Buyer GST details must be optional at checkout and available on customer and seller invoices.');
}

fwrite(STDOUT, "Buyer GST invoice detail checks passed.\n");
