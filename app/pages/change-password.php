<?php
if (!$user) { header('Location: ' . app_url('login')); exit; }
$error = $success = '';
if (($_POST['change_password'] ?? '') === '1') {
    require_csrf();
    $currentPassword = (string)$_POST['current_password'];
    $newPassword = (string)$_POST['new_password'];
    $confirmPassword = (string)$_POST['confirm_password'];
    if (strlen($newPassword) < 8 || strlen($newPassword) > 72) {
        $error = 'New password must be between 8 and 72 characters.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'New password and confirm password do not match.';
    } else {
        try {
            $pdo = db();
            $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id=?');
            $stmt->execute([(int)$user['id']]);
            $userData = $stmt->fetch();
            if ($userData && password_verify($currentPassword, $userData['password_hash'])) {
                $updateStmt = $pdo->prepare('UPDATE users SET password_hash=?,auth_version=auth_version+1 WHERE id=?');
                $updateStmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), (int)$user['id']]);
                $versionStmt = $pdo->prepare('SELECT auth_version FROM users WHERE id=?');
                $versionStmt->execute([(int)$user['id']]);
                $authVersion = $versionStmt->fetchColumn();
                if ($authVersion === false) {
                    throw new RuntimeException('Updated authentication version could not be loaded.');
                }
                $_SESSION['auth_version'] = (int)$authVersion;
                session_regenerate_id(true);
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $_SESSION['auth_last_activity'] = time();
                $success = 'Password changed successfully.';
                audit_log('password_changed');
            } else {
                $error = 'Current password is incorrect.';
            }
        } catch (Throwable) {
            $error = 'Could not change password. Please try again.';
        }
    }
}
?>
<section class="page-head"><div class="container"><p class="section-label">Security</p><h1>Change password</h1></div></section>
<section class="section"><div class="container account-grid">
    <aside class="account-menu"><a href="<?= esc(app_url('account')) ?>">Overview</a><a href="<?= esc(app_url('orders')) ?>">Orders</a><a href="<?= esc(app_url('wishlist')) ?>">Wishlist</a><a class="active" href="<?= esc(app_url('change-password')) ?>">Change password</a></aside>
    <div class="form-card">
        <h2>Change your password</h2>
        <?php if ($error): ?><p class="form-error"><?= esc($error) ?></p><?php endif; ?>
        <?php if ($success): ?><p class="form-success"><?= esc($success) ?></p><?php endif; ?>
        <form method="post" class="form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="change_password" value="1">
            <label class="full"><span>Current password</span><input name="current_password" type="password" required></label>
            <label class="full"><span>New password (8–72 characters)</span><input name="new_password" type="password" minlength="8" maxlength="72" required></label>
            <label class="full"><span>Confirm new password</span><input name="confirm_password" type="password" minlength="8" maxlength="72" required></label>
            <button class="button primary full" type="submit">Change password</button>
        </form>
    </div>
</div></section>
