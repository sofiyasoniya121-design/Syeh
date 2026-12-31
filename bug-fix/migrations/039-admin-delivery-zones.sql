CREATE TABLE IF NOT EXISTS delivery_zones (
  id int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  zone_name varchar(80) NOT NULL,
  pincode_prefix varchar(6) NOT NULL,
  delivery_fee decimal(10,2) NOT NULL DEFAULT 0.00,
  free_delivery_threshold decimal(10,2) DEFAULT NULL,
  is_active tinyint(1) NOT NULL DEFAULT 1,
  created_at timestamp NULL DEFAULT current_timestamp(),
  updated_at timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (id),
  UNIQUE KEY uq_delivery_zone_prefix (pincode_prefix),
  KEY idx_delivery_zone_active (is_active,pincode_prefix)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
