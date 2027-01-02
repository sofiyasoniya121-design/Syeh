# Alien Enterprise Marketplace

PHP and MySQL marketplace for customers, sellers, and administrators. Requires PHP 8.0+, PDO MySQL, and MySQL 8.0 or compatible MariaDB.

## Configuration and deployment

Keep database and provider credentials in the hosting environment, never in the repository. For an existing installation, take and verify a restorable database backup before applying reviewed migrations. Do not deploy schema-dependent payment features before their migration has been applied.

The site serves generated minified CSS and JavaScript files. With Node.js 22 or newer, run `npm ci` and `npm run build:assets` after changing files under `assets/css` or `assets/js`, then commit the regenerated `.min` files with the sources. CI verifies that generated assets are current.

GST rates are optional and must be supplied through the protected server environment as `GST_TAX_RATES_JSON`, for example `{"1001":5,"1000":18,"999999":0}`. Keys are numeric HSN prefixes and values are GST percentages. No tax is invented if the setting is missing or an HSN is not matched; configured rates are applied to checkout taxable lines after proportional coupon allocation and stored in the order tax snapshot.

Seller courier-rate quotes use Shiprocket's read-only serviceability endpoint only. Configure `SHIPROCKET_API_EMAIL`, `SHIPROCKET_API_PASSWORD`, and `SHIPROCKET_PICKUP_POSTCODE` in the protected server environment, using a Shiprocket API user restricted to the Courier module and a pickup PIN registered in that account. Quotes do not create orders, assign AWBs, request pickup, or charge the Shiprocket wallet. Do not share API credentials in chat or source control.

For an isolated subdomain, set the web-server variable `APP_ENV_FILE` to the environment file path relative to the application root (for example, `.env`). When this override is set, the application does not fall back to the legacy environment file path. Protect the file from web access with the site's server rules.

Cashfree is sandbox-only in this source. Before enabling payment transactions on an existing database, apply `bug-fix/migrations/011-cashfree-payment-transactions.sql` after the existing order schema is present. The migration stores provider transaction IDs, status, amount, currency, payment group, capture state, and timestamps; it does not store card details. The application must be configured with sandbox credentials and a non-production return URL.

New public signups must verify their account with an OTP before password login. Apply `bug-fix/migrations/012-signup-otp-verification.sql` before deploying this behavior; existing accounts remain verified by default. Email is used until SMS is configured and selected for OTP delivery, after which new signups are verified by SMS. Password login and OTP-only login remain separate options.

The authenticated customer/seller support inbox requires `bug-fix/migrations/014-support-tickets.sql`. Review the migration and take a verified backup before applying it to an existing database. Staff ticket access is restricted to Admin/Super Admin and the Manager support capability.

Checkout gift messages and preferred delivery dates require `bug-fix/migrations/021-order-delivery-preferences.sql`. Take and verify a restorable database backup before applying it; checkout without preferences remains available until the migration is applied.

The Admin Page Content tool manages safe text and image blocks for the home page, account sign-in/registration/recovery, seller registration, About, Contact, and public policy pages. Blocks can be edited, hidden, moved up or down, or removed; HTML, authentication rules, and application behavior are not editable there. Apply database migrations in order: `019-site-page-content.sql` creates the content table, and migrations `022-home-page-content.sql` through `025-password-recovery-content.sql` seed the added page blocks.

Run the focused PHP validation checks with:

```powershell
php tests\CashfreePaymentRecordsTest.php
php tests\RegistrationOtpVerificationTest.php
php tests\SupportTicketAccessTest.php
```

Database-backed migration and authenticated checkout tests require a separate staging database and authorized test accounts. Do not run these tests against production.
