<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['sale_id', 'product_id', 'unit_id', 'line_number', 'quantity', 'conversion_factor', 'base_quantity', 'unit_price', 'unit_price_base', 'discount_amount', 'line_total', 'line_total_base', 'unit_cost_at_posting', 'cost_total_at_posting'])]
class SaleItem extends Model
{
    protected function casts(): array
    {
        return [
            'line_number' => 'integer',
            'quantity' => 'decimal:3',
            'conversion_factor' => 'decimal:6',
            'base_quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'unit_price_base' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'line_total' => 'decimal:2',
            'line_total_base' => 'decimal:2',
            'unit_cost_at_posting' => 'decimal:2',
            'cost_total_at_posting' => 'decimal:2',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function batchAllocations(): HasMany
    {
        return $this->hasMany(SaleItemBatchAllocation::class);
    }

    public function returnItems(): HasMany
    {
        return $this->hasMany(SalesReturnItem::class);
    }

    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }
}
