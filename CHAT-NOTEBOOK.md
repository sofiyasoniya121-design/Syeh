# Alien Enterprise Marketplace - Master Chat Notebook

## Session Control

**Last updated:** 2026-12-31 15:47 +05:30
**Repository:** `sofiyasoniya121-design/syeh`
**GitHub account:** `sofiyasoniya121-design`
**Git branch:** `main`
**Latest application-code commit:** `ece4ea4`
**Working rule:** implementation work is phased; database changes and deployment require separate verification and explicit approval.

## Status Legend

- ✅ Marks completed work at its stated status; prefix every `[DONE]`, `[PUSHED]`, or `[LIVE-CODE]` item with a green check. Do not mark pending, blocked, or planned work.
- `[DONE]` Code and local validation completed.
- `[PUSHED]` Code is committed and present on GitHub `main`.
- `[LIVE-CODE]` Live website serves the code, confirmed through live route or asset checks.
- `[LOCAL-ONLY]` Code exists locally and may not be committed/deployed.
- `[MIGRATION-PENDING]` Code/migration exists, but production database rollout is not confirmed.
- `[BLOCKED]` Requires credentials, current production data, provider setup or user decision.
- `[USER-DIRECTED]` Explicit user instruction for the current deployment attempt.
- `[PLANNED]` Approved roadmap item, not yet implemented.

---

# Phase 0A - Security and Authentication

## Completed

- ✅ [LIVE-CODE] 2026-12-30 live SSH/SFTP deployment to Hostinger `public_html` completed for commit `3fad7b2`. Public homepage, `/shop`, `/seller/login`, `/admin/login`, `/sw.js`, and `/assets/css/style.css` returned HTTP 200. Remote markers confirmed payout-schedule, return-pickup, and delivery-fee code.

- ✅ [PUSHED] Separate customer, seller and admin login portals.
- ✅ [PUSHED] Separate portal session cookies:
  - Customer: server-configured session name
  - Seller: `AE_SELLER_SESSION`
  - Admin: `AE_ADMIN_SESSION`
- ✅ [PUSHED] Role-scoped login candidate selection.
- ✅ [PUSHED] Portal-scoped OTP and password recovery.
- ✅ [PUSHED] Password reset and auth-version session revocation.
- ✅ [PUSHED] 30-minute inactivity session timeout.
- ✅ [PUSHED] Password strength enforcement.
- ✅ [PUSHED] Persistent login rate-limit code.
- ✅ [PUSHED] Admin TOTP 2FA and recovery codes.
- ✅ [PUSHED] Registration CAPTCHA.
- ✅ [PUSHED] Optional authenticator 2FA for customer, seller, and all administrative/staff roles; Account → Security can enable it with a locally generated QR code or disable it after code verification. No new migration is needed; it reuses migration `018`.
- ✅ [PUSHED] CSRF protection on critical forms.
- ✅ [PUSHED] Secure cookies: Secure, HttpOnly and SameSite=Strict.
- ✅ [PUSHED] Persistent audit trail and audit log view.
- ✅ [PUSHED] Indian mobile normalization for login, OTP and profile.
- ✅ [PUSHED] Account deletion UI with password and DELETE confirmation.
- ✅ [PUSHED] Account deletion personal-data cleanup and auth-version revocation.
- ✅ [DONE] Login email/mobile uniqueness by portal is applied to production database `u806999427_sarukh`.
- ✅ [PUSHED] Role-scoped migration file `026-role-scoped-login-identities.sql`.

## Admin identity request

- Requested Admin login identifier: `startelecom620@gmail.com`
- Requested Admin mobile: `+919027225010`
- Do not hard-code these values in source.
- Update through the authenticated Admin profile/account flow after exact account verification.

## Pending

- [MIGRATION-PENDING] Login-attempt migration `016-login-attempt-limits.sql`.
- ✅ [DONE] Two-factor storage migration `018-admin-two-factor.sql` is applied in production (Admin migration panel last showed 21 applied and only `032`–`035` pending).
- [PLANNED] Real SMS provider activation.
- [PLANNED] Real email provider verification.
- [PLANNED] Customer account deletion runtime verification.
- [PLANNED] Permanent account deletion policy, legal-retention rules and support-contact workflow.

---

# Phase 0B - Catalog, Product Data and Inventory

## Completed

- ✅ [PUSHED] Database-backed products and approved/seller status handling.
- ✅ [PUSHED] 22 grocery categories.
- ✅ [PUSHED] Master catalog management.
- ✅ [PUSHED] Seller product create/edit and image upload.
- ✅ [PUSHED] Product URL import.
- ✅ [PUSHED] Seller Excel `.xlsx` import.
- ✅ [PUSHED] MRP validation.
- ✅ [PUSHED] SKU uniqueness by seller.
- ✅ [PUSHED] HSN, manufacturing date, expiry date, batch number and country-of-origin fields.
- ✅ [PUSHED] Shelf-life status: expired, expiring, healthy and unknown.
- ✅ [PUSHED] Barcode field and barcode duplicate protection.
- ✅ [PUSHED] Product image gallery JSON, thumbnails and gallery switching.
- ✅ [PUSHED] Multiple image URLs with primary-image fallback.
- ✅ [PUSHED] Related products by category, excluding current product.
- ✅ [PUSHED] Low-stock status.
- ✅ [PUSHED] Product and image validation.
- ✅ [PUSHED] Master-catalog and seller listing approval workflow.

## Pending database rollout

- [MIGRATION-PENDING] `027-product-barcode-field.sql`.
- [MIGRATION-PENDING] `028-product-image-gallery.sql`.

## Remaining

- ✅ [PUSHED] Seller-defined pack-size variants with separate listing, price, stock and approval; storefront options are limited to approved variants from the same seller. Migration `033` is pending.
- ✅ [PUSHED] Exact product search for 6–14 digit USB/Bluetooth scanner input plus browser-native camera barcode/QR scanning with explicit permission.
- ✅ [PUSHED] Seller-provided ingredients, allergen details, and storage instructions can be entered during product create/edit and reviewed in Admin moderation; product detail pages label them unverified. Migration `036` is pending.
- ✅ [PUSHED] Product-specific SEO metadata, Product schema and breadcrumb schema.
- ✅ [PUSHED] Optional seller-entered nutrition facts with per-100 g/ml or per-serving basis; migration `031` was reported applied in the production Admin migration batch.
- ✅ [DONE] Seller image uploads are converted to WebP and resized to at most 1200 px.
- ✅ [PUSHED] Uploaded product photos generate smaller WebP variants and responsive `srcset` candidates for product cards, product detail, wishlist and cart; CDN delivery remains planned.
- ✅ [PUSHED] Expired products are blocked from cart and checkout; FEFO allocation across inventory lots remains planned.
- ✅ [PUSHED] Slow-stock review suggestions for approved stocked products with no paid, delivered sales in 90 days; nothing is removed automatically.
- [PLANNED] SKU assortment ranking and automated slow-SKU removal.
- [PLANNED] Demand-driven replenishment.
- ✅ [PUSHED] Seller inventory cycle counts update stock under a row lock and retain previous/count values, actor and reason; migration `034` is pending.
- [PLANNED] Inventory transfer between sellers, stores or warehouses.
- ✅ [DONE] Checkout rechecks stock inside database row locks; Redis is not currently required.

---

# Phase 0C - Customer Storefront and Search

## Completed

- ✅ [PUSHED] Database-backed shop search.
- ✅ [PUSHED] Category, seller, price and sort filters.
- ✅ [PUSHED] Filter state in URL.
- ✅ [PUSHED] Fuzzy-style term and sound-like search fallback.
- ✅ [PUSHED] Approved-product autocomplete datalist.
- ✅ [PUSHED] Mobile-responsive layout.
- ✅ [PUSHED] Mobile category disclosure.
- ✅ [PUSHED] Wishlist.
- ✅ [PUSHED] Share saved product names and HTTPS links through WhatsApp.
- ✅ [PUSHED] Multiple delivery addresses.
- ✅ [PUSHED] Cart quantity controls and stock validation.
- ✅ [PUSHED] Persistent cart code.
- ✅ [PUSHED] Same-category, in-stock cart alternatives for unavailable items; customer confirmation required to add.
- ✅ [PUSHED] Coupon support.
- ✅ [PUSHED] COD checkout.
- ✅ [PUSHED] Cashfree sandbox integration.
- ✅ [PUSHED] Delivery address/PIN/time-slot selection.
- ✅ [PUSHED] Inventory reservation at checkout.
- ✅ [PUSHED] Gift message and preferred delivery date code.
- ✅ [PUSHED] Product reviews and verified-purchase moderation.
- ✅ [PUSHED] PWA manifest and service-worker registration.
- ✅ [PUSHED] One-tap reorder.
- ✅ [PUSHED] Account/profile, notification and privacy sections.

## Remaining

- [MIGRATION-PENDING] Persistent cart migration `015-customer-cart-persistence.sql`.
- [MIGRATION-PENDING] Gift/delivery-date migration `021-order-delivery-preferences.sql`.
- ✅ [PUSHED] Added optional Hindi/English session-persisted language selection and translated shared navigation, homepage, shop/search, product details, cart, checkout, account settings, wishlist, order history, login, registration and OTP screens.
- ✅ [DONE] Extended Hindi/English localization to seller registration and dashboard, including products and nutrition/ingredient fields, coupons, inventory suggestions, analytics, store/bank profiles, orders, returns, payouts and action feedback. Admin and policy content remains planned.
- ✅ [DONE] Localized the Admin dashboard sidebar, tab labels, overview metrics, quick actions, product forms/filters/moderation, seller-application actions, seller bank viewer, customer/review moderation, order management, Cashfree reconciliation, master-catalog import/forms/workbook preview, homepage banners, staff management and permission audit, support-ticket UI, Page Content CMS, OTP/provider settings, database migration controls, audit logs, returns, payouts and commissions in Hindi; other Admin management screens and policy content remain planned.
- ✅ [PUSHED] Browser speech-to-text search in English or Hindi; requires a supported browser and explicit microphone permission.
- [PLANNED] Image/barcode search.
- ✅ [PUSHED] Homepage popular products use view counts; signed-in customer recommendations use paid-order and wishlist category signals while excluding the popular products already shown.
- ✅ [PUSHED] Accessible, dismissible toasts for success feedback.
- ✅ [PUSHED] Shop filter, clear-filter and pagination navigation show accessible skeleton placeholders, respecting reduced-motion settings.
- ✅ [PUSHED] Generic offline navigation shell; private and account pages are never cached.
- [PLANNED] UPI/cards/netbanking live payment verification.

---

# Phase 0D - Orders, Shipping and GST

## Completed

- ✅ [PUSHED] Customer order history and order details.
- ✅ [PUSHED] Shipment timeline.
- ✅ [PUSHED] Seller order dashboard.
- ✅ [PUSHED] Admin order management.
- ✅ [PUSHED] Guarded order status transitions.
- ✅ [PUSHED] Customer cancellation for eligible unpaid orders.
- ✅ [PUSHED] Return/refund request flow.
- ✅ [PUSHED] Seller return handling.
- ✅ [PUSHED] Printable order invoice.
- ✅ [PUSHED] GST-style invoice fields and CGST/SGST/IGST split.
- ✅ [PUSHED] SKU/HSN display on invoice items.
- ✅ [PUSHED] Seller GSTIN display for seller invoice.
- ✅ [PUSHED] Shiprocket webhook receiver and customer carrier scans; migration `013` was reported applied in the production Admin migration batch. Provider webhook configuration remains unverified.
- ✅ [PUSHED] Order-status email notifications.
- ✅ [PUSHED] Cashfree reconciliation code.

## Pending/blocked

- [MIGRATION-PENDING] Cashfree transaction migration `011-cashfree-payment-transactions.sql`.
- [BLOCKED] Live Cashfree verification and webhooks.
- [PLANNED] GST e-invoice/e-way bill integration where required.
- ✅ [PUSHED] Optional buyer GSTIN, business name and registered address are snapshotted into orders and shown on invoices; format only is checked, not government-verified. Migration `035` is pending.
- [PLANNED] Seller-wise invoice aggregation for split sellers.
- ✅ [DONE] Configurable PIN-code serviceability checks support exact allowlists and PIN-prefix allowlists; provider-verified live coverage remains blocked by courier credentials.
- ✅ [DONE] Configurable checkout delivery fees support PIN-prefix zones and a free-delivery subtotal threshold; live carrier zones remain provider configuration.
- [PLANNED] Shipping fee by zone/distance.
- ✅ [PUSHED] Printable seller-scoped packing slips include only that store's order items and delivery details; they are not carrier-issued labels.
- [PLANNED] Carrier-issued dispatch label integration.
- [PLANNED] Courier selection and fallback.
- [PLANNED] Live rider tracking map and dynamic ETA.
- [PLANNED] Delivery ePOD photo/signature/OTP.
- [PLANNED] COD collection and handover.
- [PLANNED] WhatsApp/SMS order events.

---

# Phase 0E - Seller and Admin Controls

## Completed

- ✅ [PUSHED] Seller onboarding and approval workflow.
- ✅ [PUSHED] Seller product management.
- ✅ [PUSHED] Seller store open/closed toggle.
- ✅ [PUSHED] Seller payout requests and history.
- ✅ [PUSHED] Admin payout approval.
- ✅ [PUSHED] Seller sales CSV reports.
- ✅ [PUSHED] Seller settlement statement CSV.
- ✅ [PUSHED] Seller analytics dashboard.
- ✅ [PUSHED] Admin seller/product/customer/coupon/banner controls.
- ✅ [PUSHED] Admin return/refund queue.
- ✅ [PUSHED] Admin commission controls.
- ✅ [PUSHED] Admin staff role management.
- ✅ [PUSHED] Master catalog management.
- ✅ [PUSHED] Page Content CMS for public text and images.
- ✅ [PUSHED] CMS support for Home, Shop, Support, Image Credits and policy pages.
- ✅ [PUSHED] Move up/down page-block controls.
- ✅ [PUSHED] Nested Admin sidebar sections:
  - Dashboard
  - Catalog
  - Sellers
  - Orders & Support
  - Customers & Marketing
  - Staff & Settings
- ✅ [PUSHED] Role/capability checks for nested Admin leaves.
- ✅ [PUSHED] Nested navigation covers all currently available Admin tabs.
- ✅ [PUSHED] Support tickets can optionally link to the requester's own order; the order number appears in customer and staff views. Corrected migration `032` is pushed; it still needs a successful production rerun.

## Pending

- [MIGRATION-PENDING] Support tickets migration `014-support-tickets.sql`.
- [MIGRATION-PENDING] Page content migration `019-site-page-content.sql`.
- [MIGRATION-PENDING] Customer notification migration `020-customer-notification-preferences.sql`.
- [MIGRATION-PENDING] Public page seed migrations `022`-`025`.
- [MIGRATION-PENDING] CMS public-page expansion migration `029-cms-public-page-expansion.sql`.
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
- ✅ [PUSHED] Low-stock replenishment suggestions based on paid, delivered 30-day sales, with a 14-day coverage estimate; stock is not changed automatically.
- [PLANNED] Courier selection and fallback.
- ✅ [PUSHED] Informational 24-hour dispatch due/overdue indicator for un-dispatched orders; automated late-dispatch scoring remains planned.
- [PLANNED] Return pickup workflow.
- ✅ [DONE] Approved seller returns now expose pickup scheduling, tracking ID, pickup note and picked-up/received status fields; provider-generated physical pickup remains blocked by courier credentials.
- [PLANNED] Scheduled seller payouts.
- ✅ [DONE] Seller payout schedule preferences are configurable for enabled/disabled state, minimum amount and preferred monthly day; automatic provider execution remains blocked by payout-provider credentials and scheduling infrastructure.
- [PLANNED] Coupon eligibility rules.
- ✅ [DONE] Cashfree payment reconciliation code.
- [PLANNED] Unified payment settlement ledger.
- ✅ [DONE] Coupon eligibility checks for active dates, usage limit, minimum order and seller applicability.
- ✅ [PUSHED] Editable Hindi/English canned support reply drafts; sending still requires staff confirmation.
- ✅ [PUSHED] 24-hour first-response SLA tracking and human support-staff assignment; migration `030` was reported applied in the production Admin migration batch.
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

- ✅ [DONE] Global popularity feed uses product view counts on Home and the Shop popular sort.
- ✅ [PUSHED] Customer-only homepage recommendations use paid-order and wishlist category interest; only currently approved products and sellers are shown.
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

## User-directed production release — 2026-12-31 15:47 +05:30

- [USER-DIRECTED] The user explicitly requested production deployment of the pushed marketplace changes.
- ✅ [PUSHED] Commit `ece4ea4` (`Add account safeguards and delivery-zone management`) is on GitHub `main`; the PHP checks workflow passed for this commit.
- ✅ [LIVE-CODE] The 12 application/migration files from `ece4ea4` were deployed by SSH/SFTP to `domains/alienterprise.co.in/public_html`. Read-back SHA-256 checks matched all 12 local files, and PHP syntax checks passed for all 11 deployed PHP files.
- ✅ [LIVE-CODE] Production routes `/`, `/contact`, `/admin/login`, and `/sw.js` returned HTTP 200 after deployment.
- ✅ [DONE] Verified a restricted production database backup by matching remote/local SHA-256 and restoring it into an isolated local MariaDB 12.3 instance; all 38 InnoDB tables restored successfully. The backup remains private outside the webroot.
- ✅ [DONE] Production migration `039-admin-delivery-zones.sql` was already applied and recorded in `schema_migrations`; the application migration checker reports it applied. Read-only checks confirmed all eight expected columns, all three expected indexes, InnoDB, and zero delivery-zone rows. No DDL was rerun.
- ✅ [DONE] A rollback copy of replaced PHP files was retained outside the public webroot.

## Pre-push live/FTP check — 2026-12-29 20:08 +05:30

- ✅ [DONE] Fetched `origin`; local `main` and GitHub `origin/main` are both at `c6be2a0`, with no other remote branches found.
- ✅ [DONE] At the time of this historical pre-push check, application/test changes were uncommitted; they were subsequently pushed in `ca732d3`.
- ✅ [DONE] Historical live-asset check at 20:08 was superseded by the later public-route/asset verification recorded under Completed.
- [BLOCKED] The repository has only a PHP-checks GitHub Actions workflow, not a deployment workflow. The open Hostinger page was still loading the QA site's Git settings; no production deployment was confirmed.
- [BLOCKED] Hostinger hPanel confirms the active FTP hostname and production folder. The hostname does not resolve from this environment; routing the provided FTP IP while validating TLS against the official hostname also failed certificate verification. No upload was started; do not disable certificate validation or fall back to plaintext FTP, and do not copy the password into this notebook or chat.
- ✅ [DONE] SmartFTP is installed locally. It was not opened or used; the user requested no MCP/UI interaction.
- [USER-DIRECTED] For this deployment attempt, the user explicitly waived taking a new production backup.
- [MIGRATION-PENDING] Schema-dependent local changes still require migrations listed below; no production migration was run.
- [BLOCKED] No certificate-valid FTP hostname or migration scope was supplied; the safe default is no database migration and no upload until FTPS can verify the server identity.

## Git handoff — 2026-12-29 20:59 +05:30

- ✅ [PUSHED] Application code, migration files, tests and notebook changes pushed to GitHub `main` as `ca732d3` (`Add marketplace operations and catalog features`); local `main` and `origin/main` are synchronized.
- ✅ [DONE] `Book1.xlsx` was intentionally excluded from the application-code push.
- [USER-DIRECTED] The user triggers Hostinger Git deployment manually; no Hostinger deployment was performed by the assistant.

## Migration 032 failure and local reproduction — 2026-12-29

- [USER-DIRECTED] The user ran the Admin migration batch in production. The Admin screen showed 21 applied and 4 pending; `032-support-ticket-order-link.sql` failed, while `033`–`035` remained pending. The successful batch included `013`, `030` and `031`.
- ✅ [DONE] Reproduced the reported foreign-key error on an isolated local MariaDB 12.3 instance using only minimal synthetic tables: `orders.id INT UNSIGNED` versus migration column `order_id BIGINT UNSIGNED` produced MySQL error 1005.
- ✅ [DONE] Verified the failed ALTER left no `support_tickets.order_id` column in the local reproduction. Changing the migration column to `INT UNSIGNED` then applied successfully and created `int(10) unsigned`.
- ✅ [PUSHED] Migration `032` now uses `INT UNSIGNED`, matching `orders.id`; the focused support-ticket test guards this type. Fix pushed as `867030e`. No production database was accessed or changed by the assistant.
- [MIGRATION-PENDING] After the user deploys the Git update, retry migration `032` in the Admin UI. If the UI reports an incomplete schema, inspect the existing column/index state before retrying.

## Git handoff — 2026-12-29

- ✅ [PUSHED] Optional authenticator 2FA across customer, seller and administrative roles was pushed to GitHub `main` as `304125a`; no deployment or database migration was run.
- ✅ [PUSHED] Seller-provided product attributes were pushed to GitHub `main` as `bde8d2e`; migration `036` is pending and no production migration or deployment was run.
- ✅ [PUSHED] Cache invalidation for the product-attribute stylesheet was pushed as `3e260ed` with CSS URL version `20261229-9` and service-worker cache `v3`.

## Completed

- ✅ [DONE] Migration 026 local restore/test and production rollout.
- ✅ [DONE] Production database identified as `u806999427_sarukh`.
- ✅ [DONE] Live Super Admin login identifiers corrected to the user's requested email and mobile; both password login methods were verified in the browser.
- ✅ [DONE] GitHub `main` pushed and Actions passed.
- ✅ [LIVE-CODE] 2026-12-29 23:17 live check: homepage, `/login`, `/seller/login`, and `/admin/login` return HTTP 200. Live HTML references CSS `20261229-9`; that asset contains `.product-attributes`; `/sw.js` serves cache `alien-enterprise-static-v3`; JS `20261229-4` contains authenticator QR behavior. These public checks confirm the latest cache-busting assets are live, not authenticated dashboard behavior or production migration `036`.
- ✅ [LIVE-CODE] Separate cookies confirmed.
- ✅ [DONE] Migration `037-return-pickup-workflow.sql` applied to production `u806999427_sarukh`; four pickup columns verified.
- ✅ [DONE] Migration `038-seller-payout-schedule.sql` applied to production `u806999427_sarukh`; three payout-schedule columns verified.
- ✅ [LIVE-CODE] Admin and seller dashboard responses now use `no-store, private`; service-worker static cache advanced to `v5` to prevent stale option panels.
- ✅ [DONE] Admin nested menu sections now remain open by default so new Catalog, Seller, Orders, Marketing and Staff options are directly visible.
- ✅ [DONE] Support inbox now uses a full-width inbox-only layout when no ticket is selected, and PHP/database sessions use Asia/Kolkata local time.
- ✅ [LIVE-CODE] Support filter buttons now use text-width wrapping controls and the live inbox layout is full-width with no empty second grid column.

## Pending migrations

- `032-support-ticket-order-link.sql` — previously failed in production; corrected type is pushed but has not been rerun.
- `033-product-variants.sql`
- `034-inventory-cycle-counts.sql`
- `035-buyer-gst-invoice-details.sql`
- `036-product-rich-attributes.sql` — optional seller-provided ingredients, allergen, and storage details.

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
- `c6be2a0` Admin database migration controls.

## Features pushed to GitHub; production deployment not confirmed

- Stop the Admin migration batch immediately on the first unreadable or failed migration.
- Block migration batches when existing tables/columns/indexes indicate a partial schema; require manual review first.
- Seller low-stock replenishment estimates based on recent paid, delivered units.
- WhatsApp wishlist share link built only from configured HTTPS site URLs.
- PWA navigation fallback serves a generic offline page without caching authenticated responses; versioned asset URLs match cached paths.
- Success messages are promoted to accessible, dismissible toasts; errors stay inline.
- Approved product pages expose product-specific metadata and Product/Breadcrumb structured data.
- Product nutrition facts are optional, range-checked and clearly marked as seller-provided; the Admin migration panel reports `031` applied.
- Shop search resolves exact 6–14 digit barcode input from keyboard-style scanners and supports browser-native camera barcode/QR detection when available.
- Shop search offers Hindi/English browser voice input, requires user microphone permission and leaves the transcript for review before search.
- Expired products cannot be added to cart or purchased at checkout; lot-level FEFO allocation remains unimplemented.
- Seller order inbox shows an informational 24-hour dispatch target and overdue state; it does not automatically penalize sellers.
- Seller product page lists mature stocked SKUs with no paid, delivered 90-day sales for manual review; no stock or listing is changed automatically.
- Cart suggests in-stock alternatives from approved open sellers without silently replacing items.
- Support inbox drafts bilingual replies and tracks a 24-hour first-response target with explicit staff assignment; the Admin migration panel reports `030` applied.
- Pre-existing worktree changes also hide placeholder product images in storefront/cart views.
- Shiprocket webhook and customer live-scan display code is pushed; migration `013` is applied, but webhook token configuration remains a prerequisite.

## GitHub Actions

- Run `#39` passed for related products.
- Migration fix `867030e` is pushed and `main` is synchronized; GitHub Actions status for this commit was not checked in this session.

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
