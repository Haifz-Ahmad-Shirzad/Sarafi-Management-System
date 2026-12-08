<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table): void {
            $table->id();
            $table->string('shipment_number')->unique();
            $table->foreignId('import_order_id')->constrained()->restrictOnDelete();
            $table->string('carrier')->nullable();
            $table->string('tracking_number')->nullable();
            $table->string('container_number')->nullable();
            $table->string('origin');
            $table->string('destination');
            $table->timestampTz('shipped_at')->nullable();
            $table->timestampTz('estimated_arrival_at')->nullable();
            $table->timestampTz('arrived_at')->nullable();
            $table->string('status', 24)->default('planned');
            $table->text('notes')->nullable();
            $table->timestampsTz();
            $table->index(['import_order_id', 'status']);
            $table->index('tracking_number');
        });

        Schema::create('shipment_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->restrictOnDelete();
            $table->foreignId('import_order_item_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('line_number');
            $table->decimal('shipped_quantity', 18, 3);
            $table->decimal('shipped_base_quantity', 18, 3);
            $table->timestampsTz();
            $table->unique(['shipment_id', 'line_number']);
            $table->index('import_order_item_id');
        });

        Schema::create('shipment_expenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->restrictOnDelete();
            $table->string('expense_type', 24);
            $table->string('description');
            $table->foreignId('provider_supplier_id')->nullable()->constrained('suppliers')->restrictOnDelete();
            $table->string('invoice_reference')->nullable();
            $table->char('currency_code', 3);
            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
            $table->decimal('amount', 18, 2);
            $table->decimal('exchange_rate_to_base', 18, 8);
            $table->decimal('amount_base', 18, 2);
            $table->boolean('capitalizable')->default(true);
            $table->string('allocation_method', 16)->default('value');
            $table->string('status', 16)->default('estimated');
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();
            $table->index(['shipment_id', 'expense_type']);
            $table->index('status');
        });

        Schema::create('customs_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->restrictOnDelete();
            $table->string('record_number');
            $table->string('customs_office')->nullable();
            $table->timestampTz('submitted_at')->nullable();
            $table->timestampTz('cleared_at')->nullable();
            $table->string('status', 16)->default('pending');
            $table->decimal('duty_amount', 18, 2)->default(0);
            $table->char('currency_code', 3);
            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
            $table->decimal('exchange_rate_to_base', 18, 8)->default(1);
            $table->decimal('duty_amount_base', 18, 2)->default(0);
            $table->string('document_reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestampsTz();
            $table->unique(['shipment_id', 'record_number']);
            $table->index(['shipment_id', 'status']);
        });
    }

    public function down(): void
    {
        throw new LogicException('Atlantic schema migrations are forward-only to protect business data.');
    }
};
