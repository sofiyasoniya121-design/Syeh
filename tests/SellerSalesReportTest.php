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

class SellerReplenishmentTestStatement extends PDOStatement
{
    public function __construct(
        private SellerReplenishmentTestPDO $connection,
        private array $rows
    ) {}

    public function execute(?array $params = null): bool
    {
        $this->connection->executedParams = $params ?? [];
        return true;
    }

    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array
    {
        return $this->rows;
    }
}

class SellerReplenishmentTestPDO extends PDO
{
    public string $preparedSql = '';
    public array $executedParams = [];

    public function __construct(private array $rows) {}

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        $this->preparedSql = $query;
        return new SellerReplenishmentTestStatement($this, $this->rows);
    }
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
assertSellerReportSame(
    26,
    seller_replenishment_quantity(2, 60),
    'Replenishment should cover 14 days at the recent 30-day average, less current stock.'
);
assertSellerReportSame(
    8,
    seller_replenishment_quantity(20, 60),
    'Demand-based replenishment should recommend stock above the old fixed low-stock threshold when projected coverage is below 14 days.'
);
assertSellerReportSame(
    0,
    seller_replenishment_quantity(5, 0),
    'Products without recent sales should not receive a positive quantity recommendation.'
);
assertSellerReportInvalid(
    static fn() => seller_replenishment_quantity(-1, 0),
    'Negative stock should be rejected when calculating replenishment.'
);
$replenishmentPdo = new SellerReplenishmentTestPDO([[
    'id' => 12,
    'name' => 'Rice',
    'stock' => '2',
    'unit' => 'kg',
    'units_sold_last_30_days' => '60',
]]);
$replenishmentRows = seller_replenishment_suggestions($replenishmentPdo, 7);
assertSellerReportSame([7, 7], $replenishmentPdo->executedParams, 'Replenishment queries must be scoped to the current seller.');
assertSellerReportSame(26, $replenishmentRows[0]['suggested_restock_quantity'], 'Replenishment rows should include the calculated restock amount.');
foreach ([
    "o.payment_status='paid'",
    "s.status='delivered'",
    "p.status='approved'",
    'p.stock<CEIL((sales.units_sold / 30) * 14)',
] as $requiredReplenishmentFilter) {
    if (!str_contains($replenishmentPdo->preparedSql, $requiredReplenishmentFilter)) {
        throw new RuntimeException('Replenishment suggestions must exclude unqualified sales and products.');
    }
}
assertSellerReportInvalid(
    static fn() => seller_replenishment_suggestions($replenishmentPdo, 0),
    'Replenishment queries must reject invalid seller IDs.'
);

$rankingPdo = new SellerReplenishmentTestPDO([[
    'id' => 12,
    'name' => 'Rice',
    'stock' => '2',
    'unit' => 'kg',
    'units_sold_last_90_days' => '24',
    'delivered_sales_last_90_days' => '1200.00',
]]);
$rankingRows = seller_sku_assortment_ranking($rankingPdo, 7);
assertSellerReportSame([7, 7], $rankingPdo->executedParams, 'Assortment ranking queries must be scoped to the current seller.');
assertSellerReportSame('24', $rankingRows[0]['units_sold_last_90_days'], 'Assortment ranking rows should include delivered units.');
assertSellerReportSame('1200.00', $rankingRows[0]['delivered_sales_last_90_days'], 'Assortment ranking rows should include delivered sales.');
foreach ([
    "o.payment_status='paid'",
    "s.status='delivered'",
    "p.status='approved'",
    'p.deleted_at IS NULL',
    'INTERVAL 90 DAY',
    'ORDER BY units_sold_last_90_days DESC,delivered_sales_last_90_days DESC,p.name ASC',
    'LIMIT 10',
] as $requiredRankingFilter) {
    if (!str_contains($rankingPdo->preparedSql, $requiredRankingFilter)) {
        throw new RuntimeException('Assortment ranking must use recent qualified sales and stable ranking order.');
    }
}
assertSellerReportInvalid(
    static fn() => seller_sku_assortment_ranking($rankingPdo, 0),
    'Assortment ranking queries must reject invalid seller IDs.'
);

fwrite(STDOUT, "Seller sales report checks passed.\n");
