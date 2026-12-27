<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/login-rate-limit.php';

function assertLoginRateLimitSame($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

$key = str_repeat('k', 32);
$first = login_rate_limit_bucket_keys('203.0.113.15', 'User@Example.com', $key);
$sameIdentity = login_rate_limit_bucket_keys('203.0.113.15', ' user@example.com ', $key);
$differentIdentity = login_rate_limit_bucket_keys('203.0.113.15', 'other@example.com', $key);
$differentIp = login_rate_limit_bucket_keys('203.0.113.16', 'User@Example.com', $key);

assertLoginRateLimitSame($first, $sameIdentity, 'Email matching should be case- and whitespace-insensitive.');
assertLoginRateLimitSame($first['ip'], $differentIdentity['ip'], 'IP buckets should cover attempts across identities.');
assertLoginRateLimitSame(false, hash_equals($first['identity_ip'], $differentIdentity['identity_ip']), 'Identity buckets should differ between accounts.');
assertLoginRateLimitSame(false, hash_equals($first['ip'], $differentIp['ip']), 'IP buckets should differ between client addresses.');
assertLoginRateLimitSame(false, str_contains(implode('', $first), '203.0.113.15'), 'Stored bucket keys must not expose the client IP.');

$phone = login_rate_limit_bucket_keys('2001:db8::1', '+91 (98765) 43210', $key);
$normalizedPhone = login_rate_limit_bucket_keys('2001:db8::1', '919876543210', $key);
$localPhone = login_rate_limit_bucket_keys('2001:db8::1', '9876543210', $key);
assertLoginRateLimitSame(
    '9876543210',
    normalize_indian_mobile_number('+91 (98765) 43210'),
    'Indian country-code input should normalize to the stored 10-digit mobile number.'
);
assertLoginRateLimitSame(null, normalize_indian_mobile_number('+1 98765 43210'), 'Only Indian country-code mobile numbers should normalize.');
assertLoginRateLimitSame(null, normalize_indian_mobile_number('call 9876543210'), 'Mobile input must not contain letters.');
assertLoginRateLimitSame($phone, $normalizedPhone, 'Country-code formatting should normalize to the Indian mobile number.');
assertLoginRateLimitSame($phone, $localPhone, 'Country-code and local mobile formats should share one identity/IP limit.');
assertLoginRateLimitSame(
    ['attempts' => 5, 'reset_window' => false, 'blocked' => true],
    login_rate_limit_next_attempt(4, 899, 5),
    'The fifth failed attempt should trigger the identity/IP lockout.'
);
assertLoginRateLimitSame(
    ['attempts' => 1, 'reset_window' => true, 'blocked' => false],
    login_rate_limit_next_attempt(5, 900, 5),
    'A new window should start with one attempt after the previous 15-minute window expires.'
);
$missingTable = new PDOException();
$missingTable->errorInfo = ['42S02', 1146, 'Table does not exist'];
assertLoginRateLimitSame(true, login_rate_limit_schema_missing($missingTable), 'The app should identify an unapplied rate-limit migration for a logged fallback.');

fwrite(STDOUT, "Login rate-limit checks passed.\n");
