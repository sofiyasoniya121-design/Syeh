-- Preserve optional buyer-entered business details on the order invoice snapshot.
ALTER TABLE orders
  ADD COLUMN buyer_gstin VARCHAR(15) NULL AFTER state,
  ADD COLUMN buyer_business_name VARCHAR(180) NULL AFTER buyer_gstin,
  ADD COLUMN buyer_business_address TEXT NULL AFTER buyer_business_name;
