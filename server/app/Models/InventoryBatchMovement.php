<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['inventory_movement_id', 'product_batch_id', 'warehouse_id', 'quantity_delta', 'quantity_after', 'moved_at'])]
class InventoryBatchMovement extends Model
{
    protected function casts(): array
    {
        return [
            'quantity_delta' => 'decimal:3',
            'quantity_after' => 'decimal:3',
            'moved_at' => 'datetime',
        ];
    }

    public function inventoryMovement(): BelongsTo
    {
        return $this->belongsTo(InventoryMovement::class);
    }

    public function productBatch(): BelongsTo
    {
        return $this->belongsTo(ProductBatch::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function saleItemBatchAllocation(): HasOne
    {
        return $this->hasOne(SaleItemBatchAllocation::class);
    }
}
