INSERT INTO site_page_content (page_key,block_key,block_type,heading,body,sort_order,is_visible)
VALUES (
  'home',
  'home-intro-01',
  'text',
  'Shop daily essentials',
  'Browse approved grocery products from participating sellers on Alien Enterprise.',
  10,
  1
)
ON DUPLICATE KEY UPDATE block_key=VALUES(block_key);
