<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestampTz('ordered_at');
            $table->char('currency_code', 3);
            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
            $table->decimal('exchange_rate_to_base', 18, 8);
            $table->string('status', 24)->default('draft');
            $table->text('notes')->nullable();
            $table->timestampsTz();
            $table->index(['supplier_id', 'ordered_at']);
            $table->index('status');
        });

        Schema::create('import_order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('import_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('line_number');
            $table->decimal('ordered_quantity', 18, 3);
            $table->decimal('conversion_factor', 18, 6);
            $table->decimal('ordered_base_quantity', 18, 3);
            $table->decimal('unit_price', 18, 2);
            $table->decimal('line_total', 18, 2);
            $table->timestampsTz();
            $table->unique(['import_order_id', 'line_number']);
            $table->index('product_id');
        });

        Schema::create('purchases', function (Blueprint $table): void {
            $table->id();
            $table->string('purchase_number')->unique();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('import_order_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('supplier_invoice_number')->nullable();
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
            $table->index(['supplier_id', 'document_date']);
            $table->index(['status', 'document_date']);
        });

        Schema::create('purchase_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->foreignId('import_order_item_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedInteger('line_number');
            $table->decimal('quantity', 18, 3);
            $table->decimal('conversion_factor', 18, 6);
            $table->decimal('base_quantity', 18, 3);
            $table->decimal('unit_cost', 18, 2);
            $table->decimal('unit_cost_base', 18, 2);
            $table->decimal('discount_amount', 18, 2)->default(0);
            $table->decimal('line_total', 18, 2);
            $table->decimal('line_total_base', 18, 2);
            $table->timestampsTz();
            $table->unique(['purchase_id', 'line_number']);
            $table->index('product_id');
            $table->index('import_order_item_id');
        });
    }

    public function down(): void
    {
        throw new LogicException('Atlantic schema migrations are forward-only to protect business data.');
    }
};
