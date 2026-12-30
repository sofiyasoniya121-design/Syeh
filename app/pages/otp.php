<?php
require_once __DIR__ . '/../login-rate-limit.php';
$roleRoutes = [
    'customer' => ['customer'],
    'seller' => ['seller'],
    'admin' => admin_panel_roles(),
];
$roleScope = strtolower(trim((string)($_POST['role'] ?? $_GET['role'] ?? 'customer')));
if (($_POST['verify_otp'] ?? '') === '1') {
    $roleScope = (string)($_SESSION['otp_login_role'] ?? '');
}
if (!isset($roleRoutes[$roleScope])) {
    header('Location: ' . app_url('login'));
    exit;
}

$error = '';
$notice = (string)($_SESSION['otp_registration_notice'] ?? '');
unset($_SESSION['otp_registration_notice']);
$otpSettingsError = '';
$deliveryMode = 'email';
$emailDeliveryReady = false;
$smsDeliveryReady = false;
try {
    app_encryption_key();
    $otpSigningReady = true;
} catch (RuntimeException) {
    $otpSigningReady = false;
}
try {
    $otpSettings = otp_provider_settings($pdo);
    $deliveryMode = in_array($otpSettings['mode'] ?? '', ['email', 'sms', 'both'], true) ? (string)$otpSettings['mode'] : 'email';
    $emailDeliveryReady = email_delivery_configured();
    $smsDeliveryReady = sms_delivery_configured();
} catch (Throwable $e) {
    error_log('OTP provider settings are unavailable: ' . $e->getMessage());
    $otpSettingsError = 'OTP provider settings are unavailable. Contact an administrator.';
}
$modeReady = match ($deliveryMode) {
    'email' => $emailDeliveryReady,
    'sms' => $smsDeliveryReady,
    'both' => $emailDeliveryReady && $smsDeliveryReady,
    default => false,
};
$modeReady = $modeReady && $otpSigningReady;
$requestOtpAvailable = $modeReady || (($emailDeliveryReady || $smsDeliveryReady) && $otpSigningReady);
$requestAttempts = $_SESSION['otp_request_attempts'] ?? ['count' => 0, 'started_at' => time()];
if (!is_array($requestAttempts) || !isset($requestAttempts['count'], $requestAttempts['started_at']) || time() - (int)$requestAttempts['started_at'] >= 900) {
    $requestAttempts = ['count' => 0, 'started_at' => time()];
}

if (($_POST['request_otp'] ?? '') === '1') {
    require_csrf();
    if ((int)$requestAttempts['count'] >= 5) {
        $error = 'Too many code requests. Please wait 15 minutes before trying again.';
    } else {
        $requestAttempts['count'] = (int)$requestAttempts['count'] + 1;
        $_SESSION['otp_request_attempts'] = $requestAttempts;
        $identity = trim((string)($_POST['identity'] ?? ''));
        if (!in_array($deliveryMode, ['email', 'sms', 'both'], true)) {
            $error = 'The configured OTP delivery method is invalid.';
        } else {
            try {
                $normalizedMobile = normalize_indian_mobile_number($identity);
                $allowedRoles = $roleRoutes[$roleScope];
                $rolePlaceholders = implode(',', array_fill(0, count($allowedRoles), '?'));
                if (filter_var($identity, FILTER_VALIDATE_EMAIL)) {
                    $userQuery = $pdo->prepare("SELECT id,role,status,email,mobile,signup_verified,signup_verification_channel FROM users WHERE email=? AND role IN ({$rolePlaceholders})");
                    $userQuery->execute(array_merge([strtolower($identity)], $allowedRoles));
                } elseif ($normalizedMobile !== null) {
                    $userQuery = $pdo->prepare("SELECT id,role,status,email,mobile,signup_verified,signup_verification_channel FROM users WHERE mobile=? AND role IN ({$rolePlaceholders})");
                    $userQuery->execute(array_merge([$normalizedMobile], $allowedRoles));
                } else {
                    $userQuery = null;
                    $error = 'Enter a valid email address or Indian mobile number (10 digits; optional +91).';
                }
                if ($userQuery instanceof PDOStatement) {
                    $candidate = $userQuery->fetch(PDO::FETCH_ASSOC);
                    $userId = $candidate
                        && $candidate['status'] === 'active'
                        && in_array((string)$candidate['role'], $roleRoutes[$roleScope], true)
                            ? (int)$candidate['id']
                            : null;
                    $channel = $deliveryMode;
                    $destinations = [];
                    if ($userId !== null) {
                        $email = strtolower(trim((string)($candidate['email'] ?? '')));
                        $mobile = preg_replace('/\D/', '', (string)($candidate['mobile'] ?? ''));
                        if ((int)$candidate['signup_verified'] === 0) {
                            $channel = in_array($candidate['signup_verification_channel'], ['email', 'sms'], true)
                                ? (string)$candidate['signup_verification_channel']
                                : 'email';
                            $channelReady = $channel === 'sms' ? $smsDeliveryReady : $emailDeliveryReady;
                            if ($channelReady) {
                                if ($channel === 'email' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                                    $destinations = ['email' => $email];
                                } elseif ($channel === 'sms' && preg_match('/^\d{10}$/D', $mobile) === 1) {
                                    $destinations = ['sms' => $mobile];
                                }
                            }
                        } elseif ($modeReady) {
                            if ($channel === 'email' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                                $destinations = ['email' => $email];
                            } elseif ($channel === 'sms' && preg_match('/^\d{10}$/D', $mobile) === 1) {
                                $destinations = ['sms' => $mobile];
                            } elseif ($channel === 'both' && filter_var($email, FILTER_VALIDATE_EMAIL) && preg_match('/^\d{10}$/D', $mobile) === 1) {
                                $destinations = ['email' => $email, 'sms' => $mobile];
                            }
                        }
                    }
                    $_SESSION['otp_challenge_id'] = 0;
                    $_SESSION['otp_challenge_pending'] = true;
                    $_SESSION['otp_login_role'] = $roleScope;
                    if ($userId !== null && $destinations) {
                        $challenge = create_user_otp_challenge($pdo, $userId, $channel, $destinations);
                        $_SESSION['otp_challenge_id'] = (int)($challenge['challenge_id'] ?? 0);
                    } elseif ($userId !== null && !$modeReady && (int)$candidate['signup_verified'] !== 0) {
                        $error = 'That OTP delivery method is not configured yet. Please contact support.';
                    } elseif ($userId !== null && !$destinations && (int)$candidate['signup_verified'] === 0) {
                        $error = 'The required signup verification channel is unavailable. Please contact support.';
                    }
                    if ($error === '') {
                        $notice = 'If the account matches this sign-in page, a one-time code has been sent. It expires in 5 minutes. If no code arrives, use password login or contact support.';
                    }
                }
            } catch (Throwable $e) {
                if ($pdo && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('OTP request failed: ' . $e->getMessage());
                $error = 'OTP login is temporarily unavailable. Please try again later.';
            }
        }
    }
}

if (($_POST['verify_otp'] ?? '') === '1') {
    require_csrf();
    $code = trim((string)($_POST['code'] ?? ''));
    $challengeId = (int)($_SESSION['otp_challenge_id'] ?? 0);
    if ($challengeId < 1 || !preg_match('/^\d{6}$/', $code)) {
        $error = 'Enter the 6-digit code from your email or SMS.';
    } else {
        try {
            $pdo->beginTransaction();
            $challengeQuery = $pdo->prepare('SELECT id,user_id,channel,code_hash,attempts FROM login_otp_challenges WHERE id=? AND expires_at>NOW() AND consumed_at IS NULL AND attempts<5 FOR UPDATE');
            $challengeQuery->execute([$challengeId]);
            $challenge = $challengeQuery->fetch(PDO::FETCH_ASSOC);
            if (!$challenge || !$challenge['user_id']) {
                $pdo->rollBack();
                $error = 'This code is invalid or expired. Request a new one.';
            } else {
                $userQuery = $pdo->prepare('SELECT id,role,status,auth_version FROM users WHERE id=? FOR UPDATE');
                $userQuery->execute([(int)$challenge['user_id']]);
                $userRow = $userQuery->fetch(PDO::FETCH_ASSOC);
                $matchesRole = $userRow && $userRow['status'] === 'active'
                    && in_array((string)$userRow['role'], $roleRoutes[$roleScope], true);
                $matchesCode = hash_equals((string)$challenge['code_hash'], otp_code_hash($code));
                if (!$matchesRole || !$matchesCode) {
                    $incrementAttempts = $pdo->prepare('UPDATE login_otp_challenges SET attempts=attempts+1 WHERE id=?');
                    $incrementAttempts->execute([$challengeId]);
                    if ((int)$challenge['attempts'] + 1 >= 5) {
                        $expireChallenge = $pdo->prepare('UPDATE login_otp_challenges SET expires_at=NOW() WHERE id=?');
                        $expireChallenge->execute([$challengeId]);
                    }
                    $pdo->commit();
                    $error = 'This code is invalid or expired. Request a new one.';
                } else {
                    $signupNext = (string)($_SESSION['otp_signup_next'] ?? '');
                    $consumeChallenge = $pdo->prepare('UPDATE login_otp_challenges SET consumed_at=NOW() WHERE id=? AND consumed_at IS NULL');
                    $consumeChallenge->execute([$challengeId]);
                    if ($challenge['channel'] === 'both') {
                        $verifyContact = $pdo->prepare('UPDATE users SET email_verified=1,mobile_verified=1,signup_verified=1 WHERE id=?');
                    } else {
                        $verificationColumn = $challenge['channel'] === 'email' ? 'email_verified' : 'mobile_verified';
                        $verifyContact = $pdo->prepare("UPDATE users SET {$verificationColumn}=1,signup_verified=1 WHERE id=?");
                    }
                    $verifyContact->execute([(int)$userRow['id']]);
                    $pdo->commit();

                    if (admin_two_factor_begin_login(
                        $pdo,
                        $userRow,
                        $userRow['role'] === 'customer' && $signupNext === 'seller'
                    )) {
                        header('Location: ' . app_url('', [
                            'page' => 'admin-two-factor',
                            'role' => (string)$userRow['role'],
                        ]));
                        exit;
                    }

                    session_regenerate_id(true);
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    $_SESSION['user_id'] = (int)$userRow['id'];
                    $_SESSION['auth_version'] = (int)$userRow['auth_version'];
                    $_SESSION['auth_last_activity'] = time();
                    unset($_SESSION['otp_challenge_id'], $_SESSION['otp_challenge_pending'], $_SESSION['otp_login_role'], $_SESSION['otp_signup_next']);
                    $destination = match ((string)$userRow['role']) {
                        'seller' => app_url('seller-dashboard'),
                        'admin', 'super_admin', 'manager', 'salesman', 'developer', 'financer' => app_url('admin-dashboard'),
                        default => app_url('account'),
                    };
                    if ($signupNext === 'seller' && $userRow['role'] === 'customer') {
                        $destination = app_url('vendor-register');
                    }
                    header('Location: ' . $destination);
                    exit;
                }
            }
        } catch (Throwable $e) {
            if ($pdo && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('OTP verification failed: ' . $e->getMessage());
            $error = 'OTP verification is temporarily unavailable. Please try again.';
        }
    }
}

$backToLogin = match ($roleScope) {
    'seller' => app_url('seller-login'),
    'admin' => app_url('admin-login'),
    default => app_url('login'),
};
?>
<section class="auth-section">
    <div class="auth-card">
        <p class="section-label"><?= esc(app_translate('Secure sign-in')) ?></p><h1><?= esc(app_translate('Login with OTP')) ?></h1>
        <p><?= esc(app_translate('One-time codes are delivered using the method selected by the administrator. No password is required for this sign-in.')) ?></p>
        <p class="auth-note"><?= esc(app_translate('Two-factor sign-in is optional. If enabled in Account → Security, an authenticator code will be requested after the one-time code.')) ?></p>
        <?php if (!$otpSigningReady): ?><p class="form-error" role="alert"><?= esc(app_translate('OTP signing is not configured. Contact support.')) ?></p><?php endif; ?>
        <?php if ($otpSettingsError): ?><p class="form-error" role="alert"><?= esc(app_translate($otpSettingsError)) ?></p><?php endif; ?>
        <?php if ($deliveryMode === 'both'): ?><p class="auth-note"><?= esc(app_translate('The same code is sent to the email address and mobile number registered on your account.')) ?></p><?php elseif ($deliveryMode === 'sms' && !$smsDeliveryReady): ?><p class="auth-note"><?= esc(app_translate('SMS OTP is unavailable until Textlocal API, sender, DLT template, and encryption settings are configured.')) ?></p><?php elseif ($deliveryMode === 'email' && !$emailDeliveryReady): ?><p class="auth-note"><?= esc(app_translate('Email OTP is unavailable until the secure SMTP mailbox, sender, and encryption settings are complete.')) ?></p><?php endif; ?>
        <?php if ($error): ?><p class="form-error" role="alert"><?= esc(app_translate($error)) ?></p><?php endif; ?>
        <?php if ($notice): ?><p class="form-success" role="status"><?= esc(app_translate($notice)) ?></p><?php endif; ?>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="request_otp" value="1">
            <input type="hidden" name="role" value="<?= esc($roleScope) ?>">
            <label><span><?= esc(app_translate('Email or mobile number')) ?></span><input name="identity" maxlength="190" autocomplete="username" required></label>
            <p class="auth-note"><?= esc(app_translate('Delivery:')) ?> <?= esc(app_translate(match ($deliveryMode) { 'email' => 'Email', 'sms' => 'Mobile / SMS', 'both' => 'Email and Mobile', default => 'Unavailable' })) ?></p>
            <button class="button primary full" type="submit" <?= $requestOtpAvailable ? '' : 'disabled' ?>><?= esc(app_translate('Send one-time code')) ?></button>
        </form>
        <?php if (!empty($_SESSION['otp_challenge_pending'])): ?>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="verify_otp" value="1">
            <label><span><?= esc(app_translate('6-digit code')) ?></span><input name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required></label>
            <button class="button primary full" type="submit"><?= esc(app_translate('Verify and login')) ?></button>
        </form>
        <?php endif; ?>
        <p class="auth-switch"><a href="<?= esc($backToLogin) ?>"><?= esc(app_translate('Back to password login')) ?></a></p>
    </div>
</section>
