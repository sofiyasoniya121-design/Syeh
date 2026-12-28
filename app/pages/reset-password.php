<?php
$resetError = '';
$token = trim((string)($_POST['token'] ?? $_GET['token'] ?? ''));
$validTokenFormat = preg_match('/\A[a-f0-9]{64}\z/i', $token) === 1;

if (($_POST['reset_password'] ?? '') === '1') {
    require_csrf();
    $password = (string)($_POST['password'] ?? '');
    $passwordConfirm = (string)($_POST['password_confirm'] ?? '');
    if (strlen($password) < 8 || strlen($password) > 72) {
        $resetError = 'Use a password between 8 and 72 characters.';
    } elseif ($password !== $passwordConfirm) {
        $resetError = 'The passwords do not match.';
    } elseif (!$validTokenFormat) {
        $resetError = 'This reset link is invalid or expired. Request a new link.';
    } else {
        try {
            $pdo->beginTransaction();
            $tokenQuery = $pdo->prepare("SELECT pr.user_id FROM password_resets pr INNER JOIN users u ON u.id=pr.user_id WHERE pr.token=? AND pr.expires_at>NOW() AND u.status='active' LIMIT 1 FOR UPDATE");
            $tokenQuery->execute([hash('sha256', $token)]);
            $userId = $tokenQuery->fetchColumn();
            if (!$userId) {
                $pdo->rollBack();
                $resetError = 'This reset link is invalid or expired. Request a new link.';
            } else {
                $updatePassword = $pdo->prepare('UPDATE users SET password_hash=?,auth_version=auth_version+1 WHERE id=?');
                $updatePassword->execute([password_hash($password, PASSWORD_DEFAULT), (int)$userId]);
                $deleteTokens = $pdo->prepare('DELETE FROM password_resets WHERE user_id=?');
                $deleteTokens->execute([(int)$userId]);
                $pdo->commit();
                if ((int)($_SESSION['user_id'] ?? 0) === (int)$userId) {
                    unset($_SESSION['user_id'], $_SESSION['auth_last_activity'], $_SESSION['auth_version']);
                    session_regenerate_id(true);
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                }
                $_SESSION['password_reset_success'] = true;
                $loginPage = match ((string)($activePortal ?? 'customer')) {
                    'seller' => 'seller-login',
                    'admin' => 'admin-login',
                    default => 'login',
                };
                header('Location: ' . app_url($loginPage));
                exit;
            }
        } catch (Throwable $e) {
            if ($pdo && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Password reset completion failed: ' . $e->getMessage());
            $resetError = 'We could not update your password. Please request a new reset link.';
        }
    }
}
?>
<section class="auth-section">
    <div class="auth-card">
        <p class="section-label">Account recovery</p><h1>Set a new password</h1>
        <?php if ($resetError): ?><p class="form-error" role="alert"><?= esc($resetError) ?></p><?php endif; ?>
        <?php if (!$validTokenFormat): ?>
            <p>This reset link is invalid or expired. Request a new link to continue.</p>
            <p class="auth-switch"><a href="<?= esc(app_url('forgot-password')) ?>">Request a new link</a></p>
        <?php else: ?>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="reset_password" value="1">
                <input type="hidden" name="token" value="<?= esc($token) ?>">
                <label><span>New password</span><input name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required></label>
                <label><span>Confirm new password</span><input name="password_confirm" type="password" minlength="8" maxlength="72" autocomplete="new-password" required></label>
                <button class="button primary full" type="submit">Update password</button>
            </form>
        <?php endif; ?>
    </div>
</section>
