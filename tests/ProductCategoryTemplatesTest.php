<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/product-category-templates.php';

final class ProductCategoryTemplateTestStatement extends PDOStatement
{
    public function __construct(
        private array $rows = [],
        private mixed $column = false,
        private ?Closure $onExecute = null
    ) {}

    public function execute(?array $params = null): bool
    {
        if ($this->onExecute !== null) {
            ($this->onExecute)($params ?? []);
        }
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

final class ProductCategoryTemplateTestPDO extends PDO
{
    public bool $schemaExists = false;
    public array $storedTemplateRows = [];
    public array $lastSavedParams = [];

    public function __construct() {}

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        if (str_starts_with($query, 'SHOW INDEX')) {
            return new ProductCategoryTemplateTestStatement([
                ['Key_name' => 'PRIMARY'],
                ['Key_name' => 'idx_product_category_templates_updated'],
            ]);
        }
        return new ProductCategoryTemplateTestStatement($this->storedTemplateRows);
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        $columnExists = str_contains($query, 'information_schema.')
            ? $this->schemaExists
            : false;
        $onExecute = str_contains($query, 'INSERT INTO product_category_templates')
            ? function (array $params): void {
                $this->lastSavedParams = $params;
            }
            : null;
        return new ProductCategoryTemplateTestStatement([], $columnExists, $onExecute);
    }
}

$templates = product_category_attribute_templates();
if (array_keys($templates) !== grocery_categories()) {
    throw new RuntimeException('Each marketplace grocery category must have one ordered attribute template.');
}

$allowedFields = [
    'Brand',
    'Barcode',
    'Ingredients',
    'Allergen information',
    'Nutrition facts',
    'Batch number',
    'Manufacturing date',
    'Expiry date',
    'Storage instructions',
    'Country of origin',
];
foreach ($templates as $category => $fields) {
    if (!$fields || array_diff($fields, $allowedFields)) {
        throw new RuntimeException('Category template for "' . $category . '" contains no suggestions or an unknown field.');
    }
}

$normalizedTemplate = normalize_product_category_attribute_template([
    'category' => grocery_categories()[0],
    'attribute_fields' => ['Brand', 'Brand', 'Barcode'],
]);
if ($normalizedTemplate['attribute_fields'] !== ['Brand', 'Barcode']) {
    throw new RuntimeException('Category template fields should be validated and deduplicated.');
}
foreach ([
    ['category' => 'Unknown category', 'attribute_fields' => ['Brand']],
    ['category' => grocery_categories()[0], 'attribute_fields' => ['Unexpected field']],
] as $invalidTemplate) {
    try {
        normalize_product_category_attribute_template($invalidTemplate);
        throw new RuntimeException('Invalid category template input should be rejected.');
    } catch (InvalidArgumentException) {
    }
}

$templatePdo = new ProductCategoryTemplateTestPDO();
$templatePdo->schemaExists = true;
$templatePdo->storedTemplateRows = [[
    'category' => grocery_categories()[0],
    'attribute_fields_json' => '["Barcode"]',
]];
$loadedTemplates = product_category_attribute_templates_for($templatePdo);
if ($loadedTemplates[grocery_categories()[0]] !== ['Barcode']) {
    throw new RuntimeException('Stored category fields should override the static defaults.');
}
$savedTemplate = save_product_category_attribute_template($templatePdo, [
    'category' => grocery_categories()[1],
    'attribute_fields' => ['Country of origin'],
], 7);
if ($savedTemplate['attribute_fields'] !== ['Country of origin']
    || $templatePdo->lastSavedParams !== [
        grocery_categories()[1],
        '["Country of origin"]',
        7,
    ]) {
    throw new RuntimeException('Admin template updates should persist only normalized category fields.');
}

$unmigratedTemplatePdo = new ProductCategoryTemplateTestPDO();
if (product_category_attribute_templates_for($unmigratedTemplatePdo) !== $templates) {
    throw new RuntimeException('Static category guidance should remain available before migration 041.');
}
try {
    save_product_category_attribute_template($unmigratedTemplatePdo, [
        'category' => grocery_categories()[0],
        'attribute_fields' => ['Brand'],
    ], 7);
    throw new RuntimeException('Template updates should require migration 041.');
} catch (RuntimeException $e) {
    if (!str_contains($e->getMessage(), 'Apply migration 041')) {
        throw $e;
    }
}

$sellerDashboard = file_get_contents(__DIR__ . '/../app/pages/seller-dashboard.php');
$adminDashboard = file_get_contents(__DIR__ . '/../app/pages/admin-dashboard.php');
$appScript = file_get_contents(__DIR__ . '/../assets/js/app.js');
if (admin_panel_action_capability('save_product_category_template') !== 'manage_products'
    || !is_string($sellerDashboard)
    || !str_contains($sellerDashboard, 'id="product-category-attribute-templates"')
    || substr_count($sellerDashboard, 'data-category-attribute-guidance') < 2
    || !is_string($adminDashboard)
    || !str_contains($adminDashboard, 'id="product-category-attribute-templates"')
    || !str_contains($adminDashboard, 'save_product_category_template')
    || !str_contains($adminDashboard, 'Manage category attribute templates')
    || substr_count($adminDashboard, 'data-category-attribute-guidance') < 2
    || !is_string($appScript)
    || !str_contains($appScript, 'categoryAttributeTemplates[category]')) {
    throw new RuntimeException('Seller create/edit forms must show the guidance for the selected category.');
}

$_SESSION = ['app_language' => 'hi'];
if (app_translate('Nutrition facts') !== 'पोषण तथ्य'
    || app_translate('Suggested category fields (optional)') !== 'श्रेणी के सुझाए गए फ़ील्ड (वैकल्पिक)'
    || app_translate('Manage category attribute templates') !== 'श्रेणी के फ़ील्ड टेम्पलेट प्रबंधित करें') {
    throw new RuntimeException('Category field guidance must be available in Hindi.');
}

fwrite(STDOUT, "Product category attribute templates passed.\n");
