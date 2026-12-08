# Atlantic Oil & Lubricants Management System

## Architecture

A single Laravel 13 application in `server/` serves both the public company website and the protected management system. Both sections use Blade layouts, Tailwind CSS, Alpine.js, Vite, Laravel session authentication, Eloquent models, shared business services, and the same PostgreSQL database. Chart.js is bundled for data visualizations. The existing React client remains in the repository during the Blade management parity work and is not a second source of business rules.

## Application boundaries

- `server/`: Laravel routes, controllers, Form Requests, policies, services, models, migrations, notifications, reports, and scheduled jobs.
- Public Blade pages: home, about, products, product details, services, contact, and sign-in. The product catalog reads the shared `products`, `categories`, `brands`, and `units` tables.
- Management Blade pages: authenticated and permission-protected business operations.
- `client/`: preserved React work; it does not connect directly to PostgreSQL.
- `database/`: PostgreSQL 17 is the operational target. PHPUnit uses an isolated in-memory SQLite database unless its test configuration is explicitly changed.

## Business rules

- One active default warehouse is seeded for a new database.
- Inventory uses weighted-average costing with batch traceability and quarantine records.
- Financial and inventory posting belongs in transactional Laravel services.
- Payments can allocate to multiple invoices while preserving unallocated balances.
- Public registration creates an account without assigning a business role.
- Server middleware and policies enforce role permissions; browser visibility is not an authorization boundary.

## Roles

- Administrator: full access.
- Manager: business operations access without user-role administration.
- Accountant: finance and reporting access.
- Warehouse Staff: receiving and inventory access.
- Sales Staff: catalog, customer, sales, and customer-payment access.

The legacy cashier role and exchange screens remain temporarily while replacement functionality is verified. Do not remove them until Milestone 4 parity review.

## Database safety

Use PostgreSQL 17 for application deployments. Configure the database through environment variables; never commit `.env`. Do not use `migrate:fresh`, `migrate:reset`, or rollback against AOLMS. Review additive migrations and back up existing databases before applying them. Tests use `server/phpunit.xml` and do not connect to AOLMS.

## Frontend assets

From `server/`, run `npm ci` and `npm run build`. Vite compiles Tailwind CSS, Alpine.js, and Chart.js. During development use `npm run dev` with Laravel's development server.

## Verification

From `server/`, run `php artisan test`. This suite uses `DB_CONNECTION=sqlite` and `DB_DATABASE=:memory:` from `phpunit.xml`. PostgreSQL-specific concurrency behavior must be validated against a separate disposable PostgreSQL 17 database; SQLite results do not prove it.