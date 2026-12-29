CREATE TABLE IF NOT EXISTS shiprocket_tracking_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  shipment_id BIGINT UNSIGNED NOT NULL,
  awb VARCHAR(100) NOT NULL,
  event_key CHAR(64) NOT NULL,
  courier_name VARCHAR(120) NULL,
  status_code VARCHAR(60) NULL,
  status_label VARCHAR(120) NOT NULL,
  activity VARCHAR(500) NOT NULL,
  location VARCHAR(255) NULL,
  event_at DATETIME NULL,
  received_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_shiprocket_shipment_event (shipment_id,event_key),
  INDEX idx_shiprocket_shipment_timeline (shipment_id,event_at,id),
  INDEX idx_shiprocket_awb (awb)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
