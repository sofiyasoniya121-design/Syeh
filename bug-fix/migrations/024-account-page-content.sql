INSERT INTO site_page_content (page_key,block_key,block_type,heading,body,sort_order,is_visible)
VALUES
  (
    'login',
    'login-intro-01',
    'text',
    '',
    'Sign in to manage your account and review your marketplace orders.',
    10,
    1
  ),
  (
    'register',
    'register-intro-01',
    'text',
    '',
    'Create a customer account to place orders and manage your marketplace profile.',
    10,
    1
  )
ON DUPLICATE KEY UPDATE block_key=VALUES(block_key);
