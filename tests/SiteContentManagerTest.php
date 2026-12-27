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
if (count(site_content_supported_pages()) !== 13
    || site_content_supported_pages()['home'] !== 'Home page'
    || site_content_supported_pages()['forgot-password'] !== 'Password recovery'
    || site_content_supported_pages()['login'] !== 'Customer sign in'
    || site_content_supported_pages()['register'] !== 'Customer registration'
    || site_content_supported_pages()['vendor-register'] !== 'Seller registration') {
    throw new RuntimeException('Public, account entry, informational, and policy pages should be available in the content manager.');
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
