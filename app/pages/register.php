<?php
$error = $success = '';
$continueToSeller = (($_GET['next'] ?? $_POST['next'] ?? '') === 'seller');
$signupOtpSettingsError = '';
$signupOtpChannel = null;
try {
    if (!$pdo instanceof PDO) {
        throw new RuntimeException('The account database is unavailable.');
    }
    $signupOtpSettings = otp_provider_settings($pdo);
    app_encryption_key();
    $emailReady = email_settings_configured($signupOtpSettings['email']);
    $smsReady = sms_settings_configured($signupOtpSettings['sms']);
    $signupOtpChannel = registration_otp_channel((string)($signupOtpSettings['mode'] ?? ''), $emailReady, $smsReady);
    if ($signupOtpChannel === null) {
        $signupOtpSettingsError = 'Signup verification is unavailable. Please contact support.';
    }
} catch (Throwable $e) {
    error_log('Signup OTP settings lookup failed: ' . $e->getMessage());
    $signupOtpSettingsError = 'Signup verification is temporarily unavailable. Please try again later.';
}

if (($_POST['register'] ?? '') === '1') {
    require_csrf();
    if (!registration_captcha_verify((string)($_POST['captcha_answer'] ?? ''))) {
        $error = registration_captcha_locked()
            ? 'Too many incorrect human-check answers. Try again in 15 minutes.'
            : 'Answer the human-check question correctly before creating an account.';
    } else {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $mobileInput = trim((string)($_POST['mobile'] ?? ''));
        $mobile = preg_replace('/\D/', '', $mobileInput);
        $password = (string)($_POST['password'] ?? '');
        $requiredContactMissing = $signupOtpChannel === 'sms'
            ? $mobileInput === ''
            : $email === '';
        if ($signupOtpChannel === null) {
            $error = $signupOtpSettingsError;
        } elseif ($name === '' || strlen($name) > 120 || $requiredContactMissing || strlen($password) < 8 || strlen($password) > 72) {
            $error = $signupOtpChannel === 'sms'
                ? 'Enter your name, mobile number, and a password between 8 and 72 characters.'
                : 'Enter your name, email address, and a password between 8 and 72 characters.';
        } elseif ($email !== '' && (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            $error = 'Enter a valid email address.';
        } elseif ($mobileInput !== '' && strlen($mobile) !== 10) {
            $error = 'Enter a valid 10-digit mobile number.';
        } else {
            $userId = 0;
            try {
                $stmt = $pdo->prepare('INSERT INTO users (name,email,mobile,password_hash,signup_verified,signup_verification_channel) VALUES (?,?,?,?,0,?)');
                $stmt->execute([$name, $email ?: null, $mobile ?: null, password_hash($password, PASSWORD_DEFAULT), $signupOtpChannel]);
                $userId = (int)$pdo->lastInsertId();

                try {
                    $destination = $signupOtpChannel === 'sms' ? $mobile : $email;
                    $challenge = create_user_otp_challenge($pdo, $userId, $signupOtpChannel, [$signupOtpChannel => $destination]);
                } catch (Throwable $e) {
                    error_log('Signup OTP challenge creation failed for user id ' . $userId . ': ' . $e->getMessage());
                    $challenge = ['status' => 'delivery_failed'];
                }

                $_SESSION['otp_challenge_id'] = (int)($challenge['challenge_id'] ?? 0);
                $_SESSION['otp_challenge_pending'] = true;
                $_SESSION['otp_login_role'] = 'customer';
                $_SESSION['otp_signup_next'] = $continueToSeller ? 'seller' : '';
                $_SESSION['otp_registration_notice'] = match ($challenge['status'] ?? '') {
                    'sent' => 'Your account was created. Enter the verification code sent to your ' . ($signupOtpChannel === 'sms' ? 'mobile' : 'email') . '.',
                    'rate_limited' => 'Your account was created, but too many codes were requested. Please wait before requesting another code.',
                    default => 'Your account was created, but we could not confirm code delivery. Request a new code or try again later.',
                };
                header('Location: ' . app_url('otp', ['role' => 'customer']));
                exit;
            } catch (PDOException $e) {
                if ((string)$e->getCode() === '23000') {
                    $error = 'Email or mobile is already registered. Please log in instead.';
                } else {
                    error_log('Account registration failed: ' . $e->getMessage());
                    $error = $userId > 0
                        ? 'Your account was created but verification could not start. Use one-time-code login to verify it.'
                        : 'We could not create your account. Please try again later.';
                }
            } catch (Throwable $e) {
                error_log('Account registration failed: ' . $e->getMessage());
                $error = $userId > 0
                    ? 'Your account was created but verification could not start. Use one-time-code login to verify it.'
                    : 'We could not create your account. Please try again later.';
            }
        }
    }
}
$registrationCaptchaPrompt = registration_captcha_issue();
$registrationContentHtml = site_content_blocks_html(site_content_public_blocks($pdo, 'register') ?? []);
?>
<section class="auth-section">
    <div class="auth-card">
        <p class="section-label"><?= esc(app_translate('Join Alien Enterprise')) ?></p><h1><?= esc(app_translate('Create account')) ?></h1>
        <?php if ($registrationContentHtml !== ''): ?><div class="auth-content-blocks"><?= $registrationContentHtml ?></div><?php endif; ?>
        <?php if ($error): ?><p class="form-error"><?= esc(app_translate($error)) ?></p><?php endif; ?>
        <?php if ($success): ?><p class="form-success"><?= esc(app_translate($success)) ?></p><?php endif; ?>
        <?php if ($signupOtpSettingsError): ?><p class="form-error" role="alert"><?= esc(app_translate($signupOtpSettingsError)) ?></p><?php endif; ?>
        <p class="auth-note"><?= esc(app_translate('A one-time code is required to verify each new account. Delivery:')) ?> <?= esc(app_translate($signupOtpChannel === 'sms' ? 'Mobile / SMS' : ($signupOtpChannel === 'email' ? 'Email' : 'Unavailable'))) ?><?= esc(app_translate('. After verification, you can sign in with either your password or a one-time code.')) ?></p>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="register" value="1">
            <?php if ($continueToSeller): ?><input type="hidden" name="next" value="seller"><?php endif; ?>
            <label><span><?= esc(app_translate('Full name')) ?></span><input name="name" required></label>
            <label><span><?= esc(app_translate('Email')) ?></span><input name="email" type="email" <?= $signupOtpChannel === 'email' ? 'required' : '' ?>></label>
            <label><span><?= esc(app_translate('Mobile number')) ?></span><input name="mobile" type="tel" pattern="[0-9]{10}" <?= $signupOtpChannel === 'sms' ? 'required' : '' ?>></label>
            <label><span><?= esc(app_translate('Password')) ?></span><input name="password" type="password" minlength="8" maxlength="72" required></label>
            <label><span><?= esc(app_translate('Human check:')) ?> <?= esc($registrationCaptchaPrompt) ?></span><input name="captcha_answer" type="number" inputmode="numeric" min="4" max="38" autocomplete="off" required></label>
            <button class="button primary full" type="submit" <?= $signupOtpChannel === null ? 'disabled' : '' ?>><?= esc(app_translate('Create account and verify')) ?></button>
        </form>
        <p class="auth-switch"><?= esc(app_translate('Already a customer?')) ?> <a href="<?= esc(app_url('login', $continueToSeller ? ['next' => 'seller'] : [])) ?>"><?= esc(app_translate('Login')) ?></a></p>
    </div>
</section>
