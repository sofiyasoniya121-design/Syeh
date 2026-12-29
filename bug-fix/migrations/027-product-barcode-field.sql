ALTER TABLE products
  ADD COLUMN barcode_number VARCHAR(14) NULL AFTER sku,
  ADD UNIQUE INDEX uq_products_vendor_barcode (vendor_id, barcode_number);
