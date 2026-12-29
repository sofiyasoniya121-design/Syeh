<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/admin-two-factor.php';

class AdminTwoFactorTestStatement extends PDOStatement
{
    public function __construct(private bool $hasValue = false) {}

    public function execute(?array $params = null): bool
    {
        return true;
    }

    public function fetchColumn(int $column = 0): mixed
    {
        return $this->hasValue ? 1 : false;
    }
}

class AdminTwoFactorTestPDO extends PDO
{
    public bool $enabled = false;

    public function __construct() {}

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        return new AdminTwoFactorTestStatement();
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        return new AdminTwoFactorTestStatement($this->enabled);
    }
}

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
assertAdminTwoFactorSame(
    'otpauth://totp/Alien%20Enterprise%3Auser%40example.com',
    substr(admin_two_factor_provisioning_uri($rfcSecret, 'user@example.com'), 0, strlen('otpauth://totp/Alien%20Enterprise%3Auser%40example.com')),
    'Authenticator provisioning URIs should encode the issuer and account label.'
);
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

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$twoFactorPdo = new AdminTwoFactorTestPDO();
$accounts = [
    ['id' => 101, 'auth_version' => 1, 'role' => 'customer'],
    ['id' => 102, 'auth_version' => 1, 'role' => 'seller'],
    ['id' => 103, 'auth_version' => 1, 'role' => 'admin'],
    ['id' => 104, 'auth_version' => 1, 'role' => 'super_admin'],
    ['id' => 105, 'auth_version' => 1, 'role' => 'manager'],
    ['id' => 106, 'auth_version' => 1, 'role' => 'salesman'],
    ['id' => 107, 'auth_version' => 1, 'role' => 'developer'],
    ['id' => 108, 'auth_version' => 1, 'role' => 'financer'],
];
foreach ($accounts as $account) {
    assertAdminTwoFactorSame(
        false,
        admin_two_factor_begin_login($twoFactorPdo, $account),
        'Two-factor sign-in must not be required until the account enables it.'
    );
}

$twoFactorPdo->enabled = true;
foreach ($accounts as $account) {
    assertAdminTwoFactorSame(
        true,
        admin_two_factor_begin_login($twoFactorPdo, $account),
        'Every portal role must be able to use optional two-factor sign-in.'
    );
    assertAdminTwoFactorSame(
        $account['role'],
        $_SESSION['admin_two_factor_pending']['role'] ?? null,
        'A pending two-factor sign-in must preserve its portal role.'
    );
    admin_two_factor_complete_login($account);
    assertAdminTwoFactorSame(
        true,
        admin_two_factor_session_verified($account),
        'Verified two-factor sessions must work for every portal role.'
    );
}

fwrite(STDOUT, "Two-factor TOTP, recovery-code, and optional portal checks passed.\n");
