# Alien Enterprise Marketplace - Master Chat Notebook

## Session Control

**Last reorganized:** 2026-12-29 15:19 +05:30
**Repository:** `sofiyasoniya121-design/syeh`
**GitHub account:** `sofiyasoniya121-design`
**Git branch:** `main`
**Current pushed commit:** `3f7a6fd`
**Working rule:** implementation work is phased; database changes and deployment require separate verification and explicit approval.

## Status Legend

- `[DONE]` Code and local validation completed.
- `[PUSHED]` Code is committed and present on GitHub `main`.
- `[LIVE-CODE]` Live website serves the code, confirmed through live route or asset checks.
- `[LOCAL-ONLY]` Code exists locally and may not be committed/deployed.
- `[MIGRATION-PENDING]` Code/migration exists, but production database rollout is not confirmed.
- `[BLOCKED]` Requires credentials, current production data, provider setup or user decision.
- `[PLANNED]` Approved roadmap item, not yet implemented.

---

# Phase 0A - Security and Authentication

## Completed

- [PUSHED] Separate customer, seller and admin login portals.
- [PUSHED] Separate portal session cookies:
  - Customer: server-configured session name
  - Seller: `AE_SELLER_SESSION`
  - Admin: `AE_ADMIN_SESSION`
- [PUSHED] Role-scoped login candidate selection.
- [PUSHED] Portal-scoped OTP and password recovery.
- [PUSHED] Password reset and auth-version session revocation.
- [PUSHED] 30-minute inactivity session timeout.
- [PUSHED] Password strength enforcement.
- [PUSHED] Persistent login rate-limit code.
- [PUSHED] Admin TOTP 2FA and recovery codes.
- [PUSHED] Registration CAPTCHA.
- [PUSHED] CSRF protection on critical forms.
- [PUSHED] Secure cookies: Secure, HttpOnly and SameSite=Strict.
- [PUSHED] Persistent audit trail and audit log view.
- [PUSHED] Indian mobile normalization for login, OTP and profile.
- [PUSHED] Account deletion UI with password and DELETE confirmation.
- [PUSHED] Account deletion personal-data cleanup and auth-version revocation.
- [DONE] Login email/mobile uniqueness by portal is applied to production database `u806999427_sarukh`.
- [PUSHED] Role-scoped migration file `026-role-scoped-login-identities.sql`.

## Admin identity request

- Requested Admin login identifier: `startelecom620@gmail.com`
- Requested Admin mobile: `+919027225010`
- Do not hard-code these values in source.
- Update through the authenticated Admin profile/account flow after exact account verification.

## Pending

- [MIGRATION-PENDING] Login-attempt migration `016-login-attempt-limits.sql`.
- [MIGRATION-PENDING] Admin 2FA migration `018-admin-two-factor.sql`.
- [PLANNED] Real SMS provider activation.
- [PLANNED] Real email provider verification.
- [PLANNED] Customer account deletion runtime verification.
- [PLANNED] Permanent account deletion policy, legal-retention rules and support-contact workflow.

---

# Phase 0B - Catalog, Product Data and Inventory

## Completed

- [PUSHED] Database-backed products and approved/seller status handling.
- [PUSHED] 22 grocery categories.
- [PUSHED] Master catalog management.
- [PUSHED] Seller product create/edit and image upload.
- [PUSHED] Product URL import.
- [PUSHED] Seller Excel `.xlsx` import.
- [PUSHED] MRP validation.
- [PUSHED] SKU uniqueness by seller.
- [PUSHED] HSN, manufacturing date, expiry date, batch number and country-of-origin fields.
- [PUSHED] Shelf-life status: expired, expiring, healthy and unknown.
- [PUSHED] Barcode field and barcode duplicate protection.
- [PUSHED] Product image gallery JSON, thumbnails and gallery switching.
- [PUSHED] Multiple image URLs with primary-image fallback.
- [PUSHED] Related products by category, excluding current product.
- [PUSHED] Low-stock status.
- [PUSHED] Product and image validation.
- [PUSHED] Master-catalog and seller listing approval workflow.

## Pending database rollout

- [MIGRATION-PENDING] `027-product-barcode-field.sql`.
- [MIGRATION-PENDING] `028-product-image-gallery.sql`.

## Remaining

- [PLANNED] Product variants/size/pack variants.
- [PLANNED] Barcode/QR scanner search.
- [PLANNED] Nutrition facts and rich product attributes.
- [PLANNED] Product SEO metadata.
- [PLANNED] Product structured data and breadcrumb structured data.
- [PLANNED] Product image srcset/WebP optimization and CDN.
- [PLANNED] FEFO-based expiry inventory rules.
- [PLANNED] SKU assortment/ranking and slow-SKU removal.
- [PLANNED] Demand-driven replenishment.
- [PLANNED] Inventory transfer and cycle count.
- [PLANNED] Real-time inventory locking with Redis if architecture requires it.

---

# Phase 0C - Customer Storefront and Search

## Completed

- [PUSHED] Database-backed shop search.
- [PUSHED] Category, seller, price and sort filters.
- [PUSHED] Filter state in URL.
- [PUSHED] Fuzzy-style term and sound-like search fallback.
- [PUSHED] Approved-product autocomplete datalist.
- [PUSHED] Mobile-responsive layout.
- [PUSHED] Mobile category disclosure.
- [PUSHED] Wishlist.
- [PUSHED] Multiple delivery addresses.
- [PUSHED] Cart quantity controls and stock validation.
- [PUSHED] Persistent cart code.
- [PUSHED] Coupon support.
- [PUSHED] COD checkout.
- [PUSHED] Cashfree sandbox integration.
- [PUSHED] Delivery address/PIN/time-slot selection.
- [PUSHED] Inventory reservation at checkout.
- [PUSHED] Gift message and preferred delivery date code.
- [PUSHED] Product reviews and verified-purchase moderation.
- [PUSHED] PWA manifest and service-worker registration.
- [PUSHED] One-tap reorder.
- [PUSHED] Account/profile, notification and privacy sections.

## Remaining

- [MIGRATION-PENDING] Persistent cart migration `015-customer-cart-persistence.sql`.
- [MIGRATION-PENDING] Gift/delivery-date migration `021-order-delivery-preferences.sql`.
- [PLANNED] Hindi and regional language switch.
- [PLANNED] Voice search.
- [PLANNED] Image/barcode search.
- [PLANNED] Trending and personalised product feed.
- [PLANNED] Smart cart substitution suggestions.
- [PLANNED] Wishlist share to WhatsApp.
- [PLANNED] Skeleton loaders and toast notifications.
- [PLANNED] Offline PWA shell and cache validation.
- [PLANNED] UPI/cards/netbanking live payment verification.

---

# Phase 0D - Orders, Shipping and GST

## Completed

- [PUSHED] Customer order history and order details.
- [PUSHED] Shipment timeline.
- [PUSHED] Seller order dashboard.
- [PUSHED] Admin order management.
- [PUSHED] Guarded order status transitions.
- [PUSHED] Customer cancellation for eligible unpaid orders.
- [PUSHED] Return/refund request flow.
- [PUSHED] Seller return handling.
- [PUSHED] Printable order invoice.
- [PUSHED] GST-style invoice fields and CGST/SGST/IGST split.
- [PUSHED] SKU/HSN display on invoice items.
- [PUSHED] Seller GSTIN display for seller invoice.
- [PUSHED] Live Shiprocket tracking code and migration.
- [PUSHED] Order-status email notifications.
- [PUSHED] Cashfree reconciliation code.

## Pending/blocked

- [MIGRATION-PENDING] Cashfree transaction migration `011-cashfree-payment-transactions.sql`.
- [MIGRATION-PENDING] Shiprocket migration `013-shiprocket-live-tracking.sql`.
- [BLOCKED] Live Cashfree verification and webhooks.
- [PLANNED] GST e-invoice/e-way bill integration where required.
- [PLANNED] Buyer GSTIN field and tax invoice details.
- [PLANNED] Seller-wise invoice aggregation for split sellers.
- [PLANNED] PIN-code serviceability.
- [PLANNED] Shipping fee by zone/distance.
- [PLANNED] Dispatch label and packing slip.
- [PLANNED] Courier selection and fallback.
- [PLANNED] Live rider tracking map and dynamic ETA.
- [PLANNED] Delivery ePOD photo/signature/OTP.
- [PLANNED] COD collection and handover.
- [PLANNED] WhatsApp/SMS order events.

---

# Phase 0E - Seller and Admin Controls

## Completed

- [PUSHED] Seller onboarding and approval workflow.
- [PUSHED] Seller product management.
- [PUSHED] Seller store open/closed toggle.
- [PUSHED] Seller payout requests and history.
- [PUSHED] Admin payout approval.
- [PUSHED] Seller sales CSV reports.
- [PUSHED] Seller settlement statement CSV.
- [PUSHED] Seller analytics dashboard.
- [PUSHED] Admin seller/product/customer/coupon/banner controls.
- [PUSHED] Admin return/refund queue.
- [PUSHED] Admin commission controls.
- [PUSHED] Admin staff role management.
- [PUSHED] Master catalog management.
- [PUSHED] Page Content CMS for public text and images.
- [PUSHED] CMS support for Home, Shop, Support, Image Credits and policy pages.
- [PUSHED] Move up/down page-block controls.
- [PUSHED] Nested Admin sidebar sections:
  - Dashboard
  - Catalog
  - Sellers
  - Orders & Support
  - Customers & Marketing
  - Staff & Settings
- [PUSHED] Role/capability checks for nested Admin leaves.

## Pending

- [MIGRATION-PENDING] Support tickets migration `014-support-tickets.sql`.
- [MIGRATION-PENDING] Page content migration `019-site-page-content.sql`.
- [MIGRATION-PENDING] Customer notification migration `020-customer-notification-preferences.sql`.
- [MIGRATION-PENDING] Public page seed migrations `022`-`025`.
- [MIGRATION-PENDING] CMS public-page expansion migration `029-cms-public-page-expansion.sql`.
- [PLANNED] Admin nested menu for every marketplace module.
- [PLANNED] Live operations map.
- [PLANNED] Dispute resolution interface.
- [PLANNED] Tax rates and shipping zone management.
- [PLANNED] Staff nested permissions audit.
- [PLANNED] Brand/category tree management.
- [PLANNED] Seller KYC document upload/review.
- [PLANNED] Seller PAN/GST/FSSAI status tracker.
- [PLANNED] Bank account re-verification on change.
- [PLANNED] Fraud review queue.
- [PLANNED] Duplicate/fake listing detection.
- [PLANNED] Dark-store and zone management.

---

# Phase 1 - Marketplace Operations

## Priority 1

- [PLANNED] Smart order routing to eligible seller/warehouse.
- [PLANNED] Low-stock replenishment suggestions.
- [PLANNED] Courier selection and fallback.
- [PLANNED] Seller dispatch SLA and late-dispatch scoring.
- [PLANNED] Return pickup workflow.
- [PLANNED] Scheduled seller payouts.
- [PLANNED] Coupon eligibility rules.
- [PLANNED] Payment reconciliation and settlement ledger.
- [PLANNED] Support SLA, ticket assignment and canned Hindi/English replies.
- [PLANNED] Geo-fenced offers.
- [PLANNED] WhatsApp catalog/order integration.
- [PLANNED] Push/SMS/WhatsApp notifications.

## Delivery Operations

- [PLANNED] Rider login and shift management.
- [PLANNED] Rider accept/reject reason.
- [PLANNED] Rider route and multi-stop sequence.
- [PLANNED] Pickup confirmation with barcode/OTP.
- [PLANNED] Delivery proof photo/OTP/signature and geo-tag.
- [PLANNED] Cash collection and handover.
- [PLANNED] Rider earnings and incentives.
- [PLANNED] Dispatcher live board.
- [PLANNED] Manual assign/reassign with audit.
- [PLANNED] Auto-dispatch algorithm.
- [PLANNED] SLA timers and breach alerts.

---

# Phase 2 - Scale and Personalization

- [PLANNED] Personalized feed and trending products.
- [PLANNED] Product bundles and subscriptions.
- [PLANNED] Loyalty points and wallet ledger.
- [PLANNED] Referral rewards and cashback rules.
- [PLANNED] Seller promotions and sponsored listings.
- [PLANNED] Subscription auto-repeat.
- [PLANNED] Society/group bulk ordering.
- [PLANNED] Price/inventory forecasting.
- [PLANNED] Seller performance score/badges.
- [PLANNED] Pick-ready time prediction.
- [PLANNED] Dynamic delivery fee.
- [PLANNED] Platform/seller/tax settlement split.
- [PLANNED] Escrow-style hold for high-risk orders.
- [PLANNED] AI first-response with human escalation.
- [PLANNED] Multi-city/multi-warehouse routing.
- [PLANNED] White-label storefront.
- [PLANNED] Multi-language chatbot.
- [PLANNED] Same-day regional delivery.
- [PLANNED] Autonomous delivery experiments.

---

# Deployment and Database Rollout

## Completed

- [DONE] Migration 026 local restore/test and production rollout.
- [DONE] Production database identified as `u806999427_sarukh`.
- [DONE] GitHub `main` pushed and Actions passed.
- [LIVE-CODE] Customer, seller and admin routes return HTTP 200.
- [LIVE-CODE] Separate cookies confirmed.

## Pending migrations

- `011-cashfree-payment-transactions.sql`
- `013-shiprocket-live-tracking.sql`
- `014-support-tickets.sql`
- `015-customer-cart-persistence.sql`
- `016-login-attempt-limits.sql`
- `017-link-watchdog.sql`
- `018-admin-two-factor.sql`
- `020-customer-notification-preferences.sql`
- `021-order-delivery-preferences.sql`
- `022-home-page-content.sql`
- `023-seller-registration-content.sql`
- `024-account-page-content.sql`
- `025-password-recovery-content.sql`
- `027-product-barcode-field.sql`
- `028-product-image-gallery.sql`
- `029-cms-public-page-expansion.sql`

## Deployment conditions

- No migration without a verified restorable backup.
- Apply one migration at a time.
- Run post-migration column/index/row checks.
- Test one customer, one seller and one admin account.
- Verify logout/login isolation.
- Verify live assets and cache key.
- Commit/push only after local changes are complete.

---

# Local Coding Batch Notes

## Local commits already pushed

- `ce9d4e9` Secure customer account deletion.
- `7ccdaec` Product compliance fields.
- `9be3f61` Barcode support.
- `1937f34` Shelf-life alerts.
- `07f0625` Product image galleries.
- `2746427` Fuzzy shop search.
- `3f7a6fd` Related products.

## Current local-only work

- GST invoice tax breakdown.
- PWA manifest and service worker.
- CMS support for Shop, Support and Image Credits.
- Nested Admin sidebar.
- Super Admin database migration page with applied/pending status and APPLY confirmation.
- Migration 029 public CMS expansion.
- Migration 027 barcode field.
- Migration 028 product gallery field.

## GitHub Actions

- Run `#39` passed for related products.
- Latest local-only changes have full PHP lint/test suite coverage locally but require commit/push to run the corresponding GitHub workflow.

---

# Research and Design Notes

- Customer trust: accurate product data, photos, stock, seller identity, delivery coverage and clear checkout charges.
- Reliable seller operations: onboarding, stock, order, payout, settlement and support.
- Admin exception desk: pending sellers/products, late delivery, payment mismatch, returns/refunds, disputes and audit trail.
- Checkout: server-side payment verification, reconciled provider events and separate order/payment/refund/settlement states.
- Mobile-first: bottom nav/drawer on phone, fixed sidebar on desktop.
- Hindi/English: language switch must persist and use reviewed translations.
- Metrics: orders/day, AOV/NOV, contribution margin, delivery cost, fill rate, inventory accuracy, shrinkage, expiry write-off and repeat purchase.
- Dark-store targets require local demand evidence; do not scale store count before density and unit economics are proven.
- Sensitive operations require human review and audit: refunds, payout releases, account blocks and price changes.
