CREATE TABLE IF NOT EXISTS link_watchdog_runs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  run_type ENUM('full','static','auto') NOT NULL,
  status ENUM('running','passed','issues','failed') NOT NULL DEFAULT 'running',
  started_by_user_id INT UNSIGNED DEFAULT NULL,
  started_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  completed_at TIMESTAMP NULL DEFAULT NULL,
  pages_scanned SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  links_checked SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  findings_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  error_message VARCHAR(2000) DEFAULT NULL,
  INDEX idx_link_watchdog_type_started (run_type,started_at),
  INDEX idx_link_watchdog_status_started (status,started_at),
  CONSTRAINT fk_link_watchdog_run_user
    FOREIGN KEY (started_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS link_watchdog_findings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  run_id BIGINT UNSIGNED NOT NULL,
  source_route VARCHAR(120) NOT NULL,
  target_url VARCHAR(1000) NOT NULL,
  finding_type VARCHAR(40) NOT NULL,
  http_status SMALLINT UNSIGNED DEFAULT NULL,
  details VARCHAR(2000) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_link_watchdog_finding_run (run_id,created_at),
  CONSTRAINT fk_link_watchdog_finding_run
    FOREIGN KEY (run_id) REFERENCES link_watchdog_runs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS link_watchdog_errors (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  run_id BIGINT UNSIGNED DEFAULT NULL,
  error_type VARCHAR(40) NOT NULL,
  message VARCHAR(4000) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_link_watchdog_error_created (created_at),
  CONSTRAINT fk_link_watchdog_error_run
    FOREIGN KEY (run_id) REFERENCES link_watchdog_runs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
