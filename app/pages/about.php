<?php
$business = business_profile();
$aboutBlocks = null;
if ($pdo instanceof PDO) {
    try {
        $aboutBlocks = site_content_blocks_for_page($pdo, 'about');
    } catch (Throwable $e) {
        error_log('About page content could not be loaded: ' . $e->getMessage());
    }
}
?>
<section class="page-head">
    <div class="container"><p class="section-label">About us</p><h1><?= esc($business['name']) ?></h1></div>
</section>
<section class="section">
    <div class="container about-copy">
        <?php if ($aboutBlocks === null): ?>
            <p><?= esc($business['name']) ?> operates the <?= esc($business['brand']) ?> grocery marketplace from <?= esc($business['address']) ?>.</p>
            <p>Our platform helps customers discover everyday grocery essentials from multiple sellers through a convenient, transparent shopping experience.</p>
            <p>We aim to support local and regional sellers while providing clear product information, secure payments, cash on delivery and reliable customer support.</p>
            <p>We currently accept orders for domestic delivery within India only, subject to PIN code serviceability. We do not offer international shipping.</p>
        <?php else: ?>
            <?php foreach ($aboutBlocks as $block): ?>
                <?php if ((int)$block['is_visible'] !== 1) { continue; } ?>
                <?php if ($block['block_type'] === 'image'): ?>
                    <?php $imagePath = site_content_image_path((string)($block['image_path'] ?? '')); ?>
                    <?php if ($imagePath !== null && is_file($imagePath)): ?><figure><img src="<?= esc(rtrim(app_base(), '/') . $block['image_path']) ?>" alt="<?= esc($block['image_alt']) ?>" loading="lazy"><?php if ((string)$block['heading'] !== ''): ?><figcaption><?= esc($block['heading']) ?></figcaption><?php endif; ?></figure><?php endif; ?>
                <?php else: ?>
                    <?php if ((string)$block['heading'] !== ''): ?><h2><?= esc($block['heading']) ?></h2><?php endif; ?>
                    <?php if ((string)$block['body'] !== ''): ?><p><?= nl2br(esc($block['body'])) ?></p><?php endif; ?>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
        <p><strong>Business phone:</strong> <a href="tel:<?= esc($business['phone']) ?>"><?= esc($business['phone']) ?></a></p>
        <p><strong>Business email:</strong> <a href="mailto:<?= esc($business['email']) ?>"><?= esc($business['email']) ?></a></p>
        <p><strong>GSTIN:</strong> <?= esc($business['gstin']) ?></p>
    </div>
</section>
