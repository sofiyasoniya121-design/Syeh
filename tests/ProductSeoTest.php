<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/product-seo.php';

$metadata = product_seo_metadata([
    'name' => 'Fresh & <b>Local</b> Apples',
    'description' => '<p> Juicy&nbsp; red apples <strong>from farms</strong>.</p>',
    'price' => '125.5',
    'stock' => 4,
    'brand' => 'Orchard',
    'sku' => 'APL-001',
    'seller_name' => 'Local Seller',
    'rating_avg' => '4.5',
    'review_count' => 2,
], 'https://alienterprise.co.in/product/fresh-apples', '/assets/uploads/products/apple.jpg');

if ($metadata['title'] !== 'Fresh & Local Apples'
    || $metadata['description'] !== 'Juicy red apples from farms.'
    || $metadata['image'] !== 'https://alienterprise.co.in/assets/uploads/products/apple.jpg') {
    throw new RuntimeException('Product SEO metadata should clean descriptions and canonicalize local images.');
}
$productSchema = $metadata['product_schema'];
if ($productSchema['@type'] !== 'Product'
    || $productSchema['offers']['price'] !== '125.50'
    || $productSchema['offers']['availability'] !== 'https://schema.org/InStock'
    || $productSchema['aggregateRating']['reviewCount'] !== 2
    || $productSchema['brand']['name'] !== 'Orchard'
    || $metadata['breadcrumb_schema']['itemListElement'][2]['item'] !== 'https://alienterprise.co.in/product/fresh-apples') {
    throw new RuntimeException('Product and breadcrumb structured data must reflect the approved product record.');
}

$emptyStock = product_seo_metadata([
    'name' => 'Out of stock product',
    'description' => '',
    'price' => 10,
    'stock' => 0,
    'rating_avg' => 0,
    'review_count' => 0,
], 'https://alienterprise.co.in/product/out-of-stock', 'javascript:alert(1)');
if ($emptyStock['product_schema']['offers']['availability'] !== 'https://schema.org/OutOfStock'
    || isset($emptyStock['product_schema']['aggregateRating'])
    || isset($emptyStock['product_schema']['image'])) {
    throw new RuntimeException('Unavailable ratings or unsafe image URLs must not enter structured data.');
}

fwrite(STDOUT, "Product SEO checks passed.\n");
