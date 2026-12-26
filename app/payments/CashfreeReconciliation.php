<?php
declare(strict_types=1);

final class CashfreeReconciliation
{
    public static function orderStatus(array $order): string
    {
        $paymentStatus = strtolower((string)($order['payment_status'] ?? ''));
        $capturedCount = max(0, (int)($order['captured_count'] ?? 0));
        $matchingCaptureCount = max(0, (int)($order['matching_capture_count'] ?? 0));

        if ($paymentStatus === 'paid') {
            return $capturedCount === 1 && $matchingCaptureCount === 1 ? 'matched' : 'review';
        }
        if ($capturedCount > 0 || $matchingCaptureCount > 0) {
            return 'review';
        }
        if ($paymentStatus === 'pending') {
            return 'awaiting_payment';
        }

        return 'not_settled';
    }
}
