<?php
$resetNotice = '';
$resetError = '';
$configuredSiteUrl = rtrim(env_value('APP_URL'), '/');
$mailConfigured = email_delivery_configured()
    && filter_var($configuredSiteUrl, FILTER_VALIDATE_URL) !== false
    && (parse_url($configuredSiteUrl, PHP_URL_SCHEME) === 'https');
$resetError = $mailConfigured ? '' : 'Password reset is unavailable because email delivery is not configured. Please contact support.';
$now = time();
$resetAttempts = $_SESSION['password_reset_attempts'] ?? ['count' => 0, 'started_at' => $now];
if (!is_array($resetAttempts) || !isset($resetAttempts['count'], $resetAttempts['started_at']) || $now - (int)$resetAttempts['started_at'] >= 900) {
    $resetAttempts = ['count' => 0, 'started_at' => $now];
}

if (($_POST['request_reset'] ?? '') === '1') {
    require_csrf();
    if (!$mailConfigured) {
        $resetError = 'Password reset is unavailable because email delivery is not configured. Please contact support.';
    } elseif ((int)$resetAttempts['count'] >= 5) {
        $resetError = 'Too many requests. Please wait 15 minutes before trying again.';
    } else {
        $resetAttempts['count'] = (int)$resetAttempts['count'] + 1;
        $_SESSION['password_reset_attempts'] = $resetAttempts;
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        if ($email === '' || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $resetError = 'Enter a valid email address.';
        } else {
            try {
                $pdo->beginTransaction();
                $allowedRoles = auth_portal_roles((string)($activePortal ?? 'customer'));
                $rolePlaceholders = implode(',', array_fill(0, count($allowedRoles), '?'));
                $userQuery = $pdo->prepare("SELECT id FROM users WHERE email=? AND status='active' AND role IN ({$rolePlaceholders}) LIMIT 1 FOR UPDATE");
                $userQuery->execute(array_merge([$email], $allowedRoles));
                $userId = $userQuery->fetchColumn();
                if ($userId) {
                    $deleteOldTokens = $pdo->prepare('DELETE FROM password_resets WHERE user_id=? AND created_at<DATE_SUB(NOW(), INTERVAL 1 DAY)');
                    $deleteOldTokens->execute([(int)$userId]);
                    $recentRequests = $pdo->prepare('SELECT COUNT(*) FROM password_resets WHERE user_id=? AND created_at>=DATE_SUB(NOW(), INTERVAL 15 MINUTE)');
                    $recentRequests->execute([(int)$userId]);
                    if ((int)$recentRequests->fetchColumn() >= 3) {
                        $pdo->rollBack();
                        $resetNotice = 'If an active account uses that email, a reset link will be sent. If no email arrives, contact support.';
                    } else {
                        $expireOldTokens = $pdo->prepare('UPDATE password_resets SET expires_at=NOW() WHERE user_id=? AND expires_at>NOW()');
                        $expireOldTokens->execute([(int)$userId]);
                        $token = bin2hex(random_bytes(32));
                        $tokenHash = hash('sha256', $token);
                        $insertToken = $pdo->prepare('INSERT INTO password_resets (user_id,email,token,expires_at) VALUES (?,?,?,DATE_ADD(NOW(), INTERVAL 1 HOUR))');
                        $insertToken->execute([(int)$userId, $email, $tokenHash]);
                        $pdo->commit();

                        $resetUrl = $configuredSiteUrl . app_url('reset-password', ['token' => $token]);
                        $subject = 'Reset your Alien Enterprise password';
                        $message = "We received a request to reset the password for your Alien Enterprise account.\n\n"
                            . "Use this one-time link within one hour:\n{$resetUrl}\n\n"
                            . "If you did not request this, you can ignore this email.";
                        if (!send_email_message($email, $subject, $message)) {
                            $expireFailedToken = $pdo->prepare('UPDATE password_resets SET expires_at=NOW() WHERE user_id=? AND token=?');
                            $expireFailedToken->execute([(int)$userId, $tokenHash]);
                            error_log('Password reset email delivery failed for user id ' . (int)$userId);
                        }
                    }
                } else {
                    $pdo->rollBack();
                }
                if ($resetNotice === '') {
                    $resetNotice = 'If an active account uses that email, a reset link will be sent. If no email arrives, contact support.';
                }
            } catch (Throwable $e) {
                if ($pdo && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Password reset request failed: ' . $e->getMessage());
                $resetError = 'Password reset is temporarily unavailable. Please try again later.';
            }
        }
    }
}
$resetContentHtml = site_content_blocks_html(site_content_public_blocks($pdo, 'forgot-password') ?? []);
?>
<section class="auth-section">
    <div class="auth-card">
        <p class="section-label">Account recovery</p><h1>Forgot password?</h1>
        <?php if ($resetContentHtml !== ''): ?><div class="auth-content-blocks"><?= $resetContentHtml ?></div><?php endif; ?>
        <p>Enter the email address linked to your <?= esc(match ((string)($activePortal ?? 'customer')) {
            'seller' => 'seller',
            'admin' => 'admin',
            default => 'customer',
        }) ?> account.</p>
        <?php if ($resetError): ?><p class="form-error" role="alert"><?= esc($resetError) ?></p><?php endif; ?>
        <?php if ($resetNotice): ?><p class="form-success" role="status"><?= esc($resetNotice) ?></p><?php endif; ?>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="request_reset" value="1">
            <label><span>Email address</span><input name="email" type="email" maxlength="190" autocomplete="email" required></label>
            <button class="button primary full" type="submit" <?= $mailConfigured ? '' : 'disabled' ?>>Send reset link</button>
        </form>
        <p class="auth-switch"><a href="<?= esc(match ((string)($activePortal ?? 'customer')) {
            'seller' => app_url('seller-login'),
            'admin' => app_url('admin-login'),
            default => app_url('login'),
        }) ?>">Back to login</a></p>
    </div>
</section>
