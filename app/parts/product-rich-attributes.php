<details class="product-rich-attributes">
    <summary><?= esc(app_translate('Ingredients and storage (optional)')) ?></summary>
    <p><?= esc(app_translate('Use the current package label. These seller-provided details are not independently verified.')) ?></p>
    <label class="full"><span><?= esc(app_translate('Ingredients')) ?></span><textarea name="ingredients" rows="3" maxlength="10000"><?= esc($richAttributeValues['ingredients'] ?? '') ?></textarea></label>
    <label class="full"><span><?= esc(app_translate('Allergen information (contains / may contain)')) ?></span><textarea name="allergen_information" rows="2" maxlength="2000"><?= esc($richAttributeValues['allergen_information'] ?? '') ?></textarea></label>
    <label class="full"><span><?= esc(app_translate('Storage instructions')) ?></span><textarea name="storage_instructions" rows="2" maxlength="500"><?= esc($richAttributeValues['storage_instructions'] ?? '') ?></textarea></label>
</details>
