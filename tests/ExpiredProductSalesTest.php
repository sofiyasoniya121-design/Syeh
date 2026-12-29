<?php
declare(strict_types=1);

$cartSource = file_get_contents(__DIR__ . '/../app/pages/cart.php');
$checkoutSource = file_get_contents(__DIR__ . '/../app/pages/checkout.php');
$productCardSource = file_get_contents(__DIR__ . '/../app/parts/product-card.php');
$substitutionSource = file_get_contents(__DIR__ . '/../app/cart-substitutions.php');
if (!is_string($cartSource)
    || substr_count($cartSource, 'product_is_expired(') < 2
    || !str_contains($cartSource, 'p.expiry_date')) {
    throw new RuntimeException('Cart add and availability checks must reject expired products.');
}
if (!is_string($checkoutSource)
    || substr_count($checkoutSource, 'product_is_expired(') < 2
    || substr_count($checkoutSource, 'p.expiry_date') < 2) {
    throw new RuntimeException('Checkout must revalidate expiry before and during order placement.');
}
if (!is_string($productCardSource)
    || !str_contains($productCardSource, 'product_is_expired(')
    || !is_string($substitutionSource)
    || !str_contains($substitutionSource, 'p.expiry_date>=CURRENT_DATE')) {
    throw new RuntimeException('Expired products must not be offered as purchasable items or alternatives.');
}

fwrite(STDOUT, "Expired product purchase safeguards passed.\n");
