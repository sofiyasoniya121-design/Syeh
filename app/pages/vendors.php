<?php
$vendors = [];
$vendorsError = '';
try {
    $stmt = $pdo->query("SELECT v.id,v.shop_name,v.shop_description,v.city,v.state,COUNT(p.id) AS product_count FROM vendors v LEFT JOIN products p ON p.vendor_id=v.id AND p.status='approved' AND p.deleted_at IS NULL WHERE v.status='approved' GROUP BY v.id,v.shop_name,v.shop_description,v.city,v.state ORDER BY v.shop_name");
    $vendors = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('Seller directory lookup failed: ' . $e->getMessage());
    $vendorsError = 'The seller directory is temporarily unavailable.';
}
?>
<section class="page-head"><div class="container"><p class="section-label">Seller network</p><h1>Trusted sellers</h1></div></section>
<section class="section"><div class="container">
    <?php if ($vendorsError): ?>
        <p class="form-error" role="alert"><?= esc($vendorsError) ?></p>
    <?php elseif (!$vendors): ?>
        <div class="empty-state"><h2>No approved sellers yet</h2><p>Approved local sellers will appear here.</p><a class="button primary" href="<?= esc(app_url('vendor-register')) ?>">Become a seller</a></div>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($vendors as $vendor): ?>
                <article class="product-card">
                    <p class="product-category">Approved seller</p>
                    <h2><?= esc($vendor['shop_name']) ?></h2>
                    <p><?= esc($vendor['shop_description'] ?: 'Local grocery seller') ?></p>
                    <?php if ($vendor['city'] || $vendor['state']): ?><p class="unit"><?= esc(implode(', ', array_filter([$vendor['city'], $vendor['state']]))) ?></p><?php endif; ?>
                    <p class="unit"><?= (int)$vendor['product_count'] ?> approved products</p>
                    <a class="button primary" href="<?= esc(app_url('shop', ['seller' => (int)$vendor['id']])) ?>">Shop this seller</a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div></section>
