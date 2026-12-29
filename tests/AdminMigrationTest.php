<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/admin-migrations.php';

$statements = admin_migration_split_sql("CREATE TABLE IF NOT EXISTS example (id INT PRIMARY KEY);\nINSERT INTO example (id) VALUES (1);\n");
if (count($statements) !== 2
    || !str_contains($statements[0], 'CREATE TABLE')
    || !str_contains($statements[1], 'INSERT INTO')) {
    throw new RuntimeException('Migration SQL should split into executable statements.');
}

foreach (admin_migration_files(new class extends PDO {
    public function __construct() {}
}) as $migration) {
    if (!is_readable($migration['path'])) {
        throw new RuntimeException('Every migration file should be readable.');
    }
}

fwrite(STDOUT, "Admin migration runner checks passed.\n");
