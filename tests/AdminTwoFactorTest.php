<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/admin-two-factor.php';

function assertAdminTwoFactorSame($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . ' Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . '.');
    }
}

$rfcSecret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
assertAdminTwoFactorSame('12345678901234567890', admin_two_factor_base32_decode($rfcSecret), 'Base32 should decode RFC TOTP test data.');
assertAdminTwoFactorSame($rfcSecret, admin_two_factor_base32_encode('12345678901234567890'), 'Base32 should encode RFC TOTP test data.');
$generatedSecret = admin_two_factor_generate_secret();
assertAdminTwoFactorSame(32, strlen($generatedSecret), 'Enrollment secrets should use 160 bits of entropy.');
assertAdminTwoFactorSame(20, strlen(admin_two_factor_base32_decode($generatedSecret)), 'Enrollment secrets should round-trip to 20 bytes.');
assertAdminTwoFactorSame('287082', admin_two_factor_totp_code($rfcSecret, 1), 'TOTP should match the RFC 6238 SHA-1 test vector.');
assertAdminTwoFactorSame(1, admin_two_factor_match_totp($rfcSecret, '287082', 59), 'A valid current time-step code should be accepted.');
assertAdminTwoFactorSame(null, admin_two_factor_match_totp($rfcSecret, '287082', 59, 1), 'A time-step code must not be reusable.');
assertAdminTwoFactorSame(null, admin_two_factor_match_totp($rfcSecret, '287082', 150), 'Codes outside the accepted time window should be rejected.');
assertAdminTwoFactorSame(null, admin_two_factor_match_totp($rfcSecret, '12345', 59), 'Codes with the wrong length must be rejected.');
assertAdminTwoFactorSame('ABCDEFGHIJKLMNOP', admin_two_factor_normalize_recovery_code('abcd-efgh-ijkl-mnop'), 'Recovery codes should normalize case and separators.');

$recovery = admin_two_factor_generate_recovery_codes(str_repeat('k', 32), 10);
assertAdminTwoFactorSame(10, count($recovery['codes']), 'Enrollment should generate ten recovery codes.');
assertAdminTwoFactorSame(10, count(array_unique($recovery['codes'])), 'Recovery codes should be unique.');
foreach ($recovery['codes'] as $index => $code) {
    assertAdminTwoFactorSame(64, strlen($recovery['hashes'][$index]), 'Only fixed-length hashes should be persisted.');
    assertAdminTwoFactorSame(
        $recovery['hashes'][$index],
        admin_two_factor_recovery_hash($code, str_repeat('k', 32)),
        'A recovery code should produce its stored keyed hash.'
    );
}

fwrite(STDOUT, "Admin two-factor TOTP and recovery-code checks passed.\n");
