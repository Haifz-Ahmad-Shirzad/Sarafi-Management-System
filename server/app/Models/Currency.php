<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'symbol', 'is_base_currency', 'is_active'])]
class Currency extends Model
{
    protected $primaryKey = 'code';

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'is_base_currency' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function importOrders(): HasMany
    {
        return $this->hasMany(ImportOrder::class, 'currency_code', 'code');
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class, 'currency_code', 'code');
    }

    public function shipmentExpenses(): HasMany
    {
        return $this->hasMany(ShipmentExpense::class, 'currency_code', 'code');
    }

    public function customsRecords(): HasMany
    {
        return $this->hasMany(CustomsRecord::class, 'currency_code', 'code');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class, 'currency_code', 'code');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'currency_code', 'code');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'currency_code', 'code');
    }

    public function expensePayments(): HasMany
    {
        return $this->hasMany(ExpensePayment::class, 'currency_code', 'code');
    }
}
