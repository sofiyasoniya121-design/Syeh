# Shiprocket live tracking setup

The site receives Shiprocket tracking webhooks at:

`https://alienterprise.co.in/delivery-updates.php`

In Shiprocket, open **Settings → API → Webhooks**, add the URL above, enable tracking updates, and configure the webhook security token as the `x-api-key` header. The same token must be stored on the server as `SHIPROCKET_WEBHOOK_TOKEN` in the protected environment file outside the web root. Use a random token with at least 32 characters; never put it in source control or chat.

Apply `bug-fix/migrations/013-shiprocket-live-tracking.sql` after taking and verifying a current database backup, then deploy the application files. The webhook records deduplicated carrier scans and advances the existing customer shipment status only when a later forward status is confirmed. Customers see the scans in their authenticated order history.

The seller/admin tracking field must contain the exact Shiprocket AWB. This receiver does not create Shiprocket orders, book couriers, or generate AWBs; those actions require a separate shipping workflow. It also does not use a Shiprocket login/API password because tracking updates are pushed by the webhook.

The seller order page can optionally request a rate quote for an unshipped order through Shiprocket's read-only courier serviceability endpoint. It requires `SHIPROCKET_API_EMAIL`, `SHIPROCKET_API_PASSWORD`, and `SHIPROCKET_PICKUP_POSTCODE` in the protected server environment; use a Courier-module API user and a pickup PIN registered in the Shiprocket account. Sellers enter packed parcel weight and receive available courier names, rates and estimated delivery. This step does not create an order, assign an AWB, request pickup, or charge the wallet. AWB assignment and pickup booking remain separate, not-yet-integrated actions.

The callback intentionally uses a generic path without Shiprocket-related keywords, as required by Shiprocket's webhook guidance. It accepts only authenticated JSON `POST` requests with the configured `x-api-key`.
