INSERT INTO site_page_content (page_key,block_key,block_type,heading,body,sort_order,is_visible)
VALUES
  ('shop','shop-01','text','Marketplace','Browse approved grocery products, compare prices and stock, and shop from verified sellers.',10,1),
  ('support','support-01','text','Customer support','Create an order-related support request or reply to an existing ticket. Include your order number or registered mobile number for faster resolution.',10,1),
  ('image-credits','credits-01','text','Image information','Category and product photos may be representative. Source and license details are shown in the attribution table below.',10,1)
ON DUPLICATE KEY UPDATE heading=VALUES(heading),body=VALUES(body),sort_order=VALUES(sort_order),is_visible=VALUES(is_visible);
