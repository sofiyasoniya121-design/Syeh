<?php
declare(strict_types=1);

function seller_sales_report_date_range(?string $from, ?string $to, ?DateTimeImmutable $today = null): array
{
    $today = ($today ?? new DateTimeImmutable('today'))->setTime(0, 0);
    $from = trim((string)$from) ?: $today->modify('-29 days')->format('Y-m-d');
    $to = trim((string)$to) ?: $today->format('Y-m-d');

    $parseDate = static function (string $value): DateTimeImmutable {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            throw new InvalidArgumentException('Choose valid report dates.');
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('Choose valid report dates.');
        }
        return $date;
    };

    $fromDate = $parseDate($from);
    $toDate = $parseDate($to);
    if ($fromDate > $toDate || $toDate > $today || (int)$fromDate->diff($toDate)->format('%a') > 365) {
        throw new InvalidArgumentException('Choose a date range of up to 366 days that ends today or earlier.');
    }

    return [
        'from' => $fromDate->format('Y-m-d'),
        'to' => $toDate->format('Y-m-d'),
    ];
}

function seller_sales_report_rows(PDO $pdo, int $vendorId, array $dateRange): array
{
    if ($vendorId < 1) {
        throw new InvalidArgumentException('A valid seller account is required.');
    }

    $range = seller_sales_report_date_range(
        (string)($dateRange['from'] ?? ''),
        (string)($dateRange['to'] ?? '')
    );
    $endExclusive = (new DateTimeImmutable($range['to']))->modify('+1 day')->format('Y-m-d') . ' 00:00:00';

    $stmt = $pdo->prepare(
        'SELECT o.order_number,o.created_at,o.payment_status,o.order_status,COUNT(oi.id) AS item_count,SUM(oi.subtotal) AS vendor_subtotal
         FROM orders o
         INNER JOIN order_items oi ON oi.order_id=o.id
         WHERE oi.vendor_id=? AND o.created_at>=? AND o.created_at<?
         GROUP BY o.id,o.order_number,o.created_at,o.payment_status,o.order_status
         ORDER BY o.created_at DESC,o.id DESC'
    );
    $stmt->execute([$vendorId, $range['from'] . ' 00:00:00', $endExclusive]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function seller_analytics_data(PDO $pdo, int $vendorId, array $dateRange): array
{
    if ($vendorId < 1) {
        throw new InvalidArgumentException('A valid seller account is required.');
    }

    $range = seller_sales_report_date_range(
        (string)($dateRange['from'] ?? ''),
        (string)($dateRange['to'] ?? '')
    );
    $endExclusive = (new DateTimeImmutable($range['to']))->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
    $dailyStmt = $pdo->prepare(
        'SELECT DATE(o.created_at) AS activity_date,COUNT(DISTINCT o.id) AS order_count,
                COALESCE(SUM(oi.quantity),0) AS units_ordered,
                COALESCE(SUM(CASE WHEN o.payment_status=\'paid\' AND s.status=\'delivered\' THEN oi.subtotal ELSE 0 END),0) AS delivered_paid_sales
         FROM order_items oi
         INNER JOIN orders o ON o.id=oi.order_id
         INNER JOIN order_shipments s ON s.order_id=o.id AND s.vendor_id=oi.vendor_id
         WHERE oi.vendor_id=? AND o.created_at>=? AND o.created_at<?
         GROUP BY DATE(o.created_at)
         ORDER BY activity_date DESC'
    );
    $dailyStmt->execute([$vendorId, $range['from'] . ' 00:00:00', $endExclusive]);

    $statusStmt = $pdo->prepare(
        'SELECT s.status,COUNT(*) AS shipment_count
         FROM order_shipments s
         INNER JOIN orders o ON o.id=s.order_id
         WHERE s.vendor_id=? AND o.created_at>=? AND o.created_at<?
         GROUP BY s.status
         ORDER BY s.status'
    );
    $statusStmt->execute([$vendorId, $range['from'] . ' 00:00:00', $endExclusive]);

    return [
        'range' => $range,
        'daily' => $dailyStmt->fetchAll(PDO::FETCH_ASSOC),
        'shipment_statuses' => $statusStmt->fetchAll(PDO::FETCH_ASSOC),
    ];
}

function seller_analytics_totals(array $dailyRows): array
{
    $totals = ['orders' => 0, 'units' => 0, 'delivered_paid_sales' => 0.0];
    foreach ($dailyRows as $row) {
        $totals['orders'] += (int)($row['order_count'] ?? 0);
        $totals['units'] += (int)($row['units_ordered'] ?? 0);
        $totals['delivered_paid_sales'] += (float)($row['delivered_paid_sales'] ?? 0);
    }
    $totals['delivered_paid_sales'] = round($totals['delivered_paid_sales'], 2);
    return $totals;
}

function seller_replenishment_quantity(int $stock, int $unitsSoldLast30Days): int
{
    if ($stock < 0 || $unitsSoldLast30Days < 0) {
        throw new InvalidArgumentException('Stock and sales units cannot be negative.');
    }

    $targetStock = (int)ceil(($unitsSoldLast30Days / 30) * 14);
    return max(0, $targetStock - $stock);
}

function seller_replenishment_suggestions(PDO $pdo, int $vendorId): array
{
    if ($vendorId < 1) {
        throw new InvalidArgumentException('A valid seller account is required.');
    }

    $stmt = $pdo->prepare(
        "SELECT p.id,p.name,p.stock,p.unit,COALESCE(sales.units_sold,0) AS units_sold_last_30_days
         FROM products p
         INNER JOIN (
             SELECT oi.product_id,SUM(oi.quantity) AS units_sold
             FROM order_items oi
             INNER JOIN orders o ON o.id=oi.order_id
             INNER JOIN order_shipments s ON s.order_id=o.id AND s.vendor_id=oi.vendor_id AND s.status='delivered'
             WHERE oi.vendor_id=? AND o.payment_status='paid'
               AND o.created_at>=DATE_SUB(CURRENT_DATE, INTERVAL 30 DAY)
             GROUP BY oi.product_id
         ) sales ON sales.product_id=p.id
         WHERE p.vendor_id=? AND p.status='approved'
           AND p.stock<CEIL((sales.units_sold / 30) * 14)
         ORDER BY (CEIL((sales.units_sold / 30) * 14)-p.stock) DESC,p.stock ASC,p.name ASC"
    );
    $stmt->execute([$vendorId, $vendorId]);
    $suggestions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($suggestions as &$suggestion) {
        $suggestion['suggested_restock_quantity'] = seller_replenishment_quantity(
            (int)$suggestion['stock'],
            (int)$suggestion['units_sold_last_30_days']
        );
    }
    unset($suggestion);
    return $suggestions;
}

function seller_slow_sku_suggestions(PDO $pdo, int $vendorId): array
{
    if ($vendorId < 1) {
        throw new InvalidArgumentException('A valid seller account is required.');
    }

    $minimumUnitsPerWeek = 15;
    $maximumUnitsLast30Days = (int)ceil($minimumUnitsPerWeek * 30 / 7);
    $stmt = $pdo->prepare(
        "SELECT p.id,p.name,p.stock,p.unit,p.price,
                COALESCE(sales.units_sold,0) AS units_sold_last_30_days
         FROM products p
         LEFT JOIN (
             SELECT oi.product_id,SUM(oi.quantity) AS units_sold
             FROM order_items oi
             INNER JOIN orders o ON o.id=oi.order_id
             INNER JOIN order_shipments s ON s.order_id=o.id AND s.vendor_id=oi.vendor_id AND s.status='delivered'
             WHERE oi.vendor_id=? AND o.payment_status='paid'
               AND o.created_at>=DATE_SUB(CURRENT_DATE, INTERVAL 30 DAY)
             GROUP BY oi.product_id
         ) sales ON sales.product_id=p.id
         WHERE p.vendor_id=? AND p.status='approved' AND p.stock>0
           AND p.created_at<DATE_SUB(CURRENT_DATE, INTERVAL 30 DAY)
           AND COALESCE(sales.units_sold,0) < ?
         ORDER BY COALESCE(sales.units_sold,0) ASC,p.stock DESC,p.name ASC
         LIMIT 20"
    );
    $stmt->execute([$vendorId, $vendorId, $maximumUnitsLast30Days]);
    $suggestions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($suggestions as &$suggestion) {
        $suggestion['average_units_per_week_last_30_days'] = round(
            (int)($suggestion['units_sold_last_30_days'] ?? 0) * 7 / 30,
            1
        );
    }
    unset($suggestion);
    return $suggestions;
}

function seller_sku_assortment_ranking(PDO $pdo, int $vendorId): array
{
    if ($vendorId < 1) {
        throw new InvalidArgumentException('A valid seller account is required.');
    }

    $stmt = $pdo->prepare(
        "SELECT p.id,p.name,p.stock,p.unit,
                COALESCE(sales.units_sold,0) AS units_sold_last_90_days,
                COALESCE(sales.delivered_sales,0) AS delivered_sales_last_90_days
         FROM products p
         INNER JOIN (
             SELECT oi.product_id,SUM(oi.quantity) AS units_sold,SUM(oi.subtotal) AS delivered_sales
             FROM order_items oi
             INNER JOIN orders o ON o.id=oi.order_id
             INNER JOIN order_shipments s ON s.order_id=o.id AND s.vendor_id=oi.vendor_id AND s.status='delivered'
             WHERE oi.vendor_id=? AND o.payment_status='paid'
               AND o.created_at>=DATE_SUB(CURRENT_DATE, INTERVAL 90 DAY)
             GROUP BY oi.product_id
         ) sales ON sales.product_id=p.id
         WHERE p.vendor_id=? AND p.status='approved' AND p.deleted_at IS NULL
         ORDER BY units_sold_last_90_days DESC,delivered_sales_last_90_days DESC,p.name ASC
         LIMIT 10"
    );
    $stmt->execute([$vendorId, $vendorId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function seller_sales_report_csv_header(): array
{
    return ['Order number', 'Order date', 'Line items', 'Your subtotal (INR)', 'Payment status', 'Order status'];
}

function seller_sales_report_csv_row(array $row): array
{
    return neutralize_csv_formula_values([
        (string)($row['order_number'] ?? ''),
        (string)($row['created_at'] ?? ''),
        (int)($row['item_count'] ?? 0),
        number_format((float)($row['vendor_subtotal'] ?? 0), 2, '.', ''),
        (string)($row['payment_status'] ?? ''),
        (string)($row['order_status'] ?? ''),
    ]);
}
