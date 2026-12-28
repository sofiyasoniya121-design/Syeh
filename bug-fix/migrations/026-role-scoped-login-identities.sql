ALTER TABLE users
  ADD COLUMN login_portal TINYINT UNSIGNED
    GENERATED ALWAYS AS (
      CASE
        WHEN role = 'customer' THEN 1
        WHEN role = 'seller' THEN 2
        ELSE 3
      END
    ) STORED,
  DROP INDEX email,
  DROP INDEX mobile,
  ADD UNIQUE KEY uq_users_portal_email (login_portal, email),
  ADD UNIQUE KEY uq_users_portal_mobile (login_portal, mobile);
