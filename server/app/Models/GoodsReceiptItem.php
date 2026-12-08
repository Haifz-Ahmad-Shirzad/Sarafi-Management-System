<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['goods_receipt_id', 'shipment_item_id', 'purchase_item_id', 'product_id', 'unit_id', 'line_number', 'quantity_received', 'quantity_accepted', 'quantity_damaged', 'quantity_rejected', 'conversion_factor', 'batch_id', 'rejection_reason', 'notes'])]
class GoodsReceiptItem extends Model
{
    protected function casts(): array
    {
        return [
            'line_number' => 'integer',
            'quantity_received' => 'decimal:3',
            'quantity_accepted' => 'decimal:3',
            'quantity_damaged' => 'decimal:3',
            'quantity_rejected' => 'decimal:3',
            'conversion_factor' => 'decimal:6',
        ];
    }

    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class);
    }

    public function shipmentItem(): BelongsTo
    {
        return $this->belongsTo(ShipmentItem::class);
    }

    public function purchaseItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseItem::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ProductBatch::class, 'batch_id');
    }

    public function landedCostAllocations(): HasMany
    {
        return $this->hasMany(LandedCostAllocation::class);
    }

    public function quarantineMovements(): HasMany
    {
        return $this->hasMany(InventoryQuarantineMovement::class);
    }

    public function inventoryMovement(): HasOne
    {
        return $this->hasOne(InventoryMovement::class);
    }
}
