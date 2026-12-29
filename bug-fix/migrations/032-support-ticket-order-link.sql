-- Allow customers to provide order context when opening a support ticket.
ALTER TABLE support_tickets
  ADD COLUMN order_id BIGINT UNSIGNED NULL AFTER user_id,
  ADD INDEX idx_support_ticket_order (order_id),
  ADD CONSTRAINT fk_support_ticket_order
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL;
