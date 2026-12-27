<?php $business = business_profile(); $contentBlocks = site_content_public_blocks($pdo, 'cancellation-policy'); ?>
<section class="page-head">
    <div class="container"><p class="section-label">Legal</p><h1>Cancellation Policy</h1></div>
</section>
<section class="section">
    <article class="container policy-copy">
        <?php if ($contentBlocks === null): ?>
        <h2>Before dispatch</h2>
        <p>You may request cancellation before dispatch by contacting <a href="mailto:<?= esc($business['email']) ?>"><?= esc($business['email']) ?></a> or <a href="tel:<?= esc($business['phone']) ?>"><?= esc($business['phone']) ?></a> with your order number. A cancellation is effective only after we confirm it. Any approved payment refund follows our <a href="<?= esc(app_url('refund-policy')) ?>">Refund Policy</a>.</p>
        <h2>After dispatch</h2>
        <p>After an order or product has been dispatched, cancellation is not available. A wrong or damaged product may be submitted for return only when its product page or description expressly says that it is return-eligible. See the <a href="<?= esc(app_url('return-policy')) ?>">Return Policy</a>. Nothing in this policy limits rights that cannot be excluded under applicable law.</p>
        <h2>Before ordering</h2>
        <p>Please read our <a href="<?= esc(app_url('terms')) ?>">Terms &amp; Conditions</a>, <a href="<?= esc(app_url('privacy-policy')) ?>">Privacy Policy</a>, <a href="<?= esc(app_url('return-policy')) ?>">Return Policy</a> and <a href="<?= esc(app_url('shipping-policy')) ?>">Shipping Policy</a>.</p>
        <h2>Contact</h2>
        <p><strong>Business name:</strong> <?= esc($business['name']) ?> (<?= esc($business['brand']) ?>)</p>
        <p><strong>Business phone:</strong> <a href="tel:<?= esc($business['phone']) ?>"><?= esc($business['phone']) ?></a></p>
        <p><strong>Business email:</strong> <a href="mailto:<?= esc($business['email']) ?>"><?= esc($business['email']) ?></a></p>
        <?php else: ?>
        <?= site_content_blocks_html($contentBlocks) ?>
        <h2>Contact</h2>
        <p><strong>Business name:</strong> <?= esc($business['name']) ?> (<?= esc($business['brand']) ?>)</p>
        <p><strong>Business phone:</strong> <a href="tel:<?= esc($business['phone']) ?>"><?= esc($business['phone']) ?></a></p>
        <p><strong>Business email:</strong> <a href="mailto:<?= esc($business['email']) ?>"><?= esc($business['email']) ?></a></p>
        <?php endif; ?>
    </article>
</section>
