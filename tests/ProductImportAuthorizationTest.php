<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/product-images.php';

$hiddenImage = product_image_details([
    'image_url' => product_image_hidden_marker(),
    'category' => 'atta & flour',
    'sku' => 'AE-GRC-1001',
]);
if (empty($hiddenImage['hidden']) || $hiddenImage['url'] !== '' || $hiddenImage['attribution'] !== null) {
    throw new RuntimeException('An explicitly removed product photo must not fall back to another image.');
}
$fallbackImage = product_image_details(['image_url' => '', 'category' => 'atta & flour']);
if (!empty($fallbackImage['hidden']) || empty($fallbackImage['representative'])) {
    throw new RuntimeException('Products without an explicit removal must retain existing image fallback behavior.');
}

$pdoStub = new class extends PDO {
    public function __construct() {}
};

try {
    create_seller_product_from_url_import($pdoStub, 1, []);
    throw new RuntimeException('Seller URL imports must require product and image rights confirmation.');
} catch (InvalidArgumentException $e) {
    if (!str_contains($e->getMessage(), 'may use')) {
        throw $e;
    }
}

try {
    product_import_validate_url('http://example.com/product');
    throw new RuntimeException('Seller URL imports must reject non-HTTPS product pages.');
} catch (InvalidArgumentException) {
}

fwrite(STDOUT, "Seller product URL import checks passed.\n");
