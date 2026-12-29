<?php
$pending = $_SESSION['admin_two_factor_pending'] ?? null;
$pendingRole = strtolower(trim((string)(is_array($pending) ? ($pending['role'] ?? '') : ($_GET['role'] ?? ''))));
$loginPage = match ($pendingRole) {
    'seller' => 'seller-login',
    'customer' => 'login',
    default => 'admin-login',
};
$error = '';
$pendingUser = null;
$lockedUntil = 0;

if (!($pdo instanceof PDO) || !admin_two_factor_storage_ready($pdo)) {
    if (is_array($pending)) {
        $_SESSION['access_denied'] = 'Two-factor verification is temporarily unavailable. Contact support.';
        header('Location: ' . app_url($loginPage));
    } elseif ($user) {
        header('Location: ' . app_url('account', ['section' => 'security']));
    } else {
        header('Location: ' . app_url($loginPage));
    }
    exit;
}

if (!is_array($pending) && $user && admin_two_factor_session_verified($user)) {
    header('Location: ' . admin_two_factor_login_destination($user));
    exit;
}
if (!is_array($pending) && $user && admin_two_factor_is_enabled($pdo, (int)$user['id'])) {
    admin_two_factor_begin_pending($user);
    $pending = $_SESSION['admin_two_factor_pending'];
    $pendingRole = strtolower((string)$user['role']);
    $loginPage = match ($pendingRole) {
        'seller' => 'seller-login',
        'customer' => 'login',
        default => 'admin-login',
    };
}
if (!is_array($pending)
    || (int)($pending['user_id'] ?? 0) < 1
    || (int)($pending['auth_version'] ?? -1) < 0) {
    if ($user) {
        header('Location: ' . app_url('account', ['section' => 'security']));
    } else {
        header('Location: ' . app_url($loginPage));
    }
    exit;
}
if (time() - (int)($pending['started_at'] ?? 0) > 600) {
    unset($_SESSION['admin_two_factor_pending']);
    $_SESSION['access_denied'] = 'Two-factor sign-in expired. Please sign in again.';
    header('Location: ' . app_url($loginPage));
    exit;
}

try {
    $userQuery = $pdo->prepare(
        'SELECT id,name,email,role,status,auth_version FROM users WHERE id=? LIMIT 1'
    );
    $userQuery->execute([(int)$pending['user_id']]);
    $pendingUser = $userQuery->fetch(PDO::FETCH_ASSOC);
    $pendingRole = strtolower(trim((string)($pending['role'] ?? '')));
    if (!$pendingUser
        || $pendingUser['status'] !== 'active'
        || strtolower(trim((string)$pendingUser['role'])) !== $pendingRole
        || (int)$pendingUser['auth_version'] !== (int)$pending['auth_version']) {
        unset($_SESSION['admin_two_factor_pending']);
        $_SESSION['access_denied'] = 'This sign-in is no longer valid. Please try again.';
        header('Location: ' . app_url($loginPage));
        exit;
    }

    if (!admin_two_factor_is_enabled($pdo, (int)$pendingUser['id'])) {
        admin_two_factor_complete_login($pendingUser);
        header('Location: ' . admin_two_factor_login_destination($pendingUser, $pending));
        exit;
    }

    $recordQuery = $pdo->prepare(
        'SELECT GREATEST(0,COALESCE(TIMESTAMPDIFF(SECOND,NOW(),locked_until),0)) AS lock_seconds
         FROM admin_two_factor WHERE user_id=? LIMIT 1'
    );
    $recordQuery->execute([(int)$pendingUser['id']]);
    $record = $recordQuery->fetch(PDO::FETCH_ASSOC);
    if (!$record) {
        throw new RuntimeException('The two-factor account record disappeared during verification.');
    }
    if ((int)$record['lock_seconds'] > 0) {
        $lockedUntil = time() + (int)$record['lock_seconds'];
    }

    if (($_POST['verify_two_factor'] ?? '') === '1') {
        require_csrf();
        $result = admin_two_factor_verify_challenge(
            $pdo,
            (int)$pendingUser['id'],
            (string)($_POST['code'] ?? '')
        );
        if (!empty($result['verified'])) {
            admin_two_factor_complete_login($pendingUser);
            audit_log('user_two_factor_login_verified', ['method' => (string)$result['method']]);
            header('Location: ' . admin_two_factor_login_destination($pendingUser, $pending));
            exit;
        }
        if (($result['reason'] ?? '') === 'locked') {
            $lockedUntil = max($lockedUntil, time() + 900);
        }
        $error = match ((string)($result['reason'] ?? 'invalid')) {
            'locked' => 'Too many incorrect codes. Sign-in is locked for 15 minutes.',
            'not_configured' => 'Two-factor setup is missing. Sign in again to continue.',
            default => 'That code is invalid or has already been used.',
        };
    }
} catch (Throwable $e) {
    error_log('Two-factor sign-in processing failed: ' . get_class($e));
    $error = 'Two-factor verification could not complete. Check the server configuration and try again.';
}
?>
<section class="auth-section">
    <div class="auth-card">
        <p class="section-label">Account security</p>
        <h1>Two-factor verification</h1>
        <?php if ($error !== ''): ?><p class="form-error" role="alert"><?= esc($error) ?></p><?php endif; ?>
        <?php if ($error === '' && $lockedUntil > time()): ?><p class="form-error" role="status">Too many attempts. Try again in <?= (int)($lockedUntil - time()) ?> seconds.</p><?php endif; ?>
        <?php if ($pendingUser): ?>
            <p>Enter the current 6-digit code from your authenticator app, or use one unused recovery code.</p>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="verify_two_factor" value="1">
                <label><span>Authenticator or recovery code</span><input name="code" autocomplete="one-time-code" maxlength="32" required <?= $lockedUntil > time() ? 'disabled' : '' ?>></label>
                <button class="button primary full" type="submit" <?= $lockedUntil > time() ? 'disabled' : '' ?>>Verify and sign in</button>
            </form>
        <?php endif; ?>
        <p class="auth-switch"><a href="<?= esc(app_url($loginPage)) ?>">Back to sign-in</a></p>
    </div>
</section>
