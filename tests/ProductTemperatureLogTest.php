<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/inventory-temperature-logs.php';

function assertTemperatureLogSame($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

function assertTemperatureLogInvalid(callable $callback, string $message): void
{
    try {
        $callback();
    } catch (InvalidArgumentException) {
        return;
    }
    throw new RuntimeException($message);
}

class ProductTemperatureLogTestStatement extends PDOStatement
{
    public function __construct(
        private ProductTemperatureLogTestPDO $connection,
        private bool $productExists,
        private array $rows
    ) {}

    public function execute(?array $params = null): bool
    {
        $this->connection->executions[] = [$this->connection->preparedSql, $params ?? []];
        return true;
    }

    public function fetchColumn(int $column = 0): mixed
    {
        return $this->productExists ? 1 : false;
    }

    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array
    {
        return $this->rows;
    }
}

class ProductTemperatureLogTestPDO extends PDO
{
    public array $executions = [];
    public string $preparedSql = '';
    public bool $productExists = true;
    public array $rows = [];
    public bool $transaction = false;
    public bool $committed = false;
    public bool $rolledBack = false;

    public function __construct() {}

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        $this->preparedSql = $query;
        return new ProductTemperatureLogTestStatement($this, $this->productExists, $this->rows);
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

assertTemperatureLogSame(
    ['product_id' => 4, 'temperature_c' => 3.25, 'note' => 'Top shelf'],
    normalize_product_temperature_log([
        'product_id' => '4',
        'temperature_c' => '3.254',
        'note' => ' Top shelf ',
    ]),
    'Temperature readings should normalize product, precision, and note.'
);
assertTemperatureLogSame(
    ['product_id' => 4, 'temperature_c' => -80.0, 'note' => null],
    normalize_product_temperature_log(['product_id' => 4, 'temperature_c' => -80]),
    'The supported lower temperature boundary should be accepted.'
);
foreach ([
    ['product_id' => 0, 'temperature_c' => 2],
    ['product_id' => 4, 'temperature_c' => -80.01],
    ['product_id' => 4, 'temperature_c' => 100.01],
    ['product_id' => [], 'temperature_c' => 2],
    ['product_id' => 4, 'temperature_c' => 2, 'note' => str_repeat('x', 501)],
] as $invalidReading) {
    assertTemperatureLogInvalid(
        static fn() => normalize_product_temperature_log($invalidReading),
        'Invalid product temperature input must be rejected.'
    );
}

$pdo = new ProductTemperatureLogTestPDO();
$reading = normalize_product_temperature_log([
    'product_id' => '12',
    'temperature_c' => '4.5',
    'note' => 'Chiller check',
]);
record_seller_product_temperature($pdo, 7, 9, $reading);
assertTemperatureLogSame(true, $pdo->committed, 'A verified seller temperature reading should commit.');
assertTemperatureLogSame(false, $pdo->rolledBack, 'A valid temperature reading should not roll back.');
assertTemperatureLogSame(
    [12, 7, 9],
    $pdo->executions[0][1],
    'Temperature writes must verify product ownership and the acting seller.'
);
assertTemperatureLogSame(
    [7, 12, 9, 4.5, 'Chiller check'],
    $pdo->executions[1][1],
    'Temperature logs should store seller, product, actor, value, and note.'
);
if (!str_contains($pdo->executions[0][0], "v.user_id=? AND v.status='approved'")) {
    throw new RuntimeException('Temperature records must be restricted to the approved owning seller.');
}

$missingProductPdo = new ProductTemperatureLogTestPDO();
$missingProductPdo->productExists = false;
try {
    record_seller_product_temperature($missingProductPdo, 7, 9, $reading);
    throw new RuntimeException('A seller must not record a temperature for another store product.');
} catch (RuntimeException $exception) {
    if ($exception->getMessage() === 'A seller must not record a temperature for another store product.') {
        throw $exception;
    }
}
assertTemperatureLogSame(true, $missingProductPdo->rolledBack, 'An unowned product should roll back the temperature write.');

$logReadPdo = new ProductTemperatureLogTestPDO();
$logReadPdo->rows = [['name' => 'Milk', 'temperature_c' => '4.50']];
$logs = seller_product_temperature_logs($logReadPdo, 7);
assertTemperatureLogSame($logReadPdo->rows, $logs, 'Seller temperature history should return the recent readings.');
assertTemperatureLogSame([7], $logReadPdo->executions[0][1], 'Temperature history must be scoped to the current seller.');
if (!str_contains($logReadPdo->preparedSql, 'LIMIT 20')
    || !str_contains($logReadPdo->preparedSql, 'products.vendor_id=logs.vendor_id')) {
    throw new RuntimeException('Temperature history must be limited and seller-owned.');
}

fwrite(STDOUT, "Product temperature log checks passed.\n");
