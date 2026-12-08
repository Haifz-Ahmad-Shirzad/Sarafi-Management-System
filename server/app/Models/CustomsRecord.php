<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['shipment_id', 'record_number', 'customs_office', 'submitted_at', 'cleared_at', 'status', 'duty_amount', 'currency_code', 'exchange_rate_to_base', 'duty_amount_base', 'document_reference', 'notes'])]
class CustomsRecord extends Model
{
    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'cleared_at' => 'datetime',
            'duty_amount' => 'decimal:2',
            'exchange_rate_to_base' => 'decimal:8',
            'duty_amount_base' => 'decimal:2',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'code');
    }
}
