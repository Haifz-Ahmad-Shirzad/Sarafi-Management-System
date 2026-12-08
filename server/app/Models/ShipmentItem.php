<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['shipment_id', 'import_order_item_id', 'line_number', 'shipped_quantity', 'shipped_base_quantity'])]
class ShipmentItem extends Model
{
    protected function casts(): array
    {
        return [
            'line_number' => 'integer',
            'shipped_quantity' => 'decimal:3',
            'shipped_base_quantity' => 'decimal:3',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function importOrderItem(): BelongsTo
    {
        return $this->belongsTo(ImportOrderItem::class);
    }

    public function goodsReceiptItems(): HasMany
    {
        return $this->hasMany(GoodsReceiptItem::class);
    }
}
