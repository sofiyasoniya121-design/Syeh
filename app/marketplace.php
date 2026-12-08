<?php
declare(strict_types=1);

function marketplace_products(): array {
    require_once __DIR__ . '/demo.php';
    return demo_products();
}
