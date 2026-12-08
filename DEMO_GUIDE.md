# Atlantic Oil & Lubricants Management System — Lecturer Demonstration Guide

## Demonstration environment

- Application: Laravel 13 with Blade public and management interfaces, PHP 8.3+, Vite, Tailwind CSS, Alpine.js, and Chart.js.
- Database: PostgreSQL 17.10, database `AOLMS`, application login role `aolms_app` (non-superuser). Runtime environment file is ignored by Git; do not copy its credentials into notes or screenshots.
- URL: `http://127.0.0.1:8000`.
- Public registration creates no business role. The primary administrator is provisioned locally with a hidden password prompt; never put that password in this guide or source control.
- Demo supplier, customer, products, transactions and amounts are fictional.

## Verified acceptance state — 8 December 2026

- AOLMS is PostgreSQL 17.10 with 19/19 migrations recorded and 60 public tables. The original SQLite file remains separate.
- The registered primary administrator has the Administrator role and all 22 effective permissions. The seeded matrix contains 6 roles and 22 permissions.
- The fictional seed covers an import, shipment, customs clearance, inspected receipt, capitalized freight, sale, customer return, supplier return, customer and supplier payments, and operating expense. The supplier-return seed is idempotent and posts through the existing return service.
- Reconciliation: inventory and batch quantities both 110.000; quarantined 2.000; inventory value AFN 33,037.40; weighted-average unit cost AFN 300.34; net sales AFN 3,360.00; receivables AFN 2,360.00; net payables AFN 27,760.00; unallocated payments AFN 0.00.
- The daily summary was queued and processed twice for the same date; one notification was stored, confirming duplicate prevention.
- In the Chrome acceptance browser, the report PDF and Excel links reached `ERR_BLOCKED_BY_CLIENT`. The isolated PHPUnit report test verifies the PDF signature and XLSX content type and ZIP signature. Use a normal browser download environment for live file inspection.
- The current seeded list sizes are small, so use a separate staging dataset to demonstrate moving across multiple pagination pages.

## Architecture and database relationships

Laravel owns authentication, authorization, validation, inventory and financial posting, reporting, exports and background jobs. Blade serves both the public company site and protected management system. The preserved React client remains separate from business persistence and is not the source of business rules.

The relational model follows the business workflow:

- `users` ↔ `roles` through `role_user`; `roles` ↔ `permissions` through `permission_role`.
- `products` reference `categories`, `brands` and `units`; warehouse stock uses `inventory_balances`, `product_batches`, batch movements and quarantine balances/movements.
- `suppliers` → import orders and purchases; import orders → shipments → customs records and goods receipts. Receipt items create batch stock. Shipment expenses flow through landed-cost allocations into inventory valuation.
- `customers` → sales and sales returns. Sales items can allocate to product batches; return items link to the original sale item and returned quantity.
- `payments` link to customer/supplier allocation rows, which link payments to sales/purchases. Expenses link to expense categories and optional payment records.
- Foreign keys, uniqueness/check constraints and transactional services protect posted workflows. Inventory uses weighted-average costing while preserving batch traceability and quarantine quantities.

## Authentication and authorization

Laravel session authentication protects management routes. A public registration does not grant a role. Route middleware, Laravel Gates, policies, controllers and Blade permission checks use effective authorization consistently. The administrator Gate bypass is explicit; ordinary staff must hold a role with the requested permission. The seeded roles are Administrator, Manager, Accountant, Warehouse Staff, Sales Staff and a retained legacy Cashier role.

## Startup

From `D:\MOF\Sarafi\server`, use four terminals:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

```powershell
php artisan queue:work --tries=1
```

```powershell
php artisan schedule:work
```

```powershell
npm run dev
```

The local `.env` is configured for PostgreSQL `AOLMS`, the `aolms_app` login, database sessions, database cache, database queue, and `APP_URL=http://127.0.0.1:8000`. Preserve `APP_KEY` when maintaining this initialized installation. For a fresh install, use a separate database, configure a least-privilege database login, install dependencies, run the additive migrations and seeders, provision the first administrator securely, then run `DemoDataSeeder` after that administrator exists. Never use `migrate:fresh`, `migrate:reset`, or rollback on AOLMS.

Production deployments should supervise a queue worker and run `php artisan schedule:run` once per minute. For a local run, `schedule:work` is suitable. `aolms:daily-summary` queues low-stock, expiry and aged unpaid-invoice notifications; event keys prevent duplicate daily summaries.

## Demonstration sequence — five criteria, 20 marks

### 1. Authentication and Authorization — 4 marks

1. Open the public site, then sign in as the primary Administrator.
2. Show the protected dashboard and a protected management route.
3. Explain how a regular registration has no role and cannot open management functions.
4. Use Manager, Accountant, Warehouse Staff or Sales Staff accounts if available to demonstrate allowed and denied routes. Explain that server middleware and policies enforce permissions even if a link is manually requested.

### 2. Dashboard and Data Tables — 4 marks

1. Explain the live product, stock, revenue, purchase, expense and balance KPIs.
2. Point out monthly sales/purchases, inventory and expense charts.
3. Open Products, Customers, Suppliers, Inventory and Payments; demonstrate table search, sort direction, filters and pagination where multiple rows exist.
4. Use an intentionally narrow search, then clear it and show the full result list.

### 3. Models and Relationships — 4 marks

1. Trace supplier → import order → shipment → customs → goods receipt.
2. Show accepted, damaged and rejected receipt quantities, and the created batch and quarantine entries.
3. Explain capitalizable freight/customs allocations and weighted-average inventory costing.
4. Trace a sale to its batch allocation, sales return to the source sale item, and payment allocation to its invoice. Point to the relevant foreign keys and database constraints.

### 4. AI Integration or Automation — 4 marks

AOLMS uses the automation alternative in this criterion. Show the `aolms:daily-summary` scheduled event, the database queue worker, and a delivered notification. Explain low-stock, near-expiry and aged-balance checks, date-based deduplication, and why the worker can safely retry.

### 5. Reporting, Export and Testing — 4 marks

1. Select a date range in a business report and explain the posted-record basis of its totals.
2. Download the PDF and XLSX exports and compare their filters/totals with the on-screen report.
3. Explain that PHPUnit uses an isolated SQLite database by default; PostgreSQL compatibility was separately exercised on an isolated PostgreSQL test database.
4. Summarize regression evidence: the current SQLite full suite passes 110 tests and 971 assertions. The isolated PostgreSQL run previously passed 110 tests and 970 assertions before the final supplier-return seeder assertion was added; the app role cannot read the isolated regression schema, so rerun it using its authorized test owner before claiming a current PostgreSQL suite result.

## Core live workflow

1. Public Home, About, Products, Services, product detail, Insights and Contact.
2. Administrator login, dashboard KPIs/charts and notifications.
3. Catalog categories/brands/products; customer and supplier records.
4. Import order, shipment tracking, customs clearance, goods receipt and landed costs.
5. Batch inventory, weighted-average cost and quarantined quantity/disposition.
6. Sales invoice, batch depletion, sales return and purchase return.
7. Customer/supplier payments, invoice allocations, remaining unallocated amounts, expenses and balances.
8. Search/filter/sort/paginate tables; export filtered PDF and Excel reports.
9. Run a daily summary command and worker; rerun the same date to show duplicate prevention.

## Tests and release checks

- SQLite suite: `php artisan test` (PHPUnit config uses isolated in-memory SQLite).
- PostgreSQL integration suite: use only a dedicated disposable PostgreSQL test database, such as `aolms_regression_20261208`; never override test settings to `AOLMS`. The current `aolms_app` login has CONNECT but not table privileges in the existing regression database.
- Frontend: `npm ci`, then `npm run build`; development uses `npm run dev`.
- Code style: Pint violations in the wider existing worktree are documented separately; do not apply broad formatting changes during the demonstration handover.
- Dependency checks: `composer audit --format=summary` and `npm audit --audit-level=moderate`.
- The hero background path `/images/hero-bg.webp` is served from `public/images`; Vite leaves it for runtime resolution. Fontaine’s optional fallback notice was removed without adding dependencies.

## Known limitations

- The React client and legacy exchange tables/routes remain preserved source/data; exchange navigation has been removed from the active AOLMS interface.
- The browser UI can display only the rows present in the current seed, so pagination and multi-row sorting are best demonstrated with a dedicated staging dataset.
- Email, external payment-gateway and live customs integrations are outside this local academic demonstrator; amounts are recorded in the selected base currency and fictional AFN examples.
- The full worktree contains pre-existing and in-progress user changes. Review the Git status before any release operation; do not stage or commit without authorization.

## Lecturer questions and technical answers

- **Why PostgreSQL?** The operational target is PostgreSQL 17; its foreign keys, check constraints and transactions protect relational workflows and posting integrity.
- **Why weighted-average costing with batches?** Weighted average values inventory for accounting; batch identifiers preserve expiry and traceability, while quarantine separates unavailable units.
- **How is access controlled?** Route middleware, Gates and policies enforce the permission matrix on the server. UI link visibility is convenience only.
- **How do partial payments work?** Allocation rows link each payment to one or more invoices. Any remainder stays unallocated; reports use posted allocations.
- **How are alerts deduplicated?** The job checks the daily event key before notification creation and is safe to retry.
- **How are exports secured?** Authenticated, permission-protected report routes apply the same filters used by the on-screen report.
- **What happens on a failed posting?** Transactional services roll back the document and inventory/financial ledger changes together.
- **How are upgrades verified?** Test additive migrations and regression behavior on an isolated PostgreSQL clone first, compare schema and data, take verified backups, and never use destructive refresh commands against AOLMS.
