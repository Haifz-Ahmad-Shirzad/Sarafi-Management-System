<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
        });

        Schema::create('expenses', function (Blueprint $table): void {
            $table->id();
            $table->string('expense_number')->unique();
            $table->foreignId('expense_category_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->date('expense_date');
            $table->text('description');
            $table->decimal('amount', 18, 2);
            $table->char('currency_code', 3);
            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
            $table->decimal('exchange_rate_to_base', 18, 8);
            $table->decimal('amount_base', 18, 2);
            $table->string('status', 16)->default('draft');
            $table->text('notes')->nullable();
            $table->timestampTz('posted_at')->nullable();
            $table->timestampsTz();
            $table->index(['expense_category_id', 'expense_date']);
            $table->index(['status', 'expense_date']);
        });

        Schema::create('expense_payments', function (Blueprint $table): void {
            $table->id();
            $table->string('payment_number')->unique();
            $table->foreignId('expense_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 18, 2);
            $table->char('currency_code', 3);
            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
            $table->decimal('exchange_rate_to_base', 18, 8);
            $table->decimal('amount_base', 18, 2);
            $table->string('payment_method', 20);
            $table->string('external_reference')->nullable();
            $table->timestampTz('paid_at');
            $table->string('status', 12)->default('draft');
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->timestampsTz();
            $table->index(['expense_id', 'paid_at']);
            $table->index(['status', 'paid_at']);
        });
    }

    public function down(): void
    {
        throw new LogicException('Atlantic schema migrations are forward-only to protect business data.');
    }
};
