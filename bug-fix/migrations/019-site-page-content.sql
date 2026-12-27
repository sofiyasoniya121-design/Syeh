CREATE TABLE IF NOT EXISTS site_page_content (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  page_key VARCHAR(80) NOT NULL,
  block_key VARCHAR(100) NOT NULL,
  block_type ENUM('text','image') NOT NULL DEFAULT 'text',
  heading VARCHAR(180) NOT NULL DEFAULT '',
  body TEXT NOT NULL,
  image_path VARCHAR(255) DEFAULT NULL,
  image_alt VARCHAR(255) NOT NULL DEFAULT '',
  sort_order SMALLINT NOT NULL DEFAULT 0,
  is_visible TINYINT(1) NOT NULL DEFAULT 1,
  created_by_user_id INT UNSIGNED DEFAULT NULL,
  updated_by_user_id INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_site_page_content_key (page_key,block_key),
  INDEX idx_site_page_content_order (page_key,is_visible,sort_order),
  CONSTRAINT fk_site_page_content_created_by
    FOREIGN KEY (created_by_user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_site_page_content_updated_by
    FOREIGN KEY (updated_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO site_page_content (page_key,block_key,block_type,heading,body,sort_order,is_visible)
VALUES
  ('about','about-01','text','', 'Alien Enterprise connects customers with everyday grocery essentials from multiple sellers.',10,1),
  ('about','about-02','text','', 'Our platform helps customers discover everyday grocery essentials from multiple sellers through a convenient, transparent shopping experience.',20,1),
  ('about','about-03','text','', 'We aim to support local and regional sellers while providing clear product information, secure payments, cash on delivery and reliable customer support.',30,1),
  ('about','about-04','text','', 'We currently accept orders for domestic delivery within India only, subject to PIN code serviceability. We do not offer international shipping.',40,1),
  ('contact','contact-01','text','', 'For order, delivery, payment or seller support, contact us during business hours and include your order number or registered mobile number.',10,1),
  ('contact','contact-02','text','', 'We currently support domestic orders within India only, subject to PIN code serviceability.',20,1)
ON DUPLICATE KEY UPDATE block_key=VALUES(block_key);
