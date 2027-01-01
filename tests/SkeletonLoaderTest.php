<?php
declare(strict_types=1);

$shopPage = file_get_contents(__DIR__ . '/../app/pages/shop.php');
$appScript = file_get_contents(__DIR__ . '/../assets/js/app.js');
$styleSheet = file_get_contents(__DIR__ . '/../assets/css/style.css');
$index = file_get_contents(__DIR__ . '/../index.php');
if (!is_string($shopPage) || !is_string($appScript) || !is_string($styleSheet) || !is_string($index)) {
    throw new RuntimeException('Shop skeleton loader source could not be read.');
}

foreach ([
    [$shopPage, 'data-shop-skeleton'],
    [$shopPage, 'data-shop-loading-status'],
    [$shopPage, 'data-shop-filter-form'],
    [$shopPage, 'data-shop-loading-link'],
    [$appScript, 'showShopLoading'],
    [$appScript, "event.ctrlKey"],
    [$styleSheet, 'product-skeleton-shimmer'],
    [$styleSheet, 'prefers-reduced-motion:reduce'],
    [$index, 'style.min.css?v=20270101-1'],
    [$index, 'app.min.js?v=20270101-1'],
] as [$source, $required]) {
    if (!str_contains($source, $required)) {
        throw new RuntimeException('Shop skeleton loader behavior is missing: ' . $required);
    }
}

fwrite(STDOUT, "Skeleton loader checks passed.\n");
