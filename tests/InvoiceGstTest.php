<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/gst-tax-config.php';

function assertInvoiceGstSame($expected, $actual, string $message): void
{
    if ($expected != $actual) {
        throw new RuntimeException($message);
    }
}

$intraState = gst_invoice_tax_breakdown(180.0, 'Uttarakhand', 'Uttarakhand');
assertInvoiceGstSame(90.0, $intraState['cgst'], 'Intra-state tax should split into CGST.');
assertInvoiceGstSame(90.0, $intraState['sgst'], 'Intra-state tax should split into SGST.');
assertInvoiceGstSame(0.0, $intraState['igst'], 'Intra-state tax should not use IGST.');

$interState = gst_invoice_tax_breakdown(180.0, 'Uttarakhand', 'Delhi');
assertInvoiceGstSame(0.0, $interState['cgst'], 'Inter-state tax should not use CGST.');
assertInvoiceGstSame(0.0, $interState['sgst'], 'Inter-state tax should not use SGST.');
assertInvoiceGstSame(180.0, $interState['igst'], 'Inter-state tax should use IGST.');

$rules = gst_tax_rules_from_json('{"1001":5,"1000":18,"999999":0}');
$ruleRate = null;
foreach ($rules as $rule) {
    if (($rule['prefix'] ?? '') === '1001') {
        $ruleRate = $rule['rate'];
    }
}
assertInvoiceGstSame(5.0, $ruleRate, 'Exact HSN tax rates should parse.');
assertInvoiceGstSame(5.0, gst_tax_rate_for_hsn('100123', $rules), 'HSN prefixes should match tax rates.');
assertInvoiceGstSame(18.0, gst_tax_rate_for_hsn('100000', $rules), 'The more general HSN prefix should match.');
assertInvoiceGstSame(0.0, gst_tax_rate_for_hsn('999999', $rules), 'An explicitly zero HSN rate should remain zero.');

$cartItems = [
    ['price' => 100.0, 'qty' => 2, 'hsn_code' => '1001'],
    ['price' => 50.0, 'qty' => 1, 'hsn_code' => '999999'],
];
$cartTax = gst_cart_tax_amount($cartItems, 50.0, $rules);
assertInvoiceGstSame(8.0, $cartTax, 'Cart tax should apply HSN rates after proportional coupon allocation.');

try {
    gst_tax_rules_from_json('{bad');
    throw new RuntimeException('Invalid GST JSON was accepted.');
} catch (InvalidArgumentException) {
}

$checkout = file_get_contents(__DIR__ . '/../app/pages/checkout.php');
if (!is_string($checkout)
    || !str_contains($checkout, 'gst_cart_tax_amount($cartItems, $discountAmount)')
    || !str_contains($checkout, 'tax_amount')
    || !str_contains($checkout, 'GST')) {
    throw new RuntimeException('Checkout must calculate, display, and store configured GST tax.');
}

fwrite(STDOUT, "GST invoice tax breakdown checks passed.\n");
