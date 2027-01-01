# Production readiness review

This review was performed against the SQL-first Laravel application on the branch linked from the PR. It is a code and disposable CI review, not a certification or a test of production infrastructure.

## Security findings and fixes

| Area | Finding / verification | Action |
| --- | --- | --- |
| Catalog uploads | The receipt service accepted any existing disk path beginning with `catalog/colors/`, including path traversal. | Require a canonical, single-file JPEG/PNG/WebP path. Apply the same path rule to catalog image writes. Retain Filament MIME/size validation and file-path tampering prevention. |
| Customer and cashier searches | Bound `LIKE` queries treated user-supplied `%` and `_` as wildcard operators. | Escape wildcard characters as literal search text. Keep the existing parameter binding. |
| SQL identifiers | The date filter helper accepted a column name parameter. Current callers were constants. | Restrict it to the two supported order date columns. The mysqli installer also validates identifiers before interpolation. |
| SQL data | Reviewed application raw expressions, query-builder calls, payment provider lookups and installer queries. | Dynamic values in reviewed raw expressions are bound; no concatenated user-controlled SQL data found. |
| Authorization | Reviewed Filament panel boundary, policies, cashier route middleware, direct operations routes and receipt/label checks. | Existing server-side checks remain in place; no broad role grants were added. |
| CSRF and sessions | Web routes and Filament use Laravel session/CSRF middleware; provider callbacks are API routes. Login and registration have throttles. | Keep cookie and HTTPS settings in the deployment checklist below. |
| Payme / Click | Reviewed credential/signature verification, exact amount checks, locked payment transitions and idempotent provider references. | No provider protocol or accounting rules changed. Sandbox certification remains pending. |
| Sensitive files | `db.php` is CLI-only; the project web root must be `public/`. | Deployment checklist explicitly requires a public-only web root and blocks secrets/backups. |
| PHP dependencies | Locked versions had 11 advisories in six packages, including a Livewire remote-code-execution advisory. | Updated exactly those six locked packages to patched compatible releases; the follow-up locked audit reports no advisories. |

No real credentials or customer data were used in the review. `npm audit --omit=dev` returned zero production dependency advisories. The initial local Composer lookup failed on an untrusted TLS chain; running with the workspace's trusted CA bundle and the locked six-package update succeeded. Dependency advisories can change; keep the locked audit in CI.

Input review covered: built-in Filament staff login and customer phone/password registration, account ownership, catalog query parameters and product slugs, cart quantities and checkout contact data, Payme JSON-RPC and Click callbacks, Filament resource forms, direct store-operations URLs, cashier sale/search and receipt routes, image uploads, and the standalone installer. Laravel validation and bound query-builder parameters are used for those data paths. The new direct-URL regression test exercises a cashier against all active management sections; existing feature tests cover customer ownership, login throttling, provider replay/amount checks, and POS idempotency. This review does not replace a penetration test.

## Repeatable measurements

The CI workflow installs a fresh disposable MySQL 8.4 database and runs the existing suite before `tests/performance_benchmark.php` and `tests/concurrent_last_unit.php`. Both scripts refuse non-testing databases and require a database name ending in `_ci` or `_test`. They insert synthetic data and do not clean it up; use a fresh disposable database for each run.

The benchmark creates 400 products/variants and 3,000 synthetic orders/payments. It measures in-process Laravel HTTP requests for home, catalog, search, product, cart, admin product list, cashier form and reports; direct checkout service calls; exact barcode lookup; and 48 catalog searches across four independent PHP workers. It records response p50/p95, HTTP status/error count, Laravel query count and accumulated database query time. These are application measurements without network/TLS/browser rendering or production data. They do not imply a production capacity limit.

The reviewed SQL-first schema already indexes variant barcodes and SKUs, inventory pool keys, order sale dates and return item references. The measured catalog bottleneck was the repeated correlated price projection, so this PR changes its query instead of adding an unproven index. Substring product-name search still requires scanning matching catalog text; revisit with a measured larger catalog before changing search semantics. No large checked-in product images were found. The build emits a Filament theme of about 710 kB raw / 73 kB gzip and a small storefront stylesheet; real uploaded image sizes and delivery were not measured.

The paired CI runs used GitHub Linux/X64 runners reporting four CPUs and about 16 GB RAM. The baseline was commit `d19a262` (run `53091556920`); the revised price query was commit `3cb6108` (run `53092720700`). Six in-process samples per route and 48 parallel search requests were recorded. These small samples show the measured workload, not a stable production SLA.

| Request | Baseline p95 | Revised p95 | Revised SQL queries / DB time on last sample |
| --- | ---: | ---: | ---: |
| Home | 472 ms | 203 ms | 18 / 169 ms |
| Catalog | 419 ms | 279 ms | 13 / 268 ms |
| Search | 429 ms | 288 ms | 13 / 268 ms |
| Product detail | 409 ms | 112 ms | 17 / 104 ms |
| Category filter | not sampled | 20 ms | 13 / 10 ms |
| Price sort | not sampled | 312 ms | 13 / 265 ms |
| Cart | 6 ms | 6 ms | 6 / 2 ms |
| Admin products | 111 ms | 109 ms | 5 / 11 ms |
| Cashier form | 33 ms | 34 ms | 5 / 2 ms |
| Reports | 61 ms | 64 ms | 11 / 35 ms |
| Dashboard shell / widget | 23 ms / not sampled | 25 ms / 38 ms | 2 / 1 ms; 15 / 30 ms |
| Checkout service / exact barcode query | 13 ms / 0.27 ms | 92 ms / 0.33 ms | measured separately |
| Four-worker catalog search | 1,462 ms | 660 ms | 0/48 errors; 630 queries / 28.1 s accumulated DB time |

The repeated catalog price projection dominated baseline SQL time. Computing available variant prices in a ranked derived result reduced that work while preserving price, discount, color and size filtering. The count and page queries still each calculate prices, and price sorting remains about 300 ms on this fixture. Checkout p95 varied across only ten calls and should be measured with a larger HTTP-level workload before drawing a capacity conclusion. The first exploratory run used a wrong admin-list URL and failed its benchmark assertion; it is excluded from the paired comparison.

The parallel script starts two independent PHP processes behind a barrier to race cashier sale and website checkout for the same single color-pool unit in different sizes. It requires exactly one accepted order item and zero remaining availability. This exercises separate MySQL connections and row locks, unlike sequential retry tests.
In the revised run, checkout won, cashier posting was rejected, and there was one order item with zero duplicate payments or sale movements. The opposite scheduling outcome and multi-node behavior still need further repeated testing.

To reproduce in a newly created disposable MySQL 8.4 database whose name ends in `_ci` or `_test`:

```sh
php db.php --demo
php db.php --demo
php tests/database_smoke.php
composer validate --no-check-publish
composer audit --locked
vendor/bin/phpunit
php tests/performance_benchmark.php
php tests/concurrent_last_unit.php
npm ci
npm run build
```

Set `APP_ENV=testing`, `APP_DEBUG=false`, and the disposable `DB_*` values before these commands. `db.php` and the benchmark scripts deliberately write data; never point them at an existing store database for this review.

## Production deployment requirements

- Serve **only** `public/` as the HTTP document root. Keep `.env`, `db.php`, `database/`, `storage/logs/`, SQL dumps and image backups outside any served directory. Disable directory listings; verify direct requests for sensitive paths return 404/403 before opening the store.
- Use HTTPS, `APP_DEBUG=false`, a non-empty private `APP_KEY`, `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, and an appropriate same-site policy. Set trusted proxy headers only for the actual reverse proxy and redirect HTTP to HTTPS.
- Use least-privilege MySQL credentials; store Payme/Click secrets only in the environment. Restrict callback ingress according to provider requirements and test signatures/amounts in sandbox. Do not log callback secrets or card data.
- Build and serve versioned frontend assets; run `php artisan config:cache`, `route:cache`, `view:cache` after environment setup. Monitor slow SQL, failed jobs, 4xx/5xx rates, and storage growth.
- Run the Laravel scheduler for reservation expiry. Keep time synchronization and UTC database storage with Asia/Tashkent display boundaries.
- Back up MySQL and catalog images as a consistent pair. Reconcile pending offline device records before backup or restore as documented in the D5/D6 recovery guides. Perform an isolated restore rehearsal before production.
- Confirm upload size limits in PHP and the reverse proxy match the Filament 5 MiB image limit. Serve only validated catalog image paths from the configured disk.

## Remaining risks

- Provider sandbox/live certification, hardware/browser checks, production TLS configuration, and real traffic profiling are deployment/environment tasks.
- The benchmark uses synthetic, in-process requests. It does not measure web server, CDN, TLS, browser, or real catalog image delivery.
- Do not extrapolate the four-worker test to unlimited users.
