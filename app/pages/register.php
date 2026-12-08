<?php
$error = $success = '';
$continueToSeller = (($_GET['next'] ?? $_POST['next'] ?? '') === 'seller');
if (($_POST['register'] ?? '') === '1') {
    require_csrf();
    $name = trim((string)($_POST['name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $mobileInput = trim((string)($_POST['mobile'] ?? ''));
    $mobile = preg_replace('/\D/', '', $mobileInput);
    $password = (string)($_POST['password'] ?? '');
    if ($name === '' || strlen($name) > 120 || (!$email && !$mobileInput) || strlen($password) < 8 || strlen($password) > 72) {
        $error = 'Enter your name, provide email or mobile, and use a password between 8 and 72 characters.';
    } elseif ($email !== '' && (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
        $error = 'Enter a valid email address.';
    } elseif ($mobileInput !== '' && strlen($mobile) !== 10) {
        $error = 'Enter a valid 10-digit mobile number.';
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO users (name,email,mobile,password_hash) VALUES (?,?,?,?)');
            $stmt->execute([$name, $email ?: null, $mobile ?: null, password_hash($password, PASSWORD_DEFAULT)]);
            if ($continueToSeller) {
                session_regenerate_id(true);
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $_SESSION['user_id'] = (int)$pdo->lastInsertId();
                $_SESSION['auth_version'] = 0;
                $_SESSION['auth_last_activity'] = time();
                header('Location: ' . app_url('vendor-register'));
                exit;
            }
            $success = 'Account created. You can now login.';
        } catch (PDOException $e) {
            if ((string)$e->getCode() === '23000') {
                $error = 'Email or mobile is already registered. Please log in instead.';
            } else {
                error_log('Account registration failed: ' . $e->getMessage());
                $error = 'We could not create your account. Please try again later.';
            }
        } catch (Throwable $e) {
            error_log('Account registration failed: ' . $e->getMessage());
            $error = 'We could not create your account. Please try again later.';
        }
    }
}
?>
<section class="auth-section">
    <div class="auth-card">
        <p class="section-label">Join Alien Enterprise</p><h1>Create account</h1>
        <?php if ($error): ?><p class="form-error"><?= esc($error) ?></p><?php endif; ?>
        <?php if ($success): ?><p class="form-success"><?= esc($success) ?></p><?php endif; ?>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="register" value="1">
            <?php if ($continueToSeller): ?><input type="hidden" name="next" value="seller"><?php endif; ?>
            <label><span>Full name</span><input name="name" required></label>
            <label><span>Email</span><input name="email" type="email"></label>
            <label><span>Mobile number</span><input name="mobile" type="tel" pattern="[0-9]{10}"></label>
            <label><span>Password</span><input name="password" type="password" minlength="8" maxlength="72" required></label>
            <button class="button primary full" type="submit">Create account</button>
        </form>
        <p class="auth-switch">Already a customer? <a href="<?= esc(app_url('login', $continueToSeller ? ['next' => 'seller'] : [])) ?>">Login</a></p>
    </div>
</section>
