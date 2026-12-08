<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['purchase_id', 'product_id', 'unit_id', 'import_order_item_id', 'line_number', 'quantity', 'conversion_factor', 'base_quantity', 'unit_cost', 'unit_cost_base', 'discount_amount', 'line_total', 'line_total_base'])]
class PurchaseItem extends Model
{
    protected function casts(): array
    {
        return [
            'line_number' => 'integer',
            'quantity' => 'decimal:3',
            'conversion_factor' => 'decimal:6',
            'base_quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'unit_cost_base' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'line_total' => 'decimal:2',
            'line_total_base' => 'decimal:2',
        ];
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function importOrderItem(): BelongsTo
    {
        return $this->belongsTo(ImportOrderItem::class);
    }

    public function goodsReceiptItems(): HasMany
    {
        return $this->hasMany(GoodsReceiptItem::class);
    }

    public function returnItems(): HasMany
    {
        return $this->hasMany(PurchaseReturnItem::class);
    }
}
