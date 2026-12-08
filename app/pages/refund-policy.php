<?php $business = business_profile(); ?>
<section class="page-head">
    <div class="container"><p class="section-label">Legal</p><h1>Cancellation &amp; Refund Policy</h1></div>
</section>
<section class="section">
    <article class="container policy-copy">
        <h2>Order cancellation</h2>
        <p>You may request cancellation before dispatch by contacting <a href="mailto:<?= esc($business['email']) ?>"><?= esc($business['email']) ?></a> or <a href="tel:<?= esc($business['phone']) ?>"><?= esc($business['phone']) ?></a> with your order number. An order cannot be cancelled after dispatch, except where applicable law requires otherwise.</p>
        <h2>Rejected or unserviceable orders</h2>
        <p>If an order cannot be delivered because of an incorrect address, an unserviceable PIN code or repeated failed delivery attempts, we may cancel it. Any eligible online payment refund will follow the process and timelines below.</p>
        <h2>Damaged, wrong or missing items</h2>
        <p>Contact us within 24 hours of delivery if an item is defective, damaged, expired, incorrect or missing. Include the order number and clear photographs, and retain the item and packaging where practical so we can verify the issue.</p>
        <h2>When a return or refund is available</h2>
        <p>Returns or refunds are considered for verified defective, damaged, expired, incorrect or missing items, subject to applicable law. A correct, undamaged product is not eligible for cancellation, return or refund solely because the customer changed their mind. This policy does not limit any consumer rights or remedies that cannot legally be excluded.</p>
        <h2>Refunds</h2>
        <p>When a refund is approved, it will be initiated within 15 to 45 calendar days, or sooner if applicable law requires. Refunds are sent to the original payment method unless another method is agreed with the customer. The time for the funds to appear may depend on the bank or payment provider.</p>
        <h2>Domestic service</h2>
        <p>We currently accept orders for delivery within India only, subject to PIN code serviceability. International shipping is not available.</p>
        <h2>Cash on delivery</h2>
        <p>Cancelled or refused COD orders do not require a digital refund. Any separate fee or charge, if introduced, will be displayed before checkout.</p>
        <h2>Seller orders</h2>
        <p>Marketplace seller cancellations or refunds follow this policy and applicable law. Requests are reviewed against product condition, delivery status and available evidence.</p>
        <h2>Contact</h2>
        <p><strong>Business name:</strong> <?= esc($business['name']) ?> (<?= esc($business['brand']) ?>)</p>
        <p><strong>Business address:</strong> <?= esc($business['address']) ?></p>
        <p><strong>Business phone:</strong> <a href="tel:<?= esc($business['phone']) ?>"><?= esc($business['phone']) ?></a></p>
        <p><strong>Business email:</strong> <a href="mailto:<?= esc($business['email']) ?>"><?= esc($business['email']) ?></a></p>
        <p><strong>GSTIN:</strong> <?= esc($business['gstin']) ?></p>
    </article>
</section>
