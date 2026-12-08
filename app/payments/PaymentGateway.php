<?php
declare(strict_types=1);

interface PaymentGateway
{
    public function initiate(array $order): array;
    public function verify(array $payload): bool;
}
