<section class="panel-card" id="workbook-preview">
    <div class="panel-card-head"><h2>Workbook review preview</h2></div>
    <p>Read-only fixture from the supplied workbook. These entries are not imported into the master-catalog table, cannot be selected by sellers, and are not storefront listings. All items are marked <code>is_active=0</code>. Workbook prices, stock, product facts, and image permissions remain unverified.</p>
    <?php if ($catalogWorkbookPreviewError !== ''): ?>
        <p class="form-error" role="alert"><?= esc($catalogWorkbookPreviewError) ?></p>
    <?php elseif (is_array($catalogWorkbookPreview)): ?>
        <p><?= (int)$catalogWorkbookPreview['product_count'] ?> items across <?= (int)$catalogWorkbookPreview['category_count'] ?> categories. The first five SKUs are queued for sequential review. Image URLs are shown as text only and are never fetched in this preview.</p>
        <ol>
            <?php foreach (array_slice($catalogWorkbookPreview['products'], 0, 5) as $queuedProduct): ?>
                <li><?= esc($queuedProduct['sku']) ?> · Pending review · inactive</li>
            <?php endforeach; ?>
        </ol>
        <?php foreach ($catalogWorkbookPreview['categories'] as $previewCategory): ?>
            <?php
            $categoryProducts = array_values(array_filter(
                $catalogWorkbookPreview['products'],
                static fn(array $item): bool => $item['category'] === $previewCategory['name']
            ));
            ?>
            <details class="catalog-row">
                <summary><?= esc($previewCategory['name']) ?> · <?= (int)$previewCategory['item_count'] ?> items · Inactive preview</summary>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>SKU</th><th>Product</th><th>Pack</th><th>MRP</th><th>Workbook price</th><th>Workbook stock</th><th>State</th><th>Image URL (not fetched)</th></tr></thead>
                        <tbody>
                        <?php foreach ($categoryProducts as $previewProduct): ?>
                            <tr>
                                <td><?= esc($previewProduct['sku']) ?></td>
                                <td><?= esc($previewProduct['brand'] . ' · ' . $previewProduct['name']) ?></td>
                                <td><?= esc($previewProduct['pack_size']) ?></td>
                                <td>₹<?= number_format((float)$previewProduct['mrp_inr'], 2) ?></td>
                                <td>₹<?= number_format((float)$previewProduct['selling_price_inr'], 2) ?></td>
                                <td><?= (int)$previewProduct['stock_qty'] ?> <small>unverified</small></td>
                                <td>Draft · is_active=0</td>
                                <td><code><?= esc($previewProduct['image_url']) ?></code><small> Placeholder; not fetched.</small></td>
                            </tr>
                            <tr>
                                <td colspan="8"><strong>Short description:</strong> <?= esc($previewProduct['short_description']) ?><br><strong>Full description:</strong> <?= esc($previewProduct['full_description']) ?><br><strong>Dimensions / grade:</strong> <?= esc($previewProduct['dimensions'] . ' · ' . $previewProduct['quality_grade']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </details>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
