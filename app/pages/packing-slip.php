<?php
if (!$user || (string)($user['role'] ?? '') !== 'seller') {
    require_role(['seller'], 'seller-login');
}

$packingSlipOrderId = filter_var($_GET['order_id'] ?? null, FILTER_VALIDATE_INT);
$packingSlip = null;
$packingSlipItems = [];
$packingSlipError = '';
$packingSlipVendorId = current_vendor_id($pdo);
if ($packingSlipVendorId === null) {
    http_response_code(403);
    $packingSlipError = 'An approved seller account is required to view packing slips.';
} elseif ($packingSlipOrderId === false || $packingSlipOrderId < 1) {
    http_response_code(404);
    $packingSlipError = 'Packing slip not found.';
} else {
    try {
        $slipStmt = $pdo->prepare(
            "SELECT o.order_number,o.customer_name,o.mobile,o.address,o.city,o.state,o.pincode,o.created_at,
                    s.status AS shipment_status,s.tracking_id
             FROM orders o
             INNER JOIN order_shipments s ON s.order_id=o.id
             WHERE o.id=? AND s.vendor_id=?
               AND s.status NOT IN ('cancelled','returned','refunded')
             LIMIT 1"
        );
        $slipStmt->execute([$packingSlipOrderId, $packingSlipVendorId]);
        $packingSlip = $slipStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if (!$packingSlip) {
            http_response_code(404);
            $packingSlipError = 'Packing slip not found for this store.';
        } else {
            $itemsStmt = $pdo->prepare(
                'SELECT oi.product_name,oi.quantity,p.unit,p.sku
                 FROM order_items oi
                 LEFT JOIN products p ON p.id=oi.product_id
                 WHERE oi.order_id=? AND oi.vendor_id=?
                 ORDER BY oi.id'
            );
            $itemsStmt->execute([$packingSlipOrderId, $packingSlipVendorId]);
            $packingSlipItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Throwable $e) {
        error_log('Seller packing slip lookup failed: ' . $e->getMessage());
        $packingSlip = null;
        $packingSlipItems = [];
        $packingSlipError = 'The packing slip is temporarily unavailable.';
    }
}
?>
<section class="section">
    <div class="container invoice-printable">
        <?php if ($packingSlipError !== ''): ?>
            <p class="form-error" role="alert"><?= esc($packingSlipError) ?></p>
        <?php elseif ($packingSlip): ?>
            <div class="invoice-actions"><a class="button ghost" href="<?= esc(app_url('seller-dashboard', ['tab' => 'orders'])) ?>">Back to orders</a><button class="button primary" type="button" data-print-invoice>Print packing slip</button></div>
            <article class="invoice-sheet packing-slip-sheet">
                <header class="invoice-heading"><div><p class="section-label">Alien Enterprise</p><h1>Packing slip</h1><p>Order <?= esc($packingSlip['order_number']) ?></p></div><div><strong><?= esc(ucwords(str_replace('_', ' ', (string)$packingSlip['shipment_status']))) ?></strong><p><?= esc(date('d M Y, H:i', strtotime((string)$packingSlip['created_at']))) ?></p><?php if (!empty($packingSlip['tracking_id'])): ?><p>Tracking: <?= esc($packingSlip['tracking_id']) ?></p><?php endif; ?></div></header>
                <div class="invoice-address"><section><h2>Deliver to</h2><strong><?= esc($packingSlip['customer_name']) ?></strong><p><?= nl2br(esc($packingSlip['address'])) ?><br><?= esc(trim((string)$packingSlip['city'] . ', ' . (string)$packingSlip['state'])) ?> <?= esc($packingSlip['pincode']) ?></p><p><?= esc($packingSlip['mobile']) ?></p></section><section><h2>Items in this shipment</h2><p><?= count($packingSlipItems) ?> product line<?= count($packingSlipItems) === 1 ? '' : 's' ?></p></section></div>
                <div class="table-wrap"><table><thead><tr><th>Item</th><th>SKU</th><th>Pack</th><th>Quantity</th></tr></thead><tbody><?php foreach ($packingSlipItems as $item): ?><tr><td><?= esc($item['product_name']) ?></td><td><?= esc(($item['sku'] ?? '') !== '' ? $item['sku'] : '—') ?></td><td><?= esc($item['unit'] ?? '—') ?></td><td><?= (int)$item['quantity'] ?></td></tr><?php endforeach; ?></tbody></table></div>
                <p class="invoice-footnote">This slip contains only items assigned to your store. It is not a carrier-issued shipping label.</p>
            </article>
        <?php endif; ?>
    </div>
</section>
