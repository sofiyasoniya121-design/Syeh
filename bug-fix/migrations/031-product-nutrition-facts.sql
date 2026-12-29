-- Store optional seller-provided nutrition facts with an explicit measurement basis.
ALTER TABLE products
  ADD COLUMN nutrition_basis ENUM('per_100g','per_serving') NULL DEFAULT NULL,
  ADD COLUMN serving_size VARCHAR(80) NULL DEFAULT NULL,
  ADD COLUMN energy_kcal DECIMAL(8,2) NULL DEFAULT NULL,
  ADD COLUMN protein_g DECIMAL(8,2) NULL DEFAULT NULL,
  ADD COLUMN carbohydrate_g DECIMAL(8,2) NULL DEFAULT NULL,
  ADD COLUMN total_sugars_g DECIMAL(8,2) NULL DEFAULT NULL,
  ADD COLUMN total_fat_g DECIMAL(8,2) NULL DEFAULT NULL,
  ADD COLUMN saturated_fat_g DECIMAL(8,2) NULL DEFAULT NULL,
  ADD COLUMN sodium_mg DECIMAL(8,2) NULL DEFAULT NULL;
