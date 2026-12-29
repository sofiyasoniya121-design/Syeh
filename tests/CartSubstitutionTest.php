<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/cart-substitutions.php';

class CartSubstitutionTestStatement extends PDOStatement
{
    public function __construct(
        private CartSubstitutionTestPDO $connection,
        private array $rows
    ) {}

    public function execute(?array $params = null): bool
    {
        $this->connection->executedParams[] = $params ?? [];
        return true;
    }

    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array
    {
        return $this->rows;
    }
}

class CartSubstitutionTestPDO extends PDO
{
    public array $queries = [];
    public array $executedParams = [];

    public function __construct(private array $rowsByQuery) {}

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        $this->queries[] = $query;
        return new CartSubstitutionTestStatement($this, $this->rowsByQuery[count($this->queries) - 1] ?? []);
    }
}

$pdo = new CartSubstitutionTestPDO([[
    ['id' => 33, 'name' => 'Basmati Rice', 'price' => '105.00', 'stock' => 4, 'unit' => '1 kg', 'shop_name' => 'Open Store'],
]]);
$cart = [
    ['id' => 11, 'name' => 'Unavailable Rice', 'category' => 'Rice', 'price' => 100, 'available' => false],
    ['id' => 22, 'name' => 'Already in cart', 'category' => 'Rice', 'price' => 90, 'available' => true],
];
$suggestions = customer_cart_substitution_suggestions($pdo, $cart);
if (count($pdo->queries) !== 1
    || $pdo->executedParams[0] !== ['Rice', 11, 11, 22, 100.0]
    || (int)$suggestions[11][0]['id'] !== 33) {
    throw new RuntimeException('Substitution lookup should be category- and cart-scoped.');
}
foreach ([
    "p.stock>0",
    "p.status='approved'",
    'p.expiry_date>=CURRENT_DATE',
    "v.status='approved'",
    'v.store_open=1',
    'ABS(p.price-?)',
    'LIMIT 3',
] as $requiredFilter) {
    if (!str_contains($pdo->queries[0], $requiredFilter)) {
        throw new RuntimeException('Substitution results must be available, relevant alternatives.');
    }
}
$emptyResult = customer_cart_substitution_suggestions(new CartSubstitutionTestPDO([]), [
    ['id' => 11, 'category' => '', 'available' => false],
]);
if ($emptyResult !== []) {
    throw new RuntimeException('Substitution lookup should skip unavailable items without a category.');
}

fwrite(STDOUT, "Cart substitution checks passed.\n");
