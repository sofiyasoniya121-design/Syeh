<?php
if (!$user) {
    header('Location: ' . app_url('login'));
    exit;
}

$orderId = filter_var($_GET['order_id'] ?? null, FILTER_VALIDATE_INT);
$role = (string)($user['role'] ?? '');
$sellerInvoice = $role === 'seller';
$invoiceOrder = null;
$invoiceItems = [];
$invoiceError = '';
$invoiceTaxBreakdown = ['cgst' => 0.0, 'sgst' => 0.0, 'igst' => 0.0];
$invoiceSellerGstin = '';
if ($orderId === false || $orderId < 1) {
    http_response_code(404);
    $invoiceError = 'Invoice not found.';
} else {
    try {
        $params = [$orderId];
        $where = 'o.id=?';
        if ($role === 'customer') {
            $where .= ' AND o.user_id=?';
            $params[] = (int)$user['id'];
        } elseif ($sellerInvoice) {
            $vendorId = current_vendor_id($pdo);
            if ($vendorId === null) {
                throw new RuntimeException('An approved seller account is required.');
            }
            $where .= ' AND EXISTS (SELECT 1 FROM order_items scoped_items WHERE scoped_items.order_id=o.id AND scoped_items.vendor_id=?)';
            $params[] = $vendorId;
        } elseif (!in_array($role, ['admin', 'super_admin'], true)) {
            http_response_code(403);
            throw new RuntimeException('This account cannot view order invoices.');
        }
        $orderStmt = $pdo->prepare("SELECT o.id,o.order_number,o.customer_name,o.mobile,o.email,o.address,o.city,o.state,o.pincode,o.buyer_gstin,o.buyer_business_name,o.buyer_business_address,o.subtotal,o.discount_amount,o.coupon_code,o.delivery_fee,o.tax_amount,o.total,o.payment_method,o.payment_reference,o.payment_status,o.created_at FROM orders o WHERE $where");
        $orderStmt->execute($params);
        $invoiceOrder = $orderStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if (!$invoiceOrder) {
            http_response_code(404);
            throw new RuntimeException('Invoice not found.');
        }
        $businessProfile = business_profile();
        $invoiceTaxBreakdown = gst_invoice_tax_breakdown(
            (float)$invoiceOrder['tax_amount'],
            'uttarakhand',
            (string)$invoiceOrder['state']
        );
        if ($sellerInvoice) {
            $vendorId = current_vendor_id($pdo);
            if ($vendorId !== null) {
                $vendorGstinStmt = $pdo->prepare('SELECT gstin FROM vendors WHERE id=?');
                $vendorGstinStmt->execute([$vendorId]);
                $invoiceSellerGstin = trim((string)($vendorGstinStmt->fetchColumn() ?: ''));
            }
        }
        $itemSql = 'SELECT oi.product_name,oi.quantity,oi.price,oi.subtotal,p.sku,p.hsn_code FROM order_items oi LEFT JOIN products p ON p.id=oi.product_id WHERE oi.order_id=?';
        $itemParams = [$orderId];
        if ($sellerInvoice) {
            $itemSql .= ' AND oi.vendor_id=?';
            $itemParams[] = $vendorId;
        }
        $itemSql .= ' ORDER BY oi.id';
        $itemsStmt = $pdo->prepare($itemSql);
        $itemsStmt->execute($itemParams);
        $invoiceItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        if ($e instanceof RuntimeException) {
            $invoiceError = $e->getMessage();
        } else {
            error_log('Order invoice lookup failed: ' . $e->getMessage());
            $invoiceError = 'The invoice is temporarily unavailable.';
        }
    }
}
?>
<section class="section">
    <div class="container invoice-printable">
        <?php if ($invoiceError): ?>
            <p class="form-error" role="alert"><?= esc($invoiceError) ?></p>
        <?php elseif ($invoiceOrder): ?>
            <div class="invoice-actions"><a class="button ghost" href="<?= esc(app_url($sellerInvoice ? 'seller-dashboard' : 'orders')) ?>">Back</a><button class="button primary" type="button" data-print-invoice>Print invoice</button></div>
            <article class="invoice-sheet">
                <header class="invoice-heading"><div><p class="section-label">Alien Enterprise</p><h1>GST invoice</h1><p>GSTIN: <?= esc(business_profile()['gstin']) ?></p><?php if ($invoiceSellerGstin !== ''): ?><p>Seller GSTIN: <?= esc($invoiceSellerGstin) ?></p><?php endif; ?></div><div><strong><?= esc($invoiceOrder['order_number']) ?></strong><p><?= esc(date('d M Y, H:i', strtotime((string)$invoiceOrder['created_at']))) ?></p></div></header>
                <div class="invoice-address"><section><h2>Bill to</h2><strong><?= esc($invoiceOrder['customer_name']) ?></strong><p><?= esc($invoiceOrder['address']) ?><br><?= esc(trim((string)$invoiceOrder['city'] . ', ' . (string)$invoiceOrder['state'])) ?> <?= esc($invoiceOrder['pincode']) ?></p><p><?= esc($invoiceOrder['mobile']) ?><?= !empty($invoiceOrder['email']) ? ' · ' . esc($invoiceOrder['email']) : '' ?></p><?php if (!empty($invoiceOrder['buyer_gstin'])): ?><hr><h3>Business invoice details</h3><strong><?= esc($invoiceOrder['buyer_business_name']) ?></strong><p>Buyer GSTIN: <?= esc($invoiceOrder['buyer_gstin']) ?></p><p><?= nl2br(esc($invoiceOrder['buyer_business_address'])) ?></p><?php endif; ?></section><section><h2>Payment</h2><p><?= esc(strtoupper((string)$invoiceOrder['payment_method'])) ?> · <?= esc(ucfirst((string)$invoiceOrder['payment_status'])) ?></p><p>Reference: <?= esc($invoiceOrder['payment_reference'] ?: 'Not available') ?></p></section></div>
                <div class="table-wrap"><table><thead><tr><th>Item</th><th>SKU / HSN</th><th>Qty</th><th>Unit price</th><th>Line total</th></tr></thead><tbody><?php foreach ($invoiceItems as $item): ?><tr><td><?= esc($item['product_name']) ?></td><td><?= esc(($item['sku'] ?? '') !== '' ? (string)$item['sku'] : '—') ?><?= !empty($item['hsn_code']) ? '<br>HSN ' . esc((string)$item['hsn_code']) : '' ?></td><td><?= (int)$item['quantity'] ?></td><td>₹<?= number_format((float)$item['price'], 2) ?></td><td>₹<?= number_format((float)$item['subtotal'], 2) ?></td></tr><?php endforeach; ?></tbody></table></div>
                <?php if ($sellerInvoice): ?><p class="invoice-total"><strong>Seller item subtotal: ₹<?= number_format(array_sum(array_map(static fn(array $item): float => (float)$item['subtotal'], $invoiceItems)), 2) ?></strong></p><?php else: ?><div class="invoice-total"><p>Subtotal: ₹<?= number_format((float)$invoiceOrder['subtotal'], 2) ?></p><?php if ((float)$invoiceOrder['discount_amount'] > 0): ?><p>Discount <?= esc($invoiceOrder['coupon_code'] ?? '') ?>: −₹<?= number_format((float)$invoiceOrder['discount_amount'], 2) ?></p><?php endif; ?><p>Delivery: ₹<?= number_format((float)$invoiceOrder['delivery_fee'], 2) ?></p><?php if ($invoiceTaxBreakdown['igst'] > 0): ?><p>IGST: ₹<?= number_format($invoiceTaxBreakdown['igst'], 2) ?></p><?php else: ?><p>CGST: ₹<?= number_format($invoiceTaxBreakdown['cgst'], 2) ?></p><p>SGST: ₹<?= number_format($invoiceTaxBreakdown['sgst'], 2) ?></p><?php endif; ?><strong>Total: ₹<?= number_format((float)$invoiceOrder['total'], 2) ?></strong></div><?php endif; ?>
                <p class="invoice-footnote">This printable invoice reflects the marketplace order record. Payment refunds and provider settlements are recorded separately.</p>
            </article>
        <?php endif; ?>
    </div>
</section>
