<?php
require_once __DIR__ . '/../parts/seller-product-xlsx.php';
require_once __DIR__ . '/../product-images.php';
require_once __DIR__ . '/../order-delivery-preferences.php';
require_once __DIR__ . '/../inventory-cycle-counts.php';
require_once __DIR__ . '/../inventory-temperature-logs.php';
require_once __DIR__ . '/../seller-inventory-import.php';
require_once __DIR__ . '/../product-category-templates.php';
require_once __DIR__ . '/../shipping/ShiprocketServiceability.php';

if (!$user || (string)($user['role'] ?? '') !== 'seller') {
    require_role(['seller'], 'seller-login');
}
$vendorQuery = $pdo->prepare('SELECT id,shop_name,status FROM vendors WHERE user_id=? LIMIT 1');
$vendorQuery->execute([(int)$user['id']]);
$vendorApplication = $vendorQuery->fetch(PDO::FETCH_ASSOC);
if (!$vendorApplication || $vendorApplication['status'] !== 'approved') {
    $applicationStatus = $vendorApplication['status'] ?? '';
    $statusHeading = match ($applicationStatus) {
        'pending' => 'Seller application under review',
        'rejected' => 'Seller application needs attention',
        'suspended' => 'Seller access is suspended',
        default => 'Seller application not found',
    };
    $statusMessage = match ($applicationStatus) {
        'pending' => 'Your application is being reviewed. You can add products after an administrator approves your store.',
        'rejected' => 'Please contact marketplace support about your application.',
        'suspended' => 'Please contact marketplace support for help restoring access.',
        default => 'Submit a seller application before opening the seller dashboard.',
    };
    echo '<section class="section"><div class="container empty-state"><h2>' . esc(app_translate($statusHeading)) . '</h2><p>' . esc(app_translate($statusMessage)) . '</p>';
    if (!$vendorApplication) {
        echo '<a class="button primary" href="' . esc(app_url('vendor-register')) . '">' . esc(app_translate('Apply to sell')) . '</a>';
    }
    echo '</div></section>';
    return;
}
$vendorId = (int)$vendorApplication['id'];
require_once __DIR__ . '/../seller-sales-report.php';
require_once __DIR__ . '/../seller-settlement-statement.php';
$defaultSalesReportRange = seller_sales_report_date_range(null, null);
if (($_GET['export'] ?? '') === 'sales_csv' && (($_GET['tab'] ?? '') === 'orders')) {
    try {
        $reportRange = seller_sales_report_date_range(
            isset($_GET['from']) ? (string)$_GET['from'] : null,
            isset($_GET['to']) ? (string)$_GET['to'] : null
        );
        $reportRows = seller_sales_report_rows($pdo, $vendorId, $reportRange);
    } catch (InvalidArgumentException $e) {
        if (ob_get_level() > 0) {
            ob_end_clean();
        }
        http_response_code(400);
        header('Cache-Control: no-store, private');
        header('Content-Type: text/plain; charset=UTF-8');
        exit('Choose valid report dates.');
    } catch (Throwable $e) {
        error_log('Seller sales report export failed: ' . $e->getMessage());
        if (ob_get_level() > 0) {
            ob_end_clean();
        }
        http_response_code(503);
        header('Cache-Control: no-store, private');
        header('Content-Type: text/plain; charset=UTF-8');
        exit('The sales report is temporarily unavailable.');
    }

    if (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Cache-Control: no-store, private');
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="seller-sales-' . $reportRange['from'] . '-to-' . $reportRange['to'] . '.csv"');
    header('X-Content-Type-Options: nosniff');
    $output = fopen('php://output', 'wb');
    if ($output === false) {
        throw new RuntimeException('Unable to open seller sales report output stream.');
    }
    fputcsv($output, seller_sales_report_csv_header(), ',', '"', '');
    foreach ($reportRows as $reportRow) {
        fputcsv($output, seller_sales_report_csv_row($reportRow), ',', '"', '');
    }
    fclose($output);
    exit;
}
if (($_GET['export'] ?? '') === 'settlement_csv' && (($_GET['tab'] ?? '') === 'payouts')) {
    try {
        $statementRange = seller_sales_report_date_range(
            isset($_GET['from']) ? (string)$_GET['from'] : null,
            isset($_GET['to']) ? (string)$_GET['to'] : null
        );
        $settlementStatement = seller_settlement_statement($pdo, $vendorId, $statementRange);
    } catch (InvalidArgumentException $e) {
        if (ob_get_level() > 0) {
            ob_end_clean();
        }
        http_response_code(400);
        header('Cache-Control: no-store, private');
        header('Content-Type: text/plain; charset=UTF-8');
        exit('Choose valid statement dates.');
    } catch (Throwable $e) {
        error_log('Seller settlement statement export failed: ' . $e->getMessage());
        if (ob_get_level() > 0) {
            ob_end_clean();
        }
        http_response_code(503);
        header('Cache-Control: no-store, private');
        header('Content-Type: text/plain; charset=UTF-8');
        exit('The settlement statement is temporarily unavailable.');
    }

    if (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Cache-Control: no-store, private');
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="seller-settlement-' . $statementRange['from'] . '-to-' . $statementRange['to'] . '.csv"');
    header('X-Content-Type-Options: nosniff');
    $output = fopen('php://output', 'wb');
    if ($output === false) {
        throw new RuntimeException('Unable to open seller settlement statement output stream.');
    }
    fputcsv($output, seller_settlement_statement_csv_header(), ',', '"', '');
    foreach ($settlementStatement['rows'] as $statementRow) {
        fputcsv($output, seller_settlement_statement_csv_row($statementRow), ',', '"', '');
    }
    fclose($output);
    exit;
}
$sellerTabs = [
    'overview' => app_translate('Overview'),
    'analytics' => app_translate('Analytics'),
    'profile' => app_translate('Store profile'),
    'coupons' => app_translate('Coupons'),
    'products' => app_translate('Products'),
    'orders' => app_translate('Orders'),
    'returns' => app_translate('Returns'),
    'earnings' => app_translate('Earnings'),
    'payouts' => app_translate('Payouts'),
];
$activeSellerTab = (string)($_GET['tab'] ?? 'overview');
if (!isset($sellerTabs[$activeSellerTab])) {
    $activeSellerTab = 'overview';
}

$sellerError = '';
$sellerSuccess = '';
$sellerAnalytics = null;
$sellerAnalyticsError = '';
$sellerOrderDeliveryPreferences = [];
$sellerOrderDeliveryPreferencesError = '';
$shippingQuotes = [];
$shippingQuoteShipmentId = 0;
$newProductImage = null;
$sellerProductImportPreview = null;
$sellerProductImportUrl = '';
$masterCatalogItems = [];
$action = (string)($_POST['action'] ?? '');
if (in_array($action, ['create_coupon', 'update_coupon', 'deactivate_coupon', 'activate_coupon'], true)) {
    require_csrf();
    try {
        manage_coupon($pdo, $user, $vendorId, $action);
        $sellerSuccess = match ($action) {
            'create_coupon' => app_translate('Coupon created.'),
            'update_coupon' => app_translate('Coupon updated.'),
            'activate_coupon' => app_translate('Coupon activated.'),
            default => app_translate('Coupon deactivated.'),
        };
    } catch (InvalidArgumentException | RuntimeException $e) {
        $sellerError = $e->getMessage();
    } catch (Throwable $e) {
        error_log('Seller coupon action failed: ' . $e->getMessage());
        $sellerError = 'The coupon could not be saved. Please try again.';
    }
}
if (in_array($action, ['add', 'import_workbook', 'import_product_url', 'save_imported_seller_product', 'edit', 'delete', 'update_store', 'update_bank_details', 'toggle_store', 'update_shipment', 'quote_shipping', 'request_payout', 'approve_return', 'reject_return', 'update_return_pickup', 'update_payout_schedule', 'record_product_temperature'], true)) {
    require_csrf();
    try {
        $pdo = db();
        if ($action === 'quote_shipping') {
            $shippingQuoteShipmentId = filter_var($_POST['shipment_id'] ?? null, FILTER_VALIDATE_INT);
            $weightInput = trim((string)($_POST['weight_kg'] ?? ''));
            if ($shippingQuoteShipmentId === false || $shippingQuoteShipmentId < 1 || !is_numeric($weightInput)) {
                throw new InvalidArgumentException('Choose a valid shipment and package weight.');
            }
            $weightKg = (float)$weightInput;
            $quoteOrderStmt = $pdo->prepare(
                "SELECT o.pincode,o.payment_method
                 FROM order_shipments s
                 INNER JOIN orders o ON o.id=s.order_id
                 WHERE s.id=? AND s.vendor_id=? AND s.status='order_placed'
                   AND (s.tracking_id IS NULL OR TRIM(s.tracking_id)='')
                 LIMIT 1"
            );
            $quoteOrderStmt->execute([$shippingQuoteShipmentId, $vendorId]);
            $quoteOrder = $quoteOrderStmt->fetch(PDO::FETCH_ASSOC);
            if (!$quoteOrder) {
                throw new RuntimeException('Courier quotes are only available for your unshipped orders.');
            }
            $pickupPostcode = env_value('SHIPROCKET_PICKUP_POSTCODE');
            if ($pickupPostcode === '') {
                throw new RuntimeException('Shiprocket quote service is not configured.');
            }
            $quoteService = ShiprocketServiceability::fromEnvironment();
            $shippingQuotes = $quoteService->quote(
                $pickupPostcode,
                (string)$quoteOrder['pincode'],
                $weightKg,
                (string)$quoteOrder['payment_method'] === 'cod'
            );
        } elseif ($action === 'record_product_temperature') {
            $temperatureReading = normalize_product_temperature_log($_POST);
            record_seller_product_temperature($pdo, $vendorId, (int)$user['id'], $temperatureReading);
            audit_log('seller_product_temperature_logged', [
                'vendor_id' => $vendorId,
                'product_id' => $temperatureReading['product_id'],
                'temperature_c' => $temperatureReading['temperature_c'],
            ]);
            $sellerSuccess = 'Temperature reading saved.';
        } elseif ($action === 'import_product_url') {
            $sourceUrl = trim((string)($_POST['product_url'] ?? ''));
            $sellerProductImportUrl = $sourceUrl;
            try {
                $sellerProductImportPreview = product_import_parse_metadata($sourceUrl, product_import_fetch_html($sourceUrl));
                $sellerProductImportPreview['stock'] = '0';
                $sellerProductImportPreview['sku'] = '';
                $sellerProductImportPreview['is_fetched'] = true;
                $sellerSuccess = 'Product details fetched. Review every field, enter stock and price details, and confirm image rights before submitting.';
            } catch (InvalidArgumentException | RuntimeException $e) {
                $sellerError = $e->getMessage();
            }
        } elseif ($action === 'save_imported_seller_product') {
            $sellerProductImportPreview = [
                'source_url' => (string)($_POST['product_source_url'] ?? ''),
                'name' => (string)($_POST['name'] ?? ''),
                'brand' => (string)($_POST['brand'] ?? ''),
                'sku' => (string)($_POST['sku'] ?? ''),
                'category' => (string)($_POST['category'] ?? ''),
                'unit' => (string)($_POST['unit'] ?? ''),
                'short_description' => '',
                'long_description' => (string)($_POST['description'] ?? ''),
                'price' => (string)($_POST['price'] ?? ''),
                'mrp' => (string)($_POST['mrp'] ?? ''),
                'image_url' => (string)($_POST['image_url'] ?? ''),
                'image_urls' => '',
                'currency' => '',
                'stock' => (string)($_POST['stock'] ?? ''),
                'is_fetched' => false,
            ];
            $productId = create_seller_product_from_url_import($pdo, $vendorId, $_POST);
            $sellerSuccess = 'Imported product submitted for Admin review.';
            $sellerProductImportPreview = null;
        } elseif ($action === 'import_workbook') {
            $workbookRows = parse_seller_product_xlsx_upload($_FILES['product_workbook'] ?? []);
            $preparedImport = prepare_seller_product_xlsx_rows($workbookRows);
            $importModeInput = $_POST['import_mode'] ?? 'add_products';
            if (!is_string($importModeInput)) {
                throw new InvalidArgumentException('Choose whether to add products or update existing inventory.');
            }
            $importMode = $importModeInput;
            if ($importMode === 'update_inventory') {
                $inventoryUpdate = update_seller_inventory_from_xlsx(
                    $pdo,
                    $vendorId,
                    (int)$user['id'],
                    $preparedImport['products']
                );
                audit_log('seller_bulk_inventory_updated', [
                    'vendor_id' => $vendorId,
                    'updated_count' => $inventoryUpdate['updated_count'],
                    'excluded_count' => $preparedImport['excluded'],
                ]);
                $sellerSuccess = sprintf(
                    app_translate('Excel inventory update completed: %d product(s) updated; %d row(s) marked NO were skipped.'),
                    $inventoryUpdate['updated_count'],
                    $preparedImport['excluded']
                );
            } elseif ($importMode === 'add_products') {
                $pdo->beginTransaction();
                $vendorLock = $pdo->prepare("SELECT id FROM vendors WHERE id=? AND user_id=? AND status='approved' FOR UPDATE");
                $vendorLock->execute([$vendorId, (int)$user['id']]);
                if (!$vendorLock->fetchColumn()) {
                    throw new RuntimeException('Your approved store could not be verified.');
                }

                $findBySku = $pdo->prepare("SELECT id,name,unit FROM products WHERE vendor_id=? AND sku=? AND status<>'deleted' ORDER BY id LIMIT 1 FOR UPDATE");
                $findUnassignedMatch = $pdo->prepare("SELECT id FROM products WHERE vendor_id=? AND sku IS NULL AND name=? AND unit=? AND status<>'deleted' ORDER BY id LIMIT 1 FOR UPDATE");
                $linkExisting = $pdo->prepare("UPDATE products SET sku=?,brand=COALESCE(NULLIF(brand,''),?) WHERE id=? AND vendor_id=? AND sku IS NULL");
                $insertProduct = $pdo->prepare("INSERT INTO products (vendor_id,master_catalog_id,name,slug,sku,category,description,price,mrp,stock,unit,image_url,brand,status) VALUES (?,NULL,?,?,?,?,?,?,?,?,?,?,?,'pending')");
                $createdCount = 0;
                $matchedCount = 0;
                foreach ($preparedImport['products'] as $product) {
                    $findBySku->execute([$vendorId, $product['sku']]);
                    $existingBySku = $findBySku->fetch(PDO::FETCH_ASSOC);
                    if ($existingBySku) {
                        if ((string)$existingBySku['name'] !== $product['name'] || (string)$existingBySku['unit'] !== $product['unit']) {
                            throw new InvalidArgumentException('Excel row ' . $product['row_number'] . ': SKU "' . $product['sku'] . '" already belongs to a different product.');
                        }
                        $matchedCount++;
                        continue;
                    }

                    $findUnassignedMatch->execute([$vendorId, $product['name'], $product['unit']]);
                    $existingByName = $findUnassignedMatch->fetchColumn();
                    if ($existingByName) {
                        $linkExisting->execute([$product['sku'], $product['brand'], (int)$existingByName, $vendorId]);
                        $matchedCount++;
                        continue;
                    }

                    $slugBase = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', $product['name']), '-'));
                    $slug = ($slugBase !== '' ? $slugBase : 'product') . '-' . bin2hex(random_bytes(4));
                    $insertProduct->execute([
                        $vendorId,
                        $product['name'],
                        $slug,
                        $product['sku'],
                        $product['category'],
                        $product['description'],
                        $product['price'],
                        $product['mrp'],
                        $product['stock'],
                        $product['unit'],
                        $product['image_url'],
                        $product['brand'] !== '' ? $product['brand'] : null,
                    ]);
                    $createdCount++;
                }
                $pdo->commit();
                audit_log('seller_bulk_product_imported', [
                    'vendor_id' => $vendorId,
                    'created_count' => $createdCount,
                    'matched_count' => $matchedCount,
                    'excluded_count' => $preparedImport['excluded'],
                ]);
                $sellerSuccess = sprintf(app_translate('Excel import completed: %d new product(s) sent for Admin review, %d existing product(s) matched, and %d row(s) marked NO were skipped.'), $createdCount, $matchedCount, $preparedImport['excluded']);
            } else {
                throw new InvalidArgumentException('Choose whether to add products or update existing inventory.');
            }
        } elseif (in_array($action, ['approve_return', 'reject_return'], true)) {
            $returnStatus = $action === 'approve_return' ? 'approved' : 'rejected';
            $returnId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            if ($returnId === false || $returnId < 1) {
                throw new InvalidArgumentException('Choose a valid return request.');
            }
            resolve_return_request($pdo, $returnId, $vendorId, (int)$user['id'], $returnStatus, trim((string)($_POST['resolution_note'] ?? '')));
            $sellerSuccess = $returnStatus === 'approved' ? 'Return approved for manual refund review.' : 'Return request rejected.';
        } elseif ($action === 'update_return_pickup') {
            $returnId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            $pickupStatus = (string)($_POST['pickup_status'] ?? '');
            $pickupTrackingId = trim((string)($_POST['pickup_tracking_id'] ?? ''));
            $pickupNote = trim((string)($_POST['pickup_note'] ?? ''));
            $pickupScheduledAt = trim((string)($_POST['pickup_scheduled_at'] ?? ''));
            if ($returnId === false || $returnId < 1
                || !in_array($pickupStatus, ['scheduled', 'picked_up', 'received'], true)
                || strlen($pickupTrackingId) > 100
                || strlen($pickupNote) > 1000
                || ($pickupStatus === 'scheduled' && !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $pickupScheduledAt))) {
                throw new InvalidArgumentException('Choose a valid pickup status, date, tracking ID, and note.');
            }
            $pdo->beginTransaction();
            $returnLock = $pdo->prepare("SELECT id,status FROM return_requests WHERE id=? AND vendor_id=? FOR UPDATE");
            $returnLock->execute([$returnId, $vendorId]);
            $returnRequest = $returnLock->fetch(PDO::FETCH_ASSOC);
            if (!$returnRequest || $returnRequest['status'] !== 'approved') {
                throw new RuntimeException('Pickup updates are only available for approved return requests.');
            }
            $scheduledAt = $pickupStatus === 'scheduled'
                ? str_replace('T', ' ', $pickupScheduledAt) . ':00'
                : null;
            $pickupUpdate = $pdo->prepare('UPDATE return_requests SET pickup_status=?,pickup_scheduled_at=?,pickup_tracking_id=?,pickup_note=? WHERE id=? AND vendor_id=?');
            $pickupUpdate->execute([$pickupStatus, $scheduledAt, $pickupTrackingId !== '' ? $pickupTrackingId : null, $pickupNote !== '' ? $pickupNote : null, $returnId, $vendorId]);
            $pdo->commit();
            audit_log('return_pickup_updated', ['return_request_id' => $returnId, 'pickup_status' => $pickupStatus]);
            $sellerSuccess = 'Return pickup updated.';
        } elseif ($action === 'request_payout') {
            $amount = filter_var($_POST['amount'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($amount === false || $amount < 1 || $amount > 99999999.99) {
                throw new InvalidArgumentException('Enter a payout request of at least ₹1.');
            }
            $pdo->beginTransaction();
            $vendorLock = $pdo->prepare('SELECT id FROM vendors WHERE id=? AND user_id=? AND status=\'approved\' FOR UPDATE');
            $vendorLock->execute([$vendorId, (int)$user['id']]);
            if (!$vendorLock->fetchColumn()) {
                throw new RuntimeException('Your approved store could not be verified.');
            }
            $availablePayout = seller_available_payout($pdo, $vendorId);
            if ($amount > $availablePayout) {
                throw new InvalidArgumentException('The requested amount exceeds your current available payout balance.');
            }
            $payoutInsert = $pdo->prepare("INSERT INTO seller_payout_requests (vendor_id,requested_by_user_id,amount) VALUES (?,?,?)");
            $payoutInsert->execute([$vendorId, (int)$user['id'], round($amount, 2)]);
            $pdo->commit();
            audit_log('seller_payout_requested', ['vendor_id' => $vendorId, 'amount' => round($amount, 2)]);
            $sellerSuccess = 'Payout request submitted for admin review.';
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
            $shipmentOrderLookup = $pdo->prepare('SELECT order_id FROM order_shipments WHERE id=? AND vendor_id=?');
            $shipmentOrderLookup->execute([$shipmentId, $vendorId]);
            $shipmentOrderId = $shipmentOrderLookup->fetchColumn();
            if (!$shipmentOrderId) {
                throw new RuntimeException('Shipment does not belong to your store.');
            }
            $parentOrderLock = $pdo->prepare('SELECT id FROM orders WHERE id=? FOR UPDATE');
            $parentOrderLock->execute([(int)$shipmentOrderId]);
            if (!$parentOrderLock->fetchColumn()) {
                throw new RuntimeException('The order for this shipment could not be found.');
            }
            $shipmentLock = $pdo->prepare('SELECT id,order_id,status FROM order_shipments WHERE id=? AND vendor_id=? FOR UPDATE');
            $shipmentLock->execute([$shipmentId, $vendorId]);
            $shipment = $shipmentLock->fetch(PDO::FETCH_ASSOC);
            if (!$shipment || !in_array($nextStatus, $shipmentTransitions[$shipment['status']] ?? [], true)) {
                throw new RuntimeException('This shipment transition is not allowed or does not belong to your store.');
            }
            $timestampColumn = [
                'dispatched' => 'dispatched_at',
                'shipped' => 'shipped_at',
                'out_for_delivery' => 'out_for_delivery_at',
                'delivered' => 'delivered_at',
            ][$nextStatus];
            $updateShipment = $pdo->prepare("UPDATE order_shipments SET status=?,tracking_id=?,tracking_note=?,{$timestampColumn}=NOW() WHERE id=? AND vendor_id=?");
            $updateShipment->execute([$nextStatus, $trackingId !== '' ? $trackingId : null, $trackingNote !== '' ? $trackingNote : null, $shipmentId, $vendorId]);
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
            $sellerSuccess = 'Shipment tracking updated.';
            audit_log('seller_shipment_updated', ['vendor_id' => $vendorId, 'shipment_id' => $shipmentId, 'status' => $nextStatus]);
        } elseif ($action === 'cycle_count_stock') {
            $cycleCount = normalize_inventory_cycle_count($_POST);
            $pdo->beginTransaction();
            $vendorLock = $pdo->prepare("SELECT id FROM vendors WHERE id=? AND user_id=? AND status='approved' FOR UPDATE");
            $vendorLock->execute([$vendorId, (int)$user['id']]);
            if (!$vendorLock->fetchColumn()) {
                throw new RuntimeException('Your approved store could not be verified.');
            }
            $productLock = $pdo->prepare("SELECT id,name,stock FROM products WHERE id=? AND vendor_id=? AND status<>'deleted' FOR UPDATE");
            $productLock->execute([$cycleCount['product_id'], $vendorId]);
            $countedProduct = $productLock->fetch(PDO::FETCH_ASSOC);
            if (!$countedProduct) {
                throw new RuntimeException('Product was not found or is no longer available.');
            }
            $previousStock = (int)$countedProduct['stock'];
            $stockUpdate = $pdo->prepare("UPDATE products SET stock=? WHERE id=? AND vendor_id=? AND status<>'deleted'");
            $stockUpdate->execute([$cycleCount['counted_stock'], $cycleCount['product_id'], $vendorId]);
            $cycleCountInsert = $pdo->prepare('INSERT INTO inventory_cycle_counts (vendor_id,product_id,actor_user_id,previous_stock,counted_stock,reason) VALUES (?,?,?,?,?,?)');
            $cycleCountInsert->execute([
                $vendorId,
                $cycleCount['product_id'],
                (int)$user['id'],
                $previousStock,
                $cycleCount['counted_stock'],
                $cycleCount['reason'],
            ]);
            $pdo->commit();
            audit_log('seller_inventory_cycle_count', [
                'vendor_id' => $vendorId,
                'product_id' => $cycleCount['product_id'],
                'previous_stock' => $previousStock,
                'counted_stock' => $cycleCount['counted_stock'],
            ]);
            $sellerSuccess = sprintf(app_translate('Physical count saved for %s: %d → %d.'), (string)$countedProduct['name'], $previousStock, $cycleCount['counted_stock']);
        } elseif ($action === 'update_payout_schedule') {
            $scheduleEnabled = filter_var($_POST['payout_schedule_enabled'] ?? null, FILTER_VALIDATE_INT);
            $minimum = filter_var($_POST['payout_schedule_minimum'] ?? null, FILTER_VALIDATE_FLOAT);
            $day = filter_var($_POST['payout_schedule_day'] ?? null, FILTER_VALIDATE_INT);
            if ($scheduleEnabled === false || !in_array($scheduleEnabled, [0, 1], true)
                || $minimum === false || $minimum < 1 || $minimum > 99999999.99
                || $day === false || $day < 1 || $day > 28) {
                throw new InvalidArgumentException('Choose a valid payout schedule, minimum amount, and day from 1 to 28.');
            }
            $scheduleUpdate = $pdo->prepare("UPDATE vendors SET payout_schedule_enabled=?,payout_schedule_minimum=?,payout_schedule_day=? WHERE id=? AND user_id=? AND status='approved'");
            $scheduleUpdate->execute([$scheduleEnabled, round($minimum, 2), $day, $vendorId, (int)$user['id']]);
            audit_log('seller_payout_schedule_updated', ['vendor_id' => $vendorId, 'enabled' => $scheduleEnabled, 'minimum' => round($minimum, 2), 'day' => $day]);
            $sellerSuccess = 'Payout schedule preferences saved.';
        } elseif ($action === 'toggle_store') {
            $storeOpen = filter_var($_POST['store_open'] ?? null, FILTER_VALIDATE_INT);
            if ($storeOpen === false || !in_array($storeOpen, [0, 1], true)) {
                throw new InvalidArgumentException('Choose whether your store is open or closed.');
            }
            $stmt = $pdo->prepare('UPDATE vendors SET store_open=? WHERE id=? AND user_id=? AND status=\'approved\'');
            $stmt->execute([$storeOpen, $vendorId, (int)$user['id']]);
            $sellerSuccess = $storeOpen ? 'Your store is now open.' : 'Your store is now closed to new orders.';
        } elseif ($action === 'update_bank_details') {
            $accountHolder = trim((string)($_POST['account_holder_name'] ?? ''));
            $bankName = trim((string)($_POST['bank_name'] ?? ''));
            $accountNumber = trim((string)($_POST['account_number'] ?? ''));
            $ifsc = strtoupper(trim((string)($_POST['ifsc_code'] ?? '')));
            $accountType = (string)($_POST['account_type'] ?? '');
            if ($accountHolder === '' || strlen($accountHolder) > 120 || $bankName === '' || strlen($bankName) > 120
                || !preg_match('/^\d{6,24}$/', $accountNumber)
                || !preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $ifsc)
                || !in_array($accountType, ['savings', 'current'], true)) {
                throw new InvalidArgumentException('Enter the account holder, bank, valid account number, IFSC, and account type.');
            }
            try {
                app_encryption_key();
            } catch (RuntimeException) {
                throw new InvalidArgumentException('Bank detail encryption is not configured. Please contact support.');
            }
            $encryptedDetails = encrypt_bank_details([
                'account_holder_name' => $accountHolder,
                'bank_name' => $bankName,
                'account_number' => $accountNumber,
                'ifsc_code' => $ifsc,
                'account_type' => $accountType,
            ]);
            $bankUpdate = $pdo->prepare('INSERT INTO vendor_bank_accounts (vendor_id,encrypted_details,updated_by_user_id) VALUES (?,?,?) ON DUPLICATE KEY UPDATE encrypted_details=VALUES(encrypted_details),updated_by_user_id=VALUES(updated_by_user_id),updated_at=NOW()');
            $bankUpdate->execute([$vendorId, $encryptedDetails, (int)$user['id']]);
            $sellerSuccess = 'Bank details saved securely for settlement.';
            audit_log('seller_bank_details_updated', ['vendor_id' => $vendorId]);
        } elseif ($action === 'update_store') {
            $shopName = trim((string)($_POST['shop_name'] ?? ''));
            $shopDescription = trim((string)($_POST['shop_description'] ?? ''));
            $shopPhone = preg_replace('/\D/', '', (string)($_POST['phone'] ?? ''));
            $shopAddress = trim((string)($_POST['address'] ?? ''));
            $city = trim((string)($_POST['city'] ?? ''));
            $state = trim((string)($_POST['state'] ?? ''));
            $pincode = trim((string)($_POST['pincode'] ?? ''));
            if ($shopName === '' || strlen($shopName) > 160 || strlen($shopDescription) > 5000 || strlen($shopPhone) !== 10 || strlen($shopAddress) > 10000 || strlen($city) > 100 || strlen($state) > 100 || !preg_match('/^\d{6}$/', $pincode)) {
                throw new InvalidArgumentException('Enter a shop name, valid 10-digit phone, full address, city, state, and 6-digit PIN code.');
            }
            $stmt = $pdo->prepare('UPDATE vendors SET shop_name=?,shop_description=?,phone=?,address=?,city=?,state=?,pincode=? WHERE id=? AND user_id=? AND status=\'approved\'');
            $stmt->execute([$shopName, $shopDescription, $shopPhone, $shopAddress, $city ?: null, $state ?: null, $pincode, $vendorId, (int)$user['id']]);
            $sellerSuccess = 'Store profile updated.';
        } elseif ($action === 'add') {
            $catalogIdInput = trim((string)($_POST['master_catalog_id'] ?? ''));
            $catalogId = $catalogIdInput === '' ? null : filter_var($catalogIdInput, FILTER_VALIDATE_INT);
            if ($catalogId === false || ($catalogId !== null && $catalogId < 1)) {
                throw new InvalidArgumentException('Choose a valid master catalog item.');
            }
            $catalogItem = $catalogId !== null ? active_master_catalog_item($pdo, (int)$catalogId) : null;
            $name = $catalogItem['name'] ?? trim((string)($_POST['name'] ?? ''));
            $brand = normalize_product_brand($_POST['brand'] ?? null)
                ?? normalize_product_brand($catalogItem['brand'] ?? null);
            $category = $catalogItem['category'] ?? trim((string)($_POST['category'] ?? ''));
            $description = trim((string)($_POST['description'] ?? ''));
            if ($description === '' && $catalogItem) {
                $description = (string)$catalogItem['description'];
            }
            $priceInput = trim((string)($_POST['price'] ?? ''));
            $price = $priceInput === '' && $catalogItem
                ? (float)$catalogItem['suggested_price']
                : filter_var($priceInput, FILTER_VALIDATE_FLOAT);
            $mrpInput = trim((string)($_POST['mrp'] ?? ''));
            $mrp = $catalogItem
                ? (float)$catalogItem['mrp']
                : ($mrpInput === '' ? null : filter_var($mrpInput, FILTER_VALIDATE_FLOAT));
            $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
            $unit = $catalogItem['unit'] ?? trim((string)($_POST['unit'] ?? ''));
            $compliance = normalize_product_compliance_fields($_POST);
            $nutrition = normalize_product_nutrition_fields($_POST);
            $richAttributes = normalize_product_rich_attributes($_POST);
            $variants = normalize_product_variant_fields($_POST);
            $image = trim((string)($_POST['image'] ?? ''));
            if ($image === '' && $catalogItem) {
                $image = (string)($catalogItem['image_url'] ?? '');
            }
            if ($name === '' || strlen($name) > 180 || $category === '' || strlen($category) > 80 || $unit === '' || strlen($unit) > 30 || strlen($description) > 65535 || $price === false || $price <= 0 || $price > 99999999.99 || ($mrp !== null && ($mrp === false || $mrp < $price || $mrp > 99999999.99)) || $stock === false || $stock < 0 || $stock > 4294967295) {
                throw new InvalidArgumentException('Enter a product name, category, unit, positive price, and non-negative stock.');
            }
            if ($compliance['barcode_number'] !== null) {
                $barcodeCheck = $pdo->prepare("SELECT id FROM products WHERE vendor_id=? AND barcode_number=? AND status<>'deleted' LIMIT 1");
                $barcodeCheck->execute([$vendorId, $compliance['barcode_number']]);
                if ($barcodeCheck->fetchColumn()) {
                    throw new InvalidArgumentException('This barcode is already used by another product in your store.');
                }
            }
            if ($variants['variant_group_key'] !== null) {
                $variantCheck = $pdo->prepare("SELECT id FROM products WHERE vendor_id=? AND variant_group_key=? AND variant_label=? AND status<>'deleted' LIMIT 1");
                $variantCheck->execute([$vendorId, $variants['variant_group_key'], $variants['variant_label']]);
                if ($variantCheck->fetchColumn()) {
                    throw new InvalidArgumentException('This variant label is already used in that product group.');
                }
            }
            validate_product_image_reference($image);
            $uploadedImage = store_product_image_upload($_FILES['image_file'] ?? null);
            if ($uploadedImage !== null) {
                $newProductImage = $uploadedImage;
                $image = $uploadedImage;
            }
            $imageGallery = normalize_product_image_gallery((string)($_POST['image_gallery_urls'] ?? ''), $image);
            $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-')) . '-' . bin2hex(random_bytes(4));
            $insertColumns = [
                'vendor_id', 'master_catalog_id', 'name', 'slug', 'barcode_number', 'brand', 'category', 'description',
                'price', 'mrp', 'stock', 'unit', 'variant_group_key', 'variant_label', 'image_url', 'image_gallery_json', 'hsn_code', 'expiry_date',
                'manufacturing_date', 'batch_number', 'country_of_origin', 'ingredients', 'allergen_information',
                'storage_instructions', 'nutrition_basis', 'serving_size',
                'energy_kcal', 'protein_g', 'carbohydrate_g', 'total_sugars_g', 'total_fat_g',
                'saturated_fat_g', 'sodium_mg',
            ];
            $stmt = $pdo->prepare(
                'INSERT INTO products (' . implode(',', $insertColumns) . ",status) VALUES ("
                . implode(',', array_fill(0, count($insertColumns), '?')) . ",'pending')"
            );
            $stmt->execute(array_merge([
                $vendorId,
                $catalogId,
                $name,
                $slug,
                $compliance['barcode_number'],
                $brand,
                $category,
                $description,
                $price,
                $mrp,
                $stock,
                $unit,
                $variants['variant_group_key'],
                $variants['variant_label'],
                $image !== '' ? $image : null,
                $imageGallery,
                $compliance['hsn_code'],
                $compliance['expiry_date'],
                $compliance['manufacturing_date'],
                $compliance['batch_number'],
                $compliance['country_of_origin'],
            ], array_values($richAttributes), array_values($nutrition)));
            $newProductImage = null;
            $sellerSuccess = 'Product submitted for review.';
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare("UPDATE products SET status='deleted',deleted_at=NOW(),variant_group_key=NULL,variant_label=NULL WHERE id=? AND vendor_id=? AND status<>'deleted'");
            $stmt->execute([(int)($_POST['id'] ?? 0), $vendorId]);
            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException('Product was not found or is no longer available.');
            }
            $sellerSuccess = 'Product removed from your listings.';
        } else {
            $catalogIdInput = trim((string)($_POST['master_catalog_id'] ?? ''));
            $catalogId = $catalogIdInput === '' ? null : filter_var($catalogIdInput, FILTER_VALIDATE_INT);
            if ($catalogId === false || ($catalogId !== null && $catalogId < 1)) {
                throw new InvalidArgumentException('Choose a valid master catalog item.');
            }
            $catalogItem = $catalogId !== null ? active_master_catalog_item($pdo, (int)$catalogId) : null;
            $name = $catalogItem['name'] ?? trim((string)($_POST['name'] ?? ''));
            $brand = normalize_product_brand($_POST['brand'] ?? null)
                ?? normalize_product_brand($catalogItem['brand'] ?? null);
            $category = $catalogItem['category'] ?? trim((string)($_POST['category'] ?? ''));
            $description = trim((string)($_POST['description'] ?? ''));
            if ($description === '' && $catalogItem) {
                $description = (string)$catalogItem['description'];
            }
            $priceInput = trim((string)($_POST['price'] ?? ''));
            $price = $priceInput === '' && $catalogItem
                ? (float)$catalogItem['suggested_price']
                : filter_var($priceInput, FILTER_VALIDATE_FLOAT);
            $mrpInput = trim((string)($_POST['mrp'] ?? ''));
            $mrp = $catalogItem
                ? (float)$catalogItem['mrp']
                : ($mrpInput === '' ? null : filter_var($mrpInput, FILTER_VALIDATE_FLOAT));
            $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
            $unit = $catalogItem['unit'] ?? trim((string)($_POST['unit'] ?? ''));
            $compliance = normalize_product_compliance_fields($_POST);
            $nutrition = normalize_product_nutrition_fields($_POST);
            $richAttributes = normalize_product_rich_attributes($_POST);
            $variants = normalize_product_variant_fields($_POST);
            $removeImage = (string)($_POST['remove_image'] ?? '') === '1';
            $image = $removeImage ? product_image_hidden_marker() : trim((string)($_POST['image'] ?? ''));
            if ($image === '' && !$removeImage && $catalogItem) {
                $image = (string)($catalogItem['image_url'] ?? '');
            }
            if ($name === '' || strlen($name) > 180 || $category === '' || strlen($category) > 80 || $unit === '' || strlen($unit) > 30 || strlen($description) > 65535 || $price === false || $price <= 0 || $price > 99999999.99 || ($mrp !== null && ($mrp === false || $mrp < $price || $mrp > 99999999.99)) || $stock === false || $stock < 0 || $stock > 4294967295) {
                throw new InvalidArgumentException('Enter valid product details, a positive price, and non-negative stock.');
            }
            validate_product_image_reference($image);
            $productId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            if ($productId === false || $productId < 1) {
                throw new InvalidArgumentException('Choose a valid product.');
            }
            $ownedProduct = $pdo->prepare("SELECT id FROM products WHERE id=? AND vendor_id=? AND status<>'deleted'");
            $ownedProduct->execute([$productId, $vendorId]);
            if (!$ownedProduct->fetchColumn()) {
                throw new RuntimeException('Product was not found or is no longer available.');
            }
            if ($compliance['barcode_number'] !== null) {
                $barcodeCheck = $pdo->prepare("SELECT id FROM products WHERE vendor_id=? AND barcode_number=? AND status<>'deleted' AND id<>? LIMIT 1");
                $barcodeCheck->execute([$vendorId, $compliance['barcode_number'], $productId]);
                if ($barcodeCheck->fetchColumn()) {
                    throw new InvalidArgumentException('This barcode is already used by another product in your store.');
                }
            }
            if ($variants['variant_group_key'] !== null) {
                $variantCheck = $pdo->prepare("SELECT id FROM products WHERE vendor_id=? AND variant_group_key=? AND variant_label=? AND status<>'deleted' AND id<>? LIMIT 1");
                $variantCheck->execute([$vendorId, $variants['variant_group_key'], $variants['variant_label'], $productId]);
                if ($variantCheck->fetchColumn()) {
                    throw new InvalidArgumentException('This variant label is already used in that product group.');
                }
            }
            $uploadedImage = store_product_image_upload($_FILES['image_file'] ?? null);
            if ($uploadedImage !== null) {
                $newProductImage = $uploadedImage;
                $image = $uploadedImage;
            }
            $imageGallery = normalize_product_image_gallery((string)($_POST['image_gallery_urls'] ?? ''), $image);
            $stmt = $pdo->prepare("UPDATE products SET master_catalog_id=?,name=?,barcode_number=?,brand=?,category=?,description=?,image_url=?,image_gallery_json=?,price=?,mrp=?,stock=?,unit=?,variant_group_key=?,variant_label=?,hsn_code=?,expiry_date=?,manufacturing_date=?,batch_number=?,country_of_origin=?,ingredients=?,allergen_information=?,storage_instructions=?,nutrition_basis=?,serving_size=?,energy_kcal=?,protein_g=?,carbohydrate_g=?,total_sugars_g=?,total_fat_g=?,saturated_fat_g=?,sodium_mg=?,status=IF(status='rejected','pending',status) WHERE id=? AND vendor_id=? AND status<>'deleted'");
            $stmt->execute(array_merge([
                $catalogId,
                $name,
                $compliance['barcode_number'],
                $brand,
                $category,
                $description,
                $image !== '' ? $image : null,
                $imageGallery,
                $price,
                $mrp,
                $stock,
                $unit,
                $variants['variant_group_key'],
                $variants['variant_label'],
                $compliance['hsn_code'],
                $compliance['expiry_date'],
                $compliance['manufacturing_date'],
                $compliance['batch_number'],
                $compliance['country_of_origin'],
                $richAttributes['ingredients'],
                $richAttributes['allergen_information'],
                $richAttributes['storage_instructions'],
            ], array_values($nutrition), [
                $productId,
                $vendorId,
            ]));
            $newProductImage = null;
            $sellerSuccess = 'Product details updated.';
        }
        if (!in_array($action, ['update_shipment', 'update_bank_details', 'import_workbook', 'cycle_count_stock', 'record_product_temperature'], true)) {
            audit_log('seller_action', ['action' => $action, 'vendor_id' => $vendorId, 'record_id' => (int)($_POST['id'] ?? 0)]);
        }
    } catch (InvalidArgumentException $e) {
        if ($newProductImage !== null) {
            delete_product_image_upload($newProductImage);
            $newProductImage = null;
        }
        if ($pdo && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $sellerError = $e->getMessage();
    } catch (Throwable $e) {
        if ($newProductImage !== null) {
            delete_product_image_upload($newProductImage);
            $newProductImage = null;
        }
        if ($pdo && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log(($action === 'record_product_temperature' ? 'Seller temperature log action failed: ' : 'Seller product update failed: ') . $e->getMessage());
        $sellerError = $action === 'record_product_temperature'
            ? 'The temperature reading could not be saved. Please try again.'
            : ($action === 'quote_shipping'
                ? (in_array($e->getMessage(), [
                    'Shiprocket quote service is not configured.',
                    'Shiprocket courier quotes are temporarily unavailable.',
                    'Shiprocket returned an invalid courier quote response.',
                    'Shiprocket returned an invalid quote response.',
                    'Shiprocket authentication did not return a valid token.',
                    'Enter valid six-digit pickup and delivery PIN codes.',
                    'Package weight must be between 0.01 and 1000 kg.',
                    'Choose a valid shipment and package weight.',
                    'Courier quotes are only available for your unshipped orders.',
                ], true) ? $e->getMessage() : 'Shiprocket courier quotes are temporarily unavailable.')
                : 'The product could not be updated. Please try again.');
    }
}

$cycleCountHistoryByProduct = [];
try {
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE vendor_id=? AND status='approved'");
    $countStmt->execute([$vendorId]);
    $activeProductCount = (int)$countStmt->fetchColumn();

    $pendingStmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE vendor_id=? AND status='pending'");
    $pendingStmt->execute([$vendorId]);
    $pendingProductCount = (int)$pendingStmt->fetchColumn();

    $lowStockStmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE vendor_id=? AND status='approved' AND stock<=5");
    $lowStockStmt->execute([$vendorId]);
    $lowStockCount = (int)$lowStockStmt->fetchColumn();

    $orderCountStmt = $pdo->prepare("SELECT COUNT(DISTINCT o.id) FROM orders o INNER JOIN order_items oi ON oi.order_id=o.id WHERE oi.vendor_id=? AND o.order_status NOT IN ('awaiting_payment','delivered','cancelled','returned','refunded')");
    $orderCountStmt->execute([$vendorId]);
    $openOrderCount = (int)$orderCountStmt->fetchColumn();

    $commissionStmt = $pdo->prepare('SELECT commission_percent FROM vendors WHERE id=?');
    $commissionStmt->execute([$vendorId]);
    $commissionPercent = (float)$commissionStmt->fetchColumn();
    $storeStmt = $pdo->prepare('SELECT shop_name,shop_description,phone,address,city,state,pincode,store_open FROM vendors WHERE id=? AND user_id=?');
    $storeStmt->execute([$vendorId, (int)$user['id']]);
    $storeProfile = $storeStmt->fetch(PDO::FETCH_ASSOC) ?: [];
    try {
        $payoutScheduleStmt = $pdo->prepare('SELECT payout_schedule_enabled,payout_schedule_minimum,payout_schedule_day FROM vendors WHERE id=? AND user_id=?');
        $payoutScheduleStmt->execute([$vendorId, (int)$user['id']]);
        $storeProfile = array_merge($storeProfile, $payoutScheduleStmt->fetch(PDO::FETCH_ASSOC) ?: []);
    } catch (PDOException $e) {
        $storeProfile['payout_schedule_enabled'] = 0;
        $storeProfile['payout_schedule_minimum'] = 1000;
        $storeProfile['payout_schedule_day'] = 1;
    }

    $paidSalesStmt = $pdo->prepare("SELECT COALESCE(SUM(oi.subtotal),0) FROM orders o INNER JOIN order_items oi ON oi.order_id=o.id INNER JOIN order_shipments s ON s.order_id=o.id AND s.vendor_id=oi.vendor_id AND s.status='delivered' WHERE oi.vendor_id=? AND o.payment_status='paid'");
    $paidSalesStmt->execute([$vendorId]);
    $paidSales = (float)$paidSalesStmt->fetchColumn();
    $estimatedCommission = $paidSales * $commissionPercent / 100;
    $estimatedNetPayout = $paidSales - $estimatedCommission;

    $productsStmt = $pdo->prepare("SELECT id,sku,master_catalog_id,name,brand,category,description,image_url,image_gallery_json,barcode_number,hsn_code,expiry_date,manufacturing_date,batch_number,country_of_origin,ingredients,allergen_information,storage_instructions,price,mrp,unit,variant_group_key,variant_label,stock,status,nutrition_basis,serving_size,energy_kcal,protein_g,carbohydrate_g,total_sugars_g,total_fat_g,saturated_fat_g,sodium_mg FROM products WHERE vendor_id=? AND status<>'deleted' ORDER BY id DESC LIMIT 50");
    $productsStmt->execute([$vendorId]);
    $sellerProducts = $productsStmt->fetchAll(PDO::FETCH_ASSOC);
    $sellerExpiringProductsStmt = $pdo->prepare(
        "SELECT id,name,batch_number,expiry_date,stock
         FROM products
         WHERE vendor_id=? AND status='approved' AND deleted_at IS NULL
           AND stock>0 AND expiry_date IS NOT NULL
         ORDER BY expiry_date ASC,id ASC
         LIMIT 50"
    );
    $sellerExpiringProductsStmt->execute([$vendorId]);
    $sellerExpiringProducts = $sellerExpiringProductsStmt->fetchAll(PDO::FETCH_ASSOC);
    $cycleHistoryStmt = $pdo->prepare(
        'SELECT history.product_id,history.previous_stock,history.counted_stock,history.reason,history.created_at
         FROM inventory_cycle_counts history
         INNER JOIN (
             SELECT product_id,MAX(id) AS latest_id
             FROM inventory_cycle_counts
             WHERE vendor_id=?
             GROUP BY product_id
         ) latest ON latest.latest_id=history.id
         WHERE history.vendor_id=?'
    );
    $cycleHistoryStmt->execute([$vendorId, $vendorId]);
    foreach ($cycleHistoryStmt->fetchAll(PDO::FETCH_ASSOC) as $cycleHistory) {
        $cycleCountHistoryByProduct[(int)$cycleHistory['product_id']] = $cycleHistory;
    }

    $sellerCategories = array_values(array_unique(array_merge(
        grocery_categories(),
        $pdo->query("SELECT DISTINCT category FROM products WHERE status='approved' AND deleted_at IS NULL ORDER BY category")->fetchAll(PDO::FETCH_COLUMN)
    )));
    $masterCatalogItems = $pdo->query('SELECT id,name,brand,category,description,unit,suggested_price,mrp,image_url FROM master_product_catalog WHERE is_active=1 ORDER BY category,name LIMIT 250')->fetchAll(PDO::FETCH_ASSOC);
    $sellerBrands = [];
    foreach (array_merge(array_column($sellerProducts, 'brand'), array_column($masterCatalogItems, 'brand')) as $sellerBrand) {
        $sellerBrand = trim((string)$sellerBrand);
        if ($sellerBrand !== '') {
            $sellerBrands[strtolower($sellerBrand)] = $sellerBrand;
        }
    }
    $couponStmt = $pdo->prepare("SELECT id,code,discount_type,discount_value,min_order,max_discount,starts_on,expires_on,usage_limit,used_count,is_active,'Your store' AS shop_name FROM coupons WHERE owner_user_id=? AND vendor_id=? ORDER BY created_at DESC LIMIT 50");
    $couponStmt->execute([(int)$user['id'], $vendorId]);
    $couponRows = $couponStmt->fetchAll(PDO::FETCH_ASSOC);

    $ordersStmt = $pdo->prepare('SELECT s.id AS shipment_id,s.status AS shipment_status,s.tracking_id,s.tracking_note,o.id AS order_id,o.order_number,o.created_at,o.pincode,o.payment_method,COUNT(oi.id) AS item_count,SUM(oi.subtotal) AS vendor_subtotal FROM order_shipments s INNER JOIN orders o ON o.id=s.order_id INNER JOIN order_items oi ON oi.order_id=o.id AND oi.vendor_id=s.vendor_id WHERE s.vendor_id=? GROUP BY s.id,s.status,s.tracking_id,s.tracking_note,o.id,o.order_number,o.created_at,o.pincode,o.payment_method ORDER BY o.created_at DESC LIMIT 20');
    $ordersStmt->execute([$vendorId]);
    $sellerOrders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);
    $availablePayout = seller_available_payout($pdo, $vendorId);
    $payoutHistoryStmt = $pdo->prepare('SELECT id,amount,status,provider_reference,resolution_note,created_at FROM seller_payout_requests WHERE vendor_id=? ORDER BY created_at DESC LIMIT 50');
    $payoutHistoryStmt->execute([$vendorId]);
    $payoutHistory = $payoutHistoryStmt->fetchAll(PDO::FETCH_ASSOC);
    $returnRequestsStmt = $pdo->prepare("SELECT r.id,r.order_id,r.reason,r.status,r.created_at,o.order_number,u.name AS customer_name FROM return_requests r INNER JOIN orders o ON o.id=r.order_id INNER JOIN users u ON u.id=r.requested_by_user_id WHERE r.vendor_id=? ORDER BY (r.status='pending') DESC,r.created_at DESC LIMIT 50");
    $returnRequestsStmt->execute([$vendorId]);
    $sellerReturnRequests = $returnRequestsStmt->fetchAll(PDO::FETCH_ASSOC);
    try {
        $pickupStmt = $pdo->prepare("SELECT id,pickup_status,pickup_scheduled_at,pickup_tracking_id,pickup_note FROM return_requests WHERE vendor_id=?");
        $pickupStmt->execute([$vendorId]);
        $pickupByRequestId = [];
        foreach ($pickupStmt->fetchAll(PDO::FETCH_ASSOC) as $pickupRequest) {
            $pickupByRequestId[(int)$pickupRequest['id']] = $pickupRequest;
        }
        foreach ($sellerReturnRequests as &$sellerReturnRequest) {
            $pickupRequest = $pickupByRequestId[(int)$sellerReturnRequest['id']] ?? [];
            $sellerReturnRequest = array_merge($sellerReturnRequest, $pickupRequest);
        }
        unset($sellerReturnRequest);
    } catch (PDOException $e) {
        foreach ($sellerReturnRequests as &$sellerReturnRequest) {
            $sellerReturnRequest['pickup_status'] = 'not_requested';
        }
        unset($sellerReturnRequest);
    }
    $bankDetailsStmt = $pdo->prepare('SELECT encrypted_details FROM vendor_bank_accounts WHERE vendor_id=?');
    $bankDetailsStmt->execute([$vendorId]);
    $encryptedBankDetails = $bankDetailsStmt->fetchColumn();
} catch (Throwable $e) {
    error_log('Seller dashboard data lookup failed: ' . $e->getMessage());
    $sellerError = 'Seller dashboard data is temporarily unavailable.';
    $activeProductCount = 0;
    $pendingProductCount = 0;
    $lowStockCount = 0;
    $openOrderCount = 0;
    $commissionPercent = 0;
    $storeProfile = [];
    $paidSales = 0;
    $estimatedCommission = 0;
    $estimatedNetPayout = 0;
    $sellerProducts = [];
    $sellerExpiringProducts = [];
    $sellerCategories = [];
    $couponRows = [];
    $sellerOrders = [];
    $availablePayout = 0;
    $payoutHistory = [];
    $sellerReturnRequests = [];
    $encryptedBankDetails = null;
}
$sellerBankDetails = [];
$bankEncryptionReady = true;
try {
    app_encryption_key();
    if ($encryptedBankDetails) {
        $sellerBankDetails = decrypt_bank_details((string)$encryptedBankDetails);
    }
} catch (RuntimeException $e) {
    $bankEncryptionReady = false;
    error_log('Seller bank detail decryption failed for vendor id ' . $vendorId . ': ' . $e->getMessage());
    $sellerError = 'Bank details cannot be loaded because the encryption key is missing or invalid.';
}
if ($activeSellerTab === 'orders' && $sellerOrders) {
    try {
        $sellerOrderDeliveryPreferences = order_delivery_preferences_map($pdo, array_column($sellerOrders, 'order_id'));
    } catch (Throwable $e) {
        error_log('Seller order delivery preference lookup failed for vendor id ' . $vendorId . ': ' . $e->getMessage());
        $sellerOrderDeliveryPreferencesError = $e instanceof PDOException && order_delivery_preferences_table_missing($e)
            ? 'Gift messages and preferred dates are unavailable until migration 021 is applied.'
            : 'Gift messages and preferred dates are temporarily unavailable.';
    }
}
if ($activeSellerTab === 'analytics') {
    try {
        $sellerAnalyticsRange = seller_sales_report_date_range(null, null);
        $sellerAnalytics = seller_analytics_data($pdo, $vendorId, $sellerAnalyticsRange);
    } catch (Throwable $e) {
        error_log('Seller analytics lookup failed for vendor id ' . $vendorId . ': ' . $e->getMessage());
        $sellerAnalyticsError = 'Sales analytics are temporarily unavailable.';
    }
}
$sellerReplenishmentSuggestions = [];
$sellerReplenishmentError = '';
$sellerSlowSkuSuggestions = [];
$sellerSlowSkuError = '';
$sellerSkuAssortmentRanking = [];
$sellerSkuAssortmentRankingError = '';
$sellerTemperatureLogs = [];
$sellerTemperatureLogsError = '';
if ($activeSellerTab === 'products') {
    try {
        $sellerTemperatureLogs = seller_product_temperature_logs($pdo, $vendorId);
    } catch (Throwable $e) {
        error_log('Seller product temperature log lookup failed for vendor id ' . $vendorId . ': ' . $e->getMessage());
        $sellerTemperatureLogsError = 'Product temperature logs are temporarily unavailable.';
    }
    try {
        $sellerSkuAssortmentRanking = seller_sku_assortment_ranking($pdo, $vendorId);
    } catch (Throwable $e) {
        error_log('Seller SKU assortment ranking lookup failed for vendor id ' . $vendorId . ': ' . $e->getMessage());
        $sellerSkuAssortmentRankingError = 'Assortment ranking is temporarily unavailable.';
    }
    try {
        $sellerReplenishmentSuggestions = seller_replenishment_suggestions($pdo, $vendorId);
    } catch (Throwable $e) {
        error_log('Seller replenishment lookup failed for vendor id ' . $vendorId . ': ' . $e->getMessage());
        $sellerReplenishmentError = 'Replenishment suggestions are temporarily unavailable.';
    }
    try {
        $sellerSlowSkuSuggestions = seller_slow_sku_suggestions($pdo, $vendorId);
    } catch (Throwable $e) {
        error_log('Seller slow-SKU review lookup failed for vendor id ' . $vendorId . ': ' . $e->getMessage());
        $sellerSlowSkuError = 'Slow-stock review suggestions are temporarily unavailable.';
    }
}
?>
<section class="panel-page seller-panel"><div class="container panel-layout">
<details class="panel-sidebar panel-sidebar-drawer" open><summary><?= esc(app_translate('Seller Center navigation')) ?></summary><strong><?= esc(app_translate('Seller Center')) ?></strong>
<?php foreach ($sellerTabs as $tab => $label): ?><a data-panel-nav-link href="<?= esc(app_url('seller-dashboard', ['tab' => $tab])) ?>"<?= $activeSellerTab === $tab ? ' class="active" aria-current="page"' : '' ?>><?= esc($label) ?></a><?php endforeach; ?>
</details>
<main id="seller-dashboard-content"><div class="panel-heading"><div><p><?= esc(app_translate('Seller dashboard')) ?></p><h1><?= esc($sellerTabs[$activeSellerTab]) ?></h1></div><div><a class="button ghost" href="<?= esc(app_url('account')) ?>"><?= esc(app_translate('Edit personal profile')) ?></a> <a class="button primary" href="<?= esc(app_url('seller-dashboard', ['tab' => 'products'])) ?>#add-product"><?= esc(app_translate('Add product')) ?></a> <a class="button primary" href="<?= esc(app_url('shop')) ?>"><?= esc(app_translate('View storefront')) ?></a></div></div>
<?php if ($sellerError): ?><p class="form-error" role="alert"><?= esc(app_translate($sellerError)) ?></p><?php endif; ?>
<?php if ($sellerSuccess): ?><p class="form-success" role="status"><?= esc(app_translate($sellerSuccess)) ?></p><?php endif; ?>
<?php if ($activeSellerTab === 'overview'): ?>
<div class="stat-grid"><article><span><?= esc(app_translate('Active products')) ?></span><strong><?= $activeProductCount ?></strong><small><?= esc(app_translate('Approved listings')) ?></small></article><article><span><?= esc(app_translate('Pending review')) ?></span><strong><?= $pendingProductCount ?></strong><small><?= esc(app_translate('Awaiting moderation')) ?></small></article><article><span><?= esc(app_translate('Low stock')) ?></span><strong><?= $lowStockCount ?></strong><small><?= esc(app_translate('Five units or fewer')) ?></small></article><article><span><?= esc(app_translate('Open orders')) ?></span><strong><?= $openOrderCount ?></strong><small><?= esc(app_translate('Across your products')) ?></small></article></div>
<?php elseif ($activeSellerTab === 'analytics'): ?>
<div class="panel-card">
    <div class="panel-card-head"><h2><?= esc(app_translate('Sales analytics · last 30 days')) ?></h2><span><?= esc($sellerAnalytics['range']['from'] ?? '') ?> <?= esc(app_translate('to')) ?> <?= esc($sellerAnalytics['range']['to'] ?? '') ?></span></div>
    <?php if ($sellerAnalyticsError !== ''): ?><p class="form-error" role="alert"><?= esc(app_translate($sellerAnalyticsError)) ?></p>
    <?php elseif ($sellerAnalytics !== null): ?>
        <?php $analyticsTotals = seller_analytics_totals($sellerAnalytics['daily']); ?>
        <div class="stat-grid"><article><span><?= esc(app_translate('Orders')) ?></span><strong><?= $analyticsTotals['orders'] ?></strong><small><?= esc(app_translate('Includes all shipment statuses')) ?></small></article><article><span><?= esc(app_translate('Units ordered')) ?></span><strong><?= $analyticsTotals['units'] ?></strong><small><?= esc(app_translate('Across your orders')) ?></small></article><article><span><?= esc(app_translate('Paid delivered sales')) ?></span><strong>₹<?= number_format($analyticsTotals['delivered_paid_sales'], 2) ?></strong><small><?= esc(app_translate('Seller item subtotal; estimate before adjustments')) ?></small></article></div>
        <h3><?= esc(app_translate('Daily activity')) ?></h3>
        <?php if ($sellerAnalytics['daily']): ?><div class="table-wrap"><table><thead><tr><th><?= esc(app_translate('Date')) ?></th><th><?= esc(app_translate('Orders')) ?></th><th><?= esc(app_translate('Units ordered')) ?></th><th><?= esc(app_translate('Paid delivered sales')) ?></th></tr></thead><tbody>
            <?php foreach ($sellerAnalytics['daily'] as $analyticsDay): ?><tr><td><?= esc(date('d M Y', strtotime((string)$analyticsDay['activity_date']))) ?></td><td><?= (int)$analyticsDay['order_count'] ?></td><td><?= (int)$analyticsDay['units_ordered'] ?></td><td>₹<?= number_format((float)$analyticsDay['delivered_paid_sales'], 2) ?></td></tr><?php endforeach; ?>
        </tbody></table></div><?php else: ?><p><?= esc(app_translate('No orders were recorded in this period.')) ?></p><?php endif; ?>
        <h3><?= esc(app_translate('Shipment status')) ?></h3>
        <?php if ($sellerAnalytics['shipment_statuses']): ?><div class="table-wrap"><table><thead><tr><th><?= esc(app_translate('Status')) ?></th><th><?= esc(app_translate('Shipments')) ?></th></tr></thead><tbody>
            <?php foreach ($sellerAnalytics['shipment_statuses'] as $shipmentStatus): ?><tr><td><?= esc(app_translate(ucwords(str_replace('_', ' ', (string)$shipmentStatus['status'])))) ?></td><td><?= (int)$shipmentStatus['shipment_count'] ?></td></tr><?php endforeach; ?>
        </tbody></table></div><?php else: ?><p><?= esc(app_translate('No shipments were recorded in this period.')) ?></p><?php endif; ?>
        <p class="form-hint"><?= esc(app_translate('Only orders assigned to your store are included. Sales figures use paid, delivered shipments and may not reflect later adjustments or manual refunds.')) ?></p>
    <?php endif; ?>
</div>
<?php elseif ($activeSellerTab === 'earnings'): ?>
<div class="stat-grid" id="seller-earnings"><article><span><?= esc(app_translate('Gross sales')) ?></span><strong>₹<?= number_format($paidSales, 2) ?></strong><small><?= esc(app_translate('Paid, delivered orders')) ?></small></article><article><span><?= esc(app_translate('Estimated commission')) ?></span><strong>₹<?= number_format($estimatedCommission, 2) ?></strong><small><?= esc(app_translate('Current rate:')) ?> <?= number_format($commissionPercent, 2) ?>%</small></article><article><span><?= esc(app_translate('Estimated net payout')) ?></span><strong>₹<?= number_format($estimatedNetPayout, 2) ?></strong><small><?= esc(app_translate('Before any other adjustments')) ?></small></article></div>
<?php elseif ($activeSellerTab === 'profile'): ?>
<div class="panel-card" id="seller-profile"><div class="panel-card-head"><h2><?= esc(app_translate('Store profile')) ?></h2></div>
<form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="update_store"><label><span><?= esc(app_translate('Shop name')) ?></span><input name="shop_name" maxlength="160" value="<?= esc($storeProfile['shop_name'] ?? '') ?>" required></label><label><span><?= esc(app_translate('Store mobile')) ?></span><input name="phone" type="tel" pattern="[0-9]{10}" value="<?= esc($storeProfile['phone'] ?? '') ?>" required></label><label><span><?= esc(app_translate('PIN code')) ?></span><input name="pincode" inputmode="numeric" pattern="[0-9]{6}" value="<?= esc($storeProfile['pincode'] ?? '') ?>" required></label><label><span><?= esc(app_translate('City')) ?></span><input name="city" maxlength="100" value="<?= esc($storeProfile['city'] ?? '') ?>"></label><label><span><?= esc(app_translate('State')) ?></span><input name="state" maxlength="100" value="<?= esc($storeProfile['state'] ?? '') ?>"></label><label class="full"><span><?= esc(app_translate('Store address')) ?></span><textarea name="address" rows="3" maxlength="10000" required><?= esc($storeProfile['address'] ?? '') ?></textarea></label><label class="full"><span><?= esc(app_translate('Store description')) ?></span><textarea name="shop_description" rows="3" maxlength="5000"><?= esc($storeProfile['shop_description'] ?? '') ?></textarea></label><button class="button primary" type="submit"><?= esc(app_translate('Save store profile')) ?></button></form>
<form method="post" class="form-grid store-toggle-form"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_store"><input type="hidden" name="store_open" value="<?= !empty($storeProfile['store_open']) ? '0' : '1' ?>"><p><?= esc(app_translate('Store status:')) ?> <strong><?= esc(app_translate(!empty($storeProfile['store_open']) ? 'Open for orders' : 'Closed to new orders')) ?></strong></p><button class="button ghost" type="submit"><?= esc(app_translate(!empty($storeProfile['store_open']) ? 'Close store' : 'Open store')) ?></button></form>
</div>
<div class="panel-card" id="seller-bank-details"><div class="panel-card-head"><h2><?= esc(app_translate('Bank details for payouts')) ?></h2></div>
<p><?= esc(app_translate('Bank account details are encrypted before storage. Only you and authorized administrators can view them.')) ?></p>
<?php if (!$bankEncryptionReady): ?><p class="form-error" role="alert"><?= esc(app_translate('Bank details are unavailable until the encryption key is configured correctly.')) ?></p><?php else: ?>
<form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="update_bank_details">
<label><span><?= esc(app_translate('Account holder name')) ?></span><input name="account_holder_name" maxlength="120" value="<?= esc($sellerBankDetails['account_holder_name'] ?? '') ?>" autocomplete="name" required></label>
<label><span><?= esc(app_translate('Bank name')) ?></span><input name="bank_name" maxlength="120" value="<?= esc($sellerBankDetails['bank_name'] ?? '') ?>" required></label>
<label><span><?= esc(app_translate('Account number')) ?></span><input name="account_number" inputmode="numeric" pattern="[0-9]{6,24}" maxlength="24" value="<?= esc($sellerBankDetails['account_number'] ?? '') ?>" autocomplete="off" required></label>
<label><span><?= esc(app_translate('IFSC code')) ?></span><input name="ifsc_code" maxlength="11" pattern="[A-Za-z]{4}0[A-Za-z0-9]{6}" value="<?= esc($sellerBankDetails['ifsc_code'] ?? '') ?>" required></label>
<label><span><?= esc(app_translate('Account type')) ?></span><select name="account_type" required><option value="savings" <?= ($sellerBankDetails['account_type'] ?? '') === 'savings' ? 'selected' : '' ?>><?= esc(app_translate('Savings')) ?></option><option value="current" <?= ($sellerBankDetails['account_type'] ?? '') === 'current' ? 'selected' : '' ?>><?= esc(app_translate('Current')) ?></option></select></label>
<button class="button primary" type="submit"><?= esc(app_translate('Save bank details')) ?></button></form>
<?php endif; ?>
</div>
<?php elseif ($activeSellerTab === 'coupons'): ?>
<?php require __DIR__ . '/../parts/coupon-manager.php'; ?>
<?php elseif ($activeSellerTab === 'products'): ?>
<div class="panel-card" id="seller-products"><div class="panel-card-head"><h2><?= esc(app_translate('Your products')) ?></h2><a class="button primary" href="#add-product"><?= esc(app_translate('Add product')) ?></a></div>
<p><?= esc(app_translate('New products are reviewed by an administrator before they appear in the marketplace.')) ?></p>
<section class="panel-card" aria-labelledby="expiry-first-heading">
<div class="panel-card-head"><h2 id="expiry-first-heading"><?= esc(app_translate('Expiry-first stock review')) ?></h2></div>
<p><?= esc(app_translate('In-stock products are ordered by their earliest recorded expiry date. This is a review aid; multi-batch allocation is not enabled.')) ?></p>
<?php if ($sellerExpiringProducts): ?><div class="table-wrap"><table><thead><tr><th><?= esc(app_translate('Product')) ?></th><th><?= esc(app_translate('Batch number')) ?></th><th><?= esc(app_translate('Expiry date')) ?></th><th><?= esc(app_translate('Stock')) ?></th><th><?= esc(app_translate('Shelf life')) ?></th></tr></thead><tbody>
<?php foreach ($sellerExpiringProducts as $expiryProduct): $expiryStatus = product_shelf_life_status($expiryProduct['expiry_date'] ?? null); ?>
<tr><td><?= esc($expiryProduct['name']) ?></td><td><?= esc($expiryProduct['batch_number'] ?: '—') ?></td><td><?= esc($expiryProduct['expiry_date']) ?></td><td><?= (int)$expiryProduct['stock'] ?></td><td><?= esc(app_translate($expiryStatus['label'])) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div><?php else: ?><p><?= esc(app_translate('No in-stock products have an expiry date recorded.')) ?></p><?php endif; ?>
</section>
<?php
$sellerCategoryTemplateWarning = '';
try {
    $sellerCategoryTemplates = product_category_attribute_templates_for($pdo);
} catch (Throwable $e) {
    error_log('Seller category templates could not be loaded: ' . $e->getMessage());
    $sellerCategoryTemplates = product_category_attribute_templates();
    $sellerCategoryTemplateWarning = 'Category field suggestions are unavailable because their configuration could not be loaded.';
}
$categoryAttributeTemplates = array_map(
    static fn(array $fields): array => array_map('app_translate', $fields),
    $sellerCategoryTemplates
);
?>
<script type="application/json" id="product-category-attribute-templates" data-heading="<?= esc(app_translate('Suggested category fields (optional)')) ?>"><?= json_encode($categoryAttributeTemplates, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?></script>
<?php if ($sellerCategoryTemplateWarning !== ''): ?><p class="form-error" role="alert"><?= esc(app_translate($sellerCategoryTemplateWarning)) ?></p><?php endif; ?>
<p class="form-hint"><?= esc(app_translate('These are optional listing hints and do not determine regulatory compliance.')) ?></p>
<section class="panel-card" aria-labelledby="temperature-log-heading">
<div class="panel-card-head"><h2 id="temperature-log-heading"><?= esc(app_translate('Manual cold-item temperature log')) ?></h2></div>
<p><?= esc(app_translate('Record a product temperature in Celsius for observation. The app does not infer food-safety pass or fail from a reading.')) ?></p>
<?php if ($sellerTemperatureLogsError !== ''): ?><p class="form-error" role="alert"><?= esc(app_translate($sellerTemperatureLogsError)) ?></p><?php endif; ?>
<?php if ($sellerProducts && $sellerTemperatureLogsError === ''): ?><form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="record_product_temperature">
<label><span><?= esc(app_translate('Product')) ?></span><select name="product_id" required><?php foreach ($sellerProducts as $temperatureProduct): if ($temperatureProduct['status'] === 'deleted') { continue; } ?><option value="<?= (int)$temperatureProduct['id'] ?>"><?= esc($temperatureProduct['name']) ?></option><?php endforeach; ?></select></label>
<label><span><?= esc(app_translate('Temperature (°C)')) ?></span><input type="number" name="temperature_c" min="-80" max="100" step="0.01" required></label>
<label class="full"><span><?= esc(app_translate('Note (optional)')) ?></span><textarea name="note" rows="2" maxlength="500"></textarea></label>
<button class="button primary" type="submit"><?= esc(app_translate('Save temperature reading')) ?></button></form><?php elseif (!$sellerProducts): ?><p><?= esc(app_translate('Add a product before recording a temperature reading.')) ?></p><?php endif; ?>
<?php if ($sellerTemperatureLogs): ?><div class="table-wrap"><table><thead><tr><th><?= esc(app_translate('Recorded at')) ?></th><th><?= esc(app_translate('Product')) ?></th><th><?= esc(app_translate('Temperature (°C)')) ?></th><th><?= esc(app_translate('Note')) ?></th></tr></thead><tbody>
<?php foreach ($sellerTemperatureLogs as $temperatureLog): ?><tr><td><?= esc(date('d M Y H:i', strtotime((string)$temperatureLog['recorded_at']))) ?></td><td><?= esc($temperatureLog['name']) ?></td><td><?= number_format((float)$temperatureLog['temperature_c'], 2) ?></td><td><?= esc($temperatureLog['note'] ?? '') ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php elseif ($sellerTemperatureLogsError === ''): ?><p><?= esc(app_translate('No temperature readings have been recorded.')) ?></p><?php endif; ?>
</section>
<section class="panel-card" aria-labelledby="assortment-ranking-heading">
<div class="panel-card-head"><h2 id="assortment-ranking-heading"><?= esc(app_translate('SKU assortment ranking')) ?></h2><span><?= esc(app_translate('Last 90 days')) ?></span></div>
<p><?= esc(app_translate('Top-selling approved products by paid, delivered units in the last 90 days. This ranking does not change stock or listings.')) ?></p>
<?php if ($sellerSkuAssortmentRankingError !== ''): ?><p class="form-error" role="alert"><?= esc(app_translate($sellerSkuAssortmentRankingError)) ?></p>
<?php elseif ($sellerSkuAssortmentRanking): ?><div class="table-wrap"><table><thead><tr><th><?= esc(app_translate('Rank')) ?></th><th><?= esc(app_translate('Product')) ?></th><th><?= esc(app_translate('Current stock')) ?></th><th><?= esc(app_translate('Units sold · 90 days')) ?></th><th><?= esc(app_translate('Paid delivered sales · 90 days')) ?></th></tr></thead><tbody>
<?php foreach ($sellerSkuAssortmentRanking as $rank => $rankedProduct): ?><tr><td><?= $rank + 1 ?></td><td><?= esc($rankedProduct['name']) ?></td><td><?= (int)$rankedProduct['stock'] ?> <?= esc($rankedProduct['unit']) ?></td><td><?= (int)$rankedProduct['units_sold_last_90_days'] ?></td><td>₹<?= number_format((float)$rankedProduct['delivered_sales_last_90_days'], 2) ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php else: ?><p><?= esc(app_translate('No approved product has paid, delivered sales in the last 90 days.')) ?></p><?php endif; ?>
</section>
<section class="panel-card" aria-labelledby="replenishment-heading">
<div class="panel-card-head"><h2 id="replenishment-heading"><?= esc(app_translate('Low-stock replenishment suggestions')) ?></h2><span><?= esc(app_translate('14-day coverage estimate')) ?></span></div>
<p><?= esc(app_translate('Suggestions use paid, delivered sales from the last 30 days. Review them before adjusting stock; no inventory is changed automatically.')) ?></p>
<?php if ($sellerReplenishmentError !== ''): ?><p class="form-error" role="alert"><?= esc(app_translate($sellerReplenishmentError)) ?></p>
<?php elseif ($sellerReplenishmentSuggestions): ?><div class="table-wrap"><table><thead><tr><th><?= esc(app_translate('Product')) ?></th><th><?= esc(app_translate('Current stock')) ?></th><th><?= esc(app_translate('Units sold · 30 days')) ?></th><th><?= esc(app_translate('Suggested restock')) ?></th></tr></thead><tbody>
<?php foreach ($sellerReplenishmentSuggestions as $suggestion): ?><tr><td><?= esc($suggestion['name']) ?></td><td><?= (int)$suggestion['stock'] ?> <?= esc($suggestion['unit']) ?></td><td><?= (int)$suggestion['units_sold_last_30_days'] ?></td><td><?= (int)$suggestion['suggested_restock_quantity'] ?> <?= esc($suggestion['unit']) ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php else: ?><p><?= esc(app_translate('No approved products currently meet the low-stock threshold.')) ?></p><?php endif; ?>
</section>
<section class="panel-card" aria-labelledby="slow-stock-heading">
<div class="panel-card-head"><h2 id="slow-stock-heading"><?= esc(app_translate('Slow-stock review')) ?></h2><span><?= esc(app_translate('Below 15 units/week · 30-day estimate')) ?></span></div>
<p><?= esc(app_translate('Shows approved products older than 30 days with stock and fewer than 15 paid, delivered units per week on average over the last 30 days. Review manually; nothing is removed automatically.')) ?></p>
<?php if ($sellerSlowSkuError !== ''): ?><p class="form-error" role="alert"><?= esc(app_translate($sellerSlowSkuError)) ?></p>
<?php elseif ($sellerSlowSkuSuggestions): ?><div class="table-wrap"><table><thead><tr><th><?= esc(app_translate('Product')) ?></th><th><?= esc(app_translate('Remaining stock')) ?></th><th><?= esc(app_translate('Units sold · 30 days')) ?></th><th><?= esc(app_translate('Average units / week')) ?></th><th><?= esc(app_translate('Price')) ?></th><th><?= esc(app_translate('Decision')) ?></th></tr></thead><tbody>
<?php $sellerVisibleProductIds = array_fill_keys(array_map(static fn(array $product): int => (int)$product['id'], $sellerProducts), true); ?>
<?php foreach ($sellerSlowSkuSuggestions as $suggestion): ?><tr><td><?= esc($suggestion['name']) ?></td><td><?= (int)$suggestion['stock'] ?> <?= esc($suggestion['unit']) ?></td><td><?= (int)$suggestion['units_sold_last_30_days'] ?></td><td><?= number_format((float)$suggestion['average_units_per_week_last_30_days'], 1) ?></td><td>₹<?= number_format((float)$suggestion['price'], 2) ?></td><td><?php if (isset($sellerVisibleProductIds[(int)$suggestion['id']])): ?><a class="button ghost" href="#seller-product-<?= (int)$suggestion['id'] ?>"><?= esc(app_translate('Review listing and stock')) ?></a><?php else: ?><?= esc(app_translate('Review listing and stock')) ?><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php else: ?><p><?= esc(app_translate('No approved, stocked products fall below the advisory 15-units/week threshold.')) ?></p><?php endif; ?>
</section>
<details class="product-url-import" id="import-product-url" <?= $sellerProductImportPreview !== null ? 'open' : '' ?>>
<summary><?= esc(app_translate('Import product from a URL')) ?></summary>
<p><?= esc(app_translate('Fetches public page metadata only. Blocked sites and redirects are not bypassed. Review the details, add missing price/stock information, and confirm you have permission to use the details and image.')) ?></p>
<form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="import_product_url">
<label class="full"><span><?= esc(app_translate('Public HTTPS product page URL')) ?></span><input name="product_url" type="url" maxlength="2048" value="<?= esc($sellerProductImportPreview['source_url'] ?? $sellerProductImportUrl) ?>" placeholder="https://example.com/product/..." required></label>
<button class="button primary" type="submit"><?= esc(app_translate('Fetch product details')) ?></button></form>
<?php if ($sellerProductImportPreview !== null): ?>
<?php $sellerImportImages = preg_split('/\R/', (string)($sellerProductImportPreview['image_urls'] ?? '')) ?: []; ?>
<?php if (!empty($sellerProductImportPreview['currency']) && $sellerProductImportPreview['currency'] !== 'INR'): ?><p class="form-error" role="status"><?= esc(app_translate('Detected currency')) ?> <?= esc($sellerProductImportPreview['currency']) ?><?= esc(app_translate('. Enter verified INR selling price and MRP manually.')) ?></p><?php endif; ?>
<form method="post" class="form-grid product-import-preview"><?= csrf_field() ?><input type="hidden" name="action" value="save_imported_seller_product">
<label class="full"><span><?= esc(app_translate('Product source URL (HTTPS)')) ?></span><input name="product_source_url" type="url" maxlength="2048" value="<?= esc($sellerProductImportPreview['source_url'] ?? '') ?>" readonly required></label>
<label><span><?= esc(app_translate('Product title')) ?></span><input name="name" maxlength="180" value="<?= esc($sellerProductImportPreview['name'] ?? '') ?>" required></label>
<label><span><?= esc(app_translate('Brand')) ?></span><input name="brand" maxlength="100" value="<?= esc($sellerProductImportPreview['brand'] ?? '') ?>"></label>
<label><span><?= esc(app_translate('SKU (optional)')) ?></span><input name="sku" maxlength="100" pattern="[A-Za-z0-9._-]+" value="<?= esc($sellerProductImportPreview['sku'] ?? '') ?>"></label>
<label><span><?= esc(app_translate('Barcode (optional)')) ?></span><input name="barcode_number" maxlength="14" pattern="[0-9]{6,14}" placeholder="<?= esc(app_translate('6–14 digits')) ?>"></label>
<label><span><?= esc(app_translate('Category')) ?></span><input name="category" maxlength="80" value="<?= esc($sellerProductImportPreview['category'] ?? '') ?>" required></label>
<label><span><?= esc(app_translate('Pack size / unit')) ?></span><input name="unit" maxlength="30" value="<?= esc($sellerProductImportPreview['unit'] ?? '') ?>" placeholder="<?= esc(app_translate('e.g. 1 kg, 500 ml')) ?>" required></label>
<label><span><?= esc(app_translate('Selling price (₹)')) ?></span><input name="price" type="number" min="0.01" max="99999999.99" step="0.01" value="<?= esc($sellerProductImportPreview['price'] ?? '') ?>" required></label>
<label><span><?= esc(app_translate('MRP (₹, optional)')) ?></span><input name="mrp" type="number" min="0.01" max="99999999.99" step="0.01" value="<?= esc($sellerProductImportPreview['mrp'] ?? '') ?>"></label>
<label><span><?= esc(app_translate('Stock')) ?></span><input name="stock" type="number" min="0" step="1" value="<?= esc($sellerProductImportPreview['stock'] ?? '0') ?>" required></label>
<label><span><?= esc(app_translate('HSN code (optional)')) ?></span><input name="hsn_code" maxlength="8" pattern="[0-9]{4,8}" placeholder="<?= esc(app_translate('e.g. 1001')) ?>"></label>
<label><span><?= esc(app_translate('Manufacturing date')) ?></span><input name="manufacturing_date" type="date"></label>
<label><span><?= esc(app_translate('Expiry date')) ?></span><input name="expiry_date" type="date"></label>
<label><span><?= esc(app_translate('Batch number')) ?></span><input name="batch_number" maxlength="50"></label>
<label><span><?= esc(app_translate('Country of origin')) ?></span><input name="country_of_origin" maxlength="100"></label>
<?php $nutritionValues = []; require __DIR__ . '/../parts/product-nutrition-fields.php'; ?>
<?php $richAttributeValues = []; require __DIR__ . '/../parts/product-rich-attributes.php'; ?>
<label class="full"><span><?= esc(app_translate('Additional image URLs (one HTTPS URL per line, max 8)')) ?></span><textarea name="image_gallery_urls" rows="3" maxlength="16500" placeholder="https://...&#10;https://..."></textarea></label>
<label class="full"><span><?= esc(app_translate('Primary image URL')) ?></span><input name="image_url" type="url" maxlength="2048" value="<?= esc($sellerProductImportPreview['image_url'] ?? '') ?>"></label>
<label class="full"><span><?= esc(app_translate('Product description')) ?></span><textarea name="description" rows="4" maxlength="65535"><?= esc($sellerProductImportPreview['long_description'] ?? $sellerProductImportPreview['short_description'] ?? '') ?></textarea></label>
<?php if (!empty($sellerProductImportPreview['is_fetched']) && $sellerImportImages && trim((string)$sellerImportImages[0]) !== ''): ?><div class="product-import-images full" aria-label="<?= esc(app_translate('Image preview')) ?>"><?php foreach (array_slice($sellerImportImages, 0, 8) as $sellerImportImage): ?><?php if (trim((string)$sellerImportImage) !== ''): ?><img src="<?= esc($sellerImportImage) ?>" alt="<?= esc(app_translate('Product image preview')) ?>" loading="lazy"><?php endif; ?><?php endforeach; ?></div><?php endif; ?>
<label class="full"><input type="checkbox" name="confirm_product_rights" value="1" required> <?= esc(app_translate('I confirm I may use these product details and image in my store.')) ?></label>
<p class="full"><?= esc(app_translate('The product will remain pending until Admin review.')) ?></p>
<button class="button primary" type="submit"><?= esc(app_translate('Submit imported product for review')) ?></button></form>
<?php endif; ?>
</details>
<form method="post" enctype="multipart/form-data" class="form-grid seller-workbook-import" id="import-product-workbook">
<?= csrf_field() ?><input type="hidden" name="action" value="import_workbook">
<label class="full"><span><?= esc(app_translate('Excel import mode')) ?></span><select name="import_mode" required><option value="add_products" selected><?= esc(app_translate('Add new products for Admin review')) ?></option><option value="update_inventory"><?= esc(app_translate('Update stock for existing approved SKUs')) ?></option></select></label>
<label class="full"><span><?= esc(app_translate('Import products from Excel (.xlsx, max 5 MB)')) ?></span><input type="file" name="product_workbook" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required></label>
<p class="full"><?= esc(app_translate('Imports the first worksheet using SKU, Category, Product_Title, Pack_Size_Weight, MRP_INR, Selling_Price_INR, Stock_Qty, and Keep_In_Store (YES/NO). Rows marked NO are skipped. Add mode submits new products and never overwrites existing SKUs. Inventory mode changes stock only for matching approved seller SKUs, records a count history, and rejects the whole upload if any SKU is missing or unapproved.')) ?></p>
<button class="button primary" type="submit"><?= esc(app_translate('Run selected Excel import')) ?></button>
</form>
<form method="post" enctype="multipart/form-data" class="seller-add-form" id="add-product">
<?= csrf_field() ?><input type="hidden" name="action" value="add">
<label><span><?= esc(app_translate('Brand (optional)')) ?></span><input name="brand" list="seller-brand-options" maxlength="100"></label>
<datalist id="seller-brand-options"><?php foreach ($sellerBrands as $sellerBrand): ?><option value="<?= esc($sellerBrand) ?>"><?php endforeach; ?></datalist>
<label class="catalog-picker-field"><span><?= esc(app_translate('Choose a master catalog item (optional)')) ?></span><select name="master_catalog_id" class="master-catalog-picker" aria-label="<?= esc(app_translate('Choose a master catalog item (optional)')) ?>"><option value=""><?= esc(app_translate('Custom product — enter details')) ?></option><?php foreach ($masterCatalogItems as $catalogItem): ?><option value="<?= (int)$catalogItem['id'] ?>" data-name="<?= esc($catalogItem['name']) ?>" data-brand="<?= esc($catalogItem['brand'] ?? '') ?>" data-category="<?= esc($catalogItem['category']) ?>" data-description="<?= esc($catalogItem['description']) ?>" data-unit="<?= esc($catalogItem['unit']) ?>" data-mrp="<?= esc($catalogItem['mrp']) ?>" data-price="<?= esc($catalogItem['suggested_price']) ?>" data-image-url="<?= esc($catalogItem['image_url'] ?? '') ?>"><?= esc(($catalogItem['brand'] ? $catalogItem['brand'] . ' · ' : '') . $catalogItem['name'] . ' · ' . $catalogItem['unit'] . ' · ' . $catalogItem['category']) ?></option><?php endforeach; ?></select></label>
<input name="name" placeholder="<?= esc(app_translate('Product name')) ?>" required><input name="category" list="seller-category-options" placeholder="<?= esc(app_translate('Category')) ?>" required><datalist id="seller-category-options"><?php foreach ($sellerCategories as $sellerCategory): ?><option value="<?= esc($sellerCategory) ?>"><?php endforeach; ?></datalist>
<p class="form-hint full" data-category-attribute-guidance aria-live="polite" hidden></p>
<input name="price" type="number" min="0.01" max="99999999.99" step="0.01" placeholder="<?= esc(app_translate('Selling price')) ?>" required><input name="mrp" type="number" min="0.01" max="99999999.99" step="0.01" placeholder="<?= esc(app_translate('MRP (optional)')) ?>">
<input name="unit" placeholder="<?= esc(app_translate('Pack size')) ?>" required><input name="stock" type="number" min="0" step="1" placeholder="<?= esc(app_translate('Stock')) ?>" required><label><span><?= esc(app_translate('Variant group key (optional)')) ?></span><input name="variant_group_key" maxlength="64" pattern="[A-Za-z0-9][A-Za-z0-9._-]{2,63}" placeholder="<?= esc(app_translate('e.g. basmati-rice')) ?>"></label><label><span><?= esc(app_translate("This listing's variant label")) ?></span><input name="variant_label" maxlength="80" placeholder="<?= esc(app_translate('e.g. 1 kg pack')) ?>"></label><p class="form-hint full"><?= esc(app_translate('Use the same group key on sibling pack listings and a different label for each. Each pack keeps its own price, stock and approval.')) ?></p><input name="barcode_number" maxlength="14" pattern="[0-9]{6,14}" placeholder="<?= esc(app_translate('Barcode (optional)')) ?>" aria-label="<?= esc(app_translate('Barcode')) ?>"><input name="hsn_code" maxlength="8" pattern="[0-9]{4,8}" placeholder="<?= esc(app_translate('HSN code (optional)')) ?>" aria-label="<?= esc(app_translate('HSN code')) ?>"><input name="manufacturing_date" type="date" aria-label="<?= esc(app_translate('Manufacturing date')) ?>"><input name="expiry_date" type="date" aria-label="<?= esc(app_translate('Expiry date')) ?>"><input name="batch_number" maxlength="50" placeholder="<?= esc(app_translate('Batch number')) ?>" aria-label="<?= esc(app_translate('Batch number')) ?>"><input name="country_of_origin" maxlength="100" placeholder="<?= esc(app_translate('Country of origin')) ?>" aria-label="<?= esc(app_translate('Country of origin')) ?>">
<?php $nutritionValues = []; require __DIR__ . '/../parts/product-nutrition-fields.php'; ?>
<?php $richAttributeValues = []; require __DIR__ . '/../parts/product-rich-attributes.php'; ?>
<label class="full"><span><?= esc(app_translate('Additional image URLs (one HTTPS URL per line, max 8)')) ?></span><textarea name="image_gallery_urls" rows="3" maxlength="16500" placeholder="https://...&#10;https://..."></textarea></label><input name="image" type="text" placeholder="<?= esc(app_translate('Image URL (optional)')) ?>" aria-label="<?= esc(app_translate('Image URL (optional)')) ?>">
<label class="product-image-upload"><span><?= esc(app_translate('Or upload JPEG, PNG, or WebP (max 5 MB)')) ?></span><input name="image_file" type="file" accept="image/jpeg,image/png,image/webp"></label><label class="catalog-description-field"><span><?= esc(app_translate('Product description')) ?></span><textarea name="description" rows="2" maxlength="65535"></textarea></label><button type="submit"><?= esc(app_translate('Submit for review')) ?></button></form>
<div class="table-wrap"><table><thead><tr><th><?= esc(app_translate('Product')) ?></th><th><?= esc(app_translate('Category')) ?></th><th><?= esc(app_translate('Price')) ?></th><th><?= esc(app_translate('Pack')) ?></th><th><?= esc(app_translate('Stock')) ?></th><th><?= esc(app_translate('Barcode / Batch')) ?></th><th><?= esc(app_translate('Shelf life')) ?></th><th><?= esc(app_translate('Status')) ?></th><th><?= esc(app_translate('Action')) ?></th></tr></thead><tbody>
<?php foreach ($sellerProducts as $product): ?>
<?php $productImage = product_image_details($product); ?>
<?php $shelfLife = product_shelf_life_status($product['expiry_date'] ?? null); ?>
<?php $productGalleryUrls = json_decode((string)($product['image_gallery_json'] ?? ''), true); if (!is_array($productGalleryUrls)) { $productGalleryUrls = []; } ?>
<tr id="seller-product-<?= (int)$product['id'] ?>"><td><?php if (empty($productImage['hidden'])): ?><img class="product-row-image" src="<?= esc($productImage['url']) ?>" alt="" loading="lazy"><?php endif; ?><strong><?= esc($product['name']) ?></strong><?php require __DIR__ . '/../parts/product-image-caption.php'; ?></td><td><?= esc($product['category']) ?></td><td>₹<?= esc($product['price']) ?></td><td><?= esc($product['unit']) ?></td><td><?= (int)$product['stock'] ?><?php if ((int)$product['stock'] < 1): ?> · <?= esc(app_translate('Out of stock')) ?><?php elseif ((int)$product['stock'] <= 5): ?> · <?= esc(app_translate('Low stock')) ?><?php endif; ?><?php $latestCycleCount = $cycleCountHistoryByProduct[(int)$product['id']] ?? null; ?><?php if ($latestCycleCount): ?><br><small><?= esc(app_translate('Last count:')) ?> <?= (int)$latestCycleCount['previous_stock'] ?> → <?= (int)$latestCycleCount['counted_stock'] ?> · <?= esc($latestCycleCount['reason']) ?> · <?= esc(date('d M Y', strtotime((string)$latestCycleCount['created_at']))) ?></small><?php endif; ?></td><td><?= esc($product['barcode_number'] ?: '—') ?><br><small><?= esc(app_translate('Batch:')) ?> <?= esc($product['batch_number'] ?: '—') ?></small></td><td><span class="status <?= esc($shelfLife['status']) ?>"><?= esc(app_translate($shelfLife['label'])) ?></span><?php if (!empty($product['expiry_date'])): ?><small><?= esc($product['expiry_date']) ?></small><?php endif; ?></td><td><?= esc(app_translate(ucfirst($product['status']))) ?></td><td>
<?php if ($product['status'] !== 'deleted'): ?>
<form method="post" enctype="multipart/form-data" class="inline-product-edit"><?= csrf_field() ?><input type="hidden" name="action" value="edit"><input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
<label class="catalog-picker-field"><span><?= esc(app_translate('Master catalog item')) ?></span><select name="master_catalog_id" class="master-catalog-picker" aria-label="<?= esc(app_translate('Master catalog item')) ?>"><option value=""><?= esc(app_translate('Custom product')) ?></option><?php foreach ($masterCatalogItems as $catalogItem): ?><option value="<?= (int)$catalogItem['id'] ?>" data-name="<?= esc($catalogItem['name']) ?>" data-brand="<?= esc($catalogItem['brand'] ?? '') ?>" data-category="<?= esc($catalogItem['category']) ?>" data-description="<?= esc($catalogItem['description']) ?>" data-unit="<?= esc($catalogItem['unit']) ?>" data-mrp="<?= esc($catalogItem['mrp']) ?>" data-price="<?= esc($catalogItem['suggested_price']) ?>" data-image-url="<?= esc($catalogItem['image_url'] ?? '') ?>" <?= (int)($product['master_catalog_id'] ?? 0) === (int)$catalogItem['id'] ? 'selected' : '' ?>><?= esc(($catalogItem['brand'] ? $catalogItem['brand'] . ' · ' : '') . $catalogItem['name'] . ' · ' . $catalogItem['unit'] . ' · ' . $catalogItem['category']) ?></option><?php endforeach; ?></select></label>
<label><span><?= esc(app_translate('Brand (optional)')) ?></span><input name="brand" list="seller-brand-options" maxlength="100" value="<?= esc($product['brand'] ?? '') ?>"></label>
<p class="form-hint full" data-category-attribute-guidance aria-live="polite" hidden></p>
<input name="name" value="<?= esc($product['name']) ?>" aria-label="<?= esc(app_translate('Edit name')) ?>" required><input name="category" value="<?= esc($product['category']) ?>" aria-label="<?= esc(app_translate('Edit category')) ?>" required><textarea name="description" aria-label="<?= esc(app_translate('Edit description')) ?>" maxlength="65535"><?= esc($product['description'] ?? '') ?></textarea><input name="barcode_number" maxlength="14" pattern="[0-9]{6,14}" value="<?= esc($product['barcode_number'] ?? '') ?>" aria-label="<?= esc(app_translate('Edit barcode')) ?>"><input name="hsn_code" maxlength="8" pattern="[0-9]{4,8}" value="<?= esc($product['hsn_code'] ?? '') ?>" aria-label="<?= esc(app_translate('Edit HSN code')) ?>"><input name="manufacturing_date" type="date" value="<?= esc($product['manufacturing_date'] ?? '') ?>" aria-label="<?= esc(app_translate('Edit manufacturing date')) ?>"><input name="expiry_date" type="date" value="<?= esc($product['expiry_date'] ?? '') ?>" aria-label="<?= esc(app_translate('Edit expiry date')) ?>"><input name="batch_number" maxlength="50" value="<?= esc($product['batch_number'] ?? '') ?>" aria-label="<?= esc(app_translate('Edit batch number')) ?>"><input name="country_of_origin" maxlength="100" value="<?= esc($product['country_of_origin'] ?? '') ?>" aria-label="<?= esc(app_translate('Edit country of origin')) ?>"><label><span><?= esc(app_translate('Variant group key (optional)')) ?></span><input name="variant_group_key" maxlength="64" pattern="[A-Za-z0-9][A-Za-z0-9._-]{2,63}" value="<?= esc($product['variant_group_key'] ?? '') ?>"></label><label><span><?= esc(app_translate('Variant label')) ?></span><input name="variant_label" maxlength="80" value="<?= esc($product['variant_label'] ?? '') ?>"></label><?php $nutritionValues = $product; require __DIR__ . '/../parts/product-nutrition-fields.php'; ?><?php $richAttributeValues = $product; require __DIR__ . '/../parts/product-rich-attributes.php'; ?><label class="full"><span><?= esc(app_translate('Additional image URLs')) ?></span><textarea name="image_gallery_urls" rows="3" maxlength="16500" aria-label="<?= esc(app_translate('Edit additional image URLs')) ?>"><?= esc(implode("\n", array_map('strval', $productGalleryUrls))) ?></textarea></label><input name="image" type="text" value="<?= product_image_is_hidden_reference((string)($product['image_url'] ?? '')) ? '' : esc($product['image_url'] ?? '') ?>" aria-label="<?= esc(app_translate('Edit image URL or stored image path')) ?>">
<label class="image-remove-option"><input type="checkbox" name="remove_image" value="1" <?= product_image_is_hidden_reference((string)($product['image_url'] ?? '')) ? 'checked' : '' ?>> <?= esc(app_translate('Remove this product photo completely')) ?></label><label class="product-image-upload"><span><?= esc(app_translate('Or upload a replacement (JPEG, PNG, or WebP, max 5 MB)')) ?></span><input name="image_file" type="file" accept="image/jpeg,image/png,image/webp" aria-label="<?= esc(app_translate('Upload replacement image')) ?>"></label><input name="price" type="number" min="0.01" max="99999999.99" step="0.01" value="<?= esc($product['price']) ?>" aria-label="<?= esc(app_translate('Edit selling price')) ?>" required><input name="mrp" type="number" min="0.01" max="99999999.99" step="0.01" value="<?= esc($product['mrp'] ?? '') ?>" aria-label="<?= esc(app_translate('Edit MRP')) ?>"><input name="stock" type="number" min="0" step="1" value="<?= (int)$product['stock'] ?>" aria-label="<?= esc(app_translate('Edit stock')) ?>" required><input name="unit" value="<?= esc($product['unit']) ?>" aria-label="<?= esc(app_translate('Edit pack size')) ?>" required><button type="submit"><?= esc(app_translate('Save')) ?></button></form>
<form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$product['id'] ?>"><button type="submit" data-confirm="<?= esc(app_translate('Remove this product from your listings?')) ?>"><?= esc(app_translate('Remove')) ?></button></form>
<details class="seller-cycle-count"><summary><?= esc(app_translate('Record physical count')) ?></summary><form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="cycle_count_stock"><input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>"><label><span><?= esc(app_translate('Counted stock')) ?></span><input type="number" name="counted_stock" min="0" max="4294967295" step="1" value="<?= (int)$product['stock'] ?>" required></label><label class="full"><span><?= esc(app_translate('Reason / note')) ?></span><textarea name="reason" rows="2" maxlength="500" required></textarea></label><button class="button primary" type="submit"><?= esc(app_translate('Save count')) ?></button></form></details>
<?php endif; ?>
</td></tr>
<?php endforeach; ?>
</tbody></table></div></div>
<?php elseif ($activeSellerTab === 'orders'): ?>
<div class="panel-card" id="seller-orders"><div class="panel-card-head"><h2><?= esc(app_translate('Orders for your products')) ?></h2><p><?= esc(app_translate('Download an order summary for up to 366 days. Customer contact and address details are not included.')) ?></p></div>
<?php if ($sellerOrderDeliveryPreferencesError !== ''): ?><p class="form-error" role="status"><?= esc(app_translate($sellerOrderDeliveryPreferencesError)) ?></p><?php endif; ?>
<?php $sellerDeliveryNotes = array_filter($sellerOrders, static fn(array $order): bool => isset($sellerOrderDeliveryPreferences[(int)$order['order_id']])); ?>
<?php if ($sellerDeliveryNotes): ?><h3><?= esc(app_translate('Customer delivery requests')) ?></h3><div class="table-wrap"><table><thead><tr><th><?= esc(app_translate('Order')) ?></th><th><?= esc(app_translate('Gift message')) ?></th><th><?= esc(app_translate('Preferred delivery date')) ?></th></tr></thead><tbody>
    <?php foreach ($sellerDeliveryNotes as $deliveryOrder): $deliveryPreference = $sellerOrderDeliveryPreferences[(int)$deliveryOrder['order_id']]; ?>
        <tr><td><?= esc($deliveryOrder['order_number']) ?></td><td><?= $deliveryPreference['gift_message'] !== '' ? nl2br(esc($deliveryPreference['gift_message'])) : '—' ?></td><td><?= $deliveryPreference['requested_delivery_date'] !== null ? esc(date('d M Y', strtotime((string)$deliveryPreference['requested_delivery_date']))) : '—' ?></td></tr>
    <?php endforeach; ?>
</tbody></table></div><?php endif; ?>
<form method="get" action="<?= esc(app_url('seller-dashboard')) ?>" class="form-grid">
<input type="hidden" name="tab" value="orders"><input type="hidden" name="export" value="sales_csv">
<label><span><?= esc(app_translate('From')) ?></span><input type="date" name="from" value="<?= esc($defaultSalesReportRange['from']) ?>" required></label>
<label><span><?= esc(app_translate('To')) ?></span><input type="date" name="to" value="<?= esc($defaultSalesReportRange['to']) ?>" required></label>
<button class="button primary" type="submit"><?= esc(app_translate('Download sales CSV')) ?></button>
</form>
<?php if (!$sellerOrders): ?><p><?= esc(app_translate('No orders yet.')) ?></p><?php else: ?>
<div class="table-wrap"><table><thead><tr><th><?= esc(app_translate('Order')) ?></th><th><?= esc(app_translate('Date')) ?></th><th><?= esc(app_translate('Items')) ?></th><th><?= esc(app_translate('Your subtotal')) ?></th><th><?= esc(app_translate('Status')) ?></th></tr></thead><tbody>
<?php foreach ($sellerOrders as $order): ?>
<?php $nextShipmentStatuses = ['order_placed' => ['dispatched'], 'dispatched' => ['shipped'], 'shipped' => ['out_for_delivery'], 'out_for_delivery' => ['delivered']][$order['shipment_status']] ?? []; ?>
<tr><td><a href="<?= esc(app_url('invoice', ['order_id' => (int)$order['order_id']])) ?>"><?= esc($order['order_number']) ?></a><?php if (!in_array($order['shipment_status'], ['cancelled', 'returned', 'refunded'], true)): ?><br><a href="<?= esc(app_url('packing-slip', ['order_id' => (int)$order['order_id']])) ?>"><?= esc(app_translate('Packing slip')) ?></a><?php endif; ?></td><td><?= esc(date('d M Y', strtotime((string)$order['created_at']))) ?></td><td><?= (int)$order['item_count'] ?></td><td>₹<?= number_format((float)$order['vendor_subtotal'], 2) ?></td><td><?= esc(app_translate(ucwords(str_replace('_', ' ', (string)$order['shipment_status'])))) ?><?php $dispatchSlaState = seller_dispatch_sla_state((string)$order['shipment_status'], (string)$order['created_at']); ?><?php if ($dispatchSlaState === 'due'): ?><br><small class="dispatch-sla-due"><?= esc(app_translate('Dispatch target: within 24 hours')) ?></small><?php elseif ($dispatchSlaState === 'overdue'): ?><br><small class="dispatch-sla-overdue"><?= esc(app_translate('Dispatch overdue · 24-hour target')) ?></small><?php endif; ?><?php if (!empty($order['tracking_id'])): ?><br><small><?= esc(app_translate('Tracking:')) ?> <?= esc($order['tracking_id']) ?></small><?php endif; ?><?php if ($nextShipmentStatuses): ?><details><summary><?= esc(app_translate('Update shipment')) ?></summary><form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="update_shipment"><input type="hidden" name="shipment_id" value="<?= (int)$order['shipment_id'] ?>"><label><span><?= esc(app_translate('Next status')) ?></span><select name="shipment_status" required><?php foreach ($nextShipmentStatuses as $nextShipmentStatus): ?><option value="<?= esc($nextShipmentStatus) ?>"><?= esc(app_translate(ucwords(str_replace('_', ' ', $nextShipmentStatus)))) ?></option><?php endforeach; ?></select></label><label><span><?= esc(app_translate('Shiprocket AWB / Tracking ID')) ?></span><input name="tracking_id" maxlength="100" value="<?= esc($order['tracking_id'] ?? '') ?>" placeholder="<?= esc(app_translate('Enter exact AWB for live scans')) ?>"></label><label class="full"><span><?= esc(app_translate('Tracking note')) ?></span><input name="tracking_note" maxlength="1000" value="<?= esc($order['tracking_note'] ?? '') ?>"></label><button type="submit"><?= esc(app_translate('Save status')) ?></button></form></details><?php endif; ?><?php if ((string)$order['shipment_status'] === 'order_placed' && empty($order['tracking_id'])): ?><details<?= $shippingQuoteShipmentId === (int)$order['shipment_id'] ? ' open' : '' ?>><summary><?= esc(app_translate('Compare courier rates (quote only)')) ?></summary><p><?= esc(app_translate('This read-only quote does not book a courier or charge your Shiprocket wallet. Enter the packed shipment weight.')) ?></p><form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="quote_shipping"><input type="hidden" name="shipment_id" value="<?= (int)$order['shipment_id'] ?>"><label><span><?= esc(app_translate('Package weight (kg)')) ?></span><input name="weight_kg" type="number" min="0.01" max="1000" step="0.01" required></label><button type="submit"><?= esc(app_translate('Get no-charge courier quote')) ?></button></form><?php if ($shippingQuoteShipmentId === (int)$order['shipment_id']): ?><?php if ($shippingQuotes): ?><div class="table-wrap"><table><thead><tr><th><?= esc(app_translate('Courier')) ?></th><th><?= esc(app_translate('Estimated rate')) ?></th><th><?= esc(app_translate('Estimated delivery')) ?></th></tr></thead><tbody><?php foreach ($shippingQuotes as $shippingQuote): ?><tr><td><?= esc($shippingQuote['courier_name']) ?></td><td><?= $shippingQuote['rate'] === null ? esc(app_translate('Rate unavailable')) : '₹' . number_format($shippingQuote['rate'], 2) ?></td><td><?= esc($shippingQuote['estimated_delivery'] ?? '—') ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><p><?= esc(app_translate('No couriers are available for this shipment.')) ?></p><?php endif; ?><?php endif; ?></details><?php endif; ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?></div>
<?php elseif ($activeSellerTab === 'returns'): ?>
<div class="panel-card" id="seller-returns"><div class="panel-card-head"><h2><?= esc(app_translate('Return / refund requests')) ?></h2><p><?= esc(app_translate('Approved returns require a separate manual refund through the payment provider.')) ?></p></div>
<?php if (!$sellerReturnRequests): ?><p><?= esc(app_translate('No return requests for your store.')) ?></p><?php else: ?><?php foreach ($sellerReturnRequests as $request): ?><div class="moderation-row"><div><strong><?= esc($request['order_number']) ?> · <?= esc($request['customer_name']) ?></strong><span><?= esc($request['reason']) ?> · <?= esc(app_translate(ucfirst($request['status']))) ?> · <?= esc(app_translate(ucwords(str_replace('_', ' ', (string)($request['pickup_status'] ?? 'not_requested'))))) ?></span></div><?php if ($request['status'] === 'pending'): ?><form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$request['id'] ?>"><input name="resolution_note" maxlength="1000" placeholder="<?= esc(app_translate('Decision note')) ?>"><button name="action" value="approve_return" type="submit"><?= esc(app_translate('Approve')) ?></button><button name="action" value="reject_return" type="submit"><?= esc(app_translate('Reject')) ?></button></form><?php elseif ($request['status'] === 'approved'): ?><form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="update_return_pickup"><input type="hidden" name="id" value="<?= (int)$request['id'] ?>"><label><span><?= esc(app_translate('Pickup status')) ?></span><select name="pickup_status" required><option value="scheduled"><?= esc(app_translate('Scheduled')) ?></option><option value="picked_up"><?= esc(app_translate('Picked up')) ?></option><option value="received"><?= esc(app_translate('Received')) ?></option></select></label><label><span><?= esc(app_translate('Pickup date')) ?></span><input name="pickup_scheduled_at" type="datetime-local" value="<?= esc($request['pickup_scheduled_at'] ? date('Y-m-d\\TH:i', strtotime((string)$request['pickup_scheduled_at'])) : '') ?>"></label><label><span><?= esc(app_translate('Pickup tracking ID')) ?></span><input name="pickup_tracking_id" maxlength="100" value="<?= esc($request['pickup_tracking_id'] ?? '') ?>"></label><label class="full"><span><?= esc(app_translate('Pickup note')) ?></span><input name="pickup_note" maxlength="1000" value="<?= esc($request['pickup_note'] ?? '') ?>"></label><button type="submit"><?= esc(app_translate('Update pickup')) ?></button></form><?php endif; ?></div><?php endforeach; ?><?php endif; ?></div>
<?php elseif ($activeSellerTab === 'payouts'): ?>
<div class="panel-card" id="seller-payouts"><div class="panel-card-head"><h2><?= esc(app_translate('Payout requests & history')) ?></h2><p><?= esc(app_translate('Available estimate:')) ?> <strong>₹<?= number_format($availablePayout, 2) ?></strong>. <?= esc(app_translate('Pending and approved requests are reserved.')) ?></p></div>
<form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="update_payout_schedule"><label><span><?= esc(app_translate('Enable payout schedule')) ?></span><select name="payout_schedule_enabled"><option value="1" <?= ((int)($storeProfile['payout_schedule_enabled'] ?? 0) === 1) ? 'selected' : '' ?>><?= esc(app_translate('Enabled')) ?></option><option value="0" <?= ((int)($storeProfile['payout_schedule_enabled'] ?? 0) !== 1) ? 'selected' : '' ?>><?= esc(app_translate('Disabled')) ?></option></select></label><label><span><?= esc(app_translate('Minimum payout amount')) ?></span><input name="payout_schedule_minimum" type="number" min="1" max="99999999.99" step="0.01" value="<?= esc($storeProfile['payout_schedule_minimum'] ?? '1000.00') ?>" required></label><label><span><?= esc(app_translate('Preferred payout day')) ?></span><input name="payout_schedule_day" type="number" min="1" max="28" step="1" value="<?= esc($storeProfile['payout_schedule_day'] ?? '1') ?>" required></label><button class="button ghost" type="submit"><?= esc(app_translate('Save payout schedule')) ?></button></form>
<form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="request_payout"><label><span><?= esc(app_translate('Request amount')) ?></span><input type="number" name="amount" min="1" max="<?= esc(number_format($availablePayout, 2, '.', '')) ?>" step="0.01" required></label><button class="button primary" type="submit" <?= $availablePayout < 1 ? 'disabled' : '' ?>><?= esc(app_translate('Request payout')) ?></button></form>
<h3><?= esc(app_translate('Download earnings and payout statement')) ?></h3><p><?= esc(app_translate('Includes paid orders delivered in the selected dates, allocated coupon discounts, commission using your current rate, and payout requests made in that period. Historical commission rates are not stored, so past earnings are estimates.')) ?></p>
<form method="get" action="<?= esc(app_url('seller-dashboard')) ?>" class="form-grid"><input type="hidden" name="tab" value="payouts"><input type="hidden" name="export" value="settlement_csv"><label><span><?= esc(app_translate('From')) ?></span><input type="date" name="from" value="<?= esc($defaultSalesReportRange['from']) ?>" required></label><label><span><?= esc(app_translate('To')) ?></span><input type="date" name="to" value="<?= esc($defaultSalesReportRange['to']) ?>" required></label><button class="button primary" type="submit"><?= esc(app_translate('Download settlement CSV')) ?></button></form>
<?php if (!$payoutHistory): ?><p><?= esc(app_translate('No payout requests yet.')) ?></p><?php else: ?><div class="table-wrap"><table><thead><tr><th><?= esc(app_translate('Date')) ?></th><th><?= esc(app_translate('Amount')) ?></th><th><?= esc(app_translate('Status')) ?></th><th><?= esc(app_translate('Provider reference')) ?></th><th><?= esc(app_translate('Note')) ?></th></tr></thead><tbody><?php foreach ($payoutHistory as $payout): ?><tr><td><?= esc(date('d M Y', strtotime((string)$payout['created_at']))) ?></td><td>₹<?= number_format((float)$payout['amount'], 2) ?></td><td><?= esc(app_translate(ucfirst($payout['status']))) ?></td><td><?= esc($payout['provider_reference'] ?? '—') ?></td><td><?= esc($payout['resolution_note'] ?? '—') ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php endif; ?>
</main></div></section>
