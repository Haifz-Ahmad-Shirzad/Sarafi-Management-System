<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['product_id', 'batch_number', 'manufacturing_date', 'expiry_date', 'supplier_id', 'import_order_item_id', 'status', 'notes'])]
class ProductBatch extends Model
{
    protected function casts(): array
    {
        return [
            'manufacturing_date' => 'date',
            'expiry_date' => 'date',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function importOrderItem(): BelongsTo
    {
        return $this->belongsTo(ImportOrderItem::class);
    }

    public function goodsReceiptItems(): HasMany
    {
        return $this->hasMany(GoodsReceiptItem::class, 'batch_id');
    }

    public function inventoryBalances(): HasMany
    {
        return $this->hasMany(InventoryBatchBalance::class);
    }

    public function quarantineBalances(): HasMany
    {
        return $this->hasMany(InventoryQuarantineBalance::class);
    }

    public function stockAdjustmentItems(): HasMany
    {
        return $this->hasMany(StockAdjustmentItem::class);
    }

    public function quarantineMovements(): HasMany
    {
        return $this->hasMany(InventoryQuarantineMovement::class);
    }

    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function inventoryBatchMovements(): HasMany
    {
        return $this->hasMany(InventoryBatchMovement::class);
    }

    public function salesReturnItems(): HasMany
    {
        return $this->hasMany(SalesReturnItem::class);
    }

    public function purchaseReturnItems(): HasMany
    {
        return $this->hasMany(PurchaseReturnItem::class);
    }

    public function saleItemBatchAllocations(): HasMany
    {
        return $this->hasMany(SaleItemBatchAllocation::class);
    }
}
