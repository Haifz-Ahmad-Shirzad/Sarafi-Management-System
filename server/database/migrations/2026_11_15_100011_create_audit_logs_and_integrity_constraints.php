<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event');
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->jsonb('old_values')->nullable();
            $table->jsonb('new_values')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->index(['subject_type', 'subject_id', 'created_at'], 'audit_subject_created_index');
            $table->index(['user_id', 'created_at'], 'audit_user_created_index');
            $table->index(['event', 'created_at'], 'audit_event_created_index');
        });

        DB::statement('CREATE UNIQUE INDEX purchases_supplier_invoice_unique ON purchases (supplier_id, supplier_invoice_number) WHERE supplier_invoice_number IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX sales_return_line_unique ON sales_return_items (sales_return_id, sale_item_id)');
        DB::statement('CREATE UNIQUE INDEX purchase_return_line_unique ON purchase_return_items (purchase_return_id, purchase_item_id)');

        $indexes = [
            'products_base_unit_index' => 'CREATE INDEX products_base_unit_index ON products (base_unit_id)',
            'import_orders_creator_index' => 'CREATE INDEX import_orders_creator_index ON import_orders (created_by)',
            'import_orders_currency_index' => 'CREATE INDEX import_orders_currency_index ON import_orders (currency_code)',
            'import_order_items_unit_index' => 'CREATE INDEX import_order_items_unit_index ON import_order_items (unit_id)',
            'purchases_import_order_index' => 'CREATE INDEX purchases_import_order_index ON purchases (import_order_id)',
            'purchases_warehouse_index' => 'CREATE INDEX purchases_warehouse_index ON purchases (warehouse_id)',
            'purchases_creator_index' => 'CREATE INDEX purchases_creator_index ON purchases (created_by)',
            'purchases_currency_index' => 'CREATE INDEX purchases_currency_index ON purchases (currency_code)',
            'purchase_items_unit_index' => 'CREATE INDEX purchase_items_unit_index ON purchase_items (unit_id)',
            'shipment_expenses_provider_index' => 'CREATE INDEX shipment_expenses_provider_index ON shipment_expenses (provider_supplier_id)',
            'shipment_expenses_currency_index' => 'CREATE INDEX shipment_expenses_currency_index ON shipment_expenses (currency_code)',
            'shipment_expenses_recorder_index' => 'CREATE INDEX shipment_expenses_recorder_index ON shipment_expenses (recorded_by)',
            'customs_records_currency_index' => 'CREATE INDEX customs_records_currency_index ON customs_records (currency_code)',
            'goods_receipts_receiver_index' => 'CREATE INDEX goods_receipts_receiver_index ON goods_receipts (received_by)',
            'goods_receipt_items_unit_index' => 'CREATE INDEX goods_receipt_items_unit_index ON goods_receipt_items (unit_id)',
            'goods_receipt_items_batch_index' => 'CREATE INDEX goods_receipt_items_batch_index ON goods_receipt_items (batch_id)',
            'landed_cost_allocations_user_index' => 'CREATE INDEX landed_cost_allocations_user_index ON landed_cost_allocations (allocated_by)',
            'product_batches_import_item_index' => 'CREATE INDEX product_batches_import_item_index ON product_batches (import_order_item_id)',
            'stock_adjustments_creator_index' => 'CREATE INDEX stock_adjustments_creator_index ON stock_adjustments (created_by)',
            'stock_adjustments_approver_index' => 'CREATE INDEX stock_adjustments_approver_index ON stock_adjustments (approved_by)',
            'quarantine_movements_warehouse_index' => 'CREATE INDEX quarantine_movements_warehouse_index ON inventory_quarantine_movements (warehouse_id)',
            'quarantine_movements_receipt_index' => 'CREATE INDEX quarantine_movements_receipt_index ON inventory_quarantine_movements (goods_receipt_item_id)',
            'quarantine_movements_adjustment_index' => 'CREATE INDEX quarantine_movements_adjustment_index ON inventory_quarantine_movements (stock_adjustment_item_id)',
            'quarantine_movements_creator_index' => 'CREATE INDEX quarantine_movements_creator_index ON inventory_quarantine_movements (created_by)',
            'inventory_movements_receipt_index' => 'CREATE INDEX inventory_movements_receipt_index ON inventory_movements (goods_receipt_item_id)',
            'inventory_movements_adjustment_index' => 'CREATE INDEX inventory_movements_adjustment_index ON inventory_movements (stock_adjustment_item_id)',
            'inventory_movements_sale_item_index' => 'CREATE INDEX inventory_movements_sale_item_index ON inventory_movements (sale_item_id)',
            'inventory_movements_sales_return_index' => 'CREATE INDEX inventory_movements_sales_return_index ON inventory_movements (sales_return_item_id)',
            'inventory_movements_purchase_return_index' => 'CREATE INDEX inventory_movements_purchase_return_index ON inventory_movements (purchase_return_item_id)',
            'inventory_movements_quarantine_index' => 'CREATE INDEX inventory_movements_quarantine_index ON inventory_movements (quarantine_movement_id)',
            'inventory_movements_creator_index' => 'CREATE INDEX inventory_movements_creator_index ON inventory_movements (created_by)',
            'inventory_batch_movements_warehouse_index' => 'CREATE INDEX inventory_batch_movements_warehouse_index ON inventory_batch_movements (warehouse_id)',
            'sales_creator_index' => 'CREATE INDEX sales_creator_index ON sales (created_by)',
            'sales_currency_index' => 'CREATE INDEX sales_currency_index ON sales (currency_code)',
            'sale_items_unit_index' => 'CREATE INDEX sale_items_unit_index ON sale_items (unit_id)',
            'sales_returns_creator_index' => 'CREATE INDEX sales_returns_creator_index ON sales_returns (created_by)',
            'sales_return_items_parent_index' => 'CREATE INDEX sales_return_items_parent_index ON sales_return_items (sales_return_id)',
            'sales_return_items_product_index' => 'CREATE INDEX sales_return_items_product_index ON sales_return_items (product_id)',
            'sales_return_items_unit_index' => 'CREATE INDEX sales_return_items_unit_index ON sales_return_items (unit_id)',
            'sales_return_items_batch_index' => 'CREATE INDEX sales_return_items_batch_index ON sales_return_items (product_batch_id)',
            'purchase_returns_creator_index' => 'CREATE INDEX purchase_returns_creator_index ON purchase_returns (created_by)',
            'purchase_return_items_parent_index' => 'CREATE INDEX purchase_return_items_parent_index ON purchase_return_items (purchase_return_id)',
            'purchase_return_items_product_index' => 'CREATE INDEX purchase_return_items_product_index ON purchase_return_items (product_id)',
            'purchase_return_items_unit_index' => 'CREATE INDEX purchase_return_items_unit_index ON purchase_return_items (unit_id)',
            'purchase_return_items_batch_index' => 'CREATE INDEX purchase_return_items_batch_index ON purchase_return_items (product_batch_id)',
            'sale_batch_allocations_movement_index' => 'CREATE INDEX sale_batch_allocations_movement_index ON sale_item_batch_allocations (inventory_batch_movement_id)',
            'payments_currency_index' => 'CREATE INDEX payments_currency_index ON payments (currency_code)',
            'payments_reversal_index' => 'CREATE INDEX payments_reversal_index ON payments (reversal_of_payment_id)',
            'payments_recorder_index' => 'CREATE INDEX payments_recorder_index ON payments (recorded_by)',
            'customer_allocations_payment_index' => 'CREATE INDEX customer_allocations_payment_index ON customer_payment_allocations (payment_id)',
            'customer_allocations_creator_index' => 'CREATE INDEX customer_allocations_creator_index ON customer_payment_allocations (created_by)',
            'supplier_allocations_payment_index' => 'CREATE INDEX supplier_allocations_payment_index ON supplier_payment_allocations (payment_id)',
            'supplier_allocations_creator_index' => 'CREATE INDEX supplier_allocations_creator_index ON supplier_payment_allocations (created_by)',
            'expenses_creator_index' => 'CREATE INDEX expenses_creator_index ON expenses (created_by)',
            'expenses_currency_index' => 'CREATE INDEX expenses_currency_index ON expenses (currency_code)',
            'expense_payments_currency_index' => 'CREATE INDEX expense_payments_currency_index ON expense_payments (currency_code)',
            'expense_payments_recorder_index' => 'CREATE INDEX expense_payments_recorder_index ON expense_payments (recorded_by)',
        ];

        foreach ($indexes as $statement) {
            DB::statement($statement);
        }

        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        $constraints = [
            "ALTER TABLE units ADD CONSTRAINT units_decimal_places_check CHECK (decimal_places BETWEEN 0 AND 3)",
            "ALTER TABLE products ADD CONSTRAINT products_reorder_level_check CHECK (reorder_level >= 0)",
            "ALTER TABLE products ADD CONSTRAINT products_default_costs_check CHECK (default_purchase_cost >= 0 AND default_sale_price >= 0)",
            "ALTER TABLE products ADD CONSTRAINT products_weight_check CHECK (net_weight_kg IS NULL OR net_weight_kg > 0)",
            "ALTER TABLE customers ADD CONSTRAINT customers_type_check CHECK (customer_type IN ('individual', 'business'))",
            "ALTER TABLE import_orders ADD CONSTRAINT import_orders_status_check CHECK (status IN ('draft', 'confirmed', 'partially_shipped', 'shipped', 'received', 'closed', 'cancelled'))",
            "ALTER TABLE import_orders ADD CONSTRAINT import_orders_rate_check CHECK (exchange_rate_to_base > 0)",
            "ALTER TABLE import_order_items ADD CONSTRAINT import_order_items_quantity_check CHECK (ordered_quantity > 0 AND conversion_factor > 0 AND ordered_base_quantity > 0 AND unit_price >= 0 AND line_total >= 0)",
            "ALTER TABLE purchases ADD CONSTRAINT purchases_status_check CHECK (status IN ('draft', 'posted', 'void'))",
            "ALTER TABLE purchases ADD CONSTRAINT purchases_amounts_check CHECK (exchange_rate_to_base > 0 AND subtotal >= 0 AND discount_total >= 0 AND total_amount >= 0 AND total_amount_base >= 0)",
            "ALTER TABLE purchase_items ADD CONSTRAINT purchase_items_amounts_check CHECK (quantity > 0 AND conversion_factor > 0 AND base_quantity > 0 AND unit_cost >= 0 AND unit_cost_base >= 0 AND discount_amount >= 0 AND line_total >= 0 AND line_total_base >= 0)",
            "ALTER TABLE shipments ADD CONSTRAINT shipments_status_check CHECK (status IN ('planned', 'in_transit', 'arrived', 'customs_hold', 'cleared', 'receiving', 'received', 'closed', 'cancelled'))",
            "ALTER TABLE shipment_items ADD CONSTRAINT shipment_items_quantity_check CHECK (shipped_quantity > 0 AND shipped_base_quantity > 0)",
            "ALTER TABLE shipment_expenses ADD CONSTRAINT shipment_expenses_type_check CHECK (expense_type IN ('freight', 'insurance', 'customs', 'handling', 'transport', 'other'))",
            "ALTER TABLE shipment_expenses ADD CONSTRAINT shipment_expenses_amount_check CHECK (amount >= 0 AND exchange_rate_to_base > 0 AND amount_base >= 0)",
            "ALTER TABLE shipment_expenses ADD CONSTRAINT shipment_expenses_method_check CHECK (allocation_method IN ('value', 'quantity', 'weight', 'manual'))",
            "ALTER TABLE shipment_expenses ADD CONSTRAINT shipment_expenses_status_check CHECK (status IN ('estimated', 'confirmed', 'allocated', 'void'))",
            "ALTER TABLE customs_records ADD CONSTRAINT customs_records_status_check CHECK (status IN ('pending', 'held', 'cleared', 'rejected'))",
            "ALTER TABLE customs_records ADD CONSTRAINT customs_records_amount_check CHECK (duty_amount >= 0 AND exchange_rate_to_base > 0 AND duty_amount_base >= 0)",
            "ALTER TABLE goods_receipts ADD CONSTRAINT goods_receipts_source_check CHECK (shipment_id IS NOT NULL OR purchase_id IS NOT NULL)",
            "ALTER TABLE goods_receipts ADD CONSTRAINT goods_receipts_status_check CHECK (status IN ('draft', 'inspected', 'cost_pending', 'posted', 'void'))",
            "ALTER TABLE goods_receipt_items ADD CONSTRAINT goods_receipt_items_source_check CHECK (shipment_item_id IS NOT NULL OR purchase_item_id IS NOT NULL)",
            "ALTER TABLE goods_receipt_items ADD CONSTRAINT goods_receipt_items_quantities_check CHECK (quantity_received >= 0 AND quantity_accepted >= 0 AND quantity_damaged >= 0 AND quantity_rejected >= 0 AND conversion_factor > 0 AND quantity_received = quantity_accepted + quantity_damaged + quantity_rejected)",
            "ALTER TABLE landed_cost_allocations ADD CONSTRAINT landed_cost_allocations_amount_check CHECK (allocation_basis >= 0 AND allocated_amount_base >= 0)",
            "ALTER TABLE product_batches ADD CONSTRAINT product_batches_dates_check CHECK (manufacturing_date IS NULL OR expiry_date IS NULL OR expiry_date >= manufacturing_date)",
            "ALTER TABLE product_batches ADD CONSTRAINT product_batches_status_check CHECK (status IN ('active', 'quarantined', 'expired', 'recalled', 'closed'))",
            "ALTER TABLE inventory_balances ADD CONSTRAINT inventory_balances_values_check CHECK (quantity_on_hand >= 0 AND average_unit_cost >= 0 AND inventory_value >= 0)",
            "ALTER TABLE inventory_batch_balances ADD CONSTRAINT inventory_batch_balances_quantity_check CHECK (quantity_on_hand >= 0)",
            "ALTER TABLE inventory_quarantine_balances ADD CONSTRAINT inventory_quarantine_balances_quantity_check CHECK (quantity_quarantined >= 0)",
            "ALTER TABLE stock_adjustments ADD CONSTRAINT stock_adjustments_status_check CHECK (status IN ('draft', 'posted', 'void'))",
            "ALTER TABLE stock_adjustment_items ADD CONSTRAINT stock_adjustment_items_quantity_check CHECK (quantity_delta <> 0 AND (unit_cost IS NULL OR unit_cost >= 0))",
            "ALTER TABLE inventory_quarantine_movements ADD CONSTRAINT inventory_quarantine_movements_values_check CHECK (movement_type IN ('hold', 'released', 'disposed', 'returned') AND quantity > 0)",
            "ALTER TABLE inventory_movements ADD CONSTRAINT inventory_movements_type_check CHECK (movement_type IN ('receipt', 'sale', 'sales_return', 'purchase_return', 'adjustment_in', 'adjustment_out', 'quarantine_write_off'))",
            "ALTER TABLE inventory_movements ADD CONSTRAINT inventory_movements_values_check CHECK (quantity_delta <> 0 AND unit_cost >= 0 AND total_cost >= 0 AND balance_quantity_after >= 0 AND average_cost_after >= 0 AND inventory_value_after >= 0)",
            "ALTER TABLE inventory_movements ADD CONSTRAINT inventory_movements_exact_source_check CHECK (num_nonnulls(goods_receipt_item_id, stock_adjustment_item_id, sale_item_id, sales_return_item_id, purchase_return_item_id, quarantine_movement_id) = 1)",
            "ALTER TABLE inventory_batch_movements ADD CONSTRAINT inventory_batch_movements_values_check CHECK (quantity_delta <> 0 AND quantity_after >= 0)",
            "ALTER TABLE sales ADD CONSTRAINT sales_status_check CHECK (status IN ('draft', 'posted', 'void'))",
            "ALTER TABLE sales ADD CONSTRAINT sales_amounts_check CHECK (exchange_rate_to_base > 0 AND subtotal >= 0 AND discount_total >= 0 AND total_amount >= 0 AND total_amount_base >= 0)",
            "ALTER TABLE sale_items ADD CONSTRAINT sale_items_amounts_check CHECK (quantity > 0 AND conversion_factor > 0 AND base_quantity > 0 AND unit_price >= 0 AND unit_price_base >= 0 AND discount_amount >= 0 AND line_total >= 0 AND line_total_base >= 0 AND (unit_cost_at_posting IS NULL OR unit_cost_at_posting >= 0) AND (cost_total_at_posting IS NULL OR cost_total_at_posting >= 0))",
            "ALTER TABLE sales_returns ADD CONSTRAINT sales_returns_status_check CHECK (status IN ('draft', 'posted', 'void') AND total_amount >= 0 AND total_amount_base >= 0)",
            "ALTER TABLE sales_return_items ADD CONSTRAINT sales_return_items_values_check CHECK (quantity > 0 AND base_quantity > 0 AND unit_price >= 0 AND line_total >= 0 AND original_unit_cost >= 0 AND original_cost_total >= 0 AND (NOT restockable OR product_batch_id IS NOT NULL))",
            "ALTER TABLE purchase_returns ADD CONSTRAINT purchase_returns_status_check CHECK (status IN ('draft', 'posted', 'void') AND total_amount >= 0 AND total_amount_base >= 0)",
            "ALTER TABLE purchase_return_items ADD CONSTRAINT purchase_return_items_values_check CHECK (quantity > 0 AND base_quantity > 0 AND unit_cost >= 0 AND line_total >= 0)",
            "ALTER TABLE sale_item_batch_allocations ADD CONSTRAINT sale_item_batch_allocations_quantity_check CHECK (quantity > 0 AND base_quantity > 0)",
            "ALTER TABLE inventory_quarantine_movements ADD CONSTRAINT quarantine_movements_source_check CHECK ((movement_type = 'hold' AND num_nonnulls(goods_receipt_item_id, sales_return_item_id) = 1 AND stock_adjustment_item_id IS NULL) OR (movement_type = 'released' AND stock_adjustment_item_id IS NOT NULL AND goods_receipt_item_id IS NULL AND sales_return_item_id IS NULL) OR (movement_type = 'returned' AND sales_return_item_id IS NOT NULL AND goods_receipt_item_id IS NULL AND stock_adjustment_item_id IS NULL) OR (movement_type = 'disposed' AND goods_receipt_item_id IS NULL AND stock_adjustment_item_id IS NULL AND sales_return_item_id IS NULL))",
            "ALTER TABLE payments ADD CONSTRAINT payments_party_check CHECK ((customer_id IS NOT NULL AND supplier_id IS NULL) OR (customer_id IS NULL AND supplier_id IS NOT NULL))",
            "ALTER TABLE payments ADD CONSTRAINT payments_direction_check CHECK (direction IN ('in', 'out') AND payment_kind IN ('receipt', 'supplier_payment', 'customer_refund', 'supplier_refund', 'reversal') AND payment_method IN ('cash', 'bank_transfer', 'card', 'other') AND amount > 0 AND exchange_rate_to_base > 0 AND amount_base >= 0 AND status IN ('draft', 'posted', 'void'))",
            "ALTER TABLE customer_payment_allocations ADD CONSTRAINT customer_allocations_target_check CHECK ((sale_id IS NOT NULL AND sales_return_id IS NULL) OR (sale_id IS NULL AND sales_return_id IS NOT NULL))",
            "ALTER TABLE customer_payment_allocations ADD CONSTRAINT customer_allocations_amount_check CHECK (amount > 0 AND amount_base >= 0)",
            "ALTER TABLE supplier_payment_allocations ADD CONSTRAINT supplier_allocations_target_check CHECK ((purchase_id IS NOT NULL AND purchase_return_id IS NULL) OR (purchase_id IS NULL AND purchase_return_id IS NOT NULL))",
            "ALTER TABLE supplier_payment_allocations ADD CONSTRAINT supplier_allocations_amount_check CHECK (amount > 0 AND amount_base >= 0)",
            "ALTER TABLE expenses ADD CONSTRAINT expenses_values_check CHECK (amount > 0 AND exchange_rate_to_base > 0 AND amount_base >= 0 AND status IN ('draft', 'posted', 'void'))",
            "ALTER TABLE expense_payments ADD CONSTRAINT expense_payments_values_check CHECK (amount > 0 AND exchange_rate_to_base > 0 AND amount_base >= 0 AND payment_method IN ('cash', 'bank_transfer', 'card', 'other') AND status IN ('draft', 'posted', 'void'))",
        ];

        foreach ($constraints as $constraint) {
            DB::statement($constraint);
        }

        DB::statement("CREATE UNIQUE INDEX payments_external_reference_unique ON payments (external_reference) WHERE external_reference IS NOT NULL");
    }

    public function down(): void
    {
        throw new LogicException('Atlantic schema migrations are forward-only to protect business data.');
    }
};
