<details class="product-nutrition-fields" <?= !empty($nutritionValues['nutrition_basis']) ? 'open' : '' ?>>
    <summary><?= esc(app_translate('Nutrition facts (optional)')) ?></summary>
    <div class="product-nutrition-grid">
        <p><?= esc(app_translate('Copy values from the package label; these seller-provided details are not independently verified.')) ?></p>
        <label><span><?= esc(app_translate('Values are for')) ?></span><select name="nutrition_basis">
            <option value=""><?= esc(app_translate('Not provided')) ?></option>
            <option value="per_100g" <?= ($nutritionValues['nutrition_basis'] ?? '') === 'per_100g' ? 'selected' : '' ?>><?= esc(app_translate('Per 100 g/ml')) ?></option>
            <option value="per_serving" <?= ($nutritionValues['nutrition_basis'] ?? '') === 'per_serving' ? 'selected' : '' ?>><?= esc(app_translate('Per serving')) ?></option>
        </select></label>
        <label><span><?= esc(app_translate('Serving size (required for per-serving values)')) ?></span><input name="serving_size" maxlength="80" value="<?= esc($nutritionValues['serving_size'] ?? '') ?>" placeholder="<?= esc(app_translate('e.g. 30 g')) ?>"></label>
        <label><span><?= esc(app_translate('Energy (kcal)')) ?></span><input name="energy_kcal" type="number" min="0" max="999999.99" step="0.01" value="<?= esc($nutritionValues['energy_kcal'] ?? '') ?>"></label>
        <label><span><?= esc(app_translate('Protein (g)')) ?></span><input name="protein_g" type="number" min="0" max="999999.99" step="0.01" value="<?= esc($nutritionValues['protein_g'] ?? '') ?>"></label>
        <label><span><?= esc(app_translate('Carbohydrate (g)')) ?></span><input name="carbohydrate_g" type="number" min="0" max="999999.99" step="0.01" value="<?= esc($nutritionValues['carbohydrate_g'] ?? '') ?>"></label>
        <label><span><?= esc(app_translate('Total sugars (g)')) ?></span><input name="total_sugars_g" type="number" min="0" max="999999.99" step="0.01" value="<?= esc($nutritionValues['total_sugars_g'] ?? '') ?>"></label>
        <label><span><?= esc(app_translate('Total fat (g)')) ?></span><input name="total_fat_g" type="number" min="0" max="999999.99" step="0.01" value="<?= esc($nutritionValues['total_fat_g'] ?? '') ?>"></label>
        <label><span><?= esc(app_translate('Saturated fat (g)')) ?></span><input name="saturated_fat_g" type="number" min="0" max="999999.99" step="0.01" value="<?= esc($nutritionValues['saturated_fat_g'] ?? '') ?>"></label>
        <label><span><?= esc(app_translate('Sodium (mg)')) ?></span><input name="sodium_mg" type="number" min="0" max="999999.99" step="0.01" value="<?= esc($nutritionValues['sodium_mg'] ?? '') ?>"></label>
    </div>
</details>
