<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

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
