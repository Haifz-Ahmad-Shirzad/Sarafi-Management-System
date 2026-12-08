<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['product_batch_id', 'warehouse_id', 'movement_type', 'quantity', 'goods_receipt_item_id', 'stock_adjustment_item_id', 'sales_return_item_id', 'created_by', 'reason', 'moved_at'])]
class InventoryQuarantineMovement extends Model
{
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'moved_at' => 'datetime',
        ];
    }

    public function productBatch(): BelongsTo
    {
        return $this->belongsTo(ProductBatch::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function goodsReceiptItem(): BelongsTo
    {
        return $this->belongsTo(GoodsReceiptItem::class);
    }

    public function stockAdjustmentItem(): BelongsTo
    {
        return $this->belongsTo(StockAdjustmentItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function inventoryMovement(): HasOne
    {
        return $this->hasOne(InventoryMovement::class, 'quarantine_movement_id');
    }
}
