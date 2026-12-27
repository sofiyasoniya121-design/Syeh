INSERT INTO site_page_content (page_key,block_key,block_type,heading,body,sort_order,is_visible)
VALUES (
  'vendor-register',
  'seller-register-intro-01',
  'text',
  'Apply to sell on Alien Enterprise',
  'Create a seller application with your shop details and required GST information. An administrator reviews applications before product listings are available.',
  10,
  1
)
ON DUPLICATE KEY UPDATE block_key=VALUES(block_key);
