<?php $business = business_profile(); $contentBlocks = site_content_public_blocks($pdo, 'privacy-policy'); ?>
<section class="page-head">
    <div class="container"><p class="section-label">Legal</p><h1>Privacy Policy</h1></div>
</section>
<section class="section">
    <article class="container policy-copy">
        <?php if ($contentBlocks === null): ?>
        <p>Alien Enterprise respects the privacy of our customers, sellers and visitors.</p>
        <h2>Information we collect</h2>
        <p>We may collect name, email address, mobile number, delivery address, PIN code, order details, payment status, support requests and messages, and account activity when you use our website or services.</p>
        <h2>How we use information</h2>
        <p>Information is used to process orders, deliver products, verify accounts, prevent fraud, manage support tickets and replies, communicate order updates and improve the website.</p>
        <h2>Payments</h2>
        <p>Payment credentials are handled by approved payment providers. Alien Enterprise does not intentionally store complete card or payment credentials on this website.</p>
        <h2>Sharing</h2>
        <p>We may share necessary order and delivery information with sellers, courier partners and payment providers required to fulfil an order or comply with law.</p>
        <h2>Security</h2>
        <p>We use reasonable administrative and technical safeguards. No internet transmission or storage system is completely risk-free.</p>
        <h2>Cookies</h2>
        <p>Cookies may be used for authentication, cart storage, security and website functionality.</p>
        <h2>Your choices</h2>
        <p>You may request correction or deletion of personal information, subject to legal, fraud-prevention and transaction-record requirements. Contact <a href="mailto:<?= esc($business['email']) ?>"><?= esc($business['email']) ?></a>.</p>
        <h2>Contact</h2>
        <p><strong>Business name:</strong> <?= esc($business['name']) ?> (<?= esc($business['brand']) ?>)</p>
        <p><strong>Business address:</strong> <?= esc($business['address']) ?></p>
        <p><strong>Business phone:</strong> <a href="tel:<?= esc($business['phone']) ?>"><?= esc($business['phone']) ?></a></p>
        <p><strong>Business email:</strong> <a href="mailto:<?= esc($business['email']) ?>"><?= esc($business['email']) ?></a></p>
        <p><strong>GSTIN:</strong> <?= esc($business['gstin']) ?></p>
        <p><small>Effective date: <?= date('F j, Y') ?></small></p>
        <?php else: ?>
        <?= site_content_blocks_html($contentBlocks) ?>
        <h2>Contact</h2>
        <p><strong>Business name:</strong> <?= esc($business['name']) ?> (<?= esc($business['brand']) ?>)</p>
        <p><strong>Business address:</strong> <?= esc($business['address']) ?></p>
        <p><strong>Business phone:</strong> <a href="tel:<?= esc($business['phone']) ?>"><?= esc($business['phone']) ?></a></p>
        <p><strong>Business email:</strong> <a href="mailto:<?= esc($business['email']) ?>"><?= esc($business['email']) ?></a></p>
        <p><strong>GSTIN:</strong> <?= esc($business['gstin']) ?></p>
        <p><small>Effective date: <?= date('F j, Y') ?></small></p>
        <?php endif; ?>
    </article>
</section>
