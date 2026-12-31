<?php
require_once __DIR__ . '/../order-status-notifications.php';
require_once __DIR__ . '/../login-rate-limit.php';
require_once __DIR__ . '/../account-deletion.php';
if (!$user) { header('Location: ' . app_url('login')); exit; }
$accountSections = [
    'profile' => app_translate('Profile'),
    'security' => app_translate('Security'),
    'addresses' => app_translate('Addresses'),
    'notifications' => app_translate('Notifications'),
    'privacy' => app_translate('Privacy'),
];
$activeAccountSection = (string)($_GET['section'] ?? 'profile');
if (!isset($accountSections[$activeAccountSection])) {
    $activeAccountSection = 'profile';
}
$updateSuccess = '';
$updateError = '';
$addressSuccess = '';
$addressError = '';
$notificationSuccess = '';
$notificationError = '';
$privacySuccess = '';
$privacyError = '';
$securityError = '';
$securityNotice = (string)($_SESSION['_two_factor_notice'] ?? '');
unset($_SESSION['_two_factor_notice']);
$securityAvailable = false;
$securityRecord = null;
$securitySetupSecret = '';
$securityProvisioningUri = '';
$securitySetupReady = false;
$securityRecoveryCodes = [];
$securityLockSeconds = 0;
if ($activeAccountSection === 'security') {
    try {
        $securityPdo = db();
        $securityAvailable = admin_two_factor_storage_ready($securityPdo);
        if (!$securityAvailable) {
            $securityError = 'Two-factor settings are unavailable until migration 018 is applied.';
        } else {
            $loadSecurityRecord = static function () use ($securityPdo, $user): ?array {
                $query = $securityPdo->prepare(
                    'SELECT user_id,GREATEST(0,COALESCE(TIMESTAMPDIFF(SECOND,NOW(),locked_until),0)) AS lock_seconds
                     FROM admin_two_factor WHERE user_id=? LIMIT 1'
                );
                $query->execute([(int)$user['id']]);
                return $query->fetch(PDO::FETCH_ASSOC) ?: null;
            };
            $securityRecord = $loadSecurityRecord();
            if (($_POST['two_factor_action'] ?? '') === 'enable') {
                require_csrf();
                if ($securityRecord) {
                    $securityError = 'Two-factor sign-in is already enabled for this account.';
                } else {
                    $setupLockedUntil = (int)($_SESSION['admin_two_factor_setup_locked_until'] ?? 0);
                    if ($setupLockedUntil <= time()) {
                        unset($_SESSION['admin_two_factor_setup_locked_until']);
                        $setupLockedUntil = 0;
                    }
                    $secretCreatedAt = (int)($_SESSION['admin_two_factor_setup_created_at'] ?? 0);
                    if (!is_string($_SESSION['admin_two_factor_setup_secret'] ?? null)
                        || $_SESSION['admin_two_factor_setup_secret'] === ''
                        || $secretCreatedAt < time() - 600) {
                        $_SESSION['admin_two_factor_setup_secret'] = admin_two_factor_generate_secret();
                        $_SESSION['admin_two_factor_setup_created_at'] = time();
                    }
                    if ($setupLockedUntil > time()) {
                        $securityError = 'Setup is temporarily locked. Wait before trying again.';
                    } else {
                        $setupSecret = (string)$_SESSION['admin_two_factor_setup_secret'];
                        $matchedStep = admin_two_factor_match_totp(
                            $setupSecret,
                            trim((string)($_POST['code'] ?? ''))
                        );
                        if ($matchedStep === null) {
                            $attempts = (int)($_SESSION['admin_two_factor_setup_attempts'] ?? 0) + 1;
                            if ($attempts >= 5) {
                                $_SESSION['admin_two_factor_setup_locked_until'] = time() + 900;
                                unset($_SESSION['admin_two_factor_setup_attempts']);
                                $securityError = 'Too many incorrect codes. Setup is locked for 15 minutes.';
                            } else {
                                $_SESSION['admin_two_factor_setup_attempts'] = $attempts;
                                $securityError = 'That authenticator code is invalid. Check the time on your device and try again.';
                            }
                        } else {
                            $recovery = admin_two_factor_generate_recovery_codes(app_encryption_key());
                            $encryptedSecret = encrypt_private_data(['totp_secret' => $setupSecret]);
                            $securityPdo->beginTransaction();
                            try {
                                $existing = $securityPdo->prepare(
                                    'SELECT user_id FROM admin_two_factor WHERE user_id=? FOR UPDATE'
                                );
                                $existing->execute([(int)$user['id']]);
                                if ($existing->fetchColumn()) {
                                    throw new RuntimeException('Two-factor sign-in was enabled in another request.');
                                }
                                $insert = $securityPdo->prepare(
                                    'INSERT INTO admin_two_factor (user_id,secret_encrypted,recovery_hashes_json,last_used_step)
                                     VALUES (?,?,?,?)'
                                );
                                $insert->execute([
                                    (int)$user['id'],
                                    $encryptedSecret,
                                    json_encode($recovery['hashes'], JSON_THROW_ON_ERROR),
                                    $matchedStep,
                                ]);
                                $securityPdo->commit();
                            } catch (Throwable $e) {
                                if ($securityPdo->inTransaction()) {
                                    $securityPdo->rollBack();
                                }
                                throw $e;
                            }
                            admin_two_factor_complete_login($user);
                            $_SESSION['_two_factor_recovery_codes'] = $recovery['codes'];
                            $_SESSION['_two_factor_notice'] = 'Two-factor sign-in is enabled for this account.';
                            audit_log('user_two_factor_enabled');
                            header('Location: ' . app_url('account', ['section' => 'security']));
                            exit;
                        }
                    }
                }
            } elseif (($_POST['two_factor_action'] ?? '') === 'disable') {
                require_csrf();
                if (!$securityRecord) {
                    $securityError = 'Two-factor sign-in is already disabled for this account.';
                } else {
                    $result = admin_two_factor_verify_challenge(
                        $securityPdo,
                        (int)$user['id'],
                        (string)($_POST['code'] ?? '')
                    );
                    if (!empty($result['verified'])) {
                        $delete = $securityPdo->prepare('DELETE FROM admin_two_factor WHERE user_id=?');
                        $delete->execute([(int)$user['id']]);
                        unset(
                            $_SESSION['admin_two_factor_verified_user_id'],
                            $_SESSION['admin_two_factor_verified_auth_version'],
                            $_SESSION['admin_two_factor_setup_secret'],
                            $_SESSION['admin_two_factor_setup_created_at'],
                            $_SESSION['admin_two_factor_setup_attempts'],
                            $_SESSION['admin_two_factor_setup_locked_until']
                        );
                        $_SESSION['_two_factor_notice'] = 'Two-factor sign-in is disabled. Your usual sign-in method is unchanged.';
                        audit_log('user_two_factor_disabled', ['method' => (string)$result['method']]);
                        header('Location: ' . app_url('account', ['section' => 'security']));
                        exit;
                    }
                    $securityLockSeconds = ($result['reason'] ?? '') === 'locked' ? 900 : 0;
                    $securityError = match ((string)($result['reason'] ?? 'invalid')) {
                        'locked' => 'Too many incorrect codes. Try again after the 15-minute lockout.',
                        'not_configured' => 'Two-factor setup is missing. Refresh this page and try again.',
                        default => 'That code is invalid or has already been used.',
                    };
                }
            }

            $securityRecord = $loadSecurityRecord();
            if ($securityRecord) {
                $securityLockSeconds = max($securityLockSeconds, (int)$securityRecord['lock_seconds']);
                unset(
                    $_SESSION['admin_two_factor_setup_secret'],
                    $_SESSION['admin_two_factor_setup_created_at'],
                    $_SESSION['admin_two_factor_setup_attempts'],
                    $_SESSION['admin_two_factor_setup_locked_until']
                );
            } else {
                $secretCreatedAt = (int)($_SESSION['admin_two_factor_setup_created_at'] ?? 0);
                if (!is_string($_SESSION['admin_two_factor_setup_secret'] ?? null)
                    || $_SESSION['admin_two_factor_setup_secret'] === ''
                    || $secretCreatedAt < time() - 600) {
                    $_SESSION['admin_two_factor_setup_secret'] = admin_two_factor_generate_secret();
                    $_SESSION['admin_two_factor_setup_created_at'] = time();
                }
                $securitySetupSecret = (string)$_SESSION['admin_two_factor_setup_secret'];
                $securityProvisioningUri = admin_two_factor_provisioning_uri(
                    $securitySetupSecret,
                    (string)($user['email'] ?? $user['name'] ?? 'Account')
                );
                $securitySetupReady = true;
                $securityLockSeconds = max(
                    $securityLockSeconds,
                    max(0, (int)($_SESSION['admin_two_factor_setup_locked_until'] ?? 0) - time())
                );
            }
            $securityRecoveryCodes = is_array($_SESSION['_two_factor_recovery_codes'] ?? null)
                ? $_SESSION['_two_factor_recovery_codes']
                : [];
            unset($_SESSION['_two_factor_recovery_codes']);
        }
    } catch (RuntimeException $e) {
        error_log('Account two-factor settings failed: ' . get_class($e));
        $securityError = str_contains($e->getMessage(), 'APP_ENCRYPTION_KEY')
            ? 'Two-factor setup requires the server encryption key to be configured. Contact an administrator.'
            : 'Could not load or update two-factor settings. Please try again.';
    } catch (Throwable $e) {
        error_log('Account two-factor settings failed: ' . get_class($e));
        $securityError = 'Could not load or update two-factor settings. Please try again.';
    }
}
if (($_POST['delete_account'] ?? '') === '1') {
    require_csrf();
    $password = (string)($_POST['delete_password'] ?? '');
    $confirmation = (string)($_POST['delete_confirmation'] ?? '');
    if (!account_deletion_confirmation_valid($confirmation)) {
        $privacyError = 'Type DELETE exactly to confirm account deletion.';
    } else {
        try {
            delete_account_with_password(db(), (int)$user['id'], $password);
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
            }
            session_destroy();
            header('Location: ' . app_url('home'));
            exit;
        } catch (InvalidArgumentException | RuntimeException $e) {
            $privacyError = $e->getMessage();
        } catch (Throwable $e) {
            error_log('Customer account deletion failed: ' . $e->getMessage());
            $privacyError = 'Could not delete the account. Please try again.';
        }
    }
}
if (($_POST['update_profile'] ?? '') === '1') {
    require_csrf();
    $name = trim((string)($_POST['name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $mobileInput = trim((string)($_POST['mobile'] ?? ''));
    $mobile = $mobileInput === '' ? '' : normalize_indian_mobile_number($mobileInput);
    if ($name === '' || strlen($name) > 120) {
        $updateError = 'Enter a name of at most 120 characters.';
    } elseif ($email !== '' && (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
        $updateError = 'Enter a valid email address.';
    } elseif ($mobileInput !== '' && $mobile === null) {
        $updateError = 'Enter a valid 10-digit mobile number, with an optional +91 country code.';
    } elseif ($email === '' && $mobile === '') {
        $updateError = 'Keep at least one contact method on your account.';
    } else {
        $emailChanged = strtolower((string)($user['email'] ?? '')) !== $email;
        $mobileChanged = (string)($user['mobile'] ?? '') !== $mobile;
        try {
            $pdo = db();
            $stmt = $pdo->prepare('UPDATE users SET name=?,email=?,mobile=?,email_verified=?,mobile_verified=? WHERE id=?');
            $stmt->execute([
                $name,
                $email !== '' ? $email : null,
                $mobile !== '' ? $mobile : null,
                $emailChanged ? 0 : (int)($user['email_verified'] ?? 0),
                $mobileChanged ? 0 : (int)($user['mobile_verified'] ?? 0),
                (int)$user['id'],
            ]);
            $user['name'] = $name;
            $user['email'] = $email;
            $user['mobile'] = $mobile;
            $user['email_verified'] = $emailChanged ? 0 : (int)($user['email_verified'] ?? 0);
            $user['mobile_verified'] = $mobileChanged ? 0 : (int)($user['mobile_verified'] ?? 0);
            $updateSuccess = 'Profile updated successfully.';
            audit_log('profile_updated', ['email_changed' => $emailChanged, 'mobile_changed' => $mobileChanged]);
        } catch (PDOException $e) {
            if ((string)$e->getCode() === '23000') {
                $updateError = 'Email or mobile is already registered to another account.';
            } else {
                error_log('Profile update failed: ' . $e->getMessage());
                $updateError = 'Could not update your profile. Please try again.';
            }
        } catch (Throwable $e) {
            error_log('Profile update failed: ' . $e->getMessage());
            $updateError = 'Could not update your profile. Please try again.';
        }
    }
}
if (($_POST['notification_action'] ?? '') === 'save') {
    require_csrf();
    $notificationValue = $_POST['order_email_enabled'] ?? null;
    if ($notificationValue !== null && $notificationValue !== '1') {
        $notificationError = 'Choose a valid order email preference.';
    } else {
        $orderEmailsEnabled = $notificationValue === '1' ? 1 : 0;
        try {
            $preferenceStmt = db()->prepare(
                'INSERT INTO user_notification_preferences (user_id,order_email_enabled) VALUES (?,?)
                 ON DUPLICATE KEY UPDATE order_email_enabled=VALUES(order_email_enabled),updated_at=CURRENT_TIMESTAMP'
            );
            $preferenceStmt->execute([(int)$user['id'], $orderEmailsEnabled]);
            $notificationSuccess = 'Notification preferences updated.';
            audit_log('notification_preferences_updated', ['order_emails_enabled' => $orderEmailsEnabled === 1]);
        } catch (Throwable $e) {
            error_log('Customer notification preference update failed: ' . $e->getMessage());
            $notificationError = $e instanceof PDOException && user_notification_preferences_table_missing($e)
                ? 'Notification preferences are not set up yet. Ask an administrator to apply migration 020.'
                : 'Could not update notification preferences. Please try again.';
        }
    }
}
if (in_array((string)($_POST['address_action'] ?? ''), ['add', 'edit', 'delete', 'default'], true)) {
    require_csrf();
    $addressAction = (string)$_POST['address_action'];
    try {
        $pdo = db();
        $pdo->beginTransaction();
        $userLock = $pdo->prepare('SELECT id FROM users WHERE id=? FOR UPDATE');
        $userLock->execute([(int)$user['id']]);
        if (!$userLock->fetchColumn()) {
            throw new RuntimeException('Your account could not be found.');
        }

        if (in_array($addressAction, ['add', 'edit'], true)) {
            $addressType = (string)($_POST['address_type'] ?? '');
            $fullName = trim((string)($_POST['full_name'] ?? ''));
            $addressMobile = preg_replace('/\D/', '', (string)($_POST['address_mobile'] ?? ''));
            $line1 = trim((string)($_POST['address_line1'] ?? ''));
            $line2 = trim((string)($_POST['address_line2'] ?? ''));
            $city = trim((string)($_POST['city'] ?? ''));
            $state = trim((string)($_POST['state'] ?? ''));
            $pincode = trim((string)($_POST['address_pincode'] ?? ''));
            if (!in_array($addressType, ['home', 'work', 'other'], true) || $fullName === '' || strlen($fullName) > 120 || strlen($addressMobile) !== 10 || $line1 === '' || strlen($line1) > 255 || strlen($line2) > 255 || $city === '' || strlen($city) > 100 || $state === '' || strlen($state) > 100 || !preg_match('/^\d{6}$/', $pincode)) {
                throw new InvalidArgumentException('Enter a valid address, recipient, 10-digit mobile number, city, state, and 6-digit PIN code.');
            }
            if ($addressAction === 'add') {
                $existingAddress = $pdo->prepare('SELECT id FROM addresses WHERE user_id=? LIMIT 1 FOR UPDATE');
                $existingAddress->execute([(int)$user['id']]);
                $isDefault = isset($_POST['is_default']) || !$existingAddress->fetchColumn() ? 1 : 0;
                if ($isDefault) {
                    $clearDefault = $pdo->prepare('UPDATE addresses SET is_default=0 WHERE user_id=?');
                    $clearDefault->execute([(int)$user['id']]);
                }
                $insertAddress = $pdo->prepare('INSERT INTO addresses (user_id,address_type,full_name,mobile,address_line1,address_line2,city,state,pincode,is_default) VALUES (?,?,?,?,?,?,?,?,?,?)');
                $insertAddress->execute([(int)$user['id'], $addressType, $fullName, $addressMobile, $line1, $line2 ?: null, $city, $state, $pincode, $isDefault]);
                $addressSuccess = 'Address saved.';
            } else {
                $addressId = filter_var($_POST['address_id'] ?? null, FILTER_VALIDATE_INT);
                if ($addressId === false || $addressId < 1) {
                    throw new InvalidArgumentException('Choose a valid saved address.');
                }
                $addressLock = $pdo->prepare('SELECT id,is_default FROM addresses WHERE id=? AND user_id=? FOR UPDATE');
                $addressLock->execute([$addressId, (int)$user['id']]);
                $savedAddress = $addressLock->fetch(PDO::FETCH_ASSOC);
                if (!$savedAddress) {
                    throw new RuntimeException('Saved address was not found.');
                }
                $isDefault = (int)$savedAddress['is_default'];
                if (isset($_POST['is_default'])) {
                    $clearDefault = $pdo->prepare('UPDATE addresses SET is_default=0 WHERE user_id=?');
                    $clearDefault->execute([(int)$user['id']]);
                    $isDefault = 1;
                }
                $updateAddress = $pdo->prepare('UPDATE addresses SET address_type=?,full_name=?,mobile=?,address_line1=?,address_line2=?,city=?,state=?,pincode=?,is_default=? WHERE id=? AND user_id=?');
                $updateAddress->execute([$addressType, $fullName, $addressMobile, $line1, $line2 ?: null, $city, $state, $pincode, $isDefault, $addressId, (int)$user['id']]);
                $addressSuccess = 'Address updated.';
            }
        } else {
            $addressId = filter_var($_POST['address_id'] ?? null, FILTER_VALIDATE_INT);
            if ($addressId === false || $addressId < 1) {
                throw new InvalidArgumentException('Choose a valid saved address.');
            }
            $addressLock = $pdo->prepare('SELECT id,is_default FROM addresses WHERE id=? AND user_id=? FOR UPDATE');
            $addressLock->execute([$addressId, (int)$user['id']]);
            $savedAddress = $addressLock->fetch(PDO::FETCH_ASSOC);
            if (!$savedAddress) {
                throw new RuntimeException('Saved address was not found.');
            }
            if ($addressAction === 'delete') {
                $deleteAddress = $pdo->prepare('DELETE FROM addresses WHERE id=? AND user_id=?');
                $deleteAddress->execute([$addressId, (int)$user['id']]);
                if ((int)$savedAddress['is_default'] === 1) {
                    $nextDefault = $pdo->prepare('SELECT id FROM addresses WHERE user_id=? ORDER BY id DESC LIMIT 1 FOR UPDATE');
                    $nextDefault->execute([(int)$user['id']]);
                    $nextDefaultId = $nextDefault->fetchColumn();
                    if ($nextDefaultId) {
                        $setDefault = $pdo->prepare('UPDATE addresses SET is_default=1 WHERE id=? AND user_id=?');
                        $setDefault->execute([(int)$nextDefaultId, (int)$user['id']]);
                    }
                }
                $addressSuccess = 'Address removed.';
            } else {
                $clearDefault = $pdo->prepare('UPDATE addresses SET is_default=0 WHERE user_id=?');
                $clearDefault->execute([(int)$user['id']]);
                $setDefault = $pdo->prepare('UPDATE addresses SET is_default=1 WHERE id=? AND user_id=?');
                $setDefault->execute([$addressId, (int)$user['id']]);
                $addressSuccess = 'Default address updated.';
            }
        }
        $pdo->commit();
        audit_log('address_' . $addressAction, ['address_id' => (int)($addressId ?? $pdo->lastInsertId())]);
    } catch (InvalidArgumentException | RuntimeException $e) {
        if ($pdo && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $addressError = $e->getMessage();
    } catch (Throwable $e) {
        if ($pdo && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Customer address update failed: ' . $e->getMessage());
        $addressError = 'Could not update your saved addresses. Please try again.';
    }
}
$addresses = [];
try {
    $addressStmt = $pdo->prepare('SELECT id,address_type,full_name,mobile,address_line1,address_line2,city,state,pincode,is_default FROM addresses WHERE user_id=? ORDER BY is_default DESC,created_at DESC');
    $addressStmt->execute([(int)$user['id']]);
    $addresses = $addressStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('Customer address lookup failed: ' . $e->getMessage());
    $addressError = 'Saved addresses are temporarily unavailable.';
}
$orderEmailsEnabled = 1;
if ($activeAccountSection === 'notifications') {
    try {
        $preferenceStmt = db()->prepare('SELECT order_email_enabled FROM user_notification_preferences WHERE user_id=?');
        $preferenceStmt->execute([(int)$user['id']]);
        $preference = $preferenceStmt->fetch(PDO::FETCH_ASSOC);
        if ($preference) {
            $orderEmailsEnabled = (int)$preference['order_email_enabled'] === 1 ? 1 : 0;
        }
    } catch (Throwable $e) {
        error_log('Customer notification preference lookup failed: ' . $e->getMessage());
        $notificationError = $e instanceof PDOException && user_notification_preferences_table_missing($e)
            ? 'Notification preferences are not set up yet. Ask an administrator to apply migration 020.'
            : 'Could not load notification preferences. Please try again.';
    }
}
if (($_POST['logout'] ?? '') === '1') {
    require_csrf();
    session_destroy();
    header('Location: ' . app_url('home'));
    exit;
}
?>
<section class="page-head"><div class="container"><p class="section-label"><?= esc(app_translate('My account')) ?></p><h1><?= esc(app_translate('Hello,')) ?> <?= esc($user['name']) ?></h1></div></section>
<section class="section"><div class="container account-grid">
    <aside class="account-menu"><?php foreach ($accountSections as $section => $label): ?><a href="<?= esc(app_url('account', ['section' => $section])) ?>"<?= $activeAccountSection === $section ? ' class="active" aria-current="page"' : '' ?>><?= esc($label) ?></a><?php endforeach; ?><a href="<?= esc(app_url('orders')) ?>"><?= esc(app_translate('Orders')) ?></a><?php if (($user['role'] ?? '') === 'customer'): ?><a href="<?= esc(app_url('wishlist')) ?>"><?= esc(app_translate('Wishlist')) ?></a><a href="<?= esc(app_url('vendors')) ?>"><?= esc(app_translate('Sell with us')) ?></a><?php elseif (($user['role'] ?? '') === 'seller'): ?><a href="<?= esc(app_url('seller-dashboard')) ?>"><?= esc(app_translate('Seller dashboard')) ?></a><?php elseif (in_array(($user['role'] ?? ''), admin_panel_roles(), true)): ?><a href="<?= esc(app_url('admin-dashboard')) ?>"><?= esc(app_translate('Admin panel')) ?></a><?php endif; ?><a href="<?= esc(app_url('change-password')) ?>"><?= esc(app_translate('Change password')) ?></a></aside>
    <div class="account-content">
    <?php if ($activeAccountSection === 'profile'): ?><div class="form-card">
        <h2><?= esc(app_translate('Account details')) ?></h2>
        <?php if ($updateSuccess): ?><p class="form-success"><?= esc(app_translate($updateSuccess)) ?></p><?php endif; ?>
        <?php if ($updateError): ?><p class="form-error" role="alert"><?= esc(app_translate($updateError)) ?></p><?php endif; ?>
        <form method="post" class="form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="update_profile" value="1">
            <label><span><?= esc(app_translate('Full name')) ?></span><input name="name" value="<?= esc($user['name']) ?>" required></label>
            <label><span><?= esc(app_translate('Email')) ?></span><input name="email" type="email" value="<?= esc($user['email'] ?: '') ?>"></label>
            <label><span><?= esc(app_translate('Mobile number (10 digits; optional +91)')) ?></span><input name="mobile" type="tel" maxlength="20" placeholder="+91 98765 43210" value="<?= esc($user['mobile'] ?: '') ?>"></label>
            <button class="button primary" type="submit"><?= esc(app_translate('Update profile')) ?></button>
        </form>
        <hr>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="logout" value="1"><button class="button ghost" type="submit"><?= esc(app_translate('Logout')) ?></button></form>
    </div><?php elseif ($activeAccountSection === 'security'): ?><div class="form-card">
        <h2><?= esc(app_translate('Two-factor sign-in')) ?></h2>
        <p><?= esc(app_translate('Two-factor sign-in is optional. If enabled, your authenticator app adds a code after your usual sign-in. You can keep using your account without enabling it.')) ?></p>
        <?php if ($securityError !== ''): ?><p class="form-error" role="alert"><?= esc(app_translate($securityError)) ?></p><?php endif; ?>
        <?php if ($securityNotice !== ''): ?><p class="form-success" role="status"><?= esc(app_translate($securityNotice)) ?></p><?php endif; ?>
        <?php if ($securityRecoveryCodes): ?>
            <div class="form-success" role="status">
                <p><?= esc(app_translate('Save these one-time recovery codes somewhere private. They are shown only once.')) ?></p>
                <ul><?php foreach ($securityRecoveryCodes as $recoveryCode): ?><li><code><?= esc($recoveryCode) ?></code></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>
        <?php if (!$securityAvailable): ?>
            <p><?= esc(app_translate('Ask an administrator to apply migration 018 before enabling this option.')) ?></p>
        <?php elseif ($securityRecord): ?>
            <p><strong><?= esc(app_translate('Status: Enabled')) ?></strong></p>
            <p><?= esc(app_translate('To disable two-factor sign-in, confirm a current authenticator code or an unused recovery code.')) ?></p>
            <?php if ($securityLockSeconds > 0): ?><p class="form-error" role="status"><?= esc(sprintf(app_translate('Too many attempts. Try again in %d seconds.'), (int)$securityLockSeconds)) ?></p><?php endif; ?>
            <form method="post" action="<?= esc(app_url('account', ['section' => 'security'])) ?>" class="form-grid">
                <?= csrf_field() ?><input type="hidden" name="two_factor_action" value="disable">
                <label class="full"><span><?= esc(app_translate('Authenticator or recovery code')) ?></span><input name="code" autocomplete="one-time-code" maxlength="32" required <?= $securityLockSeconds > 0 ? 'disabled' : '' ?>></label>
                <button class="button ghost" type="submit" <?= $securityLockSeconds > 0 ? 'disabled' : '' ?>><?= esc(app_translate('Disable two-factor sign-in')) ?></button>
            </form>
        <?php elseif (!$securitySetupReady): ?>
            <p><?= esc(app_translate('Two-factor setup is not ready yet. Resolve the message above before trying again.')) ?></p>
        <?php else: ?>
            <p><strong><?= esc(app_translate('Status: Disabled')) ?></strong></p>
            <?php if ($securityLockSeconds > 0): ?><p class="form-error" role="status"><?= esc(sprintf(app_translate('Setup is temporarily locked. Try again in %d seconds.'), (int)$securityLockSeconds)) ?></p><?php endif; ?>
            <p><?= esc(app_translate('Scan this QR code in Google Authenticator, Microsoft Authenticator, 1Password, or another TOTP app. The QR is generated in this browser; the setup key is not sent to a QR service.')) ?></p>
            <div class="two-factor-qr" data-two-factor-qr data-otpauth="<?= esc($securityProvisioningUri) ?>" role="img" aria-label="<?= esc(app_translate('Authenticator setup QR code')) ?>">
                <span><?= esc(app_translate('Preparing your QR code…')) ?></span>
            </div>
            <p><?= esc(app_translate('If scanning is unavailable, enter this setup key manually:')) ?> <code><?= esc($securitySetupSecret) ?></code></p>
            <form method="post" action="<?= esc(app_url('account', ['section' => 'security'])) ?>" class="form-grid">
                <?= csrf_field() ?><input type="hidden" name="two_factor_action" value="enable">
                <label class="full"><span><?= esc(app_translate('6-digit code from your authenticator app')) ?></span><input name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required <?= $securityLockSeconds > 0 ? 'disabled' : '' ?>></label>
                <button class="button primary" type="submit" <?= $securityLockSeconds > 0 ? 'disabled' : '' ?>><?= esc(app_translate('Verify and enable')) ?></button>
            </form>
        <?php endif; ?>
    </div><?php elseif ($activeAccountSection === 'addresses'): ?><div class="form-card">
        <h2><?= esc(app_translate('Saved addresses')) ?></h2>
        <?php if ($addressError): ?><p class="form-error" role="alert"><?= esc(app_translate($addressError)) ?></p><?php endif; ?>
        <?php if ($addressSuccess): ?><p class="form-success" role="status"><?= esc(app_translate($addressSuccess)) ?></p><?php endif; ?>
        <?php if ($addresses): ?><div class="saved-address-list"><?php foreach ($addresses as $address): ?>
            <article class="saved-address">
                <strong><?= esc($address['full_name']) ?> · <?= esc(app_translate(ucfirst((string)$address['address_type']))) ?><?= (int)$address['is_default'] === 1 ? ' · ' . esc(app_translate('Default')) : '' ?></strong>
                <p><?= esc($address['address_line1']) ?><?= $address['address_line2'] ? ', ' . esc($address['address_line2']) : '' ?><br><?= esc($address['city']) ?>, <?= esc($address['state']) ?> <?= esc($address['pincode']) ?><br><?= esc($address['mobile']) ?></p>
                <?php if ((int)$address['is_default'] !== 1): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="address_action" value="default"><input type="hidden" name="address_id" value="<?= (int)$address['id'] ?>"><button type="submit"><?= esc(app_translate('Make default')) ?></button></form><?php endif; ?>
                <details><summary><?= esc(app_translate('Edit address')) ?></summary>
                    <form method="post" class="form-grid">
                        <?= csrf_field() ?>
                        <input type="hidden" name="address_action" value="edit">
                        <input type="hidden" name="address_id" value="<?= (int)$address['id'] ?>">
                        <label><span><?= esc(app_translate('Type')) ?></span><select name="address_type"><option value="home" <?= $address['address_type'] === 'home' ? 'selected' : '' ?>><?= esc(app_translate('Home')) ?></option><option value="work" <?= $address['address_type'] === 'work' ? 'selected' : '' ?>><?= esc(app_translate('Work')) ?></option><option value="other" <?= $address['address_type'] === 'other' ? 'selected' : '' ?>><?= esc(app_translate('Other')) ?></option></select></label>
                        <label><span><?= esc(app_translate('Recipient name')) ?></span><input name="full_name" maxlength="120" value="<?= esc($address['full_name']) ?>" required></label>
                        <label><span><?= esc(app_translate('Mobile')) ?></span><input name="address_mobile" type="tel" pattern="[0-9]{10}" value="<?= esc($address['mobile']) ?>" required></label>
                        <label><span><?= esc(app_translate('PIN code')) ?></span><input name="address_pincode" inputmode="numeric" pattern="[0-9]{6}" value="<?= esc($address['pincode']) ?>" required></label>
                        <label class="full"><span><?= esc(app_translate('Address line 1')) ?></span><input name="address_line1" maxlength="255" value="<?= esc($address['address_line1']) ?>" required></label>
                        <label class="full"><span><?= esc(app_translate('Address line 2')) ?></span><input name="address_line2" maxlength="255" value="<?= esc($address['address_line2'] ?? '') ?>"></label>
                        <label><span><?= esc(app_translate('City')) ?></span><input name="city" maxlength="100" value="<?= esc($address['city']) ?>" required></label>
                        <label><span><?= esc(app_translate('State')) ?></span><input name="state" maxlength="100" value="<?= esc($address['state']) ?>" required></label>
                        <?php if ((int)$address['is_default'] !== 1): ?><label class="full default-address-checkbox"><input type="checkbox" name="is_default" value="1"><span><?= esc(app_translate('Make this the default address')) ?></span></label><?php endif; ?>
                        <button class="button primary" type="submit"><?= esc(app_translate('Save address changes')) ?></button>
                    </form>
                </details>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="address_action" value="delete"><input type="hidden" name="address_id" value="<?= (int)$address['id'] ?>"><button type="submit" data-confirm="<?= esc(app_translate('Remove this saved address?')) ?>"><?= esc(app_translate('Remove')) ?></button></form>
            </article>
        <?php endforeach; ?></div><?php else: ?><p><?= esc(app_translate('No saved addresses yet.')) ?></p><?php endif; ?>
        <h3><?= esc(app_translate('Add an address')) ?></h3>
        <form method="post" class="form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="address_action" value="add">
            <label><span><?= esc(app_translate('Type')) ?></span><select name="address_type"><option value="home"><?= esc(app_translate('Home')) ?></option><option value="work"><?= esc(app_translate('Work')) ?></option><option value="other"><?= esc(app_translate('Other')) ?></option></select></label>
            <label><span><?= esc(app_translate('Recipient name')) ?></span><input name="full_name" maxlength="120" required></label>
            <label><span><?= esc(app_translate('Mobile')) ?></span><input name="address_mobile" type="tel" pattern="[0-9]{10}" required></label>
            <label><span><?= esc(app_translate('PIN code')) ?></span><input name="address_pincode" pattern="[0-9]{6}" required></label>
            <label class="full"><span><?= esc(app_translate('Address line 1')) ?></span><input name="address_line1" maxlength="255" required></label>
            <label class="full"><span><?= esc(app_translate('Address line 2')) ?></span><input name="address_line2" maxlength="255"></label>
            <label><span><?= esc(app_translate('City')) ?></span><input name="city" maxlength="100" required></label>
            <label><span><?= esc(app_translate('State')) ?></span><input name="state" maxlength="100" required></label>
            <label class="full default-address-checkbox"><input type="checkbox" name="is_default" value="1"><span><?= esc(app_translate('Save as default address')) ?></span></label>
            <button class="button primary" type="submit"><?= esc(app_translate('Save address')) ?></button>
        </form>
    </div><?php elseif ($activeAccountSection === 'notifications'): ?><div class="form-card">
        <h2><?= esc(app_translate('Notification preferences')) ?></h2>
        <p><?= esc(app_translate('Choose whether to receive order-status updates by email. Account security and payment-service messages are not controlled by this setting.')) ?></p>
        <?php if ($notificationError): ?><p class="form-error" role="alert"><?= esc(app_translate($notificationError)) ?></p><?php endif; ?>
        <?php if ($notificationSuccess): ?><p class="form-success" role="status"><?= esc(app_translate($notificationSuccess)) ?></p><?php endif; ?>
        <form method="post" action="<?= esc(app_url('account', ['section' => 'notifications'])) ?>" class="form-grid">
            <?= csrf_field() ?><input type="hidden" name="notification_action" value="save">
            <label class="full"><span><input type="checkbox" name="order_email_enabled" value="1" <?= $orderEmailsEnabled === 1 ? 'checked' : '' ?> <?= $notificationError !== '' ? 'disabled' : '' ?>> <?= esc(app_translate('Email me when an order status changes')) ?></span></label>
            <button class="button primary" type="submit" <?= $notificationError !== '' ? 'disabled' : '' ?>><?= esc(app_translate('Save preferences')) ?></button>
        </form>
    </div><?php elseif ($activeAccountSection === 'privacy'): ?><div class="form-card">
        <h2><?= esc(app_translate('Delete account')) ?></h2>
        <p><?= esc(app_translate('This permanently removes profile contact details and personal data, blocks account access, revokes sessions, and removes saved addresses, cart, wishlist and seller bank details where applicable. Order, invoice, payment and support records are retained for legal and dispute history.')) ?></p>
        <?php if ($privacyError): ?><p class="form-error" role="alert"><?= esc(app_translate($privacyError)) ?></p><?php endif; ?>
        <form method="post" class="form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="delete_account" value="1">
            <label class="full"><span><?= esc(app_translate('Current password')) ?></span><input name="delete_password" type="password" autocomplete="current-password" required></label>
            <label class="full"><span><?= esc(app_translate('Type DELETE to confirm')) ?></span><input name="delete_confirmation" maxlength="6" pattern="DELETE" required></label>
            <button class="button ghost" type="submit" data-confirm="<?= esc(app_translate('Permanently delete this customer account and revoke all sessions?')) ?>"><?= esc(app_translate('Delete account')) ?></button>
        </form>
    </div><?php endif; ?></div>
</div></section>
