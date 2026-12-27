<?php
declare(strict_types=1);

function registration_captcha_issue(): string
{
    $left = random_int(2, 19);
    $right = random_int(2, 19);
    $answer = $left + $right;
    $nonce = bin2hex(random_bytes(16));
    $_SESSION['registration_captcha'] = [
        'answer_hash' => hash_hmac('sha256', (string)$answer, $nonce),
        'nonce' => $nonce,
        'issued_at' => time(),
        'prompt' => 'What is ' . $left . ' + ' . $right . '?',
    ];
    return (string)$_SESSION['registration_captcha']['prompt'];
}

function registration_captcha_verify(string $answer): bool
{
    $challenge = $_SESSION['registration_captcha'] ?? null;
    unset($_SESSION['registration_captcha']);
    $now = time();
    if (registration_captcha_locked()) {
        return false;
    }
    if (!is_array($challenge)
        || !is_string($challenge['answer_hash'] ?? null)
        || !is_string($challenge['nonce'] ?? null)
        || !is_int($challenge['issued_at'] ?? null)
        || $now - $challenge['issued_at'] > 600) {
        return false;
    }
    if (preg_match('/^\d{1,2}$/D', trim($answer)) !== 1) {
        registration_captcha_record_failure($now);
        return false;
    }

    $candidateHash = hash_hmac('sha256', trim($answer), $challenge['nonce']);
    if (!hash_equals($challenge['answer_hash'], $candidateHash)) {
        registration_captcha_record_failure($now);
        return false;
    }

    unset(
        $_SESSION['registration_captcha_failure_count'],
        $_SESSION['registration_captcha_failure_window_started_at']
    );
    return true;
}

function registration_captcha_locked(): bool
{
    $lockedUntil = (int)($_SESSION['registration_captcha_locked_until'] ?? 0);
    if ($lockedUntil > time()) {
        return true;
    }
    if ($lockedUntil > 0) {
        unset($_SESSION['registration_captcha_locked_until']);
    }
    return false;
}

function registration_captcha_record_failure(int $now): void
{
    $windowStartedAt = (int)($_SESSION['registration_captcha_failure_window_started_at'] ?? 0);
    if ($windowStartedAt <= 0 || $now - $windowStartedAt >= 900) {
        $_SESSION['registration_captcha_failure_window_started_at'] = $now;
        $_SESSION['registration_captcha_failure_count'] = 0;
    }

    $failures = (int)($_SESSION['registration_captcha_failure_count'] ?? 0) + 1;
    if ($failures >= 5) {
        $_SESSION['registration_captcha_locked_until'] = $now + 900;
        unset(
            $_SESSION['registration_captcha_failure_count'],
            $_SESSION['registration_captcha_failure_window_started_at']
        );
        return;
    }
    $_SESSION['registration_captcha_failure_count'] = $failures;
}
