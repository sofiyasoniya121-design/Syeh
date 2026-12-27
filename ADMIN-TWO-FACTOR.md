# Admin two-factor sign-in

1. Take and verify a restorable database backup, then apply `bug-fix/migrations/018-admin-two-factor.sql`.
2. Confirm `APP_ENCRYPTION_KEY` is configured and keep it stable; authenticator secrets are encrypted with this key and recovery codes are keyed hashes.
3. The next password or email/SMS OTP sign-in for each administrative role requires enrollment in a TOTP authenticator app. The site shows a manual secret and provisioning URI; it does not send secrets to a QR-code service.
4. Save the ten recovery codes shown after enrollment. Each code is single-use and is never stored in plaintext. Authenticator codes are six digits, valid for a short time window, and cannot be replayed.

Five incorrect verification attempts lock that account's authenticator check for 15 minutes. If an administrator loses both the authenticator and every recovery code, verify the person's identity through the organization's recovery process before a trusted database operator removes that account's `admin_two_factor` row and increments its `users.auth_version`; the account must enroll again at next sign-in.

If the migration is missing, the existing admin login remains available and the server logs that two-factor protection is not active. Apply the migration before relying on this control. No production migration has been applied by this change.
