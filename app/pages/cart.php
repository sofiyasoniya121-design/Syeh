<?php
require_once __DIR__ . '/../product-images.php';
require_once __DIR__ . '/../cart-substitutions.php';
$cartError = '';
$cartSuccess = (string)($_SESSION['cart_notice'] ?? '');
$cartPersistenceNotice = (string)($_SESSION['cart_sync_error'] ?? '');
unset($_SESSION['cart_notice']);
$cart = $_SESSION['cart'] ?? [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');
    $productId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if ($action === 'remove' && $productId !== false && $productId > 0) {
        unset($_SESSION['cart'][$productId]);
        $_SESSION['cart_notice'] = 'Product removed from your cart.';
        header('Location: ' . app_url('cart'));
        exit;
    }

    if (in_array($action, ['add', 'update'], true) && $productId !== false && $productId > 0) {
        $requestedQty = filter_var($_POST['qty'] ?? ($action === 'add' ? 1 : null), FILTER_VALIDATE_INT);
        if ($requestedQty === false || $requestedQty < 1 || $requestedQty > 20) {
            $cartError = 'Choose a quantity between 1 and 20.';
        } else {
            try {
                $productStmt = $pdo->prepare("SELECT p.id,p.stock,p.expiry_date,v.store_open FROM products p INNER JOIN vendors v ON v.id=p.vendor_id WHERE p.id=? AND p.status='approved' AND p.deleted_at IS NULL AND v.status='approved'");
                $productStmt->execute([$productId]);
                $catalogProduct = $productStmt->fetch(PDO::FETCH_ASSOC);
                $cartEntry = $_SESSION['cart'][$productId] ?? [];
                $currentQty = is_array($cartEntry) ? (int)($cartEntry['qty'] ?? 0) : 0;
                $newQty = $action === 'add' ? $currentQty + $requestedQty : $requestedQty;
                if (!$catalogProduct) {
                    $cartError = 'This product is no longer available.';
                } elseif (product_is_expired($catalogProduct['expiry_date'] ?? null)) {
                    $cartError = 'This product has expired and cannot be added to your cart.';
                } elseif (!(int)$catalogProduct['store_open']) {
                    $cartError = 'This seller has temporarily closed the store.';
                } elseif ($newQty > 20 || $newQty > (int)$catalogProduct['stock']) {
                    $cartError = 'The requested quantity exceeds the available stock.';
                } else {
                    $_SESSION['cart'][$productId] = ['id' => $productId, 'qty' => $newQty];
                    $_SESSION['cart_notice'] = $action === 'add' ? 'Product added to your cart.' : 'Cart quantity updated.';
                    header('Location: ' . app_url('cart'));
                    exit;
                }
            } catch (Throwable $e) {
                error_log('Cart update failed: ' . $e->getMessage());
                $cartError = 'Your cart could not be updated. Please try again.';
            }
        }
    } elseif (!$cartError) {
        $cartError = 'Invalid cart action. Please try again.';
    }
}

$cart = $_SESSION['cart'] ?? [];
$cartItems = [];
$subtotal = 0;
$hasUnavailableItems = false;
$hasExpiredItems = false;
if ($cart) {
    try {
        $productIds = array_values(array_unique(array_filter(array_map('intval', array_keys($cart)), static fn(int $id): bool => $id > 0)));
        $productMap = [];
        if ($productIds) {
            $placeholders = implode(',', array_fill(0, count($productIds), '?'));
            $productsStmt = $pdo->prepare("SELECT p.id,p.sku,p.name,p.category,p.price,p.stock,p.unit,p.image_url,p.expiry_date,v.store_open,v.shop_name FROM products p INNER JOIN vendors v ON v.id=p.vendor_id WHERE p.id IN ($placeholders) AND p.status='approved' AND p.deleted_at IS NULL AND v.status='approved'");
            $productsStmt->execute($productIds);
            foreach ($productsStmt->fetchAll(PDO::FETCH_ASSOC) as $product) {
                $productMap[(int)$product['id']] = $product;
            }
        }
        foreach ($cart as $id => $cartItem) {
            $id = (int)$id;
            $qty = is_array($cartItem) ? (int)($cartItem['qty'] ?? 0) : 0;
            $product = $productMap[$id] ?? null;
            $expired = $product !== null && product_is_expired($product['expiry_date'] ?? null);
            if ($expired) {
                $hasExpiredItems = true;
            }
            if (!$product || $expired || $qty < 1 || $qty > 20 || $qty > (int)$product['stock'] || !(int)$product['store_open']) {
                $hasUnavailableItems = true;
            }
            if ($product) {
                $product['qty'] = $qty;
                $product['expired'] = $expired;
                $product['available'] = !$expired && $qty > 0 && $qty <= 20 && $qty <= (int)$product['stock'] && (int)$product['store_open'] === 1;
                $cartItems[] = $product;
                $subtotal += (float)$product['price'] * max(0, $qty);
            } else {
                $cartItems[] = ['id' => $id, 'name' => 'Unavailable product', 'price' => 0, 'stock' => 0, 'unit' => '', 'image_url' => '/assets/images/product-fallback.svg', 'qty' => $qty, 'available' => false, 'expired' => false];
            }
        }
    } catch (Throwable $e) {
        error_log('Cart catalog lookup failed: ' . $e->getMessage());
        $cartItems = [];
        $hasUnavailableItems = true;
        $cartError = 'Cart products are temporarily unavailable.';
    }
}
$cartSubstitutions = [];
$cartSubstitutionError = '';
if ($cartItems && $hasUnavailableItems) {
    try {
        $cartSubstitutions = customer_cart_substitution_suggestions($pdo, $cartItems);
    } catch (Throwable $e) {
        error_log('Cart substitution lookup failed: ' . $e->getMessage());
        $cartSubstitutionError = 'Alternative product suggestions are temporarily unavailable.';
    }
}
?>
<section class="page-head"><div class="container"><p class="section-label"><?= esc(app_translate('Your basket')) ?></p><h1><?= esc(app_translate('Shopping cart')) ?></h1></div></section>
<section class="section">
    <div class="container">
        <?php if ($cartError): ?><p class="form-error" role="alert"><?= esc(app_translate($cartError)) ?></p><?php endif; ?>
        <?php if ($cartSuccess): ?><p class="form-success" role="status"><?= esc(app_translate($cartSuccess)) ?></p><?php endif; ?>
        <?php if ($cartPersistenceNotice): ?><p class="form-error" role="status"><?= esc(app_translate($cartPersistenceNotice)) ?></p><?php endif; ?>
        <?php if (!$cart): ?>
            <div class="empty-state"><h2><?= esc(app_translate('Your cart is empty')) ?></h2><p><?= esc(app_translate('Add groceries to begin checkout.')) ?></p><a class="button primary" href="<?= esc(app_url('shop')) ?>"><?= esc(app_translate('Shop now')) ?></a></div>
        <?php else: ?>
            <?php if ($hasUnavailableItems): ?><p class="form-error" role="alert"><?= esc(app_translate('Some items are unavailable or exceed current stock. Update their quantities or remove them before checkout.')) ?></p><?php endif; ?>
            <?php if ($hasExpiredItems): ?><p class="form-error" role="alert"><?= esc(app_translate('Expired products cannot be purchased. Remove these items or choose an available alternative.')) ?></p><?php endif; ?>
            <?php if ($cartSubstitutionError !== ''): ?><p class="form-error" role="status"><?= esc(app_translate($cartSubstitutionError)) ?></p><?php endif; ?>
            <div class="cart-grid">
                <div class="cart-list">
                    <?php foreach ($cartItems as $item): ?>
                        <?php $productImage = product_image_details($item); ?>
                        <article class="cart-item">
                            <?php if (empty($productImage['hidden'])): ?><img src="<?= esc($productImage['url']) ?>"<?= !empty($productImage['srcset']) ? ' srcset="' . esc($productImage['srcset']) . '" sizes="96px"' : '' ?> alt="<?= esc(!empty($productImage['representative']) ? $item['category'] . ' representative image' : $item['name']) ?>" loading="lazy"><?php endif; ?>
                            <div><h3><?= esc($item['name']) ?></h3><p><?= esc($item['unit']) ?><?= !empty($item['shop_name']) && !(int)$item['store_open'] ? ' · ' . esc(app_translate('Store closed')) : '' ?></p><?php require __DIR__ . '/../parts/product-image-caption.php'; ?><?php if (!empty($item['expired'])): ?><p class="form-error"><?= esc(app_translate('Expired — cannot purchase')) ?></p><?php elseif (!$item['available']): ?><p class="form-error"><?= esc(app_translate('Unavailable, store closed, or insufficient stock')) ?></p><?php endif; ?></div>
                            <strong>₹<?= number_format((float)$item['price'] * (int)$item['qty'], 2) ?></strong>
                            <?php if ($item['available']): ?>
                            <form method="post" class="cart-quantity-form"><?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><label><span class="sr-only"><?= esc(app_translate('Quantity')) ?></span><input type="number" name="qty" value="<?= (int)$item['qty'] ?>" min="1" max="<?= min(20, (int)$item['stock']) ?>"><button type="submit"><?= esc(app_translate('Update')) ?></button></label></form>
                            <?php endif; ?>
                            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><button class="text-button" type="submit"><?= esc(app_translate('Remove')) ?></button></form>
                            <?php foreach ($cartSubstitutions[(int)$item['id']] ?? [] as $alternative): ?>
                                <form method="post" class="cart-substitution"><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="id" value="<?= (int)$alternative['id'] ?>"><input type="hidden" name="qty" value="1"><span><?= esc(app_translate('Alternative:')) ?> <a href="<?= esc(app_url('product', ['id' => (int)$alternative['id']])) ?>"><?= esc($alternative['name']) ?></a> · <?= esc($alternative['unit']) ?> · ₹<?= number_format((float)$alternative['price'], 2) ?> · <?= esc($alternative['shop_name']) ?></span><button type="submit"><?= esc(app_translate('Add alternative')) ?></button></form>
                            <?php endforeach; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
                <aside class="summary">
                    <h2><?= esc(app_translate('Order summary')) ?></h2>
                    <div><span><?= esc(app_translate('Subtotal')) ?></span><strong>₹<?= number_format($subtotal, 2) ?></strong></div>
                    <div><span><?= esc(app_translate('Delivery')) ?></span><strong><?= esc(app_translate('Calculated at checkout')) ?></strong></div>
                    <?php if ($hasUnavailableItems): ?><p class="form-error" role="status"><?= esc(app_translate('Checkout is unavailable until you update or remove every unavailable item.')) ?></p><?php else: ?><a class="button primary full" href="<?= esc(app_url('checkout')) ?>"><?= esc(app_translate('Proceed to checkout')) ?></a><?php endif; ?>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>
