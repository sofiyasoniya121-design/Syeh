<?php
require_once __DIR__ . '/../product-images.php';
$categories = grocery_categories();
$products = [];
$personalizedProducts = [];
$personalizedCategories = [];
$homepageBanners = [];
$homeError = '';
try {
    $categoriesStmt = $pdo->query("SELECT DISTINCT p.category FROM products p INNER JOIN vendors v ON v.id=p.vendor_id WHERE p.status='approved' AND p.deleted_at IS NULL AND v.status='approved' ORDER BY p.category");
    $activeCategories = $categoriesStmt->fetchAll(PDO::FETCH_COLUMN);
    $categories = array_values(array_unique(array_merge($categories, $activeCategories)));
    $productsStmt = $pdo->query("SELECT p.*,v.shop_name AS seller,v.store_open AS seller_open FROM products p INNER JOIN vendors v ON v.id=p.vendor_id WHERE p.status='approved' AND p.deleted_at IS NULL AND v.status='approved' ORDER BY p.view_count DESC,p.created_at DESC LIMIT 8");
    $products = $productsStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('Home page catalog lookup failed: ' . $e->getMessage());
    $homeError = 'The catalog is temporarily unavailable.';
}
if (($user['role'] ?? '') === 'customer') {
    try {
        $categoryWeights = [];
        $purchasedCategories = $pdo->prepare(
            "SELECT p.category,SUM(oi.quantity) AS purchased_units
             FROM orders o
             INNER JOIN order_items oi ON oi.order_id=o.id
             INNER JOIN products p ON p.id=oi.product_id
             WHERE o.user_id=? AND o.payment_status='paid'
               AND o.order_status NOT IN ('cancelled','returned','refunded')
             GROUP BY p.category
             ORDER BY purchased_units DESC,p.category ASC
             LIMIT 20"
        );
        $purchasedCategories->execute([(int)$user['id']]);
        foreach ($purchasedCategories->fetchAll(PDO::FETCH_ASSOC) as $purchasedCategory) {
            $categoryName = (string)$purchasedCategory['category'];
            $categoryWeights[$categoryName] = ($categoryWeights[$categoryName] ?? 0) + (int)$purchasedCategory['purchased_units'];
        }

        $savedCategories = $pdo->prepare(
            "SELECT p.category,COUNT(*) AS saved_count
             FROM wishlist w
             INNER JOIN products p ON p.id=w.product_id
             INNER JOIN vendors v ON v.id=p.vendor_id
             WHERE w.user_id=? AND p.status='approved' AND p.deleted_at IS NULL AND v.status='approved'
             GROUP BY p.category
             ORDER BY saved_count DESC,p.category ASC
             LIMIT 20"
        );
        $savedCategories->execute([(int)$user['id']]);
        foreach ($savedCategories->fetchAll(PDO::FETCH_ASSOC) as $savedCategory) {
            $categoryName = (string)$savedCategory['category'];
            $categoryWeights[$categoryName] = ($categoryWeights[$categoryName] ?? 0) + ((int)$savedCategory['saved_count'] * 2);
        }

        if ($categoryWeights) {
            arsort($categoryWeights, SORT_NUMERIC);
            $personalizedCategories = array_slice(array_keys($categoryWeights), 0, 3);
            $categoryPlaceholders = implode(',', array_fill(0, count($personalizedCategories), '?'));
            $recommendationParams = $personalizedCategories;
            $excludePopularSql = '';
            if ($products) {
                $popularProductIds = array_map(static fn(array $product): int => (int)$product['id'], $products);
                $excludePopularSql = ' AND p.id NOT IN (' . implode(',', array_fill(0, count($popularProductIds), '?')) . ')';
                array_push($recommendationParams, ...$popularProductIds);
            }
            $personalizedStmt = $pdo->prepare(
                "SELECT p.*,v.shop_name AS seller,v.store_open AS seller_open
                 FROM products p
                 INNER JOIN vendors v ON v.id=p.vendor_id
                 WHERE p.category IN ($categoryPlaceholders)
                   $excludePopularSql
                   AND p.status='approved' AND p.deleted_at IS NULL AND v.status='approved'
                 ORDER BY p.rating_avg DESC,p.view_count DESC,p.created_at DESC
                 LIMIT 8"
            );
            $personalizedStmt->execute($recommendationParams);
            $personalizedProducts = $personalizedStmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Throwable $e) {
        error_log('Personalized product recommendations failed: ' . $e->getMessage());
        $personalizedProducts = [];
        $personalizedCategories = [];
    }
}
try {
    $bannerStmt = $pdo->query("SELECT title,image_url,link_url FROM homepage_banners WHERE is_active=1 AND (starts_at IS NULL OR starts_at<=NOW()) AND (ends_at IS NULL OR ends_at>=NOW()) ORDER BY sort_order,id DESC");
    $homepageBanners = $bannerStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('Homepage banner lookup failed: ' . $e->getMessage());
}
$heroProductImage = $products ? product_image_details($products[0]) : ['url' => '/assets/images/product-fallback.svg', 'attribution' => null];
$homeContentBlocks = site_content_public_blocks($pdo, 'home');
$homeContentHtml = is_array($homeContentBlocks) ? site_content_blocks_html($homeContentBlocks) : '';
?>
<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <p class="eyebrow"><span></span> <?= esc(app_translate('India grocery marketplace')) ?></p>
            <h1><?= app_translate('Daily essentials,<br><em>delivered with trust.</em>') ?></h1>
            <p><?= esc(app_translate('Buy groceries from trusted sellers or open your own store on Alien Enterprise.')) ?></p>
            <div class="hero-actions">
                <a class="button primary" href="<?= esc(app_url('shop')) ?>"><?= esc(app_translate('Shop groceries')) ?></a>
                <a class="button ghost" href="<?= esc(app_url('vendor-register')) ?>"><?= esc(app_translate('Become a seller')) ?></a>
            </div>
        </div>
        <div class="hero-basket">
            <div class="basket-ring"></div>
            <?php if (empty($heroProductImage['hidden'])): ?><img src="<?= esc($heroProductImage['url']) ?>" alt="<?= esc(!empty($heroProductImage['representative']) ? app_translate('Grocery category representative image') : ($products[0]['name'] ?? app_translate('Fresh grocery essentials'))) ?>"><?php endif; ?>
            <?php $productImage = $heroProductImage; require __DIR__ . '/../parts/product-image-caption.php'; ?>
            <div class="hero-price"><span><?= esc(app_translate('Shop groceries')) ?></span><strong><?= esc(app_translate('Daily needs')) ?></strong></div>
        </div>
    </div>
</section>

<?php if ($homeContentHtml !== ''): ?>
<section class="section home-content-blocks">
    <div class="container"><?= $homeContentHtml ?></div>
</section>
<?php endif; ?>

<?php if ($homepageBanners): ?>
<section class="home-banners" aria-label="<?= esc(app_translate('Marketplace offers')) ?>">
    <div class="container">
        <div class="home-banner-carousel" data-banner-carousel role="region" aria-roledescription="carousel" aria-label="<?= esc(app_translate('Marketplace offers')) ?>">
            <div class="home-banner-grid">
                <?php foreach ($homepageBanners as $index => $banner): ?>
                    <article class="home-banner" data-banner-slide aria-roledescription="slide" aria-label="<?= (int)$index + 1 ?> of <?= count($homepageBanners) ?>">
                        <?php if (!empty($banner['link_url'])): ?><a href="<?= esc($banner['link_url']) ?>"><?php endif; ?>
                        <img src="<?= esc($banner['image_url']) ?>" alt="<?= esc($banner['title']) ?>" loading="<?= $index === 0 ? 'eager' : 'lazy' ?>">
                        <strong><?= esc($banner['title']) ?></strong>
                        <?php if (!empty($banner['link_url'])): ?></a><?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
            <div class="home-banner-controls" data-banner-controls hidden>
                <button type="button" data-banner-previous aria-label="<?= esc(app_translate('Previous banner')) ?>"><?= esc(app_translate('Previous')) ?></button>
                <div class="home-banner-dots" data-banner-dots aria-label="<?= esc(app_translate('Choose a banner')) ?>"></div>
                <button type="button" data-banner-toggle aria-label="<?= esc(app_translate('Pause automatic banner rotation')) ?>"><?= esc(app_translate('Pause')) ?></button>
                <button type="button" data-banner-next aria-label="<?= esc(app_translate('Next banner')) ?>"><?= esc(app_translate('Next')) ?></button>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($categories): ?>
<section class="category-strip">
    <div class="container">
        <details class="category-disclosure" open>
            <summary class="category-toggle">
                <span><?= esc(app_translate('Shop by category')) ?></span>
                <span class="category-toggle-count"><?= count($categories) ?> <?= esc(app_translate('categories')) ?></span>
            </summary>
            <div class="category-row">
                <?php foreach ($categories as $category): ?>
                    <a href="<?= esc(app_url('shop', ['category' => $category])) ?>">
                        <span><?= esc(substr((string)$category, 0, 1)) ?></span>
                        <strong><?= esc($category) ?></strong>
                    </a>
                <?php endforeach; ?>
            </div>
        </details>
    </div>
</section>
<?php endif; ?>

<section class="section">
    <div class="container">
        <div class="section-heading">
            <div><p class="section-label"><?= esc(app_translate('Popular essentials')) ?></p><h2><?= esc(app_translate('Everyday grocery deals')) ?></h2></div>
            <a href="<?= esc(app_url('shop')) ?>"><?= esc(app_translate('View all products →')) ?></a>
        </div>
        <?php if ($homeError): ?>
            <p class="form-error" role="alert"><?= esc($homeError) ?></p>
        <?php elseif (!$products): ?>
            <div class="empty-state"><h2><?= esc(app_translate('Products coming soon')) ?></h2><p><?= esc(app_translate('Approved seller products will appear here.')) ?></p></div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $product): ?>
                    <?php require __DIR__ . '/../parts/product-card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if ($personalizedProducts): ?>
<section class="section personalized-products">
    <div class="container">
        <div class="section-heading">
            <div><p class="section-label"><?= esc(app_translate('Based on your orders and saved items')) ?></p><h2><?= esc(app_translate('Picked for you')) ?></h2></div>
            <a href="<?= esc(app_url('shop')) ?>"><?= esc(app_translate('Explore more →')) ?></a>
        </div>
        <?php if ($personalizedCategories): ?><p><?= esc(app_translate('Categories you shop:')) ?> <?= esc(implode(', ', $personalizedCategories)) ?></p><?php endif; ?>
        <div class="product-grid">
            <?php foreach ($personalizedProducts as $product): ?>
                <?php require __DIR__ . '/../parts/product-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="seller-banner">
    <div class="container seller-grid">
        <div>
            <p class="section-label light"><?= esc(app_translate('Grow with us')) ?></p>
            <h2><?= app_translate('Have a product?<br><em>Start selling today.</em>') ?></h2>
        </div>
        <div>
            <p><?= esc(app_translate('Register your grocery shop, manage products, receive orders and grow across India.')) ?></p>
            <a class="button orange" href="<?= esc(app_url('vendor-register')) ?>"><?= esc(app_translate('Open your store')) ?></a>
        </div>
    </div>
</section>
