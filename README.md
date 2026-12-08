# Atlantic Oil & Lubricants Management System

A modular Laravel 13 application for the Atlantic Oil & Lubricants public website and business operations. The public website and protected management system share Blade views, services, Eloquent models, and PostgreSQL 17.

## Requirements

- PHP 8.3+
- Composer 2
- Node.js 22+
- PostgreSQL 17 for application development/runtime

## Local setup

1. Create a dedicated development database; do not point a first-time setup at production AOLMS.
2. From `server/`, install dependencies and copy `.env.example` to `.env`.
3. Set a private `APP_KEY`, PostgreSQL host/port, database, username, and password in `.env`; never commit that file.
4. Run `composer install`, `php artisan key:generate`, `php artisan migrate --seed`, `npm ci`, and `npm run build`.
5. Start Laravel with `php artisan serve`. During development, run `npm run dev` in a second terminal.

The database seeder creates role/permission definitions, units, categories, an Atlantic brand, AFN/USD/AED reference currencies, and a single default warehouse where those records do not already exist. Local demo records are fictional.

## Tests, scheduler, and queue

- Tests: `cd server; php artisan test`. PHPUnit uses in-memory SQLite and must never be configured to migrate AOLMS.
- Queue worker: `php artisan queue:work`.
- Scheduler: configure Laravel's scheduler to run `php artisan schedule:run` once per minute, or use `php artisan schedule:work` for local development. The AOLMS daily summary runs at 18:15 and queues low-stock, batch-expiry, and overdue unpaid-invoice checks for database notifications. It is safe to retry for the same date.
- Run the summary manually for a selected date with `php artisan aolms:daily-summary YYYY-MM-DD`; a queue worker must be running to process it.
- Protected business reports are available under `/business/reports/{sales|purchases|inventory|expenses|customer-balances|supplier-balances|profit}` with date filters and PDF/XLSX downloads. Financial figures are shown in the configured base currency.

Use a dedicated non-production database for any migration validation. Never run `migrate:fresh`, `migrate:reset`, or destructive test migrations against AOLMS.

## User access

Public registration does not assign management permissions. An administrator assigns one of the seeded roles from the protected user access page. Administrators have full access; managers administer business workflows; accountants handle finance/reporting; warehouse staff handle receiving/inventory; sales staff handle customer/sales workflows.

## Project documentation

See [Project.md](Project.md) for architecture, roles, database boundaries, and verification notes. See [Agents.md](Agents.md) for repository implementation and safety instructions. The existing React client is retained until the Blade management system reaches functional parity.

## Integrated application architecture

The unified AOLMS release is the Laravel application in server/. It serves both the public company website and the authenticated management interface using Blade, Laravel sessions, Eloquent and shared application services. Vite compiles Tailwind CSS, Alpine.js and Chart.js. The legacy React client remains preserved under client/ during the parity transition; it is not the source of AOLMS business rules.

Business workflows include:

- Product catalog: categories, brands, units and products.
- Customers and suppliers.
- Import orders, shipment tracking, customs records, goods receipt and inspection.
- Landed-cost allocation, weighted-average valuation, batch traceability and quarantine.
- Sales, purchases, customer and supplier returns.
- Customer and supplier payments, invoice allocations, expenses and balances.
- Dashboard statistics, filtered business reports, PDF/XLSX exports and database notifications.

The primary PostgreSQL schema relates users to roles and permissions; products to catalog and inventory entities; supplier imports to shipments, customs and receipts; receipts to batches and landed costs; sales to batch allocations and source returns; and payments to invoice allocation rows. Transactional services post inventory and financial effects together.

## Requirements and local installation

Use PHP 8.3 or newer with Composer 2, Node.js 22 or newer with npm, and PostgreSQL 17. The PHP runtime needs PDO PostgreSQL (pdo_pgsql) and extensions required by Laravel and DomPDF, including BCMath, Ctype, cURL, DOM/XML, Fileinfo, Mbstring, OpenSSL, PDO, Tokenizer and XML. Composer declares PHP ^8.3, Laravel ^13.8, and ext-bcmath.

From a clean checkout:

~~~
cd server
Copy-Item .env.example .env
composer install
npm ci
~~~

Create a dedicated, non-production PostgreSQL database and application login. Set APP_ENV=local, APP_DEBUG=true, APP_URL=http://127.0.0.1:8000, DB_CONNECTION=pgsql, and the local database host, port, database, username and password in .env. Generate a local application key with php artisan key:generate, then initialize only that development database:

~~~
php artisan migrate --seed
npm run build
php artisan serve --host=127.0.0.1 --port=8000
~~~

ReferenceDataSeeder initializes role and permission definitions and required catalog references. DemoDataSeeder supplies fictional Atlantic workflow records and should be used only in a development or demonstration database. Provision administrator credentials interactively; never put passwords in source control. Do not point first-time setup at AOLMS or use destructive migration commands against valuable data.

## Environment configuration

.env is private and ignored. .env.example contains safe, non-production placeholders only. Use a distinct, least-privileged PostgreSQL login for each environment. Keep production secrets in the hosting platform's secret-variable store, not in GitHub Actions output, logs, deployment manifests or documentation.

For hosted production, configure at minimum:

- APP_ENV=production, APP_DEBUG=false, the HTTPS APP_URL, and a unique persistent APP_KEY.
- PostgreSQL connection values for the separately provisioned cloud database.
- SESSION_DRIVER=database, CACHE_STORE=database, and QUEUE_CONNECTION=database.
- SESSION_SECURE_COOKIE=true, a production log channel, and an approved mail transport if email is enabled.
- FILESYSTEM_DISK pointing to durable storage if user uploads are enabled.

Never copy the local AOLMS database, its SQLite file, local .env, or real business records to a cloud environment.

## Queue, scheduler and tests

Run a local worker and scheduler in separate terminals:

~~~
cd server
php artisan queue:work --tries=1
php artisan schedule:work
~~~

For a server cron, invoke php artisan schedule:run once per minute. aolms:daily-summary queues low-stock, batch-expiry and aged unpaid-invoice notices; the event key prevents duplicate summaries for a date.

The last recorded SQLite regression baseline is 110 tests and 971 assertions passing. A current full PostgreSQL regression remains outstanding: run it only against the dedicated aolms_regression_20261208 database with its authorized test owner, after verifying the effective Laravel connection and accepting the database reset performed by RefreshDatabase. Never use AOLMS for tests.

## Railway deployment readiness — prepared, not deployed

A production PHP 8.3 Docker image and Railway Infrastructure as Code definition are prepared under server/Dockerfile and .railway/railway.ts. Railway is approved as the candidate platform, but no account, project, cloud database, paid plan, domain or deployment has been created.

The image builds Composer production dependencies and Vite assets, serves Laravel public/ with Nginx and PHP-FPM, reads Railway PORT, and exposes /up for deployment health checks. Infrastructure defines a private PostgreSQL database and separate web, queue worker and persistent minute-level scheduler services. Only the reviewed web pre-deploy command runs php artisan migrate --force. Production APP_KEY and database password are shared Railway variables, not source values. The application uses a non-superuser aolms_app role.

See [docs/RAILWAY_DEPLOYMENT.md](docs/RAILWAY_DEPLOYMENT.md) and [docs/railway.env.example](docs/railway.env.example) for environment setup, administrator provisioning, explicit demo-data seeding, database version checks, migrations, storage and recovery. Full Docker image validation is pending because Docker Engine is unavailable in this host. PostgreSQL regression, actual browser PDF/XLSX downloads and multi-page pagination remain release gates.
## GitHub publication and repository hygiene

D:\MOF\Sarafi is the umbrella repository containing client/, server/ and project documentation. D:\MOF\Sarafi\server is a second, independent Git repository with a separate history and origin. The outer origin is Sarafi-Management-System; the nested origin is phpLaravelPro. Both worktrees contain extensive uncommitted changes. Do not publish either current worktree directly.

Recommended target: one private integrated repository named Atlantic-Oil-Lubricants-MS, with the Laravel application at server/ and the React client retained at client/. Prepare it in a separate release copy. Preserve both original .git directories and all working files. Review a history-preserving import of the nested Laravel history under server/, reconcile duplicate paths explicitly, and verify the final history and complete build before any push. Do not use a submodule for the target if a single integrated repository is required. Rename the GitHub repository only after the owner approves publication; update local remotes, Railway linkage, CI settings and documentation references afterward.

The outer and nested Git histories do not share an identified commit base. The tracked server/.env.example has a generated-looking application key in existing Git history. It is not the local .env key, but it must be treated as exposed: use a new key for the cloud deployment and rotate any deployed key if it was copied from that example. Rewriting already-published history requires separate reviewed approval. Current tracked-file scans found no matching live database-password, cloud-key, private-key or live payment-key patterns. Continue a full secret scan on the final release copy before publication.

Both repositories ignore the local .env, SQLite database, logs, vendor, node_modules, generated Vite build and private storage. The nested .env.testing and database dump patterns are also excluded by the repository ignore rules. The tracked server/database/test.sql is a 21-byte empty stub with no SQL inserts or personal-data literals; it is not a database dump. Ignore rules do not remove already-tracked files, so review the complete final Git index before publication.

Use a private GitHub repository initially, protect main, require reviewed pull requests, enable secret scanning/push protection where available, and configure CI to run the SQLite suite, PostgreSQL tests against a disposable database, frontend build and security audits. Never stage, commit or push until separately approved.

## Lecturer evaluation coverage

The five evaluation criteria are documented in DEMO_GUIDE.md: (1) authentication and authorization; (2) dashboard and data tables; (3) models and relationships; (4) AI integration or automation, met through scheduled automation; and (5) reporting, exports and testing. The guide includes the workflows, demonstration order, test evidence and technical questions. The current PostgreSQL rerun, manual browser export inspection and multi-page pagination checks remain outstanding; the seeded production dataset is not suitable for proving pagination.

## Known limitations and release checks

- The PostgreSQL regression owner/permission setup and current full-suite result remain pending.
- PDF and XLSX response tests pass, but manual browser download and file inspection remain outstanding because the previous browser blocked downloads.
- Search and controls are implemented, but multi-page pagination, search, filters and both sort directions still need verification with a separate fictional acceptance dataset.
- The React client and legacy exchange database/code remain preserved; publication must not remove them without separate approval.
- A full secret scan, release-copy review, final Git consolidation and all cloud actions remain pending owner approval.

Railway references: [Laravel deployment guide](https://railway.com/guides/laravel), [Railpack](https://docs.railway.com/builds/railpack), [healthchecks](https://docs.railway.com/deployments/healthchecks), [cron jobs](https://docs.railway.com/cron-jobs), [databases and backups](https://docs.railway.com/databases), [pricing](https://docs.railway.com/pricing/understanding-your-bill).