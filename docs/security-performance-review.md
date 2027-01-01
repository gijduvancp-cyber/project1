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

Baseline CI run on a GitHub Linux/X64 runner with four reported CPUs and 16 GB reported RAM: home p95 462 ms, catalog p95 434 ms, search p95 405 ms, product p95 397 ms, cart p95 6 ms, cashier form p95 90 ms, dashboard shell p95 26 ms, checkout service p95 42 ms, exact barcode lookup p95 0.31 ms. Four-worker catalog search p95 1,062 ms, 0/48 HTTP errors, 629 total SQL queries and 45.2 seconds accumulated query time. The admin product path in this first run was incorrect and returned 404, so that measurement is invalid. It was corrected for the next run. The initial CI run failed on that benchmark assertion; it did not fail the earlier PHP tests.

Updated measurements and any query-level findings are recorded in the PR once the corrected CI run completes.

The parallel script starts two independent PHP processes behind a barrier to race cashier sale and website checkout for the same single color-pool unit in different sizes. It requires exactly one accepted order item and zero remaining availability. This exercises separate MySQL connections and row locks, unlike sequential retry tests.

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
