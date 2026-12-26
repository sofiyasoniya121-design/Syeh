# Marketplace Roadmap

Updated: 2026-12-26

## User-approved direction

Build toward a trustworthy, automated marketplace for customers, sellers/vendors, administrators, and platform operations. This is a phased roadmap, not a request to implement every feature in one release or a promise of parity with Amazon, Flipkart, or Meesho.

## P0 — Launch essentials

### Customer

- Fast, mobile-friendly experience with Hindi and regional-language support.
- Strong product search and filters; accurate product details and photos.
- Verified reviews, wishlist, and multiple delivery addresses.
- UPI, cards, and cash on delivery, with order tracking.
- Clear cancellation, return, and refund status.
- Customer support through tickets and/or WhatsApp.

### Seller/vendor

- Simple onboarding and applicable KYC, GST, and FSSAI checks.
- Bulk Excel import, product variants, and price/inventory updates.
- Order dashboard, shipping labels and pickup, and return handling.
- Transparent fees, settlement statements, and sales reports.

### Admin

- Role-based permissions, seller/product approval, and fraud/dispute review.
- Commission and payout controls; refund management.
- Audit log, customer/seller support inbox, and banner/category controls.
- Sales and returns dashboard.

### Marketplace platform

- Inventory reservation to prevent overselling.
- Order-status notifications and payment reconciliation.
- GST invoices and shipping-serviceability checks.
- Backups, security, privacy, and consumer-protection compliance.

## P1 — Automate marketplace operations

- Route orders to the best eligible seller/warehouse.
- Low-stock alerts and replenishment suggestions.
- Select couriers using cost and delivery promise; automate tracking and delay alerts.
- Seller SLA and late-dispatch scoring.
- Return pickup/refund workflow and scheduled seller payouts.
- Coupon eligibility checks.
- Detect duplicate/fake listings and suspicious orders.
- Every automation must provide an admin override, an error queue, and an audit trail; failures must not silently damage orders or refunds.

## P2 — Scale features

- Personalized recommendations, bundles/subscriptions, loyalty points, and referrals.
- Seller ads/promoted listings and seller APIs/integrations.
- Price and inventory forecasting.
- Multilingual support chatbot.
- Wholesale/B2B buying and regional same-day delivery.
- Keep AI as decision support/moderation assistance initially; use human review for consequential decisions such as prices, refunds, and account bans.

## Differentiation and rollout principle

Start with a focused region or category. Win trust with local sellers, verified products, regional-language support, transparent seller charges, and dependable delivery. Prioritize supply and service quality over copying a large marketplace's feature count.

Roll out in order: **P0 → P1 → P2**. Establish genuine inventory and reliable customer/seller operations before scaling automation.

## Work started

- Customer/seller support tickets and an Admin/Manager support inbox were committed as `e81e661` and pushed to `origin/main`; GitHub Actions run `51974724355` passed. The live `/support` route redirects unauthenticated visitors to `/login`, and the support stylesheet is served. Authenticated ticket workflows remain unverified because the required migration has not been applied.
- The support feature depends on `bug-fix/migrations/014-support-tickets.sql`. Apply only after reviewing it and taking a verified, restorable database backup. The available desktop environment file points to a local database, which is not running; no production database change was made.
- Seller sales CSV reports are implemented for approved sellers. Reports are scoped to the seller, limited to 366 days, omit customer contact/address data, and neutralize spreadsheet formulas. The date-validation and CSV-safety tests pass; the database-backed download has not been runtime-tested because no local/staging database is available.
- Product-related and Shiprocket work remains explicitly outside this roadmap implementation batch.
