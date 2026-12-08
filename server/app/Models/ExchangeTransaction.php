<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'reference', 'customer_id', 'user_id', 'type', 'from_currency',
    'to_currency', 'amount', 'rate', 'converted_amount', 'fee',
    'status', 'transaction_date', 'notes',
])]
class ExchangeTransaction extends Model
{
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'rate' => 'decimal:6',
            'converted_amount' => 'decimal:2',
            'fee' => 'decimal:2',
            'transaction_date' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $query
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('reference', 'like', "%{$search}%")
                        ->orWhere('from_currency', 'like', "%{$search}%")
                        ->orWhere('to_currency', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn (Builder $customer) => $customer->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->where('type', $type))
            ->when($filters['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('transaction_date', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('transaction_date', '<=', $date));

        $sort = in_array($filters['sort'] ?? '', ['transaction_date', 'reference', 'amount', 'status'], true)
            ? $filters['sort']
            : 'transaction_date';
        $direction = ($filters['direction'] ?? '') === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sort, $direction);
    }
}
