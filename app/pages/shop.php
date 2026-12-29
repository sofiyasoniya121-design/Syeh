<?php
$query = normalize_shop_search_query((string)($_GET['q'] ?? ''));
$category = trim((string)($_GET['category'] ?? ''));
$sellerInput = trim((string)($_GET['seller'] ?? ''));
$minPriceInput = trim((string)($_GET['min_price'] ?? ''));
$maxPriceInput = trim((string)($_GET['max_price'] ?? ''));
$sort = (string)($_GET['sort'] ?? 'newest');
$sortOptions = [
    'newest' => 'p.created_at DESC',
    'popular' => 'p.view_count DESC',
    'rating' => 'p.rating_avg DESC,p.review_count DESC',
    'price_low' => 'p.price ASC',
    'price_high' => 'p.price DESC',
    'name' => 'p.name ASC',
    'discount' => 'CASE WHEN p.mrp > p.price THEN (p.mrp - p.price) / p.mrp ELSE 0 END DESC',
];
$orderBy = $sortOptions[$sort] ?? $sortOptions['newest'];
$perPage = 24;
$pageNumber = max(1, (int)($_GET['p'] ?? 1));
$totalProducts = 0;
$totalPages = 1;
$products = [];
$categories = grocery_categories();
$sellers = [];
$shopError = '';
$filterError = '';
$sellerId = null;
$minPrice = null;
$maxPrice = null;
$searchSuggestions = [];
$shopContentHtml = site_content_blocks_html(site_content_public_blocks($pdo, 'shop') ?? []);

if ($sellerInput !== '') {
    $sellerId = filter_var($sellerInput, FILTER_VALIDATE_INT);
    if ($sellerId === false || $sellerId < 1) {
        $filterError = 'Choose a valid seller.';
    }
}
foreach (['min' => $minPriceInput, 'max' => $maxPriceInput] as $bound => $value) {
    if ($value === '') {
        continue;
    }
    $price = filter_var($value, FILTER_VALIDATE_FLOAT);
    if ($price === false || $price < 0 || $price > 99999999.99) {
        $filterError = 'Enter valid non-negative price limits.';
    } elseif ($bound === 'min') {
        $minPrice = $price;
    } else {
        $maxPrice = $price;
    }
}
if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
    $filterError = 'Minimum price cannot be greater than maximum price.';
}

try {
    $categoryStmt = $pdo->query("SELECT DISTINCT p.category FROM products p INNER JOIN vendors v ON v.id=p.vendor_id WHERE p.status='approved' AND p.deleted_at IS NULL AND v.status='approved' ORDER BY p.category");
    $availableCategories = $categoryStmt->fetchAll(PDO::FETCH_COLUMN);
    $categories = array_values(array_unique(array_merge($categories, $availableCategories)));
    $sellerStmt = $pdo->query("SELECT DISTINCT v.id,v.shop_name FROM vendors v INNER JOIN products p ON p.vendor_id=v.id WHERE p.status='approved' AND p.deleted_at IS NULL AND v.status='approved' ORDER BY v.shop_name");
    $sellers = $sellerStmt->fetchAll(PDO::FETCH_ASSOC);
    $suggestionStmt = $pdo->query("SELECT name FROM products WHERE status='approved' AND deleted_at IS NULL ORDER BY view_count DESC, name ASC LIMIT 200");
    $searchSuggestions = $suggestionStmt->fetchAll(PDO::FETCH_COLUMN);

    if ($filterError === '') {
        $where = ["p.status='approved'", 'p.deleted_at IS NULL', "v.status='approved'"];
        $params = [];
        if ($category !== '') {
            $where[] = 'p.category=?';
            $params[] = $category;
        }
        if ($sellerId !== null) {
            $where[] = 'v.id=?';
            $params[] = $sellerId;
        }
        if ($minPrice !== null) {
            $where[] = 'p.price>=?';
            $params[] = $minPrice;
        }
        if ($maxPrice !== null) {
            $where[] = 'p.price<=?';
            $params[] = $maxPrice;
        }
        if ($query !== '') {
            $searchCondition = shop_search_condition($query);
            $where[] = $searchCondition['sql'];
            array_push($params, ...$searchCondition['params']);
        }
        $whereSql = implode(' AND ', $where);

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p INNER JOIN vendors v ON v.id=p.vendor_id WHERE $whereSql");
        $countStmt->execute($params);
        $totalProducts = (int)$countStmt->fetchColumn();
        $totalPages = max(1, (int)ceil($totalProducts / $perPage));
        $pageNumber = min($pageNumber, $totalPages);
        $offset = ($pageNumber - 1) * $perPage;

        $productsStmt = $pdo->prepare("SELECT p.*,v.shop_name AS seller,v.store_open AS seller_open FROM products p INNER JOIN vendors v ON v.id=p.vendor_id WHERE $whereSql ORDER BY $orderBy LIMIT ? OFFSET ?");
        foreach ($params as $index => $value) {
            $productsStmt->bindValue($index + 1, $value);
        }
        $productsStmt->bindValue(count($params) + 1, $perPage, PDO::PARAM_INT);
        $productsStmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
        $productsStmt->execute();
        $products = $productsStmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Throwable $e) {
    error_log('Product catalog lookup failed: ' . $e->getMessage());
    $shopError = 'The product catalog is temporarily unavailable. Please try again later.';
}
?>
<section class="page-head">
    <div class="container"><p class="section-label">Grocery store</p><h1><?= $category ? esc($category) : 'All grocery products' ?></h1></div>
</section>
<section class="section">
    <div class="container">
        <?php if ($shopError): ?><p class="form-error" role="alert"><?= esc($shopError) ?></p><?php endif; ?>
        <?php if ($shopContentHtml !== ''): ?><div class="auth-content-blocks"><?= $shopContentHtml ?></div><?php endif; ?>
        <form class="shop-toolbar" method="get" action="<?= esc(app_url('shop')) ?>" data-shop-filter-form>
            <label class="shop-search-field"><span>Search products</span><div class="shop-voice-controls"><input name="q" list="shop-search-suggestions" maxlength="120" value="<?= esc($query) ?>" placeholder="Search products or scan barcode"><select data-voice-language aria-label="Voice search language"><option value="en-IN">English</option><option value="hi-IN">हिन्दी</option></select><button type="button" data-voice-search>Use voice</button><button type="button" data-camera-barcode-search>Scan barcode/QR</button><button type="button" data-stop-barcode-scan hidden>Stop camera</button></div><video data-barcode-camera playsinline muted hidden></video><small data-voice-status aria-live="polite">Voice recognition may be processed by your browser provider.</small><small data-barcode-status aria-live="polite">Camera scanning is browser-based and starts only after permission.</small></label>
            <datalist id="shop-search-suggestions"><?php foreach (array_slice($searchSuggestions, 0, 200) as $suggestion): ?><option value="<?= esc((string)$suggestion) ?>"><?php endforeach; ?></datalist>
            <label><span>Category</span><select name="category"><option value="">All categories</option><?php foreach ($categories as $availableCategory): ?><option value="<?= esc($availableCategory) ?>" <?= $category === $availableCategory ? 'selected' : '' ?>><?= esc($availableCategory) ?></option><?php endforeach; ?></select></label>
            <label><span>Seller</span><select name="seller"><option value="">All sellers</option><?php foreach ($sellers as $availableSeller): ?><option value="<?= (int)$availableSeller['id'] ?>" <?= $sellerId === (int)$availableSeller['id'] ? 'selected' : '' ?>><?= esc($availableSeller['shop_name']) ?></option><?php endforeach; ?></select></label>
            <label><span>Minimum price</span><input name="min_price" type="number" min="0" step="0.01" value="<?= esc($minPriceInput) ?>"></label>
            <label><span>Maximum price</span><input name="max_price" type="number" min="0" step="0.01" value="<?= esc($maxPriceInput) ?>"></label>
            <label><span>Sort by</span><select name="sort"><option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option><option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Most viewed</option><option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Top rated</option><option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price: low to high</option><option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price: high to low</option><option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name</option><option value="discount" <?= $sort === 'discount' ? 'selected' : '' ?>>Biggest discount</option></select></label>
            <button class="button primary" type="submit">Apply filters</button>
            <a href="<?= esc(app_url('shop')) ?>" data-shop-loading-link>Clear filters</a>
        </form>
        <?php if ($filterError): ?><p class="form-error" role="alert"><?= esc($filterError) ?></p><?php endif; ?>
        <p><?= number_format($totalProducts) ?> products found<?php if (!$filterError && $totalProducts > 0): ?> · Page <?= $pageNumber ?> of <?= $totalPages ?><?php endif; ?></p>
        <p class="sr-only" data-shop-loading-status role="status" aria-live="polite" hidden>Loading products…</p>
        <div class="product-grid product-grid-skeleton" data-shop-skeleton aria-hidden="true" hidden>
            <?php for ($skeletonIndex = 0; $skeletonIndex < 8; $skeletonIndex++): ?>
                <article class="product-skeleton-card"><span class="product-skeleton-block product-skeleton-image"></span><span class="product-skeleton-block product-skeleton-title"></span><span class="product-skeleton-block product-skeleton-price"></span></article>
            <?php endfor; ?>
        </div>
        <?php if (!$shopError && !$filterError && !$products): ?>
            <div class="empty-state" data-shop-empty><h2>No matching products</h2><p><?= $category !== '' ? 'No products are currently listed in this category.' : 'Try another name or category.' ?></p></div>
        <?php elseif ($products): ?>
            <div class="product-grid" data-shop-results>
                <?php foreach ($products as $product) require __DIR__ . '/../parts/product-card.php'; ?>
            </div>
            <?php if ($totalPages > 1): ?>
                <?php
                $pageLink = static function (int $number) use ($query, $category, $sellerInput, $minPriceInput, $maxPriceInput, $sort): string {
                    return app_url('shop', ['q' => $query, 'category' => $category, 'seller' => $sellerInput, 'min_price' => $minPriceInput, 'max_price' => $maxPriceInput, 'sort' => $sort, 'p' => $number]);
                };
                $startPage = max(1, $pageNumber - 2);
                $endPage = min($totalPages, $pageNumber + 2);
                ?>
                <nav class="pagination" aria-label="Product pages">
                    <?php if ($pageNumber > 1): ?><a href="<?= esc($pageLink($pageNumber - 1)) ?>" aria-label="Previous page" data-shop-loading-link>Previous</a><?php endif; ?>
                    <?php if ($startPage > 1): ?><a href="<?= esc($pageLink(1)) ?>" data-shop-loading-link>1</a><span aria-hidden="true">…</span><?php endif; ?>
                    <?php for ($page = $startPage; $page <= $endPage; $page++): ?><a class="<?= $page === $pageNumber ? 'active' : '' ?>" href="<?= esc($pageLink($page)) ?>" aria-current="<?= $page === $pageNumber ? 'page' : 'false' ?>" data-shop-loading-link><?= $page ?></a><?php endfor; ?>
                    <?php if ($endPage < $totalPages): ?><span aria-hidden="true">…</span><a href="<?= esc($pageLink($totalPages)) ?>" data-shop-loading-link><?= $totalPages ?></a><?php endif; ?>
                    <?php if ($pageNumber < $totalPages): ?><a href="<?= esc($pageLink($pageNumber + 1)) ?>" aria-label="Next page" data-shop-loading-link>Next</a><?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
