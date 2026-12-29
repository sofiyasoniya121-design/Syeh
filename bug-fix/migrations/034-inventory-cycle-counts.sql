CREATE TABLE inventory_cycle_counts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  vendor_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  actor_user_id INT UNSIGNED NULL,
  previous_stock INT UNSIGNED NOT NULL,
  counted_stock INT UNSIGNED NOT NULL,
  reason VARCHAR(500) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_inventory_cycle_product_history (vendor_id,product_id,id),
  CONSTRAINT fk_inventory_cycle_vendor
    FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE CASCADE,
  CONSTRAINT fk_inventory_cycle_product
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_inventory_cycle_actor
    FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
