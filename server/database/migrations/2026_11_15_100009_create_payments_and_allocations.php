<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->string('payment_number')->unique();
            $table->foreignId('customer_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('direction', 8);
            $table->string('payment_kind', 24);
            $table->string('payment_method', 20);
            $table->decimal('amount', 18, 2);
            $table->char('currency_code', 3);
            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
            $table->decimal('exchange_rate_to_base', 18, 8);
            $table->decimal('amount_base', 18, 2);
            $table->timestampTz('paid_at');
            $table->string('external_reference')->nullable();
            $table->string('status', 12)->default('draft');
            $table->foreignId('reversal_of_payment_id')->nullable()->constrained('payments')->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->timestampsTz();
            $table->index(['customer_id', 'paid_at']);
            $table->index(['supplier_id', 'paid_at']);
            $table->index(['direction', 'status', 'paid_at'], 'payments_status_date_index');
            $table->index('external_reference');
        });

        Schema::create('customer_payment_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->foreignId('sale_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('sales_return_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('reverses_allocation_id')->nullable()->constrained('customer_payment_allocations')->restrictOnDelete();
            $table->decimal('amount', 18, 2);
            $table->decimal('amount_base', 18, 2);
            $table->timestampTz('allocated_at');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();
            $table->index(['sale_id', 'allocated_at']);
            $table->index(['sales_return_id', 'allocated_at']);
            $table->index('reverses_allocation_id');
        });

        Schema::create('supplier_payment_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->foreignId('purchase_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('purchase_return_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('reverses_allocation_id')->nullable()->constrained('supplier_payment_allocations')->restrictOnDelete();
            $table->decimal('amount', 18, 2);
            $table->decimal('amount_base', 18, 2);
            $table->timestampTz('allocated_at');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();
            $table->index(['purchase_id', 'allocated_at']);
            $table->index(['purchase_return_id', 'allocated_at']);
            $table->index('reverses_allocation_id');
        });
    }

    public function down(): void
    {
        throw new LogicException('Atlantic schema migrations are forward-only to protect business data.');
    }
};
