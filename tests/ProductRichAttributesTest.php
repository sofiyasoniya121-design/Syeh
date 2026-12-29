<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/product-images.php';

class ProductRichAttributesTestStatement extends PDOStatement
{
    public function __construct(
        private string $query,
        private ProductRichAttributesTestPDO $pdo
    ) {}

    public function execute(?array $params = null): bool
    {
        $params = $params ?? [];
        if (substr_count($this->query, '?') !== count($params)) {
            throw new RuntimeException('Product insert parameters must match the generated SQL placeholders.');
        }
        if (str_starts_with($this->query, 'INSERT INTO products')) {
            $this->pdo->insertParams = $params;
            $this->pdo->insertQuery = $this->query;
        }
        return true;
    }

    public function fetchColumn(int $column = 0): mixed
    {
        return str_contains($this->query, 'FROM vendors') ? 1 : false;
    }
}

class ProductRichAttributesTestPDO extends PDO
{
    public bool $transactionOpen = false;
    public array $insertParams = [];
    public string $insertQuery = '';

    public function __construct() {}

    public function beginTransaction(): bool
    {
        $this->transactionOpen = true;
        return true;
    }

    public function commit(): bool
    {
        $this->transactionOpen = false;
        return true;
    }

    public function rollBack(): bool
    {
        $this->transactionOpen = false;
        return true;
    }

    public function inTransaction(): bool
    {
        return $this->transactionOpen;
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        return new ProductRichAttributesTestStatement($query, $this);
    }

    public function lastInsertId(?string $name = null): string|false
    {
        return '41';
    }
}

function assertProductRichAttributesSame($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . ' Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . '.');
    }
}

$emptyAttributes = normalize_product_rich_attributes([]);
assertProductRichAttributesSame(
    ['ingredients' => null, 'allergen_information' => null, 'storage_instructions' => null],
    $emptyAttributes,
    'Optional product details should remain unset when omitted.'
);

$attributes = normalize_product_rich_attributes([
    'ingredients' => "  Wheat flour,\nMilk  ",
    'allergen_information' => 'Contains wheat and milk.',
    'storage_instructions' => 'Keep in a cool, dry place.',
]);
assertProductRichAttributesSame("Wheat flour,\nMilk", $attributes['ingredients'], 'Ingredients should be trimmed without losing line breaks.');
assertProductRichAttributesSame('Contains wheat and milk.', $attributes['allergen_information'], 'Allergen details should be preserved.');
assertProductRichAttributesSame('Keep in a cool, dry place.', $attributes['storage_instructions'], 'Storage instructions should be preserved.');
assertProductRichAttributesSame(
    str_repeat('घ', 500),
    normalize_product_rich_attributes(['storage_instructions' => str_repeat('घ', 500)])['storage_instructions'],
    'Character limits should support non-ASCII product details.'
);

$rows = product_rich_attribute_rows([
    'ingredients' => $attributes['ingredients'],
    'allergen_information' => '',
    'storage_instructions' => $attributes['storage_instructions'],
]);
assertProductRichAttributesSame(2, count($rows), 'Public product details should omit fields that were not provided.');
assertProductRichAttributesSame('Ingredients', $rows[0]['label'], 'Product detail labels should be human-readable.');

$productRichAttributeRows = product_rich_attribute_rows(['ingredients' => '<script>alert(1)</script>']);
ob_start();
require __DIR__ . '/../app/parts/product-rich-attributes-display.php';
$escapedAttributeMarkup = (string)ob_get_clean();
if (str_contains($escapedAttributeMarkup, '<script>')
    || !str_contains($escapedAttributeMarkup, '&lt;script&gt;')) {
    throw new RuntimeException('Seller-provided product details must be escaped in storefront markup.');
}

foreach ([
    ['ingredients' => str_repeat('x', 10001)],
    ['allergen_information' => str_repeat('x', 2001)],
    ['storage_instructions' => str_repeat('x', 501)],
    ['ingredients' => ['not', 'plain', 'text']],
    ['allergen_information' => "Contains nuts.\x01"],
] as $invalidAttributes) {
    $rejected = false;
    try {
        normalize_product_rich_attributes($invalidAttributes);
    } catch (InvalidArgumentException) {
        $rejected = true;
    }
    assertProductRichAttributesSame(true, $rejected, 'Oversized, non-text, and unsafe product details must be rejected.');
}

$migration = file_get_contents(__DIR__ . '/../bug-fix/migrations/036-product-rich-attributes.sql');
if (!is_string($migration)
    || !str_contains($migration, 'ingredients')
    || !str_contains($migration, 'allergen_information')
    || !str_contains($migration, 'storage_instructions')) {
    throw new RuntimeException('The rich product attribute migration must add every persisted field.');
}

$importPdo = new ProductRichAttributesTestPDO();
$importedProductId = create_seller_product_from_url_import($importPdo, 7, [
    'confirm_product_rights' => '1',
    'product_source_url' => 'https://8.8.8.8/product/tea',
    'name' => 'Tea',
    'brand' => 'Garden',
    'category' => 'Beverages',
    'unit' => '250 g',
    'price' => '120',
    'stock' => '4',
    'ingredients' => 'Tea leaves',
    'allergen_information' => 'May contain traces of nuts.',
    'storage_instructions' => 'Keep dry.',
]);
assertProductRichAttributesSame(41, $importedProductId, 'Seller URL imports should persist a product after validation.');
foreach ([
    'ingredients' => 'Tea leaves',
    'allergen_information' => 'May contain traces of nuts.',
    'storage_instructions' => 'Keep dry.',
] as $field => $value) {
    $columnPosition = strpos($importPdo->insertQuery, $field);
    if ($columnPosition === false) {
        throw new RuntimeException('Seller URL imports must include every rich product field.');
    }
    $columns = substr($importPdo->insertQuery, strpos($importPdo->insertQuery, '(') + 1);
    $columns = substr($columns, 0, strpos($columns, ')'));
    $columnNames = explode(',', $columns);
    $parameterIndex = array_search($field, $columnNames, true);
    if ($parameterIndex === false) {
        throw new RuntimeException('Each rich product field must have a matching SQL insert column.');
    }
    assertProductRichAttributesSame($value, $importPdo->insertParams[$parameterIndex], 'Seller URL imports should persist submitted rich product details.');
}

fwrite(STDOUT, "Product ingredients, allergens, storage, and migration checks passed.\n");
