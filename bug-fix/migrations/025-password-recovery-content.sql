INSERT INTO site_page_content (page_key,block_key,block_type,heading,body,sort_order,is_visible)
VALUES (
  'forgot-password',
  'password-recovery-intro-01',
  'text',
  '',
  'Password recovery uses a time-limited email link when email delivery is configured.',
  10,
  1
)
ON DUPLICATE KEY UPDATE block_key=VALUES(block_key);
