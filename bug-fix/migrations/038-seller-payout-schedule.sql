ALTER TABLE vendors
  ADD COLUMN IF NOT EXISTS payout_schedule_enabled tinyint(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS payout_schedule_minimum decimal(12,2) NOT NULL DEFAULT 1000.00,
  ADD COLUMN IF NOT EXISTS payout_schedule_day tinyint UNSIGNED NOT NULL DEFAULT 1;
