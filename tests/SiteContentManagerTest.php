<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/site-content.php';

$contentImage = '/assets/uploads/site-content/0123456789abcdef0123456789abcdef.webp';
$expectedPath = dirname(__DIR__) . '/assets/uploads/site-content/0123456789abcdef0123456789abcdef.webp';
if (site_content_image_path($contentImage) !== $expectedPath) {
    throw new RuntimeException('A valid site content image should resolve to the managed upload directory.');
}
foreach ([
    '/assets/uploads/products/0123456789abcdef0123456789abcdef.webp',
    '/assets/uploads/site-content/../secret.webp',
    'https://example.com/image.webp',
] as $unmanagedPath) {
    if (site_content_image_path($unmanagedPath) !== null) {
        throw new RuntimeException('Only managed site content uploads may resolve to local files.');
    }
}
if (count(site_content_supported_pages()) !== 16
    || site_content_supported_pages()['home'] !== 'Home page'
    || site_content_supported_pages()['shop'] !== 'Shop page'
    || site_content_supported_pages()['support'] !== 'Support page'
    || site_content_supported_pages()['image-credits'] !== 'Image credits'
    || site_content_supported_pages()['forgot-password'] !== 'Password recovery'
    || site_content_supported_pages()['login'] !== 'Customer sign in'
    || site_content_supported_pages()['register'] !== 'Customer registration'
    || site_content_supported_pages()['vendor-register'] !== 'Seller registration') {
    throw new RuntimeException('Public, account entry, informational, and policy pages should be available in the content manager.');
}
$orderedBlocks = site_content_reorder_blocks([
    ['id' => 1, 'sort_order' => 10],
    ['id' => 2, 'sort_order' => 20],
    ['id' => 3, 'sort_order' => 30],
], 2, 'up');
if (array_column($orderedBlocks, 'id') !== [2, 1, 3]
    || array_column($orderedBlocks, 'sort_order') !== [10, 20, 30]) {
    throw new RuntimeException('Moving a page block up should swap it with the preceding block and normalize positions.');
}
$orderedBlocks = site_content_reorder_blocks($orderedBlocks, 2, 'down');
if (array_column($orderedBlocks, 'id') !== [1, 2, 3]) {
    throw new RuntimeException('Moving a page block down should swap it with the following block.');
}
foreach ([[1, 'up'], [3, 'down']] as [$blockId, $direction]) {
    try {
        site_content_reorder_blocks($orderedBlocks, $blockId, $direction);
        throw new RuntimeException('Moving beyond the first or last block should be rejected.');
    } catch (InvalidArgumentException $e) {
        // Expected boundary validation.
    }
}
$orderedBlocks = site_content_reorder_blocks([
    ['id' => 3, 'sort_order' => 10],
    ['id' => 1, 'sort_order' => 10],
    ['id' => 2, 'sort_order' => 20],
], 1, 'down');
if (array_column($orderedBlocks, 'id') !== [3, 1, 2]) {
    throw new RuntimeException('Blocks with matching positions should use their displayed ID order before moving.');
}
try {
    site_content_reorder_blocks($orderedBlocks, 1, 'sideways');
    throw new RuntimeException('Unsupported block-move directions should be rejected.');
} catch (InvalidArgumentException $e) {
    // Expected direction validation.
}
$safeBody = site_content_text_html('<script>alert(1)</script> [link:terms|Read terms]');
$expectedTermsUrl = rtrim(app_base(), '/') . '/terms';
if ($safeBody !== '&lt;script&gt;alert(1)&lt;/script&gt; <a href="' . $expectedTermsUrl . '">Read terms</a>') {
    throw new RuntimeException('Page content should escape markup and allow only internal page links.');
}
$unsupportedLink = site_content_text_html('[link:admin-dashboard|Admin]');
if ($unsupportedLink !== '[link:admin-dashboard|Admin]') {
    throw new RuntimeException('Links to non-public pages must remain inert text.');
}

fwrite(STDOUT, "Site content manager path checks passed.\n");
