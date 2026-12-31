<?php
declare(strict_types=1);

function admin_migration_files(PDO $pdo): array
{
    $root = dirname(__DIR__) . '/bug-fix/migrations';
    $definitions = [];
    for ($number = 11; $number <= 41; $number++) {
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

function admin_migration_columns_exist(PDO $pdo, string $tableName, array $columnNames): bool
{
    foreach ($columnNames as $columnName) {
        if (!admin_migration_column_exists($pdo, $tableName, $columnName)) {
            return false;
        }
    }
    return true;
}

function admin_migration_indexes_exist(PDO $pdo, string $tableName, array $indexNames): bool
{
    foreach ($indexNames as $indexName) {
        if (!admin_migration_index_exists($pdo, $tableName, $indexName)) {
            return false;
        }
    }
    return true;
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
            return admin_migration_table_exists($pdo, 'cashfree_payment_transactions')
                && admin_migration_columns_exist($pdo, 'cashfree_payment_transactions', [
                    'id', 'cf_payment_id', 'order_id', 'payment_status', 'payment_amount', 'payment_currency',
                    'payment_group', 'is_captured', 'payment_time', 'payment_completion_time', 'recorded_at',
                ])
                && admin_migration_indexes_exist($pdo, 'cashfree_payment_transactions', [
                    'uq_cashfree_payment_id', 'idx_cashfree_order_recorded', 'idx_cashfree_status_recorded',
                ]);
        case '012-signup-otp-verification.sql':
            return admin_migration_column_exists($pdo, 'users', 'signup_verified')
                && admin_migration_column_exists($pdo, 'users', 'signup_verification_channel');
        case '013-shiprocket-live-tracking.sql':
            return admin_migration_table_exists($pdo, 'shiprocket_tracking_events')
                && admin_migration_columns_exist($pdo, 'shiprocket_tracking_events', [
                    'id', 'shipment_id', 'awb', 'event_key', 'courier_name', 'status_code', 'status_label',
                    'activity', 'location', 'event_at', 'received_at',
                ])
                && admin_migration_indexes_exist($pdo, 'shiprocket_tracking_events', [
                    'uq_shiprocket_shipment_event', 'idx_shiprocket_shipment_timeline', 'idx_shiprocket_awb',
                ]);
        case '014-support-tickets.sql':
            return admin_migration_table_exists($pdo, 'support_tickets')
                && admin_migration_columns_exist($pdo, 'support_tickets', [
                    'id', 'ticket_number', 'user_id', 'subject', 'category', 'status', 'created_at', 'updated_at',
                ])
                && admin_migration_indexes_exist($pdo, 'support_tickets', [
                    'uq_support_ticket_number', 'idx_support_ticket_user_updated', 'idx_support_ticket_status_updated',
                ])
                && admin_migration_table_exists($pdo, 'support_ticket_messages')
                && admin_migration_columns_exist($pdo, 'support_ticket_messages', [
                    'id', 'ticket_id', 'author_user_id', 'author_name', 'author_type', 'message', 'created_at',
                ])
                && admin_migration_indexes_exist($pdo, 'support_ticket_messages', ['idx_support_message_ticket_created']);
        case '015-customer-cart-persistence.sql':
            return admin_migration_table_exists($pdo, 'customer_cart_items')
                && admin_migration_columns_exist($pdo, 'customer_cart_items', [
                    'user_id', 'product_id', 'quantity', 'updated_at',
                ])
                && admin_migration_indexes_exist($pdo, 'customer_cart_items', ['PRIMARY', 'idx_customer_cart_product']);
        case '016-login-attempt-limits.sql':
            return admin_migration_table_exists($pdo, 'login_attempt_limits')
                && admin_migration_columns_exist($pdo, 'login_attempt_limits', [
                    'bucket_hash', 'bucket_type', 'window_started_at', 'attempts', 'blocked_until', 'updated_at',
                ])
                && admin_migration_indexes_exist($pdo, 'login_attempt_limits', [
                    'PRIMARY', 'idx_login_attempt_updated', 'idx_login_attempt_blocked',
                ]);
        case '017-link-watchdog.sql':
            return admin_migration_table_exists($pdo, 'link_watchdog_runs')
                && admin_migration_columns_exist($pdo, 'link_watchdog_runs', [
                    'id', 'run_type', 'status', 'started_by_user_id', 'started_at', 'completed_at', 'pages_scanned',
                    'links_checked', 'findings_count', 'error_message',
                ])
                && admin_migration_indexes_exist($pdo, 'link_watchdog_runs', [
                    'idx_link_watchdog_type_started', 'idx_link_watchdog_status_started',
                ])
                && admin_migration_table_exists($pdo, 'link_watchdog_findings')
                && admin_migration_columns_exist($pdo, 'link_watchdog_findings', [
                    'id', 'run_id', 'source_route', 'target_url', 'finding_type', 'http_status', 'details', 'created_at',
                ])
                && admin_migration_indexes_exist($pdo, 'link_watchdog_findings', ['idx_link_watchdog_finding_run'])
                && admin_migration_table_exists($pdo, 'link_watchdog_errors')
                && admin_migration_columns_exist($pdo, 'link_watchdog_errors', [
                    'id', 'run_id', 'error_type', 'message', 'created_at',
                ])
                && admin_migration_indexes_exist($pdo, 'link_watchdog_errors', ['idx_link_watchdog_error_created']);
        case '018-admin-two-factor.sql':
            return admin_migration_table_exists($pdo, 'admin_two_factor')
                && admin_migration_columns_exist($pdo, 'admin_two_factor', [
                    'user_id', 'secret_encrypted', 'recovery_hashes_json', 'last_used_step',
                    'failed_attempts', 'locked_until', 'enabled_at', 'updated_at',
                ])
                && admin_migration_indexes_exist($pdo, 'admin_two_factor', ['PRIMARY', 'idx_admin_two_factor_lock']);
        case '019-site-page-content.sql':
            return admin_migration_table_exists($pdo, 'site_page_content')
                && admin_migration_columns_exist($pdo, 'site_page_content', [
                    'id', 'page_key', 'block_key', 'block_type', 'heading', 'body', 'image_path', 'image_alt',
                    'sort_order', 'is_visible', 'created_by_user_id', 'updated_by_user_id', 'created_at', 'updated_at',
                ])
                && admin_migration_indexes_exist($pdo, 'site_page_content', [
                    'uq_site_page_content_key', 'idx_site_page_content_order',
                ])
                && admin_migration_content_seed_exists($pdo, 'about', 'about-01')
                && admin_migration_content_seed_exists($pdo, 'shipping-policy', 'shipping-04');
        case '020-customer-notification-preferences.sql':
            return admin_migration_table_exists($pdo, 'user_notification_preferences')
                && admin_migration_columns_exist($pdo, 'user_notification_preferences', [
                    'user_id', 'order_email_enabled', 'updated_at',
                ])
                && admin_migration_indexes_exist($pdo, 'user_notification_preferences', ['PRIMARY']);
        case '021-order-delivery-preferences.sql':
            return admin_migration_table_exists($pdo, 'order_delivery_preferences')
                && admin_migration_columns_exist($pdo, 'order_delivery_preferences', [
                    'order_id', 'gift_message', 'requested_delivery_date', 'created_at',
                ])
                && admin_migration_indexes_exist($pdo, 'order_delivery_preferences', ['PRIMARY']);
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
        case '030-support-ticket-operations.sql':
            return admin_migration_column_exists($pdo, 'support_tickets', 'assigned_staff_user_id')
                && admin_migration_column_exists($pdo, 'support_tickets', 'first_response_due_at')
                && admin_migration_index_exists($pdo, 'support_tickets', 'idx_support_ticket_sla_assignment');
        case '031-product-nutrition-facts.sql':
            return admin_migration_columns_exist($pdo, 'products', [
                'nutrition_basis', 'serving_size', 'energy_kcal', 'protein_g', 'carbohydrate_g',
                'total_sugars_g', 'total_fat_g', 'saturated_fat_g', 'sodium_mg',
            ]);
        case '032-support-ticket-order-link.sql':
            return admin_migration_column_exists($pdo, 'support_tickets', 'order_id')
                && admin_migration_index_exists($pdo, 'support_tickets', 'idx_support_ticket_order');
        case '033-product-variants.sql':
            return admin_migration_columns_exist($pdo, 'products', ['variant_group_key', 'variant_label'])
                && admin_migration_index_exists($pdo, 'products', 'uq_product_vendor_variant_label');
        case '034-inventory-cycle-counts.sql':
            return admin_migration_table_exists($pdo, 'inventory_cycle_counts')
                && admin_migration_columns_exist($pdo, 'inventory_cycle_counts', [
                    'vendor_id', 'product_id', 'actor_user_id', 'previous_stock', 'counted_stock', 'reason', 'created_at',
                ])
                && admin_migration_index_exists($pdo, 'inventory_cycle_counts', 'idx_inventory_cycle_product_history');
        case '035-buyer-gst-invoice-details.sql':
            return admin_migration_columns_exist($pdo, 'orders', [
                'buyer_gstin', 'buyer_business_name', 'buyer_business_address',
            ]);
        case '036-product-rich-attributes.sql':
            return admin_migration_columns_exist($pdo, 'products', [
                'ingredients', 'allergen_information', 'storage_instructions',
            ]);
        case '037-return-pickup-workflow.sql':
            return admin_migration_columns_exist($pdo, 'return_requests', [
                'pickup_status', 'pickup_scheduled_at', 'pickup_tracking_id', 'pickup_note',
            ]);
        case '038-seller-payout-schedule.sql':
            return admin_migration_columns_exist($pdo, 'vendors', [
                'payout_schedule_enabled', 'payout_schedule_minimum', 'payout_schedule_day',
            ]);
        case '039-admin-delivery-zones.sql':
            return admin_migration_table_exists($pdo, 'delivery_zones')
                && admin_migration_columns_exist($pdo, 'delivery_zones', [
                    'id', 'zone_name', 'pincode_prefix', 'delivery_fee', 'free_delivery_threshold',
                    'is_active', 'created_at', 'updated_at',
                ])
                && admin_migration_indexes_exist($pdo, 'delivery_zones', [
                    'PRIMARY', 'uq_delivery_zone_prefix', 'idx_delivery_zone_active',
                ]);
        case '040-product-temperature-logs.sql':
            return admin_migration_table_exists($pdo, 'product_temperature_logs')
                && admin_migration_columns_exist($pdo, 'product_temperature_logs', [
                    'id', 'vendor_id', 'product_id', 'actor_user_id', 'temperature_c', 'note', 'recorded_at',
                ])
                && admin_migration_indexes_exist($pdo, 'product_temperature_logs', [
                    'PRIMARY', 'idx_product_temperature_vendor_recent', 'idx_product_temperature_product_recent',
                ]);
        case '041-product-category-templates.sql':
            return admin_migration_table_exists($pdo, 'product_category_templates')
                && admin_migration_columns_exist($pdo, 'product_category_templates', [
                    'category', 'attribute_fields_json', 'updated_by_user_id', 'updated_at',
                ])
                && admin_migration_indexes_exist($pdo, 'product_category_templates', [
                    'PRIMARY', 'idx_product_category_templates_updated',
                ]);
        default:
            return false;
    }
}

function admin_migration_has_any_column(PDO $pdo, string $tableName, array $columnNames): bool
{
    foreach ($columnNames as $columnName) {
        if (admin_migration_column_exists($pdo, $tableName, $columnName)) {
            return true;
        }
    }
    return false;
}

function admin_migration_has_any_index(PDO $pdo, string $tableName, array $indexNames): bool
{
    foreach ($indexNames as $indexName) {
        if (admin_migration_index_exists($pdo, $tableName, $indexName)) {
            return true;
        }
    }
    return false;
}

function admin_migration_has_partial_artifacts(PDO $pdo, string $migrationName): bool
{
    switch ($migrationName) {
        case '011-cashfree-payment-transactions.sql':
            return admin_migration_table_exists($pdo, 'cashfree_payment_transactions');
        case '012-signup-otp-verification.sql':
            return admin_migration_has_any_column($pdo, 'users', [
                'signup_verified', 'signup_verification_channel',
            ]);
        case '013-shiprocket-live-tracking.sql':
            return admin_migration_table_exists($pdo, 'shiprocket_tracking_events');
        case '014-support-tickets.sql':
            return admin_migration_table_exists($pdo, 'support_tickets')
                || admin_migration_table_exists($pdo, 'support_ticket_messages');
        case '015-customer-cart-persistence.sql':
            return admin_migration_table_exists($pdo, 'customer_cart_items');
        case '016-login-attempt-limits.sql':
            return admin_migration_table_exists($pdo, 'login_attempt_limits');
        case '017-link-watchdog.sql':
            return admin_migration_table_exists($pdo, 'link_watchdog_runs')
                || admin_migration_table_exists($pdo, 'link_watchdog_findings')
                || admin_migration_table_exists($pdo, 'link_watchdog_errors');
        case '018-admin-two-factor.sql':
            return admin_migration_table_exists($pdo, 'admin_two_factor');
        case '019-site-page-content.sql':
            return admin_migration_table_exists($pdo, 'site_page_content');
        case '024-account-page-content.sql':
            return admin_migration_content_seed_exists($pdo, 'login', 'login-intro-01')
                || admin_migration_content_seed_exists($pdo, 'register', 'register-intro-01');
        case '026-role-scoped-login-identities.sql':
            return admin_migration_has_any_column($pdo, 'users', ['login_portal'])
                || admin_migration_has_any_index($pdo, 'users', [
                    'uq_users_portal_email', 'uq_users_portal_mobile',
                ]);
        case '027-product-barcode-field.sql':
            return admin_migration_has_any_column($pdo, 'products', ['barcode_number'])
                || admin_migration_has_any_index($pdo, 'products', ['uq_products_vendor_barcode']);
        case '029-cms-public-page-expansion.sql':
            return admin_migration_content_seed_exists($pdo, 'shop', 'shop-01')
                || admin_migration_content_seed_exists($pdo, 'support', 'support-01')
                || admin_migration_content_seed_exists($pdo, 'image-credits', 'credits-01');
        case '030-support-ticket-operations.sql':
            return admin_migration_has_any_column($pdo, 'support_tickets', [
                'assigned_staff_user_id', 'first_response_due_at',
            ]) || admin_migration_has_any_index($pdo, 'support_tickets', [
                'idx_support_ticket_sla_assignment',
            ]);
        case '031-product-nutrition-facts.sql':
            return admin_migration_has_any_column($pdo, 'products', [
                'nutrition_basis', 'serving_size', 'energy_kcal', 'protein_g', 'carbohydrate_g',
                'total_sugars_g', 'total_fat_g', 'saturated_fat_g', 'sodium_mg',
            ]);
        case '032-support-ticket-order-link.sql':
            return admin_migration_column_exists($pdo, 'support_tickets', 'order_id')
                || admin_migration_has_any_index($pdo, 'support_tickets', ['idx_support_ticket_order']);
        case '033-product-variants.sql':
            return admin_migration_has_any_column($pdo, 'products', ['variant_group_key', 'variant_label'])
                || admin_migration_has_any_index($pdo, 'products', ['uq_product_vendor_variant_label']);
        case '034-inventory-cycle-counts.sql':
            return admin_migration_table_exists($pdo, 'inventory_cycle_counts');
        case '035-buyer-gst-invoice-details.sql':
            return admin_migration_has_any_column($pdo, 'orders', [
                'buyer_gstin', 'buyer_business_name', 'buyer_business_address',
            ]);
        case '036-product-rich-attributes.sql':
            return admin_migration_has_any_column($pdo, 'products', [
                'ingredients', 'allergen_information', 'storage_instructions',
            ]);
        case '037-return-pickup-workflow.sql':
            return admin_migration_has_any_column($pdo, 'return_requests', [
                'pickup_status', 'pickup_scheduled_at', 'pickup_tracking_id', 'pickup_note',
            ]);
        case '038-seller-payout-schedule.sql':
            return admin_migration_has_any_column($pdo, 'vendors', [
                'payout_schedule_enabled', 'payout_schedule_minimum', 'payout_schedule_day',
            ]);
        case '039-admin-delivery-zones.sql':
            return admin_migration_table_exists($pdo, 'delivery_zones');
        case '040-product-temperature-logs.sql':
            return admin_migration_table_exists($pdo, 'product_temperature_logs');
        case '041-product-category-templates.sql':
            return admin_migration_table_exists($pdo, 'product_category_templates');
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
        $schemaApplied = !isset($registry[$name]) && admin_migration_is_applied($pdo, $name);
        $applied = isset($registry[$name]) || $schemaApplied;
        $incomplete = !$applied && admin_migration_has_partial_artifacts($pdo, $name);
        if ($applied && !isset($registry[$name])) {
            $mark = $pdo->prepare(
                'INSERT IGNORE INTO schema_migrations (migration_name) VALUES (?)'
            );
            $mark->execute([$name]);
        }
        $statuses[] = [
            'name' => $name,
            'applied' => $applied,
            'incomplete' => $incomplete,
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
        if (!empty($status['incomplete'])) {
            $failed[] = [
                'name' => $name,
                'error' => 'Existing schema is incomplete; manual review is required.',
            ];
            error_log('Admin migration blocked because existing schema is incomplete: ' . $name);
            break;
        }
        $file = dirname(__DIR__) . '/bug-fix/migrations/' . $name;
        if (!is_file($file) || !is_readable($file)) {
            $failed[] = ['name' => $name, 'error' => 'Migration file is unreadable.'];
            error_log('Admin migration file is unreadable: ' . $name);
            break;
        }
        $sql = file_get_contents($file);
        if (!is_string($sql) || trim($sql) === '') {
            $failed[] = ['name' => $name, 'error' => 'Migration file could not be read or is empty.'];
            error_log('Admin migration file could not be read or is empty: ' . $name);
            break;
        }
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
            error_log('Admin migration failed (' . $name . '): ' . $exception->getMessage());
            break;
        }
    }
    return [
        'applied' => $applied,
        'skipped' => $skipped,
        'failed' => $failed,
    ];
}
