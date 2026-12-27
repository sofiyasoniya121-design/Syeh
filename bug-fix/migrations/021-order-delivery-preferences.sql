CREATE TABLE IF NOT EXISTS order_delivery_preferences (
  order_id INT UNSIGNED NOT NULL PRIMARY KEY,
  gift_message VARCHAR(500) NOT NULL DEFAULT '',
  requested_delivery_date DATE DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_order_delivery_preferences_order
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
