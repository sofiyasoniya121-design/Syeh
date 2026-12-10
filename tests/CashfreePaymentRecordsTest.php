<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/payments/CashfreePaymentRecords.php';

function assertSameValue($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

$orderId = 'order_12345';
$validPayment = [
    'cf_payment_id' => '4128924251',
    'order_id' => $orderId,
    'payment_status' => 'SUCCESS',
    'payment_amount' => 149.50,
    'payment_currency' => 'INR',
    'payment_group' => 'upi',
    'is_captured' => true,
    'payment_time' => '2026-12-08T12:00:00+05:30',
    'payment_completion_time' => '2026-12-08T12:00:03+05:30',
];

$records = CashfreePaymentRecords::fromProvider([
    $validPayment,
    array_merge($validPayment, ['cf_payment_id' => 'failed_1', 'payment_status' => 'FAILED', 'is_captured' => false]),
], $orderId);
assertSameValue(2, count($records), 'Valid captured and failed attempts should be retained.');
assertSameValue(true, CashfreePaymentRecords::hasVerifiedCapturedPayment($records, 149.50), 'Matching captured success should verify.');
assertSameValue(false, CashfreePaymentRecords::hasVerifiedCapturedPayment($records, 150.00), 'A different amount must not verify.');

$untrustedPayments = [
    array_merge($validPayment, ['cf_payment_id' => 'wrong_order', 'order_id' => 'another_order']),
    array_merge($validPayment, ['cf_payment_id' => 'wrong_currency', 'payment_currency' => 'USD']),
    array_merge($validPayment, ['cf_payment_id' => 'not_captured', 'is_captured' => false]),
    array_merge($validPayment, ['cf_payment_id' => '']),
    array_merge($validPayment, ['cf_payment_id' => 'too_large', 'payment_amount' => 100000000]),
    array_merge($validPayment, ['cf_payment_id' => 'unknown_status', 'payment_status' => 'UNKNOWN']),
];
$untrustedRecords = CashfreePaymentRecords::fromProvider($untrustedPayments, $orderId);
assertSameValue(1, count($untrustedRecords), 'Only the matching INR transaction with a valid ID should be retained.');
assertSameValue(false, CashfreePaymentRecords::hasVerifiedCapturedPayment($untrustedRecords, 149.50), 'Uncaptured payment must not verify.');

fwrite(STDOUT, "Cashfree payment record checks passed.\n");
