<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/customer-cart.php';

function assertCustomerCartSame($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

assertCustomerCartSame(
    [4 => ['id' => 4, 'qty' => 2], 7 => ['id' => 7, 'qty' => 1]],
    customer_cart_normalize([
        '4' => ['id' => 999, 'qty' => 2],
        '7' => ['id' => 7, 'qty' => 1],
        '-1' => ['id' => -1, 'qty' => 3],
        '9' => ['id' => 9, 'qty' => 0],
    ]),
    'Cart entries should be normalized by product key and invalid quantities discarded.'
);

assertCustomerCartSame(
    [4 => ['id' => 4, 'qty' => 20]],
    customer_cart_merge(
        [4 => ['id' => 4, 'qty' => 15]],
        [4 => ['id' => 4, 'qty' => 10]]
    ),
    'Guest and saved quantities should merge without exceeding the per-item cart limit.'
);

assertCustomerCartSame(
    [4 => ['id' => 4, 'qty' => 8], 7 => ['id' => 7, 'qty' => 3]],
    customer_cart_merge(
        [4 => ['id' => 4, 'qty' => 8], 7 => ['id' => 7, 'qty' => 2]],
        [4 => ['id' => 4, 'qty' => 5], 7 => ['id' => 7, 'qty' => 3]],
        [4 => ['id' => 4, 'qty' => 5], 7 => ['id' => 7, 'qty' => 2]]
    ),
    'Unchanged local items should accept remote updates while intentional local edits are synchronized.'
);

assertCustomerCartSame(
    [4 => ['id' => 4, 'qty' => 8]],
    customer_cart_merge(
        [4 => ['id' => 4, 'qty' => 8], 7 => ['id' => 7, 'qty' => 2]],
        [4 => ['id' => 4, 'qty' => 5]],
        [4 => ['id' => 4, 'qty' => 5], 7 => ['id' => 7, 'qty' => 2]]
    ),
    'Removing an item locally should remove it from the saved cart.'
);

fwrite(STDOUT, "Customer cart persistence checks passed.\n");
