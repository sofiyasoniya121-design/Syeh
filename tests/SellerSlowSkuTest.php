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
        return [['id' => 7, 'name' => 'Slow mover', 'stock' => 12, 'unit' => '1 kg', 'price' => '80.00']];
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
if ($pdo->params !== [9, 9]
    || !str_contains($pdo->query, "s.status='delivered'")
    || !str_contains($pdo->query, "o.payment_status='paid'")
    || !str_contains($pdo->query, 'INTERVAL 90 DAY')
    || !str_contains($pdo->query, 'p.stock>0')
    || !str_contains($pdo->query, 'LIMIT 20')
    || count($suggestions) !== 1) {
    throw new RuntimeException('Slow-stock suggestions must be limited to approved, stocked SKUs without recent delivered sales.');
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

fwrite(STDOUT, "Seller slow-SKU review checks passed.\n");
