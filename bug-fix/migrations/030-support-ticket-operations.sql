-- Add human assignment and a 24-hour first-response SLA to support tickets.
ALTER TABLE support_tickets
  ADD COLUMN assigned_staff_user_id INT UNSIGNED NULL AFTER category,
  ADD COLUMN first_response_due_at DATETIME NULL AFTER updated_at,
  ADD INDEX idx_support_ticket_sla_assignment (status,first_response_due_at,assigned_staff_user_id),
  ADD CONSTRAINT fk_support_ticket_assigned_staff
    FOREIGN KEY (assigned_staff_user_id) REFERENCES users(id) ON DELETE SET NULL;

UPDATE support_tickets
SET first_response_due_at=DATE_ADD(created_at, INTERVAL 24 HOUR)
WHERE first_response_due_at IS NULL;
