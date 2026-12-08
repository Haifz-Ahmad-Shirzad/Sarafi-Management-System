<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'warehouse_id', 'quantity_on_hand', 'average_unit_cost', 'inventory_value'])]
class InventoryBalance extends Model
{
    protected function casts(): array
    {
        return [
            'quantity_on_hand' => 'decimal:3',
            'average_unit_cost' => 'decimal:2',
            'inventory_value' => 'decimal:2',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }
}
