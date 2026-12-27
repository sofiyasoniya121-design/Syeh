<?php
$business = business_profile();
$contactBlocks = null;
if ($pdo instanceof PDO) {
    try {
        $contactBlocks = site_content_blocks_for_page($pdo, 'contact');
    } catch (Throwable $e) {
        error_log('Contact page content could not be loaded: ' . $e->getMessage());
    }
}
$contactSuccess = '';
$contactError = '';
$now = time();
$contactAttempts = $_SESSION['contact_attempts'] ?? ['count' => 0, 'started_at' => $now];
if (!is_array($contactAttempts)
    || !isset($contactAttempts['count'], $contactAttempts['started_at'])
    || $now - (int)$contactAttempts['started_at'] >= 900) {
    $contactAttempts = ['count' => 0, 'started_at' => $now];
}

if (($_POST['contact_submit'] ?? '') === '1') {
    require_csrf();
    $contactAttempts['count'] = (int)$contactAttempts['count'] + 1;
    $_SESSION['contact_attempts'] = $contactAttempts;
    if ((int)$contactAttempts['count'] > 5) {
        $contactError = 'Too many inquiries. Please wait 15 minutes or contact support directly.';
    } elseif (trim((string)($_POST['website'] ?? '')) !== '') {
        $contactError = 'Unable to submit this inquiry. Please contact support directly.';
    } else {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $mobile = preg_replace('/\D/', '', (string)($_POST['phone'] ?? ''));
        $message = trim((string)($_POST['message'] ?? ''));
        if ($name === '' || strlen($name) > 120 || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($mobile) !== 10 || $message === '' || strlen($message) > 5000) {
            $contactError = 'Enter your name, a valid email, a 10-digit phone number, and a message.';
        } else {
            try {
                $pdo = db();
                $stmt = $pdo->prepare('INSERT INTO contact_inquiries (name,email,mobile,subject,message) VALUES (?,?,?,?,?)');
                $stmt->execute([$name, $email, $mobile, 'General Inquiry', $message]);
                if (email_delivery_configured()) {
                    $notification = "A new contact inquiry was received.\n\n"
                        . "Name: {$name}\nEmail: {$email}\nPhone: {$mobile}\n\n"
                        . "Message:\n{$message}";
                    if (!send_email_message(env_value('MAIL_USERNAME'), 'New Alien Enterprise contact inquiry', $notification)) {
                        error_log('Contact inquiry email notification failed after the inquiry was saved.');
                    }
                }
                $contactSuccess = 'Thank you. Your inquiry has been received.';
            } catch (Throwable $e) {
                error_log('Contact inquiry submission failed: ' . $e->getMessage());
                $contactError = 'We could not save your inquiry. Please try again or contact support directly.';
            }
        }
    }
}
?>
<section class="page-head">
    <div class="container"><p class="section-label">Contact us</p><h1>We are here to help</h1></div>
</section>
<section class="section">
    <div class="container contact-grid-page">
        <div class="form-card">
            <p><strong>Business name:</strong> <?= esc($business['name']) ?></p>
            <p><strong>Phone:</strong> <a href="tel:<?= esc($business['phone']) ?>"><?= esc($business['phone']) ?></a></p>
            <p><strong>Email:</strong> <a href="mailto:<?= esc($business['email']) ?>"><?= esc($business['email']) ?></a></p>
            <p><strong>Address:</strong> <?= esc($business['address']) ?></p>
            <p><strong>GSTIN:</strong> <?= esc($business['gstin']) ?></p>
            <p><strong>Business certificate:</strong> <a href="<?= esc(app_base() . 'assets/documents/certificate-128424375.pdf') ?>" target="_blank" rel="noopener">View certificate (PDF)</a></p>
            <hr>
            <?php if ($contactSuccess): ?><p class="form-success" role="status"><?= esc($contactSuccess) ?></p><?php endif; ?>
            <?php if ($contactError): ?><p class="form-error" role="alert"><?= esc($contactError) ?></p><?php endif; ?>
            <?php if ($contactBlocks === null): ?>
                <p>For order, delivery, payment or seller support, contact us during business hours and include your order number or registered mobile number.</p>
                <p>We currently support domestic orders within India only, subject to PIN code serviceability.</p>
            <?php else: ?>
                <?php foreach ($contactBlocks as $block): ?>
                    <?php if ((int)$block['is_visible'] !== 1) { continue; } ?>
                    <?php if ($block['block_type'] === 'image'): ?>
                        <?php $imagePath = site_content_image_path((string)($block['image_path'] ?? '')); ?>
                        <?php if ($imagePath !== null && is_file($imagePath)): ?><figure><img src="<?= esc(rtrim(app_base(), '/') . $block['image_path']) ?>" alt="<?= esc($block['image_alt']) ?>" loading="lazy"></figure><?php endif; ?>
                    <?php else: ?>
                        <?php if ((string)$block['heading'] !== ''): ?><h2><?= esc($block['heading']) ?></h2><?php endif; ?>
                        <?php if ((string)$block['body'] !== ''): ?><p><?= nl2br(esc($block['body'])) ?></p><?php endif; ?>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endif; ?>
            <form class="form-grid" method="post" action="<?= esc(app_url('contact')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="contact_submit" value="1">
                <input type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" hidden>
                <label><span>Name</span><input name="name" required></label>
                <label><span>Phone</span><input name="phone" type="tel" pattern="[0-9]{10}" required></label>
                <label class="full"><span>Email</span><input name="email" type="email" required></label>
                <label class="full"><span>Message</span><textarea name="message" rows="4" required></textarea></label>
                <button class="button primary full" type="submit">Send inquiry</button>
            </form>
        </div>
    </div>
</section>
