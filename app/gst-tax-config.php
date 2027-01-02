<?php
declare(strict_types=1);

function gst_tax_rules_from_json(string $json): array
{
    $json = trim($json);
    if ($json === '') {
        return [];
    }
    try {
        $decoded = json_decode($json, false, 64, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        throw new InvalidArgumentException('GST tax configuration is invalid JSON.');
    }
    if (!$decoded instanceof stdClass) {
        throw new InvalidArgumentException('GST tax configuration must be a JSON object.');
    }
    $rules = [];
    foreach (get_object_vars($decoded) as $hsnPrefix => $rate) {
        $prefix = strtoupper(trim((string)$hsnPrefix));
        if (!preg_match('/^[0-9]{4,8}$/D', $prefix) || !is_numeric($rate)) {
            throw new InvalidArgumentException('GST tax configuration must use numeric HSN prefixes and numeric rates.');
        }
        $ratePercent = (float)$rate;
        if (!is_finite($ratePercent) || $ratePercent < 0 || $ratePercent > 100) {
            throw new InvalidArgumentException('GST tax rates must be between 0 and 100 percent.');
        }
        $rules[] = ['prefix' => $prefix, 'rate' => round($ratePercent, 2)];
    }
    usort($rules, static fn(array $left, array $right): int => strlen($right['prefix']) <=> strlen($left['prefix']));
    return $rules;
}

function gst_tax_rules(): array
{
    $json = env_value('GST_TAX_RATES_JSON');
    return gst_tax_rules_from_json($json);
}

function gst_tax_rate_for_hsn(?string $hsnCode, ?array $rules = null): float
{
    $hsnCode = strtoupper(trim((string)$hsnCode));
    if ($hsnCode === '' || !preg_match('/^[0-9]{4,8}$/D', $hsnCode)) {
        return 0.0;
    }
    foreach ($rules ?? gst_tax_rules() as $rule) {
        if (is_array($rule) && isset($rule['prefix'], $rule['rate']) && str_starts_with($hsnCode, (string)$rule['prefix'])) {
            return (float)$rule['rate'];
        }
    }
    return 0.0;
}

function gst_cart_tax_amount(array $cartItems, float $discountAmount, ?array $rules = null): float
{
    $subtotal = 0.0;
    foreach ($cartItems as $item) {
        $subtotal += (float)$item['price'] * (int)$item['qty'];
    }
    $discountAmount = max(0.0, min(round($subtotal, 2), round($discountAmount, 2)));
    $taxAmount = 0.0;
    foreach ($cartItems as $item) {
        $lineSubtotal = (float)$item['price'] * (int)$item['qty'];
        $lineDiscount = $subtotal > 0 ? $discountAmount * ($lineSubtotal / $subtotal) : 0.0;
        $taxableLine = max(0.0, round($lineSubtotal - $lineDiscount, 2));
        $taxAmount += round($taxableLine * gst_tax_rate_for_hsn($item['hsn_code'] ?? null, $rules) / 100, 2);
    }
    return round($taxAmount, 2);
}
