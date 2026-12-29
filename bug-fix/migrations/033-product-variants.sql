-- Group separately priced and stocked seller listings into selectable pack-size variants.
ALTER TABLE products
  ADD COLUMN variant_group_key VARCHAR(64) NULL AFTER unit,
  ADD COLUMN variant_label VARCHAR(80) NULL AFTER variant_group_key,
  ADD UNIQUE KEY uq_product_vendor_variant_label (vendor_id, variant_group_key, variant_label);
