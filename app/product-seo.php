<?php
declare(strict_types=1);

function product_seo_metadata(array $product, string $canonicalUrl, string $imageUrl): array
{
    $name = html_entity_decode(strip_tags((string)($product['name'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
    if ($name === '') {
        throw new InvalidArgumentException('A product name is required for SEO metadata.');
    }

    $description = html_entity_decode(strip_tags((string)($product['description'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $description = preg_replace('/\s+/u', ' ', trim($description)) ?? '';
    if ($description === '') {
        $description = 'View product details, availability, seller information, and price on Alien Enterprise.';
    }
    if (function_exists('mb_substr')) {
        $description = mb_substr($description, 0, 320, 'UTF-8');
    } elseif (strlen($description) > 320) {
        $description = substr($description, 0, 320);
        while ($description !== '' && preg_match('//u', $description) !== 1) {
            $description = substr($description, 0, -1);
        }
    }

    $image = '';
    $imageUrl = trim($imageUrl);
    $imageParts = $imageUrl !== '' ? parse_url($imageUrl) : false;
    if (str_starts_with($imageUrl, '/') && !str_starts_with($imageUrl, '//')) {
        $image = 'https://alienterprise.co.in' . $imageUrl;
    } elseif (is_array($imageParts)
        && ($imageParts['scheme'] ?? '') === 'https'
        && !empty($imageParts['host'])
        && !isset($imageParts['user'])
        && !isset($imageParts['pass'])) {
        $image = $imageUrl;
    }

    $productSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $name,
        'description' => $description,
        'url' => $canonicalUrl,
        'offers' => [
            '@type' => 'Offer',
            'url' => $canonicalUrl,
            'priceCurrency' => 'INR',
            'price' => number_format(max(0, (float)($product['price'] ?? 0)), 2, '.', ''),
            'availability' => (int)($product['stock'] ?? 0) > 0
                ? 'https://schema.org/InStock'
                : 'https://schema.org/OutOfStock',
            'itemCondition' => 'https://schema.org/NewCondition',
        ],
    ];
    if ($image !== '') {
        $productSchema['image'] = [$image];
    }
    $brand = trim((string)($product['brand'] ?? ''));
    if ($brand !== '') {
        $productSchema['brand'] = ['@type' => 'Brand', 'name' => $brand];
    }
    $sku = trim((string)($product['sku'] ?? ''));
    if ($sku !== '') {
        $productSchema['sku'] = $sku;
    }
    $sellerName = trim((string)($product['seller_name'] ?? ''));
    if ($sellerName !== '') {
        $productSchema['offers']['seller'] = ['@type' => 'Organization', 'name' => $sellerName];
    }
    $rating = (float)($product['rating_avg'] ?? 0);
    $reviewCount = (int)($product['review_count'] ?? 0);
    if (is_finite($rating) && $rating >= 1 && $rating <= 5 && $reviewCount > 0) {
        $productSchema['aggregateRating'] = [
            '@type' => 'AggregateRating',
            'ratingValue' => round($rating, 2),
            'reviewCount' => $reviewCount,
            'bestRating' => 5,
            'worstRating' => 1,
        ];
    }

    return [
        'title' => $name,
        'description' => $description,
        'image' => $image,
        'product_schema' => $productSchema,
        'breadcrumb_schema' => [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => 'https://alienterprise.co.in/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Shop', 'item' => 'https://alienterprise.co.in/shop'],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $name, 'item' => $canonicalUrl],
            ],
        ],
    ];
}
