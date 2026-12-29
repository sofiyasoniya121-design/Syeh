<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/wishlist-sharing.php';

$message = wishlist_share_message([
    ['name' => "Fresh\nApples", 'url' => 'https://alienterprise.co.in/product?id=12'],
    ['name' => 'Whole wheat flour', 'url' => 'https://alienterprise.co.in/product?id=34'],
]);
if ($message !== "My saved products:\n- Fresh Apples: https://alienterprise.co.in/product?id=12\n- Whole wheat flour: https://alienterprise.co.in/product?id=34") {
    throw new RuntimeException('Wishlist share text should include sanitized product names and HTTPS links.');
}

foreach ([
    [['name' => 'Product', 'url' => 'http://example.com/product?id=1']],
    [['name' => 'Product', 'url' => 'https://user@example.com/product?id=1']],
    [['name' => '', 'url' => 'https://example.com/product?id=1']],
    [],
] as $invalidItems) {
    try {
        wishlist_share_message($invalidItems);
    } catch (InvalidArgumentException) {
        continue;
    }
    throw new RuntimeException('Invalid wishlist share data should be rejected.');
}

fwrite(STDOUT, "Wishlist share checks passed.\n");
