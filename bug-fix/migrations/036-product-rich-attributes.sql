-- Store optional seller-provided grocery ingredients, allergen and storage details.
ALTER TABLE products
  ADD COLUMN ingredients TEXT NULL,
  ADD COLUMN allergen_information TEXT NULL,
  ADD COLUMN storage_instructions VARCHAR(500) NULL;
