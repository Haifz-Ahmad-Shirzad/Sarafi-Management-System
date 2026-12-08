<?php

namespace App\Services\Inventory;

use App\Models\InventoryBalance;
use App\Models\InventoryBatchBalance;
use App\Models\InventoryBatchMovement;
use App\Models\InventoryQuarantineBalance;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Warehouse;
use Illuminate\Support\Collection;

class InventoryAvailabilityService
{
    public function __construct(private readonly WeightedAverageCostService $costs) {}

    public function lockAvailableBatches(Product $product, int $warehouseId, ?string $nonExpiryPolicy = null): Collection
    {
        if (! $product->expiry_tracked && $nonExpiryPolicy === null) {
            throw new InventoryPostingException('A batch allocation policy must be approved for products without expiry tracking.');
        }
        if (! $product->expiry_tracked && $nonExpiryPolicy !== 'fifo') {
            throw new InventoryPostingException('The requested non-expiry batch allocation policy is not supported.');
        }

        $warehouse = Warehouse::query()->whereKey($warehouseId)->lockForUpdate()->firstOrFail();
        if (! $warehouse->is_active) {
            throw new InventoryPostingException('Cannot issue inventory from an inactive warehouse.');
        }

        $aggregate = InventoryBalance::query()
            ->where('product_id', $product->getKey())
            ->where('warehouse_id', $warehouseId)
            ->lockForUpdate()
            ->first();

        $balances = InventoryBatchBalance::query()
            ->where('warehouse_id', $warehouseId)
            ->whereHas('productBatch', fn ($query) => $query->where('product_id', $product->getKey()))
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $batchIds = $balances->pluck('product_batch_id')->all();
        $batches = ProductBatch::query()
            ->whereIn('id', $batchIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $quarantines = InventoryQuarantineBalance::query()
            ->where('warehouse_id', $warehouseId)
            ->whereIn('product_batch_id', $batchIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('product_batch_id');

        $batchQuantity = $balances->reduce(
            fn (string $sum, InventoryBatchBalance $balance): string => $this->costs->add($sum, (string) $balance->quantity_on_hand, 3),
            '0.000',
        );
        $aggregateQuantity = (string) ($aggregate?->quantity_on_hand ?? '0.000');

        if ($this->costs->compare($aggregateQuantity, $batchQuantity, 3) !== 0) {
            throw new InventoryPostingException('Aggregate inventory does not match the sum of its batch balances.');
        }

        $eligible = $balances->map(function (InventoryBatchBalance $balance) use ($batches, $quarantines, $product): array {
            $batch = $batches->get($balance->product_batch_id);
            if (! $batch) {
                throw new InventoryPostingException('An inventory balance references a missing product batch.');
            }

            $quarantined = (string) ($quarantines->get($batch->getKey())?->quantity_quarantined ?? '0.000');
            $onHand = (string) $balance->quantity_on_hand;
            if ($this->costs->compare($quarantined, $onHand, 3) > 0) {
                throw new InventoryPostingException('A batch quarantine balance exceeds its physical balance.');
            }

            $available = $this->costs->subtract($onHand, $quarantined, 3);
            $isExpired = $batch->expiry_date !== null && $batch->expiry_date->lt(today());

            $hasRequiredExpiry = ! $product->expiry_tracked || $batch->expiry_date !== null;

            return [
                'batch' => $batch,
                'balance' => $balance,
                'available_quantity' => $available,
                'eligible' => $batch->status === 'active'
                    && $hasRequiredExpiry
                    && ! $isExpired
                    && $this->costs->compare($available, '0', 3) > 0,
            ];
        })->filter(fn (array $row): bool => $row['eligible'])->values();

        return $this->sortEligibleBatches($eligible, $product->expiry_tracked);
    }

    private function sortEligibleBatches(Collection $batches, bool $expiryTracked): Collection
    {
        $receiptDates = InventoryBatchMovement::query()
            ->whereIn('product_batch_id', $batches->pluck('batch.id'))
            ->where('quantity_delta', '>', 0)
            ->selectRaw('product_batch_id, MIN(moved_at) as first_received_at')
            ->groupBy('product_batch_id')
            ->pluck('first_received_at', 'product_batch_id');

        return $batches->sort(function (array $left, array $right) use ($expiryTracked, $receiptDates): int {
            $leftBatch = $left['batch'];
            $rightBatch = $right['batch'];

            if ($expiryTracked) {
                $leftExpiry = $leftBatch->expiry_date?->toDateString();
                $rightExpiry = $rightBatch->expiry_date?->toDateString();
                if ($leftExpiry !== $rightExpiry) {
                    if ($leftExpiry === null) {
                        return 1;
                    }
                    if ($rightExpiry === null) {
                        return -1;
                    }

                    return $leftExpiry <=> $rightExpiry;
                }
            }

            $leftReceived = $receiptDates->get($leftBatch->getKey()) ?? $leftBatch->created_at?->toDateTimeString();
            $rightReceived = $receiptDates->get($rightBatch->getKey()) ?? $rightBatch->created_at?->toDateTimeString();
            $dateOrder = ($leftReceived ?? '') <=> ($rightReceived ?? '');

            return $dateOrder !== 0 ? $dateOrder : $leftBatch->getKey() <=> $rightBatch->getKey();
        })->values();
    }
}
