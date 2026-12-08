<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('goods_receipts', function (Blueprint $table): void {
            $table->id();
            $table->string('receipt_number')->unique();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->foreignId('shipment_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('purchase_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestampTz('received_at');
            $table->foreignId('received_by')->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('draft');
            $table->text('notes')->nullable();
            $table->timestampTz('posted_at')->nullable();
            $table->timestampsTz();
            $table->index(['shipment_id', 'received_at']);
            $table->index(['purchase_id', 'received_at']);
            $table->index(['warehouse_id', 'status']);
        });

        Schema::create('goods_receipt_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('goods_receipt_id')->constrained()->restrictOnDelete();
            $table->foreignId('shipment_item_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('purchase_item_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('line_number');
            $table->decimal('quantity_received', 18, 3)->default(0);
            $table->decimal('quantity_accepted', 18, 3)->default(0);
            $table->decimal('quantity_damaged', 18, 3)->default(0);
            $table->decimal('quantity_rejected', 18, 3)->default(0);
            $table->decimal('conversion_factor', 18, 6);
            $table->foreignId('batch_id')->nullable();
            $table->string('rejection_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestampsTz();
            $table->unique(['goods_receipt_id', 'line_number']);
            $table->index('shipment_item_id');
            $table->index('purchase_item_id');
            $table->index('product_id');
        });

        Schema::create('landed_cost_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shipment_expense_id')->constrained()->restrictOnDelete();
            $table->foreignId('goods_receipt_item_id')->constrained()->restrictOnDelete();
            $table->decimal('allocation_basis', 18, 6)->default(0);
            $table->decimal('allocated_amount_base', 18, 2);
            $table->foreignId('allocated_by')->constrained('users')->restrictOnDelete();
            $table->timestampTz('allocated_at');
            $table->timestampsTz();
            $table->unique(['shipment_expense_id', 'goods_receipt_item_id']);
            $table->index('goods_receipt_item_id');
        });
    }

    public function down(): void
    {
        throw new LogicException('Atlantic schema migrations are forward-only to protect business data.');
    }
};
