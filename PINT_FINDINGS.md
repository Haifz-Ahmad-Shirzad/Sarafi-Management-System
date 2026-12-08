# Existing Laravel Pint findings

Read-only `vendor/bin/pint --test` on 8 December 2026 reported 40 PHP files that do not match the current Pint rules. Pint was run in test mode and did not modify these files. The acceptance-specific files `database/seeders/DemoDataSeeder.php` and `tests/Feature/DemoDataSeederTest.php` pass targeted Pint checks.

No broad formatting changes were made. The existing findings are listed here so they can be reviewed separately from functional acceptance.

| File | Reported fixers |
| --- | --- |
| `app/Http/Controllers/AboutController.php` | `single_blank_line_at_eof` |
| `app/Http/Controllers/BlogController.php` | `function_declaration`, `control_structure_braces`, `trailing_comma_in_multiline`, `braces_position`, `not_operator_with_successor_space`, `blank_line_before_statement` |
| `app/Http/Controllers/ContactController.php` | `single_blank_line_at_eof` |
| `app/Http/Controllers/ServicesController.php` | `function_declaration`, `control_structure_braces`, `braces_position`, `not_operator_with_successor_space`, `blank_line_before_statement` |
| `app/Http/Controllers/TestController.php` | `single_quote`, `no_extra_blank_lines`, `single_blank_line_at_eof` |
| `app/Http/Requests/AllocateLandedCostRequest.php` | `single_blank_line_at_eof` |
| `app/Http/Requests/StoreExpenseRequest.php` | `single_blank_line_at_eof` |
| `app/Http/Requests/StoreGoodsReceiptRequest.php` | `single_blank_line_at_eof` |
| `app/Http/Requests/StoreImportOrderRequest.php` | `single_blank_line_at_eof` |
| `app/Http/Requests/StorePaymentRequest.php` | `single_blank_line_at_eof` |
| `app/Http/Requests/StoreSaleRequest.php` | `single_blank_line_at_eof` |
| `app/Http/Requests/StoreShipmentRequest.php` | `single_blank_line_at_eof` |
| `app/Http/Requests/WorkflowRequest.php` | `single_blank_line_at_eof` |
| `app/Services/Inventory/BatchAllocationService.php` | `line_ending`, `braces_position`, `single_line_empty_body` |
| `app/Services/Inventory/InventoryAvailabilityService.php` | `line_ending`, `unary_operator_spaces`, `braces_position`, `not_operator_with_successor_space`, `single_line_empty_body` |
| `app/Services/Inventory/InventoryPostingException.php` | `line_ending`, `single_line_empty_body` |
| `app/Services/Inventory/InventorySchemaGapException.php` | `line_ending`, `single_line_empty_body` |
| `app/Services/Inventory/WeightedAverageCostService.php` | `line_ending`, `unary_operator_spaces`, `not_operator_with_successor_space` |
| `classwork/file.php` | `single_quote`, `concat_space`, `no_closing_tag`, `cast_spaces`, `not_operator_with_successor_space`, `no_extra_blank_lines`, `single_blank_line_at_eof` |
| `classwork/FileAttach.php` | `single_space_around_construct`, `single_quote`, `include` |
| `classwork/function_Multiply.php` | `no_unneeded_control_parentheses`, `single_quote`, `blank_line_after_opening_tag`, `no_closing_tag`, `no_mixed_echo_print`, `no_extra_blank_lines`, `blank_line_before_statement`, `single_blank_line_at_eof` |
| `classwork/MagicConstants.php` | `no_unneeded_control_parentheses`, `single_quote`, `no_closing_tag`, `no_mixed_echo_print`, `no_extra_blank_lines`, `single_blank_line_at_eof` |
| `classwork/MySqlConnection.php` | `single_quote`, `blank_line_after_opening_tag`, `concat_space`, `no_alias_language_construct_call`, `no_closing_tag`, `no_mixed_echo_print`, `not_operator_with_successor_space`, `no_extra_blank_lines`, `single_blank_line_at_eof` |
| `classwork/StaticVar.php` | `blank_line_after_opening_tag`, `no_closing_tag`, `no_mixed_echo_print`, `no_extra_blank_lines`, `single_blank_line_at_eof` |
| `config/filesystems.php` | `concat_space`, `single_blank_line_at_eof` |
| `database/migrations/2026_11_15_100001_create_atlantic_catalog_tables.php` | `class_definition`, `line_ending`, `braces_position` |
| `database/migrations/2026_11_15_100002_add_atlantic_parties_and_user_status.php` | `class_definition`, `line_ending`, `braces_position` |
| `database/migrations/2026_11_15_100003_create_warehouses_table.php` | `class_definition`, `line_ending`, `braces_position` |
| `database/migrations/2026_11_15_100004_create_import_orders_and_purchases.php` | `class_definition`, `line_ending`, `braces_position` |
| `database/migrations/2026_11_15_100005_create_shipments_and_customs_tables.php` | `class_definition`, `line_ending`, `braces_position` |
| `database/migrations/2026_11_15_100006_create_goods_receipts_and_landed_cost_allocations.php` | `class_definition`, `line_ending`, `braces_position` |
| `database/migrations/2026_11_15_100007_create_batch_inventory_and_quarantine_tables.php` | `class_definition`, `line_ending`, `braces_position` |
| `database/migrations/2026_11_15_100008_create_sales_returns_and_batch_allocations.php` | `class_definition`, `line_ending`, `braces_position` |
| `database/migrations/2026_11_15_100009_create_payments_and_allocations.php` | `class_definition`, `line_ending`, `braces_position` |
| `database/migrations/2026_11_15_100010_create_expenses_and_expense_payments.php` | `class_definition`, `line_ending`, `braces_position` |
| `database/migrations/2026_11_15_100011_create_audit_logs_and_integrity_constraints.php` | `class_definition`, `single_quote`, `line_ending`, `braces_position` |
| `database/seeders/ReferenceDataSeeder.php` | `fully_qualified_strict_types`, `unary_operator_spaces`, `not_operator_with_successor_space`, `ordered_imports` |
| `public/dataJson/output.php` | `no_unneeded_control_parentheses`, `no_closing_tag`, `no_mixed_echo_print`, `single_blank_line_at_eof` |
| `tests/Feature/ApiManagementWorkflowTest.php` | `ordered_imports` |
| `tests/Feature/ManagementWorkflowTest.php` | `line_ending` |
