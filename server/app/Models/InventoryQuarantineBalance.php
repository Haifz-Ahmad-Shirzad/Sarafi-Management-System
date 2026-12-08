<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_batch_id', 'warehouse_id', 'quantity_quarantined'])]
class InventoryQuarantineBalance extends Model
{
    protected function casts(): array
    {
        return ['quantity_quarantined' => 'decimal:3'];
    }

    public function productBatch(): BelongsTo
    {
        return $this->belongsTo(ProductBatch::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }
}
