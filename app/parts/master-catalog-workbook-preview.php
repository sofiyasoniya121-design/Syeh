<section class="panel-card" id="workbook-preview">
    <div class="panel-card-head"><h2><?= esc(app_translate('Workbook review preview')) ?></h2></div>
    <p><?= esc(app_translate('Read-only fixture from the supplied workbook. These entries are not imported into the master-catalog table, cannot be selected by sellers, and are not storefront listings. All items are marked')) ?> <code>is_active=0</code>. <?= esc(app_translate('Workbook prices, stock, product facts, and image permissions remain unverified.')) ?></p>
    <?php if ($catalogWorkbookPreviewError !== ''): ?>
        <p class="form-error" role="alert"><?= esc($catalogWorkbookPreviewError) ?></p>
    <?php elseif (is_array($catalogWorkbookPreview)): ?>
        <p><?= sprintf(app_translate('%d items across %d categories. The first five SKUs are queued for sequential review. Image URLs are shown as text only and are never fetched in this preview.'), (int)$catalogWorkbookPreview['product_count'], (int)$catalogWorkbookPreview['category_count']) ?></p>
        <ol>
            <?php foreach (array_slice($catalogWorkbookPreview['products'], 0, 5) as $queuedProduct): ?>
                <li><?= esc($queuedProduct['sku']) ?> · <?= esc(app_translate('Pending review')) ?> · <?= esc(app_translate('Inactive')) ?></li>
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
                <summary><?= esc(app_translate($previewCategory['name'])) ?> · <?= (int)$previewCategory['item_count'] ?> <?= esc(app_translate('items')) ?> · <?= esc(app_translate('Inactive preview')) ?></summary>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th><?= esc(app_translate('SKU')) ?></th><th><?= esc(app_translate('Product')) ?></th><th><?= esc(app_translate('Pack')) ?></th><th><?= esc(app_translate('MRP')) ?></th><th><?= esc(app_translate('Workbook price')) ?></th><th><?= esc(app_translate('Workbook stock')) ?></th><th><?= esc(app_translate('State')) ?></th><th><?= esc(app_translate('Image URL (not fetched)')) ?></th></tr></thead>
                        <tbody>
                        <?php foreach ($categoryProducts as $previewProduct): ?>
                            <tr>
                                <td><?= esc($previewProduct['sku']) ?></td>
                                <td><?= esc($previewProduct['brand'] . ' · ' . $previewProduct['name']) ?></td>
                                <td><?= esc($previewProduct['pack_size']) ?></td>
                                <td>₹<?= number_format((float)$previewProduct['mrp_inr'], 2) ?></td>
                                <td>₹<?= number_format((float)$previewProduct['selling_price_inr'], 2) ?></td>
                                <td><?= (int)$previewProduct['stock_qty'] ?> <small><?= esc(app_translate('unverified')) ?></small></td>
                                <td><?= esc(app_translate('Draft')) ?> · is_active=0</td>
                                <td><code><?= esc($previewProduct['image_url']) ?></code><small> <?= esc(app_translate('Placeholder; not fetched.')) ?></small></td>
                            </tr>
                            <tr>
                                <td colspan="8"><strong><?= esc(app_translate('Short description:')) ?></strong> <?= esc($previewProduct['short_description']) ?><br><strong><?= esc(app_translate('Full description:')) ?></strong> <?= esc($previewProduct['full_description']) ?><br><strong><?= esc(app_translate('Dimensions / grade:')) ?></strong> <?= esc($previewProduct['dimensions'] . ' · ' . $previewProduct['quality_grade']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </details>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
