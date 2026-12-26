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
