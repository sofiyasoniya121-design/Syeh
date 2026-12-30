<div class="panel-card" id="coupon-management">
    <div class="panel-card-head"><h2><?= esc(app_translate('Coupons')) ?></h2></div>
    <form method="post" class="form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create_coupon">
        <label><span><?= esc(app_translate('Coupon code')) ?></span><input name="code" maxlength="40" pattern="[A-Za-z0-9][A-Za-z0-9_-]{2,39}" required></label>
        <label><span><?= esc(app_translate('Discount type')) ?></span><select name="discount_type"><option value="percent"><?= esc(app_translate('Percent')) ?></option><option value="fixed"><?= esc(app_translate('Fixed amount')) ?></option></select></label>
        <label><span><?= esc(app_translate('Discount value')) ?></span><input name="discount_value" type="number" min="0.01" step="0.01" required></label>
        <label><span><?= esc(app_translate('Minimum eligible order (₹)')) ?></span><input name="min_order" type="number" min="0" step="0.01" value="0" required></label>
        <label><span><?= esc(app_translate('Maximum discount (₹, optional)')) ?></span><input name="max_discount" type="number" min="0.01" step="0.01"></label>
        <label><span><?= esc(app_translate('Starts on (optional)')) ?></span><input name="starts_on" type="date"></label>
        <label><span><?= esc(app_translate('Expires on (optional)')) ?></span><input name="expires_on" type="date"></label>
        <label><span><?= esc(app_translate('Total uses (optional)')) ?></span><input name="usage_limit" type="number" min="1" step="1"></label>
        <button class="button primary" type="submit"><?= esc(app_translate('Create coupon')) ?></button>
    </form>
    <?php if (!$couponRows): ?><p><?= esc(app_translate('No coupons have been created.')) ?></p><?php else: ?>
        <?php foreach ($couponRows as $coupon): ?>
            <details class="coupon-row">
                <summary><?= esc($coupon['code']) ?> · <?= esc($coupon['discount_type'] === 'percent' ? number_format((float)$coupon['discount_value'], 2) . '%' : '₹' . number_format((float)$coupon['discount_value'], 2)) ?> · <?= esc(app_translate($coupon['shop_name'] ?? 'Platform-wide')) ?> · <?= esc(app_translate((int)$coupon['is_active'] === 1 ? 'Active' : 'Inactive')) ?> · <?= (int)$coupon['used_count'] ?> <?= esc(app_translate('used')) ?></summary>
                <form method="post" class="form-grid">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_coupon">
                    <input type="hidden" name="coupon_id" value="<?= (int)$coupon['id'] ?>">
                    <label><span><?= esc(app_translate('Coupon code')) ?></span><input name="code" maxlength="40" pattern="[A-Za-z0-9][A-Za-z0-9_-]{2,39}" value="<?= esc($coupon['code']) ?>" required></label>
                    <label><span><?= esc(app_translate('Discount type')) ?></span><select name="discount_type"><option value="percent" <?= $coupon['discount_type'] === 'percent' ? 'selected' : '' ?>><?= esc(app_translate('Percent')) ?></option><option value="fixed" <?= $coupon['discount_type'] === 'fixed' ? 'selected' : '' ?>><?= esc(app_translate('Fixed amount')) ?></option></select></label>
                    <label><span><?= esc(app_translate('Discount value')) ?></span><input name="discount_value" type="number" min="0.01" step="0.01" value="<?= esc($coupon['discount_value']) ?>" required></label>
                    <label><span><?= esc(app_translate('Minimum eligible order (₹)')) ?></span><input name="min_order" type="number" min="0" step="0.01" value="<?= esc($coupon['min_order']) ?>" required></label>
                    <label><span><?= esc(app_translate('Maximum discount (₹, optional)')) ?></span><input name="max_discount" type="number" min="0.01" step="0.01" value="<?= esc($coupon['max_discount'] ?? '') ?>"></label>
                    <label><span><?= esc(app_translate('Starts on (optional)')) ?></span><input name="starts_on" type="date" value="<?= esc($coupon['starts_on'] ?? '') ?>"></label>
                    <label><span><?= esc(app_translate('Expires on (optional)')) ?></span><input name="expires_on" type="date" value="<?= esc($coupon['expires_on'] ?? '') ?>"></label>
                    <label><span><?= esc(app_translate('Total uses (optional)')) ?></span><input name="usage_limit" type="number" min="1" step="1" value="<?= esc($coupon['usage_limit'] ?? '') ?>"></label>
                    <button class="button primary" type="submit"><?= esc(app_translate('Save changes')) ?></button>
                </form>
                <?php if ((int)$coupon['is_active'] === 1): ?>
                    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="deactivate_coupon"><input type="hidden" name="coupon_id" value="<?= (int)$coupon['id'] ?>"><button type="submit" data-confirm="<?= esc(app_translate('Deactivate this coupon? Existing order records will remain unchanged.')) ?>"><?= esc(app_translate('Deactivate coupon')) ?></button></form>
                <?php else: ?>
                    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="activate_coupon"><input type="hidden" name="coupon_id" value="<?= (int)$coupon['id'] ?>"><button type="submit"><?= esc(app_translate('Activate coupon')) ?></button></form>
                <?php endif; ?>
            </details>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
