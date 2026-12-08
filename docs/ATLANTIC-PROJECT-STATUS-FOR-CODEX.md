# Atlantic Oil & Lubricants Management System
## Project Status and Codex Handoff

**Repository:** `D:\MOF\Sarafi`  
**Backend:** `server/`  
**Target:** Laravel 13, PostgreSQL 17, React management SPA, Laravel Blade public website  
**Status snapshot:** 2026-11-16  
**Purpose:** Give ChatGPT Codex the implementation history, requirement status, known gaps, and safe next steps.

## Executive summary

The project began as a Sarafi currency-exchange management application. Atlantic MS is the approved direction, but the Atlantic application is not yet a complete usable business system.

Completed groundwork includes repository assessment, a PostgreSQL-oriented Atlantic schema, 42 Atlantic-related Eloquent models, and an initial inventory posting service layer. The Atlantic migrations have not been applied to the configured/local application database. The current Phase 2A service work has focused test results, but has not received a final Pint run or PostgreSQL concurrency validation.

**Do not describe the project as production-ready.** Purchasing, inventory setup, sales, finance, public-content integration, Atlantic UI/API, PostgreSQL deployment, and end-to-end demonstrations remain to be implemented or validated.

## Confirmed architecture and requirements

1. **Public website:** Laravel Blade, Tailwind, Laravel web routes, server-rendered and SEO-friendly.
2. **Management system:** React + Tailwind SPA communicating through the Laravel REST API.
3. **Backend:** Laravel owns authentication, authorization, validation, business rules, inventory and financial operations, reports, audit logging, and automation.
4. **Database:** PostgreSQL 17 is the target shared database. React must not connect directly to PostgreSQL.
5. **Application behavior:** Blade and React are presentation layers; business rules belong in Laravel.
6. **Inventory rules:** one initial warehouse with warehouse-aware schema; perpetual product-level weighted-average costing per warehouse; traceable batch quantities; FEFO for expiry-tracked products; quarantined, expired, and recalled goods unavailable for sale; no negative inventory; atomic, idempotent posting.

## Phase-by-phase implementation status

| Phase | Status | Evidence / notes |
|---|---|---|
| Phase 0 — Repository assessment | Complete | Read-only technical assessment identified Sarafi behavior, Atlantic schema groundwork, PostgreSQL risks, exports, automation, and implementation gaps. `Project.md` architecture was already verified in the prior session. |
| Phase 1A — Database foundation models | Complete | Added Currency, Category, Brand, Unit, Product, ProductUnitConversion, Supplier, and Warehouse. Currency uses `code` as a non-incrementing string primary key. Corrected the duplicate creation of `purchases_supplier_invoice_unique` in the still-pending integrity migration. Focused model tests previously passed. |
| Phase 1B — Remaining Atlantic models | Complete | Added 34 procurement, receiving, inventory, sales/returns, finance, and audit models; added migration-backed casts and relationships. Focused tests previously passed: 50 tests, 509 assertions. |
| Phase 2A — Inventory posting engine | Implemented, requires follow-up | Added weighted-average arithmetic, batch availability/allocation, FEFO, goods receipt posting, sale posting, locking, transactional writes, audit-traceable movements, and rollback behavior. Latest focused run recorded: 8 tests, 41 assertions passed. Pint and PostgreSQL concurrency tests were not run for this phase. |
| Atlantic REST API and authorization | Not started | No Atlantic inventory/procurement/sales/finance endpoints are included in this work. |
| Atlantic React management UI | Not started | Current UI remains the Sarafi workspace. |
| PostgreSQL 17 deployment validation | Not started | PostgreSQL is configured as a possible driver, but the local application and PHPUnit configuration default to SQLite. |
| Public catalog/content integration | Not started | Existing Blade public-site product/service/blog content is JSON-backed, not unified with the Atlantic catalog. |
| End-to-end Atlantic demonstration | Not started | No complete Atlantic business workflow is wired across UI, API, database, and tests. |

### Phase 2A service files

- `server/app/Services/Inventory/InventoryPostingService.php`
- `server/app/Services/Inventory/WeightedAverageCostService.php`
- `server/app/Services/Inventory/BatchAllocationService.php`
- `server/app/Services/Inventory/InventoryAvailabilityService.php`
- `server/app/Services/Inventory/InventoryPostingException.php`
- `server/app/Services/Inventory/InventorySchemaGapException.php`
- `server/tests/Unit/InventoryPostingServiceTest.php`

The service layer currently provides:

- Transactional goods-receipt posting from a purchase or shipment source.
- Accepted/damaged/rejected quantity reconciliation; rejected goods do not enter inventory.
- Batch-required posting for physical receipts; damaged quantities are recorded in quarantine.
- Transactional sale posting, split across eligible batch balances.
- Product-level weighted-average costing for sale issue cost and sale-item historical cost snapshots.
- FEFO ordering for expiry-tracked products and exclusion of expired, non-active, or quarantined quantities.
- Aggregate, batch, and quarantine row locking; balance checks; movement and batch-movement records.
- Duplicate document/source checks and database-transaction rollback on failures.

No controller, route, or endpoint was added.

## Atlantic requirements status

| Requirement | Status | Current evidence / remaining work |
|---|---|---|
| Laravel 13 backend | Present | Existing backend is Laravel 13. |
| PostgreSQL 17 as target | Target confirmed; not validated | `pgsql` configuration and PHP driver were previously observed, but current app defaults/tests use SQLite. No PostgreSQL 17 migration run or concurrency validation. |
| PostgreSQL-compatible Atlantic schema | Partially prepared | 11 Atlantic migrations define the business schema. In the last read-only status check, all 11 were pending locally. `100011` duplicate partial-index creation was fixed before application. |
| Atlantic catalog and master-data models | Implemented | Currency, Category, Brand, Unit, Product, ProductUnitConversion, Supplier, Warehouse. |
| Procurement and shipment models | Implemented | Models map import orders, purchases, shipments, shipment expenses, and customs records. Workflows/APIs remain unimplemented. |
| Receiving and inventory models | Implemented | Models map receipts, batches, balances, quarantine, adjustments, and movements. Posting currently covers receipt and sale only. |
| Sales, returns, finance, and audit models | Implemented | Models exist, but returns, payments, expenses, audit-writing behavior, and related workflows are not implemented. |
| Atomic inventory posting | Partially implemented | Receipt and sale posting use Laravel transactions and row locks. PostgreSQL concurrency behavior is untested. |
| Duplicate posting protection | Implemented at service level for covered sources | Receipt and sale posting reject repeat attempts; concurrency races need PostgreSQL tests. |
| Batch traceability | Implemented for covered receipt/sale paths | Receipt and sale movements carry batch IDs. Other movement sources, returns, adjustments, and reconciliation workflows remain. |
| Perpetual weighted average | Implemented for initial receipt/sale path; verify rounding policy | Inbound values update the aggregate balance and average; sales use product-level average cost rather than batch cost. Test additional precision/rounding and many sequential movements before production. |
| FEFO | Implemented for expiry-tracked sale allocation | Eligible batches sort by expiry date then receipt date. No-expiry product allocation requires an explicit `fifo` policy argument; confirm this is the approved business policy before use. |
| Quarantine and rejected quantities | Partial | Damaged receipt quantities are quarantined and excluded from availability. Rejected quantities are excluded from stock. Schema cannot reliably apportion landed costs between accepted/damaged and rejected quantities; the service fails explicitly for an affected allocation case. |
| Single initial warehouse / later expansion | Schema and services are warehouse-aware | No reference-data seeder or enforced default-warehouse initialization is included. |
| AFN base currency and foreign currencies | Schema-ready, not initialized | Currency table permits at most one base currency but does not require AFN or seed AFN/USD/AED. |
| Multi-invoice allocations and unallocated advances | Schema-ready, not implemented | Payment/allocation tables exist; no allocation business logic or UI/API. |
| Full import workflow and partial receipts | Schema-ready, not implemented | Import/shipment/receipt structures exist; no order, shipment, or receiving API/UI. |
| Landed cost | Schema-ready with partial receipt integration | Receipt valuation can include allocated capitalizable shipment costs. No landed-cost allocation workflow/API; cost/disposition edge cases need business decisions and tests. |
| Sales and purchase returns | Schema-ready, not implemented | Models and schema exist; return posting and inventory/cost reversals are not included. |
| Expense partial payments | Schema-ready, not implemented | Expense/payment models exist; no workflow. |
| Audit logging | Schema/model only | AuditLog exists; no automatic or service-driven audit writer has been implemented. |
| No negative inventory | Guarded in service paths; concurrency unverified | Availability checks, locks, conditional quantity updates, and PostgreSQL checks are intended to prevent negative stock. Prove with concurrent PostgreSQL tests. |
| Dashboard, search, charts, pagination | Sarafi only | Existing dashboard and tables represent currency exchange, not Atlantic operations. |
| PDF / XLSX reporting | Sarafi PDF only; genuine XLSX absent | Existing “Excel” export is CSV, not `.xlsx`. Atlantic reports are not implemented. |
| Automation / notifications | Sarafi only | Existing queued transaction notification and scheduled daily summary are not Atlantic inventory/business automation. |
| University rubric auth/roles/middleware | Present in Sarafi | Existing registration/login/logout and role/permission middleware are not yet verified as complete Atlantic administration UX. |
| Unit / feature tests | Partial | Sarafi and model tests exist. Phase 2A focused tests cover a subset of the inventory engine. PostgreSQL and full Atlantic workflow suites are outstanding. |

## Database and schema risks

### Existing migration status

The latest recorded read-only status check found 8 base/Sarafi migrations run and all 11 Atlantic migrations pending in the local SQLite database. This report does not claim that any PostgreSQL environment has the same state. **Never infer deployment status from the local SQLite database.**

### Known schema gaps and impacts

1. **Rejected stock versus landed costs:** receipt lines combine accepted, damaged, and rejected quantities with a single batch reference. The schema has no rejected-goods cost/credit disposition or per-disposition landed-cost split. Do not silently capitalize costs for rejected quantities; obtain the approved accounting treatment and, if needed, schema approval.
2. **No-expiry batch allocation policy:** FEFO is defined for expiry-tracked products; the policy for products without expiry tracking needs explicit approval. Current service requires a policy argument and supports FIFO only.
3. **Default warehouse existence:** a partial unique index allows at most one default, not exactly one. Seed/configuration and validation are still needed.
4. **Base currency requirement:** the schema allows at most one base currency but does not require AFN, exactly one base currency, or seed reference currencies.
5. **Cross-record consistency:** foreign keys do not by themselves prove a receipt batch/product/source, sale batch/product, movement warehouse, or payment allocation party matches all related records. Services must validate these relationships; add constraints only with approved additive migrations.
6. **Database locking:** SQLite does not provide PostgreSQL-equivalent row locking. SQLite tests validate code paths but cannot validate `lockForUpdate()` concurrency guarantees.
7. **Migration rollback:** the Atlantic migrations are intentionally forward-only. Use backups and staged deployment; do not use `migrate:fresh`, rollback, or wipe against valuable data.
8. **PostgreSQL blocker correction:** the duplicate `purchases_supplier_invoice_unique` creation was removed from the PostgreSQL-only block, preserving its original partial unique index creation. Confirm the current working tree retains this edit before deploying.

## Verification record and limits

- Phase 1A and Phase 1B focused model test results were recorded in their completion messages.
- Latest Phase 2A focused result recorded: `InventoryPostingServiceTest`, **8 passed, 41 assertions**.
- Phase 2A Pint verification was not completed.
- No PostgreSQL 17 tests, parallel/concurrency tests, full suite, migration execution, or production-database operation is claimed for Phase 2A.
- The implementer was asked to stop further checking/testing due to usage quota. Treat the results above as the last recorded results, not a fresh verification.

## Recommended Codex continuation plan

Before changing anything, inspect the current Git status and preserve every existing staged, unstaged, and untracked change. Do not clean, reset, stash, or overwrite existing work.

1. **Finish Phase 2A verification:** Pint and PHP syntax checks for the inventory service files; rerun only focused tests if quota permits.
2. **Resolve inventory decisions:** approve the no-expiry allocation policy and rejected-goods landed-cost/accounting treatment. Do not invent policy or alter migrations without approval.
3. **Add PostgreSQL 17 validation:** run migrations only against a disposable PostgreSQL 17 database; add concurrent oversell, first-balance creation, duplicate-post race, rollback, and aggregate/batch reconciliation tests.
4. **Complete inventory domain cases:** stock adjustments, quarantine release/write-off, sales returns, purchase returns, inventory reconciliation, and any needed audit events. Do not expose routes until the application services and permission rules are defined.
5. **Reference data and access:** implement approved AFN/USD/AED, units, categories, default warehouse, Atlantic permissions, and user active-status enforcement.
6. **Implement APIs and Atlantic React modules** incrementally against the services; do not add direct database access to React.
7. **Connect Blade public catalog/content** to Laravel-managed shared data, including Brands, without duplicating business logic.
8. **Complete reporting and automation:** add actual `.xlsx` export if required, Atlantic reports, and operational queue/scheduler deployment checks.
9. **Demonstrate end-to-end:** create automated tests and a live demo covering procurement/receipt, inventory costing, FEFO sale, returns, payments, reports, and audit history.

## Instructions for ChatGPT Codex

- Treat this document as a handoff, not permission to change scope.
- Recheck actual source and Git status before implementation; this report is a dated snapshot.
- Preserve existing user changes and legacy Sarafi workflows.
- Do not run migrations against the configured application database.
- Do not modify environment credentials or install packages unless explicitly approved.
- Do not invent business rules to close gaps; request a decision or fail explicitly.
- Keep controllers/API routes, UI, and business logic separated.
- Report exact files changed and exact commands/results; distinguish SQLite validation from PostgreSQL validation.
