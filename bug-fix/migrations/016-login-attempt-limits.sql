CREATE TABLE IF NOT EXISTS login_attempt_limits (
  bucket_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  bucket_type ENUM('ip','identity_ip') NOT NULL,
  window_started_at DATETIME NOT NULL,
  attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  blocked_until DATETIME DEFAULT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (bucket_hash),
  INDEX idx_login_attempt_updated (updated_at),
  INDEX idx_login_attempt_blocked (blocked_until)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
