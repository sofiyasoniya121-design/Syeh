<?php
require_once __DIR__ . '/../login-rate-limit.php';
$error = '';
$success = !empty($_SESSION['password_reset_success']) ? 'Your password has been updated. Sign in with your new password.' : '';
unset($_SESSION['password_reset_success']);
$expectedLoginRoles = ['customer'];
$loginHeading = 'Customer Login';
$loginPortalLink = null;
$otpRole = 'customer';
$continueToSeller = $page === 'login' && (($_GET['next'] ?? $_POST['next'] ?? '') === 'seller');
if ($page === 'role-login') {
    $requestedRole = (string)($_GET['role'] ?? '');
    if ($requestedRole === 'seller') {
        $expectedLoginRoles = ['seller'];
        $loginHeading = 'Seller Login';
        $otpRole = 'seller';
    } elseif ($requestedRole === 'admin') {
        $expectedLoginRoles = admin_panel_roles();
        $loginHeading = 'Admin Login';
        $otpRole = 'admin';
    } else {
        header('Location: ' . app_url('login'));
        exit;
    }
}
if (!empty($_SESSION['access_denied'])) {
    $error = (string)$_SESSION['access_denied'];
    unset($_SESSION['access_denied']);
}
$now = time();
$_SESSION['login_attempts'] = $_SESSION['login_attempts'] ?? ['count' => 0, 'until' => 0];
if ($_SESSION['login_attempts']['until'] > $now) {
    $error = sprintf(
        app_translate('Too many login attempts. Please try again in %d minutes.'),
        (int)ceil(($_SESSION['login_attempts']['until'] - $now) / 60)
    );
}
if (($_POST['login'] ?? '') === '1') {
    require_csrf();
    if ($_SESSION['login_attempts']['until'] > $now) {
        $error = 'Too many login attempts. Please try again later.';
    } else {
        $identity = trim((string)$_POST['identity']);
        $loginIdentity = login_rate_limit_normalize_identity($identity);
        $password = (string)$_POST['password'];
        if (!$identity || !$password) $error = 'Email/mobile and password are required.';
        else {
            try {
                $ipAddress = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
                $rateLimitAvailable = false;
                $encryptionKey = '';
                try {
                    $encryptionKey = app_encryption_key();
                    $rateLimitAvailable = true;
                } catch (RuntimeException) {
                    login_rate_limit_log_fallback_once('APP_ENCRYPTION_KEY is not configured');
                }
                $waitSeconds = 0;
                if ($rateLimitAvailable) {
                    try {
                        $waitSeconds = login_rate_limit_wait_seconds($pdo, $ipAddress, $identity, $encryptionKey);
                        unset($_SESSION['_login_rate_limit_fallback_logged']);
                    } catch (Throwable $e) {
                        if (!login_rate_limit_schema_missing($e)) {
                            throw $e;
                        }
                        login_rate_limit_log_fallback_once('migration 016 is not applied');
                        $rateLimitAvailable = false;
                    }
                }
                if ($waitSeconds > 0) {
                    $error = sprintf(
                        app_translate('Too many failed attempts. Please try again in %d minutes.'),
                        max(1, (int)ceil($waitSeconds / 60))
                    );
                } else {
                    $stmt = $pdo->prepare('SELECT * FROM users WHERE email=? OR mobile=?');
                    $stmt->execute([$loginIdentity, $loginIdentity]);
                    $userRow = auth_portal_login_candidate(
                        $stmt->fetchAll(PDO::FETCH_ASSOC),
                        $expectedLoginRoles,
                        $password
                    );
                    if ($userRow) {
                        if ($rateLimitAvailable) {
                            login_rate_limit_clear_identity($pdo, $ipAddress, $identity, $encryptionKey);
                        }
                        $role = strtolower(trim((string)$userRow['role']));
                        if (!in_array($role, $expectedLoginRoles, true)) {
                            $error = 'This account uses a different sign-in page.';
                            $loginPortalLink = match ($role) {
                                'seller' => ['Seller login', app_url('seller-login')],
                                'admin', 'super_admin', 'manager', 'salesman', 'developer', 'financer' => ['Admin login', app_url('admin-login')],
                                default => ['Customer login', app_url('login')],
                            };
                        } elseif ((int)$userRow['signup_verified'] !== 1) {
                            $error = 'Verify your new account with a one-time code before signing in with a password.';
                            $loginPortalLink = ['Verify account with a one-time code', app_url('otp', ['role' => $otpRole])];
                        } elseif (admin_two_factor_begin_login(
                            $pdo,
                            $userRow,
                            $continueToSeller && $role === 'customer'
                        )) {
                            header('Location: ' . app_url('', ['page' => 'admin-two-factor', 'role' => $role]));
                            exit;
                        } else {
                            session_regenerate_id(true);
                            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                            $_SESSION['user_id'] = (int)$userRow['id'];
                            $_SESSION['auth_version'] = (int)$userRow['auth_version'];
                            $_SESSION['auth_last_activity'] = $now;
                            $_SESSION['login_attempts'] = ['count' => 0, 'until' => 0];
                            $destination = match ($role) {
                                'seller' => app_url('seller-dashboard'),
                                'admin', 'super_admin', 'manager', 'salesman', 'developer', 'financer' => app_url('admin-dashboard'),
                                default => app_url('account'),
                            };
                            if ($continueToSeller && $role === 'customer') {
                                $destination = app_url('vendor-register');
                            }
                            header('Location: ' . $destination);
                            exit;
                        }
                    } else {
                        $identityIpBlocked = false;
                        if ($rateLimitAvailable) {
                            try {
                                $identityIpBlocked = login_rate_limit_record_failure($pdo, $ipAddress, $identity, $encryptionKey);
                            } catch (Throwable $e) {
                                if (!login_rate_limit_schema_missing($e)) {
                                    throw $e;
                                }
                                login_rate_limit_log_fallback_once('migration 016 is not applied');
                            }
                        }
                        $_SESSION['login_attempts']['count']++;
                        error_log('Login failed from ' . $ipAddress);
                        if ($identityIpBlocked || $_SESSION['login_attempts']['count'] >= 5) {
                            $_SESSION['login_attempts']['until'] = $now + 900;
                            $_SESSION['login_attempts']['count'] = 0;
                            $error = 'Too many failed attempts. Please try again in 15 minutes.';
                        } else {
                            $error = sprintf(
                                app_translate('Invalid login details. Attempts remaining: %d'),
                                5 - (int)$_SESSION['login_attempts']['count']
                            );
                        }
                    }
                }
            } catch (Throwable $e) {
                error_log('Password login processing failed: ' . get_class($e));
                $error = 'Login is temporarily unavailable. Please try again later.';
            }
        }
    }
}
$loginContentHtml = $page === 'login'
    ? site_content_blocks_html(site_content_public_blocks($pdo, 'login') ?? [])
    : '';
?>
<section class="auth-section">
    <div class="auth-card">
        <p class="section-label"><?= esc(app_translate('Welcome back')) ?></p><h1><?= esc(app_translate($loginHeading)) ?></h1>
        <?php if ($loginContentHtml !== ''): ?><div class="auth-content-blocks"><?= $loginContentHtml ?></div><?php endif; ?>
        <?php if ($error): ?><p class="form-error"><?= esc(app_translate($error)) ?></p><?php endif; ?>
        <?php if ($success): ?><p class="form-success" role="status"><?= esc(app_translate($success)) ?></p><?php endif; ?>
        <?php if ($loginPortalLink): ?><p class="auth-switch"><a href="<?= esc($loginPortalLink[1]) ?>"><?= esc(app_translate($loginPortalLink[0])) ?></a></p><?php endif; ?>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="login" value="1">
            <?php if ($continueToSeller): ?><input type="hidden" name="next" value="seller"><?php endif; ?>
            <label><span><?= esc(app_translate('Email or mobile number')) ?></span><input name="identity" required></label>
            <label><span><?= esc(app_translate('Password')) ?></span><input name="password" type="password" required></label>
            <p class="auth-switch"><a href="<?= esc(app_url('forgot-password')) ?>"><?= esc(app_translate('Forgot password?')) ?></a></p>
            <p class="auth-switch"><a href="<?= esc(app_url('otp', ['role' => $otpRole])) ?>"><?= esc(app_translate('Login with one-time code')) ?></a></p>
            <button class="button primary full" type="submit"><?= esc(app_translate('Login')) ?></button>
        </form>
        <p class="auth-note"><?= esc(app_translate('Two-factor sign-in is optional. If you enable it in Account → Security, an authenticator code will be requested after your usual sign-in.')) ?></p>
        <p class="auth-note"><?= esc(app_translate('Use your email or mobile number and password, or choose one-time-code sign-in.')) ?></p>
        <?php if ($page === 'login'): ?><p class="auth-switch"><?= esc(app_translate('New here?')) ?> <a href="<?= esc(app_url('register', $continueToSeller ? ['next' => 'seller'] : [])) ?>"><?= esc(app_translate('Create account')) ?></a></p><?php endif; ?>
    </div>
</section>
