<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/payments/CashfreeReconciliation.php';

function assertReconciliationStatus(string $expected, array $order, string $message): void
{
    $actual = CashfreeReconciliation::orderStatus($order);
    if ($actual !== $expected) {
        throw new RuntimeException($message . ' Expected ' . $expected . ', got ' . $actual . '.');
    }
}

assertReconciliationStatus('matched', [
    'payment_status' => 'paid',
    'captured_count' => 1,
    'matching_capture_count' => 1,
], 'A paid order with one matching captured payment should be matched.');
assertReconciliationStatus('review', [
    'payment_status' => 'paid',
    'captured_count' => 0,
    'matching_capture_count' => 0,
], 'A paid order without a matching captured payment should be reviewed.');
assertReconciliationStatus('review', [
    'payment_status' => 'paid',
    'captured_count' => 2,
    'matching_capture_count' => 1,
], 'Multiple captured payments should require review.');
assertReconciliationStatus('review', [
    'payment_status' => 'pending',
    'captured_count' => 1,
    'matching_capture_count' => 1,
], 'A captured payment on an unpaid order should require review.');
assertReconciliationStatus('awaiting_payment', [
    'payment_status' => 'pending',
    'captured_count' => 0,
    'matching_capture_count' => 0,
], 'A pending order without a captured payment should remain awaiting payment.');
assertReconciliationStatus('not_settled', [
    'payment_status' => 'failed',
    'captured_count' => 0,
    'matching_capture_count' => 0,
], 'A failed order without a captured payment should not be marked matched.');

fwrite(STDOUT, "Cashfree reconciliation checks passed.\n");
