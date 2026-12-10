<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

function assertSameValue($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

assertSameValue('email', registration_otp_channel('email', true, false), 'Email mode should verify signups by email.');
assertSameValue('email', registration_otp_channel('sms', true, false), 'Email should remain the fallback until SMS is ready.');
assertSameValue('sms', registration_otp_channel('sms', true, true), 'Ready SMS mode should require mobile verification.');
assertSameValue('sms', registration_otp_channel('both', true, true), 'Ready SMS should be mandatory for new signups in both mode.');
assertSameValue(null, registration_otp_channel('email', false, false), 'Signup must be unavailable when no OTP channel is ready.');

fwrite(STDOUT, "Signup OTP channel checks passed.\n");
