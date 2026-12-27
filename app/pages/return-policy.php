<?php $business = business_profile(); $contentBlocks = site_content_public_blocks($pdo, 'return-policy'); ?>
<section class="page-head">
    <div class="container"><p class="section-label">Legal</p><h1>Return Policy</h1></div>
</section>
<section class="section">
    <article class="container policy-copy">
        <?php if ($contentBlocks === null): ?>
        <h2>Eligible return requests</h2>
        <p>A return may be requested only when a product arrives wrong or damaged. The product page or description must expressly state that the product is return-eligible; any product-specific return terms apply only to the product identified there. Please read those terms carefully before ordering. This policy does not limit rights or remedies that cannot legally be excluded.</p>
        <h2>How to report an issue</h2>
        <p>Contact us within 24 hours of delivery with your order number, a description of the issue and clear photographs. Keep the product and packaging where practical so we can review the request. Please wait for return instructions before sending an item back.</p>
        <h2>Review and refunds</h2>
        <p>Return requests are reviewed against the product listing, delivery status and evidence provided. If a return is approved, any eligible refund is handled under our <a href="<?= esc(app_url('refund-policy')) ?>">Refund Policy</a>. A correct, undamaged product is not returnable solely because of a change of mind.</p>
        <h2>Before ordering</h2>
        <p>Please read our <a href="<?= esc(app_url('terms')) ?>">Terms &amp; Conditions</a>, <a href="<?= esc(app_url('privacy-policy')) ?>">Privacy Policy</a>, <a href="<?= esc(app_url('cancellation-policy')) ?>">Cancellation Policy</a> and <a href="<?= esc(app_url('shipping-policy')) ?>">Shipping Policy</a>. Review any return terms shown in the individual product page or description before purchase.</p>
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
