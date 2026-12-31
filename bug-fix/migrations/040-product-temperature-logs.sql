CREATE TABLE product_temperature_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  vendor_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  actor_user_id INT UNSIGNED NULL,
  temperature_c DECIMAL(5,2) NOT NULL,
  note VARCHAR(500) NULL,
  recorded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_product_temperature_vendor_recent (vendor_id,recorded_at,id),
  INDEX idx_product_temperature_product_recent (vendor_id,product_id,recorded_at,id),
  CONSTRAINT fk_product_temperature_vendor
    FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE CASCADE,
  CONSTRAINT fk_product_temperature_product
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_product_temperature_actor
    FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
