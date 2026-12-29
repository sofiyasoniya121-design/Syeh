<?php
declare(strict_types=1);

function admin_two_factor_storage_ready(PDO $pdo): bool
{
    static $ready = null;
    if ($ready !== null) {
        return $ready;
    }

    try {
        $pdo->query('SELECT user_id FROM admin_two_factor LIMIT 0');
        $ready = true;
        unset($_SESSION['_admin_two_factor_schema_missing_logged']);
    } catch (PDOException $e) {
        $sqlState = (string)($e->errorInfo[0] ?? $e->getCode());
        $driverCode = (int)($e->errorInfo[1] ?? 0);
        if ($sqlState !== '42S02' && $driverCode !== 1146) {
            throw $e;
        }
        $ready = false;
        if (empty($_SESSION['_admin_two_factor_schema_missing_logged'])) {
            error_log('Two-factor authentication is unavailable; apply migration 018-admin-two-factor.sql.');
            $_SESSION['_admin_two_factor_schema_missing_logged'] = true;
        }
    }

    return $ready;
}

function admin_two_factor_is_enabled(PDO $pdo, int $userId): bool
{
    if ($userId < 1 || !admin_two_factor_storage_ready($pdo)) {
        return false;
    }

    $stmt = $pdo->prepare('SELECT 1 FROM admin_two_factor WHERE user_id=? LIMIT 1');
    $stmt->execute([$userId]);
    return (bool)$stmt->fetchColumn();
}

function admin_two_factor_begin_pending(array $user, bool $continueToSeller = false): void
{
    session_regenerate_id(true);
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['admin_two_factor_pending'] = [
        'user_id' => (int)$user['id'],
        'role' => strtolower(trim((string)($user['role'] ?? ''))),
        'auth_version' => (int)$user['auth_version'],
        'started_at' => time(),
        'continue_to_seller' => $continueToSeller,
    ];
    unset(
        $_SESSION['user_id'],
        $_SESSION['auth_version'],
        $_SESSION['auth_last_activity'],
        $_SESSION['admin_two_factor_verified_user_id'],
        $_SESSION['admin_two_factor_verified_auth_version'],
        $_SESSION['admin_two_factor_setup_secret'],
        $_SESSION['admin_two_factor_setup_created_at'],
        $_SESSION['admin_two_factor_setup_attempts'],
        $_SESSION['admin_two_factor_setup_locked_until'],
        $_SESSION['otp_challenge_id'],
        $_SESSION['otp_challenge_pending'],
        $_SESSION['otp_login_role'],
        $_SESSION['otp_signup_next']
    );
}

function admin_two_factor_begin_login(PDO $pdo, array $user, bool $continueToSeller = false): bool
{
    if (!admin_two_factor_is_enabled($pdo, (int)($user['id'] ?? 0))) {
        return false;
    }

    admin_two_factor_begin_pending($user, $continueToSeller);
    return true;
}

function admin_two_factor_session_verified(array $user): bool
{
    $userId = (int)($user['id'] ?? 0);
    $authVersion = (int)($user['auth_version'] ?? 0);
    $verified = $userId > 0
        && (int)($_SESSION['admin_two_factor_verified_user_id'] ?? 0) === $userId
        && (int)($_SESSION['admin_two_factor_verified_auth_version'] ?? -1) === $authVersion;
    if (!$verified) {
        unset(
            $_SESSION['admin_two_factor_verified_user_id'],
            $_SESSION['admin_two_factor_verified_auth_version']
        );
    }
    return $verified;
}

function admin_two_factor_complete_login(array $user): void
{
    $role = strtolower(trim((string)($user['role'] ?? '')));
    if ((int)($user['id'] ?? 0) < 1
        || !in_array($role, array_merge(['customer', 'seller'], admin_panel_roles()), true)) {
        throw new InvalidArgumentException('A valid portal account is required to complete two-factor sign-in.');
    }

    session_regenerate_id(true);
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['auth_version'] = (int)$user['auth_version'];
    $_SESSION['auth_last_activity'] = time();
    $_SESSION['login_attempts'] = ['count' => 0, 'until' => 0];
    $_SESSION['admin_two_factor_verified_user_id'] = (int)$user['id'];
    $_SESSION['admin_two_factor_verified_auth_version'] = (int)$user['auth_version'];
    unset(
        $_SESSION['admin_two_factor_pending'],
        $_SESSION['admin_two_factor_setup_secret'],
        $_SESSION['admin_two_factor_setup_created_at'],
        $_SESSION['admin_two_factor_setup_attempts'],
        $_SESSION['admin_two_factor_setup_locked_until']
    );
}

function admin_two_factor_login_destination(array $user, array $pending = []): string
{
    $role = strtolower(trim((string)($user['role'] ?? '')));
    if ($role === 'customer' && !empty($pending['continue_to_seller'])) {
        return app_url('vendor-register');
    }

    return match ($role) {
        'seller' => app_url('seller-dashboard'),
        'admin', 'super_admin', 'manager', 'salesman', 'developer', 'financer' => app_url('admin-dashboard'),
        default => app_url('account'),
    };
}

function admin_two_factor_base32_encode(string $value): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $buffer = 0;
    $bits = 0;
    $encoded = '';
    for ($index = 0, $length = strlen($value); $index < $length; $index++) {
        $buffer = ($buffer << 8) | ord($value[$index]);
        $bits += 8;
        while ($bits >= 5) {
            $bits -= 5;
            $encoded .= $alphabet[($buffer >> $bits) & 31];
            $buffer &= (1 << $bits) - 1;
        }
    }
    if ($bits > 0) {
        $encoded .= $alphabet[($buffer << (5 - $bits)) & 31];
    }
    return $encoded;
}

function admin_two_factor_base32_decode(string $encoded): string
{
    $normalized = strtoupper((string)preg_replace('/[\s=-]/', '', $encoded));
    if ($normalized === '' || preg_match('/^[A-Z2-7]+$/D', $normalized) !== 1) {
        throw new InvalidArgumentException('The authenticator secret is invalid.');
    }

    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $buffer = 0;
    $bits = 0;
    $decoded = '';
    for ($index = 0, $length = strlen($normalized); $index < $length; $index++) {
        $buffer = ($buffer << 5) | strpos($alphabet, $normalized[$index]);
        $bits += 5;
        if ($bits >= 8) {
            $bits -= 8;
            $decoded .= chr(($buffer >> $bits) & 255);
            $buffer &= (1 << $bits) - 1;
        }
    }
    return $decoded;
}

function admin_two_factor_generate_secret(): string
{
    return admin_two_factor_base32_encode(random_bytes(20));
}

function admin_two_factor_provisioning_uri(string $secret, string $accountLabel): string
{
    admin_two_factor_base32_decode($secret);
    $issuer = 'Alien Enterprise';
    $label = trim($accountLabel) !== '' ? trim($accountLabel) : 'Account';
    return 'otpauth://totp/' . rawurlencode($issuer . ':' . $label) . '?' . http_build_query([
        'secret' => $secret,
        'issuer' => $issuer,
        'algorithm' => 'SHA1',
        'digits' => 6,
        'period' => 30,
    ], '', '&', PHP_QUERY_RFC3986);
}

function admin_two_factor_totp_code(string $secret, int $counter): string
{
    if ($counter < 0) {
        throw new InvalidArgumentException('The authenticator time step is invalid.');
    }
    $key = admin_two_factor_base32_decode($secret);
    $message = pack('N2', ($counter >> 32) & 0xffffffff, $counter & 0xffffffff);
    $digest = hash_hmac('sha1', $message, $key, true);
    $offset = ord($digest[19]) & 0x0f;
    $binary = ((ord($digest[$offset]) & 0x7f) << 24)
        | ((ord($digest[$offset + 1]) & 0xff) << 16)
        | ((ord($digest[$offset + 2]) & 0xff) << 8)
        | (ord($digest[$offset + 3]) & 0xff);
    return str_pad((string)($binary % 1000000), 6, '0', STR_PAD_LEFT);
}

function admin_two_factor_match_totp(
    string $secret,
    string $code,
    ?int $now = null,
    ?int $lastUsedStep = null
): ?int {
    if (preg_match('/^\d{6}$/D', $code) !== 1) {
        return null;
    }
    $currentStep = intdiv($now ?? time(), 30);
    foreach ([$currentStep - 1, $currentStep, $currentStep + 1] as $step) {
        if ($step < 0 || ($lastUsedStep !== null && $step <= $lastUsedStep)) {
            continue;
        }
        if (hash_equals(admin_two_factor_totp_code($secret, $step), $code)) {
            return $step;
        }
    }
    return null;
}

function admin_two_factor_normalize_recovery_code(string $code): ?string
{
    $normalized = strtoupper((string)preg_replace('/[\s-]/', '', $code));
    return preg_match('/^[A-Z2-7]{16}$/D', $normalized) === 1 ? $normalized : null;
}

function admin_two_factor_recovery_hash(string $code, string $key): string
{
    $normalized = admin_two_factor_normalize_recovery_code($code);
    if ($normalized === null) {
        throw new InvalidArgumentException('The recovery code is invalid.');
    }
    return hash_hmac('sha256', $normalized, $key);
}

function admin_two_factor_generate_recovery_codes(string $key, int $count = 10): array
{
    if ($count < 1 || $count > 20) {
        throw new InvalidArgumentException('Choose between 1 and 20 recovery codes.');
    }
    $codes = [];
    $hashes = [];
    for ($index = 0; $index < $count; $index++) {
        $normalized = admin_two_factor_base32_encode(random_bytes(10));
        $code = implode('-', str_split($normalized, 4));
        $codes[] = $code;
        $hashes[] = admin_two_factor_recovery_hash($code, $key);
    }
    return ['codes' => $codes, 'hashes' => $hashes];
}

function admin_two_factor_verify_challenge(PDO $pdo, int $userId, string $input): array
{
    $pdo->beginTransaction();
    try {
        $query = $pdo->prepare(
            'SELECT secret_encrypted,recovery_hashes_json,last_used_step,failed_attempts,
                    (locked_until IS NOT NULL AND locked_until>NOW()) AS is_locked
             FROM admin_two_factor WHERE user_id=? FOR UPDATE'
        );
        $query->execute([$userId]);
        $record = $query->fetch(PDO::FETCH_ASSOC);
        if (!$record) {
            $pdo->commit();
            return ['verified' => false, 'reason' => 'not_configured'];
        }
        if ((int)$record['is_locked'] === 1) {
            $pdo->commit();
            return ['verified' => false, 'reason' => 'locked'];
        }

        $privateData = decrypt_private_data((string)$record['secret_encrypted']);
        $secret = (string)($privateData['totp_secret'] ?? '');
        $lastUsedStep = $record['last_used_step'] === null ? null : (int)$record['last_used_step'];
        $matchedStep = admin_two_factor_match_totp($secret, trim($input), null, $lastUsedStep);
        $recoveryHashes = json_decode((string)$record['recovery_hashes_json'], true, 64, JSON_THROW_ON_ERROR);
        if (!is_array($recoveryHashes)) {
            throw new UnexpectedValueException('Stored recovery codes are invalid.');
        }

        $method = 'totp';
        if ($matchedStep !== null) {
            $consume = $pdo->prepare(
                'UPDATE admin_two_factor SET last_used_step=?,failed_attempts=0,locked_until=NULL WHERE user_id=?'
            );
            $consume->execute([$matchedStep, $userId]);
        } else {
            $normalizedRecovery = admin_two_factor_normalize_recovery_code($input);
            $matchedIndex = null;
            if ($normalizedRecovery !== null) {
                $candidateHash = admin_two_factor_recovery_hash($normalizedRecovery, app_encryption_key());
                foreach ($recoveryHashes as $index => $storedHash) {
                    if (is_string($storedHash) && hash_equals($storedHash, $candidateHash)) {
                        $matchedIndex = $index;
                    }
                }
            }
            if ($matchedIndex !== null) {
                array_splice($recoveryHashes, (int)$matchedIndex, 1);
                $consume = $pdo->prepare(
                    'UPDATE admin_two_factor SET recovery_hashes_json=?,failed_attempts=0,locked_until=NULL WHERE user_id=?'
                );
                $consume->execute([
                    json_encode(array_values($recoveryHashes), JSON_THROW_ON_ERROR),
                    $userId,
                ]);
                $method = 'recovery';
            } else {
                $attempts = (int)$record['failed_attempts'] + 1;
                if ($attempts >= 5) {
                    $fail = $pdo->prepare(
                        'UPDATE admin_two_factor SET failed_attempts=0,locked_until=DATE_ADD(NOW(),INTERVAL 15 MINUTE) WHERE user_id=?'
                    );
                    $fail->execute([$userId]);
                } else {
                    $fail = $pdo->prepare('UPDATE admin_two_factor SET failed_attempts=? WHERE user_id=?');
                    $fail->execute([$attempts, $userId]);
                }
                $pdo->commit();
                return ['verified' => false, 'reason' => $attempts >= 5 ? 'locked' : 'invalid'];
            }
        }

        $pdo->commit();
        return ['verified' => true, 'method' => $method];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
