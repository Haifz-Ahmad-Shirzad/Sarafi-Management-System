# AOLMS university rubric review and defense guide

Review date: 2026-12-19. Source baseline: 202e3035762c46662d469219cebe0633010d6550 (codex/atlantic-rubric-stripe).
Rubric: lecturer's two-page Project Instructions.pdf, 20 marks. This is a static source review, not a fresh runtime acceptance certificate. All 20 marks have corresponding source evidence; official marks depend on live functionality and technical explanation.

Paths below are relative to server/ unless otherwise stated.

| Criterion | Marks | Inspected evidence | Live demonstration |
| --- | ---: | --- | --- |
| Login, registration, logout | 1 | routes/web.php; Auth/RegisteredUserController and Auth/AuthenticatedSessionController under app/Http/Controllers; tests/Feature/ManagementWorkflowTest.php | Register unprivileged account, login, logout |
| Roles | 1 | database/seeders/RolePermissionSeeder.php; app/Models/User.php and Role.php | Admin assigns role; compare staff access |
| Middleware | 1 | bootstrap/app.php; app/Http/Middleware/EnsureUserHasRole.php and EnsureUserHasPermission.php | Guest redirected; unauthorized staff receives 403 |
| Permissions and access control | 1 | app/Providers/AppServiceProvider.php; routes/web.php; tests/Feature/AuthorizationGateTest.php | Try restricted route directly as staff |
| Statistics | 1 | app/Http/Controllers/DashboardController.php, businessStats() | Compare posted sales and inventory totals with records |
| Charts | 1 | resources/views/dashboard.blade.php; resources/js/app.js (Chart.js); DashboardController | Show monthly sales/purchases, inventory, expenses |
| Search and filtering | 1 | app/Http/Controllers/BusinessController.php, sales() | Search sale number and filter status |
| Pagination and sorting | 1 | BusinessController::sales(), paginate(15)->withQueryString(); tests/Feature/BusinessReportsTest.php | Sort by total, navigate to next page with filters retained |
| Migrations | 1 | database/migrations/ (20 migration files in baseline tree) | php artisan migrate:status |
| Eloquent models | 1 | app/Models/Sale.php, Customer.php, User.php; tests/Unit/AtlanticBusinessModelsTest.php | Explain model, table, casts and query |
| One-to-one / one-to-many | 1 | Customer::profile(), Customer::sales(), Sale::items(); unique customer_profiles.customer_id in migration | Show customer profile and multiple sales |
| Many-to-many | 1 | User::roles(), Role::permissions(); role_user and permission_role pivots in 2026_11_15_000001_create_roles_and_permissions_tables.php | Show role assignment and permission mapping |
| Automation (alternative to AI) | 4 | routes/console.php schedules aolms:daily-summary at 18:15; app/Console/Commands/QueueAolmsDailySummary.php dispatches app/Jobs/SendAolmsDailySummary.php; tests/Feature/AolmsAutomationTest.php | Run command, worker, show daily notification and retry deduplication |
| Reports | 1 | app/Http/Controllers/BusinessReportController.php | Filter sales report by date |
| PDF | 1 | BusinessReportController::pdf(), invoicePdf(), Dompdf; BusinessReportsTest | Download and open report and invoice |
| Excel | 1 | BusinessReportController::excel(), app/Services/Reports/XlsxWriter.php; BusinessReportsTest checks XLSX content type and ZIP signatures | Open real XLSX and compare totals |
| Unit / feature tests | 1 | tests/Unit and tests/Feature; phpunit.xml uses SQLite in memory | Run php artisan test and show result |

## Findings and release gates

- GitHub Actions run 50186615041 for baseline failed. Job logs unavailable (BlobNotFound); exact cause unknown. See https://github.com/Haifz-Ahmad-Shirzad/Sarafi-Management-System/actions/runs/50186615041. Workflow runs Composer install, npm build, schedule:list and tests. A successful new run and local PostgreSQL checks are required.
- The previously reported local FINAL_ACCEPTANCE_REPORT.md is absent from baseline. Local atlantic-local may contain unpushed changes; compare before merging. The separate Atlantic-Oil-Lubricants-MS repository was empty at review time.
- Legacy Sarafi routes and dashboard queries remain. A public /Test resource returns placeholder strings; remove or restrict only after checking dependencies and local changes. Legacy cashier login can redirect to dashboard although dashboard permission is absent. These are cleanup candidates, not evidence that core rubric features are missing.
- Use /business/reports for real AOLMS reports and XLSX; legacy /reports is separate and its test mentions CSV.
- Stripe is extra, not part of the 20-mark rubric. StripeTestCheckoutTest explicitly verifies sandbox isolation from real payment allocations. Never present a test checkout as a real accounting settlement.
- CI and PHPUnit use SQLite, not PostgreSQL. Prior local results (115 tests, 1029 assertions) are historical, not independently reproduced here.
- No application source, database, credentials or existing branches changed by this review.

## Defense sequence

1. Introduce Atlantic's oil/lubricants import, inventory, sales and finance problem.
2. Show Laravel Blade management interface and PostgreSQL architecture. Browser -> route -> middleware -> controller -> Form Request / service -> Eloquent -> DB -> Blade response.
3. Register and login; demonstrate admin and restricted staff. Explain password hashing, session regeneration, CSRF, Gate and permission middleware.
4. Show dashboard, charts, sales search/status filter, sorting and pagination.
5. Show migration and Eloquent relationship examples. User/Role is many-to-many; Customer/Profile is one-to-one; Customer/Sale is one-to-many.
6. Demonstrate supplier/import/shipment/receipt, inventory and a sale on fictional demo data. Explain why financial/inventory posting must be transactional.
7. Run scheduler and queue demo; show low-stock, expiring batch and old unpaid invoice summary. Explain unique jobs and event-key deduplication.
8. Generate a report, PDF and XLSX with matching filters. Show unit and feature tests.
9. Optional: Stripe sandbox checkout, signed webhook and separate test receipt.

## Safe local checks (PowerShell, when back at PC)

From repository root:
```powershell
git status --short
git branch --show-current
git fetch origin
git log --left-right --oneline HEAD...origin/codex/atlantic-rubric-stripe
git log --left-right --oneline HEAD...origin/codex/aolms-defense-review
```
Do not reset or merge before comparing uncommitted/local-only changes. This review branch adds documentation only.

From server/:
```powershell
php artisan migrate:status
php artisan route:list
php artisan schedule:list
php artisan test
npm run build
```
Use an isolated test database. Do not run migrate:fresh against AOLMS. On a safe demo database with an administrator and reference data, use the existing DemoDataSeeder if needed. For the automation demo, configure a database queue and run:
```powershell
php artisan aolms:daily-summary
php artisan queue:work --stop-when-empty
```
Check notification in dashboard. Use php artisan schedule:work for local scheduler demonstration.

## Oral questions

- Authentication vs authorization? Identity vs permission to perform actions.
- Why middleware? Enforce access before controller logic; hiding a button is insufficient.
- Why hash passwords? One-way verification, not reversible encryption.
- Why migrations? Version-controlled reproducible schema.
- Why Eloquent? Model-based querying and relationships.
- Why pivot tables? Represent many-to-many links with foreign keys and composite uniqueness.
- Why eager loading? Reduce N+1 queries.
- Why transactions? Keep inventory and financial updates atomic.
- Scheduler vs queue? Scheduler determines when to dispatch; worker executes queued jobs.
- How avoid duplicate summaries? Unique job key and persisted notification event key.
- Why Stripe webhook? A signed server-to-server event is evidence of sandbox payment; browser return alone is not.
- Unit vs feature test? Isolated behavior vs integrated request/workflow behavior.
