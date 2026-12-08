<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'location', 'is_default', 'is_active'])]
class Warehouse extends Model
{
    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function goodsReceipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function inventoryBalances(): HasMany
    {
        return $this->hasMany(InventoryBalance::class);
    }

    public function inventoryBatchBalances(): HasMany
    {
        return $this->hasMany(InventoryBatchBalance::class);
    }

    public function inventoryQuarantineBalances(): HasMany
    {
        return $this->hasMany(InventoryQuarantineBalance::class);
    }

    public function stockAdjustments(): HasMany
    {
        return $this->hasMany(StockAdjustment::class);
    }

    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function inventoryQuarantineMovements(): HasMany
    {
        return $this->hasMany(InventoryQuarantineMovement::class);
    }

    public function inventoryBatchMovements(): HasMany
    {
        return $this->hasMany(InventoryBatchMovement::class);
    }
}
