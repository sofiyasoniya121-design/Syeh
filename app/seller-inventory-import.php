<?php
declare(strict_types=1);

function update_seller_inventory_from_xlsx(PDO $pdo, int $vendorId, int $actorUserId, array $products): array
{
    if ($vendorId < 1 || $actorUserId < 1 || !$products || count($products) > 250) {
        throw new InvalidArgumentException('Choose a valid seller and workbook inventory rows.');
    }

    $pdo->beginTransaction();
    try {
        $vendorLock = $pdo->prepare(
            "SELECT id FROM vendors WHERE id=? AND user_id=? AND status='approved' FOR UPDATE"
        );
        $vendorLock->execute([$vendorId, $actorUserId]);
        if (!$vendorLock->fetchColumn()) {
            throw new RuntimeException('Your approved store could not be verified.');
        }

        $findBySku = $pdo->prepare(
            "SELECT id,stock,status
             FROM products
             WHERE vendor_id=? AND sku=? AND status<>'deleted'
             ORDER BY id LIMIT 1 FOR UPDATE"
        );
        $updateStock = $pdo->prepare(
            "UPDATE products SET stock=? WHERE id=? AND vendor_id=? AND status='approved'"
        );
        $insertCount = $pdo->prepare(
            'INSERT INTO inventory_cycle_counts (vendor_id,product_id,actor_user_id,previous_stock,counted_stock,reason) VALUES (?,?,?,?,?,?)'
        );
        $updatedCount = 0;
        $seenSkus = [];
        foreach ($products as $product) {
            if (!is_array($product)) {
                throw new InvalidArgumentException('The workbook contains an invalid inventory row.');
            }
            $rowNumber = filter_var($product['row_number'] ?? null, FILTER_VALIDATE_INT);
            $skuInput = $product['sku'] ?? null;
            $stock = filter_var($product['stock'] ?? null, FILTER_VALIDATE_INT);
            if (!is_scalar($skuInput)) {
                throw new InvalidArgumentException('The workbook contains an invalid SKU.');
            }
            $sku = trim((string)$skuInput);
            if ($rowNumber === false || $rowNumber < 2
                || $sku === '' || strlen($sku) > 100 || !preg_match('/^[A-Za-z0-9._-]+$/', $sku)
                || $stock === false || $stock < 0 || $stock > 4294967295) {
                throw new InvalidArgumentException('The workbook contains an invalid SKU or stock value.');
            }
            $normalizedSku = strtolower($sku);
            if (isset($seenSkus[$normalizedSku])) {
                throw new InvalidArgumentException('Excel row ' . $rowNumber . ': duplicate SKU "' . $sku . '" in this workbook.');
            }
            $seenSkus[$normalizedSku] = true;

            $findBySku->execute([$vendorId, $sku]);
            $existing = $findBySku->fetch(PDO::FETCH_ASSOC);
            if (!$existing) {
                throw new InvalidArgumentException('Excel row ' . $rowNumber . ': SKU "' . $sku . '" was not found in your store.');
            }
            if ((string)$existing['status'] !== 'approved') {
                throw new InvalidArgumentException('Excel row ' . $rowNumber . ': SKU "' . $sku . '" is not an approved product.');
            }

            $productId = (int)$existing['id'];
            $previousStock = (int)$existing['stock'];
            $updateStock->execute([$stock, $productId, $vendorId]);
            $insertCount->execute([
                $vendorId,
                $productId,
                $actorUserId,
                $previousStock,
                $stock,
                'Bulk Excel inventory update · row ' . $rowNumber,
            ]);
            $updatedCount++;
        }
        $pdo->commit();
        return ['updated_count' => $updatedCount];
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}
