<details class="product-nutrition-fields" <?= !empty($nutritionValues['nutrition_basis']) ? 'open' : '' ?>>
    <summary>Nutrition facts (optional)</summary>
    <div class="product-nutrition-grid">
        <p>Copy values from the package label; these seller-provided details are not independently verified.</p>
        <label><span>Values are for</span><select name="nutrition_basis">
            <option value="">Not provided</option>
            <option value="per_100g" <?= ($nutritionValues['nutrition_basis'] ?? '') === 'per_100g' ? 'selected' : '' ?>>Per 100 g/ml</option>
            <option value="per_serving" <?= ($nutritionValues['nutrition_basis'] ?? '') === 'per_serving' ? 'selected' : '' ?>>Per serving</option>
        </select></label>
        <label><span>Serving size (required for per-serving values)</span><input name="serving_size" maxlength="80" value="<?= esc($nutritionValues['serving_size'] ?? '') ?>" placeholder="e.g. 30 g"></label>
        <label><span>Energy (kcal)</span><input name="energy_kcal" type="number" min="0" max="999999.99" step="0.01" value="<?= esc($nutritionValues['energy_kcal'] ?? '') ?>"></label>
        <label><span>Protein (g)</span><input name="protein_g" type="number" min="0" max="999999.99" step="0.01" value="<?= esc($nutritionValues['protein_g'] ?? '') ?>"></label>
        <label><span>Carbohydrate (g)</span><input name="carbohydrate_g" type="number" min="0" max="999999.99" step="0.01" value="<?= esc($nutritionValues['carbohydrate_g'] ?? '') ?>"></label>
        <label><span>Total sugars (g)</span><input name="total_sugars_g" type="number" min="0" max="999999.99" step="0.01" value="<?= esc($nutritionValues['total_sugars_g'] ?? '') ?>"></label>
        <label><span>Total fat (g)</span><input name="total_fat_g" type="number" min="0" max="999999.99" step="0.01" value="<?= esc($nutritionValues['total_fat_g'] ?? '') ?>"></label>
        <label><span>Saturated fat (g)</span><input name="saturated_fat_g" type="number" min="0" max="999999.99" step="0.01" value="<?= esc($nutritionValues['saturated_fat_g'] ?? '') ?>"></label>
        <label><span>Sodium (mg)</span><input name="sodium_mg" type="number" min="0" max="999999.99" step="0.01" value="<?= esc($nutritionValues['sodium_mg'] ?? '') ?>"></label>
    </div>
</details>
