<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exchange_transactions', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('type', 10);
            $table->char('from_currency', 3);
            $table->char('to_currency', 3);
            $table->decimal('amount', 15, 2);
            $table->decimal('rate', 15, 6);
            $table->decimal('converted_amount', 15, 2);
            $table->decimal('fee', 15, 2)->default(0);
            $table->string('status', 20)->default('completed');
            $table->timestamp('transaction_date');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['transaction_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_transactions');
    }
};
