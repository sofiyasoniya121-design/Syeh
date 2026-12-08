<?php $business = business_profile(); ?>
<section class="page-head">
    <div class="container"><p class="section-label">Legal</p><h1>Terms &amp; Conditions</h1></div>
</section>
<section class="section">
    <article class="container policy-copy">
        <p>By accessing or purchasing from Alien Enterprise, you agree to these Terms &amp; Conditions.</p>
        <h2>Account</h2>
        <p>You must provide accurate account, delivery and contact information. You are responsible for activity performed through your account.</p>
        <h2>Marketplace</h2>
        <p>Alien Enterprise may list products sold by registered sellers. Seller details, product descriptions, availability and fulfilment responsibilities are displayed through the marketplace.</p>
        <h2>Orders</h2>
        <p>Placing an order is an offer to purchase. An order is accepted only after confirmation. We may cancel or refuse an order for fraud prevention, stock issues, incorrect pricing, delivery restrictions or other reasonable reasons.</p>
        <h2>Pricing and payment</h2>
        <p>Prices are shown in Indian rupees and may change before checkout. Available payment methods include approved online gateways and cash on delivery where offered.</p>
        <h2>Delivery</h2>
        <p>We currently accept domestic orders within India only. Delivery is subject to product availability, PIN code serviceability and courier operations. We do not offer international shipping, and estimated delivery timelines are not guaranteed.</p>
        <h2>Cancellation, returns and refunds</h2>
        <p>Customer cancellation is not available after an order has been dispatched, except where applicable law provides otherwise. Returns or refunds are considered for eligible defective, damaged, expired, incorrect or missing items; a correct, undamaged product is not returnable solely because the customer changed their mind. See our <a href="<?= esc(app_url('refund-policy')) ?>">Cancellation &amp; Refund Policy</a>. Nothing in these terms limits rights that cannot be excluded under applicable law.</p>
        <h2>Seller conduct</h2>
        <p>Sellers must provide accurate products, lawful descriptions, genuine stock, GST information where applicable and compliant fulfilment.</p>
        <h2>Prohibited use</h2>
        <p>You must not misuse the website, interfere with security, submit unlawful content or use products for prohibited purposes.</p>
        <h2>Limitation</h2>
        <p>To the extent permitted by law, Alien Enterprise is not responsible for losses caused by circumstances outside reasonable control or incorrect information supplied by users or third-party service providers.</p>
        <h2>Contact</h2>
        <p><strong>Business name:</strong> <?= esc($business['name']) ?> (<?= esc($business['brand']) ?>)</p>
        <p><strong>Business address:</strong> <?= esc($business['address']) ?></p>
        <p><strong>Business phone:</strong> <a href="tel:<?= esc($business['phone']) ?>"><?= esc($business['phone']) ?></a></p>
        <p><strong>Business email:</strong> <a href="mailto:<?= esc($business['email']) ?>"><?= esc($business['email']) ?></a></p>
        <p><strong>GSTIN:</strong> <?= esc($business['gstin']) ?></p>
    </article>
</section>
