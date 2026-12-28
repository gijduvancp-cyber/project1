# Installation and development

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

For a **production or clean development database** use `php db.php --no-demo`. No administrator password is hardcoded. Create a real administrator interactively with the command above; enter a unique email and a strong password. Admin login is at `/admin`, the future storefront at `/`. POS APIs and UI are not yet implemented.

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

Do not run Laravel's default create-users/cache/jobs migrations over this baseline. The matching infrastructure tables are installed in SQL. New schema changes must be reviewed Laravel migrations with corresponding version/upgrade handling; never edit a deployed database's history or replace the baseline destructively. Package versions are declared as compatible major ranges; dependency lockfiles must be generated and committed after a successful dependency installation before production.

## Verification

GitHub Actions runs PHP syntax checks, MySQL 8.4 bootstrap twice, relational/quantity smoke tests, Composer installation, route listing and asset compilation. The test uses an isolated database and refuses production. Application integration, concurrency, payment provider, offline synchronization, fiscal receipts and security tests remain future implementation work.
