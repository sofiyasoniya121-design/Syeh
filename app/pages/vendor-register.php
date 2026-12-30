<?php
$sellerContentBlocks = site_content_public_blocks($pdo, 'vendor-register');
$sellerContentHtml = is_array($sellerContentBlocks) ? site_content_blocks_html($sellerContentBlocks) : '';
$success = '';
$error = '';
$vendorApplication = null;
if (($_POST['vendor_register'] ?? '') === '1') {
    require_csrf();
    if (!$user) {
        $error = 'Please sign in or create an account before submitting a seller application.';
    } else {
        $ownerName = trim((string)($_POST['owner_name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $phone = preg_replace('/\D/', '', (string)($_POST['phone'] ?? ''));
        $shopName = trim((string)($_POST['shop_name'] ?? ''));
        $gstin = strtoupper(trim((string)($_POST['gstin'] ?? '')));
        $pan = strtoupper(trim((string)($_POST['pan'] ?? '')));
        $address = trim((string)($_POST['address'] ?? ''));

        if ($ownerName === '' || strlen($ownerName) > 120 || $shopName === '' || strlen($shopName) > 160 || $address === '' || strlen($address) > 10000 || strlen($phone) !== 10 || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL) || $gstin === '') {
            $error = 'Enter a shop name, owner name, valid email, 10-digit mobile number, store address, and GSTIN.';
        } elseif ($pan !== '' && !preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', $pan)) {
            $error = 'Enter a valid PAN or leave the field blank.';
        } elseif (!preg_match('/^[0-9A-Z]{15}$/', $gstin)) {
            $error = 'Enter a valid 15-character GSTIN.';
        } else {
            $pdo->beginTransaction();
            try {
                $existingVendor = $pdo->prepare('SELECT id FROM vendors WHERE user_id=? LIMIT 1');
                $existingVendor->execute([(int)$user['id']]);
                if ($existingVendor->fetchColumn()) {
                    throw new InvalidArgumentException('A seller application already exists for this account.');
                }
                $role = strtolower((string)($user['role'] ?? ''));
                if (!in_array($role, ['customer', 'seller'], true)) {
                    throw new InvalidArgumentException('This account type cannot submit a seller application.');
                }
                $emailChanged = strtolower((string)($user['email'] ?? '')) !== strtolower($email);
                $mobileChanged = (string)($user['mobile'] ?? '') !== $phone;
                $updateUser = $pdo->prepare("UPDATE users SET name=?,email=?,mobile=?,email_verified=?,mobile_verified=?,role=CASE WHEN role='customer' THEN 'seller' ELSE role END WHERE id=? AND role IN ('customer','seller')");
                $updateUser->execute([
                    $ownerName,
                    $email,
                    $phone,
                    $emailChanged ? 0 : (int)($user['email_verified'] ?? 0),
                    $mobileChanged ? 0 : (int)($user['mobile_verified'] ?? 0),
                    (int)$user['id'],
                ]);
                $insertVendor = $pdo->prepare('INSERT INTO vendors (user_id,shop_name,gstin,pan,phone,address,status) VALUES (?,?,?,?,?,?,\'pending\')');
                $insertVendor->execute([(int)$user['id'], $shopName, $gstin ?: null, $pan ?: null, $phone, $address]);
                $updateRole = $pdo->prepare("UPDATE users SET role='seller' WHERE id=? AND role='customer'");
                $updateRole->execute([(int)$user['id']]);
                $pdo->commit();
                $success = 'Seller application received. It will be reviewed before activation.';
            } catch (InvalidArgumentException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = $e->getMessage();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Seller application submission failed: ' . $e->getMessage());
                $error = 'We could not submit your application. Please try again.';
            }
        }
    }
}
if ($user && in_array((string)($user['role'] ?? ''), ['customer', 'seller'], true)) {
    $applicationQuery = $pdo->prepare('SELECT shop_name,status FROM vendors WHERE user_id=? LIMIT 1');
    $applicationQuery->execute([(int)$user['id']]);
    $vendorApplication = $applicationQuery->fetch(PDO::FETCH_ASSOC) ?: null;
}
?>
<section class="page-head"><div class="container"><p class="section-label"><?= esc(app_translate('Seller registration')) ?></p><h1><?= esc(app_translate('Open your grocery store')) ?></h1></div></section>
<?php if ($sellerContentHtml !== ''): ?>
<section class="section seller-content-blocks">
    <div class="container"><?= $sellerContentHtml ?></div>
</section>
<?php endif; ?>
<section class="section"><div class="container vendor-grid">
    <div class="form-card">
        <h2><?= esc(app_translate('Shop and owner details')) ?></h2>
        <?php if ($success): ?><p class="form-success" role="status"><?= esc(app_translate($success)) ?></p><?php endif; ?>
        <?php if ($error): ?><p class="form-error" role="alert"><?= esc(app_translate($error)) ?></p><?php endif; ?>
        <?php if (!$user): ?>
            <p><?= esc(app_translate('Step 1: sign in or create a customer account. After sign-in, you will return here to submit your seller application.')) ?></p>
            <a class="button primary" href="<?= esc(app_url('login', ['next' => 'seller'])) ?>"><?= esc(app_translate('Sign in')) ?></a>
            <a class="button ghost" href="<?= esc(app_url('register', ['next' => 'seller'])) ?>"><?= esc(app_translate('Create account')) ?></a>
        <?php elseif (in_array((string)($user['role'] ?? ''), admin_panel_roles(), true)): ?>
            <p><?= esc(app_translate('An Admin or Staff account cannot also be used as a seller account. Create a separate account with a different email address to apply.')) ?></p>
            <a class="button primary" href="<?= esc(app_url('register', ['next' => 'seller'])) ?>"><?= esc(app_translate('Create separate seller account')) ?></a>
        <?php elseif ($vendorApplication): ?>
            <p><strong><?= esc($vendorApplication['shop_name']) ?></strong> — <?= esc(app_translate('application status:')) ?> <strong><?= esc(app_translate(ucfirst((string)$vendorApplication['status']))) ?></strong></p>
            <?php if ($vendorApplication['status'] === 'pending'): ?>
                <p><?= esc(app_translate('Your application is awaiting administrator approval. Product listings are available after approval.')) ?></p>
                <a class="button primary" href="<?= esc(app_url('seller-dashboard')) ?>"><?= esc(app_translate('View application status')) ?></a>
            <?php elseif ($vendorApplication['status'] === 'approved'): ?>
                <p><?= esc(app_translate('Your store is approved. Open your seller dashboard to add products and manage orders.')) ?></p>
                <a class="button primary" href="<?= esc(app_url('seller-dashboard')) ?>"><?= esc(app_translate('Open seller dashboard')) ?></a>
            <?php else: ?>
                <p><?= esc(app_translate('Please contact support about this application before submitting another one.')) ?></p>
            <?php endif; ?>
        <?php else: ?>
        <p><?= esc(app_translate('Complete every required field, including GSTIN. Applications are reviewed before product listing is enabled.')) ?></p>
        <form method="post" class="form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="vendor_register" value="1">
            <label><span><?= esc(app_translate('Shop name')) ?></span><input name="shop_name" required></label>
            <label><span><?= esc(app_translate('Owner name')) ?></span><input name="owner_name" required></label>
            <label><span><?= esc(app_translate('Mobile number')) ?></span><input name="phone" type="tel" pattern="[0-9]{10}" required></label>
            <label><span><?= esc(app_translate('Email')) ?></span><input name="email" type="email" required></label>
            <label><span><?= esc(app_translate('GSTIN')) ?></span><input name="gstin" maxlength="15" pattern="[0-9A-Za-z]{15}" title="<?= esc(app_translate('Enter a valid 15-character GSTIN')) ?>" required></label>
            <label><span><?= esc(app_translate('PAN (optional)')) ?></span><input name="pan" maxlength="10"></label>
            <label class="full"><span><?= esc(app_translate('Store address')) ?></span><textarea name="address" rows="4" required></textarea></label>
            <button class="button primary full" type="submit"><?= esc(app_translate('Submit seller application')) ?></button>
        </form>
        <?php endif; ?>
    </div>
    <aside class="seller-benefits"><h2><?= esc(app_translate('Sell across India')) ?></h2><ul><li><?= esc(app_translate('Own vendor dashboard')) ?></li><li><?= esc(app_translate('Manage stock and prices')) ?></li><li><?= esc(app_translate('Receive customer orders')) ?></li><li><?= esc(app_translate('Flexible payment settlement')) ?></li></ul></aside>
</div></section>
