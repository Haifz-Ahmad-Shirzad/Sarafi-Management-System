<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['shipment_number', 'import_order_id', 'carrier', 'tracking_number', 'container_number', 'origin', 'destination', 'shipped_at', 'estimated_arrival_at', 'arrived_at', 'status', 'notes'])]
class Shipment extends Model
{
    protected function casts(): array
    {
        return [
            'shipped_at' => 'datetime',
            'estimated_arrival_at' => 'datetime',
            'arrived_at' => 'datetime',
        ];
    }

    public function importOrder(): BelongsTo
    {
        return $this->belongsTo(ImportOrder::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(ShipmentExpense::class);
    }

    public function customsRecords(): HasMany
    {
        return $this->hasMany(CustomsRecord::class);
    }

    public function goodsReceipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class);
    }
}
