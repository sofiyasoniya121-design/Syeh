<?php
require_once __DIR__ . '/../shipping/ShiprocketTracking.php';
require_once __DIR__ . '/../order-status-notifications.php';
if (!$user) {
    header('Location: ' . app_url('login'));
    exit;
}

$orders = [];
$orderItems = [];
$orderShipments = [];
$shipmentEvents = [];
$shiprocketEvents = [];
$shiprocketEventsError = '';
$orderReturnRequests = [];
$orderTransactions = [];
$orderTransactionsError = '';
$orderDeliveryPreferences = [];
$orderDeliveryPreferencesError = '';
$ordersPerPage = 20;
$ordersPage = filter_var($_GET['p'] ?? 1, FILTER_VALIDATE_INT);
$ordersPage = $ordersPage === false || $ordersPage < 1 ? 1 : $ordersPage;
$totalOrderPages = 1;
$ordersError = '';
$orderActionMessage = '';
$orderActionSuccess = false;
if (($_POST['action'] ?? '') === 'reorder_order') {
    require_csrf();
    $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
    if ($orderId === false || $orderId < 1) {
        $orderActionMessage = 'Choose a valid order.';
    } else {
        try {
            $ownedOrder = $pdo->prepare('SELECT id FROM orders WHERE id=? AND user_id=?');
            $ownedOrder->execute([$orderId, (int)$user['id']]);
            if (!$ownedOrder->fetchColumn()) {
                throw new RuntimeException('Order was not found in your account.');
            }
            $reorderItems = $pdo->prepare('SELECT product_id,SUM(quantity) AS quantity FROM order_items WHERE order_id=? GROUP BY product_id');
            $reorderItems->execute([$orderId]);
            $items = $reorderItems->fetchAll(PDO::FETCH_ASSOC);
            if (!$items) {
                throw new RuntimeException('This order has no items to reorder.');
            }
            $productIds = array_map(static fn(array $item): int => (int)$item['product_id'], $items);
            $placeholders = implode(',', array_fill(0, count($productIds), '?'));
            $availableStmt = $pdo->prepare("SELECT p.id,p.stock FROM products p INNER JOIN vendors v ON v.id=p.vendor_id WHERE p.id IN ($placeholders) AND p.status='approved' AND p.deleted_at IS NULL AND v.status='approved' AND v.store_open=1");
            $availableStmt->execute($productIds);
            $availableProducts = [];
            foreach ($availableStmt->fetchAll(PDO::FETCH_ASSOC) as $product) {
                $availableProducts[(int)$product['id']] = (int)$product['stock'];
            }
            if (count($availableProducts) !== count($productIds)) {
                throw new RuntimeException('Some products are no longer available; nothing was added to the cart.');
            }
            $nextCart = $_SESSION['cart'] ?? [];
            foreach ($items as $item) {
                $productId = (int)$item['product_id'];
                $existingEntry = $nextCart[$productId] ?? [];
                $existingQty = is_array($existingEntry) ? (int)($existingEntry['qty'] ?? 0) : 0;
                $newQty = $existingQty + (int)$item['quantity'];
                if ($newQty > 20 || $newQty > $availableProducts[$productId]) {
                    throw new RuntimeException('Current stock or the cart quantity limit is too low; nothing was added to the cart.');
                }
                $nextCart[$productId] = ['id' => $productId, 'qty' => $newQty];
            }
            $_SESSION['cart'] = $nextCart;
            $_SESSION['cart_notice'] = 'Your order items were added again. Check current prices and stock before checkout.';
            header('Location: ' . app_url('cart'));
            exit;
        } catch (RuntimeException $e) {
            $orderActionMessage = $e->getMessage();
        } catch (Throwable $e) {
            error_log('Customer reorder failed: ' . $e->getMessage());
            $orderActionMessage = 'This order could not be reordered. Please try again.';
        }
    }
}
if (($_POST['action'] ?? '') === 'cancel_order') {
    require_csrf();
    $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
    if ($orderId === false || $orderId < 1) {
        $orderActionMessage = 'Choose a valid order.';
    } else {
        try {
            $pdo->beginTransaction();
            $orderLock = $pdo->prepare('SELECT order_status,payment_status,order_number,email FROM orders WHERE id=? AND user_id=? FOR UPDATE');
            $orderLock->execute([$orderId, (int)$user['id']]);
            $order = $orderLock->fetch(PDO::FETCH_ASSOC);
            if (!$order || !in_array($order['order_status'], ['placed', 'confirmed'], true) || $order['payment_status'] === 'paid') {
                throw new RuntimeException('This order can no longer be cancelled online.');
            }
            $shipmentLock = $pdo->prepare('SELECT id,status FROM order_shipments WHERE order_id=? FOR UPDATE');
            $shipmentLock->execute([$orderId]);
            $shipments = $shipmentLock->fetchAll(PDO::FETCH_ASSOC);
            if (!$shipments) {
                throw new RuntimeException('Shipment data is unavailable; contact support to cancel this order.');
            }
            foreach ($shipments as $shipment) {
                if ($shipment['status'] !== 'order_placed') {
                    throw new RuntimeException('This order can no longer be cancelled online.');
                }
            }
            $itemsStmt = $pdo->prepare('SELECT product_id,quantity FROM order_items WHERE order_id=?');
            $itemsStmt->execute([$orderId]);
            $restoreStock = $pdo->prepare('UPDATE products SET stock=stock+? WHERE id=?');
            foreach ($itemsStmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
                $restoreStock->execute([(int)$item['quantity'], (int)$item['product_id']]);
                if ($restoreStock->rowCount() !== 1) {
                    throw new RuntimeException('Product stock could not be restored for the cancelled order.');
                }
            }
            $cancelStmt = $pdo->prepare("UPDATE orders SET order_status='cancelled' WHERE id=? AND user_id=? AND order_status IN ('placed','confirmed')");
            $cancelStmt->execute([$orderId, (int)$user['id']]);
            if ($cancelStmt->rowCount() !== 1) {
                throw new RuntimeException('Order status changed while cancellation was being processed.');
            }
            $cancelShipment = $pdo->prepare("UPDATE order_shipments SET status='cancelled' WHERE id=? AND status='order_placed'");
            $insertShipmentEvent = $pdo->prepare("INSERT INTO order_shipment_events (shipment_id,status,changed_by_user_id) VALUES (?,'cancelled',?)");
            foreach ($shipments as $shipment) {
                $cancelShipment->execute([(int)$shipment['id']]);
                if ($cancelShipment->rowCount() !== 1) {
                    throw new RuntimeException('Shipment status changed while cancellation was being processed.');
                }
                $insertShipmentEvent->execute([(int)$shipment['id'], (int)$user['id']]);
            }
            $pdo->commit();
            $orderActionMessage = send_order_status_email((string)$order['email'], (string)$order['order_number'], 'cancelled', (int)$user['id'])
                ? 'Your order has been cancelled.'
                : 'Your order has been cancelled, but the email update could not be sent. Please check order history.';
            $orderActionSuccess = true;
            audit_log('order_cancelled_by_customer', ['order_id' => $orderId]);
        } catch (Throwable $e) {
            if ($pdo && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e instanceof RuntimeException) {
                $orderActionMessage = $e->getMessage();
            } else {
                error_log('Customer order cancellation failed: ' . $e->getMessage());
                $orderActionMessage = 'The order could not be cancelled. Please try again.';
            }
        }
    }
}
if (($_POST['action'] ?? '') === 'request_return') {
    require_csrf();
    $shipmentId = filter_var($_POST['shipment_id'] ?? null, FILTER_VALIDATE_INT);
    $reason = trim((string)($_POST['reason'] ?? ''));
    if ($shipmentId === false || $shipmentId < 1 || $reason === '' || strlen($reason) > 1000) {
        $orderActionMessage = 'Select a delivered shipment and provide a return reason under 1000 characters.';
    } else {
        try {
            $pdo->beginTransaction();
            $shipmentOrderStmt = $pdo->prepare('SELECT order_id FROM order_shipments WHERE id=?');
            $shipmentOrderStmt->execute([$shipmentId]);
            $shipmentOrderId = $shipmentOrderStmt->fetchColumn();
            if (!$shipmentOrderId) {
                throw new RuntimeException('Shipment was not found.');
            }
            $orderLock = $pdo->prepare('SELECT id FROM orders WHERE id=? AND user_id=? FOR UPDATE');
            $orderLock->execute([(int)$shipmentOrderId, (int)$user['id']]);
            if (!$orderLock->fetchColumn()) {
                throw new RuntimeException('This shipment is not available in your account.');
            }
            $shipmentLock = $pdo->prepare('SELECT id,vendor_id,status FROM order_shipments WHERE id=? AND order_id=? FOR UPDATE');
            $shipmentLock->execute([$shipmentId, (int)$shipmentOrderId]);
            $shipment = $shipmentLock->fetch(PDO::FETCH_ASSOC);
            if (!$shipment || $shipment['status'] !== 'delivered') {
                throw new RuntimeException('Returns can only be requested for delivered shipments.');
            }
            $activeRequest = $pdo->prepare("SELECT id FROM return_requests WHERE shipment_id=? AND requested_by_user_id=? AND status IN ('pending','approved') LIMIT 1 FOR UPDATE");
            $activeRequest->execute([$shipmentId, (int)$user['id']]);
            if ($activeRequest->fetchColumn()) {
                throw new RuntimeException('A return request is already being reviewed for this shipment.');
            }
            $insertRequest = $pdo->prepare('INSERT INTO return_requests (order_id,shipment_id,vendor_id,requested_by_user_id,reason) VALUES (?,?,?,?,?)');
            $insertRequest->execute([(int)$shipmentOrderId, $shipmentId, (int)$shipment['vendor_id'], (int)$user['id'], $reason]);
            $requestId = (int)$pdo->lastInsertId();
            $pdo->commit();
            audit_log('return_request_created', ['request_id' => $requestId, 'shipment_id' => $shipmentId]);
            $orderActionMessage = 'Your return request was sent for review. Any refund must be processed separately.';
            $orderActionSuccess = true;
        } catch (Throwable $e) {
            if ($pdo && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e instanceof RuntimeException) {
                $orderActionMessage = $e->getMessage();
            } else {
                error_log('Customer return request failed: ' . $e->getMessage());
                $orderActionMessage = 'The return request could not be submitted. Please try again.';
            }
        }
    }
}
try {
    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE user_id=?');
    $countStmt->execute([(int)$user['id']]);
    $totalOrderPages = max(1, (int)ceil((int)$countStmt->fetchColumn() / $ordersPerPage));
    $ordersPage = min($ordersPage, $totalOrderPages);
    $ordersOffset = ($ordersPage - 1) * $ordersPerPage;
    $ordersStmt = $pdo->prepare('SELECT id,order_number,created_at,subtotal,discount_amount,coupon_code,delivery_fee,tax_amount,total,order_status,payment_status,payment_method,payment_reference,address,city,state,pincode,delivery_slot FROM orders WHERE user_id=? ORDER BY created_at DESC LIMIT ' . $ordersPerPage . ' OFFSET ' . $ordersOffset);
    $ordersStmt->execute([(int)$user['id']]);
    $orders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

    if ($orders) {
        $orderIds = array_column($orders, 'id');
        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        try {
            require_once __DIR__ . '/../order-delivery-preferences.php';
            $orderDeliveryPreferences = order_delivery_preferences_map($pdo, $orderIds);
        } catch (Throwable $e) {
            error_log('Customer order delivery preference lookup failed: ' . $e->getMessage());
            $orderDeliveryPreferencesError = $e instanceof PDOException && order_delivery_preferences_table_missing($e)
                ? 'Gift messages and preferred dates are unavailable until migration 021 is applied.'
                : 'Gift messages and preferred dates are temporarily unavailable.';
        }
        $itemsStmt = $pdo->prepare("SELECT oi.order_id,oi.product_name,oi.quantity,oi.price,oi.subtotal,v.shop_name,p.unit FROM order_items oi INNER JOIN orders o ON o.id=oi.order_id INNER JOIN vendors v ON v.id=oi.vendor_id LEFT JOIN products p ON p.id=oi.product_id WHERE o.user_id=? AND oi.order_id IN ($placeholders) ORDER BY oi.id");
        $itemsStmt->execute(array_merge([(int)$user['id']], $orderIds));
        foreach ($itemsStmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
            $orderItems[(int)$item['order_id']][] = $item;
        }
        try {
            $transactionStmt = $pdo->prepare("SELECT order_id,cf_payment_id,payment_status,payment_amount,payment_currency,payment_time,payment_completion_time FROM cashfree_payment_transactions WHERE order_id IN ($placeholders) ORDER BY recorded_at,id");
            $transactionStmt->execute($orderIds);
            foreach ($transactionStmt->fetchAll(PDO::FETCH_ASSOC) as $transaction) {
                $orderTransactions[(int)$transaction['order_id']][] = $transaction;
            }
        } catch (Throwable $e) {
            error_log('Customer payment transaction lookup failed: ' . $e->getMessage());
            $orderTransactionsError = 'Payment transaction details are temporarily unavailable.';
        }
        $shipmentStmt = $pdo->prepare("SELECT s.id,s.order_id,s.vendor_id,s.status,s.tracking_id,s.tracking_note,s.dispatched_at,s.shipped_at,s.out_for_delivery_at,s.delivered_at,v.shop_name FROM order_shipments s INNER JOIN orders o ON o.id=s.order_id INNER JOIN vendors v ON v.id=s.vendor_id WHERE o.user_id=? AND s.order_id IN ($placeholders) ORDER BY s.id");
        $shipmentStmt->execute(array_merge([(int)$user['id']], $orderIds));
        $shipmentIds = [];
        foreach ($shipmentStmt->fetchAll(PDO::FETCH_ASSOC) as $shipment) {
            $orderShipments[(int)$shipment['order_id']][] = $shipment;
            $shipmentIds[] = (int)$shipment['id'];
        }
        if ($shipmentIds) {
            $eventPlaceholders = implode(',', array_fill(0, count($shipmentIds), '?'));
            $eventStmt = $pdo->prepare("SELECT id,shipment_id,status,tracking_id,note,created_at FROM order_shipment_events WHERE shipment_id IN ($eventPlaceholders) ORDER BY created_at,id");
            $eventStmt->execute($shipmentIds);
            foreach ($eventStmt->fetchAll(PDO::FETCH_ASSOC) as $event) {
                $shipmentEvents[(int)$event['shipment_id']][] = $event;
            }
            try {
                $shiprocketStmt = $pdo->prepare("SELECT shipment_id,courier_name,status_label,activity,location,event_at FROM shiprocket_tracking_events WHERE shipment_id IN ($eventPlaceholders) ORDER BY event_at,id");
                $shiprocketStmt->execute($shipmentIds);
                foreach ($shiprocketStmt->fetchAll(PDO::FETCH_ASSOC) as $event) {
                    $shiprocketEvents[(int)$event['shipment_id']][] = $event;
                }
            } catch (Throwable $e) {
                error_log('Customer carrier tracking lookup failed: ' . get_class($e));
                $shiprocketEventsError = 'Live courier updates are temporarily unavailable.';
            }
            $returnPlaceholders = implode(',', array_fill(0, count($shipmentIds), '?'));
            $returnStmt = $pdo->prepare("SELECT id,shipment_id,reason,status,resolution_note,created_at FROM return_requests WHERE requested_by_user_id=? AND shipment_id IN ($returnPlaceholders) ORDER BY created_at DESC,id DESC");
            $returnStmt->execute(array_merge([(int)$user['id']], $shipmentIds));
            foreach ($returnStmt->fetchAll(PDO::FETCH_ASSOC) as $returnRequest) {
                if (!isset($orderReturnRequests[(int)$returnRequest['shipment_id']])) {
                    $orderReturnRequests[(int)$returnRequest['shipment_id']] = $returnRequest;
                }
            }
        }
    }
} catch (Throwable $e) {
    error_log('Customer order history lookup failed: ' . $e->getMessage());
    $ordersError = 'Your orders are temporarily unavailable. Please try again later.';
}

$shipmentStages = ['order_placed', 'dispatched', 'shipped', 'out_for_delivery', 'delivered'];
$deliverySlotLabels = [
    'morning' => 'Morning (9:00 AM - 12:00 PM)',
    'afternoon' => 'Afternoon (12:00 PM - 3:00 PM)',
    'evening' => 'Evening (3:00 PM - 6:00 PM)',
];
?>
<section class="page-head"><div class="container"><p class="section-label"><?= esc(app_translate('My orders')) ?></p><h1><?= esc(app_translate('Track your orders')) ?></h1></div></section>
<section class="section">
    <div class="container orders-page">
        <?php if ($orderActionMessage): ?>        <p class="<?= $orderActionSuccess ? 'form-success' : 'form-error' ?>" role="<?= $orderActionSuccess ? 'status' : 'alert' ?>"><?= esc(app_translate($orderActionMessage)) ?></p><?php endif; ?>
        <?php if ($ordersError): ?>
            <p class="form-error" role="alert"><?= esc(app_translate($ordersError)) ?></p>
        <?php elseif (!$orders): ?>
            <div class="empty-state"><h2><?= esc(app_translate('No orders yet')) ?></h2><p><?= esc(app_translate('Your placed orders will appear here.')) ?></p><a class="button primary" href="<?= esc(app_url('shop')) ?>"><?= esc(app_translate('Start shopping')) ?></a></div>
        <?php else: ?>
            <?php if ($orderTransactionsError): ?><p class="form-error" role="alert"><?= esc(app_translate($orderTransactionsError)) ?></p><?php endif; ?>
            <?php if ($orderDeliveryPreferencesError): ?><p class="form-error" role="status"><?= esc(app_translate($orderDeliveryPreferencesError)) ?></p><?php endif; ?>
            <?php foreach ($orders as $order): ?>
                <?php
                $legacyStatus = strtolower((string)$order['order_status']);
                $status = $legacyStatus;
                $orderCurrentShipments = $orderShipments[(int)$order['id']] ?? [];
                if ($orderCurrentShipments) {
                    $currentStatuses = array_values(array_unique(array_column($orderCurrentShipments, 'status')));
                    $status = count($currentStatuses) === 1 ? (string)$currentStatuses[0] : 'in progress';
                }
                ?>
                <article class="order-card">
                    <div class="order-card-head">
                        <div><small><?= esc(app_translate('ORDER ID')) ?></small><strong><?= esc($order['order_number']) ?></strong></div>
                        <div><small><?= esc(app_translate('ORDER DATE')) ?></small><strong><?= esc(date('d M Y', strtotime((string)$order['created_at']))) ?></strong></div>
                        <div><small><?= esc(app_translate('TOTAL')) ?></small><strong>₹<?= number_format((float)$order['total'], 2) ?></strong></div>
                        <span class="status <?= $status === 'delivered' ? 'live' : 'pending' ?>"><?= esc(app_translate(ucwords(str_replace('_', ' ', $status)))) ?></span>
                    </div>
                    <?php if ($legacyStatus !== 'awaiting_payment'): ?><a class="button ghost invoice-link" href="<?= esc(app_url('invoice', ['order_id' => (int)$order['id']])) ?>"><?= esc(app_translate('Print invoice')) ?></a><?php endif; ?>
                    <?php if ($legacyStatus === 'awaiting_payment' && is_array($_SESSION['cashfree_checkout'] ?? null) && isset($_SESSION['cashfree_checkout']['order_id']) && (string)$_SESSION['cashfree_checkout']['order_id'] === (string)$order['order_number']): ?><a class="button primary" href="<?= esc(app_url('checkout')) ?>"><?= esc(app_translate('Continue sandbox payment')) ?></a><?php endif; ?>
                    <details class="order-details" open>
                        <summary><?= esc(app_translate('Order details')) ?></summary>
                        <h3><?= esc(app_translate('Items')) ?></h3>
                    <?php foreach ($orderItems[$order['id']] ?? [] as $item): ?>
                        <div class="order-item-row">
                            <div class="order-placeholder" aria-hidden="true"><?= esc(strtoupper(substr((string)$item['product_name'], 0, 1))) ?></div>
                            <div><strong><?= esc($item['product_name']) ?></strong><small><?= esc($item['shop_name']) ?> · <?= esc($item['unit'] ?? '') ?> · <?= (int)$item['quantity'] ?> × ₹<?= number_format((float)$item['price'], 2) ?> = ₹<?= number_format((float)$item['subtotal'], 2) ?></small></div>
                        </div>
                    <?php endforeach; ?>
                        <h3><?= esc(app_translate('Delivery address')) ?></h3>
                        <p><?= esc($order['address']) ?><br><?= esc(trim((string)$order['city'] . ', ' . (string)$order['state'])) ?> <?= esc($order['pincode']) ?></p>
                        <p><strong><?= esc(app_translate('Preferred time:')) ?></strong> <?= esc(app_translate($deliverySlotLabels[$order['delivery_slot']] ?? 'Not specified')) ?></p>
                        <?php $deliveryPreference = $orderDeliveryPreferences[(int)$order['id']] ?? null; ?>
                        <?php if ($deliveryPreference && ($deliveryPreference['gift_message'] !== '' || $deliveryPreference['requested_delivery_date'] !== null)): ?>
                            <p><?php if ($deliveryPreference['gift_message'] !== ''): ?><strong><?= esc(app_translate('Gift message:')) ?></strong><br><?= nl2br(esc($deliveryPreference['gift_message'])) ?><?php endif; ?><?php if ($deliveryPreference['requested_delivery_date'] !== null): ?><br><strong><?= esc(app_translate('Preferred delivery date:')) ?></strong> <?= esc(date('d M Y', strtotime((string)$deliveryPreference['requested_delivery_date']))) ?><?php endif; ?></p>
                        <?php endif; ?>
                        <h3><?= esc(app_translate('Payment / transaction')) ?></h3>
                        <p><?= esc(app_translate('Subtotal')) ?>: ₹<?= number_format((float)$order['subtotal'], 2) ?><?php if ((float)$order['discount_amount'] > 0): ?> · <?= esc(app_translate('Coupon')) ?> <?= esc($order['coupon_code'] ?? '') ?>: -₹<?= number_format((float)$order['discount_amount'], 2) ?><?php endif; ?><br><?= esc(app_translate('Method:')) ?> <?= esc(strtoupper((string)$order['payment_method'])) ?> · <?= esc(app_translate('Amount:')) ?> ₹<?= number_format((float)$order['total'], 2) ?> · <?= esc(app_translate('Status:')) ?> <?= esc(app_translate(ucfirst((string)$order['payment_status']))) ?> · <?= esc(app_translate('Order time:')) ?> <?= esc(date('d M Y H:i', strtotime((string)$order['created_at']))) ?><br><?= esc(app_translate('Transaction reference:')) ?> <?= esc(app_translate($order['payment_reference'] ?: 'Not available (COD order)')) ?></p>
                        <?php foreach ($orderTransactions[(int)$order['id']] ?? [] as $transaction): ?><p><?= esc(app_translate('Cashfree transaction')) ?> <?= esc($transaction['cf_payment_id']) ?> · <?= esc(app_translate(ucfirst((string)$transaction['payment_status']))) ?> · <?= esc($transaction['payment_currency']) ?> <?= number_format((float)$transaction['payment_amount'], 2) ?><?php $transactionTime = $transaction['payment_completion_time'] ?: $transaction['payment_time']; ?><?php if ($transactionTime): ?> · <?= esc($transactionTime) ?><?php endif; ?></p><?php endforeach; ?>
                        <h3><?= esc(app_translate('Shipment tracking')) ?></h3>
                        <?php if ($shiprocketEventsError): ?><p class="form-error" role="status"><?= esc(app_translate($shiprocketEventsError)) ?></p><?php endif; ?>
                        <?php $canCancel = in_array($legacyStatus, ['placed', 'confirmed'], true) && $order['payment_status'] !== 'paid' && !empty($orderCurrentShipments); ?>
                        <?php foreach ($orderCurrentShipments as $shipment): ?>
                            <?php
                            $shipmentStatus = (string)$shipment['status'];
                            $stageIndex = array_search($shipmentStatus, $shipmentStages, true);
                            if ($stageIndex !== false) {
                                $canCancel = $canCancel && $shipmentStatus === 'order_placed';
                            } else {
                                $canCancel = false;
                            }
                            ?>
                            <section class="shipment-card">
                                <h4><?= esc($shipment['shop_name']) ?> · <?= esc(app_translate(ucwords(str_replace('_', ' ', $shipmentStatus)))) ?></h4>
                                <p class="form-hint"><?= esc(app_translate('Before requesting a return or refund, read the')) ?> <a href="<?= esc(app_url('return-policy')) ?>"><?= esc(app_translate('Return Policy')) ?></a> <?= esc(app_translate('and')) ?> <a href="<?= esc(app_url('refund-policy')) ?>"><?= esc(app_translate('Refund Policy')) ?></a>.</p>
                                <?php if (!empty($shipment['tracking_id'])): ?><p><strong><?= esc(app_translate('AWB / Tracking ID:')) ?></strong> <?= esc($shipment['tracking_id']) ?></p><?php else: ?><p class="form-hint"><?= esc(app_translate('The seller has not added a courier AWB yet.')) ?></p><?php endif; ?>
                                <?php if (!empty($shipment['tracking_note'])): ?><p><?= esc($shipment['tracking_note']) ?></p><?php endif; ?>
                                <?php if ($stageIndex !== false): ?>
                                    <div class="order-progress">
                                        <?php foreach ($shipmentStages as $index => $stage): ?>
                                            <div class="<?= $index <= $stageIndex ? 'done' : '' ?>"><span><?= $index <= $stageIndex ? '✓' : (string)($index + 1) ?></span><strong><?= esc(app_translate(ucwords(str_replace('_', ' ', $stage)))) ?></strong></div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                <ol class="shipment-timeline">
                                    <?php foreach ($shipmentEvents[(int)$shipment['id']] ?? [] as $event): ?>
                                        <li><strong><?= esc(app_translate(ucwords(str_replace('_', ' ', (string)$event['status'])))) ?></strong> · <?= esc(date('d M Y H:i', strtotime((string)$event['created_at']))) ?><?php if (!empty($event['note'])): ?><br><?= esc($event['note']) ?><?php endif; ?><?php if (!empty($event['tracking_id'])): ?><br><?= esc(app_translate('Tracking:')) ?> <?= esc($event['tracking_id']) ?><?php endif; ?></li>
                                    <?php endforeach; ?>
                                </ol>
                                <?php $courierEvents = $shiprocketEvents[(int)$shipment['id']] ?? []; ?>
                                <?php if ($courierEvents): ?>
                                    <h5><?= esc(app_translate('Live courier scans')) ?><?= !empty($courierEvents[array_key_last($courierEvents)]['courier_name']) ? ' · ' . esc($courierEvents[array_key_last($courierEvents)]['courier_name']) : '' ?></h5>
                                    <ol class="shipment-timeline">
                                        <?php foreach ($courierEvents as $event): ?>
                                            <li><strong><?= esc($event['status_label']) ?></strong><?php $eventTimeLabel = ShiprocketTracking::formatEventTime($event['event_at'] ?? null); ?><?php if ($eventTimeLabel !== null): ?> · <?= esc($eventTimeLabel) ?><?php endif; ?><br><?= esc($event['activity']) ?><?php if (!empty($event['location'])): ?><br><?= esc($event['location']) ?><?php endif; ?></li>
                                        <?php endforeach; ?>
                                    </ol>
                                <?php elseif (!empty($shipment['tracking_id']) && !$shiprocketEventsError): ?>
                                    <p class="form-hint"><?= esc(app_translate('Live courier scans will appear here after Shiprocket sends an update for this AWB.')) ?></p>
                                <?php endif; ?>
                                <?php $returnRequest = $orderReturnRequests[(int)$shipment['id']] ?? null; ?>
                                <?php if ($returnRequest): ?>
                                    <p class="return-status"><?= esc(app_translate('Return request:')) ?> <strong><?= esc(app_translate(ucfirst($returnRequest['status']))) ?></strong><?php if (!empty($returnRequest['resolution_note'])): ?> · <?= esc($returnRequest['resolution_note']) ?><?php endif; ?></p>
                                    <?php $canRequestReturn = !in_array($returnRequest['status'], ['pending', 'approved'], true); ?>
                                <?php else: $canRequestReturn = true; endif; ?>
                                <?php if ($shipmentStatus === 'delivered' && $canRequestReturn): ?><form method="post" class="return-request-form"><?= csrf_field() ?><input type="hidden" name="action" value="request_return"><input type="hidden" name="shipment_id" value="<?= (int)$shipment['id'] ?>"><label><span><?= esc(app_translate('Return reason')) ?></span><textarea name="reason" maxlength="1000" required></textarea></label><button class="button ghost" type="submit"><?= esc(app_translate('Request return / refund review')) ?></button></form><?php endif; ?>
                            </section>
                        <?php endforeach; ?>
                        <?php if ($totalOrderPages > 1): ?>
                            <nav class="pagination" aria-label="<?= esc(app_translate('Order history pages')) ?>">
                                <?php if ($ordersPage > 1): ?><a href="<?= esc(app_url('orders', ['p' => $ordersPage - 1])) ?>"><?= esc(app_translate('Previous')) ?></a><?php endif; ?>
                                <span><?= esc(app_translate('Page')) ?> <?= (int)$ordersPage ?> <?= esc(app_translate('of')) ?> <?= (int)$totalOrderPages ?></span>
                                <?php if ($ordersPage < $totalOrderPages): ?><a href="<?= esc(app_url('orders', ['p' => $ordersPage + 1])) ?>"><?= esc(app_translate('Next')) ?></a><?php endif; ?>
                            </nav>
                        <?php endif; ?>
                    </details>
                    <?php if ($canCancel): ?>
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="cancel_order">
                            <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                            <button class="button ghost" type="submit" data-confirm="<?= esc(app_translate('Cancel this order? Available stock will be restored.')) ?>"><?= esc(app_translate('Cancel order')) ?></button>
                        </form>
                    <?php endif; ?>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="reorder_order">
                        <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                        <button class="button ghost" type="submit"><?= esc(app_translate('Order again')) ?></button>
                    </form>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
