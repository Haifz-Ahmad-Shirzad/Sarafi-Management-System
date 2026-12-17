<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stripe_test_checkouts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('session_id')->nullable()->unique();
            $table->string('currency', 3);
            $table->unsignedBigInteger('minor');
            $table->string('status')->default('pending');
            $table->timestampTz('paid_at')->nullable();
            $table->timestampsTz();
            $table->index(['sale_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stripe_test_checkouts');
    }
};
