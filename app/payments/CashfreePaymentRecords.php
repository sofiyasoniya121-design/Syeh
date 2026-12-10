<?php
declare(strict_types=1);

final class CashfreePaymentRecords
{
    private const STATUSES = [
        'SUCCESS',
        'NOT_ATTEMPTED',
        'FAILED',
        'USER_DROPPED',
        'VOID',
        'CANCELLED',
        'PENDING',
    ];

    public static function fromProvider(array $payments, string $expectedOrderId): array
    {
        if (!preg_match('/^[A-Za-z0-9_-]{3,45}$/D', $expectedOrderId)) {
            return [];
        }

        $records = [];
        foreach ($payments as $payment) {
            if (!is_array($payment)) {
                continue;
            }

            $paymentId = self::text($payment['cf_payment_id'] ?? null, 64);
            $orderId = self::text($payment['order_id'] ?? null, 45);
            $status = strtoupper((string)self::text($payment['payment_status'] ?? null, 24));
            $amount = filter_var($payment['payment_amount'] ?? null, FILTER_VALIDATE_FLOAT);
            $currency = strtoupper((string)self::text($payment['payment_currency'] ?? null, 3));
            if ($paymentId === null
                || !preg_match('/^[A-Za-z0-9_-]+$/D', $paymentId)
                || $orderId !== $expectedOrderId
                || !in_array($status, self::STATUSES, true)
                || $amount === false
                || !is_finite((float)$amount)
                || $amount <= 0
                || $amount > 99999999.99
                || $currency !== 'INR') {
                continue;
            }

            $records[$paymentId] = [
                'cf_payment_id' => $paymentId,
                'order_id' => $orderId,
                'payment_status' => $status,
                'payment_amount' => round((float)$amount, 2),
                'payment_currency' => $currency,
                'payment_group' => self::text($payment['payment_group'] ?? null, 40),
                'is_captured' => in_array($payment['is_captured'] ?? null, [true, 1, '1'], true) ? 1 : 0,
                'payment_time' => self::text($payment['payment_time'] ?? null, 64),
                'payment_completion_time' => self::text($payment['payment_completion_time'] ?? null, 64),
            ];
        }

        return array_values($records);
    }

    public static function hasVerifiedCapturedPayment(array $records, float $expectedAmount): bool
    {
        foreach ($records as $record) {
            if (($record['payment_status'] ?? '') === 'SUCCESS'
                && ($record['payment_currency'] ?? '') === 'INR'
                && (int)($record['is_captured'] ?? 0) === 1
                && round((float)($record['payment_amount'] ?? 0), 2) === round($expectedAmount, 2)) {
                return true;
            }
        }

        return false;
    }

    private static function text($value, int $maxLength): ?string
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }
        $value = trim((string)$value);
        if ($value === '' || strlen($value) > $maxLength || preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
            return null;
        }

        return $value;
    }
}
