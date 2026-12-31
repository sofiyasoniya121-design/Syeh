<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/admin-migrations.php';

class AdminMigrationTestStatement extends PDOStatement
{
    public function __construct(private array $rows = [], private mixed $column = false) {}

    public function execute(?array $params = null): bool
    {
        return true;
    }

    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array
    {
        return $this->rows;
    }

    public function fetchColumn(int $column = 0): mixed
    {
        return $this->column;
    }
}

class AdminMigrationTestPDO extends PDO
{
    public array $migrationAttempts = [];
    public bool $cashfreeTableExists = false;
    public bool $deliveryZonesTableExists = false;
    public bool $productTemperatureLogsTableExists = false;
    public bool $productCategoryTemplatesTableExists = false;

    public function __construct() {}

    public function exec(string $statement): int|false
    {
        if (str_contains($statement, 'cashfree_payment_transactions')) {
            $this->migrationAttempts[] = '011-cashfree-payment-transactions.sql';
            throw new RuntimeException('Simulated migration failure.');
        }
        return 0;
    }

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        return new AdminMigrationTestStatement();
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        $tableExists = str_contains($query, 'information_schema.tables')
            && ($this->cashfreeTableExists
                || $this->deliveryZonesTableExists
                || $this->productTemperatureLogsTableExists
                || $this->productCategoryTemplatesTableExists);
        return new AdminMigrationTestStatement([], $tableExists);
    }
}

$statements = admin_migration_split_sql("CREATE TABLE IF NOT EXISTS example (id INT PRIMARY KEY);\nINSERT INTO example (id) VALUES (1);\n");
if (count($statements) !== 2
    || !str_contains($statements[0], 'CREATE TABLE')
    || !str_contains($statements[1], 'INSERT INTO')) {
    throw new RuntimeException('Migration SQL should split into executable statements.');
}

$migrationNames = [];
foreach (admin_migration_files(new class extends PDO {
    public function __construct() {}
}) as $migration) {
    $migrationNames[] = $migration['name'];
    $migrationSql = is_readable($migration['path']) ? file_get_contents($migration['path']) : false;
    if (!is_string($migrationSql) || trim($migrationSql) === '') {
        throw new RuntimeException('Every migration file should be readable and non-empty.');
    }
}
if (!in_array('030-support-ticket-operations.sql', $migrationNames, true)
    || !in_array('031-product-nutrition-facts.sql', $migrationNames, true)
    || !in_array('032-support-ticket-order-link.sql', $migrationNames, true)
    || !in_array('033-product-variants.sql', $migrationNames, true)
    || !in_array('034-inventory-cycle-counts.sql', $migrationNames, true)
    || !in_array('035-buyer-gst-invoice-details.sql', $migrationNames, true)
    || !in_array('036-product-rich-attributes.sql', $migrationNames, true)
    || !in_array('037-return-pickup-workflow.sql', $migrationNames, true)
    || !in_array('038-seller-payout-schedule.sql', $migrationNames, true)
    || !in_array('039-admin-delivery-zones.sql', $migrationNames, true)
    || !in_array('040-product-temperature-logs.sql', $migrationNames, true)
    || !in_array('041-product-category-templates.sql', $migrationNames, true)) {
    throw new RuntimeException('The Admin migration runner must discover the latest support, catalog, inventory, invoice, and product-detail migrations.');
}

$partialSchemaPdo = new AdminMigrationTestPDO();
$partialSchemaPdo->cashfreeTableExists = true;
if (admin_migration_is_applied($partialSchemaPdo, '011-cashfree-payment-transactions.sql')
    || !admin_migration_has_partial_artifacts($partialSchemaPdo, '011-cashfree-payment-transactions.sql')) {
    throw new RuntimeException('A partially created migration table must not be reported as applied.');
}
$partialDeliveryZonePdo = new AdminMigrationTestPDO();
$partialDeliveryZonePdo->deliveryZonesTableExists = true;
if (admin_migration_is_applied($partialDeliveryZonePdo, '039-admin-delivery-zones.sql')
    || !admin_migration_has_partial_artifacts($partialDeliveryZonePdo, '039-admin-delivery-zones.sql')) {
    throw new RuntimeException('A delivery-zone table missing required columns or indexes must be reported as incomplete.');
}
$partialTemperatureLogsPdo = new AdminMigrationTestPDO();
$partialTemperatureLogsPdo->productTemperatureLogsTableExists = true;
if (admin_migration_is_applied($partialTemperatureLogsPdo, '040-product-temperature-logs.sql')
    || !admin_migration_has_partial_artifacts($partialTemperatureLogsPdo, '040-product-temperature-logs.sql')) {
    throw new RuntimeException('A product-temperature table missing required columns or indexes must be reported as incomplete.');
}
$partialCategoryTemplatesPdo = new AdminMigrationTestPDO();
$partialCategoryTemplatesPdo->productCategoryTemplatesTableExists = true;
if (admin_migration_is_applied($partialCategoryTemplatesPdo, '041-product-category-templates.sql')
    || !admin_migration_has_partial_artifacts($partialCategoryTemplatesPdo, '041-product-category-templates.sql')) {
    throw new RuntimeException('A category-template table missing required columns or indexes must be reported as incomplete.');
}
$blockedPartialResult = admin_migration_apply_pending($partialSchemaPdo, 1);
if (count($blockedPartialResult['failed']) !== 1
    || !str_contains($blockedPartialResult['failed'][0]['error'], 'incomplete')
    || $partialSchemaPdo->migrationAttempts !== []) {
    throw new RuntimeException('The migration runner must not execute SQL against a partial existing schema.');
}
$adminDashboardSource = file_get_contents(__DIR__ . '/../app/pages/admin-dashboard.php');
if (!is_string($adminDashboardSource)
    || !str_contains($adminDashboardSource, 'Incomplete — manual review required')
    || !str_contains($adminDashboardSource, 'if ($incompleteMigrationCount > 0)')) {
    throw new RuntimeException('The Admin migration screen must distinguish and block incomplete schemas.');
}

$pdo = new AdminMigrationTestPDO();
$result = admin_migration_apply_pending($pdo, 1);
if (count($result['failed']) !== 1
    || $result['failed'][0]['name'] !== '011-cashfree-payment-transactions.sql'
    || $pdo->migrationAttempts !== ['011-cashfree-payment-transactions.sql']) {
    throw new RuntimeException('Pending migrations should stop immediately after the first failure.');
}

fwrite(STDOUT, "Admin migration runner checks passed.\n");
