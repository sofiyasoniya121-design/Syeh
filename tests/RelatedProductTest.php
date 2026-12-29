<?php
declare(strict_types=1);

$source = file_get_contents(__DIR__ . '/../app/pages/product.php');
if ($source === false) {
    throw new RuntimeException('Product page source could not be read.');
}

foreach ([
    "AND p.category=?",
    "AND p.id<>?",
    "LIMIT 4",
    'Related products',
] as $required) {
    if (!str_contains($source, $required)) {
        throw new RuntimeException('Related product safeguard is missing: ' . $required);
    }
}

fwrite(STDOUT, "Related product safeguards passed.\n");
