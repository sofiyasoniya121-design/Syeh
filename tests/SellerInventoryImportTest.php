<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/seller-inventory-import.php';

function assertSellerInventoryImportSame($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

class SellerInventoryImportTestStatement extends PDOStatement
{
    private array $params = [];

    public function __construct(
        private SellerInventoryImportTestPDO $connection,
        private string $sql
    ) {}

    public function execute(?array $params = null): bool
    {
        $this->params = $params ?? [];
        $this->connection->executions[] = [$this->sql, $this->params];
        return true;
    }

    public function fetchColumn(int $column = 0): mixed
    {
        return $this->connection->vendorApproved ? 1 : false;
    }

    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed
    {
        if (!str_contains($this->sql, 'SELECT id,stock,status')
            || !str_contains($this->sql, 'FROM products')) {
            return false;
        }
        return $this->connection->productsBySku[(string)($this->params[1] ?? '')] ?? false;
    }
}

class SellerInventoryImportTestPDO extends PDO
{
    public array $executions = [];
    public array $productsBySku = [];
    public bool $vendorApproved = true;
    public bool $transaction = false;
    public bool $committed = false;
    public bool $rolledBack = false;

    public function __construct() {}

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        return new SellerInventoryImportTestStatement($this, $query);
    }

    public function beginTransaction(): bool
    {
        $this->transaction = true;
        return true;
    }

    public function commit(): bool
    {
        $this->committed = true;
        $this->transaction = false;
        return true;
    }

    public function rollBack(): bool
    {
        $this->rolledBack = true;
        $this->transaction = false;
        return true;
    }

    public function inTransaction(): bool
    {
        return $this->transaction;
    }
}

$pdo = new SellerInventoryImportTestPDO();
$pdo->productsBySku = [
    'RICE-1' => ['id' => 12, 'stock' => 4, 'status' => 'approved'],
    'DAL-1' => ['id' => 18, 'stock' => 9, 'status' => 'approved'],
];
$result = update_seller_inventory_from_xlsx($pdo, 7, 9, [
    ['row_number' => 2, 'sku' => 'RICE-1', 'stock' => 20],
    ['row_number' => 3, 'sku' => 'DAL-1', 'stock' => 0],
]);
assertSellerInventoryImportSame(['updated_count' => 2], $result, 'A valid upload should update every matched SKU.');
assertSellerInventoryImportSame(true, $pdo->committed, 'A valid inventory upload should commit once.');
assertSellerInventoryImportSame(false, $pdo->rolledBack, 'A valid inventory upload should not roll back.');
if (!str_contains($pdo->executions[1][0], 'WHERE vendor_id=? AND sku=? AND status<>\'deleted\'')
    || !str_contains($pdo->executions[1][0], 'FOR UPDATE')) {
    throw new RuntimeException('Inventory imports must lock seller-owned SKU matches.');
}
assertSellerInventoryImportSame(
    [20, 12, 7],
    $pdo->executions[2][1],
    'Inventory imports should update only the matched product stock.'
);
assertSellerInventoryImportSame(
    [7, 12, 9, 4, 20, 'Bulk Excel inventory update · row 2'],
    $pdo->executions[3][1],
    'Each imported stock change should write an auditable physical count.'
);

$missingSkuPdo = new SellerInventoryImportTestPDO();
$missingSkuPdo->productsBySku['RICE-1'] = ['id' => 12, 'stock' => 4, 'status' => 'approved'];
try {
    update_seller_inventory_from_xlsx($missingSkuPdo, 7, 9, [
        ['row_number' => 2, 'sku' => 'RICE-1', 'stock' => 20],
        ['row_number' => 3, 'sku' => 'UNKNOWN', 'stock' => 5],
    ]);
    throw new RuntimeException('A missing SKU must reject the entire inventory upload.');
} catch (InvalidArgumentException $exception) {
    if (!str_contains($exception->getMessage(), 'row 3')) {
        throw $exception;
    }
}
assertSellerInventoryImportSame(true, $missingSkuPdo->rolledBack, 'A missing SKU must roll back earlier rows in the batch.');

$duplicateSkuPdo = new SellerInventoryImportTestPDO();
$duplicateSkuPdo->productsBySku['RICE-1'] = ['id' => 12, 'stock' => 4, 'status' => 'approved'];
try {
    update_seller_inventory_from_xlsx($duplicateSkuPdo, 7, 9, [
        ['row_number' => 2, 'sku' => 'RICE-1', 'stock' => 20],
        ['row_number' => 3, 'sku' => 'rice-1', 'stock' => 5],
    ]);
    throw new RuntimeException('Duplicate SKUs must reject the entire inventory upload.');
} catch (InvalidArgumentException $exception) {
    if (!str_contains($exception->getMessage(), 'duplicate SKU')) {
        throw $exception;
    }
}
assertSellerInventoryImportSame(true, $duplicateSkuPdo->rolledBack, 'Duplicate SKUs must roll back the upload.');

$unapprovedSkuPdo = new SellerInventoryImportTestPDO();
$unapprovedSkuPdo->productsBySku['RICE-1'] = ['id' => 12, 'stock' => 4, 'status' => 'pending'];
try {
    update_seller_inventory_from_xlsx($unapprovedSkuPdo, 7, 9, [
        ['row_number' => 2, 'sku' => 'RICE-1', 'stock' => 20],
    ]);
    throw new RuntimeException('Unapproved products must not receive inventory updates.');
} catch (InvalidArgumentException $exception) {
    if (!str_contains($exception->getMessage(), 'not an approved product')) {
        throw $exception;
    }
}
assertSellerInventoryImportSame(true, $unapprovedSkuPdo->rolledBack, 'An unapproved SKU must roll back its upload.');

$sellerPage = file_get_contents(__DIR__ . '/../app/pages/seller-dashboard.php');
if (!is_string($sellerPage)
    || !str_contains($sellerPage, 'value="add_products" selected')
    || !str_contains($sellerPage, 'value="update_inventory"')
    || !str_contains($sellerPage, 'update_seller_inventory_from_xlsx')) {
    throw new RuntimeException('The seller dashboard must expose the separate inventory-update mode while preserving add mode as the default.');
}

fwrite(STDOUT, "Seller inventory workbook update checks passed.\n");
