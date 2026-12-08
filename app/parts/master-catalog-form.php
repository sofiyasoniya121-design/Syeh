<form method="post" class="form-grid master-catalog-form">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= esc($catalogFormAction) ?>">
    <?php if ($catalogItem): ?><input type="hidden" name="catalog_id" value="<?= (int)$catalogItem['id'] ?>"><?php endif; ?>
    <?php $catalogImages = json_decode((string)($catalogItem['image_gallery_json'] ?? ''), true); if (!is_array($catalogImages)) { $catalogImages = !empty($catalogItem['image_url']) ? [$catalogItem['image_url']] : []; } ?>
    <label><span>Product name</span><input name="name" maxlength="180" value="<?= esc($catalogItem['name'] ?? '') ?>" required></label>
    <label><span>Brand (optional)</span><input name="brand" maxlength="100" value="<?= esc($catalogItem['brand'] ?? '') ?>"></label>
    <label><span>Category</span><select name="category" required><option value="">Choose category</option><?php foreach (grocery_categories() as $categoryOption): ?><option value="<?= esc($categoryOption) ?>" <?= ($catalogItem['category'] ?? '') === $categoryOption ? 'selected' : '' ?>><?= esc($categoryOption) ?></option><?php endforeach; ?></select></label>
    <label><span>Pack size / unit</span><input name="unit" maxlength="30" value="<?= esc($catalogItem['unit'] ?? '') ?>" required></label>
    <label><span>Suggested seller price (₹)</span><input name="suggested_price" type="number" min="0.01" max="99999999.99" step="0.01" value="<?= esc($catalogItem['suggested_price'] ?? '') ?>" required></label>
    <label><span>MRP (₹)</span><input name="mrp" type="number" min="0.01" max="99999999.99" step="0.01" value="<?= esc($catalogItem['mrp'] ?? '') ?>" required></label>
    <label class="full"><span>Short description (optional)</span><textarea name="short_description" rows="2" maxlength="500"><?= esc($catalogItem['short_description'] ?? '') ?></textarea></label>
    <label class="full"><span>Long product description</span><textarea name="description" rows="3" maxlength="65535" required><?= esc($catalogItem['description'] ?? '') ?></textarea></label>
    <label class="full"><span>Product facts / price source (HTTPS)</span><input name="product_source_url" type="url" maxlength="2048" value="<?= esc($catalogItem['product_source_url'] ?? '') ?>" placeholder="Official manufacturer or authorized supplier page"></label>
    <label class="full"><span>Product image URL</span><input name="image_url" type="text" maxlength="2048" value="<?= esc($catalogItem['image_url'] ?? '') ?>" placeholder="HTTPS image URL or approved local image path"></label>
    <label class="full"><span>Additional image URLs (one HTTPS URL per line, up to 8)</span><textarea name="image_urls" rows="3" maxlength="18000"><?= esc(implode("\n", $catalogImages)) ?></textarea></label>
    <label class="full"><span>Image source / attribution page (HTTPS)</span><input name="image_source_url" type="url" maxlength="2048" value="<?= esc($catalogItem['image_source_url'] ?? '') ?>"></label>
    <label class="full"><span>Image license / written permission reference</span><input name="image_license" maxlength="255" value="<?= esc($catalogItem['image_license'] ?? '') ?>" placeholder="For example: CC BY 4.0 with required attribution, or manufacturer permission"></label>
    <label class="full"><span><input name="is_active" type="checkbox" value="1" <?= !empty($catalogItem['is_active']) ? 'checked' : '' ?>> Make available to sellers</span></label>
    <button class="button primary" type="submit"><?= $catalogItem ? 'Save master item' : 'Add master item' ?></button>
</form>
