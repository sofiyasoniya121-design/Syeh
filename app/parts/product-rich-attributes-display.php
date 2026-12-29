<?php if (!empty($productRichAttributeRows)): ?>
<section class="product-attributes" aria-label="Ingredients and storage">
    <h2>Ingredients and storage</h2>
    <dl><?php foreach ($productRichAttributeRows as $attribute): ?><div><dt><?= esc($attribute['label']) ?></dt><dd><?= nl2br(esc($attribute['value'])) ?></dd></div><?php endforeach; ?></dl>
    <small>Seller-provided information. Check the current package label, especially for allergen details.</small>
</section>
<?php endif; ?>
