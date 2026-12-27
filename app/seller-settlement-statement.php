<?php
declare(strict_types=1);

require_once __DIR__ . '/seller-sales-report.php';

function seller_settlement_amounts(array $order, float $commissionPercent, int $vendorId): array
{
    if (!is_finite($commissionPercent) || $commissionPercent < 0 || $commissionPercent > 50 || $vendorId < 1) {
        throw new InvalidArgumentException('A valid seller commission rate is required.');
    }

    $gross = max(0.0, (float)($order['gross_subtotal'] ?? 0));
    $orderSubtotal = max(0.0, (float)($order['order_subtotal'] ?? 0));
    $discount = max(0.0, (float)($order['discount_amount'] ?? 0));
    $couponVendorId = $order['coupon_vendor_id'] ?? null;
    $allocatedDiscount = 0.0;
    if ($discount > 0 && $couponVendorId === null && $orderSubtotal > 0) {
        $allocatedDiscount = ($gross / $orderSubtotal) * $discount;
    } elseif ($discount > 0 && (int)$couponVendorId === $vendorId) {
        $allocatedDiscount = $discount;
    }
    $allocatedDiscount = min($gross, max(0.0, $allocatedDiscount));
    $commissionBase = max(0.0, $gross - $allocatedDiscount);
    $commission = round($commissionBase * $commissionPercent / 100, 2);

    return [
        'gross_subtotal' => round($gross, 2),
        'coupon_discount' => round($allocatedDiscount, 2),
        'commission_percent' => round($commissionPercent, 2),
        'commission' => $commission,
        'net_earned' => round(max(0.0, $commissionBase - $commission), 2),
    ];
}

function seller_settlement_statement(PDO $pdo, int $vendorId, array $dateRange): array
{
    if ($vendorId < 1) {
        throw new InvalidArgumentException('A valid seller account is required.');
    }

    $range = seller_sales_report_date_range(
        (string)($dateRange['from'] ?? ''),
        (string)($dateRange['to'] ?? '')
    );
    $start = $range['from'] . ' 00:00:00';
    $endExclusive = (new DateTimeImmutable($range['to']))->modify('+1 day')->format('Y-m-d') . ' 00:00:00';

    $commissionStmt = $pdo->prepare('SELECT commission_percent FROM vendors WHERE id=? AND status=\'approved\'');
    $commissionStmt->execute([$vendorId]);
    $commissionValue = $commissionStmt->fetchColumn();
    if ($commissionValue === false) {
        throw new RuntimeException('The approved seller commission rate could not be loaded.');
    }
    $commissionPercent = (float)$commissionValue;
    if (!is_finite($commissionPercent) || $commissionPercent < 0 || $commissionPercent > 50) {
        throw new RuntimeException('The seller commission rate is invalid.');
    }

    $earningsStmt = $pdo->prepare(
        "SELECT o.id,o.order_number,s.delivered_at,COUNT(oi.id) AS item_count,
                SUM(oi.subtotal) AS gross_subtotal,o.subtotal AS order_subtotal,
                o.discount_amount,c.vendor_id AS coupon_vendor_id,o.payment_status,o.order_status
         FROM order_shipments s
         INNER JOIN orders o ON o.id=s.order_id
         INNER JOIN order_items oi ON oi.order_id=o.id AND oi.vendor_id=s.vendor_id
         LEFT JOIN coupons c ON c.id=o.coupon_id
         WHERE s.vendor_id=? AND s.status='delivered' AND s.delivered_at>=? AND s.delivered_at<?
           AND o.payment_status='paid'
           AND NOT EXISTS (
               SELECT 1 FROM return_requests r
               WHERE r.order_id=o.id AND r.vendor_id=s.vendor_id AND r.status IN ('pending','approved')
           )
         GROUP BY o.id,o.order_number,s.delivered_at,o.subtotal,o.discount_amount,c.vendor_id,o.payment_status,o.order_status
         ORDER BY s.delivered_at DESC,o.id DESC"
    );
    $earningsStmt->execute([$vendorId, $start, $endExclusive]);

    $rows = [];
    foreach ($earningsStmt->fetchAll(PDO::FETCH_ASSOC) as $order) {
        $amounts = seller_settlement_amounts($order, $commissionPercent, $vendorId);
        $rows[] = [
            'activity' => 'Delivered order',
            'date' => (string)$order['delivered_at'],
            'reference' => (string)$order['order_number'],
            'item_count' => (int)$order['item_count'],
            'gross_subtotal' => $amounts['gross_subtotal'],
            'coupon_discount' => $amounts['coupon_discount'],
            'commission_percent' => $amounts['commission_percent'],
            'commission' => $amounts['commission'],
            'net_earned' => $amounts['net_earned'],
            'payout_amount' => 0.0,
            'status' => 'paid / delivered',
            'provider_reference' => '',
        ];
    }

    $payoutStmt = $pdo->prepare(
        'SELECT id,amount,status,provider_reference,created_at
         FROM seller_payout_requests
         WHERE vendor_id=? AND created_at>=? AND created_at<?
         ORDER BY created_at DESC,id DESC'
    );
    $payoutStmt->execute([$vendorId, $start, $endExclusive]);
    foreach ($payoutStmt->fetchAll(PDO::FETCH_ASSOC) as $payout) {
        $rows[] = [
            'activity' => 'Payout request',
            'date' => (string)$payout['created_at'],
            'reference' => 'Payout #' . (int)$payout['id'],
            'item_count' => 0,
            'gross_subtotal' => 0.0,
            'coupon_discount' => 0.0,
            'commission_percent' => $commissionPercent,
            'commission' => 0.0,
            'net_earned' => 0.0,
            'payout_amount' => round((float)$payout['amount'], 2),
            'status' => (string)$payout['status'],
            'provider_reference' => (string)($payout['provider_reference'] ?? ''),
        ];
    }

    usort($rows, static fn(array $left, array $right): int => strcmp($right['date'], $left['date']));

    return [
        'range' => $range,
        'commission_percent' => $commissionPercent,
        'rows' => $rows,
    ];
}

function seller_settlement_statement_csv_header(): array
{
    return [
        'Activity',
        'Date',
        'Reference',
        'Line items',
        'Gross seller subtotal (INR)',
        'Allocated coupon discount (INR)',
        'Commission rate (%)',
        'Commission (INR)',
        'Net earned (INR)',
        'Payout request (INR)',
        'Status',
        'Provider reference',
    ];
}

function seller_settlement_statement_csv_row(array $row): array
{
    return neutralize_csv_formula_values([
        (string)($row['activity'] ?? ''),
        (string)($row['date'] ?? ''),
        (string)($row['reference'] ?? ''),
        (int)($row['item_count'] ?? 0),
        number_format((float)($row['gross_subtotal'] ?? 0), 2, '.', ''),
        number_format((float)($row['coupon_discount'] ?? 0), 2, '.', ''),
        number_format((float)($row['commission_percent'] ?? 0), 2, '.', ''),
        number_format((float)($row['commission'] ?? 0), 2, '.', ''),
        number_format((float)($row['net_earned'] ?? 0), 2, '.', ''),
        number_format((float)($row['payout_amount'] ?? 0), 2, '.', ''),
        (string)($row['status'] ?? ''),
        (string)($row['provider_reference'] ?? ''),
    ]);
}
