<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_batches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('batch_number');
            $table->date('manufacturing_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->foreignId('supplier_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('import_order_item_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('status', 16)->default('active');
            $table->text('notes')->nullable();
            $table->timestampsTz();
            $table->index(['product_id', 'expiry_date']);
            $table->index(['supplier_id', 'batch_number']);
            $table->index('status');
        });

        DB::statement('CREATE UNIQUE INDEX product_batches_supplier_identity_unique ON product_batches (product_id, supplier_id, batch_number) WHERE supplier_id IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX product_batches_no_supplier_identity_unique ON product_batches (product_id, batch_number) WHERE supplier_id IS NULL');

        Schema::table('goods_receipt_items', function (Blueprint $table): void {
            $table->foreign('batch_id')->references('id')->on('product_batches')->restrictOnDelete();
        });

        Schema::create('inventory_balances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity_on_hand', 18, 3)->default(0);
            $table->decimal('average_unit_cost', 18, 2)->default(0);
            $table->decimal('inventory_value', 18, 2)->default(0);
            $table->timestampsTz();
            $table->unique(['product_id', 'warehouse_id']);
        });

        Schema::create('inventory_batch_balances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_batch_id')->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity_on_hand', 18, 3)->default(0);
            $table->timestampsTz();
            $table->unique(['product_batch_id', 'warehouse_id']);
        });

        Schema::create('inventory_quarantine_balances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_batch_id')->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity_quarantined', 18, 3)->default(0);
            $table->timestampsTz();
            $table->unique(['product_batch_id', 'warehouse_id']);
        });

        Schema::create('stock_adjustments', function (Blueprint $table): void {
            $table->id();
            $table->string('adjustment_number')->unique();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('status', 16)->default('draft');
            $table->text('reason');
            $table->timestampTz('posted_at')->nullable();
            $table->timestampsTz();
            $table->index(['warehouse_id', 'status']);
        });

        Schema::create('stock_adjustment_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('stock_adjustment_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_batch_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity_delta', 18, 3);
            $table->decimal('unit_cost', 18, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestampsTz();
            $table->unique(['stock_adjustment_id', 'product_batch_id']);
        });

        Schema::create('inventory_quarantine_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_batch_id')->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->string('movement_type', 16);
            $table->decimal('quantity', 18, 3);
            $table->foreignId('goods_receipt_item_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('stock_adjustment_item_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('sales_return_item_id')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->text('reason');
            $table->timestampTz('moved_at');
            $table->timestampsTz();
            $table->index(['product_batch_id', 'warehouse_id', 'moved_at'], 'quarantine_batch_history_index');
        });

        Schema::create('inventory_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_batch_id')->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->string('movement_type', 20);
            $table->decimal('quantity_delta', 18, 3);
            $table->decimal('unit_cost', 18, 2);
            $table->decimal('total_cost', 18, 2);
            $table->decimal('balance_quantity_after', 18, 3);
            $table->decimal('average_cost_after', 18, 2);
            $table->decimal('inventory_value_after', 18, 2);
            $table->foreignId('goods_receipt_item_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('stock_adjustment_item_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('quarantine_movement_id')->nullable()->constrained('inventory_quarantine_movements')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestampTz('moved_at');
            $table->timestampsTz();
            $table->unique('goods_receipt_item_id');
            $table->unique('stock_adjustment_item_id');
            $table->unique('quarantine_movement_id');
            $table->index(['product_id', 'warehouse_id', 'moved_at'], 'inventory_product_history_index');
            $table->index('movement_type');
        });

        Schema::create('inventory_batch_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('inventory_movement_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('product_batch_id')->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity_delta', 18, 3);
            $table->decimal('quantity_after', 18, 3);
            $table->timestampTz('moved_at');
            $table->timestampsTz();
            $table->index(['product_batch_id', 'warehouse_id', 'moved_at'], 'inventory_batch_history_index');
        });
    }

    public function down(): void
    {
        throw new LogicException('Atlantic schema migrations are forward-only to protect business data.');
    }
};
