<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['shipment_id', 'expense_type', 'description', 'provider_supplier_id', 'invoice_reference', 'currency_code', 'amount', 'exchange_rate_to_base', 'amount_base', 'capitalizable', 'allocation_method', 'status', 'recorded_by'])]
class ShipmentExpense extends Model
{
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'exchange_rate_to_base' => 'decimal:8',
            'amount_base' => 'decimal:2',
            'capitalizable' => 'boolean',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function providerSupplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'provider_supplier_id');
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'code');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function landedCostAllocations(): HasMany
    {
        return $this->hasMany(LandedCostAllocation::class);
    }
}
