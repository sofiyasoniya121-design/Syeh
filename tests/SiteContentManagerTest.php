<?php
declare(strict_types=1);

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
if (!isset(site_content_supported_pages()['about'], site_content_supported_pages()['contact'])) {
    throw new RuntimeException('About and Contact should be available in the content manager.');
}

fwrite(STDOUT, "Site content manager path checks passed.\n");
