<?php
declare(strict_types=1);

function admin_migration_files(PDO $pdo): array
{
    $root = dirname(__DIR__) . '/bug-fix/migrations';
    $definitions = [];
    for ($number = 11; $number <= 29; $number++) {
        foreach (glob($root . '/' . sprintf('%03d-', $number) . '*.sql') ?: [] as $file) {
            $name = basename($file);
            $definitions[] = [
                'name' => $name,
                'path' => $file,
            ];
        }
    }
    return $definitions;
}

function admin_migration_table_exists(PDO $pdo, string $tableName): bool
{
    $stmt = $pdo->prepare(
        'SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=? LIMIT 1'
    );
    $stmt->execute([$tableName]);
    return (bool)$stmt->fetchColumn();
}

function admin_migration_column_exists(PDO $pdo, string $tableName, string $columnName): bool
{
    $stmt = $pdo->prepare(
        'SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=? LIMIT 1'
    );
    $stmt->execute([$tableName, $columnName]);
    return (bool)$stmt->fetchColumn();
}

function admin_migration_index_exists(PDO $pdo, string $tableName, string $indexName): bool
{
    try {
        $stmt = $pdo->query('SHOW INDEX FROM `' . str_replace('`', '``', $tableName) . '`');
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $index) {
            if ((string)$index['Key_name'] === $indexName) {
                return true;
            }
        }
    } catch (Throwable) {
        return false;
    }
    return false;
}

function admin_migration_content_seed_exists(PDO $pdo, string $pageKey, string $blockKey): bool
{
    if (!admin_migration_table_exists($pdo, 'site_page_content')) {
        return false;
    }
    $stmt = $pdo->prepare(
        'SELECT 1 FROM site_page_content WHERE page_key=? AND block_key=? LIMIT 1'
    );
    $stmt->execute([$pageKey, $blockKey]);
    return (bool)$stmt->fetchColumn();
}

function admin_migration_is_applied(PDO $pdo, string $migrationName): bool
{
    switch ($migrationName) {
        case '011-cashfree-payment-transactions.sql':
            return admin_migration_table_exists($pdo, 'cashfree_payment_transactions');
        case '012-signup-otp-verification.sql':
            return admin_migration_column_exists($pdo, 'users', 'signup_verified')
                && admin_migration_column_exists($pdo, 'users', 'signup_verification_channel');
        case '013-shiprocket-live-tracking.sql':
            return admin_migration_table_exists($pdo, 'shiprocket_tracking_events');
        case '014-support-tickets.sql':
            return admin_migration_table_exists($pdo, 'support_tickets')
                && admin_migration_table_exists($pdo, 'support_ticket_messages');
        case '015-customer-cart-persistence.sql':
            return admin_migration_table_exists($pdo, 'customer_cart_items');
        case '016-login-attempt-limits.sql':
            return admin_migration_table_exists($pdo, 'login_attempt_limits');
        case '017-link-watchdog.sql':
            return admin_migration_table_exists($pdo, 'link_watchdog_runs')
                && admin_migration_table_exists($pdo, 'link_watchdog_findings');
        case '018-admin-two-factor.sql':
            return admin_migration_table_exists($pdo, 'admin_two_factor');
        case '019-site-page-content.sql':
            return admin_migration_table_exists($pdo, 'site_page_content');
        case '020-customer-notification-preferences.sql':
            return admin_migration_table_exists($pdo, 'user_notification_preferences');
        case '021-order-delivery-preferences.sql':
            return admin_migration_table_exists($pdo, 'order_delivery_preferences');
        case '022-home-page-content.sql':
            return admin_migration_content_seed_exists($pdo, 'home', 'home-intro-01');
        case '023-seller-registration-content.sql':
            return admin_migration_content_seed_exists($pdo, 'vendor-register', 'seller-register-intro-01');
        case '024-account-page-content.sql':
            return admin_migration_content_seed_exists($pdo, 'login', 'login-intro-01')
                && admin_migration_content_seed_exists($pdo, 'register', 'register-intro-01');
        case '025-password-recovery-content.sql':
            return admin_migration_content_seed_exists($pdo, 'forgot-password', 'password-recovery-intro-01');
        case '026-role-scoped-login-identities.sql':
            return admin_migration_column_exists($pdo, 'users', 'login_portal')
                && admin_migration_index_exists($pdo, 'users', 'uq_users_portal_email')
                && admin_migration_index_exists($pdo, 'users', 'uq_users_portal_mobile');
        case '027-product-barcode-field.sql':
            return admin_migration_column_exists($pdo, 'products', 'barcode_number')
                && admin_migration_index_exists($pdo, 'products', 'uq_products_vendor_barcode');
        case '028-product-image-gallery.sql':
            return admin_migration_column_exists($pdo, 'products', 'image_gallery_json');
        case '029-cms-public-page-expansion.sql':
            return admin_migration_content_seed_exists($pdo, 'shop', 'shop-01')
                && admin_migration_content_seed_exists($pdo, 'support', 'support-01')
                && admin_migration_content_seed_exists($pdo, 'image-credits', 'credits-01');
        default:
            return false;
    }
}

function admin_migration_ensure_registry(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS schema_migrations (
            migration_name VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
            applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            applied_by_user_id INT UNSIGNED NULL,
            INDEX idx_schema_migrations_applied_at (applied_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
}

function admin_migration_statuses(PDO $pdo): array
{
    admin_migration_ensure_registry($pdo);
    $appliedRows = $pdo->query(
        'SELECT migration_name,applied_at FROM schema_migrations ORDER BY migration_name'
    )->fetchAll(PDO::FETCH_ASSOC);
    $registry = [];
    foreach ($appliedRows as $row) {
        $registry[(string)$row['migration_name']] = (string)$row['applied_at'];
    }

    $statuses = [];
    foreach (admin_migration_files($pdo) as $migration) {
        $name = $migration['name'];
        $applied = isset($registry[$name]) || admin_migration_is_applied($pdo, $name);
        if ($applied && !isset($registry[$name])) {
            $mark = $pdo->prepare(
                'INSERT IGNORE INTO schema_migrations (migration_name) VALUES (?)'
            );
            $mark->execute([$name]);
        }
        $statuses[] = [
            'name' => $name,
            'applied' => $applied,
            'applied_at' => $registry[$name] ?? null,
        ];
    }
    return $statuses;
}

function admin_migration_split_sql(string $sql): array
{
    $lines = preg_split('/\R/', $sql) ?: [];
    $statements = [];
    $buffer = '';
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '--')) {
            continue;
        }
        $buffer .= ($buffer === '' ? '' : "\n") . $line;
        if (str_ends_with(rtrim($buffer), ';')) {
            $statement = trim(rtrim($buffer));
            $statement = rtrim($statement, ';');
            if ($statement !== '') {
                $statements[] = $statement;
            }
            $buffer = '';
        }
    }
    if (trim($buffer) !== '') {
        $statements[] = trim($buffer);
    }
    return $statements;
}

function admin_migration_apply_pending(PDO $pdo, int $actorId): array
{
    admin_migration_ensure_registry($pdo);
    $applied = [];
    $skipped = [];
    $failed = [];

    foreach (admin_migration_statuses($pdo) as $status) {
        $name = (string)$status['name'];
        if ($status['applied']) {
            $skipped[] = $name;
            continue;
        }
        $file = dirname(__DIR__) . '/bug-fix/migrations/' . $name;
        if (!is_file($file) || !is_readable($file)) {
            $failed[] = ['name' => $name, 'error' => 'Migration file is unreadable.'];
            continue;
        }
        $sql = (string)file_get_contents($file);
        try {
            foreach (admin_migration_split_sql($sql) as $statement) {
                $pdo->exec($statement);
            }
            $mark = $pdo->prepare(
                'INSERT INTO schema_migrations (migration_name,applied_by_user_id) VALUES (?,?)
                 ON DUPLICATE KEY UPDATE applied_by_user_id=VALUES(applied_by_user_id)'
            );
            $mark->execute([$name, $actorId]);
            $applied[] = $name;
        } catch (Throwable $exception) {
            $failed[] = [
                'name' => $name,
                'error' => $exception->getMessage(),
            ];
        }
    }
    return [
        'applied' => $applied,
        'skipped' => $skipped,
        'failed' => $failed,
    ];
}
