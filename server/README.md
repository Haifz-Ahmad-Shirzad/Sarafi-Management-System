# AOLMS Laravel application

The Laravel 13 application serves the public Blade website and protected Blade management pages from one backend. It owns authentication, authorization, catalog data, inventory services, finance, reports, notifications, and scheduled work. The React client is preserved during parity migration and must not contain duplicated business rules or connect to PostgreSQL directly.

## Setup

Use PHP 8.3+, Composer, Node.js 22+, and PostgreSQL 17. Set up a dedicated development database before running migrations. Copy `.env.example` to `.env`, configure its database credentials privately, generate an application key, install Composer/NPM dependencies, then run `php artisan migrate --seed` and `npm run build`.

Do not aim initial setup or tests at production AOLMS. Never use `migrate:fresh`, `migrate:reset`, or destructive migration commands against valuable data. The PHPUnit configuration uses in-memory SQLite and does not validate PostgreSQL locking or concurrency.

## Roles and permissions

Public registration assigns no management role. Administrators grant access to Administrator, Manager, Accountant, Warehouse Staff, or Sales Staff in User Access. Routes use permission middleware, and catalog operations use a Product policy. The legacy cashier role remains for the existing exchange workflow until that workflow's replacement is verified.

## Frontend

Vite compiles Tailwind CSS, Alpine.js, and Chart.js from `resources/css/app.css` and `resources/js/app.js`. Run `npm ci` and `npm run build`; use `npm run dev` while developing.

## Tests, queue, scheduler

Run tests with `php artisan test`. Start a queue worker with `php artisan queue:work`. For local scheduling run `php artisan schedule:work`; production must invoke `php artisan schedule:run` every minute. The `aolms:daily-summary` command queues low-stock, expiry, and overdue unpaid-invoice checks; notifications are deduplicated by date. Business reports live under `/business/reports` and support filtered PDF/XLSX exports. Current tests use an isolated database and must never be redirected to AOLMS.
