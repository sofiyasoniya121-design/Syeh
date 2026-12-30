<?php
require_once __DIR__ . '/../product-images.php';

$slug = trim((string)($_GET['slug'] ?? ''));
$id = (int)($_GET['id'] ?? 0);
$product = is_array($preloadedProduct ?? null) ? $preloadedProduct : null;
$productError = '';
try {
    if (!($preloadedProductLookupAttempted ?? false)) {
        $pdo = db();
        if ($slug) {
            $stmt = $pdo->prepare("SELECT p.*,v.id AS seller_id,v.shop_name AS seller_name,v.store_open AS seller_open FROM products p INNER JOIN vendors v ON v.id=p.vendor_id WHERE p.slug=? AND p.status='approved' AND p.deleted_at IS NULL AND v.status='approved'");
            $stmt->execute([$slug]);
            $product = $stmt->fetch();
        } elseif ($id) {
            $stmt = $pdo->prepare("SELECT p.*,v.id AS seller_id,v.shop_name AS seller_name,v.store_open AS seller_open FROM products p INNER JOIN vendors v ON v.id=p.vendor_id WHERE p.id=? AND p.status='approved' AND p.deleted_at IS NULL AND v.status='approved'");
            $stmt->execute([$id]);
            $product = $stmt->fetch();
        }
    }
    if ($product) {
        try {
            $viewStmt = $pdo->prepare('UPDATE products SET view_count=view_count+1 WHERE id=?');
            $viewStmt->execute([(int)$product['id']]);
        } catch (Throwable $e) {
            error_log('Product view counter update failed: ' . $e->getMessage());
        }
    }
} catch (Throwable $e) {
    error_log('Product detail lookup failed: ' . $e->getMessage());
    $productError = 'Product details are temporarily unavailable.';
}
if ($productError) {
    echo '<section class="section"><div class="container"><p class="form-error" role="alert">' . esc(app_translate($productError)) . '</p></div></section>';
    return;
}
if (!$product) { http_response_code(404); echo '<section class="section"><div class="container"><h1>' . esc(app_translate('Product not found')) . '</h1><a class="button primary" href="' . esc(app_url('shop')) . '">' . esc(app_translate('Back to shop')) . '</a></div></section>'; return; }
$productImage = product_image_details($product);
$productGallery = product_gallery_urls($product);
$productExpired = product_is_expired($product['expiry_date'] ?? null);
$productVariants = [];
if (!empty($product['variant_group_key'])) {
    try {
        $variantStmt = $pdo->prepare(
            "SELECT p.id,p.slug,p.variant_label,p.unit,p.price,p.stock
             FROM products p
             INNER JOIN vendors v ON v.id=p.vendor_id
             WHERE p.vendor_id=? AND p.variant_group_key=?
               AND p.status='approved' AND p.deleted_at IS NULL AND v.status='approved'
             ORDER BY p.price ASC,p.variant_label ASC,p.id ASC"
        );
        $variantStmt->execute([(int)$product['vendor_id'], (string)$product['variant_group_key']]);
        $productVariants = $variantStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        error_log('Product variant lookup failed: ' . $e->getMessage());
    }
}
$nutritionDefinitions = [
    'energy_kcal' => ['Energy', 'kcal'],
    'protein_g' => ['Protein', 'g'],
    'carbohydrate_g' => ['Carbohydrate', 'g'],
    'total_sugars_g' => ['Total sugars', 'g'],
    'total_fat_g' => ['Total fat', 'g'],
    'saturated_fat_g' => ['Saturated fat', 'g'],
    'sodium_mg' => ['Sodium', 'mg'],
];
$nutritionRows = [];
foreach ($nutritionDefinitions as $field => [$label, $unit]) {
    if (isset($product[$field]) && $product[$field] !== '') {
        $nutritionRows[] = [
            'label' => $label,
            'value' => number_format((float)$product[$field], 2),
            'unit' => $unit,
        ];
    }
}
$productRichAttributeRows = product_rich_attribute_rows($product);
$relatedProducts = [];
try {
    $relatedStmt = $pdo->prepare(
        "SELECT p.*,v.shop_name AS seller,v.store_open AS seller_open
         FROM products p
         INNER JOIN vendors v ON v.id=p.vendor_id
         WHERE p.status='approved'
           AND p.deleted_at IS NULL
           AND v.status='approved'
           AND p.category=?
           AND p.id<>?
         ORDER BY p.rating_avg DESC,p.view_count DESC,p.created_at DESC
         LIMIT 4"
    );
    $relatedStmt->execute([(string)$product['category'], (int)$product['id']]);
    $relatedProducts = $relatedStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('Related product lookup failed: ' . $e->getMessage());
}

$reviewError = '';
$reviewSuccess = (($_GET['review'] ?? '') === 'success') ? 'Your review was submitted for moderation.' : '';
if (($_POST['action'] ?? '') === 'submit_review') {
    require_csrf();
    $reviewOrderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
    $rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT);
    $reviewTitle = trim((string)($_POST['title'] ?? ''));
    $reviewComment = trim((string)($_POST['comment'] ?? ''));
    if (!$user || ($user['role'] ?? '') !== 'customer') {
        $reviewError = 'Sign in with a customer account to review a purchased product.';
    } elseif ($reviewOrderId === false || $reviewOrderId < 1 || $rating === false || $rating < 1 || $rating > 5 || $reviewTitle === '' || strlen($reviewTitle) > 200 || $reviewComment === '' || strlen($reviewComment) > 4000) {
        $reviewError = 'Choose a delivered order, a 1–5 star rating, and a short title and review.';
    } else {
        try {
            $pdo->beginTransaction();
            $orderLock = $pdo->prepare('SELECT id FROM orders WHERE id=? AND user_id=? FOR UPDATE');
            $orderLock->execute([$reviewOrderId, (int)$user['id']]);
            if (!$orderLock->fetchColumn()) {
                throw new RuntimeException('This order is not available in your account.');
            }
            $purchaseStmt = $pdo->prepare("SELECT s.id FROM order_shipments s INNER JOIN order_items oi ON oi.order_id=s.order_id AND oi.vendor_id=s.vendor_id WHERE s.order_id=? AND s.vendor_id=? AND s.status='delivered' AND oi.product_id=? LIMIT 1");
            $purchaseStmt->execute([$reviewOrderId, (int)$product['seller_id'], (int)$product['id']]);
            if (!$purchaseStmt->fetchColumn()) {
                throw new RuntimeException('Reviews are available only for products in delivered orders.');
            }
            $existingStmt = $pdo->prepare('SELECT id FROM product_reviews WHERE product_id=? AND user_id=? AND order_id=? LIMIT 1 FOR UPDATE');
            $existingStmt->execute([(int)$product['id'], (int)$user['id'], $reviewOrderId]);
            $existingReviewId = $existingStmt->fetchColumn();
            if ($existingReviewId) {
                $saveReview = $pdo->prepare("UPDATE product_reviews SET rating=?,title=?,comment=?,verified_purchase=1,status='pending' WHERE id=? AND user_id=?");
                $saveReview->execute([$rating, $reviewTitle, $reviewComment, (int)$existingReviewId, (int)$user['id']]);
            } else {
                $saveReview = $pdo->prepare("INSERT INTO product_reviews (product_id,user_id,order_id,rating,title,comment,verified_purchase,status) VALUES (?,?,?,?,?,?,1,'pending')");
                $saveReview->execute([(int)$product['id'], (int)$user['id'], $reviewOrderId, $rating, $reviewTitle, $reviewComment]);
            }
            $ratingStmt = $pdo->prepare("SELECT COALESCE(AVG(rating),0),COUNT(*) FROM product_reviews WHERE product_id=? AND status='approved'");
            $ratingStmt->execute([(int)$product['id']]);
            [$ratingAverage, $ratingCount] = $ratingStmt->fetch(PDO::FETCH_NUM);
            $productRatingUpdate = $pdo->prepare('UPDATE products SET rating_avg=?,review_count=? WHERE id=?');
            $productRatingUpdate->execute([$ratingAverage, $ratingCount, (int)$product['id']]);
            $pdo->commit();
            audit_log('product_review_submitted', ['product_id' => (int)$product['id'], 'order_id' => $reviewOrderId]);
            header('Location: ' . rtrim(app_url('product'), '/') . '/' . rawurlencode((string)$product['slug']) . '?review=success#reviews');
            exit;
        } catch (Throwable $e) {
            if ($pdo && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e instanceof RuntimeException) {
                $reviewError = $e->getMessage();
            } else {
                error_log('Product review submission failed: ' . $e->getMessage());
                $reviewError = 'Your review could not be submitted. Please try again.';
            }
        }
    }
}

$approvedReviews = [];
$eligibleReviewOrders = [];
try {
    $reviewsStmt = $pdo->prepare("SELECT r.rating,r.title,r.comment,r.verified_purchase,r.created_at,SUBSTRING_INDEX(u.name,' ',1) AS display_name FROM product_reviews r INNER JOIN users u ON u.id=r.user_id WHERE r.product_id=? AND r.status='approved' ORDER BY r.created_at DESC LIMIT 50");
    $reviewsStmt->execute([(int)$product['id']]);
    $approvedReviews = $reviewsStmt->fetchAll(PDO::FETCH_ASSOC);
    if ($user && ($user['role'] ?? '') === 'customer') {
        $eligibleOrdersStmt = $pdo->prepare("SELECT DISTINCT o.id,o.order_number FROM orders o INNER JOIN order_shipments s ON s.order_id=o.id INNER JOIN order_items oi ON oi.order_id=o.id AND oi.vendor_id=s.vendor_id WHERE o.user_id=? AND s.vendor_id=? AND s.status='delivered' AND oi.product_id=? ORDER BY o.created_at DESC");
        $eligibleOrdersStmt->execute([(int)$user['id'], (int)$product['seller_id'], (int)$product['id']]);
        $eligibleReviewOrders = $eligibleOrdersStmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Throwable $e) {
    error_log('Product review lookup failed: ' . $e->getMessage());
    $reviewError = $reviewError ?: 'Reviews are temporarily unavailable.';
}
?>
<section class="section product-detail">
    <div class="container detail-grid">
        <div class="detail-image"><?php if (empty($productImage['hidden'])): ?><img id="product-main-image" src="<?= esc($productImage['url']) ?>"<?= !empty($productImage['srcset']) ? ' srcset="' . esc($productImage['srcset']) . '" sizes="(max-width: 900px) 100vw, 50vw"' : '' ?> alt="<?= esc(!empty($productImage['representative']) ? $product['category'] . ' representative image' : $product['name']) ?>"><?php endif; ?><?php if (count($productGallery) > 1): ?><div class="product-gallery-thumbnails"><?php foreach ($productGallery as $galleryIndex => $galleryUrl): ?><button type="button" class="product-gallery-thumbnail<?= $galleryIndex === 0 ? ' active' : '' ?>" data-product-image="<?= esc($galleryUrl) ?>" data-product-srcset="<?= esc(product_image_srcset($galleryUrl)) ?>" aria-label="View product image <?= $galleryIndex + 1 ?>"><img src="<?= esc($galleryUrl) ?>" alt="" loading="lazy"></button><?php endforeach; ?></div><?php endif; ?><?php require __DIR__ . '/../parts/product-image-caption.php'; ?></div>
        <div class="detail-copy">
            <p class="section-label"><?= esc($product['category']) ?></p>
            <h1><?= esc($product['name']) ?></h1>
            <p class="detail-unit"><?= esc($product['unit']) ?></p>
            <p class="product-rating" aria-label="<?= esc(app_translate('Average rating')) ?> <?= esc(number_format((float)$product['rating_avg'], 1)) ?> out of 5">★ <?= number_format((float)$product['rating_avg'], 1) ?> / 5 · <?= (int)$product['review_count'] ?> <?= esc(app_translate('reviews')) ?></p>
            <p class="unit"><?= esc(app_translate('Sold by')) ?> <a href="<?= esc(app_url('shop', ['seller' => (int)$product['seller_id']])) ?>"><?= esc($product['seller_name']) ?></a> · <?= esc(app_translate(!empty($product['seller_open']) ? 'Store open' : 'Store currently closed')) ?></p>
            <?php if ((int)$product['stock'] < 1): ?><p class="stock-badge stock-out"><?= esc(app_translate('Out of stock')) ?></p><?php elseif ((int)$product['stock'] <= 5): ?><p class="stock-badge stock-low"><?= esc(app_translate('Only')) ?> <?= (int)$product['stock'] ?> <?= esc(app_translate('left')) ?></p><?php endif; ?>
            <div class="detail-price"><strong>₹<?= number_format((float)$product['price'], 2) ?></strong>
                <?php if ((float)($product['mrp'] ?? 0) > (float)$product['price']): ?><del>₹<?= number_format((float)$product['mrp'], 2) ?></del><?php endif; ?>
            </div>
            <?php if (count($productVariants) > 1): ?>
                <nav class="product-variants" aria-label="<?= esc(app_translate('Available pack sizes')) ?>">
                    <strong><?= esc(app_translate('Available pack sizes')) ?></strong>
                    <div><?php foreach ($productVariants as $variant): ?>
                        <?php if ((int)$variant['id'] === (int)$product['id']): ?>
                            <span class="product-variant-option" aria-current="page"><?= esc($variant['variant_label']) ?> · ₹<?= number_format((float)$variant['price'], 2) ?></span>
                        <?php else: ?>
                            <a class="product-variant-option" href="<?= esc(rtrim(app_url('product'), '/') . '/' . rawurlencode((string)$variant['slug'])) ?>"><?= esc($variant['variant_label']) ?> · ₹<?= number_format((float)$variant['price'], 2) ?></a>
                        <?php endif; ?>
                    <?php endforeach; ?></div>
                </nav>
            <?php endif; ?>
            <p><?= esc(product_description_for_display($product, $productImage) ?: app_translate('No description available.')) ?></p>
            <?php if ($productExpired): ?><p class="form-error" role="status"><?= esc(app_translate('This product has expired and cannot be purchased.')) ?></p><?php elseif ((int)$product['stock'] < 1): ?><p class="form-error" role="status"><?= esc(app_translate('Currently out of stock.')) ?></p><?php endif; ?>
            <form action="<?= esc(app_url('cart')) ?>" method="post" class="detail-actions">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
                <input type="number" name="qty" value="1" min="1" max="<?= min(20, (int)$product['stock']) ?>" aria-label="<?= esc(app_translate('Quantity')) ?>" <?= (int)$product['stock'] < 1 ? 'disabled' : '' ?>>
                <button class="button primary" type="submit" <?= $productExpired || (int)$product['stock'] < 1 || empty($product['seller_open']) ? 'disabled' : '' ?>><?= esc(app_translate($productExpired ? 'Expired' : (empty($product['seller_open']) ? 'Store closed' : 'Add to cart'))) ?></button>
            </form>
            <div class="detail-trust">✓ <?= esc(app_translate('Secure checkout')) ?> &nbsp; · &nbsp; ✓ <?= esc(app_translate('COD available')) ?> &nbsp; · &nbsp; ✓ <?= esc(app_translate('Seller managed delivery')) ?></div>
            <p class="form-hint"><?= esc(app_translate("Check this product's description for any product-specific return terms before ordering. Returns are limited to wrong or damaged items where the product is marked return-eligible.")) ?> <a href="<?= esc(app_url('return-policy')) ?>"><?= esc(app_translate('Read the Return Policy')) ?></a>.</p>
            <?php if ($nutritionRows): ?>
                <section class="product-nutrition" aria-labelledby="product-nutrition-heading">
                    <h2 id="product-nutrition-heading"><?= esc(app_translate('Nutrition information')) ?></h2>
                    <p><?php if (($product['nutrition_basis'] ?? '') === 'per_serving'): ?><?= esc(app_translate('Per serving')) ?><?= !empty($product['serving_size']) ? ' (' . esc($product['serving_size']) . ')' : '' ?><?php else: ?><?= esc(app_translate('Per 100 g/ml')) ?><?= !empty($product['serving_size']) ? ' · ' . esc(app_translate('Suggested serving size:')) . ' ' . esc($product['serving_size']) : '' ?><?php endif; ?></p>
                    <dl><?php foreach ($nutritionRows as $nutritionRow): ?><div><dt><?= esc($nutritionRow['label']) ?></dt><dd><?= esc($nutritionRow['value']) ?> <?= esc($nutritionRow['unit']) ?></dd></div><?php endforeach; ?></dl>
                    <small><?= esc(app_translate('Seller-provided information. Check the package label for the latest details.')) ?></small>
                </section>
            <?php endif; ?>
            <?php require __DIR__ . '/../parts/product-rich-attributes-display.php'; ?>
        </div>
    </div>
</section>
<?php if ($relatedProducts): ?>
<section class="section">
    <div class="container">
        <div class="section-heading"><div><p class="section-label"><?= esc(app_translate('More choices')) ?></p><h2><?= esc(app_translate('Related products')) ?></h2></div></div>
        <div class="product-grid">
            <?php foreach ($relatedProducts as $relatedProduct) require __DIR__ . '/../parts/product-card.php'; ?>
        </div>
    </div>
</section>
<?php endif; ?>
<section class="section product-reviews" id="reviews">
    <div class="container">
        <div class="section-heading"><div><p class="section-label"><?= esc(app_translate('Customer feedback')) ?></p><h2><?= esc(app_translate('Product reviews')) ?></h2></div></div>
        <?php if ($reviewError): ?><p class="form-error" role="alert"><?= esc(app_translate($reviewError)) ?></p><?php endif; ?>
        <?php if ($reviewSuccess): ?><p class="form-success" role="status"><?= esc(app_translate($reviewSuccess)) ?></p><?php endif; ?>
        <?php if ($user && ($user['role'] ?? '') === 'customer' && $eligibleReviewOrders): ?>
            <form method="post" class="review-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="submit_review">
                <h3><?= esc(app_translate('Review a delivered purchase')) ?></h3>
                <label><span><?= esc(app_translate('Delivered order')) ?></span><select name="order_id" required><?php foreach ($eligibleReviewOrders as $eligibleOrder): ?><option value="<?= (int)$eligibleOrder['id'] ?>"><?= esc($eligibleOrder['order_number']) ?></option><?php endforeach; ?></select></label>
                <label><span><?= esc(app_translate('Rating')) ?></span><select name="rating" required><option value=""><?= esc(app_translate('Choose stars')) ?></option><?php for ($stars = 5; $stars >= 1; $stars--): ?><option value="<?= $stars ?>"><?= $stars ?> <?= esc(app_translate($stars === 1 ? 'star' : 'stars')) ?></option><?php endfor; ?></select></label>
                <label><span><?= esc(app_translate('Title')) ?></span><input name="title" maxlength="200" required></label>
                <label><span><?= esc(app_translate('Your review')) ?></span><textarea name="comment" maxlength="4000" rows="4" required></textarea></label>
                <button class="button primary" type="submit"><?= esc(app_translate('Submit review')) ?></button>
                <small><?= esc(app_translate('Only verified delivered purchases are accepted. Reviews appear after moderation.')) ?></small>
            </form>
        <?php elseif (!$user): ?>
            <p><a href="<?= esc(app_url('login')) ?>"><?= esc(app_translate('Sign in')) ?></a> <?= esc(app_translate('Sign in with a customer account to review a purchased product.')) ?></p>
        <?php endif; ?>
        <?php if (!$approvedReviews): ?><p><?= esc(app_translate('No approved reviews yet.')) ?></p><?php else: ?>
            <div class="review-list">
                <?php foreach ($approvedReviews as $review): ?>
                    <article class="review-card"><p class="review-stars" aria-label="<?= (int)$review['rating'] ?> <?= esc(app_translate('out of 5 stars')) ?>"><?= str_repeat('★', (int)$review['rating']) ?><?= str_repeat('☆', 5 - (int)$review['rating']) ?></p><h3><?= esc($review['title']) ?></h3><p><?= nl2br(esc($review['comment'])) ?></p><small><?= esc($review['display_name']) ?><?= (int)$review['verified_purchase'] === 1 ? ' · ' . esc(app_translate('Verified purchase')) : '' ?> · <?= esc(date('d M Y', strtotime((string)$review['created_at']))) ?></small></article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
