# Alien Enterprise Marketplace - Master Chat Notebook

## Session Control

**Last updated:** 2027-01-02 10:33 +05:30
**Repository:** `sofiyasoniya121-design/syeh`
**GitHub account:** `sofiyasoniya121-design`
**Git branch:** `main`
**Latest application-code commit:** `89553c5`
**Working rule:** implementation work is phased; database changes and deployment require separate verification and explicit approval.

## Status Legend

- ✅ Marks completed work at its stated status; prefix every `[DONE]`, `[PUSHED]`, `[LIVE-CODE]`, or `[LIVE-DB]` item with a green check. Do not mark pending, blocked, or planned work.
- `[LIVE-CODE]` Live website serves the code, confirmed through live route or asset checks; this does not prove database schema or provider integration.
- `[LIVE-DB]` The production migration registry and the migration-specific schema checks both confirm the database change.
- `[PUSHED]` Code is committed and present on GitHub `main`; this alone does not mean deployed.
- `[DONE]` Code or task-specific work passed local validation; this alone does not mean pushed or live.
- `[LOCAL-ONLY]` Code exists locally and may not be committed/deployed.
- `[MIGRATION-PENDING]` The required production schema is not confirmed; dependent production behavior must not be called complete.
- `[PENDING]` Work or verification is still outstanding and is not represented by a more specific status above.
- `[PARTIAL]` Some behavior exists, but a listed provider, feature, or runtime check is still missing.
- `[BLOCKED]` Requires credentials, current production data, provider setup or user decision.
- `[USER-DIRECTED]` Explicit user instruction for the current deployment attempt.
- `[PLANNED]` Approved roadmap item, not yet implemented.
- Combine tags when needed: `[PUSHED]` plus `[MIGRATION-PENDING]` means the code is on GitHub but the database-dependent feature is not production-ready.
- Feature statuses are attached to the feature bullets below; `[PUSHED]` alone does not mean that feature was verified live.

---

# Feature Status Inventory

Features are grouped once by their current status. Phase and subsection labels retain the original context.

## LIVE

- ✅ [PUSHED] [LIVE-CODE] **(Phase 0A - Platform Operations / Pending)** `/health` performs a database `SELECT 1` and returns only `{"status":"ok"}` or a generic unavailable response. Hostinger showed deployment `8ee7434` as Completed / Current when checked; it includes application commit `a0bd403`, and the live endpoint returned HTTP 200 with `{"status":"ok"}`. A GitHub Actions monitor checks the endpoint every 15 minutes and can be run manually; failed checks surface as failed workflow runs. Dedicated external alert delivery is not configured.

- ✅ [PUSHED] [LIVE-CODE] **(Phase 0B - Catalog, Product Data and Inventory / Remaining)** Production serves reproducibly minified, versioned CSS and JavaScript assets from commit `5bbeb5a`. Hostinger returned HTTP 200 for the homepage, all five generated assets, and service worker v10, which caches the minified files. The QR library's MIT license notice remains in the minified output; CI rebuilds and checks generated assets.

- ✅ [LIVE-CODE] **(Phase 0A - Security and Authentication / Completed)** 2026-12-30 live SSH/SFTP deployment to Hostinger `public_html` completed for commit `3fad7b2`. Public homepage, `/shop`, `/seller/login`, `/admin/login`, `/sw.js`, and `/assets/css/style.css` returned HTTP 200. Remote markers confirmed payout-schedule, return-pickup, and delivery-fee code.

- ✅ [PUSHED] [LIVE-CODE] **(Phase 0A - Security and Authentication / Completed)** Account deletion UI with password and DELETE confirmation; deployed in `ece4ea4`, authenticated deletion flow not runtime-verified.

- ✅ [PUSHED] [LIVE-CODE] **(Phase 0A - Security and Authentication / Completed)** Account deletion personal-data cleanup and auth-version revocation; deployed in `ece4ea4`, authenticated flow not runtime-verified.

- ✅ [LIVE-DB] **(Phase 0A - Security and Authentication / Pending)** Login-attempt migration `016-login-attempt-limits.sql` is registered and its production schema check passes.

- ✅ [LIVE-DB] **(Phase 0A - Security and Authentication / Pending)** Two-factor storage migration `018-admin-two-factor.sql` is registered and its production schema check passes; the older Admin-panel count below is historical.

- ✅ [LIVE-DB] **(Phase 0B - Catalog, Product Data and Inventory / Production database rollout)** `027-product-barcode-field.sql` is registered and its production schema check passes.

- ✅ [LIVE-DB] **(Phase 0B - Catalog, Product Data and Inventory / Production database rollout)** `028-product-image-gallery.sql` is registered and its production schema check passes.

- ✅ [PUSHED] [LIVE-CODE] **(Phase 0B - Catalog, Product Data and Inventory / Remaining)** Seller slow-stock review flags approved products older than 30 days with stock and fewer than 15 paid, delivered units per week on average over the last 30 days. Suggestions are advisory; no listings or stock are changed automatically. Deployed to Hostinger in commit `518c0e1` at 22:31; Home, seller login and Admin login returned HTTP 200.

- ✅ [PUSHED] [LIVE-CODE] **(Phase 0E - Seller and Admin Controls / Pending)** Admin support inbox order-dispute queue lists unresolved order-linked order, payment and return tickets oldest first. Staff use the existing reply/resolve flow; refunds remain a separate payment-provider action. Hostinger shows deployment `023053cf` as Completed / Current, including feature commit `c5a1d7e`. The public support route returns HTTP 302; authenticated inbox interaction was not verified.

- ✅ [PUSHED] [LIVE-CODE] **(Phase 0B - Catalog, Product Data and Inventory / Remaining)** Seller product forms show informational category-specific field suggestions using existing product fields; these suggestions do not determine regulatory compliance. Deployed in `b63888a`.

- ✅ [PUSHED] [LIVE-CODE] **(Phase 0B - Catalog, Product Data and Inventory / Remaining)** Seller expiry-first stock review displays stocked approved products with batch, stock, and recorded expiry information. It is a review aid, not multi-lot checkout allocation. Deployed in `b63888a`.

- ✅ [PUSHED] [LIVE-CODE] [MIGRATION-PENDING] **(Phase 0B - Catalog, Product Data and Inventory / Remaining)** Manual seller temperature-log interface and recording code are deployed; production migration `040-product-temperature-logs.sql` is still required before readings can be stored or displayed.

- ✅ [PUSHED] [LIVE-CODE] [MIGRATION-PENDING] **(Phase 0B - Catalog, Product Data and Inventory / Remaining)** Admin-editable category field templates and seller integration code are deployed; production migration `041-product-category-templates.sql` is still required before custom templates can be saved.

- ✅ [LIVE-DB] **(Phase 0C - Customer Storefront and Search / Remaining)** Persistent cart migration `015-customer-cart-persistence.sql` is registered and its production schema check passes.

- ✅ [LIVE-DB] **(Phase 0C - Customer Storefront and Search / Remaining)** Gift/delivery-date migration `021-order-delivery-preferences.sql` is registered and its production schema check passes.

- ✅ [LIVE-DB] **(Phase 0D - Orders, Shipping and GST / Pending/blocked)** Cashfree transaction migration `011-cashfree-payment-transactions.sql` is registered and its production schema check passes; live Cashfree verification and webhooks remain blocked separately.

- ✅ [PUSHED] [LIVE-CODE] [LIVE-DB] **(Phase 0D - Orders, Shipping and GST / Pending/blocked)** Configurable checkout delivery fees support PIN-prefix zones and a free-delivery subtotal threshold; migration `039` is applied, while live carrier zones remain provider configuration.

- ✅ [LIVE-DB] **(Phase 0E - Seller and Admin Controls / Pending)** Support tickets migration `014-support-tickets.sql` is registered and its production schema check passes.

- ✅ [LIVE-DB] **(Phase 0E - Seller and Admin Controls / Pending)** Page content migration `019-site-page-content.sql` is registered and its production schema check passes.

- ✅ [LIVE-DB] **(Phase 0E - Seller and Admin Controls / Pending)** Customer notification migration `020-customer-notification-preferences.sql` is registered and its production schema check passes.

- ✅ [LIVE-DB] **(Phase 0E - Seller and Admin Controls / Pending)** Public page seed migrations `022`-`025` are registered and their production schema checks pass.

- ✅ [LIVE-DB] **(Phase 0E - Seller and Admin Controls / Pending)** CMS public-page expansion migration `029-cms-public-page-expansion.sql` is registered and its production schema check passes.

- ✅ [DONE] [LIVE-CODE] **(Phase 1 - Marketplace Operations / Priority 1)** Approved seller returns expose pickup scheduling, tracking ID, pickup note and picked-up/received status fields; provider-generated physical pickup remains blocked by courier credentials.

- ✅ [DONE] [LIVE-CODE] **(Phase 1 - Marketplace Operations / Priority 1)** Seller payout schedule preferences are configurable for enabled/disabled state, minimum amount and preferred monthly day; automatic provider execution remains blocked by payout-provider credentials and scheduling infrastructure.

## PUSHED

- ✅ [PUSHED] **(Phase 0A - Security and Authentication / Completed)** Separate customer, seller and admin login portals.

- ✅ [PUSHED] **(Phase 0A - Security and Authentication / Completed)** Separate portal session cookies:
  - Customer: server-configured session name
  - Seller: `AE_SELLER_SESSION`
  - Admin: `AE_ADMIN_SESSION`

- ✅ [PUSHED] **(Phase 0A - Security and Authentication / Completed)** Role-scoped login candidate selection.

- ✅ [PUSHED] **(Phase 0A - Security and Authentication / Completed)** Portal-scoped OTP and password recovery.

- ✅ [PUSHED] **(Phase 0A - Security and Authentication / Completed)** Password reset and auth-version session revocation.

- ✅ [PUSHED] **(Phase 0A - Security and Authentication / Completed)** 30-minute inactivity session timeout.

- ✅ [PUSHED] **(Phase 0A - Security and Authentication / Completed)** Password strength enforcement.

- ✅ [PUSHED] **(Phase 0A - Security and Authentication / Completed)** Persistent login rate-limit code.

- ✅ [PUSHED] **(Phase 0A - Security and Authentication / Completed)** Admin TOTP 2FA and recovery codes.

- ✅ [PUSHED] **(Phase 0A - Security and Authentication / Completed)** Registration CAPTCHA.

- ✅ [PUSHED] **(Phase 0A - Security and Authentication / Completed)** Optional authenticator 2FA for customer, seller, and all administrative/staff roles; Account → Security can enable it with a locally generated QR code or disable it after code verification. No new migration is needed; it reuses migration `018`.

- ✅ [PUSHED] **(Phase 0A - Security and Authentication / Completed)** CSRF protection on critical forms.

- ✅ [PUSHED] **(Phase 0A - Security and Authentication / Completed)** Secure cookies: Secure, HttpOnly and SameSite=Strict.

- ✅ [PUSHED] **(Phase 0A - Security and Authentication / Completed)** Persistent audit trail and audit log view.

- ✅ [PUSHED] **(Phase 0A - Security and Authentication / Completed)** Indian mobile normalization for login, OTP and profile.

- ✅ [PUSHED] **(Phase 0A - Security and Authentication / Completed)** Role-scoped migration file `026-role-scoped-login-identities.sql`.

- ✅ [PUSHED] **(Phase 0B - Catalog, Product Data and Inventory / Completed)** Database-backed products and approved/seller status handling.

- ✅ [PUSHED] **(Phase 0B - Catalog, Product Data and Inventory / Completed)** 22 grocery categories.

- ✅ [PUSHED] **(Phase 0B - Catalog, Product Data and Inventory / Completed)** Master catalog management.

- ✅ [PUSHED] **(Phase 0B - Catalog, Product Data and Inventory / Completed)** Seller product create/edit and image upload.

- ✅ [PUSHED] **(Phase 0B - Catalog, Product Data and Inventory / Completed)** Product URL import.

- ✅ [PUSHED] **(Phase 0B - Catalog, Product Data and Inventory / Completed)** Seller Excel `.xlsx` import.

- ✅ [PUSHED] **(Phase 0B - Catalog, Product Data and Inventory / Completed)** MRP validation.

- ✅ [PUSHED] **(Phase 0B - Catalog, Product Data and Inventory / Completed)** SKU uniqueness by seller.

- ✅ [PUSHED] **(Phase 0B - Catalog, Product Data and Inventory / Completed)** HSN, manufacturing date, expiry date, batch number and country-of-origin fields.

- ✅ [PUSHED] **(Phase 0B - Catalog, Product Data and Inventory / Completed)** Shelf-life status: expired, expiring, healthy and unknown.

- ✅ [PUSHED] **(Phase 0B - Catalog, Product Data and Inventory / Completed)** Barcode field and barcode duplicate protection.

- ✅ [PUSHED] **(Phase 0B - Catalog, Product Data and Inventory / Completed)** Product image gallery JSON, thumbnails and gallery switching.

- ✅ [PUSHED] **(Phase 0B - Catalog, Product Data and Inventory / Completed)** Multiple image URLs with primary-image fallback.

- ✅ [PUSHED] **(Phase 0B - Catalog, Product Data and Inventory / Completed)** Related products by category, excluding current product.

- ✅ [PUSHED] **(Phase 0B - Catalog, Product Data and Inventory / Completed)** Low-stock status.

- ✅ [PUSHED] **(Phase 0B - Catalog, Product Data and Inventory / Completed)** Product and image validation.

- ✅ [PUSHED] **(Phase 0B - Catalog, Product Data and Inventory / Completed)** Master-catalog and seller listing approval workflow.

- ✅ [PUSHED] **(Phase 0B - Catalog, Product Data and Inventory / Remaining)** Seller-defined pack-size variants with separate listing, price, stock and approval; storefront options are limited to approved variants from the same seller. Migration `033` is verified applied in production.

- ✅ [PUSHED] **(Phase 0B - Catalog, Product Data and Inventory / Remaining)** Exact product search for 6–14 digit USB/Bluetooth scanner input plus browser-native camera barcode/QR scanning with explicit permission.

- ✅ [PUSHED] **(Phase 0B - Catalog, Product Data and Inventory / Remaining)** Seller-provided ingredients, allergen details, and storage instructions can be entered during product create/edit and reviewed in Admin moderation; product detail pages label them unverified. Migration `036` is verified applied in production.

- ✅ [PUSHED] **(Phase 0B - Catalog, Product Data and Inventory / Remaining)** Product-specific SEO metadata, Product schema and breadcrumb schema.

- ✅ [PUSHED] **(Phase 0B - Catalog, Product Data and Inventory / Remaining)** Optional seller-entered nutrition facts with per-100 g/ml or per-serving basis; migration `031` passes the production schema check.

- ✅ [PUSHED] **(Phase 0B - Catalog, Product Data and Inventory / Remaining)** Uploaded product photos generate smaller WebP variants and responsive `srcset` candidates for product cards, product detail, wishlist and cart; CDN delivery remains planned.

- ✅ [PUSHED] **(Phase 0B - Catalog, Product Data and Inventory / Remaining)** Expired products are blocked from cart and checkout.

- ✅ [PUSHED] **(Phase 0B - Catalog, Product Data and Inventory / Remaining)** Slow-stock review suggestions for approved stocked products with no paid, delivered sales in 90 days; nothing is removed automatically.

- ✅ [PUSHED] **(Phase 0B - Catalog, Product Data and Inventory / Remaining)** Seller inventory cycle counts update stock under a row lock and retain previous/count values, actor and reason; migration `034` is verified applied in production.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Completed)** Database-backed shop search.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Completed)** Category, seller, price and sort filters.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Completed)** Filter state in URL.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Completed)** Fuzzy-style term and sound-like search fallback.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Completed)** Approved-product autocomplete datalist.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Completed)** Mobile-responsive layout.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Completed)** Mobile category disclosure.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Completed)** Wishlist.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Completed)** Share saved product names and HTTPS links through WhatsApp.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Completed)** Multiple delivery addresses.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Completed)** Cart quantity controls and stock validation.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Completed)** Persistent cart code.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Completed)** Same-category, in-stock cart alternatives for unavailable items; customer confirmation required to add.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Completed)** Coupon support.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Completed)** COD checkout.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Completed)** Cashfree sandbox integration.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Completed)** Delivery address/PIN/time-slot selection.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Completed)** Inventory reservation at checkout.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Completed)** Gift message and preferred delivery date code.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Completed)** Product reviews and verified-purchase moderation.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Completed)** PWA manifest and service-worker registration.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Completed)** One-tap reorder.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Completed)** Account/profile, notification and privacy sections.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Remaining)** Added optional Hindi/English session-persisted language selection and translated shared navigation, homepage, shop/search, product details, cart, checkout, account settings, wishlist, order history, login, registration and OTP screens.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Remaining)** Browser speech-to-text search in English or Hindi; requires a supported browser and explicit microphone permission.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Remaining)** Homepage popular products use view counts; signed-in customer recommendations use paid-order and wishlist category signals while excluding the popular products already shown.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Remaining)** Accessible, dismissible toasts for success feedback.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Remaining)** Shop filter, clear-filter and pagination navigation show accessible skeleton placeholders, respecting reduced-motion settings.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Remaining)** Generic offline navigation shell; private and account pages are never cached.

- ✅ [PUSHED] **(Phase 0D - Orders, Shipping and GST / Completed)** Customer order history and order details.

- ✅ [PUSHED] **(Phase 0D - Orders, Shipping and GST / Completed)** Shipment timeline.

- ✅ [PUSHED] **(Phase 0D - Orders, Shipping and GST / Completed)** Seller order dashboard.

- ✅ [PUSHED] **(Phase 0D - Orders, Shipping and GST / Completed)** Admin order management.

- ✅ [PUSHED] **(Phase 0D - Orders, Shipping and GST / Completed)** Guarded order status transitions.

- ✅ [PUSHED] **(Phase 0D - Orders, Shipping and GST / Completed)** Customer cancellation for eligible unpaid orders.

- ✅ [PUSHED] **(Phase 0D - Orders, Shipping and GST / Completed)** Return/refund request flow.

- ✅ [PUSHED] **(Phase 0D - Orders, Shipping and GST / Completed)** Seller return handling.

- ✅ [PUSHED] **(Phase 0D - Orders, Shipping and GST / Completed)** Printable order invoice.

- ✅ [PUSHED] **(Phase 0D - Orders, Shipping and GST / Completed)** GST-style invoice fields and CGST/SGST/IGST split.

- ✅ [PUSHED] **(Phase 0D - Orders, Shipping and GST / Completed)** SKU/HSN display on invoice items.

- ✅ [PUSHED] **(Phase 0D - Orders, Shipping and GST / Completed)** Seller GSTIN display for seller invoice.

- ✅ [PUSHED] **(Phase 0D - Orders, Shipping and GST / Completed)** Shiprocket webhook receiver and customer carrier scans; migration `013` was reported applied in the production Admin migration batch. Provider webhook configuration remains unverified.

- ✅ [PUSHED] **(Phase 0D - Orders, Shipping and GST / Completed)** Order-status email notifications.

- ✅ [PUSHED] **(Phase 0D - Orders, Shipping and GST / Completed)** Cashfree reconciliation code.

- ✅ [PUSHED] **(Phase 0D - Orders, Shipping and GST / Pending/blocked)** Optional buyer GSTIN, business name and registered address are snapshotted into orders and shown on invoices; format only is checked, not government-verified. Migration `035` is verified applied in production.

- ✅ [PUSHED] **(Phase 0D - Orders, Shipping and GST / Pending/blocked)** Printable seller-scoped packing slips include only that store's order items and delivery details; they are not carrier-issued labels.

- ✅ [PUSHED] **(Phase 0E - Seller and Admin Controls / Completed)** Seller onboarding and approval workflow.

- ✅ [PUSHED] **(Phase 0E - Seller and Admin Controls / Completed)** Seller product management.

- ✅ [PUSHED] **(Phase 0E - Seller and Admin Controls / Completed)** Seller store open/closed toggle.

- ✅ [PUSHED] **(Phase 0E - Seller and Admin Controls / Completed)** Seller payout requests and history.

- ✅ [PUSHED] **(Phase 0E - Seller and Admin Controls / Completed)** Admin payout approval.

- ✅ [PUSHED] **(Phase 0E - Seller and Admin Controls / Completed)** Seller sales CSV reports.

- ✅ [PUSHED] **(Phase 0E - Seller and Admin Controls / Completed)** Seller settlement statement CSV.

- ✅ [PUSHED] **(Phase 0E - Seller and Admin Controls / Completed)** Seller analytics dashboard.

- ✅ [PUSHED] **(Phase 0E - Seller and Admin Controls / Completed)** Admin seller/product/customer/coupon/banner controls.

- ✅ [PUSHED] **(Phase 0E - Seller and Admin Controls / Completed)** Admin return/refund queue.

- ✅ [PUSHED] **(Phase 0E - Seller and Admin Controls / Completed)** Admin commission controls.

- ✅ [PUSHED] **(Phase 0E - Seller and Admin Controls / Completed)** Admin staff role management.

- ✅ [PUSHED] **(Phase 0E - Seller and Admin Controls / Completed)** Master catalog management.

- ✅ [PUSHED] **(Phase 0E - Seller and Admin Controls / Completed)** Page Content CMS for public text and images.

- ✅ [PUSHED] **(Phase 0E - Seller and Admin Controls / Completed)** CMS support for Home, Shop, Support, Image Credits and policy pages.

- ✅ [PUSHED] **(Phase 0E - Seller and Admin Controls / Completed)** Move up/down page-block controls.

- ✅ [PUSHED] **(Phase 0E - Seller and Admin Controls / Completed)** Nested Admin sidebar sections:
  - Dashboard
  - Catalog
  - Sellers
  - Orders & Support
  - Customers & Marketing
  - Staff & Settings

- ✅ [PUSHED] **(Phase 0E - Seller and Admin Controls / Completed)** Role/capability checks for nested Admin leaves.

- ✅ [PUSHED] **(Phase 0E - Seller and Admin Controls / Completed)** Nested navigation covers all currently available Admin tabs.

- ✅ [PUSHED] **(Phase 0E - Seller and Admin Controls / Completed)** Top Admin staff page displays the configured permission matrix for each role; this documents role-level capabilities, not per-user overrides.

- ✅ [PUSHED] **(Phase 0E - Seller and Admin Controls / Remaining)** Product duplicate review groups cross-seller listings by name, category, brand and unit after case and whitespace normalization; the review table shows brand and unit for context. Candidates remain advisory for human review only; no listing is automatically rejected or suspended. Code is in `01ef492`/`a9e20c5`; Hindi unit label is in `4d31b24`. Authenticated Admin UI behavior was not runtime-verified.

- ✅ [PUSHED] **(Phase 0E - Seller and Admin Controls / Completed)** Support tickets can optionally link to the requester's own order; the order number appears in customer and staff views. Corrected migration `032` is verified applied in production.

- ✅ [PUSHED] **(Phase 0E - Seller and Admin Controls / Completed)** Stop the Admin migration batch immediately on the first unreadable or failed migration.

- ✅ [PUSHED] **(Phase 0E - Seller and Admin Controls / Completed)** Block migration batches when existing tables, columns or indexes indicate a partial schema; require manual review first.

- ✅ [PUSHED] **(Phase 1 - Marketplace Operations / Priority 1)** Low-stock replenishment suggestions based on paid, delivered 30-day sales, with a 14-day coverage estimate; stock is not changed automatically.

- ✅ [PUSHED] **(Phase 1 - Marketplace Operations / Priority 1)** Informational 24-hour dispatch due/overdue indicator for un-dispatched orders; automated late-dispatch scoring remains planned.

- ✅ [PUSHED] **(Phase 1 - Marketplace Operations / Priority 1)** Editable Hindi/English canned support reply drafts; sending still requires staff confirmation.

- ✅ [PUSHED] **(Phase 1 - Marketplace Operations / Priority 1)** 24-hour first-response SLA tracking and human support-staff assignment; migration `030` was reported applied in the production Admin migration batch.

- ✅ [PUSHED] **(Phase 0E - Seller and Admin Controls / Remaining)** Contact page provides a WhatsApp deep link to the configured business phone with a prefilled support message; no WhatsApp API messaging integration is configured.

- ✅ [PUSHED] **(Phase 0C - Customer Storefront and Search / Remaining)** Hide placeholder product images in storefront and cart views.

- ✅ [PUSHED] **(Phase 2 - Scale and Personalization)** Customer-only homepage recommendations use paid-order and wishlist category interest; only currently approved products and sellers are shown.

- ✅ [PUSHED] **(Phase 0B - Catalog, Product Data and Inventory / Remaining)** Seller product create/edit persists optional brand names, prefills them from selected master-catalog items, and suggests existing seller/catalog brands; a separate Admin-managed brand registry remains planned.

## DONE

- ✅ [DONE] **(Phase 0A - Security and Authentication / Completed)** Login email/mobile uniqueness by portal is applied to production database `u806999427_sarukh`.

- ✅ [DONE] **(Phase 0B - Catalog, Product Data and Inventory / Remaining)** Seller image uploads are converted to WebP and resized to at most 1200 px.

- ✅ [DONE] **(Phase 0B - Catalog, Product Data and Inventory / Remaining)** Seller dashboard ranks the top 10 approved products by paid, delivered 90-day unit sales and value; ranking is informational and does not change stock or listings.

- ✅ [DONE] **(Phase 0B - Catalog, Product Data and Inventory / Remaining)** Seller Excel import has a separate stock-update mode that matches approved seller SKUs, records each change in cycle-count history, and rolls back the full batch if any SKU is missing or unapproved.

- ✅ [DONE] **(Phase 0B - Catalog, Product Data and Inventory / Remaining)** Demand-based restock suggestions flag approved SKUs below 14 days of coverage from paid, delivered 30-day sales; the seller reviews suggestions and stock is never changed automatically.

- ✅ [DONE] **(Phase 0B - Catalog, Product Data and Inventory / Remaining)** Checkout rechecks stock inside database row locks; Redis is not currently required.

---

- ✅ [DONE] **(Phase 0C - Customer Storefront and Search / Remaining)** Extended Hindi/English localization to seller registration and dashboard, including products and nutrition/ingredient fields, coupons, inventory suggestions, analytics, store/bank profiles, orders, returns, payouts and action feedback. Admin and policy content remains planned.

- ✅ [DONE] **(Phase 0C - Customer Storefront and Search / Remaining)** Localized the Admin dashboard sidebar, tab labels, overview metrics, quick actions, product forms/filters/moderation, seller-application actions, seller bank viewer, customer/review moderation, order management, Cashfree reconciliation, master-catalog import/forms/workbook preview, homepage banners, staff management and permission audit, support-ticket UI, Page Content CMS, OTP/provider settings, database migration controls, audit logs, returns, payouts and commissions in Hindi; other Admin management screens and policy content remain planned.

- ✅ [DONE] **(Phase 0D - Orders, Shipping and GST / Pending/blocked)** Configurable PIN-code serviceability checks support exact allowlists and PIN-prefix allowlists; provider-verified live coverage remains blocked by courier credentials.

- ✅ [DONE] **(Phase 1 - Marketplace Operations / Priority 1)** Cashfree payment reconciliation code.

- ✅ [DONE] **(Phase 1 - Marketplace Operations / Priority 1)** Coupon eligibility checks for active dates, usage limit, minimum order and seller applicability.

- ✅ [DONE] **(Phase 2 - Scale and Personalization)** Global popularity feed uses product view counts on Home and the Shop popular sort.

- ✅ [DONE] **(Phase 0D - Orders, Shipping and GST / Pending/blocked)** HSN-prefix GST configuration is supported through protected `GST_TAX_RATES_JSON` environment settings. Checkout previews and order snapshots apply verified configured rates after coupon allocation and invoice tax breakdown remains CGST/SGST or IGST based on seller/buyer state. Missing configuration or unmatched HSN produces zero local tax; no rates were invented and provider e-invoice/e-way-bill integration remains pending.

## LOCAL

- No local-only application features are currently recorded.

## MIGRATION

- Migration `040` and the new local migration `041` have not been applied; migrations `011`-`039` remain registered and schema-verified in production. Hostinger shows automated daily backups enabled and a latest backup timestamp of `2027-01-01 04:13`; restore history shows successful restores only for `uniweb.co.in`, not `alienterprise.co.in`. Keep `040`/`041` pending until this site's backup restoration and migration-specific schema checks are verified.

## BLOCKED

- [BLOCKED] **(Phase 0D - Orders, Shipping and GST / Pending/blocked)** Live Cashfree verification and webhooks require provider configuration and successful production transaction checks.

- ✅ [PUSHED] [PARTIAL] **(Phase 0D - Orders, Shipping and GST / Pending/blocked)** Seller quote-only Shiprocket serviceability integration authenticates with server environment credentials and requests read-only courier rates for that seller's unshipped order. It never creates an order, assigns an AWB, books pickup or charges the wallet. Live quotes remain disabled until Shiprocket API-user credentials and registered pickup PIN are configured; AWB/label/pickup automation remains unimplemented.

## USER-DIRECTED

- No feature entries in the current inventory.

## PLANNED

- [PLANNED] **(Phase 0A - Security and Authentication / Pending)** Real SMS provider activation.

- [PLANNED] **(Phase 0A - Security and Authentication / Pending)** Real email provider verification.

- [PLANNED] **(Phase 0A - Security and Authentication / Pending)** Customer account deletion runtime verification.

- [PLANNED] **(Phase 0A - Security and Authentication / Pending)** Permanent account deletion policy, legal-retention rules and support-contact workflow.

---

- [PLANNED] **(Phase 0B - Catalog, Product Data and Inventory / Remaining)** Automated slow-SKU removal; the live advisory review uses a 15-units/week threshold and makes no listing or stock changes.

- [PLANNED] **(Phase 0B - Catalog, Product Data and Inventory / Remaining)** FEFO checkout allocation across multiple inventory lots, including lot-specific stock restoration when orders are canceled or reservations expire.

- [PLANNED] **(Phase 0B - Catalog, Product Data and Inventory / Remaining)** Inventory transfer between sellers, stores or warehouses.

- [PLANNED] **(Phase 0B - Catalog, Product Data and Inventory / Remaining)** Admin-managed category mappings; editable per-category attribute templates are implemented locally and still need migration validation/application before runtime use.

- [PLANNED] **(Phase 0C - Customer Storefront and Search / Remaining)** Image/barcode search.

- [PLANNED] **(Phase 0C - Customer Storefront and Search / Remaining)** UPI/cards/netbanking live payment verification.

---

- [PLANNED] **(Phase 0D - Orders, Shipping and GST / Pending/blocked)** GST e-invoice/e-way bill integration where required.

- [PLANNED] **(Phase 0D - Orders, Shipping and GST / Pending/blocked)** Seller-wise invoice aggregation for split sellers.

- [PLANNED] **(Phase 0D - Orders, Shipping and GST / Pending/blocked)** Shipping fee by zone/distance.

- [PLANNED] **(Phase 0D - Orders, Shipping and GST / Pending/blocked)** Carrier-issued dispatch label integration.

- [PLANNED] **(Phase 0D - Orders, Shipping and GST / Pending/blocked)** Courier selection and fallback.

- [PLANNED] **(Phase 0D - Orders, Shipping and GST / Pending/blocked)** Live rider tracking map and dynamic ETA.

- [PLANNED] **(Phase 0D - Orders, Shipping and GST / Pending/blocked)** Delivery ePOD photo/signature/OTP.

- [PLANNED] **(Phase 0D - Orders, Shipping and GST / Pending/blocked)** COD collection and handover.

- [PLANNED] **(Phase 0D - Orders, Shipping and GST / Pending/blocked)** WhatsApp/SMS order events.

---

- [PLANNED] **(Phase 0E - Seller and Admin Controls / Pending)** Live operations map.

- [PLANNED] **(Phase 0E - Seller and Admin Controls / Pending)** Provider-side refunds and a full dispute-resolution workflow beyond the deployed ticket triage/reply/resolve queue.

- [PLANNED] **(Phase 0E - Seller and Admin Controls / Pending)** Tax-rate configuration and checkout/invoice application; PIN-prefix delivery-fee zones are implemented through migration `039`.

- [PLANNED] **(Phase 0E - Seller and Admin Controls / Pending)** Brand/category tree management.

- [PLANNED] **(Phase 0E - Seller and Admin Controls / Pending)** Seller KYC document upload/review.

- [PLANNED] **(Phase 0E - Seller and Admin Controls / Pending)** Seller PAN/GST/FSSAI status tracker.

- [PLANNED] **(Phase 0E - Seller and Admin Controls / Pending)** Bank account re-verification on change.

- [PLANNED] **(Phase 0E - Seller and Admin Controls / Pending)** Fraud review queue.

- [PLANNED] **(Phase 0E - Seller and Admin Controls / Pending)** Dark-store and zone management.

---

- [PLANNED] **(Phase 1 - Marketplace Operations / Priority 1)** Smart order routing to eligible seller/warehouse.

- [PLANNED] **(Phase 1 - Marketplace Operations / Priority 1)** Courier selection and fallback.

- [PLANNED] **(Phase 1 - Marketplace Operations / Priority 1)** Carrier-generated return-pickup booking; seller pickup scheduling and status tracking are implemented, but courier credentials/provider setup are not verified.

- [PLANNED] **(Phase 1 - Marketplace Operations / Priority 1)** Scheduled seller payouts.

- [PLANNED] **(Phase 1 - Marketplace Operations / Priority 1)** Unified payment settlement ledger.

- [PLANNED] **(Phase 1 - Marketplace Operations / Priority 1)** Geo-fenced offers.

- [PLANNED] **(Phase 1 - Marketplace Operations / Priority 1)** WhatsApp catalog/order integration.

- [PLANNED] **(Phase 1 - Marketplace Operations / Priority 1)** Push/SMS/WhatsApp notifications.

- [PLANNED] **(Phase 1 - Marketplace Operations / Delivery Operations)** Rider login and shift management.

- [PLANNED] **(Phase 1 - Marketplace Operations / Delivery Operations)** Rider accept/reject reason.

- [PLANNED] **(Phase 1 - Marketplace Operations / Delivery Operations)** Rider route and multi-stop sequence.

- [PLANNED] **(Phase 1 - Marketplace Operations / Delivery Operations)** Pickup confirmation with barcode/OTP.

- [PLANNED] **(Phase 1 - Marketplace Operations / Delivery Operations)** Delivery proof photo/OTP/signature and geo-tag.

- [PLANNED] **(Phase 1 - Marketplace Operations / Delivery Operations)** Cash collection and handover.

- [PLANNED] **(Phase 1 - Marketplace Operations / Delivery Operations)** Rider earnings and incentives.

- [PLANNED] **(Phase 1 - Marketplace Operations / Delivery Operations)** Dispatcher live board.

- [PLANNED] **(Phase 1 - Marketplace Operations / Delivery Operations)** Manual assign/reassign with audit.

- [PLANNED] **(Phase 1 - Marketplace Operations / Delivery Operations)** Auto-dispatch algorithm.

- [PLANNED] **(Phase 1 - Marketplace Operations / Delivery Operations)** SLA timers and breach alerts.

---

- [PLANNED] **(Phase 2 - Scale and Personalization)** Product bundles and subscriptions.

- [PLANNED] **(Phase 2 - Scale and Personalization)** Loyalty points and wallet ledger.

- [PLANNED] **(Phase 2 - Scale and Personalization)** Referral rewards and cashback rules.

- [PLANNED] **(Phase 2 - Scale and Personalization)** Seller promotions and sponsored listings.

- [PLANNED] **(Phase 2 - Scale and Personalization)** Subscription auto-repeat.

- [PLANNED] **(Phase 2 - Scale and Personalization)** Society/group bulk ordering.

- [PLANNED] **(Phase 2 - Scale and Personalization)** Price/inventory forecasting.

- [PLANNED] **(Phase 2 - Scale and Personalization)** Seller performance score/badges.

- [PLANNED] **(Phase 2 - Scale and Personalization)** Pick-ready time prediction.

- [PLANNED] **(Phase 2 - Scale and Personalization)** Dynamic delivery fee.

- [PLANNED] **(Phase 2 - Scale and Personalization)** Platform/seller/tax settlement split.

- [PLANNED] **(Phase 2 - Scale and Personalization)** Escrow-style hold for high-risk orders.

- [PLANNED] **(Phase 2 - Scale and Personalization)** AI first-response with human escalation.

- [PLANNED] **(Phase 2 - Scale and Personalization)** Multi-city/multi-warehouse routing.

- [PLANNED] **(Phase 2 - Scale and Personalization)** White-label storefront.

- [PLANNED] **(Phase 2 - Scale and Personalization)** Multi-language chatbot.

- [PLANNED] **(Phase 2 - Scale and Personalization)** Same-day regional delivery.

- [PLANNED] **(Phase 2 - Scale and Personalization)** Autonomous delivery experiments.

---

## Reference details

**Phase 0A - Security and Authentication / Admin identity request**
- Requested Admin login identifier: `startelecom620@gmail.com`
- Requested Admin mobile: `+919027225010`
- Do not hard-code these values in source.
- Update through the authenticated Admin profile/account flow after exact account verification.

# Deployment and Database Rollout History

The current feature status is listed above; this section is the chronological deployment record.

## User-directed production release — 2026-12-31 15:47 +05:30

- [USER-DIRECTED] The user explicitly requested production deployment of the pushed marketplace changes.
- ✅ [PUSHED] Commit `ece4ea4` (`Add account safeguards and delivery-zone management`) is on GitHub `main`; the PHP checks workflow passed for this commit.
- ✅ [LIVE-CODE] The 12 application/migration files from `ece4ea4` were deployed by SSH/SFTP to `domains/alienterprise.co.in/public_html`. Read-back SHA-256 checks matched all 12 local files, and PHP syntax checks passed for all 11 deployed PHP files.
- ✅ [LIVE-CODE] Production routes `/`, `/contact`, `/admin/login`, and `/sw.js` returned HTTP 200 after deployment.
- ✅ [LIVE-DB] A read-only production audit confirmed migrations `011`–`039` are all registered and all 29 migration-specific schema checks pass; none are pending or partial. This supersedes older pending notes below.
- ✅ [DONE] Read-only `Book1.xlsx` inventory: 130 numbered function rows; the workbook labels 91 `Implemented`, 24 `Partial`, and 15 `Pending`. Those workbook labels are not deployment verification, and the original workbook was not modified.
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
- ✅ [DONE] At the time of this historical 2026-12-29 check, schema-dependent changes had not been migrated; the 2026-12-31 audit above supersedes that pending state.
- [BLOCKED] No certificate-valid FTP hostname or migration scope was supplied; the safe default is no database migration and no upload until FTPS can verify the server identity.

## Git handoff — 2026-12-29 20:59 +05:30

- ✅ [PUSHED] Application code, migration files, tests and notebook changes pushed to GitHub `main` as `ca732d3` (`Add marketplace operations and catalog features`); local `main` and `origin/main` are synchronized.
- ✅ [DONE] `Book1.xlsx` was intentionally excluded from the application-code push.
- [USER-DIRECTED] The user triggers Hostinger Git deployment manually; no Hostinger deployment was performed by the assistant.

## Migration 032 failure and local reproduction — 2026-12-29

- [USER-DIRECTED] The user ran the Admin migration batch in production. The Admin screen showed 21 applied and 4 pending; `032-support-ticket-order-link.sql` failed, while `033`–`035` remained pending. The successful batch included `013`, `030` and `031`.
- ✅ [DONE] Reproduced the reported foreign-key error on an isolated local MariaDB 12.3 instance using only minimal synthetic tables: `orders.id INT UNSIGNED` versus migration column `order_id BIGINT UNSIGNED` produced MySQL error 1005.
- ✅ [DONE] Verified the failed ALTER left no `support_tickets.order_id` column in the local reproduction. Changing the migration column to `INT UNSIGNED` then applied successfully and created `int(10) unsigned`.
- ✅ [PUSHED] Migration `032` now uses `INT UNSIGNED`, matching `orders.id`; the focused support-ticket test guards this type. Fix pushed as `867030e`. No production database was accessed or changed by the assistant at that time.
- ✅ [LIVE-DB] The corrected migration `032` was later registered and passed its production schema check in the 2026-12-31 audit.

## Git handoff — 2026-12-29

- ✅ [PUSHED] Optional authenticator 2FA across customer, seller and administrative roles was pushed to GitHub `main` as `304125a`; no deployment or database migration was run.
- ✅ [PUSHED] Seller-provided product attributes were pushed to GitHub `main` as `bde8d2e`; migration `036` was pending at that time and was later verified applied in the 2026-12-31 audit.
- ✅ [PUSHED] Cache invalidation for the product-attribute stylesheet was pushed as `3e260ed` with CSS URL version `20261229-9` and service-worker cache `v3`.

## Completed

- ✅ [DONE] Migration 026 local restore/test and production rollout.
- ✅ [DONE] Production database identified as `u806999427_sarukh`.
- ✅ [DONE] Live Super Admin login identifiers corrected to the user's requested email and mobile; both password login methods were verified in the browser.
- ✅ [DONE] GitHub `main` pushed and Actions passed.
- ✅ [LIVE-CODE] 2026-12-29 23:17 live check: homepage, `/login`, `/seller/login`, and `/admin/login` return HTTP 200. Live HTML references CSS `20261229-9`; that asset contains `.product-attributes`; `/sw.js` serves cache `alien-enterprise-static-v3`; JS `20261229-4` contains authenticator QR behavior. At that historical check, authenticated dashboard behavior and production migration `036` had not been verified; migration `036` was later schema-verified in the 2026-12-31 audit.
- ✅ [LIVE-CODE] Separate cookies confirmed.
- ✅ [DONE] Migration `037-return-pickup-workflow.sql` applied to production `u806999427_sarukh`; four pickup columns verified.
- ✅ [DONE] Migration `038-seller-payout-schedule.sql` applied to production `u806999427_sarukh`; three payout-schedule columns verified.
- ✅ [LIVE-CODE] Admin and seller dashboard responses now use `no-store, private`; service-worker static cache advanced to `v5` to prevent stale option panels.
- ✅ [DONE] Admin nested menu sections now remain open by default so new Catalog, Seller, Orders, Marketing and Staff options are directly visible.
- ✅ [DONE] Support inbox now uses a full-width inbox-only layout when no ticket is selected, and PHP/database sessions use Asia/Kolkata local time.
- ✅ [LIVE-CODE] Support filter buttons now use text-width wrapping controls and the live inbox layout is full-width with no empty second grid column.

## Migration audit — 2026-12-31

- ✅ [LIVE-DB] Production migration registry and migration-specific schema checks agree: all 29 migrations `011`–`039` are applied, with zero pending or partial migrations.

## Deployment conditions

- No migration without a verified restorable backup.
- Apply one migration at a time.
- Run post-migration column/index/row checks.
- Test one customer, one seller and one admin account.
- Verify logout/login isolation.
- Verify live assets and cache key.
- Commit/push only after local changes are complete.

---

# Local Coding Batch History

## Local commits already pushed

- `ce9d4e9` Secure customer account deletion.
- `7ccdaec` Product compliance fields.
- `9be3f61` Barcode support.
- `1937f34` Shelf-life alerts.
- `07f0625` Product image galleries.
- `2746427` Fuzzy shop search.
- `3f7a6fd` Related products.
- `c6be2a0` Admin database migration controls.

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
