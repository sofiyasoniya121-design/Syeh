<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/seller-sales-report.php';

class SellerSlowSkuTestStatement extends PDOStatement
{
    public function __construct(private SellerSlowSkuTestPDO $connection) {}

    public function execute(?array $params = null): bool
    {
        $this->connection->params = $params ?? [];
        return true;
    }

    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array
    {
        return [[
            'id' => 7,
            'name' => 'Slow mover',
            'stock' => 12,
            'unit' => '1 kg',
            'price' => '80.00',
            'units_sold_last_30_days' => 32,
        ]];
    }
}

class SellerSlowSkuTestPDO extends PDO
{
    public array $params = [];
    public string $query = '';

    public function __construct() {}

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        $this->query = $query;
        return new SellerSlowSkuTestStatement($this);
    }
}

$pdo = new SellerSlowSkuTestPDO();
$suggestions = seller_slow_sku_suggestions($pdo, 9);
if (!str_contains($pdo->query, "s.status='delivered'")
    || !str_contains($pdo->query, "o.payment_status='paid'")
    || !str_contains($pdo->query, 'INTERVAL 30 DAY')
    || !str_contains($pdo->query, 'p.created_at<DATE_SUB(CURRENT_DATE, INTERVAL 30 DAY)')
    || !str_contains($pdo->query, 'COALESCE(sales.units_sold,0) < ?')
    || !str_contains($pdo->query, "WHERE p.vendor_id=? AND p.status='approved' AND p.stock>0")
    || !str_contains($pdo->query, 'ORDER BY COALESCE(sales.units_sold,0) ASC,p.stock DESC,p.name ASC')
    || !str_contains($pdo->query, 'LIMIT 20')
    || $pdo->params !== [9, 9, 65]
    || count($suggestions) !== 1
    || $suggestions[0]['average_units_per_week_last_30_days'] !== 7.5) {
    throw new RuntimeException('Slow-stock suggestions must identify approved, stocked SKUs below the conservative sales threshold.');
}

$invalidVendorRejected = false;
try {
    seller_slow_sku_suggestions($pdo, 0);
} catch (InvalidArgumentException) {
    $invalidVendorRejected = true;
}
if (!$invalidVendorRejected) {
    throw new RuntimeException('Slow-stock suggestions require a valid seller account.');
}

$dashboardSource = file_get_contents(__DIR__ . '/../app/pages/seller-dashboard.php');
if (!is_string($dashboardSource)
    || !str_contains($dashboardSource, 'id="seller-product-<?= (int)$product[\'id\'] ?>"')
    || !str_contains($dashboardSource, 'isset($sellerVisibleProductIds[(int)$suggestion[\'id\']])')
    || !str_contains($dashboardSource, 'nothing is removed automatically')) {
    throw new RuntimeException('Slow-SKU review links should target only product rows visible on the seller page.');
}

fwrite(STDOUT, "Seller slow-SKU review checks passed.\n");
