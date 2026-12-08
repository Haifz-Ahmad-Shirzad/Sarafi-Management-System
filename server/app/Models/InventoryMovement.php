<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['product_id', 'product_batch_id', 'warehouse_id', 'movement_type', 'quantity_delta', 'unit_cost', 'total_cost', 'balance_quantity_after', 'average_cost_after', 'inventory_value_after', 'goods_receipt_item_id', 'stock_adjustment_item_id', 'quarantine_movement_id', 'sale_item_id', 'sales_return_item_id', 'purchase_return_item_id', 'created_by', 'moved_at'])]
class InventoryMovement extends Model
{
    protected function casts(): array
    {
        return [
            'quantity_delta' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'balance_quantity_after' => 'decimal:3',
            'average_cost_after' => 'decimal:2',
            'inventory_value_after' => 'decimal:2',
            'moved_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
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

    public function quarantineMovement(): BelongsTo
    {
        return $this->belongsTo(InventoryQuarantineMovement::class);
    }

    public function saleItem(): BelongsTo
    {
        return $this->belongsTo(SaleItem::class);
    }

    public function salesReturnItem(): BelongsTo
    {
        return $this->belongsTo(SalesReturnItem::class);
    }

    public function purchaseReturnItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseReturnItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function batchMovement(): HasOne
    {
        return $this->hasOne(InventoryBatchMovement::class);
    }
}
