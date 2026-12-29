<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

function assertShopSearchSame($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

assertShopSearchSame('Aashirvaad atta', normalize_shop_search_query('  Aashirvaad   atta  '), 'Shop search whitespace should be normalized.');
assertShopSearchSame(['Aashirvaad', 'atta'], shop_search_terms('Aashirvaad atta'), 'Shop search should split unique terms.');
assertShopSearchSame([], shop_search_terms(''), 'Empty search should have no terms.');

$long = str_repeat('a', 121);
assertShopSearchSame(120, strlen(normalize_shop_search_query($long)), 'Shop search should be bounded.');

fwrite(STDOUT, "Shop search normalization checks passed.\n");
