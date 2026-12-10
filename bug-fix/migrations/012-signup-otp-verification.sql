ALTER TABLE users
  ADD COLUMN signup_verified TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN signup_verification_channel ENUM('email','sms') NOT NULL DEFAULT 'email';
