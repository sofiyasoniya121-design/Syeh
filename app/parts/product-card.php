<?php
require_once __DIR__ . '/../product-images.php';
$productUrl = rtrim(app_url('product'), '/') . '/' . rawurlencode((string)$product['slug']);
$productImage = product_image_details($product);
$productExpired = product_is_expired($product['expiry_date'] ?? null);
?>
<article class="product-card">
    <a class="product-image" href="<?= esc($productUrl) ?>">
        <?php if (empty($productImage['hidden'])): ?><img src="<?= esc($productImage['url']) ?>"<?= !empty($productImage['srcset']) ? ' srcset="' . esc($productImage['srcset']) . '" sizes="(max-width: 720px) 50vw, 320px"' : '' ?> alt="<?= esc(!empty($productImage['representative']) ? $product['category'] . ' representative image' : $product['name']) ?>" loading="lazy"><?php endif; ?>
        <?php if ((float)($product['mrp'] ?? 0) > (float)$product['price']): ?>
            <span class="discount"><?= (int)round((1 - $product['price']/$product['mrp']) * 100) ?>% off</span>
        <?php endif; ?>
        <?php if ((int)$product['stock'] < 1): ?>
            <span class="stock-badge stock-out">Out of stock</span>
        <?php elseif ((int)$product['stock'] <= 5): ?>
            <span class="stock-badge stock-low">Only <?= (int)$product['stock'] ?> left</span>
        <?php endif; ?>
        <?php if ($productExpired): ?><span class="stock-badge stock-out">Expired</span><?php endif; ?>
    </a>
    <?php require __DIR__ . '/product-image-caption.php'; ?>
    <p class="product-category"><?= esc($product['category']) ?></p>
    <h3><a href="<?= esc($productUrl) ?>"><?= esc($product['name']) ?></a></h3>
    <?php if ((int)($product['review_count'] ?? 0) > 0): ?><p class="product-rating">★ <?= number_format((float)$product['rating_avg'], 1) ?> · <?= (int)$product['review_count'] ?> reviews</p><?php endif; ?>
    <p class="unit"><?= esc($product['unit']) ?></p>
    <?php if (array_key_exists('seller_open', $product) && !(int)$product['seller_open']): ?><p class="store-closed-badge">Store currently closed</p><?php endif; ?>
    <p class="product-description"><?= esc(product_description_for_display($product, $productImage)) ?></p>
    <div class="product-bottom">
        <div><strong>₹<?= number_format((float)$product['price'], 2) ?></strong>
            <?php if ((float)($product['mrp'] ?? 0) > (float)$product['price']): ?><del>₹<?= esc($product['mrp']) ?></del><?php endif; ?>
        </div>
        <form action="<?= esc(app_url('cart')) ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
            <button type="submit" aria-label="Add <?= esc($product['name']) ?> to cart" <?= $productExpired || (int)$product['stock'] < 1 || (array_key_exists('seller_open', $product) && !(int)$product['seller_open']) ? 'disabled' : '' ?>><?= $productExpired ? 'Expired' : ((int)$product['stock'] < 1 ? 'Sold out' : ((array_key_exists('seller_open', $product) && !(int)$product['seller_open']) ? 'Closed' : 'Add')) ?></button>
        </form>
        <form action="<?= esc(app_url('wishlist')) ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
            <button type="submit" aria-label="Save <?= esc($product['name']) ?> to wishlist">Save</button>
        </form>
    </div>
</article>
