<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../payments/CashfreeOrderLifecycle.php';

$gateway = new CashfreeGateway();
if (!$gateway->isSandboxApiConfigured()) {
    fwrite(STDERR, "Cashfree sandbox API settings are not configured.\n");
    exit(1);
}

try {
    CashfreeOrderLifecycle::expireDue(db(), $gateway);
} catch (Throwable $e) {
    error_log('Cashfree pending-order expiry scan failed: ' . $e->getMessage());
    fwrite(STDERR, "Cashfree pending-order expiry scan failed.\n");
    exit(1);
}
fwrite(STDOUT, "Cashfree pending-order expiry scan completed.\n");
