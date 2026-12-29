<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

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

fwrite(STDOUT, "GST invoice tax breakdown checks passed.\n");
