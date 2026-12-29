<?php
declare(strict_types=1);

$source = file_get_contents(__DIR__ . '/../app/pages/home.php');
if (!is_string($source)) {
    throw new RuntimeException('Homepage source could not be read.');
}

foreach ([
    'if (($user[\'role\'] ?? \'\') === \'customer\')',
    "o.user_id=? AND o.payment_status='paid'",
    'FROM wishlist w',
    'w.user_id=?',
    'p.category IN ($categoryPlaceholders)',
    "p.status='approved' AND p.deleted_at IS NULL AND v.status='approved'",
    'Based on your orders and saved items',
] as $required) {
    if (!str_contains($source, $required)) {
        throw new RuntimeException('Personalized storefront feed safeguard is missing: ' . $required);
    }
}

fwrite(STDOUT, "Personalized product feed checks passed.\n");
