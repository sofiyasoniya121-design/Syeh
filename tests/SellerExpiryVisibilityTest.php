<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$sellerDashboard = file_get_contents(__DIR__ . '/../app/pages/seller-dashboard.php');
if (!is_string($sellerDashboard)
    || !str_contains($sellerDashboard, 'SELECT id,name,batch_number,expiry_date,stock')
    || !str_contains($sellerDashboard, "vendor_id=? AND status='approved' AND deleted_at IS NULL")
    || !str_contains($sellerDashboard, 'stock>0 AND expiry_date IS NOT NULL')
    || !str_contains($sellerDashboard, 'ORDER BY expiry_date ASC,id ASC')
    || !str_contains($sellerDashboard, 'Expiry-first stock review')
    || !str_contains($sellerDashboard, 'multi-batch allocation is not enabled')) {
    throw new RuntimeException('Seller expiry review must be seller-scoped, include stocked approved products, and disclose its limits.');
}

$_SESSION = ['app_language' => 'hi'];
if (app_translate('Expiry-first stock review') !== 'समाप्ति तारीख के क्रम में स्टॉक समीक्षा'
    || app_translate('No in-stock products have an expiry date recorded.') !== 'किसी स्टॉक वाले उत्पाद की समाप्ति तारीख दर्ज नहीं है।') {
    throw new RuntimeException('Seller expiry review messages must be available in Hindi.');
}

fwrite(STDOUT, "Seller expiry visibility checks passed.\n");
