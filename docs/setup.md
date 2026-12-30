# Installation and development

See the [Windows/XAMPP guide](windows-xampp.md) for local Windows setup and the [documentation index](index.md) for current workflows.

Current product intake, pooled color stock and the existing-database upgrade are documented in the [simplified store workflow](simplified-store-workflow.md). Older phase sections below are implementation history.

## Requirements

- PHP 8.3+ with mysqli, mbstring, intl, zip, openssl, required Laravel extensions and pdo_mysql (Laravel/Filament's internal connection only).
- MySQL 8.4 LTS (not MariaDB), Composer 2, Node.js 22.
- Installer DB account with permission to create the selected schema, tables, indexes and constraints, and insert seed rows. Use a separate least-privilege runtime DB account in production.

## Initialize

From the repository root:

```sh
composer install
cp .env.example .env
# Fill DB_DATABASE, DB_USERNAME and DB_PASSWORD in .env.
php db.php
php artisan key:generate
npm install
npm run build
php artisan project1:create-admin
php artisan serve
```

The first `php db.php` creates a database with the validated DB_DATABASE name, installs the complete SQL baseline, seeds role/permission/settings rows and, in APP_ENV=local/development/testing, inserts fictional example records. Repeating it is safe: it does not reinstall the schema or duplicate seed rows. It refuses unknown or nonempty unversioned databases and demo seeding in production. SQL DDL auto-commits; an interrupted initial installation can resume only when its existing tables match the baseline and contain no records.

For a **production or clean development database** use `php db.php --no-demo`. No administrator password is hardcoded. Create the first administrator interactively with `php artisan project1:create-admin`; enter a unique email and confirm a password of at least 12 characters with mixed case, a number, and a symbol. The command requires the seeded `super_admin` role and its `admin.access` grant, then creates the user and role assignment in one transaction.

Staff sign in with email and password at `/admin/login`. The `/admin` panel requires an active account with a password and the `admin.access` permission on the `web` guard. Seeded `super_admin`, `manager`, `warehouse_manager`, and `accountant` roles have that permission; `cashier` and `customer` do not. The built-in Filament login limits attempts and uses Laravel sessions and CSRF protection. There is no public staff registration. Customer phone/password sign-in does not verify phone ownership by SMS.

Set `APP_KEY` with `php artisan key:generate`. In production, set `APP_ENV=production`, `APP_DEBUG=false`, use HTTPS for `APP_URL`, and configure a secure session cookie with `SESSION_SECURE_COOKIE=true`; retain a suitable `SESSION_DRIVER` such as the configured database driver. The storefront is at `/`. The online cashier works at `/pos` and the offline shell is at `/pos/offline.html`. See [online POS](phase-d3.md) and [offline POS](phase-d4.md) for staff access, shifts, pairing and reconciliation. Both interfaces are implemented. Scanner, printer and actual outage verification are planned for [E1](phase-e1-checklist.md).

Without Composer installed, db.php can be run directly with the mysqli extension and environment variables set by the shell (it does not parse .env without the installed dotenv package). Example on a disposable test database:

```sh
export APP_ENV=testing DB_HOST=127.0.0.1 DB_PORT=3306
export DB_DATABASE=project1_test DB_USERNAME=your_installer_user
# Set DB_PASSWORD securely in the environment, without committing it.
php db.php --demo
php db.php --demo
php tests/database_smoke.php
vendor/bin/phpunit
```

Never expose the repository root or db.php via a web server. Configure the server document root to public/. The installer also rejects HTTP usage.

## SQL-first workflow

The reviewed baseline is `database/schema.sql`; the database creation template is `database/create.sql`. `seed-base.sql` stores required RBAC and settings, and `seed.sql` stores fictional fixtures. `db.php` uses only mysqli, no framework database driver. The agreed exception is that Laravel, Eloquent and Filament may use their standard internal PDO-based MySQL driver.

Do not run Laravel's default create-users/cache/jobs migrations over this baseline. The matching infrastructure tables are installed in SQL. Schema changes need reviewed SQL baselines and versioned upgrades for existing installations. Preserve deployed history. Use the committed Composer lockfile. The frontend currently installs with npm install. Review schema changes and include an explicit upgrade plan before applying them to an existing installation.

## Verification

GitHub Actions runs PHP syntax checks, MySQL 8.4 bootstrap twice, relational/quantity smoke tests, Composer installation, route listing and asset compilation. The test uses an isolated database and refuses production. CI also runs the existing application test suite. The consolidated [E1 checklist](phase-e1-checklist.md) covers broader verification, including concurrency, provider sandbox, offline operation and printers.

## Phase C1 catalog

Use `/admin/catalog/categories`, `/admin/catalog/brands`, and `/admin/catalog/products` with the seeded `products.manage` permission. Edit a product to manage its colors and discounts. Open **Images and variants** on a color to manage its photos, sizes, SKU, barcode, and price overrides. Categories, brands, products, and variants can be deactivated. Brand status uses a namespaced entry in the existing settings table because the brand table has no status column. Products keep their existing brand when it is deactivated. New assignments require an active brand, and products can be unbranded.

Set `CATALOG_IMAGE_DISK` to a publicly readable Laravel disk. The default is `public`; run `php artisan storage:link` for local public storage. Only the path is stored in MySQL. Image removal unlinks the catalog record. File retention and cleanup are managed separately on the disk.

A variant inherits the product base price when its override is blank. Fixed discounts must fit that base price and every override. Percentage discounts must be greater than zero and at most 100, as required by the SQL baseline. Schedules are entered in Asia/Tashkent, stored in UTC, and include the start but exclude the end. An empty end is open ended. Catalog writes lock the parent product before checking competing schedules, and lock the color before changing its primary image. Direct SQL or other writers must follow the same locking protocol because MySQL does not enforce schedule overlap.

Catalog management covers merchandising data. Inventory and sales use their own operational screens.

## Phase C2 inventory receipts

Use `/admin/inventory/stock-receipts` to view receipts or select **Record receipt**. The panel requires `admin.access` and the receipt resource requires `inventory.manage`. The seeded super admin, manager, and warehouse manager roles have both permissions. Select or add a supplier, enter a reference unique to that supplier and the receipt time in Asia/Tashkent, then enter one line per SKU with a positive whole quantity and a non-negative unit cost (up to six decimal places).

**Post receipt** immediately adds physical stock and records the receipt, its lines, and a stock movement per line in one transaction. It leaves reserved and offline allocated quantities unchanged. The new weighted average is (existing quantity × existing average + received quantity × receipt unit cost) ÷ resulting quantity, rounded half up to six decimals. The header total sums the exact line extensions and rounds half up to two decimals. Entered receipt dates are stored in UTC. Cost is calculated in posting order, including for backdated receipts.

Posted receipts are read only. The current workflow has no receipt reversal that can restore prior inventory valuation safely after subsequent movements. Receipt posting locks variants in ID order, then their inventory rows. Future stock writers must follow the same lock order.

## Phase C3 sales and guest orders

Staff with both panel access and `pos.sell` can use `/admin/sales`. In the existing seed, super admins have both permissions. Cashiers have `pos.sell` but lack admin panel access. Search by SKU, exact barcode, or product name, and record cash or a card payment already collected on an external terminal. Posting records the sale and reduces physical stock immediately. Zero-total sales have no payment row because the schema requires a positive payment amount. Current POS and Filament sale posting require an open shift. See [D3](phase-d3.md) for current cashier setup. Posted sales remain read-only.

The public catalog is at `/`, with a session-scoped guest cart at `/cart`. Checkout stores the recipient and phone on the delivery record, and does not create a user identity. Orders start pending with cash due on delivery, no payment row, and a reservation for each line. Checkout currently has no configured delivery fee calculation. Publish any delivery pricing or policy only after owner approval. Order fulfillment and customer cancellation are outside this phase.

Run Laravel's scheduler every minute (`php artisan schedule:run`) or run `php artisan project1:expire-reservations` directly. Expiry releases reserved units once, leaves physical stock intact, and preserves the order and expired reservation history. This phase leaves the order header pending after expiration. Fulfillment requires valid reservations before dispatch. Stock writes also reclaim expired reservations for the variants being posted. Availability is physical stock less reserved and offline allocated stock. Sales and checkout lock products, then variants and their inventory rows in variant ID order, consistent with the receipt workflow's variant and inventory ordering.

The server calculates prices at posting. It uses the variant override when set and applies the current product discount. Percentage discounts are rounded half up per line to cents, and fixed discounts apply per unit. The sale snapshots the current weighted average cost without changing that average. Staff should confirm the price before recording externally collected payment.

## Phase C4 customer accounts and fulfillment

Customers register or sign in at `/customer/register` and `/customer/login` with an international phone number and a password. Spaces, parentheses, and hyphens are removed before validation. A phone must include its leading plus and country code. The existing unique phone index protects against duplicate registration. Phone ownership is unverified, and there is no SMS, OTP, or password recovery flow. Staff still sign in separately at `/admin/login`.

Guest checkout remains available. Orders placed while signed in appear under `/account`. Past guest orders are not linked by phone because the number is unverified.

Staff with panel access and `orders.manage` can open `/admin/web-orders`. Confirm the pending COD order, start preparing it, mark it dispatched, and then confirm delivery and cash received. Dispatch consumes the active reservation, deducts physical stock, and snapshots the current average inventory cost. Confirming delivery records a cash payment for positive totals. Every transition records the actor and timestamp. Cancel before dispatch to release the hold without changing physical stock. If a reservation has expired, cancel and ask the customer to place a new order. Dispatched orders cannot be cancelled in this workflow.

Keep the Laravel scheduler running for reservation expiry. Confirming or preparing an order does not extend its hold. C4 uses the existing schema and installer.

## Phase C5 returns and exchanges

Use `/admin/returns` with both admin panel access and `returns.manage`. The seeded super admin and manager roles have both. Select a dispatched or completed order, enter a reason, and choose the original lines, quantities, and condition. Sellable items return to physical stock at the original outbound unit cost, using the same six-decimal weighted averaging as receipts. Unsellable items are recorded as damaged and kept out of stock. Posted records are read only.

An exchange requires a different available variant and issues one replacement per returned unit. It creates a separate linked, no-charge replacement order and stock movement. The stock workflow posts the replacement separately. [D5 settlement](phase-d5.md) records supported price differences and payouts without changing historical order totals. Pure returns from dispatched COD orders reduce the cash due at delivery by the returned share of the original net line value. The return amount fields hold this uncollected credit. Exchange quantities do not reduce the original cash due. The dispatched order remains open for settlement until delivery records the remaining cash and final return status.

The original order and its line snapshots are preserved. Posting locks the original order, then locks affected variants and inventory in ID order. The return reference protects a repeated submission, and cumulative quantities prevent returning more than was fulfilled. C5 uses the existing SQL schema and installer.

## Phase C6 management reports

Open `/admin/management-reports` with admin panel access and `reports.view`. The installer grants it to super admins, managers, and accountants through a separate one-time SQL seed. On existing installations, rerun `php db.php --no-demo` against the configured database and then run `php artisan permission:cache-reset`. The reports require no schema changes.

Date filters include both selected calendar dates in Asia/Tashkent and allow up to 366 days. Sales count fulfilled order headers by `sold_at`, including dispatched COD orders and later returned orders. Sales amounts are booked order totals after order discounts and before returns. No-charge replacement orders are excluded. The payment table shows actual payment rows by source, method, and status, using `paid_at` or record creation for rows without a paid date. Payment totals can differ from booked sales. Pending COD orders without a payment record do not appear there.

Best sellers show up to 20 products and variants by retained fulfilled units. Completed returns and exchanges reduce the original units even when posted after the selected sales period. Replacement units are excluded. Rankings use current catalog names and SKUs for the stable product and variant identifiers.

Inventory is a current snapshot, independent of the date filter. Sellable units belong to active products and variants and exclude reserved and offline allocated units. Low stock means at most five available units, including active variants with no inventory row. Inventory valuation covers all physical units at their recorded weighted average cost, including reserved, offline allocated, and inactive stock. Reports do not revalue stock, restate historical sales, or calculate net cash after refunds.

### Online payments

Signed-in customers can choose Payme or Click at checkout when the provider is configured. The order page opens the provider's hosted checkout and displays the payment state recorded by the server. Staff can fulfill prepaid orders after verified confirmation. No cash is collected on delivery for prepaid orders.

- Payme Business Merchant API. Set `PAYME_MERCHANT_ID`, `PAYME_LOGIN` and `PAYME_KEY` from the web cash desk. Configure a one-time account with field `order_id` and HTTPS callback `POST /api/payments/payme`. Use the sandbox key and `https://test.paycom.uz` first. Use `https://checkout.paycom.uz` for `PAYME_CHECKOUT_URL` after onboarding. The reverse proxy must pass the Authorization header. [Payme documentation](https://developer.help.paycom.uz/metody-merchant-api/)
- Click SHOP API. Set `CLICK_MERCHANT_ID`, `CLICK_SERVICE_ID`, `CLICK_SECRET_KEY` and `CLICK_CALLBACK_IPS` (comma-separated provider IPs or CIDRs confirmed by Click). Register HTTPS callbacks `POST /api/payments/click/prepare` and `POST /api/payments/click/complete`. Use the test service and checkout URL provided by Click. Set `CLICK_CHECKOUT_URL` to `https://my.click.uz/services/pay` for production. If proxied, configure trusted proxy handling so Laravel sees the real provider IP. Restrict ingress to those networks at the proxy as well. [Click SHOP API](https://docs.click.uz/en/shop-api/) · [Click integration reference](https://github.com/click-llc/click-integration-php)

Set the public HTTPS `APP_URL`, keep credentials in deployment secrets and refresh Laravel's configuration cache after changes. Disable debug output and exclude callback bodies and authorization headers from logging. Test with provider sandbox credentials before enabling production.

Unpaid online reservations expire 12 hours after checkout. A successful callback retains stock until dispatch. A failed or cancelled attempt is kept in order history. Place a new order to retry after a terminal failure. Reconcile callbacks rejected after reservation expiry in the provider console before taking any action on the order. Payme cancellation of an already confirmed payment is rejected and D5 records Payme/Click refunds as pending manual reconciliation only. Confirm fiscal receipt requirements with the providers before production activation.
