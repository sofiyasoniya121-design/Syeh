CREATE TABLE IF NOT EXISTS cashfree_payment_transactions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cf_payment_id VARCHAR(64) NOT NULL,
  order_id INT UNSIGNED NOT NULL,
  payment_status VARCHAR(24) NOT NULL,
  payment_amount DECIMAL(10,2) NOT NULL,
  payment_currency CHAR(3) NOT NULL,
  payment_group VARCHAR(40) NULL,
  is_captured TINYINT(1) NOT NULL DEFAULT 0,
  payment_time VARCHAR(64) NULL,
  payment_completion_time VARCHAR(64) NULL,
  recorded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_cashfree_payment_id (cf_payment_id),
  INDEX idx_cashfree_order_recorded (order_id,recorded_at),
  INDEX idx_cashfree_status_recorded (payment_status,recorded_at),
  CONSTRAINT fk_cashfree_transaction_order
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
