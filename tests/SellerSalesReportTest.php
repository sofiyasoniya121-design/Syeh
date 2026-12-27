<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/seller-sales-report.php';

function assertSellerReportSame($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

function assertSellerReportInvalid(callable $callback, string $message): void
{
    try {
        $callback();
    } catch (InvalidArgumentException) {
        return;
    }
    throw new RuntimeException($message);
}

$today = new DateTimeImmutable('2026-12-26');
assertSellerReportSame(
    ['from' => '2026-11-27', 'to' => '2026-12-26'],
    seller_sales_report_date_range(null, null, $today),
    'The default report range should cover the last 30 days.'
);
assertSellerReportSame(
    ['from' => '2026-12-01', 'to' => '2026-12-26'],
    seller_sales_report_date_range('2026-12-01', '2026-12-26', $today),
    'A valid explicit range should be preserved.'
);
assertSellerReportSame(
    ['from' => '2025-12-26', 'to' => '2026-12-26'],
    seller_sales_report_date_range('2025-12-26', '2026-12-26', $today),
    'A full 366-day range should be allowed.'
);

assertSellerReportInvalid(
    static fn() => seller_sales_report_date_range('2026-02-30', '2026-03-01', $today),
    'Impossible calendar dates must be rejected.'
);
assertSellerReportInvalid(
    static fn() => seller_sales_report_date_range('2026-12-02', '2026-12-01', $today),
    'Reversed date ranges must be rejected.'
);
assertSellerReportInvalid(
    static fn() => seller_sales_report_date_range('2025-12-25', '2026-12-26', $today),
    'Ranges longer than 366 days must be rejected.'
);
assertSellerReportInvalid(
    static fn() => seller_sales_report_date_range('2026-12-01', '2026-12-27', $today),
    'Future end dates must be rejected.'
);

assertSellerReportSame(
    ['Order number', 'Order date', 'Line items', 'Your subtotal (INR)', 'Payment status', 'Order status'],
    seller_sales_report_csv_header(),
    'The seller report should expose only seller-specific order summary columns.'
);
assertSellerReportSame(
    ["'=2+2", '2026-12-26 12:00:00', 2, '125.50', 'paid', 'delivered'],
    seller_sales_report_csv_row([
        'order_number' => '=2+2',
        'created_at' => '2026-12-26 12:00:00',
        'item_count' => 2,
        'vendor_subtotal' => '125.5',
        'payment_status' => 'paid',
        'order_status' => 'delivered',
    ]),
    'Formula-like order identifiers must be neutralized before CSV export.'
);
assertSellerReportSame(
    ['orders' => 3, 'units' => 7, 'delivered_paid_sales' => 125.75],
    seller_analytics_totals([
        ['order_count' => '2', 'units_ordered' => '5', 'delivered_paid_sales' => '100.50'],
        ['order_count' => '1', 'units_ordered' => '2', 'delivered_paid_sales' => '25.25'],
    ]),
    'Seller analytics totals should aggregate only the supplied seller-scoped daily rows.'
);
assertSellerReportSame(
    ['orders' => 0, 'units' => 0, 'delivered_paid_sales' => 0.0],
    seller_analytics_totals([]),
    'Seller analytics should render zero totals when there are no orders.'
);

fwrite(STDOUT, "Seller sales report checks passed.\n");
