<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table): void {
            $table->id();
            $table->string('sale_number')->unique();
            $table->foreignId('customer_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->date('document_date');
            $table->char('currency_code', 3);
            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
            $table->decimal('exchange_rate_to_base', 18, 8);
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('discount_total', 18, 2)->default(0);
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->decimal('total_amount_base', 18, 2)->default(0);
            $table->string('status', 16)->default('draft');
            $table->timestampTz('posted_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestampsTz();
            $table->index(['customer_id', 'document_date']);
            $table->index(['status', 'document_date']);
            $table->index(['warehouse_id', 'document_date']);
        });

        Schema::create('sale_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('line_number');
            $table->decimal('quantity', 18, 3);
            $table->decimal('conversion_factor', 18, 6);
            $table->decimal('base_quantity', 18, 3);
            $table->decimal('unit_price', 18, 2);
            $table->decimal('unit_price_base', 18, 2);
            $table->decimal('discount_amount', 18, 2)->default(0);
            $table->decimal('line_total', 18, 2);
            $table->decimal('line_total_base', 18, 2);
            $table->decimal('unit_cost_at_posting', 18, 2)->nullable();
            $table->decimal('cost_total_at_posting', 18, 2)->nullable();
            $table->timestampsTz();
            $table->unique(['sale_id', 'line_number']);
            $table->index('product_id');
        });

        Schema::create('sales_returns', function (Blueprint $table): void {
            $table->id();
            $table->string('return_number')->unique();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->date('return_date');
            $table->string('status', 16)->default('draft');
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->decimal('total_amount_base', 18, 2)->default(0);
            $table->text('reason');
            $table->timestampTz('posted_at')->nullable();
            $table->timestampsTz();
            $table->index(['sale_id', 'return_date']);
            $table->index('status');
        });

        Schema::create('sales_return_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sales_return_id')->constrained()->restrictOnDelete();
            $table->foreignId('sale_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_batch_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 3);
            $table->decimal('base_quantity', 18, 3);
            $table->decimal('unit_price', 18, 2);
            $table->decimal('line_total', 18, 2);
            $table->decimal('original_unit_cost', 18, 2);
            $table->decimal('original_cost_total', 18, 2);
            $table->boolean('restockable')->default(false);
            $table->text('notes')->nullable();
            $table->timestampsTz();
            $table->index('sale_item_id');
        });

        Schema::table('inventory_quarantine_movements', function (Blueprint $table): void {
            $table->foreign('sales_return_item_id', 'quarantine_sales_return_item_fk')
                ->references('id')->on('sales_return_items')->restrictOnDelete();
        });

        Schema::create('purchase_returns', function (Blueprint $table): void {
            $table->id();
            $table->string('return_number')->unique();
            $table->foreignId('purchase_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->date('return_date');
            $table->string('status', 16)->default('draft');
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->decimal('total_amount_base', 18, 2)->default(0);
            $table->text('reason');
            $table->timestampTz('posted_at')->nullable();
            $table->timestampsTz();
            $table->index(['purchase_id', 'return_date']);
            $table->index('status');
        });

        Schema::create('purchase_return_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_return_id')->constrained()->restrictOnDelete();
            $table->foreignId('purchase_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_batch_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 3);
            $table->decimal('base_quantity', 18, 3);
            $table->decimal('unit_cost', 18, 2);
            $table->decimal('line_total', 18, 2);
            $table->timestampsTz();
            $table->index('purchase_item_id');
        });

        Schema::create('sale_item_batch_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sale_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_batch_id')->constrained()->restrictOnDelete();
            $table->foreignId('inventory_batch_movement_id')->unique()->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 3);
            $table->decimal('base_quantity', 18, 3);
            $table->timestampsTz();
            $table->unique(['sale_item_id', 'product_batch_id']);
            $table->index('product_batch_id');
        });

        Schema::table('inventory_movements', function (Blueprint $table): void {
            $table->foreignId('sale_item_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('sales_return_item_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('purchase_return_item_id')->nullable()->constrained()->restrictOnDelete();
            $table->index('sale_item_id');
            $table->unique('sales_return_item_id');
            $table->unique('purchase_return_item_id');
        });
    }

    public function down(): void
    {
        throw new LogicException('Atlantic schema migrations are forward-only to protect business data.');
    }
};
