CREATE TABLE IF NOT EXISTS admin_two_factor (
  user_id INT UNSIGNED NOT NULL,
  secret_encrypted TEXT NOT NULL,
  recovery_hashes_json TEXT NOT NULL,
  last_used_step BIGINT UNSIGNED DEFAULT NULL,
  failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME DEFAULT NULL,
  enabled_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  INDEX idx_admin_two_factor_lock (locked_until),
  CONSTRAINT fk_admin_two_factor_user
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
