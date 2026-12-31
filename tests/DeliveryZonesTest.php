<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

class DeliveryZonesTestStatement extends PDOStatement
{
    public function __construct(private mixed $column = false, private ?array $row = null) {}

    public function execute(?array $params = null): bool
    {
        return true;
    }

    public function fetchColumn(int $column = 0): mixed
    {
        return $this->column;
    }

    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed
    {
        return $this->row ?? false;
    }
}

class DeliveryZonesTestPDO extends PDO
{
    public bool $tableExists = true;
    public int $zoneCount = 1;
    public ?array $zone = null;
    public string $zoneLookupQuery = '';

    public function __construct() {}

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        return new DeliveryZonesTestStatement($this->zoneCount);
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        if (str_contains($query, 'information_schema.tables')) {
            return new DeliveryZonesTestStatement($this->tableExists);
        }
        $this->zoneLookupQuery = $query;
        return new DeliveryZonesTestStatement(false, $this->zone);
    }
}

function assertDeliveryZoneSame(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

putenv('DELIVERY_SERVICE_PINCODES');
putenv('DELIVERY_SERVICE_PIN_PREFIXES');
putenv('DELIVERY_ZONE_FEES');
putenv('DELIVERY_FREE_THRESHOLD');

$pdo = new DeliveryZonesTestPDO();
$pdo->zone = [
    'id' => 1,
    'zone_name' => 'North',
    'pincode_prefix' => '123',
    'delivery_fee' => '49.00',
    'free_delivery_threshold' => '500.00',
];
assertDeliveryZoneSame(true, delivery_pincode_is_serviceable('123456', $pdo), 'A PIN matching an active database zone should be serviceable.');
assertDeliveryZoneSame(49.0, delivery_fee_for_pincode('123456', 499.99, $pdo), 'The database zone fee should apply below its free-delivery threshold.');
assertDeliveryZoneSame(0.0, delivery_fee_for_pincode('123456', 500.0, $pdo), 'The database zone threshold should waive its delivery fee.');
assertDeliveryZoneSame(true, str_contains($pdo->zoneLookupQuery, 'ORDER BY CHAR_LENGTH(pincode_prefix) DESC'), 'The lookup should prefer the longest matching PIN prefix.');

$pdo->zone = null;
assertDeliveryZoneSame(false, delivery_pincode_is_serviceable('987654', $pdo), 'A configured zone table must reject unmatched PINs.');

$pdo->zoneCount = 0;
assertDeliveryZoneSame(true, delivery_pincode_is_serviceable('987654', $pdo), 'An empty zone table should preserve the existing global configuration.');

fwrite(STDOUT, "Delivery zone checks passed.\n");
