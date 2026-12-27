<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/seller-settlement-statement.php';

function assertSettlementSame($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

$platformCoupon = seller_settlement_amounts([
    'gross_subtotal' => 100,
    'order_subtotal' => 200,
    'discount_amount' => 10,
    'coupon_vendor_id' => null,
], 10, 7);
assertSettlementSame(5.0, $platformCoupon['coupon_discount'], 'Platform coupons should be allocated in proportion to seller sales.');
assertSettlementSame(9.5, $platformCoupon['commission'], 'Commission should be calculated after allocating the platform coupon.');
assertSettlementSame(85.5, $platformCoupon['net_earned'], 'Net earnings should subtract the allocated discount and commission.');

$sellerCoupon = seller_settlement_amounts([
    'gross_subtotal' => 100,
    'order_subtotal' => 200,
    'discount_amount' => 10,
    'coupon_vendor_id' => 7,
], 10, 7);
assertSettlementSame(10.0, $sellerCoupon['coupon_discount'], 'Seller coupons should be allocated to the owning seller.');

$otherSellerCoupon = seller_settlement_amounts([
    'gross_subtotal' => 100,
    'order_subtotal' => 200,
    'discount_amount' => 10,
    'coupon_vendor_id' => 8,
], 10, 7);
assertSettlementSame(0.0, $otherSellerCoupon['coupon_discount'], 'Another seller’s coupon should not reduce this seller’s earnings.');

$statementHeader = seller_settlement_statement_csv_header();
assertSettlementSame(12, count($statementHeader), 'The statement should expose earning and payout activity columns.');
$csvRow = seller_settlement_statement_csv_row([
    'activity' => 'Payout request',
    'date' => '2026-12-26 12:00:00',
    'reference' => '=2+2',
    'item_count' => 0,
    'gross_subtotal' => 0,
    'coupon_discount' => 0,
    'commission_percent' => 10,
    'commission' => 0,
    'net_earned' => 0,
    'payout_amount' => 125.5,
    'status' => 'paid',
    'provider_reference' => '+cmd',
]);
assertSettlementSame("'=2+2", $csvRow[2], 'Formula-like payout references must be neutralized.');
assertSettlementSame("'+cmd", $csvRow[11], 'Formula-like provider references must be neutralized.');
assertSettlementSame('125.50', $csvRow[9], 'Payout amounts should be formatted to two decimal places.');

fwrite(STDOUT, "Seller settlement statement checks passed.\n");
