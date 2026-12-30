ALTER TABLE return_requests
  ADD COLUMN IF NOT EXISTS pickup_status ENUM('not_requested','scheduled','picked_up','received') NOT NULL DEFAULT 'not_requested',
  ADD COLUMN IF NOT EXISTS pickup_scheduled_at datetime DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS pickup_tracking_id varchar(100) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS pickup_note varchar(1000) DEFAULT NULL;
