<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

function assertNutritionValue($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

$emptyFacts = normalize_product_nutrition_fields([]);
assertNutritionValue(null, $emptyFacts['nutrition_basis'], 'Unprovided nutrition facts must have no measurement basis.');
assertNutritionValue(null, $emptyFacts['energy_kcal'], 'Unprovided nutrition values must remain null.');

$per100gFacts = normalize_product_nutrition_fields([
    'nutrition_basis' => 'per_100g',
    'energy_kcal' => '352.50',
    'protein_g' => '8',
    'total_sugars_g' => '3.25',
]);
assertNutritionValue('per_100g', $per100gFacts['nutrition_basis'], 'The selected nutrition basis should be preserved.');
assertNutritionValue(352.5, $per100gFacts['energy_kcal'], 'Nutrition values should be normalized numerically.');
assertNutritionValue(8.0, $per100gFacts['protein_g'], 'Whole-number nutrition values should be accepted.');
assertNutritionValue(null, $per100gFacts['sodium_mg'], 'Omitted nutrient values should remain null.');

$perServingFacts = normalize_product_nutrition_fields([
    'nutrition_basis' => 'per_serving',
    'serving_size' => '30 g',
    'energy_kcal' => '120',
]);
assertNutritionValue('30 g', $perServingFacts['serving_size'], 'Per-serving values must retain their serving size.');

foreach ([
    ['energy_kcal' => '12'],
    ['nutrition_basis' => 'per_serving', 'energy_kcal' => '12'],
    ['nutrition_basis' => 'per_100g', 'energy_kcal' => '-1'],
    ['nutrition_basis' => 'per_100g', 'energy_kcal' => '1.234'],
    ['nutrition_basis' => 'per_100g', 'energy_kcal' => '1e2'],
    ['nutrition_basis' => 'per_100g'],
] as $invalidInput) {
    $rejected = false;
    try {
        normalize_product_nutrition_fields($invalidInput);
    } catch (InvalidArgumentException) {
        $rejected = true;
    }
    assertNutritionValue(true, $rejected, 'Incomplete or invalid nutrition facts must be rejected.');
}

fwrite(STDOUT, "Product nutrition fact checks passed.\n");
