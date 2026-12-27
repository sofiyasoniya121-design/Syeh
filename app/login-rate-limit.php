<?php
declare(strict_types=1);

function normalize_indian_mobile_number(string $input): ?string
{
    if ($input !== '' && preg_match('/^[+\d\s().-]+$/D', $input) !== 1) {
        return null;
    }

    $digits = preg_replace('/\D/', '', $input) ?? '';
    if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
        $digits = substr($digits, 2);
    }

    return preg_match('/^\d{10}$/D', $digits) === 1 ? $digits : null;
}

function login_rate_limit_normalize_identity(string $identity): string
{
    $identity = trim($identity);
    if (filter_var($identity, FILTER_VALIDATE_EMAIL) !== false) {
        return strtolower($identity);
    }
    if (preg_match('/^[+\d\s().-]+$/D', $identity) === 1) {
        return normalize_indian_mobile_number($identity) ?? (preg_replace('/\D/', '', $identity) ?? '');
    }
    return strtolower($identity);
}

function login_rate_limit_bucket_keys(string $ipAddress, string $identity, string $key): array
{
    if (strlen($key) !== 32 || filter_var($ipAddress, FILTER_VALIDATE_IP) === false) {
        throw new InvalidArgumentException('Login rate limiting requires a valid client IP and encryption key.');
    }

    $keys = [
        'ip' => hash_hmac('sha256', "login-ip\0" . $ipAddress, $key),
    ];
    $normalizedIdentity = login_rate_limit_normalize_identity($identity);
    if ($normalizedIdentity !== '') {
        $keys['identity_ip'] = hash_hmac(
            'sha256',
            "login-identity-ip\0" . $normalizedIdentity . "\0" . $ipAddress,
            $key
        );
    }
    return $keys;
}

function login_rate_limit_schema_missing(Throwable $error): bool
{
    return $error instanceof PDOException
        && ((string)$error->getCode() === '42S02' || (int)($error->errorInfo[1] ?? 0) === 1146);
}

function login_rate_limit_next_attempt(int $attempts, int $windowAge, int $limit): array
{
    if ($limit < 1) {
        throw new InvalidArgumentException('A positive login rate-limit threshold is required.');
    }

    $resetWindow = $windowAge >= 900;
    $nextAttempts = $resetWindow ? 1 : max(0, $attempts) + 1;
    return [
        'attempts' => $nextAttempts,
        'reset_window' => $resetWindow,
        'blocked' => $nextAttempts >= $limit,
    ];
}

function login_rate_limit_log_fallback_once(string $reason): void
{
    if (empty($_SESSION['_login_rate_limit_fallback_logged'])) {
        error_log('Login rate limiting is using session-only fallback: ' . $reason . '.');
        $_SESSION['_login_rate_limit_fallback_logged'] = true;
    }
}

function login_rate_limit_wait_seconds(PDO $pdo, string $ipAddress, string $identity, string $key): int
{
    $keys = login_rate_limit_bucket_keys($ipAddress, $identity, $key);
    $placeholders = implode(',', array_fill(0, count($keys), '?'));
    $stmt = $pdo->prepare(
        "SELECT COALESCE(MAX(TIMESTAMPDIFF(SECOND,NOW(),blocked_until)),0)
         FROM login_attempt_limits
         WHERE bucket_hash IN ($placeholders) AND blocked_until>NOW()"
    );
    $stmt->execute(array_values($keys));
    return max(0, (int)$stmt->fetchColumn());
}

function login_rate_limit_record_failure(PDO $pdo, string $ipAddress, string $identity, string $key): bool
{
    $keys = login_rate_limit_bucket_keys($ipAddress, $identity, $key);
    $limits = ['ip' => 30, 'identity_ip' => 5];
    $pdo->beginTransaction();
    try {
        $pdo->exec('DELETE FROM login_attempt_limits WHERE updated_at<DATE_SUB(NOW(), INTERVAL 1 DAY) LIMIT 500');
        $upsert = $pdo->prepare(
            "INSERT INTO login_attempt_limits (bucket_hash,bucket_type,window_started_at,attempts)
             VALUES (?,?,NOW(),0)
             ON DUPLICATE KEY UPDATE bucket_hash=VALUES(bucket_hash)"
        );
        $read = $pdo->prepare(
            'SELECT attempts,TIMESTAMPDIFF(SECOND,window_started_at,NOW()) AS window_age,
                    (blocked_until IS NOT NULL AND blocked_until>NOW()) AS is_blocked
             FROM login_attempt_limits WHERE bucket_hash=? FOR UPDATE'
        );
        $update = $pdo->prepare(
            'UPDATE login_attempt_limits
             SET window_started_at=CASE WHEN ?=1 THEN NOW() ELSE window_started_at END,
                 attempts=?,blocked_until=CASE WHEN ?=1 THEN DATE_ADD(NOW(), INTERVAL 15 MINUTE) ELSE NULL END
             WHERE bucket_hash=?'
        );
        $blocked = false;
        foreach ($keys as $bucketType => $bucketHash) {
            $upsert->execute([$bucketHash, $bucketType]);
            $read->execute([$bucketHash]);
            $row = $read->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                throw new RuntimeException('Unable to read the login rate-limit bucket.');
            }
            if ((int)$row['is_blocked'] === 1) {
                $blocked = true;
                continue;
            }

            $next = login_rate_limit_next_attempt(
                (int)$row['attempts'],
                (int)$row['window_age'],
                $limits[$bucketType]
            );
            $update->execute([(int)$next['reset_window'], $next['attempts'], (int)$next['blocked'], $bucketHash]);
            $blocked = $blocked || $next['blocked'];
        }
        $pdo->commit();
        return $blocked;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function login_rate_limit_clear_identity(PDO $pdo, string $ipAddress, string $identity, string $key): void
{
    $keys = login_rate_limit_bucket_keys($ipAddress, $identity, $key);
    if (!isset($keys['identity_ip'])) {
        return;
    }
    $stmt = $pdo->prepare('DELETE FROM login_attempt_limits WHERE bucket_hash=?');
    $stmt->execute([$keys['identity_ip']]);
}
