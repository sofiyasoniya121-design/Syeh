<?php $business = business_profile(); $contentBlocks = site_content_public_blocks($pdo, 'refund-policy'); ?>
<section class="page-head">
    <div class="container"><p class="section-label">Legal</p><h1>Refund Policy</h1></div>
</section>
<section class="section">
    <article class="container policy-copy">
        <?php if ($contentBlocks === null): ?>
        <p>This policy explains how refunds are handled after an eligible return or order issue. Please read the <a href="<?= esc(app_url('return-policy')) ?>">Return Policy</a> and <a href="<?= esc(app_url('cancellation-policy')) ?>">Cancellation Policy</a> before ordering.</p>
        <h2>Refund eligibility</h2>
        <p>A refund may be considered after a return request for a wrong or damaged product is approved under the Return Policy. Product-specific return terms apply only when the product page or description expressly states that the item is return-eligible. Refunds may also be considered where an order is cancelled before dispatch or cannot be delivered, subject to applicable law and verification.</p>
        <h2>Refund timing and method</h2>
        <p>When a refund is approved, it will be initiated within 15 to 45 calendar days, or sooner if applicable law requires. Refunds are sent to the original payment method unless another method is agreed with the customer. The time for funds to appear may depend on the bank or payment provider.</p>
        <h2>Cash on delivery</h2>
        <p>For an approved refund on a cash-on-delivery order, contact customer support with your order number so the refund method can be confirmed. Any separate fee or charge will be shown before checkout.</p>
        <h2>Domestic orders</h2>
        <p>We currently accept orders for delivery within India only, subject to PIN code serviceability. International shipping is not available. See our <a href="<?= esc(app_url('shipping-policy')) ?>">Shipping Policy</a> for dispatch and delivery timelines.</p>
        <h2>Before ordering</h2>
        <p>Please review our <a href="<?= esc(app_url('terms')) ?>">Terms &amp; Conditions</a>, <a href="<?= esc(app_url('privacy-policy')) ?>">Privacy Policy</a>, <a href="<?= esc(app_url('cancellation-policy')) ?>">Cancellation Policy</a>, <a href="<?= esc(app_url('return-policy')) ?>">Return Policy</a> and <a href="<?= esc(app_url('shipping-policy')) ?>">Shipping Policy</a>.</p>
        <h2>Contact</h2>
        <p><strong>Business name:</strong> <?= esc($business['name']) ?> (<?= esc($business['brand']) ?>)</p>
        <p><strong>Business address:</strong> <?= esc($business['address']) ?></p>
        <p><strong>Business phone:</strong> <a href="tel:<?= esc($business['phone']) ?>"><?= esc($business['phone']) ?></a></p>
        <p><strong>Business email:</strong> <a href="mailto:<?= esc($business['email']) ?>"><?= esc($business['email']) ?></a></p>
        <p><strong>GSTIN:</strong> <?= esc($business['gstin']) ?></p>
        <?php else: ?>
        <?= site_content_blocks_html($contentBlocks) ?>
        <h2>Contact</h2>
        <p><strong>Business name:</strong> <?= esc($business['name']) ?> (<?= esc($business['brand']) ?>)</p>
        <p><strong>Business address:</strong> <?= esc($business['address']) ?></p>
        <p><strong>Business phone:</strong> <a href="tel:<?= esc($business['phone']) ?>"><?= esc($business['phone']) ?></a></p>
        <p><strong>Business email:</strong> <a href="mailto:<?= esc($business['email']) ?>"><?= esc($business['email']) ?></a></p>
        <p><strong>GSTIN:</strong> <?= esc($business['gstin']) ?></p>
        <?php endif; ?>
    </article>
</section>
