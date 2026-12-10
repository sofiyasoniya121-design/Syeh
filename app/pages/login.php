<?php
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
    $error = 'Too many login attempts. Please try again in ' . ceil(($_SESSION['login_attempts']['until'] - $now) / 60) . ' minutes.';
}
if (($_POST['login'] ?? '') === '1') {
    require_csrf();
    if ($_SESSION['login_attempts']['until'] > $now) {
        $error = 'Too many login attempts. Please try again later.';
    } else {
        $identity = trim((string)$_POST['identity']);
        $password = (string)$_POST['password'];
        if (!$identity || !$password) $error = 'Email/mobile and password are required.';
        else {
            try {
                $stmt = $pdo->prepare('SELECT * FROM users WHERE email=? OR mobile=? LIMIT 1');
                $stmt->execute([$identity, $identity]);
                $userRow = $stmt->fetch();
                if ($userRow && $userRow['status'] === 'active' && password_verify($password, $userRow['password_hash'])) {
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
                    $_SESSION['login_attempts']['count']++;
                    error_log('Login failed from ' . (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
                    if ($_SESSION['login_attempts']['count'] >= 5) {
                        $_SESSION['login_attempts']['until'] = $now + 900;
                        $_SESSION['login_attempts']['count'] = 0;
                        $error = 'Too many failed attempts. Account locked for 15 minutes.';
                    } else {
                        $error = 'Invalid login details. Attempts remaining: ' . (5 - $_SESSION['login_attempts']['count']);
                    }
                }
            } catch (Throwable) { $error = 'Database is not configured yet. Please complete setup.'; }
        }
    }
}
?>
<section class="auth-section">
    <div class="auth-card">
        <p class="section-label">Welcome back</p><h1><?= esc($loginHeading) ?></h1>
        <?php if ($error): ?><p class="form-error"><?= esc($error) ?></p><?php endif; ?>
        <?php if ($success): ?><p class="form-success" role="status"><?= esc($success) ?></p><?php endif; ?>
        <?php if ($loginPortalLink): ?><p class="auth-switch"><a href="<?= esc($loginPortalLink[1]) ?>"><?= esc($loginPortalLink[0]) ?></a></p><?php endif; ?>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="login" value="1">
            <?php if ($continueToSeller): ?><input type="hidden" name="next" value="seller"><?php endif; ?>
            <label><span>Email or mobile number</span><input name="identity" required></label>
            <label><span>Password</span><input name="password" type="password" required></label>
            <p class="auth-switch"><a href="<?= esc(app_url('forgot-password')) ?>">Forgot password?</a></p>
            <p class="auth-switch"><a href="<?= esc(app_url('otp', ['role' => $otpRole])) ?>">Login with one-time code</a></p>
            <button class="button primary full" type="submit">Login</button>
        </form>
        <p class="auth-note">Use your email or mobile number and password, or choose one-time-code sign-in.</p>
        <?php if ($page === 'login'): ?><p class="auth-switch">New here? <a href="<?= esc(app_url('register', $continueToSeller ? ['next' => 'seller'] : [])) ?>">Create account</a></p><?php endif; ?>
    </div>
</section>
