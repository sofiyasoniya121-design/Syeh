<?php
declare(strict_types=1);

require_once __DIR__ . '/CashfreeGateway.php';
require_once __DIR__ . '/CashfreePaymentRecords.php';
require_once __DIR__ . '/../order-status-notifications.php';

final class CashfreeOrderLifecycle
{
    public static function settlePaid(PDO $pdo, int $orderId, array $providerOrder, array $providerPayments, ?bool &$newlySettled = null): bool
    {
        $newlySettled = false;
        $orderNumber = (string)($providerOrder['order_id'] ?? '');
        $paymentRecords = CashfreePaymentRecords::fromProvider($providerPayments, $orderNumber);
        if (!CashfreePaymentRecords::hasVerifiedCapturedPayment($paymentRecords, (float)($providerOrder['order_amount'] ?? 0))) {
            return false;
        }

        $pdo->beginTransaction();
        try {
            $orderStmt = $pdo->prepare('SELECT id,order_number,email,total,payment_reference,payment_method,payment_status,order_status FROM orders WHERE id=? FOR UPDATE');
            $orderStmt->execute([$orderId]);
            $order = $orderStmt->fetch(PDO::FETCH_ASSOC);
            if (!$order) {
                throw new RuntimeException('Cashfree order was not found.');
            }
            if ((string)($providerOrder['order_id'] ?? '') !== (string)$order['order_number']
                || strtoupper((string)($providerOrder['order_status'] ?? '')) !== 'PAID'
                || strtoupper((string)($providerOrder['order_currency'] ?? '')) !== 'INR'
                || round((float)($providerOrder['order_amount'] ?? -1), 2) !== round((float)$order['total'], 2)
                || $order['payment_method'] !== 'cashfree') {
                $pdo->commit();
                return false;
            }

            $savePayment = $pdo->prepare('INSERT INTO cashfree_payment_transactions (cf_payment_id,order_id,payment_status,payment_amount,payment_currency,payment_group,is_captured,payment_time,payment_completion_time) VALUES (?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE order_id=VALUES(order_id),payment_status=VALUES(payment_status),payment_amount=VALUES(payment_amount),payment_currency=VALUES(payment_currency),payment_group=VALUES(payment_group),is_captured=VALUES(is_captured),payment_time=VALUES(payment_time),payment_completion_time=VALUES(payment_completion_time)');
            foreach ($paymentRecords as $payment) {
                $savePayment->execute([
                    $payment['cf_payment_id'],
                    $orderId,
                    $payment['payment_status'],
                    $payment['payment_amount'],
                    $payment['payment_currency'],
                    $payment['payment_group'],
                    $payment['is_captured'],
                    $payment['payment_time'],
                    $payment['payment_completion_time'],
                ]);
            }
            if ($order['payment_status'] === 'paid' && $order['order_status'] !== 'awaiting_payment') {
                $pdo->commit();
                return in_array($order['order_status'], ['placed', 'confirmed', 'packed', 'shipped', 'delivered'], true);
            }
            if ($order['payment_status'] !== 'pending'
                || $order['order_status'] !== 'awaiting_payment'
                || (string)$order['payment_reference'] !== (string)$order['order_number']) {
                $pdo->commit();
                return false;
            }

            $updateOrder = $pdo->prepare("UPDATE orders SET payment_status='paid',order_status='placed' WHERE id=? AND payment_status='pending' AND order_status='awaiting_payment'");
            $updateOrder->execute([$orderId]);
            if ($updateOrder->rowCount() !== 1) {
                throw new RuntimeException('Cashfree order status changed during payment confirmation.');
            }

            $vendorStmt = $pdo->prepare('SELECT DISTINCT vendor_id FROM order_items WHERE order_id=? ORDER BY vendor_id');
            $vendorStmt->execute([$orderId]);
            $insertShipment = $pdo->prepare("INSERT INTO order_shipments (order_id,vendor_id,status) VALUES (?,?,'order_placed')");
            $insertEvent = $pdo->prepare("INSERT INTO order_shipment_events (shipment_id,status,changed_by_user_id) VALUES (?,'order_placed',NULL)");
            foreach ($vendorStmt->fetchAll(PDO::FETCH_COLUMN) as $vendorId) {
                $insertShipment->execute([$orderId, (int)$vendorId]);
                $insertEvent->execute([(int)$pdo->lastInsertId()]);
            }

            $pdo->commit();
            $newlySettled = true;
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function releaseExpired(PDO $pdo, int $orderId, bool $force = false): bool
    {
        $pdo->beginTransaction();
        try {
            $orderStmt = $pdo->prepare('SELECT id,payment_status,payment_method,order_status,payment_expires_at FROM orders WHERE id=? FOR UPDATE');
            $orderStmt->execute([$orderId]);
            $order = $orderStmt->fetch(PDO::FETCH_ASSOC);
            if (!$order
                || $order['payment_method'] !== 'cashfree'
                || $order['payment_status'] !== 'pending'
                || $order['order_status'] !== 'awaiting_payment'
                || empty($order['payment_expires_at'])
                || (!$force && strtotime((string)$order['payment_expires_at']) > time())) {
                $pdo->commit();
                return false;
            }

            $itemsStmt = $pdo->prepare('SELECT product_id,quantity FROM order_items WHERE order_id=?');
            $itemsStmt->execute([$orderId]);
            $restoreStock = $pdo->prepare('UPDATE products SET stock=stock+? WHERE id=?');
            foreach ($itemsStmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
                $restoreStock->execute([(int)$item['quantity'], (int)$item['product_id']]);
                if ($restoreStock->rowCount() !== 1) {
                    throw new RuntimeException('Reserved stock could not be released after Cashfree expiry.');
                }
            }

            $redemptionStmt = $pdo->prepare('SELECT coupon_id FROM coupon_redemptions WHERE order_id=? FOR UPDATE');
            $redemptionStmt->execute([$orderId]);
            $couponId = $redemptionStmt->fetchColumn();
            if ($couponId !== false) {
                $couponStmt = $pdo->prepare('UPDATE coupons SET used_count=used_count-1 WHERE id=? AND used_count>0');
                $couponStmt->execute([(int)$couponId]);
                if ($couponStmt->rowCount() !== 1) {
                    throw new RuntimeException('Reserved coupon usage could not be released after Cashfree expiry.');
                }
                $deleteRedemption = $pdo->prepare('DELETE FROM coupon_redemptions WHERE order_id=?');
                $deleteRedemption->execute([$orderId]);
            }

            $updateOrder = $pdo->prepare("UPDATE orders SET payment_status='failed',order_status='cancelled' WHERE id=? AND payment_status='pending' AND order_status='awaiting_payment'");
            $updateOrder->execute([$orderId]);
            if ($updateOrder->rowCount() !== 1) {
                throw new RuntimeException('Cashfree order status changed while releasing its reservation.');
            }

            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function expireDue(PDO $pdo, CashfreeGateway $gateway): void
    {
        $stmt = $pdo->query("SELECT id,order_number,email,total,user_id FROM orders WHERE payment_method='cashfree' AND payment_status='pending' AND order_status='awaiting_payment' AND payment_expires_at<=NOW() ORDER BY payment_expires_at,id LIMIT 5");
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $order) {
            $providerOrder = $gateway->fetchOrder((string)$order['order_number']);
            $providerStatus = strtoupper((string)($providerOrder['order_status'] ?? ''));
            if ($providerStatus === 'PAID') {
                $providerPayments = $gateway->fetchPayments((string)$order['order_number']);
                $newlySettled = false;
                if (self::settlePaid($pdo, (int)$order['id'], $providerOrder, $providerPayments, $newlySettled) && $newlySettled) {
                    send_order_status_email((string)$order['email'], (string)$order['order_number'], 'placed', isset($order['user_id']) ? (int)$order['user_id'] : null);
                }
            } elseif (in_array($providerStatus, ['EXPIRED', 'TERMINATED'], true)) {
                self::releaseExpired($pdo, (int)$order['id']);
            }
        }
    }
}
