<?php
require_once __DIR__ . '/../product-images.php';
require_once __DIR__ . '/../wishlist-sharing.php';
if (!$user) {
    header('Location: ' . app_url('login'));
    exit;
}

$wishlistError = '';
$wishlistSuccess = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');
    $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
    try {
        if ($productId === false || $productId < 1) {
            throw new InvalidArgumentException('Choose a valid product.');
        }
        if ($action === 'add') {
            $productStmt = $pdo->prepare("SELECT p.id FROM products p INNER JOIN vendors v ON v.id=p.vendor_id WHERE p.id=? AND p.status='approved' AND p.deleted_at IS NULL AND v.status='approved'");
            $productStmt->execute([$productId]);
            if (!$productStmt->fetchColumn()) {
                throw new InvalidArgumentException('This product is no longer available.');
            }
            $stmt = $pdo->prepare('INSERT INTO wishlist (user_id,product_id) VALUES (?,?) ON DUPLICATE KEY UPDATE product_id=VALUES(product_id)');
            $stmt->execute([(int)$user['id'], $productId]);
            $wishlistSuccess = 'Product saved to your wishlist.';
        } elseif ($action === 'remove') {
            $stmt = $pdo->prepare('DELETE FROM wishlist WHERE user_id=? AND product_id=?');
            $stmt->execute([(int)$user['id'], $productId]);
            $wishlistSuccess = 'Product removed from your wishlist.';
        } else {
            throw new InvalidArgumentException('Invalid wishlist action.');
        }
    } catch (InvalidArgumentException $e) {
        $wishlistError = $e->getMessage();
    } catch (Throwable $e) {
        error_log('Wishlist update failed: ' . $e->getMessage());
        $wishlistError = 'Your wishlist could not be updated. Please try again.';
    }
}

$wishlistProducts = [];
try {
    $stmt = $pdo->prepare("SELECT p.* FROM wishlist w INNER JOIN products p ON w.product_id=p.id INNER JOIN vendors v ON v.id=p.vendor_id WHERE w.user_id=? AND p.status='approved' AND p.deleted_at IS NULL AND v.status='approved' ORDER BY w.created_at DESC");
    $stmt->execute([(int)$user['id']]);
    $wishlistProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('Wishlist lookup failed: ' . $e->getMessage());
    $wishlistError = 'Your wishlist is temporarily unavailable.';
}
$wishlistShareUrl = '';
$wishlistShareError = '';
if ($wishlistProducts) {
    $configuredSiteUrl = rtrim(env_value('APP_URL'), '/');
    $siteParts = parse_url($configuredSiteUrl);
    if ($siteParts !== false
        && ($siteParts['scheme'] ?? '') === 'https'
        && !empty($siteParts['host'])
        && !isset($siteParts['user'])
        && !isset($siteParts['pass'])) {
        $siteOrigin = 'https://' . $siteParts['host']
            . (isset($siteParts['port']) ? ':' . (int)$siteParts['port'] : '');
        $shareItems = [];
        foreach ($wishlistProducts as $product) {
            $shareItems[] = [
                'name' => (string)$product['name'],
                'url' => $siteOrigin . app_url('product', ['id' => (int)$product['id']], false),
            ];
        }
        try {
            $wishlistShareUrl = 'https://wa.me/?text=' . rawurlencode(wishlist_share_message($shareItems));
        } catch (InvalidArgumentException $e) {
            error_log('Wishlist share link could not be built: ' . $e->getMessage());
            $wishlistShareError = 'Wishlist sharing is temporarily unavailable.';
        }
    } else {
        error_log('Wishlist sharing requires APP_URL to be configured with an HTTPS host.');
        $wishlistShareError = 'Wishlist sharing is unavailable until the secure site URL is configured.';
    }
}
?>
<section class="page-head"><div class="container"><p class="section-label"><?= esc(app_translate('My wishlist')) ?></p><h1><?= esc(app_translate('Saved products')) ?></h1></div></section>
<section class="section"><div class="container">
<?php if ($wishlistError): ?><p class="form-error" role="alert"><?= esc(app_translate($wishlistError)) ?></p><?php endif; ?>
<?php if ($wishlistSuccess): ?><p class="form-success" role="status"><?= esc(app_translate($wishlistSuccess)) ?></p><?php endif; ?>
<?php if ($wishlistError): ?>
<?php elseif (!$wishlistProducts): ?>
    <div class="empty-state"><h2><?= esc(app_translate('Your wishlist is empty')) ?></h2><p><?= esc(app_translate('Save products you love to view them later.')) ?></p><a class="button primary" href="<?= esc(app_url('shop')) ?>"><?= esc(app_translate('Browse products')) ?></a></div>
<?php else: ?>
    <?php if ($wishlistShareError !== ''): ?><p class="form-error" role="status"><?= esc(app_translate($wishlistShareError)) ?></p><?php endif; ?>
    <?php if ($wishlistShareUrl !== ''): ?><p class="wishlist-share"><a class="button primary" href="<?= esc($wishlistShareUrl) ?>" target="_blank" rel="noopener noreferrer"><?= esc(app_translate('Share wishlist on WhatsApp')) ?></a></p><?php endif; ?>
    <div class="product-grid">
    <?php foreach ($wishlistProducts as $product): ?>
        <?php $productImage = product_image_details($product); ?>
        <article class="product-card">
            <a class="product-image" href="<?= esc(app_url('product', ['id' => (int)$product['id']])) ?>">
                <?php if (empty($productImage['hidden'])): ?><img src="<?= esc($productImage['url']) ?>"<?= !empty($productImage['srcset']) ? ' srcset="' . esc($productImage['srcset']) . '" sizes="(max-width: 720px) 50vw, 320px"' : '' ?> alt="<?= esc(!empty($productImage['representative']) ? $product['category'] . ' representative image' : $product['name']) ?>" loading="lazy"><?php endif; ?>
            </a>
            <?php require __DIR__ . '/../parts/product-image-caption.php'; ?>
            <p class="product-category"><?= esc($product['category']) ?></p>
            <h3><a href="<?= esc(app_url('product', ['id' => (int)$product['id']])) ?>"><?= esc($product['name']) ?></a></h3>
            <p class="unit"><?= esc($product['unit']) ?></p>
            <div class="product-bottom">
                <div><strong>₹<?= number_format((float)$product['price'], 2) ?></strong>
                    <?php if ((float)($product['mrp'] ?? 0) > (float)$product['price']): ?><del>₹<?= esc($product['mrp']) ?></del><?php endif; ?>
                </div>
                <form action="<?= esc(app_url('cart')) ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
                    <button type="submit" <?= (int)$product['stock'] < 1 ? 'disabled' : '' ?>><?= esc(app_translate('Add')) ?></button>
                </form>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                    <button type="submit" class="text-button"><?= esc(app_translate('Remove')) ?></button>
                </form>
            </div>
        </article>
    <?php endforeach; ?>
    </div>
<?php endif; ?>
</div></section>
