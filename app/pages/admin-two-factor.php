<?php
$error = '';
$notice = '';
$pendingUser = null;
$twoFactorRecord = null;
$setupSecret = '';
$recoveryCodes = [];
$enrolled = false;
$lockedUntil = 0;
$storageReady = $pdo instanceof PDO && admin_two_factor_storage_ready($pdo);

if (!$storageReady) {
    $error = 'Admin two-factor storage is unavailable. Apply migration 018 and verify APP_ENCRYPTION_KEY before signing in.';
} else {
    $pending = $_SESSION['admin_two_factor_pending'] ?? null;
    if (!is_array($pending) && $user && admin_two_factor_session_verified($user)) {
        header('Location: ' . app_url('admin-dashboard'));
        exit;
    }
    if (!is_array($pending) && $user && in_array(strtolower((string)($user['role'] ?? '')), admin_panel_roles(), true)) {
        admin_two_factor_begin_pending($user);
        $pending = $_SESSION['admin_two_factor_pending'];
    }
    if (!is_array($pending)
        || (int)($pending['user_id'] ?? 0) < 1
        || (int)($pending['auth_version'] ?? -1) < 0) {
        header('Location: ' . app_url('admin-login'));
        exit;
    }
    if (time() - (int)($pending['started_at'] ?? 0) > 600) {
        unset($_SESSION['admin_two_factor_pending'], $_SESSION['admin_two_factor_setup_secret']);
        $_SESSION['access_denied'] = 'Admin two-factor sign-in expired. Please sign in again.';
        header('Location: ' . app_url('admin-login'));
        exit;
    }

    try {
        $userQuery = $pdo->prepare('SELECT id,name,email,role,status,auth_version FROM users WHERE id=? LIMIT 1');
        $userQuery->execute([(int)$pending['user_id']]);
        $pendingUser = $userQuery->fetch(PDO::FETCH_ASSOC);
        if (!$pendingUser
            || $pendingUser['status'] !== 'active'
            || !in_array(strtolower((string)$pendingUser['role']), admin_panel_roles(), true)
            || (int)$pendingUser['auth_version'] !== (int)$pending['auth_version']) {
            unset($_SESSION['admin_two_factor_pending'], $_SESSION['admin_two_factor_setup_secret']);
            $_SESSION['access_denied'] = 'This administrative sign-in is no longer valid.';
            header('Location: ' . app_url('admin-login'));
            exit;
        }

        $recordQuery = $pdo->prepare(
            'SELECT user_id,GREATEST(0,COALESCE(TIMESTAMPDIFF(SECOND,NOW(),locked_until),0)) AS lock_seconds
             FROM admin_two_factor WHERE user_id=? LIMIT 1'
        );
        $recordQuery->execute([(int)$pendingUser['id']]);
        $twoFactorRecord = $recordQuery->fetch(PDO::FETCH_ASSOC);
        if ($twoFactorRecord && (int)$twoFactorRecord['lock_seconds'] > 0) {
            $lockedUntil = time() + (int)$twoFactorRecord['lock_seconds'];
        }

        if (!$twoFactorRecord) {
            $lockedUntil = (int)($_SESSION['admin_two_factor_setup_locked_until'] ?? 0);
            if ($lockedUntil <= time()) {
                unset($_SESSION['admin_two_factor_setup_locked_until']);
                $lockedUntil = 0;
            }
            if (!is_string($_SESSION['admin_two_factor_setup_secret'] ?? null)
                || $_SESSION['admin_two_factor_setup_secret'] === '') {
                $_SESSION['admin_two_factor_setup_secret'] = admin_two_factor_generate_secret();
            }
            $setupSecret = (string)$_SESSION['admin_two_factor_setup_secret'];

            if (($_POST['enable_two_factor'] ?? '') === '1') {
                require_csrf();
                if ($lockedUntil > time()) {
                    $error = 'Setup is temporarily locked. Wait before trying again.';
                } else {
                    $setupCode = trim((string)($_POST['code'] ?? ''));
                    $matchedStep = admin_two_factor_match_totp($setupSecret, $setupCode);
                    if ($matchedStep === null) {
                        $attempts = (int)($_SESSION['admin_two_factor_setup_attempts'] ?? 0) + 1;
                        $_SESSION['admin_two_factor_setup_attempts'] = $attempts;
                        if ($attempts >= 5) {
                            $_SESSION['admin_two_factor_setup_locked_until'] = time() + 900;
                            $_SESSION['admin_two_factor_setup_attempts'] = 0;
                            $lockedUntil = (int)$_SESSION['admin_two_factor_setup_locked_until'];
                            $error = 'Too many incorrect codes. Setup is locked for 15 minutes.';
                        } else {
                            $error = 'That authenticator code is invalid. Check the time on your device and try again.';
                        }
                    } else {
                        $recovery = admin_two_factor_generate_recovery_codes(app_encryption_key());
                        $encryptedSecret = encrypt_private_data(['totp_secret' => $setupSecret]);
                        $pdo->beginTransaction();
                        try {
                            $insert = $pdo->prepare(
                                'INSERT INTO admin_two_factor (user_id,secret_encrypted,recovery_hashes_json,last_used_step)
                                 VALUES (?,?,?,?)'
                            );
                            $insert->execute([
                                (int)$pendingUser['id'],
                                $encryptedSecret,
                                json_encode($recovery['hashes'], JSON_THROW_ON_ERROR),
                                $matchedStep,
                            ]);
                            $pdo->commit();
                        } catch (Throwable $e) {
                            if ($pdo->inTransaction()) {
                                $pdo->rollBack();
                            }
                            throw $e;
                        }
                        admin_two_factor_complete_login($pendingUser);
                        $user = $pendingUser;
                        audit_log('admin_two_factor_enabled');
                        $recoveryCodes = $recovery['codes'];
                        $enrolled = true;
                    }
                }
            }
        } elseif (($_POST['verify_two_factor'] ?? '') === '1') {
            require_csrf();
            $result = admin_two_factor_verify_challenge(
                $pdo,
                (int)$pendingUser['id'],
                (string)($_POST['code'] ?? '')
            );
            if (!empty($result['verified'])) {
                admin_two_factor_complete_login($pendingUser);
                $user = $pendingUser;
                audit_log('admin_two_factor_login_verified', ['method' => (string)$result['method']]);
                header('Location: ' . app_url('admin-dashboard'));
                exit;
            }
            if (($result['reason'] ?? '') === 'locked') {
                $lockedUntil = max($lockedUntil, time() + 900);
            }
            $error = match ((string)($result['reason'] ?? 'invalid')) {
                'locked' => 'Too many incorrect codes. Sign-in is locked for 15 minutes.',
                'not_configured' => 'Two-factor setup is missing. Sign in again to restart enrollment.',
                default => 'That code is invalid or has already been used.',
            };
        }
    } catch (Throwable $e) {
        error_log('Admin two-factor processing failed: ' . get_class($e));
        $error = 'Admin two-factor verification could not complete. Check the server configuration and try again.';
    }
}

$issuer = 'Alien Enterprise';
$accountLabel = trim((string)($pendingUser['email'] ?? $pendingUser['name'] ?? 'Admin'));
$provisioningUri = $setupSecret !== ''
    ? 'otpauth://totp/' . rawurlencode($issuer . ':' . $accountLabel) . '?' . http_build_query([
        'secret' => $setupSecret,
        'issuer' => $issuer,
        'algorithm' => 'SHA1',
        'digits' => 6,
        'period' => 30,
    ])
    : '';
?>
<section class="auth-section">
    <div class="auth-card">
        <p class="section-label">Admin security</p>
        <h1>Two-factor sign-in</h1>
        <?php if ($error !== ''): ?><p class="form-error" role="alert"><?= esc($error) ?></p><?php endif; ?>
        <?php if ($enrolled): ?>
            <p class="form-success" role="status">Authenticator protection is enabled for this account.</p>
            <p>Save these recovery codes somewhere private. Each code works once; they cannot be shown again.</p>
            <ul><?php foreach ($recoveryCodes as $recoveryCode): ?><li><code><?= esc($recoveryCode) ?></code></li><?php endforeach; ?></ul>
            <a class="button primary full" href="<?= esc(app_url('admin-dashboard')) ?>">Continue to Admin Panel</a>
        <?php elseif ($storageReady && $pendingUser && !$twoFactorRecord && $setupSecret !== ''): ?>
            <p>Admin accounts must set up an authenticator before opening the Admin Panel. Add this account manually in an authenticator app using the secret or provisioning URI below.</p>
            <p><strong>Secret</strong><br><code><?= esc($setupSecret) ?></code></p>
            <details><summary>Show provisioning URI</summary><code><?= esc($provisioningUri) ?></code></details>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="enable_two_factor" value="1">
                <label><span>6-digit authenticator code</span><input name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required <?= $lockedUntil > time() ? 'disabled' : '' ?>></label>
                <button class="button primary full" type="submit" <?= $lockedUntil > time() ? 'disabled' : '' ?>>Verify and enable</button>
            </form>
        <?php elseif ($storageReady && $pendingUser && $twoFactorRecord): ?>
            <p>Enter the current 6-digit authenticator code, or one unused recovery code.</p>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="verify_two_factor" value="1">
                <label><span>Authenticator or recovery code</span><input name="code" autocomplete="one-time-code" maxlength="32" required <?= $lockedUntil > time() ? 'disabled' : '' ?>></label>
                <button class="button primary full" type="submit" <?= $lockedUntil > time() ? 'disabled' : '' ?>>Verify and sign in</button>
            </form>
        <?php endif; ?>
        <?php if (!$enrolled): ?><p class="auth-switch"><a href="<?= esc(app_url('admin-login')) ?>">Back to Admin login</a></p><?php endif; ?>
    </div>
</section>
