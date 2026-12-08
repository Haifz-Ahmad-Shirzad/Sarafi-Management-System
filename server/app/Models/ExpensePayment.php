<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['payment_number', 'expense_id', 'amount', 'currency_code', 'exchange_rate_to_base', 'amount_base', 'payment_method', 'external_reference', 'paid_at', 'status', 'recorded_by', 'notes'])]
class ExpensePayment extends Model
{
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'exchange_rate_to_base' => 'decimal:8',
            'amount_base' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'code');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
