<?php
declare(strict_types=1);

require_once __DIR__ . '/admin-migrations.php';

function product_category_attribute_templates_for(PDO $pdo): array
{
    $templates = product_category_attribute_templates();
    $migrationName = '041-product-category-templates.sql';
    if (!admin_migration_table_exists($pdo, 'product_category_templates')) {
        return $templates;
    }
    if (!admin_migration_is_applied($pdo, $migrationName)) {
        throw new RuntimeException('The product category template schema is incomplete. Review database migrations.');
    }

    $stmt = $pdo->query('SELECT category,attribute_fields_json FROM product_category_templates');
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $category = (string)$row['category'];
        $fields = json_decode((string)$row['attribute_fields_json'], true, 512, JSON_THROW_ON_ERROR);
        $normalized = normalize_product_category_attribute_template([
            'category' => $category,
            'attribute_fields' => $fields,
        ]);
        $templates[$normalized['category']] = $normalized['attribute_fields'];
    }
    return $templates;
}

function save_product_category_attribute_template(PDO $pdo, array $input, int $userId): array
{
    $migrationName = '041-product-category-templates.sql';
    if (!admin_migration_is_applied($pdo, $migrationName)) {
        throw new RuntimeException('Apply migration 041 before editing category templates.');
    }

    $template = normalize_product_category_attribute_template($input);
    $fieldsJson = json_encode($template['attribute_fields'], JSON_THROW_ON_ERROR);
    $stmt = $pdo->prepare(
        'INSERT INTO product_category_templates (category,attribute_fields_json,updated_by_user_id)
         VALUES (?,?,?)
         ON DUPLICATE KEY UPDATE
            attribute_fields_json=VALUES(attribute_fields_json),
            updated_by_user_id=VALUES(updated_by_user_id),
            updated_at=CURRENT_TIMESTAMP'
    );
    $stmt->execute([$template['category'], $fieldsJson, $userId]);
    return $template;
}
