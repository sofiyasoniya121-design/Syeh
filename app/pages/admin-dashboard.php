<?php
require_once __DIR__ . '/../product-images.php';
require_once __DIR__ . '/../order-status-notifications.php';
require_once __DIR__ . '/../order-delivery-preferences.php';
require_once __DIR__ . '/../admin-migrations.php';
require_once __DIR__ . '/../product-category-templates.php';
require_once __DIR__ . '/../account-deletion.php';
require_once __DIR__ . '/../product-duplicate-review.php';
require_role(admin_panel_roles(), 'admin-login');
$cashfreeReconciliationReady = false;
$cashfreeReconciliationError = '';
$cashfreeReconciliationModule = __DIR__ . '/../payments/CashfreeReconciliation.php';
if (is_file($cashfreeReconciliationModule)) {
    try {
        require_once $cashfreeReconciliationModule;
        $cashfreeReconciliationReady = class_exists(CashfreeReconciliation::class, false);
        if (!$cashfreeReconciliationReady) {
            throw new RuntimeException('The Cashfree reconciliation class is unavailable.');
        }
    } catch (Throwable $e) {
        error_log('Admin Cashfree reconciliation module load failed: ' . $e->getMessage());
        $cashfreeReconciliationError = 'The reconciliation summary is unavailable; transaction details are still available.';
    }
} else {
    error_log('Admin Cashfree reconciliation module is missing from the deployed application.');
    $cashfreeReconciliationError = 'The reconciliation summary is unavailable; transaction details are still available.';
}
$adminError = '';
$adminSuccess = '';
$cashfreeTransactionsError = '';
$productImportPreview = null;
$productImportError = '';
$adminProductStatuses = ['all' => 'All statuses', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'deleted' => 'Removed'];
$adminProductStatus = (string)($_GET['product_status'] ?? 'all');
if (!isset($adminProductStatuses[$adminProductStatus])) {
    $adminProductStatus = 'all';
}
$adminProductPage = filter_var($_GET['product_page'] ?? 1, FILTER_VALIDATE_INT);
$adminProductPage = $adminProductPage !== false && $adminProductPage > 0 ? $adminProductPage : 1;
$adminProductPageSize = 30;
$adminProducts = [];
$adminProductCount = 0;
$adminProductVendors = [];
$adminProductCatalogItems = [];
$adminProductDefaultVendorId = 0;
$duplicateProductCandidates = [];
$duplicateProductReviewError = '';
$sellerDispatchScores = [];
$deliveryZones = [];
$deliveryZonesError = '';
$isTopAdmin = admin_panel_can($user, 'manage_staff');
$adminCan = static fn(string $capability): bool => admin_panel_can($user, $capability);
$adminTabs = [
    'overview' => ['Overview', null],
    'seller-applications' => ['Seller applications', 'manage_sellers'],
    'seller-bank-accounts' => ['Seller bank accounts', 'view_bank_accounts'],
    'products' => ['All products', 'manage_products'],
    'product-moderation' => ['Product moderation', 'manage_products'],
    'master-catalog' => ['Master grocery catalog', 'manage_catalog'],
    'orders' => ['Orders', 'manage_orders'],
    'payment-transactions' => ['Payment transactions', 'view_financials'],
    'customers' => ['Customers', 'manage_customers'],
    'coupons' => ['Coupons', 'manage_coupons'],
    'returns' => ['Returns/refunds', 'manage_returns'],
    'seller-payouts' => ['Seller payouts', 'manage_payouts'],
    'seller-commissions' => ['Seller commissions', 'manage_commissions'],
    'delivery-zones' => ['Delivery zones', 'manage_delivery_zones'],
    'reviews' => ['Reviews', 'manage_reviews'],
    'homepage-banners' => ['Homepage banners', 'manage_banners'],
    'staff-management' => ['Staff Management', 'manage_staff'],
    'otp-settings' => ['OTP settings', 'manage_otp'],
    'audit-logs' => ['Audit logs', 'view_audit'],
    'database-migrations' => ['Database migrations', 'manage_staff'],
];
$adminMenuSections = [
    'Dashboard' => ['overview'],
    'Catalog' => ['master-catalog', 'products', 'product-moderation'],
    'Sellers' => ['seller-applications', 'seller-bank-accounts', 'seller-payouts', 'seller-commissions'],
    'Orders & Support' => ['orders', 'payment-transactions', 'delivery-zones', 'returns', 'reviews'],
    'Customers & Marketing' => ['customers', 'coupons', 'homepage-banners'],
    'Staff & Settings' => ['staff-management', 'otp-settings', 'database-migrations', 'audit-logs'],
];
$adminTabAllowed = static function (string $tab) use ($adminTabs, $adminCan, $isTopAdmin): bool {
    if (!isset($adminTabs[$tab])) {
        return false;
    }
    if (in_array($tab, ['staff-management', 'otp-settings', 'database-migrations', 'delivery-zones'], true) && !$isTopAdmin) {
        return false;
    }
    $capability = $adminTabs[$tab][1];
    return $capability === null || $adminCan($capability);
};
$requestedAdminTab = (string)($_GET['tab'] ?? 'overview');
$activeAdminTab = $adminTabAllowed($requestedAdminTab) ? $requestedAdminTab : 'overview';
if (($_GET['export'] ?? '') === 'orders') {
    if (!admin_panel_can($user, 'export_orders')) {
        http_response_code(403);
        exit('Access denied.');
    }
    $exportStmt = $pdo->query('SELECT order_number,customer_name,mobile,subtotal,discount_amount,coupon_code,delivery_fee,total,payment_method,payment_reference,payment_status,order_status,created_at FROM orders ORDER BY created_at DESC');
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="orders-report.csv"');
    $output = fopen('php://output', 'w');
    if ($output === false) {
        throw new RuntimeException('Unable to open CSV output stream.');
    }
    fputcsv($output, ['Order number', 'Customer', 'Mobile', 'Subtotal', 'Discount', 'Coupon code', 'Delivery fee', 'Total', 'Payment method', 'Transaction reference', 'Payment status', 'Order status', 'Created at']);
    while ($row = $exportStmt->fetch(PDO::FETCH_NUM)) {
        fputcsv($output, neutralize_csv_formula_values($row));
    }
    fclose($output);
    exit;
}
$action = (string)($_POST['action'] ?? '');
if ($action === 'apply_pending_migrations') {
    require_csrf();
    if (strtolower((string)($user['role'] ?? '')) !== 'super_admin') {
        http_response_code(403);
        exit('Only the Super Admin can apply database migrations.');
    }
    if (($_POST['migration_confirmation'] ?? '') !== 'APPLY') {
        $adminError = 'Type APPLY exactly to confirm pending database migrations.';
    } else {
        try {
            $migrationResult = admin_migration_apply_pending($pdo, (int)$user['id']);
            audit_log('database_migrations_applied', [
                'applied' => $migrationResult['applied'],
                'skipped' => $migrationResult['skipped'],
                'failed' => $migrationResult['failed'],
            ]);
            if ($migrationResult['failed']) {
                $failedNames = implode(', ', array_column($migrationResult['failed'], 'name'));
                $adminError = 'Some migrations failed: ' . $failedNames . '. Review the migration details and server error log.';
            } else {
                $adminSuccess = count($migrationResult['applied']) . ' migration(s) applied; '
                    . count($migrationResult['skipped']) . ' migration(s) already applied.';
            }
        } catch (Throwable $e) {
            error_log('Admin migration action failed: ' . $e->getMessage());
            $adminError = 'The migration action could not be completed.';
        }
    }
}
if ($action !== '' && $action !== 'apply_pending_migrations') {
    require_csrf();
    $requiredCapability = admin_panel_action_capability($action);
    if ($requiredCapability === null || !admin_panel_can($user, $requiredCapability)) {
        http_response_code(403);
        exit('Access denied.');
    }
}
if ($action === 'save_product_category_template') {
    try {
        $template = save_product_category_attribute_template($pdo, $_POST, (int)$user['id']);
        audit_log('product_category_template_updated', [
            'category' => $template['category'],
            'attribute_fields' => $template['attribute_fields'],
        ]);
        $adminSuccess = 'Optional category field suggestions saved.';
    } catch (InvalidArgumentException | RuntimeException $e) {
        $adminError = $e->getMessage();
    } catch (Throwable $e) {
        error_log('Admin category template action failed: ' . $e->getMessage());
        $adminError = 'The category template could not be saved.';
    }
}
if ($action === 'update_commission') {
    try {
        $vendorId = filter_var($_POST['vendor_id'] ?? null, FILTER_VALIDATE_INT);
        $commission = filter_var($_POST['commission_percent'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($vendorId === false || $vendorId < 1 || $commission === false || $commission < 0 || $commission > 50) {
            throw new InvalidArgumentException('Choose a seller and a commission between 0 and 50 percent.');
        }
        $stmt = $pdo->prepare('UPDATE vendors SET commission_percent=? WHERE id=?');
        $stmt->execute([$commission, $vendorId]);
        if ($stmt->rowCount() === 0) {
            $existsStmt = $pdo->prepare('SELECT id FROM vendors WHERE id=?');
            $existsStmt->execute([$vendorId]);
            if (!$existsStmt->fetchColumn()) {
                throw new RuntimeException('Seller was not found.');
            }
        }
        audit_log('seller_commission_updated', ['vendor_id' => $vendorId, 'commission_percent' => $commission]);
        $adminSuccess = 'Seller commission saved.';
    } catch (InvalidArgumentException | RuntimeException $e) {
        $adminError = $e->getMessage();
    } catch (Throwable $e) {
        error_log('Admin commission action failed: ' . $e->getMessage());
        $adminError = 'The seller commission could not be saved.';
    }
}
if (in_array($action, ['create_staff', 'update_staff_role', 'suspend_staff', 'reactivate_staff'], true)) {
    try {
        $allowedStaffRoles = ['admin', 'manager', 'salesman', 'developer', 'financer'];
        if ($action === 'create_staff') {
            $name = trim((string)($_POST['name'] ?? ''));
            $email = strtolower(trim((string)($_POST['email'] ?? '')));
            $password = (string)($_POST['password'] ?? '');
            $role = (string)($_POST['role'] ?? '');
            if ($name === '' || strlen($name) > 120 || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)
                || !in_array($role, $allowedStaffRoles, true) || strlen($password) < 12 || strlen($password) > 72) {
                throw new InvalidArgumentException('Enter a valid name, email, staff role, and a 12–72 character initial password.');
            }
            $stmt = $pdo->prepare('INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,?)');
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
            audit_log('staff_account_created', ['staff_user_id' => (int)$pdo->lastInsertId(), 'role' => $role]);
            $adminSuccess = 'Staff account created. Share its initial password securely.';
        } else {
            $staffId = filter_var($_POST['staff_id'] ?? null, FILTER_VALIDATE_INT);
            if ($staffId === false || $staffId < 1 || $staffId === (int)$user['id']) {
                throw new InvalidArgumentException('Choose another valid staff account; you cannot change your own access here.');
            }
            $pdo->beginTransaction();
            $staffQuery = $pdo->prepare("SELECT id,role,status FROM users WHERE id=? AND role IN ('admin','super_admin','manager','salesman','developer','financer') FOR UPDATE");
            $staffQuery->execute([$staffId]);
            $staffAccount = $staffQuery->fetch(PDO::FETCH_ASSOC);
            if (!$staffAccount) {
                throw new RuntimeException('Staff account was not found.');
            }
            if ($action === 'update_staff_role') {
                $role = (string)($_POST['role'] ?? '');
                if (!in_array($role, $allowedStaffRoles, true)) {
                    throw new InvalidArgumentException('Choose a valid staff role.');
                }
                if (in_array((string)$staffAccount['role'], ['admin', 'super_admin'], true) && $role !== 'admin') {
                    $activeAdmins = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('admin','super_admin') AND status='active'")->fetchColumn();
                    if ($activeAdmins <= 1) {
                        throw new RuntimeException('The last active Admin account cannot be demoted.');
                    }
                }
                $stmt = $pdo->prepare('UPDATE users SET role=?,auth_version=auth_version+1 WHERE id=?');
                $stmt->execute([$role, $staffId]);
                audit_log('staff_role_updated', ['staff_user_id' => $staffId, 'role' => $role]);
                $adminSuccess = 'Staff role updated; existing sessions were revoked.';
            } elseif ($action === 'suspend_staff') {
                if (in_array((string)$staffAccount['role'], ['admin', 'super_admin'], true)) {
                    $activeAdmins = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('admin','super_admin') AND status='active'")->fetchColumn();
                    if ($activeAdmins <= 1) {
                        throw new RuntimeException('The last active Admin account cannot be suspended.');
                    }
                }
                $stmt = $pdo->prepare("UPDATE users SET status='suspended',auth_version=auth_version+1 WHERE id=? AND status='active'");
                $stmt->execute([$staffId]);
                if ($stmt->rowCount() !== 1) {
                    throw new RuntimeException('Staff account was not active or has already changed.');
                }
                audit_log('staff_account_suspended', ['staff_user_id' => $staffId]);
                $adminSuccess = 'Staff account suspended and active sessions revoked.';
            } else {
                $stmt = $pdo->prepare("UPDATE users SET status='active',auth_version=auth_version+1 WHERE id=? AND status='suspended'");
                $stmt->execute([$staffId]);
                if ($stmt->rowCount() !== 1) {
                    throw new RuntimeException('Staff account is not suspended.');
                }
                audit_log('staff_account_reactivated', ['staff_user_id' => $staffId]);
                $adminSuccess = 'Staff account reactivated.';
            }
            $pdo->commit();
        }
    } catch (InvalidArgumentException | RuntimeException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $adminError = $e->getMessage();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Admin staff action failed: ' . $e->getMessage());
        $adminError = 'The staff account could not be updated.';
    }
}
if ($action === 'save_otp_settings') {
    try {
        save_otp_provider_settings($pdo, (int)$user['id'], $_POST);
        audit_log('otp_provider_settings_updated', ['delivery_mode' => (string)($_POST['delivery_mode'] ?? '')]);
        $adminSuccess = 'OTP provider settings saved securely.';
    } catch (InvalidArgumentException | RuntimeException $e) {
        $adminError = $e->getMessage();
    } catch (Throwable $e) {
        error_log('OTP provider settings update failed: ' . $e->getMessage());
        $adminError = 'OTP provider settings could not be saved.';
    }
    if (in_array($action, ['save_delivery_zone', 'toggle_delivery_zone'], true)) {
        try {
            if (!delivery_zone_storage_exists($pdo)) {
                throw new RuntimeException('Apply migration 039 before managing delivery zones.');
            }
            if ($action === 'save_delivery_zone') {
                $zoneName = trim((string)($_POST['zone_name'] ?? ''));
                $prefix = trim((string)($_POST['pincode_prefix'] ?? ''));
                $fee = filter_var($_POST['delivery_fee'] ?? null, FILTER_VALIDATE_FLOAT);
                $thresholdInput = trim((string)($_POST['free_delivery_threshold'] ?? ''));
                $threshold = $thresholdInput === '' ? null : filter_var($thresholdInput, FILTER_VALIDATE_FLOAT);
                if ($zoneName === '' || strlen($zoneName) > 80 || !preg_match('/^\d{1,6}$/D', $prefix)
                    || $fee === false || $fee < 0 || $fee > 10000
                    || ($thresholdInput !== '' && ($threshold === false || $threshold < 1 || $threshold > 100000000))) {
                    throw new InvalidArgumentException('Enter a zone name, a 1-6 digit PIN prefix, a nonnegative fee, and an optional positive free-delivery threshold.');
                }
                $insert = $pdo->prepare(
                    'INSERT INTO delivery_zones (zone_name,pincode_prefix,delivery_fee,free_delivery_threshold) VALUES (?,?,?,?)'
                );
                $insert->execute([$zoneName, $prefix, round((float)$fee, 2), $threshold === null ? null : round((float)$threshold, 2)]);
                audit_log('delivery_zone_created', ['zone_id' => (int)$pdo->lastInsertId(), 'prefix' => $prefix]);
                $adminSuccess = 'Delivery zone saved.';
            } else {
                $zoneId = filter_var($_POST['zone_id'] ?? null, FILTER_VALIDATE_INT);
                $isActive = (string)($_POST['is_active'] ?? '');
                if ($zoneId === false || $zoneId < 1 || !in_array($isActive, ['0', '1'], true)) {
                    throw new InvalidArgumentException('Choose a valid delivery zone and status.');
                }
                $update = $pdo->prepare('UPDATE delivery_zones SET is_active=? WHERE id=?');
                $update->execute([(int)$isActive, $zoneId]);
                if ($update->rowCount() !== 1) {
                    throw new RuntimeException('The delivery zone was not found or its status did not change.');
                }
                audit_log('delivery_zone_status_changed', ['zone_id' => $zoneId, 'is_active' => (bool)$isActive]);
                $adminSuccess = 'Delivery zone status updated.';
            }
        } catch (InvalidArgumentException | RuntimeException $e) {
            $adminError = $e->getMessage();
        } catch (Throwable $e) {
            error_log('Admin delivery zone action failed: ' . $e->getMessage());
            $adminError = 'Delivery zone settings could not be saved.';
        }
    }
}
if ($action === 'import_product_url') {
    $sourceUrl = trim((string)($_POST['product_url'] ?? ''));
    try {
        $productImportPreview = product_import_parse_metadata($sourceUrl, product_import_fetch_html($sourceUrl));
        $productImportPreview['is_fetched'] = true;
        $adminSuccess = 'Details were extracted where available. Review every field and confirm product/image rights before saving.';
    } catch (InvalidArgumentException | RuntimeException $e) {
        $productImportError = $e->getMessage();
        $productImportPreview = [
            'source_url' => $sourceUrl,
            'name' => '',
            'brand' => '',
            'category' => '',
            'unit' => '',
            'short_description' => '',
            'long_description' => '',
            'price' => '',
            'mrp' => '',
            'discount_percent' => '',
            'image_url' => '',
            'image_urls' => '',
            'image_license' => '',
            'currency' => '',
            'is_fetched' => false,
        ];
    } catch (Throwable $e) {
        error_log('Product URL import failed: ' . $e->getMessage());
        $productImportError = 'The page could not be imported. Enter the product details manually below.';
        $productImportPreview = [
            'source_url' => $sourceUrl,
            'name' => '',
            'brand' => '',
            'category' => '',
            'unit' => '',
            'short_description' => '',
            'long_description' => '',
            'price' => '',
            'mrp' => '',
            'discount_percent' => '',
            'image_url' => '',
            'image_urls' => '',
            'image_license' => '',
            'currency' => '',
            'is_fetched' => false,
        ];
    }
}
if ($action === 'save_imported_catalog_item') {
    try {
        $catalogId = import_master_catalog_draft($pdo, $user, $_POST);
        $adminSuccess = 'Product saved as inactive master-catalog draft #' . $catalogId . '. Verify the source and image permission before activating it.';
    } catch (InvalidArgumentException | RuntimeException $e) {
        $productImportError = $e->getMessage();
        $productImportPreview = [
            'source_url' => (string)($_POST['product_source_url'] ?? ''),
            'name' => (string)($_POST['name'] ?? ''),
            'brand' => (string)($_POST['brand'] ?? ''),
            'category' => (string)($_POST['category'] ?? ''),
            'unit' => (string)($_POST['unit'] ?? ''),
            'short_description' => (string)($_POST['short_description'] ?? ''),
            'long_description' => (string)($_POST['long_description'] ?? ''),
            'price' => (string)($_POST['suggested_price'] ?? ''),
            'mrp' => (string)($_POST['mrp'] ?? ''),
            'discount_percent' => (string)($_POST['discount_percent'] ?? ''),
            'image_url' => (string)($_POST['image_url'] ?? ''),
            'image_urls' => (string)($_POST['image_urls'] ?? ''),
            'image_license' => (string)($_POST['image_license'] ?? ''),
            'currency' => '',
            'is_fetched' => false,
        ];
    } catch (Throwable $e) {
        error_log('Imported product draft save failed: ' . $e->getMessage());
        $productImportError = 'The imported product could not be saved. Check that migration 008 is applied.';
    }
}
if (in_array($action, ['create_coupon', 'update_coupon', 'deactivate_coupon', 'activate_coupon'], true)) {
    require_csrf();
    try {
        manage_coupon($pdo, $user, null, $action);
        $adminSuccess = match ($action) {
            'create_coupon' => 'Coupon created.',
            'update_coupon' => 'Coupon updated.',
            'activate_coupon' => 'Coupon activated.',
            default => 'Coupon deactivated.',
        };
    } catch (InvalidArgumentException | RuntimeException $e) {
        $adminError = $e->getMessage();
    } catch (Throwable $e) {
        error_log('Admin coupon action failed: ' . $e->getMessage());
        $adminError = 'The coupon could not be saved. Please try again.';
    }
}
if (in_array($action, ['create_banner', 'update_banner', 'toggle_banner', 'delete_banner'], true)) {
    require_csrf();
    try {
        manage_homepage_banner($pdo, $user, $action);
        $adminSuccess = $action === 'create_banner' ? 'Homepage banner saved.' : 'Homepage banner updated.';
    } catch (InvalidArgumentException | RuntimeException $e) {
        $adminError = $e->getMessage();
    } catch (Throwable $e) {
        error_log('Admin banner action failed: ' . $e->getMessage());
        $adminError = 'The homepage banner could not be updated.';
    }
}
if (in_array($action, ['create_master_catalog_item', 'update_master_catalog_item', 'toggle_master_catalog_item'], true)) {
    require_csrf();
    try {
        manage_master_catalog_item($pdo, $user, $action);
        $adminSuccess = $action === 'create_master_catalog_item' ? 'Master catalog item saved as configured.' : 'Master catalog item updated.';
    } catch (InvalidArgumentException | RuntimeException $e) {
        $adminError = $e->getMessage();
    } catch (Throwable $e) {
        error_log('Admin master catalog action failed: ' . $e->getMessage());
        $adminError = 'The master catalog item could not be saved.';
    }
}
if (in_array($action, ['create_admin_product', 'edit_admin_product'], true)) {
    try {
        $productId = manage_admin_product($pdo, $user, $action, $_POST, $_FILES['image_file'] ?? null);
        $adminSuccess = $action === 'create_admin_product'
            ? 'Product created for the selected store.'
            : 'Product details updated.';
    } catch (InvalidArgumentException | RuntimeException $e) {
        $adminError = $e->getMessage();
    } catch (Throwable $e) {
        error_log('Admin product action failed: ' . $e->getMessage());
        $adminError = 'The product could not be saved. Please try again.';
    }
}
if (in_array($action, ['approve_return', 'reject_return', 'approve_payout', 'reject_payout', 'mark_payout_paid', 'approve_review', 'reject_review', 'approve_vendor', 'reject_vendor', 'reopen_vendor', 'suspend_vendor', 'block_vendor', 'reactivate_vendor', 'approve_product', 'approve_seller_products', 'reject_product', 'remove_product', 'update_order', 'update_shipment', 'block_customer', 'unblock_customer', 'permanent_delete_customer', 'permanent_delete_seller'], true)) {
    require_csrf();
    try {
        $id = (int)($_POST['id'] ?? 0);
        if (!in_array($action, ['update_shipment', 'approve_seller_products'], true) && $id < 1) {
            throw new InvalidArgumentException('Choose a valid record.');
        }
        if (in_array($action, ['approve_return', 'reject_return'], true)) {
            $returnStatus = $action === 'approve_return' ? 'approved' : 'rejected';
            resolve_return_request($pdo, $id, null, (int)$user['id'], $returnStatus, trim((string)($_POST['resolution_note'] ?? '')));
            $adminSuccess = $returnStatus === 'approved' ? 'Return request approved for manual refund review.' : 'Return request rejected.';
        } elseif (in_array($action, ['approve_payout', 'reject_payout', 'mark_payout_paid'], true)) {
            $payoutReference = trim((string)($_POST['provider_reference'] ?? ''));
            $resolutionNote = trim((string)($_POST['resolution_note'] ?? ''));
            if (strlen($payoutReference) > 100 || strlen($resolutionNote) > 1000 || ($action === 'mark_payout_paid' && $payoutReference === '')) {
                throw new InvalidArgumentException('Paid payouts need a provider reference under 100 characters; notes must be under 1000 characters.');
            }
            $nextPayoutStatus = match ($action) {
                'approve_payout' => 'approved',
                'reject_payout' => 'rejected',
                default => 'paid',
            };
            $expectedPayoutStatus = $action === 'mark_payout_paid' ? 'approved' : 'pending';
            $pdo->beginTransaction();
            $payoutLock = $pdo->prepare('SELECT status FROM seller_payout_requests WHERE id=? FOR UPDATE');
            $payoutLock->execute([$id]);
            if ($payoutLock->fetchColumn() !== $expectedPayoutStatus) {
                throw new RuntimeException('This payout request is no longer in the expected queue.');
            }
            $payoutUpdate = $pdo->prepare('UPDATE seller_payout_requests SET status=?,provider_reference=?,resolution_note=?,resolved_by_user_id=?,resolved_at=NOW() WHERE id=? AND status=?');
            $payoutUpdate->execute([$nextPayoutStatus, $payoutReference !== '' ? $payoutReference : null, $resolutionNote !== '' ? $resolutionNote : null, (int)$user['id'], $id, $expectedPayoutStatus]);
            if ($payoutUpdate->rowCount() !== 1) {
                throw new RuntimeException('The payout request changed while being processed.');
            }
            $pdo->commit();
            audit_log('seller_payout_updated', ['payout_id' => $id, 'status' => $nextPayoutStatus]);
            $adminSuccess = match ($nextPayoutStatus) {
                'approved' => 'Payout request approved. Send funds through the configured provider, then record its reference.',
                'rejected' => 'Payout request rejected.',
                default => 'Payout marked paid with the provider reference.',
            };
        } elseif (in_array($action, ['approve_review', 'reject_review'], true)) {
            $pdo->beginTransaction();
            $reviewLock = $pdo->prepare('SELECT product_id,status FROM product_reviews WHERE id=? FOR UPDATE');
            $reviewLock->execute([$id]);
            $review = $reviewLock->fetch(PDO::FETCH_ASSOC);
            if (!$review || $review['status'] !== 'pending') {
                throw new RuntimeException('This product review is no longer pending.');
            }
            $reviewStatus = $action === 'approve_review' ? 'approved' : 'rejected';
            $reviewUpdate = $pdo->prepare('UPDATE product_reviews SET status=? WHERE id=? AND status=\'pending\'');
            $reviewUpdate->execute([$reviewStatus, $id]);
            $ratingStmt = $pdo->prepare("SELECT COALESCE(AVG(rating),0),COUNT(*) FROM product_reviews WHERE product_id=? AND status='approved'");
            $ratingStmt->execute([(int)$review['product_id']]);
            [$ratingAverage, $ratingCount] = $ratingStmt->fetch(PDO::FETCH_NUM);
            $productRatingUpdate = $pdo->prepare('UPDATE products SET rating_avg=?,review_count=? WHERE id=?');
            $productRatingUpdate->execute([$ratingAverage, $ratingCount, (int)$review['product_id']]);
            $pdo->commit();
            audit_log('product_review_moderated', ['review_id' => $id, 'status' => $reviewStatus]);
            $adminSuccess = $reviewStatus === 'approved' ? 'Product review approved.' : 'Product review rejected.';
        } elseif ($action === 'block_customer') {
            $stmt = $pdo->prepare("UPDATE users SET status='blocked' WHERE id=? AND role='customer' AND status='active'");
            $stmt->execute([$id]);
            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException('Customer was not found or is already blocked.');
            }
            $adminSuccess = 'Customer account blocked.';
        } elseif ($action === 'unblock_customer') {
            $stmt = $pdo->prepare("UPDATE users SET status='active' WHERE id=? AND role='customer' AND status IN ('blocked','suspended')");
            $stmt->execute([$id]);
            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException('Customer was not found or is already active.');
            }
            $adminSuccess = 'Customer account reactivated.';
        } elseif ($action === 'permanent_delete_customer') {
            permanently_delete_customer_by_admin($pdo, $id, (int)$user['id']);
            $adminSuccess = 'Customer account permanently deleted and personal data anonymized.';
        } elseif ($action === 'permanent_delete_seller') {
            permanently_delete_seller_by_admin($pdo, $id, (int)$user['id']);
            $adminSuccess = 'Seller account permanently deleted and listings/personal data removed.';
        } elseif ($action === 'update_shipment') {
            $shipmentId = filter_var($_POST['shipment_id'] ?? null, FILTER_VALIDATE_INT);
            $nextStatus = (string)($_POST['shipment_status'] ?? '');
            $trackingId = trim((string)($_POST['tracking_id'] ?? ''));
            $trackingNote = trim((string)($_POST['tracking_note'] ?? ''));
            $shipmentTransitions = [
                'order_placed' => ['dispatched'],
                'dispatched' => ['shipped'],
                'shipped' => ['out_for_delivery'],
                'out_for_delivery' => ['delivered'],
            ];
            if ($shipmentId === false || $shipmentId < 1 || strlen($trackingId) > 100 || strlen($trackingNote) > 1000) {
                throw new InvalidArgumentException('Enter a valid shipment and tracking details.');
            }
            $pdo->beginTransaction();
            $shipmentOrderLookup = $pdo->prepare('SELECT order_id FROM order_shipments WHERE id=?');
            $shipmentOrderLookup->execute([$shipmentId]);
            $shipmentOrderId = $shipmentOrderLookup->fetchColumn();
            if (!$shipmentOrderId) {
                throw new RuntimeException('Shipment was not found.');
            }
            $parentOrderLock = $pdo->prepare('SELECT id FROM orders WHERE id=? FOR UPDATE');
            $parentOrderLock->execute([(int)$shipmentOrderId]);
            if (!$parentOrderLock->fetchColumn()) {
                throw new RuntimeException('The order for this shipment could not be found.');
            }
            $shipmentLock = $pdo->prepare('SELECT id,order_id,status FROM order_shipments WHERE id=? FOR UPDATE');
            $shipmentLock->execute([$shipmentId]);
            $shipment = $shipmentLock->fetch(PDO::FETCH_ASSOC);
            if (!$shipment || !in_array($nextStatus, $shipmentTransitions[$shipment['status']] ?? [], true)) {
                throw new RuntimeException('This shipment transition is not allowed.');
            }
            $timestampColumn = [
                'dispatched' => 'dispatched_at',
                'shipped' => 'shipped_at',
                'out_for_delivery' => 'out_for_delivery_at',
                'delivered' => 'delivered_at',
            ][$nextStatus];
            $updateShipment = $pdo->prepare("UPDATE order_shipments SET status=?,tracking_id=?,tracking_note=?,{$timestampColumn}=NOW() WHERE id=?");
            $updateShipment->execute([$nextStatus, $trackingId !== '' ? $trackingId : null, $trackingNote !== '' ? $trackingNote : null, $shipmentId]);
            $insertEvent = $pdo->prepare('INSERT INTO order_shipment_events (shipment_id,status,tracking_id,note,changed_by_user_id) VALUES (?,?,?,?,?)');
            $insertEvent->execute([$shipmentId, $nextStatus, $trackingId !== '' ? $trackingId : null, $trackingNote !== '' ? $trackingNote : null, (int)$user['id']]);
            if ($nextStatus === 'delivered') {
                $remainingShipments = $pdo->prepare("SELECT COUNT(*) FROM order_shipments WHERE order_id=? AND status NOT IN ('delivered','cancelled','returned','refunded')");
                $remainingShipments->execute([(int)$shipment['order_id']]);
                if ((int)$remainingShipments->fetchColumn() === 0) {
                    $completeOrder = $pdo->prepare("UPDATE orders SET order_status='delivered' WHERE id=? AND order_status NOT IN ('cancelled','returned','refunded')");
                    $completeOrder->execute([(int)$shipment['order_id']]);
                }
            }
            $pdo->commit();
            $adminSuccess = 'Shipment tracking updated.';
        } elseif ($action === 'update_order') {
            $nextStatus = strtolower(trim((string)($_POST['order_status'] ?? '')));
            $transitions = [
                'placed' => ['confirmed', 'cancelled'],
                'confirmed' => ['packed', 'cancelled'],
                'packed' => ['shipped', 'cancelled'],
                'shipped' => ['delivered'],
            ];
            $pdo->beginTransaction();
            $orderStmt = $pdo->prepare('SELECT order_status,payment_status,order_number,email,user_id FROM orders WHERE id=? FOR UPDATE');
            $orderStmt->execute([$id]);
            $order = $orderStmt->fetch(PDO::FETCH_ASSOC);
            if (!$order || !in_array($nextStatus, $transitions[$order['order_status']] ?? [], true)) {
                throw new RuntimeException('This order status transition is not allowed.');
            }
            if ($nextStatus === 'cancelled' && $order['payment_status'] === 'paid') {
                throw new RuntimeException('Paid orders require a refund review before cancellation.');
            }
            if ($nextStatus === 'cancelled') {
                $shipmentStmt = $pdo->prepare('SELECT id,status FROM order_shipments WHERE order_id=? FOR UPDATE');
                $shipmentStmt->execute([$id]);
                $shipments = $shipmentStmt->fetchAll(PDO::FETCH_ASSOC);
                if (!$shipments) {
                    throw new RuntimeException('Shipment data is unavailable; this order cannot be cancelled.');
                }
                foreach ($shipments as $shipment) {
                    if ($shipment['status'] !== 'order_placed') {
                        throw new RuntimeException('A dispatched shipment cannot be cancelled from order management.');
                    }
                }
                $itemsStmt = $pdo->prepare('SELECT product_id,quantity FROM order_items WHERE order_id=?');
                $itemsStmt->execute([$id]);
                $restoreStock = $pdo->prepare('UPDATE products SET stock=stock+? WHERE id=?');
                foreach ($itemsStmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
                    $restoreStock->execute([(int)$item['quantity'], (int)$item['product_id']]);
                    if ($restoreStock->rowCount() !== 1) {
                        throw new RuntimeException('Product stock could not be restored for the cancelled order.');
                    }
                }
            }
            $updateOrder = $pdo->prepare('UPDATE orders SET order_status=? WHERE id=? AND order_status=?');
            $updateOrder->execute([$nextStatus, $id, $order['order_status']]);
            if ($updateOrder->rowCount() !== 1) {
                throw new RuntimeException('Order status changed while this action was being processed.');
            }
            if ($nextStatus === 'cancelled') {
                $cancelShipment = $pdo->prepare("UPDATE order_shipments SET status='cancelled' WHERE id=? AND status='order_placed'");
                $insertShipmentEvent = $pdo->prepare("INSERT INTO order_shipment_events (shipment_id,status,changed_by_user_id) VALUES (?,'cancelled',?)");
                foreach ($shipments as $shipment) {
                    $cancelShipment->execute([(int)$shipment['id']]);
                    if ($cancelShipment->rowCount() !== 1) {
                        throw new RuntimeException('Shipment status changed while cancellation was being processed.');
                    }
                    $insertShipmentEvent->execute([(int)$shipment['id'], (int)$user['id']]);
                }
            }
            $pdo->commit();
            $adminSuccess = send_order_status_email((string)$order['email'], (string)$order['order_number'], $nextStatus, isset($order['user_id']) ? (int)$order['user_id'] : null)
                ? 'Order status updated.'
                : 'Order status updated, but the customer email notification could not be sent.';
        } elseif ($action === 'approve_vendor') {
            $pdo->beginTransaction();
            $vendorStmt = $pdo->prepare("SELECT user_id FROM vendors WHERE id=? AND status='pending' FOR UPDATE");
            $vendorStmt->execute([$id]);
            $userId = $vendorStmt->fetchColumn();
            if (!$userId) {
                throw new RuntimeException('This seller application is no longer pending.');
            }
            $updateVendor = $pdo->prepare("UPDATE vendors SET status='approved' WHERE id=? AND status='pending'");
            $updateVendor->execute([$id]);
            $updateUser = $pdo->prepare("UPDATE users SET role='seller' WHERE id=? AND role IN ('customer','seller')");
            $updateUser->execute([(int)$userId]);
            $pdo->commit();
            $adminSuccess = 'Seller approved.';
        } elseif ($action === 'reject_vendor') {
            $stmt = $pdo->prepare("UPDATE vendors SET status='rejected' WHERE id=? AND status='pending'");
            $stmt->execute([$id]);
            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException('Seller application was not pending review.');
            }
            $adminSuccess = 'Seller application rejected.';
        } elseif ($action === 'reopen_vendor') {
            $stmt = $pdo->prepare("UPDATE vendors SET status='pending' WHERE id=? AND status='rejected'");
            $stmt->execute([$id]);
            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException('Rejected seller application was not found.');
            }
            $adminSuccess = 'Seller application returned to the review queue.';
        } elseif (in_array($action, ['suspend_vendor', 'block_vendor'], true)) {
            $pdo->beginTransaction();
            $vendorStmt = $pdo->prepare("SELECT user_id FROM vendors WHERE id=? AND status IN ('pending','approved') FOR UPDATE");
            $vendorStmt->execute([$id]);
            $vendorUserId = $vendorStmt->fetchColumn();
            if (!$vendorUserId) {
                throw new RuntimeException('Seller was not found or is already inactive.');
            }
            $vendorUpdate = $pdo->prepare("UPDATE vendors SET status='suspended' WHERE id=? AND status IN ('pending','approved')");
            $vendorUpdate->execute([$id]);
            $accountStatus = $action === 'block_vendor' ? 'blocked' : 'suspended';
            $userUpdate = $pdo->prepare('UPDATE users SET status=? WHERE id=?');
            $userUpdate->execute([$accountStatus, (int)$vendorUserId]);
            $pdo->commit();
            $adminSuccess = $action === 'block_vendor' ? 'Seller account blocked.' : 'Seller suspended.';
        } elseif ($action === 'reactivate_vendor') {
            $pdo->beginTransaction();
            $vendorStmt = $pdo->prepare("SELECT user_id FROM vendors WHERE id=? AND status='suspended' FOR UPDATE");
            $vendorStmt->execute([$id]);
            $vendorUserId = $vendorStmt->fetchColumn();
            if (!$vendorUserId) {
                throw new RuntimeException('Suspended seller was not found.');
            }
            $userUpdate = $pdo->prepare("UPDATE users SET status='active' WHERE id=? AND status IN ('active','suspended','blocked')");
            $userUpdate->execute([(int)$vendorUserId]);
            $vendorUpdate = $pdo->prepare("UPDATE vendors SET status='pending' WHERE id=? AND status='suspended'");
            $vendorUpdate->execute([$id]);
            if ($vendorUpdate->rowCount() !== 1) {
                throw new RuntimeException('Seller status changed while reactivation was being processed.');
            }
            $pdo->commit();
            $adminSuccess = 'Seller reactivated and returned to the review queue.';
        } elseif ($action === 'approve_seller_products') {
            $bulkVendorId = filter_var($_POST['vendor_id'] ?? null, FILTER_VALIDATE_INT);
            if ($bulkVendorId === false || $bulkVendorId < 1 || (string)($_POST['confirm_bulk_approve'] ?? '') !== '1') {
                throw new InvalidArgumentException('Choose an approved seller and confirm that you reviewed its pending products.');
            }
            $pdo->beginTransaction();
            $vendorLock = $pdo->prepare("SELECT shop_name FROM vendors WHERE id=? AND status='approved' FOR UPDATE");
            $vendorLock->execute([$bulkVendorId]);
            $bulkVendorName = $vendorLock->fetchColumn();
            if (!is_string($bulkVendorName) || $bulkVendorName === '') {
                throw new RuntimeException('The selected seller is not approved.');
            }
            $pendingProductIds = $pdo->prepare("SELECT id FROM products WHERE vendor_id=? AND status='pending' ORDER BY id FOR UPDATE");
            $pendingProductIds->execute([$bulkVendorId]);
            $pendingIds = array_map('intval', $pendingProductIds->fetchAll(PDO::FETCH_COLUMN));
            if (!$pendingIds) {
                throw new RuntimeException('This seller has no pending products to approve.');
            }
            if (count($pendingIds) > 250) {
                throw new InvalidArgumentException('Review and approve no more than 250 products in one batch.');
            }
            $approveProducts = $pdo->prepare("UPDATE products SET status='approved' WHERE vendor_id=? AND status='pending' AND EXISTS (SELECT 1 FROM vendors WHERE vendors.id=? AND vendors.status='approved')");
            $approveProducts->execute([$bulkVendorId, $bulkVendorId]);
            if ($approveProducts->rowCount() !== count($pendingIds)) {
                throw new RuntimeException('The pending product count changed during approval. Review the queue and try again.');
            }
            $pdo->commit();
            $adminSuccess = count($pendingIds) . ' product(s) approved and published for ' . $bulkVendorName . '.';
        } elseif ($action === 'approve_product') {
            $stmt = $pdo->prepare("UPDATE products SET status='approved' WHERE id=? AND status='pending' AND EXISTS (SELECT 1 FROM vendors WHERE vendors.id=products.vendor_id AND vendors.status='approved')");
            $stmt->execute([$id]);
            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException('Product is not pending review or its seller is not approved.');
            }
            $adminSuccess = 'Product approved and published.';
        } elseif ($action === 'reject_product') {
            $stmt = $pdo->prepare("UPDATE products SET status='rejected' WHERE id=? AND status='pending'");
            $stmt->execute([$id]);
            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException('Product was not pending review.');
            }
            $adminSuccess = 'Product rejected.';
        } else {
            $stmt = $pdo->prepare("UPDATE products SET status='deleted',deleted_at=NOW(),variant_group_key=NULL,variant_label=NULL WHERE id=? AND status<>'deleted'");
            $stmt->execute([$id]);
            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException('Product was not found or is already removed.');
            }
            $adminSuccess = 'Product removed.';
        }
        $auditRecordId = match ($action) {
            'update_shipment' => $shipmentId,
            'approve_seller_products' => $bulkVendorId,
            default => $id,
        };
        audit_log('admin_action', ['action' => $action, 'record_id' => $auditRecordId]);
    } catch (Throwable $e) {
        if ($pdo && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e instanceof InvalidArgumentException || $e instanceof RuntimeException) {
            $adminError = $e->getMessage();
        } else {
            error_log('Admin action failed: ' . $e->getMessage());
            $adminError = 'The requested action could not be completed. Please try again.';
        }
    }
}

try {
    $activeSellerStmt = $pdo->query("SELECT COUNT(*) FROM vendors WHERE status='approved'");
    $activeSellerCount = (int)$activeSellerStmt->fetchColumn();
    $pendingSellerStmt = $pdo->query("SELECT COUNT(*) FROM vendors WHERE status='pending'");
    $pendingSellerCount = (int)$pendingSellerStmt->fetchColumn();
    $productCountStmt = $pdo->query("SELECT COUNT(*) FROM products WHERE status='approved'");
    $productCount = (int)$productCountStmt->fetchColumn();
    $orderCountStmt = $pdo->query('SELECT COUNT(*) FROM orders');
    $orderCount = (int)$orderCountStmt->fetchColumn();
    $customerCountStmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'");
    $customerCount = (int)$customerCountStmt->fetchColumn();
    $gmvStmt = $pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid'");
    $paidGmv = (float)$gmvStmt->fetchColumn();

    $sellers = $pdo->query("SELECT v.id,v.shop_name,v.status,v.commission_percent,u.name,u.email FROM vendors v INNER JOIN users u ON u.id=v.user_id WHERE v.status IN ('pending','approved','suspended','rejected') ORDER BY (v.status='pending') DESC,v.created_at DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
    $sellerBankAccounts = $pdo->query('SELECT b.vendor_id,b.encrypted_details,b.updated_at,v.shop_name,u.name AS seller_name FROM vendor_bank_accounts b INNER JOIN vendors v ON v.id=b.vendor_id INNER JOIN users u ON u.id=v.user_id ORDER BY b.updated_at DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC);
    $products = $pdo->query("SELECT p.id,p.sku,p.name,p.category,p.description,p.price,p.mrp,p.stock,p.unit,p.image_url,p.status,p.vendor_id,p.ingredients,p.allergen_information,p.storage_instructions,v.shop_name FROM products p INNER JOIN vendors v ON v.id=p.vendor_id WHERE p.status='pending' ORDER BY p.created_at ASC LIMIT 250")->fetchAll(PDO::FETCH_ASSOC);
    $pendingProductVendors = $pdo->query("SELECT v.id,v.shop_name,COUNT(p.id) AS pending_count FROM vendors v INNER JOIN products p ON p.vendor_id=v.id WHERE v.status='approved' AND p.status='pending' GROUP BY v.id,v.shop_name ORDER BY v.shop_name LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
    if ($activeAdminTab === 'seller-applications' && $adminCan('manage_sellers')) {
        $sellerDispatchScores = $pdo->query(
            "SELECT v.id AS vendor_id,v.shop_name,
                    SUM(CASE WHEN s.dispatched_at IS NOT NULL THEN 1 ELSE 0 END) AS dispatched_count,
                    SUM(CASE WHEN s.dispatched_at IS NOT NULL AND s.dispatched_at>DATE_ADD(o.created_at,INTERVAL 24 HOUR) THEN 1 ELSE 0 END) AS late_count,
                    SUM(CASE WHEN s.status='order_placed' AND o.created_at<DATE_SUB(NOW(),INTERVAL 24 HOUR) THEN 1 ELSE 0 END) AS overdue_count
             FROM vendors v
             INNER JOIN order_shipments s ON s.vendor_id=v.id
             INNER JOIN orders o ON o.id=s.order_id
             WHERE o.created_at>=DATE_SUB(NOW(),INTERVAL 90 DAY)
               AND s.status NOT IN ('cancelled','returned','refunded')
             GROUP BY v.id,v.shop_name
             ORDER BY late_count DESC,overdue_count DESC,v.shop_name"
        )->fetchAll(PDO::FETCH_ASSOC);
    }
    if ($activeAdminTab === 'products' && $adminCan('manage_products')) {
        $productStatusSql = $adminProductStatus === 'all' ? '' : ' WHERE p.status=?';
        $productCountStmt = $pdo->prepare('SELECT COUNT(*) FROM products p' . $productStatusSql);
        $productCountStmt->execute($adminProductStatus === 'all' ? [] : [$adminProductStatus]);
        $adminProductCount = (int)$productCountStmt->fetchColumn();
        $adminProductPageCount = max(1, (int)ceil($adminProductCount / $adminProductPageSize));
        $adminProductPage = min($adminProductPage, $adminProductPageCount);
        $productOffset = ($adminProductPage - 1) * $adminProductPageSize;
        $productRowsStmt = $pdo->prepare('SELECT p.id,p.vendor_id,p.master_catalog_id,p.sku,p.brand,p.name,p.category,p.description,p.price,p.mrp,p.stock,p.unit,p.image_url,p.ingredients,p.allergen_information,p.storage_instructions,p.status,v.shop_name,v.status AS vendor_status FROM products p LEFT JOIN vendors v ON v.id=p.vendor_id' . $productStatusSql . ' ORDER BY p.id DESC LIMIT ? OFFSET ?');
        $productParams = $adminProductStatus === 'all' ? [] : [$adminProductStatus];
        foreach ($productParams as $index => $productParam) {
            $productRowsStmt->bindValue($index + 1, $productParam, PDO::PARAM_STR);
        }
        $productRowsStmt->bindValue(count($productParams) + 1, $adminProductPageSize, PDO::PARAM_INT);
        $productRowsStmt->bindValue(count($productParams) + 2, $productOffset, PDO::PARAM_INT);
        $productRowsStmt->execute();
        $adminProducts = $productRowsStmt->fetchAll(PDO::FETCH_ASSOC);
        $adminProductVendors = $pdo->query("SELECT id,shop_name,status FROM vendors WHERE status='approved' ORDER BY shop_name")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($adminProductVendors as $productVendor) {
            if (strcasecmp((string)$productVendor['shop_name'], 'ali enterprises') === 0) {
                $adminProductDefaultVendorId = (int)$productVendor['id'];
                break;
            }
        }
        $adminProductCatalogItems = $pdo->query('SELECT id,name,brand,category,description,unit,suggested_price,mrp,image_url FROM master_product_catalog WHERE is_active=1 ORDER BY category,name LIMIT 250')->fetchAll(PDO::FETCH_ASSOC);
    }
    $orders = $pdo->query('SELECT s.id AS shipment_id,s.status AS shipment_status,s.tracking_id,o.id AS order_id,o.order_number,o.customer_name,o.mobile,o.total,o.discount_amount,o.coupon_code,o.payment_method,o.payment_reference,o.payment_status,o.created_at,v.shop_name FROM order_shipments s INNER JOIN orders o ON o.id=s.order_id INNER JOIN vendors v ON v.id=s.vendor_id ORDER BY o.created_at DESC LIMIT 50')->fetchAll(PDO::FETCH_ASSOC);
    $customers = $pdo->query("SELECT id,name,email,mobile,status,created_at FROM users WHERE role='customer' ORDER BY created_at DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
    $couponRows = $pdo->query('SELECT c.id,c.code,c.discount_type,c.discount_value,c.min_order,c.max_discount,c.starts_on,c.expires_on,c.usage_limit,c.used_count,c.is_active,v.shop_name FROM coupons c LEFT JOIN vendors v ON v.id=c.vendor_id ORDER BY c.created_at DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC);
    $returnRequests = $pdo->query("SELECT r.id,r.order_id,r.vendor_id,r.reason,r.status,r.created_at,o.order_number,o.customer_name,v.shop_name FROM return_requests r INNER JOIN orders o ON o.id=r.order_id INNER JOIN vendors v ON v.id=r.vendor_id ORDER BY (r.status='pending') DESC,r.created_at DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
    $payoutRequests = $pdo->query("SELECT p.id,p.vendor_id,p.amount,p.status,p.created_at,v.shop_name,u.name AS seller_name FROM seller_payout_requests p INNER JOIN vendors v ON v.id=p.vendor_id INNER JOIN users u ON u.id=p.requested_by_user_id ORDER BY (p.status='pending') DESC,(p.status='approved') DESC,p.created_at DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
    $pendingReviews = $pdo->query("SELECT r.id,r.rating,r.title,r.comment,r.created_at,p.name AS product_name,u.name AS customer_name FROM product_reviews r INNER JOIN products p ON p.id=r.product_id INNER JOIN users u ON u.id=r.user_id WHERE r.status='pending' ORDER BY r.created_at ASC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
    $bannerPage = filter_var($_GET['banner_page'] ?? 1, FILTER_VALIDATE_INT);
    $bannerPage = $bannerPage !== false && $bannerPage > 0 ? $bannerPage : 1;
    $bannerPageSize = 30;
    $bannerTotalCount = (int)$pdo->query('SELECT COUNT(*) FROM homepage_banners')->fetchColumn();
    $bannerPageCount = max(1, (int)ceil($bannerTotalCount / $bannerPageSize));
    $bannerPage = min($bannerPage, $bannerPageCount);
    $bannerOffset = ($bannerPage - 1) * $bannerPageSize;
    $bannerQuery = $pdo->prepare('SELECT id,title,image_url,link_url,sort_order,is_active FROM homepage_banners ORDER BY sort_order,id DESC LIMIT ? OFFSET ?');
    $bannerQuery->bindValue(1, $bannerPageSize, PDO::PARAM_INT);
    $bannerQuery->bindValue(2, $bannerOffset, PDO::PARAM_INT);
    $bannerQuery->execute();
    $banners = $bannerQuery->fetchAll(PDO::FETCH_ASSOC);
    $masterCatalogItems = $pdo->query('SELECT id,name,brand,category,short_description,description,image_gallery_json,unit,suggested_price,mrp,image_url,product_source_url,image_source_url,image_license,is_active FROM master_product_catalog ORDER BY category,name LIMIT 250')->fetchAll(PDO::FETCH_ASSOC);
    $catalogWorkbookPreview = null;
    $catalogWorkbookPreviewError = '';
    if ($activeAdminTab === 'master-catalog' && $adminCan('manage_catalog')) {
        $previewPath = dirname(__DIR__, 2) . '/bug-fix/fixtures/catalog-110-preview.json';
        if (!is_file($previewPath) || !is_readable($previewPath)) {
            $catalogWorkbookPreviewError = 'The read-only workbook preview fixture is unavailable.';
        } else {
            $previewJson = file_get_contents($previewPath);
            if ($previewJson === false) {
                $catalogWorkbookPreviewError = 'The read-only workbook preview fixture could not be read.';
            } else {
                try {
                    $previewData = json_decode($previewJson, true, 512, JSON_THROW_ON_ERROR);
                    $previewProducts = $previewData['products'] ?? null;
                    $previewCategories = $previewData['categories'] ?? null;
                    if (!is_array($previewProducts) || count($previewProducts) !== 110
                        || !is_array($previewCategories) || count($previewCategories) !== 22) {
                        throw new UnexpectedValueException('Unexpected workbook preview shape.');
                    }
                    foreach ($previewProducts as $previewProduct) {
                        if (!is_array($previewProduct) || ($previewProduct['is_active'] ?? null) !== 0
                            || !isset($previewProduct['category'], $previewProduct['sku'])) {
                            throw new UnexpectedValueException('Workbook preview contains an active or invalid item.');
                        }
                    }
                    $catalogWorkbookPreview = $previewData;
                } catch (JsonException | UnexpectedValueException $e) {
                    error_log('Admin workbook preview failed validation: ' . $e->getMessage());
                    $catalogWorkbookPreviewError = 'The read-only workbook preview failed validation.';
                }
            }
        }
    }
    $auditLogs = $pdo->query('SELECT a.id,a.actor_user_id,a.event,a.context_json,a.created_at,u.name AS actor_name FROM audit_logs a LEFT JOIN users u ON u.id=a.actor_user_id ORDER BY a.id DESC LIMIT 50')->fetchAll(PDO::FETCH_ASSOC);
    $cashfreeTransactions = [];
    $cashfreeReconciliationOrders = [];
    if ($activeAdminTab === 'payment-transactions' && $adminCan('view_financials')) {
        try {
            if ($cashfreeReconciliationReady) {
                $cashfreeReconciliationOrders = $pdo->query(
                    "SELECT o.id,o.order_number,o.customer_name,o.total,o.payment_status,o.order_status,
                        (SELECT COUNT(*) FROM cashfree_payment_transactions t WHERE t.order_id=o.id) AS transaction_count,
                        (SELECT COALESCE(SUM(t.is_captured=1),0) FROM cashfree_payment_transactions t WHERE t.order_id=o.id) AS captured_count,
                        (SELECT COALESCE(SUM(t.payment_status='SUCCESS' AND t.payment_currency='INR' AND t.is_captured=1 AND ROUND(t.payment_amount,2)=ROUND(o.total,2)),0) FROM cashfree_payment_transactions t WHERE t.order_id=o.id) AS matching_capture_count,
                        (SELECT MAX(t.recorded_at) FROM cashfree_payment_transactions t WHERE t.order_id=o.id) AS latest_transaction_at
                     FROM orders o
                     WHERE o.payment_method='cashfree'
                     ORDER BY o.created_at DESC
                     LIMIT 200"
                )->fetchAll(PDO::FETCH_ASSOC);
            }
            $cashfreeTransactions = $pdo->query('SELECT t.cf_payment_id,t.payment_status,t.payment_amount,t.payment_currency,t.payment_group,t.is_captured,t.payment_time,t.payment_completion_time,t.recorded_at,o.order_number,o.customer_name FROM cashfree_payment_transactions t INNER JOIN orders o ON o.id=t.order_id ORDER BY t.recorded_at DESC,t.id DESC LIMIT 200')->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log('Admin Cashfree transaction lookup failed: ' . $e->getMessage());
            $cashfreeTransactionsError = 'Payment transaction history is unavailable. Verify migration 011 is applied.';
        }
    }
    $staffRows = [];
    $otpSettings = default_otp_provider_settings();
    $emailDeliveryReady = false;
    $smsDeliveryReady = false;
    $otpSettingsError = '';
    if ($isTopAdmin) {
        $staffRows = $pdo->query("SELECT id,name,email,role,status FROM users WHERE role IN ('admin','super_admin','manager','salesman','developer','financer') ORDER BY role,name LIMIT 200")->fetchAll(PDO::FETCH_ASSOC);
        try {
            $otpSettings = otp_provider_settings($pdo);
            $emailDeliveryReady = email_delivery_configured();
            $smsDeliveryReady = sms_delivery_configured();
        } catch (Throwable $e) {
            error_log('OTP provider settings lookup failed: ' . $e->getMessage());
            $otpSettingsError = 'OTP settings could not be decrypted/read. Verify the encryption key and migration.';
        }
    }
} catch (Throwable $e) {
    error_log('Admin dashboard lookup failed: ' . $e->getMessage());
    $adminError = 'Admin dashboard data is temporarily unavailable.';
    $activeSellerCount = 0;
    $pendingSellerCount = 0;
    $productCount = 0;
    $orderCount = 0;
    $customerCount = 0;
    $paidGmv = 0;
    $sellers = [];
    $sellerBankAccounts = [];
    $products = [];
    $pendingProductVendors = [];
    $orders = [];
    $customers = [];
    $couponRows = [];
    $returnRequests = [];
    $payoutRequests = [];
    $pendingReviews = [];
    $banners = [];
    $bannerPage = 1;
    $bannerPageCount = 1;
    $bannerTotalCount = 0;
    $masterCatalogItems = [];
    $auditLogs = [];
    $cashfreeTransactions = [];
    $cashfreeReconciliationOrders = [];
    $staffRows = [];
    $otpSettings = default_otp_provider_settings();
    $emailDeliveryReady = false;
    $smsDeliveryReady = false;
    $otpSettingsError = 'Admin settings are temporarily unavailable.';
}
$adminOrderDeliveryPreferences = [];
$adminOrderDeliveryPreferencesError = '';
if ($activeAdminTab === 'orders' && $orders) {
    try {
        $adminOrderDeliveryPreferences = order_delivery_preferences_map($pdo, array_column($orders, 'order_id'));
    } catch (Throwable $e) {
        error_log('Admin order delivery preference lookup failed: ' . $e->getMessage());
        $adminOrderDeliveryPreferencesError = $e instanceof PDOException && order_delivery_preferences_table_missing($e)
            ? 'Gift messages and preferred dates are unavailable until migration 021 is applied.'
            : 'Gift messages and preferred dates are temporarily unavailable.';
    }
}
$migrationStatuses = [];
$migrationStatusError = '';
if ($activeAdminTab === 'database-migrations' && $isTopAdmin) {
    try {
        $migrationStatuses = admin_migration_statuses($pdo);
    } catch (Throwable $e) {
        error_log('Admin migration status load failed: ' . $e->getMessage());
        $migrationStatusError = 'Migration status could not be loaded.';
    }
}
if ($activeAdminTab === 'delivery-zones' && $isTopAdmin) {
    try {
        if (!delivery_zone_storage_exists($pdo)) {
            throw new RuntimeException('Apply migration 039 before managing delivery zones.');
        }
        $deliveryZones = $pdo->query(
            'SELECT id,zone_name,pincode_prefix,delivery_fee,free_delivery_threshold,is_active FROM delivery_zones ORDER BY pincode_prefix'
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        error_log('Admin delivery zones could not be loaded: ' . $e->getMessage());
        $deliveryZonesError = $e->getMessage();
    }
}
if ($activeAdminTab === 'product-moderation' && $adminCan('manage_products')) {
    try {
        $duplicateProductCandidates = product_duplicate_review_candidates($pdo);
    } catch (Throwable $e) {
        error_log('Potential duplicate product review failed: ' . $e->getMessage());
        $duplicateProductReviewError = 'Potential duplicate listings could not be loaded.';
    }
}
?>
<section class="panel-page admin-panel"><div class="container panel-layout">
<details class="panel-sidebar panel-sidebar-drawer" open><summary><?= esc(app_translate('Admin Panel navigation')) ?></summary>
<strong><?= esc(app_translate('Admin Panel')) ?></strong>
<?php foreach ($adminMenuSections as $sectionLabel => $sectionTabs): ?>
<?php $visibleSectionTabs = array_values(array_filter($sectionTabs, $adminTabAllowed)); ?>
<?php if ($visibleSectionTabs): ?>
<details class="admin-menu-section" open>
<summary><?= esc(app_translate($sectionLabel)) ?></summary>
<?php foreach ($visibleSectionTabs as $tab): ?>
<?php [$label, $capability] = $adminTabs[$tab]; ?>
<a data-admin-nav-link href="<?= esc(app_url('admin-dashboard', ['tab' => $tab])) ?>"<?= $activeAdminTab === $tab ? ' class="active" aria-current="page"' : '' ?>><?= esc(app_translate($label)) ?></a>
<?php endforeach; ?>
</details>
<?php endif; ?>
<?php endforeach; ?>
<?php if ($adminCan('manage_support')): ?><a data-admin-nav-link href="<?= esc(app_url('support')) ?>"><?= esc(app_translate('Support inbox')) ?></a><?php endif; ?>
<?php if (in_array((string)($user['role'] ?? ''), ['admin', 'super_admin'], true)): ?><a data-admin-nav-link href="<?= esc(app_url('', ['page' => 'content-manager'])) ?>"><?= esc(app_translate('Page content')) ?></a><?php endif; ?>
<?php if ($adminCan('view_audit')): ?><a data-admin-nav-link href="<?= esc(app_url('', ['page' => 'link-watchdog'])) ?>"><?= esc(app_translate('Link Watchdog')) ?></a><?php endif; ?>
<?php if ($adminCan('export_orders')): ?><a href="<?= esc(app_url('admin-dashboard', ['export' => 'orders'])) ?>"><?= esc(app_translate('Export orders CSV')) ?></a><?php endif; ?>
</details>
<main id="admin-content" data-active-admin-tab="<?= esc($activeAdminTab) ?>"><div class="panel-heading"><div><p><?= esc(app_translate('Marketplace control')) ?></p><h1><?= esc(app_translate($adminTabs[$activeAdminTab][0])) ?></h1></div><div><a class="button ghost" href="<?= esc(app_url('account')) ?>"><?= esc(app_translate('Edit profile')) ?></a><?php if ($adminCan('export_orders')): ?> <a class="button primary" href="<?= esc(app_url('admin-dashboard', ['export' => 'orders'])) ?>"><?= esc(app_translate('Export orders CSV')) ?></a><?php endif; ?></div></div>
<?php if ($adminError): ?><p class="form-error" role="alert"><?= esc(app_translate($adminError)) ?></p><?php endif; ?>
<?php if ($adminSuccess): ?><p class="form-success" role="status"><?= esc(app_translate($adminSuccess)) ?></p><?php endif; ?>
<?php if ($activeAdminTab === 'overview'): ?>
<?php if ($adminCan('manage_sellers') || $adminCan('manage_products') || $adminCan('manage_orders') || $adminCan('manage_customers') || $adminCan('view_financials')): ?>
<div class="stat-grid">
<?php if ($adminCan('manage_sellers')): ?><article><span><?= esc(app_translate('Active sellers')) ?></span><strong><?= $activeSellerCount ?></strong><small><?= sprintf(app_translate('%d pending'), $pendingSellerCount) ?></small></article><?php endif; ?>
<?php if ($adminCan('manage_products')): ?><article><span><?= esc(app_translate('Active listings')) ?></span><strong><?= $productCount ?></strong><small><?= esc(app_translate('Approved products')) ?></small></article><?php endif; ?>
<?php if ($adminCan('manage_orders')): ?><article><span><?= esc(app_translate('Orders')) ?></span><strong><?= $orderCount ?></strong><small><?= esc(app_translate('All recorded orders')) ?></small></article><?php endif; ?>
<?php if ($adminCan('manage_customers')): ?><article><span><?= esc(app_translate('Customers')) ?></span><strong><?= $customerCount ?></strong><small><?= esc(app_translate('Customer accounts')) ?></small></article><?php endif; ?>
<?php if ($adminCan('view_financials')): ?><article><span><?= esc(app_translate('Paid GMV')) ?></span><strong>₹<?= number_format($paidGmv, 2) ?></strong><small><?= esc(app_translate('Orders marked paid')) ?></small></article><?php endif; ?>
</div>
<?php endif; ?>
<?php if ($adminCan('manage_support')): ?><div class="panel-card admin-quick-action"><div class="panel-card-head"><h2><?= esc(app_translate('Customer support')) ?></h2><a class="button primary" href="<?= esc(app_url('support')) ?>"><?= esc(app_translate('Open support inbox')) ?></a></div><p><?= esc(app_translate('Review and reply to customer and seller support tickets.')) ?></p></div><?php endif; ?>
<?php if ($adminCan('view_audit')): ?><div class="panel-card admin-quick-action"><div class="panel-card-head"><h2><?= esc(app_translate('Link Watchdog')) ?></h2><div>
<form method="post" action="<?= esc(app_url('', ['page' => 'link-watchdog'])) ?>"><?= csrf_field() ?><button class="button primary" name="action" value="run_full"><?= esc(app_translate('Run Watchdog Now')) ?></button></form>
<form method="post" action="<?= esc(app_url('', ['page' => 'link-watchdog'])) ?>"><?= csrf_field() ?><button class="button ghost" name="action" value="test_error_capture"><?= esc(app_translate('Test error capture')) ?></button></form>
<a class="button ghost" href="<?= esc(app_url('', ['page' => 'link-watchdog', 'view' => 'errors'])) ?>"><?= esc(app_translate('Show all')) ?></a>
<a class="button ghost" href="<?= esc(app_url('', ['page' => 'link-watchdog'])) ?>"><?= esc(app_translate('Link Watchdog')) ?></a>
</div></div><p><?= esc(app_translate('Scan registered pages and internal links; review scheduled audits and errors.')) ?></p></div><?php endif; ?>
<?php endif; ?>
<?php if (in_array($activeAdminTab, ['seller-applications', 'seller-bank-accounts', 'products', 'product-moderation'], true)): ?>
<div class="admin-grid"><?php if ($activeAdminTab === 'products' && $adminCan('manage_products')): ?><div class="panel-card admin-products-panel" id="admin-products"><div class="panel-card-head"><h2><?= esc(app_translate('All store products')) ?></h2><span><?= sprintf(app_translate('%s product(s)'), number_format($adminProductCount)) ?></span></div>
<p><?= esc(app_translate('View and edit seller listings across all statuses. New products are created under the selected approved store; Ali Enterprises is preselected when available. Master catalog entries remain managed from the separate Master grocery catalog tab.')) ?></p>
<?php
try {
    $adminCategoryAttributeTemplates = product_category_attribute_templates_for($pdo);
} catch (Throwable $e) {
    error_log('Admin category templates could not be loaded: ' . $e->getMessage());
    $adminCategoryAttributeTemplates = product_category_attribute_templates();
    if ($adminError === '') {
        $adminError = 'Category templates could not be loaded. Review the database migration state.';
    }
}
$adminCategoryTemplatesReady = admin_migration_is_applied($pdo, '041-product-category-templates.sql');
$adminCategoryAttributeTemplatesForUi = array_map(
    static fn(array $fields): array => array_map('app_translate', $fields),
    $adminCategoryAttributeTemplates
);
?>
<script type="application/json" id="product-category-attribute-templates" data-heading="<?= esc(app_translate('Suggested category fields (optional)')) ?>"><?= json_encode($adminCategoryAttributeTemplatesForUi, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?></script>
<details class="catalog-row"><summary><?= esc(app_translate('Manage category attribute templates')) ?></summary>
<p><?= esc(app_translate('Choose which optional product fields are suggested for each category. These suggestions do not make fields legally required.')) ?></p>
<?php if (!$adminCategoryTemplatesReady): ?><p class="form-hint"><?= esc(app_translate('Apply migration 041 before editing category templates.')) ?></p>
<?php else: ?>
<?php $categoryAttributeFields = array_values(array_unique(array_merge(...array_values(product_category_attribute_templates())))); ?>
<?php foreach ($adminCategoryAttributeTemplates as $templateCategory => $templateFields): ?>
<details class="catalog-row"><summary><?= esc(app_translate($templateCategory)) ?></summary>
<form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="save_product_category_template"><input type="hidden" name="tab" value="products"><input type="hidden" name="category" value="<?= esc($templateCategory) ?>">
<fieldset class="full"><legend><?= esc(app_translate('Optional suggested fields')) ?></legend>
<?php foreach ($categoryAttributeFields as $attributeField): ?><label><input type="checkbox" name="attribute_fields[]" value="<?= esc($attributeField) ?>" <?= in_array($attributeField, $templateFields, true) ? 'checked' : '' ?>> <?= esc(app_translate($attributeField)) ?></label><?php endforeach; ?>
</fieldset><button class="button primary" type="submit"><?= esc(app_translate('Save category template')) ?></button></form></details>
<?php endforeach; ?>
<?php endif; ?></details>
<details class="catalog-row"><summary><?= esc(app_translate('Add product to a store')) ?></summary>
<?php if (!$adminProductVendors): ?><p class="form-error"><?= esc(app_translate('No approved store is available for new products.')) ?></p><?php else: ?>
<form method="post" enctype="multipart/form-data" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="create_admin_product"><input type="hidden" name="tab" value="products">
<label><span><?= esc(app_translate('Store')) ?></span><select name="vendor_id" required><?php foreach ($adminProductVendors as $productVendor): ?><option value="<?= (int)$productVendor['id'] ?>" <?= (int)$productVendor['id'] === $adminProductDefaultVendorId ? 'selected' : '' ?>><?= esc($productVendor['shop_name']) ?></option><?php endforeach; ?></select></label>
<label><span><?= esc(app_translate('Master catalog item (optional)')) ?></span><select name="master_catalog_id" class="master-catalog-picker"><option value=""><?= esc(app_translate('Custom product')) ?></option><?php foreach ($adminProductCatalogItems as $catalogItem): ?><option value="<?= (int)$catalogItem['id'] ?>" data-name="<?= esc($catalogItem['name']) ?>" data-brand="<?= esc($catalogItem['brand'] ?? '') ?>" data-category="<?= esc($catalogItem['category']) ?>" data-description="<?= esc($catalogItem['description']) ?>" data-unit="<?= esc($catalogItem['unit']) ?>" data-mrp="<?= esc($catalogItem['mrp']) ?>" data-price="<?= esc($catalogItem['suggested_price']) ?>" data-image-url="<?= esc($catalogItem['image_url'] ?? '') ?>"><?= esc(($catalogItem['brand'] ? $catalogItem['brand'] . ' · ' : '') . $catalogItem['name'] . ' · ' . $catalogItem['unit']) ?></option><?php endforeach; ?></select></label>
<label><span><?= esc(app_translate('Product title')) ?></span><input name="name" maxlength="180" required></label><label><span><?= esc(app_translate('Brand')) ?></span><input name="brand" maxlength="100"></label>
<label><span><?= esc(app_translate('SKU')) ?></span><input name="sku" maxlength="100" pattern="[A-Za-z0-9._-]*"></label><label><span><?= esc(app_translate('Category')) ?></span><input name="category" maxlength="80" required></label>
<p class="form-hint full" data-category-attribute-guidance aria-live="polite" hidden></p>
<label><span><?= esc(app_translate('Barcode')) ?></span><input name="barcode_number" maxlength="14" pattern="[0-9]{6,14}" placeholder="<?= esc(app_translate('6–14 digits')) ?>"></label>
<label><span><?= esc(app_translate('Selling price (₹)')) ?></span><input name="price" type="number" min="0.01" max="99999999.99" step="0.01" required></label><label><span><?= esc(app_translate('MRP (₹)')) ?></span><input name="mrp" type="number" min="0.01" max="99999999.99" step="0.01"></label>
<label><span><?= esc(app_translate('Pack size / unit')) ?></span><input name="unit" maxlength="30" required></label><label><span><?= esc(app_translate('Stock')) ?></span><input name="stock" type="number" min="0" step="1" value="0" required></label>
<label><span><?= esc(app_translate('HSN code')) ?></span><input name="hsn_code" maxlength="8" pattern="[0-9]{4,8}" placeholder="<?= esc(app_translate('e.g. 1001')) ?>"></label><label><span><?= esc(app_translate('Manufacturing date')) ?></span><input name="manufacturing_date" type="date"></label>
<label><span><?= esc(app_translate('Expiry date')) ?></span><input name="expiry_date" type="date"></label><label><span><?= esc(app_translate('Batch number')) ?></span><input name="batch_number" maxlength="50"></label>
<label><span><?= esc(app_translate('Country of origin')) ?></span><input name="country_of_origin" maxlength="100"></label>
<?php $richAttributeValues = []; require __DIR__ . '/../parts/product-rich-attributes.php'; ?>
<label class="full"><span><?= esc(app_translate('Additional image URLs (one per line, max 8)')) ?></span><textarea name="image_gallery_urls" rows="3" maxlength="16500" placeholder="https://...&#10;https://..."></textarea></label>
<label><span><?= esc(app_translate('Status')) ?></span><select name="status"><option value="approved" selected><?= esc(app_translate('Approved (publish)')) ?></option><option value="pending"><?= esc(app_translate('Pending')) ?></option><option value="rejected"><?= esc(app_translate('Rejected')) ?></option></select></label>
<label class="full"><span><?= esc(app_translate('Image URL or stored image path')) ?></span><input name="image" maxlength="2048"></label><label class="full product-image-upload"><span><?= esc(app_translate('Or upload JPEG, PNG, or WebP (max 5 MB)')) ?></span><input name="image_file" type="file" accept="image/jpeg,image/png,image/webp"></label>
<label class="full"><span><?= esc(app_translate('Product description')) ?></span><textarea name="description" rows="3" maxlength="65535"></textarea></label><button class="button primary" type="submit"><?= esc(app_translate('Create product')) ?></button></form>
<?php endif; ?></details>
<form method="get" action="<?= esc(app_url('admin-dashboard')) ?>" class="form-grid"><input type="hidden" name="tab" value="products"><label><span><?= esc(app_translate('Filter by status')) ?></span><select name="product_status"><?php foreach ($adminProductStatuses as $statusValue => $statusLabel): ?><option value="<?= esc($statusValue) ?>" <?= $adminProductStatus === $statusValue ? 'selected' : '' ?>><?= esc(app_translate($statusLabel)) ?></option><?php endforeach; ?></select></label><button type="submit"><?= esc(app_translate('Filter')) ?></button></form>
<?php if (!$adminProducts): ?><p><?= esc(app_translate('No products match this status.')) ?></p><?php else: ?>
<?php foreach ($adminProducts as $product): ?>
<?php $adminProductImage = product_image_details($product); ?>
<details class="catalog-row admin-product-row"><summary><?php if (empty($adminProductImage['hidden'])): ?><img class="product-row-image" src="<?= esc($adminProductImage['url']) ?>" alt="" loading="lazy"> <?php endif; ?><?= esc($product['name']) ?> · <?= esc(app_translate($product['shop_name'] ?? 'Store unavailable')) ?> · <?= esc(app_translate(ucfirst((string)$product['status']))) ?></summary>
<form method="post" enctype="multipart/form-data" class="form-grid inline-product-edit"><?= csrf_field() ?><input type="hidden" name="action" value="edit_admin_product"><input type="hidden" name="tab" value="products"><input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
<label><span><?= esc(app_translate('Master catalog item')) ?></span><select name="master_catalog_id" class="master-catalog-picker"><option value=""><?= esc(app_translate('Custom product')) ?></option><?php foreach ($adminProductCatalogItems as $catalogItem): ?><option value="<?= (int)$catalogItem['id'] ?>" data-name="<?= esc($catalogItem['name']) ?>" data-brand="<?= esc($catalogItem['brand'] ?? '') ?>" data-category="<?= esc($catalogItem['category']) ?>" data-description="<?= esc($catalogItem['description']) ?>" data-unit="<?= esc($catalogItem['unit']) ?>" data-mrp="<?= esc($catalogItem['mrp']) ?>" data-price="<?= esc($catalogItem['suggested_price']) ?>" data-image-url="<?= esc($catalogItem['image_url'] ?? '') ?>" <?= (int)($product['master_catalog_id'] ?? 0) === (int)$catalogItem['id'] ? 'selected' : '' ?>><?= esc(($catalogItem['brand'] ? $catalogItem['brand'] . ' · ' : '') . $catalogItem['name'] . ' · ' . $catalogItem['unit']) ?></option><?php endforeach; ?></select></label>
<label><span><?= esc(app_translate('Product title')) ?></span><input name="name" maxlength="180" value="<?= esc($product['name']) ?>" required></label><label><span><?= esc(app_translate('Brand')) ?></span><input name="brand" maxlength="100" value="<?= esc($product['brand'] ?? '') ?>"></label>
<label><span><?= esc(app_translate('SKU')) ?></span><input name="sku" maxlength="100" pattern="[A-Za-z0-9._-]*" value="<?= esc($product['sku'] ?? '') ?>"></label><label><span><?= esc(app_translate('Category')) ?></span><input name="category" maxlength="80" value="<?= esc($product['category']) ?>" required></label>
<p class="form-hint full" data-category-attribute-guidance aria-live="polite" hidden></p>
<label><span><?= esc(app_translate('Barcode')) ?></span><input name="barcode_number" maxlength="14" pattern="[0-9]{6,14}" value="<?= esc($product['barcode_number'] ?? '') ?>"></label>
<label class="full"><span><?= esc(app_translate('Description')) ?></span><textarea name="description" rows="3" maxlength="65535"><?= esc($product['description'] ?? '') ?></textarea></label><label class="full"><span><?= esc(app_translate('Image URL or stored image path')) ?></span><input name="image" maxlength="2048" value="<?= product_image_is_hidden_reference((string)($product['image_url'] ?? '')) ? '' : esc($product['image_url'] ?? '') ?>"></label>
<label class="full image-remove-option"><input type="checkbox" name="remove_image" value="1" <?= product_image_is_hidden_reference((string)($product['image_url'] ?? '')) ? 'checked' : '' ?>> <?= esc(app_translate('Remove this product photo completely')) ?></label><label class="full product-image-upload"><span><?= esc(app_translate('Or upload a replacement (JPEG, PNG, or WebP, max 5 MB)')) ?></span><input name="image_file" type="file" accept="image/jpeg,image/png,image/webp"></label>
<label><span><?= esc(app_translate('Selling price (₹)')) ?></span><input name="price" type="number" min="0.01" max="99999999.99" step="0.01" value="<?= esc($product['price']) ?>" required></label><label><span><?= esc(app_translate('MRP (₹)')) ?></span><input name="mrp" type="number" min="0.01" max="99999999.99" step="0.01" value="<?= esc($product['mrp'] ?? '') ?>"></label>
<label><span><?= esc(app_translate('Pack size / unit')) ?></span><input name="unit" maxlength="30" value="<?= esc($product['unit']) ?>" required></label><label><span><?= esc(app_translate('Stock')) ?></span><input name="stock" type="number" min="0" step="1" value="<?= (int)$product['stock'] ?>" required></label>
<label><span><?= esc(app_translate('HSN code')) ?></span><input name="hsn_code" maxlength="8" pattern="[0-9]{4,8}" value="<?= esc($product['hsn_code'] ?? '') ?>"></label><label><span><?= esc(app_translate('Manufacturing date')) ?></span><input name="manufacturing_date" type="date" value="<?= esc($product['manufacturing_date'] ?? '') ?>"></label>
<label><span><?= esc(app_translate('Expiry date')) ?></span><input name="expiry_date" type="date" value="<?= esc($product['expiry_date'] ?? '') ?>"></label><label><span><?= esc(app_translate('Batch number')) ?></span><input name="batch_number" maxlength="50" value="<?= esc($product['batch_number'] ?? '') ?>"></label>
<label><span><?= esc(app_translate('Country of origin')) ?></span><input name="country_of_origin" maxlength="100" value="<?= esc($product['country_of_origin'] ?? '') ?>"></label>
<?php $richAttributeValues = $product; require __DIR__ . '/../parts/product-rich-attributes.php'; ?>
<?php $adminGalleryUrls = json_decode((string)($product['image_gallery_json'] ?? ''), true); if (!is_array($adminGalleryUrls)) { $adminGalleryUrls = []; } ?>
<label class="full"><span><?= esc(app_translate('Additional image URLs')) ?></span><textarea name="image_gallery_urls" rows="3" maxlength="16500"><?= esc(implode("\n", array_map('strval', $adminGalleryUrls))) ?></textarea></label>
<label><span><?= esc(app_translate('Store')) ?></span><input value="<?= esc(app_translate($product['shop_name'] ?? 'Store unavailable')) ?>" readonly></label><label><span><?= esc(app_translate('Status')) ?></span><select name="status"><?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'deleted' => 'Removed'] as $statusValue => $statusLabel): ?><option value="<?= esc($statusValue) ?>" <?= $product['status'] === $statusValue ? 'selected' : '' ?>><?= esc(app_translate($statusLabel)) ?></option><?php endforeach; ?></select></label>
<button class="button primary" type="submit"><?= esc(app_translate('Save product')) ?></button></form></details>
<?php endforeach; ?>
<?php endif; ?>
<?php $adminProductPageCount = max(1, (int)ceil($adminProductCount / $adminProductPageSize)); ?>
<?php if ($adminProductPageCount > 1): ?><nav class="pagination" aria-label="<?= esc(app_translate('Product pages')) ?>"><?php if ($adminProductPage > 1): ?><a href="<?= esc(app_url('admin-dashboard', ['tab' => 'products', 'product_status' => $adminProductStatus, 'product_page' => $adminProductPage - 1])) ?>"><?= esc(app_translate('Previous')) ?></a><?php endif; ?><span><?= sprintf(app_translate('Page %d of %d'), (int)$adminProductPage, (int)$adminProductPageCount) ?></span><?php if ($adminProductPage < $adminProductPageCount): ?><a href="<?= esc(app_url('admin-dashboard', ['tab' => 'products', 'product_status' => $adminProductStatus, 'product_page' => $adminProductPage + 1])) ?>"><?= esc(app_translate('Next')) ?></a><?php endif; ?></nav><?php endif; ?>
</div><?php endif; ?>
<?php if ($activeAdminTab === 'seller-applications' && $adminCan('manage_sellers')): ?><div class="panel-card" id="seller-applications"><div class="panel-card-head"><h2><?= esc(app_translate('Seller applications')) ?></h2><a href="<?= esc(app_url('vendor-register')) ?>"><?= esc(app_translate('Open seller application form')) ?></a></div>
<div class="panel-card" id="seller-dispatch-sla"><div class="panel-card-head"><h2><?= esc(app_translate('Dispatch SLA score (last 90 days)')) ?></h2></div><p><?= esc(app_translate('Informational only: a dispatch is late when it occurs more than 24 hours after order creation. No seller status or payout changes automatically.')) ?></p>
<?php if (!$sellerDispatchScores): ?><p><?= esc(app_translate('No dispatch records are available for this period.')) ?></p><?php else: ?><div class="table-wrap"><table><thead><tr><th><?= esc(app_translate('Seller')) ?></th><th><?= esc(app_translate('SLA score')) ?></th><th><?= esc(app_translate('Dispatched shipments')) ?></th><th><?= esc(app_translate('Late dispatches')) ?></th><th><?= esc(app_translate('Overdue open shipments')) ?></th></tr></thead><tbody><?php foreach ($sellerDispatchScores as $score): $scorePercent = seller_dispatch_sla_score((int)$score['dispatched_count'], (int)$score['late_count']); ?><tr><td><?= esc($score['shop_name']) ?></td><td><?= $scorePercent === null ? esc(app_translate('No completed shipments to score.')) : number_format($scorePercent, 1) . '%' ?></td><td><?= (int)$score['dispatched_count'] ?></td><td><?= (int)$score['late_count'] ?></td><td><?= (int)$score['overdue_count'] ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php if (!$sellers): ?><p><?= esc(app_translate('No seller applications.')) ?></p><?php else: ?>
<?php foreach ($sellers as $seller): ?>
<div class="seller-row"><div class="seller-avatar"><?= esc(strtoupper(substr((string)$seller['shop_name'], 0, 2))) ?></div><div><strong><?= esc($seller['shop_name']) ?></strong><small><?= esc($seller['name']) ?> · <?= esc($seller['email']) ?></small></div><span class="status <?= $seller['status'] === 'approved' ? 'live' : ($seller['status'] === 'suspended' ? 'suspended' : 'pending') ?>"><?= esc(app_translate(ucfirst($seller['status']))) ?></span>
<?php if ($seller['status'] === 'pending'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="approve_vendor"><input type="hidden" name="id" value="<?= (int)$seller['id'] ?>"><button type="submit"><?= esc(app_translate('Approve')) ?></button></form><?php endif; ?>
<?php if ($seller['status'] === 'pending'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="reject_vendor"><input type="hidden" name="id" value="<?= (int)$seller['id'] ?>"><button type="submit" data-confirm="<?= esc(app_translate('Reject this seller application?')) ?>"><?= esc(app_translate('Reject')) ?></button></form>
<?php elseif ($seller['status'] === 'rejected'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="reopen_vendor"><input type="hidden" name="id" value="<?= (int)$seller['id'] ?>"><button type="submit"><?= esc(app_translate('Reopen review')) ?></button></form><?php endif; ?>
<?php if ($seller['status'] === 'approved'): ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="suspend_vendor"><input type="hidden" name="id" value="<?= (int)$seller['id'] ?>"><button type="submit" data-confirm="<?= esc(app_translate('Suspend this seller and hide their products?')) ?>"><?= esc(app_translate('Suspend')) ?></button></form>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="block_vendor"><input type="hidden" name="id" value="<?= (int)$seller['id'] ?>"><button type="submit" data-confirm="<?= esc(app_translate("Block this seller's account?")) ?>"><?= esc(app_translate('Block')) ?></button></form>
<?php elseif ($seller['status'] === 'suspended'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="reactivate_vendor"><input type="hidden" name="id" value="<?= (int)$seller['id'] ?>"><button type="submit" data-confirm="<?= esc(app_translate('Reactivate this seller for review?')) ?>"><?= esc(app_translate('Reactivate')) ?></button></form><?php endif; ?></div>
<?php if ($adminCan('delete_accounts')): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="permanent_delete_seller"><input type="hidden" name="id" value="<?= (int)$seller['id'] ?>"><button type="submit" data-confirm="<?= esc(app_translate('Permanently delete this seller account, listings and personal data? This cannot be undone.')) ?>"><?= esc(app_translate('Permanently delete seller')) ?></button></form><?php endif; ?>
<?php endforeach; ?>
<?php endif; ?></div><?php endif; ?>
<?php if ($activeAdminTab === 'seller-bank-accounts' && $adminCan('view_bank_accounts')): ?><div class="panel-card" id="seller-bank-accounts"><div class="panel-card-head"><h2><?= esc(app_translate('Seller bank accounts')) ?></h2></div>
<?php if (!$sellerBankAccounts): ?><p><?= esc(app_translate('No sellers have added bank details.')) ?></p><?php else: ?>
<?php foreach ($sellerBankAccounts as $bankAccount): ?>
<?php
$bankDetails = null;
try {
    audit_log('seller_bank_details_viewed', ['vendor_id' => (int)$bankAccount['vendor_id']]);
    $bankDetails = decrypt_bank_details((string)$bankAccount['encrypted_details']);
} catch (RuntimeException $e) {
    error_log('Seller bank detail decryption failed for vendor id ' . (int)$bankAccount['vendor_id'] . ': ' . $e->getMessage());
}
?>
<div class="seller-row"><div class="seller-avatar"><?= esc(strtoupper(substr((string)$bankAccount['shop_name'], 0, 2))) ?></div><div><strong><?= esc($bankAccount['shop_name']) ?></strong><small><?= esc($bankAccount['seller_name']) ?> · <?= esc(app_translate('Updated')) ?> <?= esc(date('d M Y', strtotime((string)$bankAccount['updated_at']))) ?></small>
<?php if ($bankDetails): ?>
<small><?= esc(app_translate('Account holder:')) ?> <?= esc($bankDetails['account_holder_name'] ?? '') ?> · <?= esc($bankDetails['bank_name'] ?? '') ?> (<?= esc(app_translate(ucfirst((string)($bankDetails['account_type'] ?? '')))) ?>)</small>
<small><?= esc(app_translate('Account number:')) ?> <?= esc($bankDetails['account_number'] ?? '') ?> · <?= esc(app_translate('IFSC:')) ?> <?= esc($bankDetails['ifsc_code'] ?? '') ?></small>
<?php else: ?><span class="form-error"><?= esc(app_translate('Bank details cannot be decrypted. Verify the configured encryption key.')) ?></span><?php endif; ?>
</div></div>
<?php endforeach; ?>
<?php endif; ?></div><?php endif; ?>
<?php if ($activeAdminTab === 'product-moderation' && $adminCan('manage_products')): ?><div class="panel-card" id="product-moderation"><div class="panel-card-head"><h2><?= esc(app_translate('Product moderation')) ?></h2></div>
<div class="panel-card" id="duplicate-product-review"><div class="panel-card-head"><h2><?= esc(app_translate('Potential duplicate listings')) ?></h2></div><p><?= esc(app_translate('Product name, category, brand and unit matches are grouped after case and whitespace normalization for human review only. Similar products are not proof of fraud; no listing is automatically rejected or suspended.')) ?></p>
<?php if ($duplicateProductReviewError !== ''): ?><p class="form-error" role="alert"><?= esc(app_translate($duplicateProductReviewError)) ?></p><?php elseif (!$duplicateProductCandidates): ?><p><?= esc(app_translate('No cross-seller duplicate candidates were found.')) ?></p><?php else: ?><div class="table-wrap"><table><thead><tr><th><?= esc(app_translate('Product')) ?></th><th><?= esc(app_translate('Category')) ?></th><th><?= esc(app_translate('Brand')) ?></th><th><?= esc(app_translate('Unit')) ?></th><th><?= esc(app_translate('Listings')) ?></th><th><?= esc(app_translate('Sellers')) ?></th></tr></thead><tbody><?php foreach ($duplicateProductCandidates as $candidate): ?><tr><td><?= esc($candidate['product_name']) ?></td><td><?= esc($candidate['category']) ?></td><td><?= esc($candidate['brand'] ?: '—') ?></td><td><?= esc($candidate['unit'] ?: '—') ?></td><td><?= (int)$candidate['listing_count'] ?></td><td><?= (int)$candidate['seller_count'] ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php if (!$products): ?><p><?= esc(app_translate('No products pending review.')) ?></p><?php else: ?>
<?php foreach ($pendingProductVendors as $pendingVendor): ?>
<?php if ((int)$pendingVendor['pending_count'] <= 250): ?>
<form method="post" class="form-grid bulk-product-approval"><?= csrf_field() ?><input type="hidden" name="action" value="approve_seller_products"><input type="hidden" name="vendor_id" value="<?= (int)$pendingVendor['id'] ?>"><label class="full"><input type="checkbox" name="confirm_bulk_approve" value="1" required> <?= esc(sprintf(app_translate('I reviewed all %d pending product(s) from %s.'), (int)$pendingVendor['pending_count'], (string)$pendingVendor['shop_name'])) ?></label><button type="submit" data-confirm="<?= esc(sprintf(app_translate('Approve and publish all %d pending products from %s?'), (int)$pendingVendor['pending_count'], (string)$pendingVendor['shop_name'])) ?>"><?= esc(sprintf(app_translate('Approve all for %s'), (string)$pendingVendor['shop_name'])) ?></button></form>
<?php endif; ?>
<?php endforeach; ?>
<?php foreach ($products as $product): ?>
<?php $productImage = product_image_details($product); ?>
<div class="moderation-row"><?php if (empty($productImage['hidden'])): ?><img class="product-row-image" src="<?= esc($productImage['url']) ?>" alt="" loading="lazy"><?php endif; ?><div><strong><?= esc($product['name']) ?></strong><?php require __DIR__ . '/../parts/product-image-caption.php'; ?><span><?= esc($product['shop_name']) ?> · <?= esc($product['category']) ?> · ₹<?= number_format((float)$product['price'], 2) ?><?php if ($product['mrp'] !== null): ?> <?= esc(app_translate('MRP')) ?> ₹<?= number_format((float)$product['mrp'], 2) ?><?php endif; ?> · <?= esc($product['unit']) ?> · <?= esc(app_translate('Stock')) ?> <?= (int)$product['stock'] ?> · <?= esc(app_translate('SKU')) ?> <?= esc(app_translate($product['sku'] ?? 'not set')) ?></span><?php $productRichAttributeRows = product_rich_attribute_rows($product); ?>
<?php if (trim((string)$product['description']) !== '' || trim((string)$product['image_url']) !== '' || $productRichAttributeRows): ?><details><summary><?= esc(app_translate('Review description, image, and product details')) ?></summary><?php if (trim((string)$product['description']) !== ''): ?><p><?= esc(product_description_for_display($product, $productImage)) ?></p><?php endif; ?><small><?= esc(app_translate('Image:')) ?> <?= product_image_is_hidden_reference((string)$product['image_url']) ? esc(app_translate('Removed')) : esc(app_translate($product['image_url'] ?: 'generic storefront fallback')) ?></small><?php require __DIR__ . '/../parts/product-rich-attributes-display.php'; ?></details><?php endif; ?></div><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$product['id'] ?>"><button type="submit" name="action" value="approve_product"><?= esc(app_translate('Approve')) ?></button><button type="submit" name="action" value="reject_product" data-confirm="<?= esc(app_translate('Reject this product and return it to the seller?')) ?>"><?= esc(app_translate('Reject')) ?></button><button type="submit" name="action" value="remove_product" data-confirm="<?= esc(app_translate('Permanently remove this product from the seller dashboard?')) ?>"><?= esc(app_translate('Remove')) ?></button></form></div>
<?php endforeach; ?>
<?php endif; ?></div><?php endif; ?></div>
<?php endif; ?>
<?php if ($activeAdminTab === 'master-catalog' && $adminCan('manage_catalog')): ?><div class="panel-card" id="master-catalog"><div class="panel-card-head"><h2><?= esc(app_translate('Master grocery catalog')) ?></h2></div>
<p><?= esc(app_translate('Only activate entries after verifying pack-specific details and current MRP. Active entries require a product source, matching image source, and license or permission note. Sellers can edit their listing description and selling price.')) ?></p>
<?php if ($adminCan('manage_product_import') || $adminCan('manage_catalog')): ?><details class="product-url-import" <?= $productImportPreview !== null ? 'open' : '' ?>>
<summary><?= esc(app_translate('Import product by URL')) ?></summary>
<p><?= esc(app_translate('Fetches public page metadata only. Blocked sites are not bypassed; use the editable manual fields. Imported information and images remain an inactive draft until checked and licensed.')) ?></p>
<form method="post" action="<?= esc(app_url('admin-dashboard', ['tab' => 'master-catalog'])) ?>" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="import_product_url"><input type="hidden" name="tab" value="master-catalog">
<label class="full"><span><?= esc(app_translate('Public HTTPS product page URL')) ?></span><input name="product_url" type="url" maxlength="2048" value="<?= esc($productImportPreview['source_url'] ?? '') ?>" placeholder="https://example.com/product/..." required></label>
<button class="button primary" type="submit"><?= esc(app_translate('Fetch product details')) ?></button></form>
<?php if ($productImportError !== ''): ?><p class="form-error" role="alert"><?= esc($productImportError) ?></p><?php endif; ?>
<?php if ($productImportPreview !== null): ?>
<?php $importImages = preg_split('/\R/', (string)($productImportPreview['image_urls'] ?? '')) ?: []; ?>
<?php if (!empty($productImportPreview['currency']) && $productImportPreview['currency'] !== 'INR'): ?><p class="form-error" role="status"><?= esc(app_translate('Detected currency')) ?> <?= esc($productImportPreview['currency']) ?>. <?= esc(app_translate('Price fields were left blank; enter verified INR amounts manually.')) ?></p><?php endif; ?>
<form method="post" action="<?= esc(app_url('admin-dashboard', ['tab' => 'master-catalog'])) ?>" class="form-grid product-import-preview"><?= csrf_field() ?><input type="hidden" name="action" value="save_imported_catalog_item"><input type="hidden" name="tab" value="master-catalog">
<label><span><?= esc(app_translate('Product title')) ?></span><input name="name" maxlength="180" value="<?= esc($productImportPreview['name']) ?>" required></label>
<label><span><?= esc(app_translate('Brand')) ?></span><input name="brand" maxlength="100" value="<?= esc($productImportPreview['brand']) ?>"></label>
<label><span><?= esc(app_translate('Category')) ?></span><select name="category" required><option value=""><?= esc(app_translate('Choose category')) ?></option><?php foreach (grocery_categories() as $categoryOption): ?><option value="<?= esc($categoryOption) ?>" <?= ($productImportPreview['category'] ?? '') === $categoryOption ? 'selected' : '' ?>><?= esc(app_translate($categoryOption)) ?></option><?php endforeach; ?></select></label>
<label><span><?= esc(app_translate('Pack size / unit')) ?></span><input name="unit" maxlength="30" value="<?= esc($productImportPreview['unit']) ?>" placeholder="<?= esc(app_translate('e.g. 1 kg, 500 ml')) ?>" required></label>
<label><span><?= esc(app_translate('MRP (₹)')) ?></span><input name="mrp" type="number" min="0.01" max="99999999.99" step="0.01" value="<?= esc($productImportPreview['mrp']) ?>" data-mrp-field required></label>
<label><span><?= esc(app_translate('Selling price (₹)')) ?></span><input name="suggested_price" type="number" min="0.01" max="99999999.99" step="0.01" value="<?= esc($productImportPreview['price']) ?>" data-price-field required></label>
<label><span><?= esc(app_translate('Discount (%)')) ?></span><input name="discount_percent" type="number" min="0" max="100" step="0.01" value="<?= esc($productImportPreview['discount_percent']) ?>" data-discount-field required></label>
<label class="full"><span><?= esc(app_translate('Short description')) ?></span><textarea name="short_description" rows="2" maxlength="500"><?= esc($productImportPreview['short_description']) ?></textarea></label>
<label class="full"><span><?= esc(app_translate('Long description')) ?></span><textarea name="long_description" rows="4" maxlength="65535"><?= esc($productImportPreview['long_description']) ?></textarea></label>
<label class="full"><span><?= esc(app_translate('Primary image URL')) ?></span><input name="image_url" type="url" maxlength="2048" value="<?= esc($productImportPreview['image_url']) ?>"></label>
<label class="full"><span><?= esc(app_translate('All extracted image URLs (one HTTPS URL per line, up to 8)')) ?></span><textarea name="image_urls" rows="3" maxlength="18000"><?= esc($productImportPreview['image_urls']) ?></textarea></label>
<?php if (!empty($productImportPreview['is_fetched']) && $importImages && trim((string)$importImages[0]) !== ''): ?><div class="product-import-images full" aria-label="<?= esc(app_translate('Image preview')) ?>"><?php foreach (array_slice($importImages, 0, 8) as $imagePreview): ?><?php if (trim((string)$imagePreview) !== ''): ?><img src="<?= esc($imagePreview) ?>" alt="<?= esc(app_translate('Product image preview')) ?>" loading="lazy"><?php endif; ?><?php endforeach; ?></div><?php endif; ?>
<label class="full"><span><?= esc(app_translate('Product source URL (HTTPS)')) ?></span><input name="product_source_url" type="url" maxlength="2048" value="<?= esc($productImportPreview['source_url']) ?>" required></label>
<label class="full"><span><?= esc(app_translate('Image license / written permission reference')) ?></span><input name="image_license" maxlength="255" value="<?= esc($productImportPreview['image_license']) ?>" placeholder="<?= esc(app_translate('Required before making the catalog item available')) ?>"></label>
<p class="full"><?= esc(app_translate('The item saves as an inactive master-catalog draft, not a seller listing. Confirm factual accuracy, selling rights, and image permission before activation.')) ?></p>
<button class="button primary" type="submit"><?= esc(app_translate('Save inactive catalog draft')) ?></button></form>
<?php endif; ?>
</details>
</details><?php endif; ?>
<?php $catalogItem = null; $catalogFormAction = 'create_master_catalog_item'; require __DIR__ . '/../parts/master-catalog-form.php'; ?>
<?php if (!$masterCatalogItems): ?><p><?= esc(app_translate('No master catalog entries yet.')) ?></p><?php else: ?>
<?php foreach ($masterCatalogItems as $catalogItem): ?>
<details class="catalog-row"><summary><?= esc(($catalogItem['brand'] ? $catalogItem['brand'] . ' · ' : '') . $catalogItem['name']) ?> · <?= esc(app_translate($catalogItem['category'])) ?> · <?= esc($catalogItem['unit']) ?> · <?= esc(app_translate((int)$catalogItem['is_active'] === 1 ? 'Active' : 'Draft')) ?></summary>
<?php $catalogFormAction = 'update_master_catalog_item'; require __DIR__ . '/../parts/master-catalog-form.php'; ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_master_catalog_item"><input type="hidden" name="catalog_id" value="<?= (int)$catalogItem['id'] ?>"><button type="submit" data-confirm="<?= esc(app_translate((int)$catalogItem['is_active'] === 1 ? 'Deactivate this master catalog item?' : 'Activate this master catalog item?')) ?>"><?= esc(app_translate((int)$catalogItem['is_active'] === 1 ? 'Deactivate' : 'Activate')) ?></button></form>
</details>
<?php endforeach; ?>
<?php endif; ?>
<?php require __DIR__ . '/../parts/master-catalog-workbook-preview.php'; ?>
</div><?php endif; ?>
<?php if ($activeAdminTab === 'orders' && $adminCan('manage_orders')): ?><div class="panel-card" id="order-management"><div class="panel-card-head"><h2><?= esc(app_translate('Order management')) ?></h2></div>
<?php if (!$orders): ?><p><?= esc(app_translate('No orders have been placed.')) ?></p><?php else: ?>
<?php if ($adminOrderDeliveryPreferencesError !== ''): ?><p class="form-error" role="status"><?= esc(app_translate($adminOrderDeliveryPreferencesError)) ?></p><?php endif; ?>
<?php $adminDeliveryNotes = array_filter($orders, static fn(array $order): bool => isset($adminOrderDeliveryPreferences[(int)$order['order_id']])); ?>
<?php if ($adminDeliveryNotes): ?><h3><?= esc(app_translate('Customer delivery requests')) ?></h3><div class="table-wrap"><table><thead><tr><th><?= esc(app_translate('Order')) ?></th><th><?= esc(app_translate('Seller')) ?></th><th><?= esc(app_translate('Gift message')) ?></th><th><?= esc(app_translate('Preferred delivery date')) ?></th></tr></thead><tbody>
    <?php foreach ($adminDeliveryNotes as $deliveryOrder): $deliveryPreference = $adminOrderDeliveryPreferences[(int)$deliveryOrder['order_id']]; ?>
        <tr><td><?= esc($deliveryOrder['order_number']) ?></td><td><?= esc($deliveryOrder['shop_name']) ?></td><td><?= $deliveryPreference['gift_message'] !== '' ? nl2br(esc($deliveryPreference['gift_message'])) : '—' ?></td><td><?= $deliveryPreference['requested_delivery_date'] !== null ? esc(date('d M Y', strtotime((string)$deliveryPreference['requested_delivery_date']))) : '—' ?></td></tr>
    <?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
<div class="table-wrap"><table><thead><tr><th><?= esc(app_translate('Order')) ?></th><th><?= esc(app_translate('Customer')) ?></th><th><?= esc(app_translate('Mobile')) ?></th><th><?= esc(app_translate('Total')) ?></th><th><?= esc(app_translate('Transaction')) ?></th><th><?= esc(app_translate('Shipment')) ?></th><th><?= esc(app_translate('Update')) ?></th></tr></thead><tbody>
<?php foreach ($orders as $order): ?>
<?php $nextShipmentStatuses = ['order_placed' => ['dispatched'], 'dispatched' => ['shipped'], 'shipped' => ['out_for_delivery'], 'out_for_delivery' => ['delivered']][$order['shipment_status']] ?? []; ?>
<tr><td><?= esc($order['order_number']) ?><br><small><?= esc(date('d M Y', strtotime((string)$order['created_at']))) ?></small></td><td><?= esc($order['customer_name']) ?></td><td><?= esc($order['mobile']) ?></td><td>₹<?= number_format((float)$order['total'], 2) ?><?php if ((float)$order['discount_amount'] > 0): ?><br><small><?= esc(app_translate('Coupon')) ?> <?= esc($order['coupon_code'] ?? '') ?> · -₹<?= number_format((float)$order['discount_amount'], 2) ?></small><?php endif; ?></td><td><?= esc(strtoupper((string)$order['payment_method'])) ?> · <?= esc(app_translate(ucfirst($order['payment_status']))) ?><br><small><?= esc(app_translate('Ref:')) ?> <?= esc(app_translate($order['payment_reference'] ?: 'Not available')) ?></small></td><td><?= esc($order['shop_name']) ?><br><?= esc(app_translate(ucwords(str_replace('_', ' ', (string)$order['shipment_status'])))) ?><?php if (!empty($order['tracking_id'])): ?><br><small><?= esc(app_translate('Tracking:')) ?> <?= esc($order['tracking_id']) ?></small><?php endif; ?></td><td>
<?php if ($nextShipmentStatuses): ?><details><summary><?= esc(app_translate('Update shipment')) ?></summary><form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="update_shipment"><input type="hidden" name="shipment_id" value="<?= (int)$order['shipment_id'] ?>"><select name="shipment_status" aria-label="<?= esc(app_translate('Next shipment status')) ?>"><?php foreach ($nextShipmentStatuses as $nextShipmentStatus): ?><option value="<?= esc($nextShipmentStatus) ?>"><?= esc(app_translate(ucwords(str_replace('_', ' ', $nextShipmentStatus)))) ?></option><?php endforeach; ?></select><input name="tracking_id" maxlength="100" value="<?= esc($order['tracking_id'] ?? '') ?>" aria-label="<?= esc(app_translate('Shiprocket AWB / tracking ID')) ?>" placeholder="<?= esc(app_translate('Exact Shiprocket AWB')) ?>"><input name="tracking_note" maxlength="1000" aria-label="<?= esc(app_translate('Tracking note')) ?>" placeholder="<?= esc(app_translate('Tracking note')) ?>"><button type="submit"><?= esc(app_translate('Update')) ?></button></form></details><?php else: ?><span>—</span><?php endif; ?>
</td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?></div><?php endif; ?>
<?php if ($activeAdminTab === 'payment-transactions' && $adminCan('view_financials')): ?><div class="panel-card" id="payment-reconciliation"><div class="panel-card-head"><h2><?= esc(app_translate('Cashfree order reconciliation')) ?></h2><p><?= esc(app_translate('Local-record check: a match requires a paid order and exactly one captured SUCCESS INR transaction for the order total. This does not verify bank settlement.')) ?></p></div>
<?php if ($cashfreeReconciliationError): ?><p class="form-error" role="alert"><?= esc($cashfreeReconciliationError) ?></p>
<?php elseif ($cashfreeTransactionsError): ?><p class="form-error" role="alert"><?= esc($cashfreeTransactionsError) ?></p>
<?php elseif (!$cashfreeReconciliationOrders): ?><p><?= esc(app_translate('No Cashfree orders have been recorded.')) ?></p>
<?php else: ?><div class="table-wrap"><table><thead><tr><th><?= esc(app_translate('Order')) ?></th><th><?= esc(app_translate('Customer')) ?></th><th><?= esc(app_translate('Order/payment status')) ?></th><th><?= esc(app_translate('Order total')) ?></th><th><?= esc(app_translate('Transactions')) ?></th><th><?= esc(app_translate('Captured')) ?></th><th><?= esc(app_translate('Matching captures')) ?></th><th><?= esc(app_translate('Latest transaction')) ?></th><th><?= esc(app_translate('Reconciliation')) ?></th></tr></thead><tbody><?php foreach ($cashfreeReconciliationOrders as $reconciliationOrder): ?><tr><td><?= esc($reconciliationOrder['order_number']) ?></td><td><?= esc($reconciliationOrder['customer_name']) ?></td><td><?= esc(app_translate($reconciliationOrder['order_status'])) ?> / <?= esc(app_translate($reconciliationOrder['payment_status'])) ?></td><td>₹<?= number_format((float)$reconciliationOrder['total'], 2) ?></td><td><?= (int)$reconciliationOrder['transaction_count'] ?></td><td><?= (int)$reconciliationOrder['captured_count'] ?></td><td><?= (int)$reconciliationOrder['matching_capture_count'] ?></td><td><?= esc($reconciliationOrder['latest_transaction_at'] ?: '—') ?></td><td><?= esc(app_translate(ucwords(str_replace('_', ' ', CashfreeReconciliation::orderStatus($reconciliationOrder))))) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</div><div class="panel-card" id="payment-transactions"><div class="panel-card-head"><h2><?= esc(app_translate('Cashfree payment transactions')) ?></h2><p><?= esc(app_translate('Verified provider transaction records only. Card details are not stored.')) ?></p></div>
<?php if (!$cashfreeTransactions): ?><p><?= esc(app_translate('No Cashfree payment transactions have been recorded.')) ?></p><?php else: ?><div class="table-wrap"><table><thead><tr><th><?= esc(app_translate('Order')) ?></th><th><?= esc(app_translate('Customer')) ?></th><th><?= esc(app_translate('Cashfree transaction')) ?></th><th><?= esc(app_translate('Status')) ?></th><th><?= esc(app_translate('Amount')) ?></th><th><?= esc(app_translate('Method')) ?></th><th><?= esc(app_translate('Payment time')) ?></th><th><?= esc(app_translate('Captured')) ?></th></tr></thead><tbody><?php foreach ($cashfreeTransactions as $transaction): ?><tr><td><?= esc($transaction['order_number']) ?></td><td><?= esc($transaction['customer_name']) ?></td><td><?= esc($transaction['cf_payment_id']) ?></td><td><?= esc(app_translate($transaction['payment_status'])) ?></td><td><?= esc($transaction['payment_currency']) ?> <?= number_format((float)$transaction['payment_amount'], 2) ?></td><td><?= esc(app_translate($transaction['payment_group'] ?? '—')) ?></td><td><?= esc($transaction['payment_completion_time'] ?: ($transaction['payment_time'] ?: '—')) ?></td><td><?= esc(app_translate((int)$transaction['is_captured'] === 1 ? 'Yes' : 'No')) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</div><?php endif; ?>
<?php if ($activeAdminTab === 'customers' && $adminCan('manage_customers')): ?><div class="panel-card" id="customer-management"><div class="panel-card-head"><h2><?= esc(app_translate('Customer management')) ?></h2></div>
<?php if (!$customers): ?><p><?= esc(app_translate('No customer accounts.')) ?></p><?php else: ?>
<div class="table-wrap"><table><thead><tr><th><?= esc(app_translate('Customer')) ?></th><th><?= esc(app_translate('Email')) ?></th><th><?= esc(app_translate('Mobile')) ?></th><th><?= esc(app_translate('Status')) ?></th><th><?= esc(app_translate('Action')) ?></th></tr></thead><tbody>
<?php foreach ($customers as $customer): ?><tr><td><?= esc($customer['name']) ?></td><td><?= esc($customer['email'] ?? '') ?></td><td><?= esc($customer['mobile'] ?? '') ?></td><td><?= esc(app_translate(ucfirst((string)$customer['status']))) ?></td><td>
<?php if ($customer['status'] === 'active'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="block_customer"><input type="hidden" name="id" value="<?= (int)$customer['id'] ?>"><button type="submit" data-confirm="<?= esc(app_translate('Block this customer account?')) ?>"><?= esc(app_translate('Block')) ?></button></form>
<?php else: ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="unblock_customer"><input type="hidden" name="id" value="<?= (int)$customer['id'] ?>"><button type="submit"><?= esc(app_translate('Reactivate')) ?></button></form><?php endif; ?>
<?php if ($adminCan('delete_accounts')): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="permanent_delete_customer"><input type="hidden" name="id" value="<?= (int)$customer['id'] ?>"><button type="submit" data-confirm="<?= esc(app_translate('Permanently delete this customer account and personal data? This cannot be undone.')) ?>"><?= esc(app_translate('Permanently delete')) ?></button></form><?php endif; ?>
</td></tr><?php endforeach; ?>
</tbody></table></div>
<?php endif; ?></div><?php endif; ?>
<?php if ($activeAdminTab === 'coupons' && $adminCan('manage_coupons')): ?><?php require __DIR__ . '/../parts/coupon-manager.php'; ?><?php endif; ?>
<?php if ($activeAdminTab === 'returns' && $adminCan('manage_returns')): ?><div class="panel-card" id="return-requests"><div class="panel-card-head"><h2><?= esc(app_translate('Return / refund requests')) ?></h2><p><?= esc(app_translate('Approval records a manual refund decision; it does not send money.')) ?></p></div>
<?php if (!$returnRequests): ?><p><?= esc(app_translate('No return requests yet.')) ?></p><?php else: ?><div class="table-wrap"><table><thead><tr><th><?= esc(app_translate('Order')) ?></th><th><?= esc(app_translate('Customer')) ?></th><th><?= esc(app_translate('Seller')) ?></th><th><?= esc(app_translate('Reason')) ?></th><th><?= esc(app_translate('Status')) ?></th><th><?= esc(app_translate('Decision')) ?></th></tr></thead><tbody><?php foreach ($returnRequests as $request): ?><tr><td><?= esc($request['order_number']) ?></td><td><?= esc($request['customer_name']) ?></td><td><?= esc($request['shop_name']) ?></td><td><?= esc($request['reason']) ?></td><td><?= esc(app_translate(ucfirst($request['status']))) ?></td><td><?php if ($request['status'] === 'pending'): ?><form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$request['id'] ?>"><input name="resolution_note" maxlength="1000" placeholder="<?= esc(app_translate('Decision note')) ?>"><button name="action" value="approve_return" type="submit"><?= esc(app_translate('Approve')) ?></button><button name="action" value="reject_return" type="submit"><?= esc(app_translate('Reject')) ?></button></form><?php else: ?>—<?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div><?php endif; ?>
<?php if ($activeAdminTab === 'seller-payouts' && $adminCan('manage_payouts')): ?><div class="panel-card" id="payout-requests"><div class="panel-card-head"><h2><?= esc(app_translate('Seller payout requests')) ?></h2><p><?= esc(app_translate('Transfer funds through the configured payout provider before marking a request paid.')) ?></p></div>
<?php if (!$payoutRequests): ?><p><?= esc(app_translate('No payout requests.')) ?></p><?php else: ?><div class="table-wrap"><table><thead><tr><th><?= esc(app_translate('Seller')) ?></th><th><?= esc(app_translate('Amount')) ?></th><th><?= esc(app_translate('Requested')) ?></th><th><?= esc(app_translate('Status')) ?></th><th><?= esc(app_translate('Action')) ?></th></tr></thead><tbody><?php foreach ($payoutRequests as $request): ?><tr><td><?= esc($request['shop_name']) ?><br><small><?= esc($request['seller_name']) ?></small></td><td>₹<?= number_format((float)$request['amount'], 2) ?></td><td><?= esc(date('d M Y', strtotime((string)$request['created_at']))) ?></td><td><?= esc(app_translate(ucfirst($request['status']))) ?></td><td><?php if ($request['status'] === 'pending'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$request['id'] ?>"><button name="action" value="approve_payout" type="submit"><?= esc(app_translate('Approve')) ?></button><button name="action" value="reject_payout" type="submit"><?= esc(app_translate('Reject')) ?></button></form><?php elseif ($request['status'] === 'approved'): ?><form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$request['id'] ?>"><input name="provider_reference" maxlength="100" placeholder="<?= esc(app_translate('Provider transaction reference')) ?>" required><input name="resolution_note" maxlength="1000" placeholder="<?= esc(app_translate('Note')) ?>"><button name="action" value="mark_payout_paid" type="submit"><?= esc(app_translate('Mark paid')) ?></button></form><?php else: ?><?= esc($request['provider_reference'] ?? '') ?><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div><?php endif; ?>
<?php if ($activeAdminTab === 'seller-commissions' && $adminCan('manage_commissions')): ?><div class="panel-card" id="seller-commissions"><div class="panel-card-head"><h2><?= esc(app_translate('Seller commissions')) ?></h2></div>
<?php if (!$sellers): ?><p><?= esc(app_translate('No sellers are registered.')) ?></p><?php else: ?>
<?php foreach ($sellers as $seller): ?><form method="post" class="seller-row"><?= csrf_field() ?><input type="hidden" name="action" value="update_commission"><input type="hidden" name="vendor_id" value="<?= (int)$seller['id'] ?>"><div><strong><?= esc($seller['shop_name']) ?></strong><small><?= esc(app_translate(ucfirst((string)$seller['status']))) ?></small></div><label><?= esc(app_translate('Commission')) ?> <input type="number" name="commission_percent" value="<?= esc($seller['commission_percent']) ?>" min="0" max="50" step="0.01" required>%</label><button type="submit"><?= esc(app_translate('Save')) ?></button></form><?php endforeach; ?>
<?php endif; ?></div><?php endif; ?>
<?php if ($activeAdminTab === 'reviews' && $adminCan('manage_reviews')): ?><div class="panel-card" id="review-moderation"><div class="panel-card-head"><h2><?= esc(app_translate('Product review moderation')) ?></h2></div>
<?php if (!$pendingReviews): ?><p><?= esc(app_translate('No reviews awaiting moderation.')) ?></p><?php else: ?><?php foreach ($pendingReviews as $review): ?><div class="moderation-row"><div><strong><?= esc($review['product_name']) ?> · <?= (int)$review['rating'] ?>/5</strong><span><?= esc($review['title']) ?> — <?= esc($review['comment']) ?><br><?= esc(app_translate('By')) ?> <?= esc($review['customer_name']) ?></span></div><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$review['id'] ?>"><button name="action" value="approve_review" type="submit"><?= esc(app_translate('Approve')) ?></button><button name="action" value="reject_review" type="submit"><?= esc(app_translate('Reject')) ?></button></form></div><?php endforeach; ?><?php endif; ?></div><?php endif; ?>
<?php if ($activeAdminTab === 'homepage-banners' && $adminCan('manage_banners')): ?><div class="panel-card" id="banner-management"><div class="panel-card-head"><h2><?= esc(app_translate('Homepage banners')) ?></h2><span><?= (int)$bannerTotalCount ?> <?= esc(app_translate('total')) ?> · <?= (int)$bannerPage ?> / <?= (int)$bannerPageCount ?></span></div><p><?= esc(app_translate('There is no banner-count limit. Save a new display order to reposition a banner; only active, date-valid banners appear in the storefront slider.')) ?></p><form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="create_banner"><label><span><?= esc(app_translate('Title')) ?></span><input name="title" maxlength="160" required></label><label><span><?= esc(app_translate('Image URL (HTTP or HTTPS)')) ?></span><input name="image_url" type="url" maxlength="2048" required></label><label><span><?= esc(app_translate('Link URL (optional)')) ?></span><input name="link_url" maxlength="2048"></label><label><span><?= esc(app_translate('Display order')) ?></span><input name="sort_order" type="number" min="0" max="4294967295" value="0"></label><button class="button primary" type="submit"><?= esc(app_translate('Add banner')) ?></button></form>
<?php foreach ($banners as $banner): ?><div class="seller-row"><img src="<?= esc($banner['image_url']) ?>" alt="" width="90" height="54" loading="lazy"><div><strong><?= esc($banner['title']) ?></strong><small><?= esc(app_translate(!empty($banner['is_active']) ? 'Active' : 'Inactive')) ?> · <?= esc(app_translate('Order')) ?> <?= (int)$banner['sort_order'] ?> · <?= esc($banner['link_url'] ?? '') ?></small></div><details><summary><?= esc(app_translate('Edit / reorder')) ?></summary><form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="update_banner"><input type="hidden" name="banner_id" value="<?= (int)$banner['id'] ?>"><label><span><?= esc(app_translate('Title')) ?></span><input name="title" maxlength="160" value="<?= esc($banner['title']) ?>" required></label><label><span><?= esc(app_translate('Image URL')) ?></span><input name="image_url" type="url" maxlength="2048" value="<?= esc($banner['image_url']) ?>" required></label><label><span><?= esc(app_translate('Link URL')) ?></span><input name="link_url" maxlength="2048" value="<?= esc($banner['link_url'] ?? '') ?>"></label><label><span><?= esc(app_translate('Display order (lower appears first)')) ?></span><input name="sort_order" type="number" min="0" max="4294967295" value="<?= (int)$banner['sort_order'] ?>"></label><button type="submit"><?= esc(app_translate('Save / reorder')) ?></button></form></details><form method="post"><?= csrf_field() ?><input type="hidden" name="banner_id" value="<?= (int)$banner['id'] ?>"><button name="action" value="toggle_banner" type="submit"><?= esc(app_translate(!empty($banner['is_active']) ? 'Deactivate' : 'Activate')) ?></button><button name="action" value="delete_banner" type="submit" data-confirm="<?= esc(app_translate('Delete this homepage banner?')) ?>"><?= esc(app_translate('Delete')) ?></button></form></div><?php endforeach; ?>
<?php if ($bannerPageCount > 1): ?><nav class="banner-pagination" aria-label="<?= esc(app_translate('Banner pages')) ?>"><?php if ($bannerPage > 1): ?><a href="<?= esc(app_url('admin-dashboard', ['tab' => 'homepage-banners', 'banner_page' => $bannerPage - 1])) ?>"><?= esc(app_translate('Previous')) ?></a><?php endif; ?><?php if ($bannerPage < $bannerPageCount): ?><a href="<?= esc(app_url('admin-dashboard', ['tab' => 'homepage-banners', 'banner_page' => $bannerPage + 1])) ?>"><?= esc(app_translate('Next')) ?></a><?php endif; ?></nav><?php endif; ?></div>
<?php endif; ?>
<?php if ($activeAdminTab === 'staff-management' && $isTopAdmin): ?>
<div class="panel-card" id="staff-management"><div class="panel-card-head"><h2><?= esc(app_translate('Staff Management')) ?></h2><p><?= esc(app_translate('Manage Admin, Manager, Salesman, Developer, and Financer access.')) ?></p></div>
<form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="create_staff">
<label><span><?= esc(app_translate('Name')) ?></span><input name="name" maxlength="120" required></label>
<label><span><?= esc(app_translate('Email / login ID')) ?></span><input name="email" type="email" maxlength="190" required></label>
<label><span><?= esc(app_translate('Role')) ?></span><select name="role" required><option value="manager"><?= esc(app_translate('Manager')) ?></option><option value="salesman"><?= esc(app_translate('Salesman')) ?></option><option value="developer"><?= esc(app_translate('Developer')) ?></option><option value="financer"><?= esc(app_translate('Financer')) ?></option><option value="admin"><?= esc(app_translate('Admin')) ?></option></select></label>
<label><span><?= esc(app_translate('Initial password (12–72 characters)')) ?></span><input name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required></label>
<button class="button primary full" type="submit"><?= esc(app_translate('Create staff account')) ?></button></form>
<?php foreach ($staffRows as $staff): ?>
<div class="seller-row"><div><strong><?= esc($staff['name']) ?></strong><small><?= esc($staff['email'] ?? '') ?> · <?= esc(app_translate(ucfirst((string)$staff['status']))) ?></small></div>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="update_staff_role"><input type="hidden" name="staff_id" value="<?= (int)$staff['id'] ?>"><label class="sr-only" for="staff-role-<?= (int)$staff['id'] ?>"><?= esc(app_translate('Staff role')) ?></label><select id="staff-role-<?= (int)$staff['id'] ?>" name="role"><?php foreach (['admin' => 'Admin', 'manager' => 'Manager', 'salesman' => 'Salesman', 'developer' => 'Developer', 'financer' => 'Financer'] as $roleValue => $roleLabel): ?><option value="<?= esc($roleValue) ?>" <?= in_array((string)$staff['role'], ['admin', 'super_admin'], true) ? ($roleValue === 'admin' ? 'selected' : '') : ((string)$staff['role'] === $roleValue ? 'selected' : '') ?>><?= esc(app_translate($roleLabel)) ?></option><?php endforeach; ?></select><button type="submit"><?= esc(app_translate('Save role')) ?></button></form>
<?php if ($staff['status'] === 'active'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="suspend_staff"><input type="hidden" name="staff_id" value="<?= (int)$staff['id'] ?>"><button type="submit" data-confirm="<?= esc(app_translate('Suspend this account and revoke its sessions?')) ?>"><?= esc(app_translate('Suspend')) ?></button></form><?php else: ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="reactivate_staff"><input type="hidden" name="staff_id" value="<?= (int)$staff['id'] ?>"><button type="submit"><?= esc(app_translate('Reactivate')) ?></button></form><?php endif; ?></div>
<?php endforeach; ?>
<h3><?= esc(app_translate('Staff permission audit')) ?></h3>
<div class="table-wrap"><table><thead><tr><th><?= esc(app_translate('Role')) ?></th><th><?= esc(app_translate('Permissions')) ?></th></tr></thead><tbody>
<?php foreach (admin_panel_role_permissions() as $roleName => $permissions): ?>
<tr><td><?= esc(app_translate(ucfirst($roleName))) ?></td><td><?= esc(app_translate(implode(', ', $permissions))) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
</div>
<?php endif; ?>
<?php if ($activeAdminTab === 'delivery-zones' && $isTopAdmin): ?>
<div class="panel-card" id="delivery-zones">
    <div class="panel-card-head"><h2><?= esc(app_translate('Delivery zones')) ?></h2><p><?= esc(app_translate('Active zones use the longest matching PIN prefix. Once a zone exists, unmatched PINs are not serviceable.')) ?></p></div>
    <?php if ($deliveryZonesError !== ''): ?><p class="form-error" role="alert"><?= esc($deliveryZonesError) ?></p><?php else: ?>
    <form method="post" class="form-grid">
        <?= csrf_field() ?><input type="hidden" name="action" value="save_delivery_zone">
        <label><span><?= esc(app_translate('Zone name')) ?></span><input name="zone_name" maxlength="80" required></label>
        <label><span><?= esc(app_translate('PIN prefix (1-6 digits)')) ?></span><input name="pincode_prefix" inputmode="numeric" pattern="[0-9]{1,6}" maxlength="6" required></label>
        <label><span><?= esc(app_translate('Delivery fee (₹)')) ?></span><input name="delivery_fee" type="number" min="0" max="10000" step="0.01" value="0" required></label>
        <label><span><?= esc(app_translate('Free delivery above (optional)')) ?></span><input name="free_delivery_threshold" type="number" min="1" max="100000000" step="0.01"></label>
        <button class="button primary" type="submit"><?= esc(app_translate('Add delivery zone')) ?></button>
    </form>
    <p><?= esc(app_translate('Deactivating every zone disables PIN-based delivery. If no zones exist, the existing global configuration remains in effect.')) ?></p>
    <?php if (!$deliveryZones): ?><p><?= esc(app_translate('No delivery zones configured. Existing global PIN and fee settings remain in effect.')) ?></p><?php else: ?>
    <div class="table-wrap"><table><thead><tr><th><?= esc(app_translate('Zone')) ?></th><th><?= esc(app_translate('PIN prefix')) ?></th><th><?= esc(app_translate('Delivery fee')) ?></th><th><?= esc(app_translate('Free-delivery threshold')) ?></th><th><?= esc(app_translate('Status')) ?></th><th><?= esc(app_translate('Action')) ?></th></tr></thead><tbody>
    <?php foreach ($deliveryZones as $zone): ?><tr>
        <td><?= esc($zone['zone_name']) ?></td><td><code><?= esc($zone['pincode_prefix']) ?></code></td>
        <td>₹<?= number_format((float)$zone['delivery_fee'], 2) ?></td>
        <td><?= $zone['free_delivery_threshold'] === null ? '—' : '₹' . number_format((float)$zone['free_delivery_threshold'], 2) ?></td>
        <td><?= !empty($zone['is_active']) ? esc(app_translate('Active')) : esc(app_translate('Inactive')) ?></td>
        <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_delivery_zone"><input type="hidden" name="zone_id" value="<?= (int)$zone['id'] ?>"><input type="hidden" name="is_active" value="<?= !empty($zone['is_active']) ? '0' : '1' ?>"><button type="submit"><?= esc(app_translate(!empty($zone['is_active']) ? 'Deactivate' : 'Activate')) ?></button></form></td>
    </tr><?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
    <?php endif; ?>
</div>
<?php endif; ?>
<?php if ($activeAdminTab === 'otp-settings' && $isTopAdmin): ?>
<div class="panel-card" id="otp-settings"><div class="panel-card-head"><h2><?= esc(app_translate('OTP delivery and provider settings')) ?></h2><p><?= esc(app_translate('Email OTP:')) ?> <?= esc(app_translate($emailDeliveryReady ? 'Ready' : 'Not configured')) ?> · <?= esc(app_translate('SMS OTP:')) ?> <?= esc(app_translate($smsDeliveryReady ? 'Ready' : 'Not configured')) ?></p></div>
<?php if ($otpSettingsError): ?><p class="form-error" role="alert"><?= esc($otpSettingsError) ?></p><?php endif; ?>
<p><?= esc(app_translate('Saved passwords and API keys are encrypted at rest and never shown again. Leave secret fields blank to keep existing values. IMAP settings are optional and are not used to send OTP.')) ?></p>
<form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="save_otp_settings">
<label class="full"><span><?= esc(app_translate('OTP delivery')) ?></span><select name="delivery_mode" required><option value="email" <?= $otpSettings['mode'] === 'email' ? 'selected' : '' ?>><?= esc(app_translate('Email')) ?></option><option value="sms" <?= $otpSettings['mode'] === 'sms' ? 'selected' : '' ?>><?= esc(app_translate('Mobile / SMS')) ?></option><option value="both" <?= $otpSettings['mode'] === 'both' ? 'selected' : '' ?>><?= esc(app_translate('Both Email and Mobile')) ?></option></select></label>
<label><span><?= esc(app_translate('SMTP sender email')) ?></span><input name="smtp_from" type="email" value="<?= esc($otpSettings['email']['from']) ?>"></label>
<label><span><?= esc(app_translate('SMTP login email')) ?></span><input name="smtp_username" type="email" value="<?= esc($otpSettings['email']['username']) ?>"></label>
<label><span><?= esc(app_translate('SMTP password / app password')) ?></span><input name="smtp_password" type="password" autocomplete="new-password" placeholder="<?= esc(app_translate('Leave blank to keep saved secret')) ?>"></label>
<label><span><?= esc(app_translate('SMTP host')) ?></span><input name="smtp_host" value="<?= esc($otpSettings['email']['host']) ?>"></label>
<label><span><?= esc(app_translate('SMTP port')) ?></span><input name="smtp_port" type="number" min="1" max="65535" value="<?= esc($otpSettings['email']['port']) ?>"></label>
<label><span><?= esc(app_translate('SMTP encryption')) ?></span><select name="smtp_encryption"><option value="ssl" <?= $otpSettings['email']['encryption'] === 'ssl' ? 'selected' : '' ?>>SSL (465)</option><option value="tls" <?= $otpSettings['email']['encryption'] === 'tls' ? 'selected' : '' ?>>STARTTLS (587)</option></select></label>
<label><span><?= esc(app_translate('IMAP host (optional)')) ?></span><input name="imap_host" value="<?= esc($otpSettings['email']['imap_host']) ?>"></label>
<label><span><?= esc(app_translate('IMAP port')) ?></span><input name="imap_port" type="number" min="1" max="65535" value="<?= esc($otpSettings['email']['imap_port']) ?>"></label>
<label><span><?= esc(app_translate('IMAP encryption')) ?></span><select name="imap_encryption"><option value="ssl" <?= $otpSettings['email']['imap_encryption'] === 'ssl' ? 'selected' : '' ?>>SSL (993)</option><option value="tls" <?= $otpSettings['email']['imap_encryption'] === 'tls' ? 'selected' : '' ?>>STARTTLS (143)</option></select></label>
<label><span><?= esc(app_translate('SMS provider')) ?></span><select name="sms_provider"><option value="textlocal">Textlocal</option></select></label>
<label><span><?= esc(app_translate('SMS API key')) ?></span><input name="sms_api_key" type="password" autocomplete="new-password" placeholder="<?= esc(app_translate('Leave blank to keep saved secret')) ?>"></label>
<label><span><?= esc(app_translate('SMS sender ID')) ?></span><input name="sms_sender_id" maxlength="6" value="<?= esc($otpSettings['sms']['sender_id']) ?>"></label>
<label><span><?= esc(app_translate('DLT entity ID')) ?></span><input name="sms_entity_id" inputmode="numeric" value="<?= esc($otpSettings['sms']['entity_id']) ?>"></label>
<label><span><?= esc(app_translate('DLT template ID')) ?></span><input name="sms_template_id" inputmode="numeric" value="<?= esc($otpSettings['sms']['template_id']) ?>"></label>
<label class="full"><span><?= esc(app_translate('SMS endpoint (Textlocal HTTPS endpoint)')) ?></span><input name="sms_endpoint" type="url" value="<?= esc($otpSettings['sms']['endpoint']) ?>"></label>
<button class="button primary full" type="submit"><?= esc(app_translate('Save OTP settings')) ?></button></form>
</div>
<?php endif; ?>
<?php if ($activeAdminTab === 'database-migrations' && $isTopAdmin): ?>
<div class="panel-card" id="database-migrations">
    <div class="panel-card-head">
        <h2><?= esc(app_translate('Database migrations')) ?></h2>
        <?php
        $pendingMigrationCount = count(array_filter(
            $migrationStatuses,
            static fn(array $migration): bool => !(bool)$migration['applied'] && empty($migration['incomplete'])
        ));
        $incompleteMigrationCount = count(array_filter(
            $migrationStatuses,
            static fn(array $migration): bool => !empty($migration['incomplete'])
        ));
        $appliedMigrationCount = count($migrationStatuses) - $pendingMigrationCount - $incompleteMigrationCount;
        ?>
        <p><?= (int)$pendingMigrationCount ?> <?= esc(app_translate('pending')) ?> · <?= (int)$appliedMigrationCount ?> <?= esc(app_translate('applied')) ?> · <?= (int)$incompleteMigrationCount ?> <?= esc(app_translate('require review')) ?></p>
    </div>
    <?php if ($migrationStatusError !== ''): ?><p class="form-error" role="alert"><?= esc($migrationStatusError) ?></p><?php endif; ?>
    <p><?= esc(app_translate('Apply pending schema changes only after a verified restorable database backup. A failure or incomplete schema stops the batch; repair incomplete schemas manually before applying pending migrations.')) ?></p>
    <?php if ($migrationStatuses): ?>
    <div class="table-wrap"><table><thead><tr><th><?= esc(app_translate('Migration')) ?></th><th><?= esc(app_translate('Status')) ?></th><th><?= esc(app_translate('Applied at')) ?></th></tr></thead><tbody>
    <?php foreach ($migrationStatuses as $migration): ?>
    <?php $migrationStatusLabel = !empty($migration['applied']) ? app_translate('Applied') : (!empty($migration['incomplete']) ? app_translate('Incomplete — manual review required') : app_translate('Pending')); ?>
    <tr><td><code><?= esc($migration['name']) ?></code></td><td><?= esc($migrationStatusLabel) ?></td><td><?= !empty($migration['applied_at']) ? esc(date('d M Y H:i', strtotime((string)$migration['applied_at']))) : '—' ?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
    <?php if ($incompleteMigrationCount > 0): ?>
    <p class="form-error" role="alert"><?= esc(app_translate('One or more migrations have a partial schema. The batch is disabled to avoid treating an incomplete change as successful.')) ?></p>
    <?php elseif ($pendingMigrationCount > 0): ?>
    <form method="post" class="form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="apply_pending_migrations">
        <label class="full"><span><?= esc(app_translate('Type APPLY to confirm')) ?></span><input name="migration_confirmation" maxlength="5" pattern="APPLY" required></label>
        <button class="button primary" type="submit" data-confirm="<?= esc(app_translate('Apply every pending database migration now?')) ?>"><?= esc(app_translate('Apply pending migrations')) ?></button>
    </form>
    <?php else: ?>
    <p class="form-success" role="status"><?= esc(app_translate('All recognized migrations are applied.')) ?></p>
    <?php endif; ?>
</div>
<?php endif; ?>
<?php if ($activeAdminTab === 'audit-logs' && $adminCan('view_audit')): ?><div class="panel-card" id="audit-log"><div class="panel-card-head"><h2><?= esc(app_translate('Recent audit events')) ?></h2><p><?= esc(app_translate('Actions are retained in the database and application logs.')) ?></p></div>
<?php if (!$auditLogs): ?><p><?= esc(app_translate('No audit events recorded yet.')) ?></p><?php else: ?><div class="table-wrap"><table><thead><tr><th><?= esc(app_translate('Time')) ?></th><th><?= esc(app_translate('Actor')) ?></th><th><?= esc(app_translate('Event')) ?></th><th><?= esc(app_translate('Context')) ?></th></tr></thead><tbody><?php foreach ($auditLogs as $log): ?><tr><td><?= esc(date('d M Y H:i', strtotime((string)$log['created_at']))) ?></td><td><?= esc(app_translate($log['actor_name'] ?? 'System')) ?></td><td><?= esc(app_translate($log['event'])) ?></td><td><code><?= esc($log['context_json']) ?></code></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php endif; ?>
</main></div></section>
