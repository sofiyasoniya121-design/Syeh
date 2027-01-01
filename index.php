<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Kolkata');
ob_start();
require_once __DIR__ . '/app/portal-context.php';
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_secure', '1');
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', '1');
$activePortal = auth_portal_from_request(
    (string)($_SERVER['REQUEST_URI'] ?? '/'),
    (string)($_GET['page'] ?? $_POST['page'] ?? ''),
    (string)($_GET['role'] ?? $_POST['role'] ?? ''),
    (string)($_GET['portal'] ?? $_POST['portal'] ?? '')
);
session_name(auth_portal_session_name($activePortal));
session_start();
if (!empty($_SESSION['user_id'])) {
    $now = time();
    if (isset($_SESSION['auth_last_activity']) && $now - (int)$_SESSION['auth_last_activity'] > 1800) {
        unset($_SESSION['user_id'], $_SESSION['auth_last_activity']);
        session_regenerate_id(true);
    } else {
        $_SESSION['auth_last_activity'] = $now;
    }
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/admin-two-factor.php';
require_once __DIR__ . '/app/registration-captcha.php';
require_once __DIR__ . '/app/site-content.php';
require_once __DIR__ . '/app/product-seo.php';
$appLanguage = app_language(is_string($_GET['lang'] ?? null) ? $_GET['lang'] : null);
$business = business_profile();

$page = basename((string)($_GET['page'] ?? 'home'));
$allowedPages = [
    'home', 'shop', 'product', 'cart', 'checkout', 'account',
    'login', 'register', 'otp', 'vendors', 'vendor-register', 'about', 'contact', 'support',
    'privacy-policy', 'terms', 'refund-policy', 'shipping-policy', 'cancellation-policy', 'return-policy', 'marketplace', 'orders', 'wishlist',
    'role-login', 'seller-dashboard', 'admin-dashboard', 'super-admin-dashboard', 'change-password',
    'forgot-password', 'reset-password', 'invoice', 'packing-slip', 'image-credits', 'link-watchdog', 'admin-two-factor', 'content-manager'
];
if (!in_array($page, $allowedPages, true)) {
    http_response_code(404);
    $page = 'home';
}

$pdo = null;
$user = null;
try {
    $pdo = db();
    $user = current_user($pdo);
} catch (Throwable) {
    $pdo = null;
    $user = null;
}
if ($pdo !== null && $user && (string)($user['role'] ?? '') === 'customer'
    && (int)($_SESSION['_customer_cart_sync_retry_after'] ?? 0) <= time()) {
    require_once __DIR__ . '/app/customer-cart.php';
    try {
        $_SESSION['cart'] = customer_cart_sync($pdo, (int)$user['id'], is_array($_SESSION['cart'] ?? null) ? $_SESSION['cart'] : []);
        unset($_SESSION['cart_sync_error']);
        unset($_SESSION['_customer_cart_sync_retry_after']);
    } catch (Throwable $e) {
        error_log('Customer cart synchronization failed: ' . $e->getMessage());
        $_SESSION['cart_sync_error'] = 'Your saved cart could not be synchronized. The cart on this browser is unchanged.';
        $_SESSION['_customer_cart_sync_retry_after'] = time() + 300;
    }
}
if ($pdo !== null && $user && admin_two_factor_is_enabled($pdo, (int)$user['id'])
    && !admin_two_factor_session_verified($user)) {
    admin_two_factor_begin_pending($user);
    $user = null;
    if ($page !== 'admin-two-factor') {
        header('Location: ' . app_url('', ['page' => 'admin-two-factor', 'role' => (string)($_SESSION['admin_two_factor_pending']['role'] ?? '')]));
        exit;
    }
}
$siteBase = rtrim(str_replace('\\', '/', dirname((string)$_SERVER['SCRIPT_NAME'])), '/');
if ($siteBase === '.' || $siteBase === '/') {
    $siteBase = '';
}
$siteUrl = $siteBase . '/';
$preloadedProduct = null;
$preloadedProductLookupAttempted = false;
$productSeoMetadata = null;
if ($page === 'product' && $pdo instanceof PDO) {
    $productSlug = trim((string)($_GET['slug'] ?? ''));
    $productId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
    if ($productSlug !== '' || ($productId !== false && $productId !== null && $productId > 0)) {
        try {
            require_once __DIR__ . '/app/product-images.php';
            $productLookup = $pdo->prepare(
                "SELECT p.*,v.id AS seller_id,v.shop_name AS seller_name,v.store_open AS seller_open
                 FROM products p
                 INNER JOIN vendors v ON v.id=p.vendor_id
                 WHERE " . ($productSlug !== '' ? 'p.slug=?' : 'p.id=?') . "
                   AND p.status='approved' AND p.deleted_at IS NULL AND v.status='approved'"
            );
            $productLookup->execute([$productSlug !== '' ? $productSlug : $productId]);
            $preloadedProduct = $productLookup->fetch(PDO::FETCH_ASSOC) ?: null;
            $preloadedProductLookupAttempted = true;
        } catch (Throwable $e) {
            error_log('Product SEO metadata lookup failed: ' . $e->getMessage());
        }
    }
}
$pageTitle = page_title($page);
$pageDescription = page_description($page);
$canonicalUrl = 'https://alienterprise.co.in' . app_url($page, [], false);
if ($page === 'product') {
    $productSlug = trim((string)($_GET['slug'] ?? ''));
    $productId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
    if ($productSlug !== '') {
        $canonicalUrl = 'https://alienterprise.co.in' . rtrim(app_url('product', [], false), '/') . '/' . rawurlencode($productSlug);
    } elseif ($productId !== false && $productId !== null && $productId > 0) {
        $canonicalUrl = 'https://alienterprise.co.in' . app_url('product', ['id' => $productId], false);
    }
}
if (is_array($preloadedProduct)) {
    try {
        $productImageForSeo = product_image_details($preloadedProduct);
        $productSeoMetadata = product_seo_metadata(
            $preloadedProduct,
            $canonicalUrl,
            empty($productImageForSeo['hidden']) ? (string)$productImageForSeo['url'] : ''
        );
        $pageTitle = $productSeoMetadata['title'];
        $pageDescription = $productSeoMetadata['description'];
    } catch (Throwable $e) {
        error_log('Product SEO metadata generation failed: ' . $e->getMessage());
    }
}
$noIndexPages = ['cart', 'checkout', 'account', 'login', 'register', 'otp', 'orders', 'invoice', 'packing-slip', 'wishlist', 'support', 'role-login', 'seller-dashboard', 'admin-dashboard', 'super-admin-dashboard', 'change-password', 'forgot-password', 'reset-password', 'link-watchdog', 'admin-two-factor', 'content-manager'];
$robotsDirective = in_array($page, $noIndexPages, true) ? 'noindex,nofollow' : 'index,follow';
if (in_array($page, ['reset-password', 'admin-two-factor', 'register', 'content-manager', 'invoice', 'packing-slip', 'admin-dashboard', 'seller-dashboard', 'orders', 'account'], true)
    || ($page === 'account' && ($_GET['section'] ?? '') === 'security')) {
    header('Cache-Control: no-store, private');
}
if (in_array($page, ['reset-password', 'admin-two-factor', 'content-manager'], true)
    || ($page === 'account' && ($_GET['section'] ?? '') === 'security')) {
    header('Referrer-Policy: no-referrer');
}
?>
<!doctype html>
<html lang="<?= esc($appLanguage) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php if ($page === 'reset-password'): ?><meta name="referrer" content="no-referrer"><?php endif; ?>
    <meta name="theme-color" content="#102a43">
    <link rel="manifest" href="<?= esc($siteUrl) ?>manifest.webmanifest">
    <link rel="apple-touch-icon" href="<?= esc($siteUrl) ?>assets/images/product-fallback.svg">
    <title><?= esc($pageTitle) ?> | Alien Enterprise</title>
    <meta name="description" content="<?= esc($pageDescription) ?>">
    <meta name="robots" content="<?= esc($robotsDirective) ?>">
    <link rel="canonical" href="<?= esc($canonicalUrl) ?>">
    <meta property="og:title" content="<?= esc($pageTitle) ?> | Alien Enterprise">
    <meta property="og:description" content="<?= esc($pageDescription) ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= esc($canonicalUrl) ?>">
    <meta property="og:image" content="<?= esc($productSeoMetadata['image'] ?? 'https://alienterprise.co.in/assets/images/product-fallback.svg') ?>">
    <meta property="og:site_name" content="Alien Enterprise">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= esc($pageTitle) ?> | Alien Enterprise">
    <meta name="twitter:description" content="<?= esc($pageDescription) ?>">
    <meta name="twitter:image" content="<?= esc($productSeoMetadata['image'] ?? 'https://alienterprise.co.in/assets/images/product-fallback.svg') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= esc($siteUrl) ?>assets/css/style.min.css?v=20270101-1">
    <link rel="stylesheet" href="<?= esc($siteUrl) ?>assets/css/form-feedback.min.css?v=20270101-1">
    <?php if ($page === 'support'): ?><link rel="stylesheet" href="<?= esc($siteUrl) ?>assets/css/support.min.css?v=20270101-1"><?php endif; ?>
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "Organization",
        "name": <?= json_encode($business['name'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>,
        "alternateName": <?= json_encode($business['brand'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>,
        "url": "https://alienterprise.co.in",
        "logo": "https://alienterprise.co.in/assets/images/product-fallback.svg",
        "description": "India grocery marketplace for daily essentials from trusted local sellers",
        "address": {
            "@type": "PostalAddress",
            "streetAddress": "Saliyer, Salhapur, Roorkee",
            "addressLocality": "Haridwar",
            "addressRegion": "Uttarakhand",
            "postalCode": "247667",
            "addressCountry": "IN"
        },
        "contactPoint": {
            "@type": "ContactPoint",
            "telephone": <?= json_encode($business['phone'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>,
            "contactType": "customer service",
            "email": <?= json_encode($business['email'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>
        },
        "taxId": <?= json_encode($business['gstin'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>
    }
    </script>
    <?php if ($productSeoMetadata !== null): ?>
    <script type="application/ld+json"><?= json_encode($productSeoMetadata['product_schema'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) ?></script>
    <script type="application/ld+json"><?= json_encode($productSeoMetadata['breadcrumb_schema'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) ?></script>
    <?php endif; ?>
</head>
<body class="<?= $page === 'invoice' ? 'invoice-page' : ($page === 'packing-slip' ? 'packing-slip-page' : '') ?>">
<header class="header">
    <div class="container nav">
        <a class="brand" href="<?= esc($siteUrl) ?>?page=home" aria-label="Alien Enterprise home">
            <span class="brand-mark">A</span>
            <span><strong>ALIEN</strong><small>ENTERPRISE</small></span>
        </a>
        <form class="search" action="<?= esc($siteUrl) ?>" method="get">
            <input type="hidden" name="page" value="shop">
            <input name="q" value="<?= esc($_GET['q'] ?? '') ?>" placeholder="<?= esc(app_translate('Search atta, rice, dal, snacks...')) ?>">
            <button type="submit" aria-label="<?= esc(app_translate('Search')) ?>"><?= esc(app_translate('Search')) ?></button>
        </form>
        <nav class="nav-actions">
            <a href="<?= esc(app_url('shop')) ?>"><?= esc(app_translate('Shop')) ?></a>
            <a href="<?= esc(app_url('about')) ?>"><?= esc(app_translate('About Us')) ?></a>
            <a href="<?= esc(app_url('contact')) ?>"><?= esc(app_translate('Contact Us')) ?></a>
            <a href="<?= esc(app_url('vendor-register')) ?>"><?= esc(app_translate('Sell')) ?></a>
            <?php if ($user && ($user['role'] ?? '') === 'seller'): ?>
                <a href="<?= esc(app_url('seller-dashboard')) ?>"><?= esc(app_translate('Seller dashboard')) ?></a>
            <?php elseif ($user && in_array(($user['role'] ?? ''), admin_panel_roles(), true)): ?>
                <a href="<?= esc(app_url('admin-dashboard')) ?>"><?= esc(app_translate('Admin panel')) ?></a>
            <?php endif; ?>
            <?php if ($user): ?>
                <a href="<?= esc(app_url('account')) ?>"><?= esc(app_translate('Hi,')) ?> <?= esc($user['name']) ?></a>
            <?php else: ?>
                <a href="<?= esc(app_url('login')) ?>"><?= esc(app_translate('Login')) ?></a>
            <?php endif; ?>
            <a class="cart-link" href="<?= esc(app_url('cart')) ?>"><?= esc(app_translate('Cart')) ?> <span><?= cart_count() ?></span></a>
            <?php $languageQuery = $_GET; unset($languageQuery['lang']); ?>
            <div class="language-switch" role="group" aria-label="<?= esc(app_translate('Language')) ?>">
                <a href="<?= esc(app_url($page, array_merge($languageQuery, ['lang' => 'en']))) ?>" lang="en" <?= $appLanguage === 'en' ? 'aria-current="true"' : '' ?>>EN</a>
                <a href="<?= esc(app_url($page, array_merge($languageQuery, ['lang' => 'hi']))) ?>" lang="hi" <?= $appLanguage === 'hi' ? 'aria-current="true"' : '' ?>>हिन्दी</a>
            </div>
        </nav>
    </div>
</header>

<main>
<?php
require __DIR__ . '/app/pages/' . $page . '.php';
?>
</main>

<footer class="footer">
    <div class="container footer-grid">
        <div>
            <a class="brand brand-light" href="<?= esc($siteUrl) ?>?page=home">
                <span class="brand-mark">A</span>
                <span><strong>ALIEN</strong><small>ENTERPRISE</small></span>
            </a>
            <p><?= esc(app_translate("India's growing grocery marketplace.")) ?></p>
        </div>
        <div>
            <h3><?= esc(app_translate('Contact')) ?></h3>
            <p><strong><?= esc($business['name']) ?></strong></p>
            <a href="tel:<?= esc($business['phone']) ?>"><?= esc($business['phone']) ?></a>
            <a href="mailto:<?= esc($business['email']) ?>"><?= esc($business['email']) ?></a>
        </div>
        <div>
            <h3><?= esc(app_translate('Address')) ?></h3>
            <p><?= esc($business['address']) ?></p>
        </div>
        <div>
            <h3>GSTIN</h3>
            <p><?= esc($business['gstin']) ?></p>
        </div>
        <div class="footer-pages">
            <h3><?= esc(app_translate('Information')) ?></h3>
            <a href="<?= esc(app_url('about')) ?>">About Us</a>
            <a href="<?= esc(app_url('contact')) ?>">Contact Us</a>
            <a href="<?= esc(app_url('privacy-policy')) ?>">Privacy Policy</a>
            <a href="<?= esc(app_url('terms')) ?>">Terms &amp; Conditions</a>
            <a href="<?= esc(app_url('shipping-policy')) ?>">Shipping Policy</a>
            <a href="<?= esc(app_url('cancellation-policy')) ?>">Cancellation Policy</a>
            <a href="<?= esc(app_url('return-policy')) ?>">Return Policy</a>
            <a href="<?= esc(app_url('refund-policy')) ?>">Refund Policy</a>
            <a href="<?= esc(app_url('image-credits')) ?>">Image credits</a>
            <a href="<?= esc(app_url('support')) ?>">Support center</a>
        </div>
    </div>
    <div class="container footer-bottom">
        <p>© <?= date('Y') ?> Alien Enterprise</p>
        <p><?= esc(app_translate('Secure payments · COD · Seller support')) ?></p>
    </div>
</footer>
<nav class="mobile-nav" aria-label="Mobile navigation">
    <a href="<?= esc(app_url('home')) ?>"><span>⌂</span><small><?= esc(app_translate('Home')) ?></small></a>
    <a href="<?= esc(app_url('shop')) ?>"><span>⌕</span><small><?= esc(app_translate('Shop')) ?></small></a>
    <a href="<?= esc(app_url('cart')) ?>"><span>▢</span><small><?= esc(app_translate('Cart')) ?></small></a>
    <a href="<?= esc(app_url($user ? 'account' : 'login')) ?>"><span>◎</span><small><?= esc(app_translate($user ? 'Account' : 'Login')) ?></small></a>
</nav>
<?php if ($page === 'account'
    && ($_GET['section'] ?? '') === 'security'
    && $securityAvailable
    && !$securityRecord
    && $securitySetupReady): ?>
<script src="<?= esc($siteUrl) ?>assets/js/qrcode-generator.min.js?v=20270101-1"></script>
<?php endif; ?>
<script src="<?= esc($siteUrl) ?>assets/js/app.min.js?v=20270101-1"></script>
</body>
</html>
