<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['shipment_expense_id', 'goods_receipt_item_id', 'allocation_basis', 'allocated_amount_base', 'allocated_by', 'allocated_at'])]
class LandedCostAllocation extends Model
{
    protected function casts(): array
    {
        return [
            'allocation_basis' => 'decimal:6',
            'allocated_amount_base' => 'decimal:2',
            'allocated_at' => 'datetime',
        ];
    }

    public function shipmentExpense(): BelongsTo
    {
        return $this->belongsTo(ShipmentExpense::class);
    }

    public function goodsReceiptItem(): BelongsTo
    {
        return $this->belongsTo(GoodsReceiptItem::class);
    }

    public function allocator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'allocated_by');
    }
}
