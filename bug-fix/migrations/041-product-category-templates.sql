CREATE TABLE product_category_templates (
    category VARCHAR(100) NOT NULL PRIMARY KEY,
    attribute_fields_json JSON NOT NULL,
    updated_by_user_id INT UNSIGNED NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_product_category_templates_updated (updated_at),
    CONSTRAINT fk_product_category_templates_updated_by
        FOREIGN KEY (updated_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
