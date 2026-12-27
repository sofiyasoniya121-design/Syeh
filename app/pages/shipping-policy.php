<?php $business = business_profile(); $contentBlocks = site_content_public_blocks($pdo, 'shipping-policy'); ?>
<section class="page-head">
    <div class="container"><p class="section-label">Legal</p><h1>Shipping Policy</h1></div>
</section>
<section class="section">
    <article class="container policy-copy">
        <?php if ($contentBlocks === null): ?>
        <h2>Dispatch time</h2>
        <p>Orders are dispatched within 3 working days after we receive the order.</p>
        <h2>Transit and delivery time</h2>
        <p>Delivery takes 7 to 15 working days after dispatch. Delivery is subject to product availability, PIN code serviceability and courier operations. We currently accept orders for delivery within India only.</p>
        <h2>Cancellation after dispatch</h2>
        <p>Once an order or product has been dispatched, it cannot be cancelled. If a product arrives wrong or damaged, check the <a href="<?= esc(app_url('return-policy')) ?>">Return Policy</a>. Returns are limited to products whose product page or description expressly states that they are return-eligible.</p>
        <h2>Before ordering</h2>
        <p>Please read our <a href="<?= esc(app_url('terms')) ?>">Terms &amp; Conditions</a>, <a href="<?= esc(app_url('privacy-policy')) ?>">Privacy Policy</a>, <a href="<?= esc(app_url('cancellation-policy')) ?>">Cancellation Policy</a>, <a href="<?= esc(app_url('return-policy')) ?>">Return Policy</a> and <a href="<?= esc(app_url('refund-policy')) ?>">Refund Policy</a> before placing an order.</p>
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
