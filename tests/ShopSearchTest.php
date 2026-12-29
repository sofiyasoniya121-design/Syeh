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
assertShopSearchSame('8901234567890', shop_search_barcode(' 8901234567890 '), 'Barcode scanner input should be trimmed and recognized.');
assertShopSearchSame(null, shop_search_barcode('12345'), 'Short numeric product searches should not be treated as barcodes.');
assertShopSearchSame(null, shop_search_barcode('89012345x7890'), 'Non-numeric input should not be treated as a barcode.');
$barcodeCondition = shop_search_condition('8901234567890');
assertShopSearchSame(true, str_starts_with($barcodeCondition['sql'], '(p.barcode_number=? OR '), 'Scanner input should generate an exact barcode lookup.');
assertShopSearchSame('8901234567890', $barcodeCondition['params'][0], 'Barcode lookup values must be bound parameters.');
assertShopSearchSame(['sql' => '', 'params' => []], shop_search_condition(''), 'Empty search should not create a SQL condition.');

$long = str_repeat('a', 121);
assertShopSearchSame(120, strlen(normalize_shop_search_query($long)), 'Shop search should be bounded.');

fwrite(STDOUT, "Shop search normalization checks passed.\n");
