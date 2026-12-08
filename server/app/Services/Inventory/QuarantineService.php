<?php

namespace App\Services\Inventory;

use App\Models\InventoryQuarantineBalance;
use App\Models\InventoryQuarantineMovement;
use App\Models\ProductBatch;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuarantineService
{
    public function __construct(private readonly WeightedAverageCostService $costs, private readonly StockAdjustmentService $adjustments) {}

    public function release(int $batchId, int $warehouseId, string $quantity, string $unitCost, string $reason, User $actor): void
    {
        DB::transaction(function () use ($batchId, $warehouseId, $quantity, $unitCost, $reason, $actor): void {
            $batch = ProductBatch::query()->whereKey($batchId)->lockForUpdate()->firstOrFail();
            if ($batch->status !== 'active') {
                throw ValidationException::withMessages(['batch' => 'Recalled or inactive batches cannot be released from quarantine.']);
            }
            $balance = InventoryQuarantineBalance::query()->where('product_batch_id', $batchId)->where('warehouse_id', $warehouseId)->lockForUpdate()->firstOrFail();
            if ($this->costs->compare($quantity, '0', 3) <= 0 || $this->costs->compare($quantity, (string) $balance->quantity_quarantined, 3) > 0) {
                throw ValidationException::withMessages(['quantity' => 'Release quantity must be positive and within the quarantined balance.']);
            }
            $adjustment = $this->adjustments->recordAndPost([
                'warehouse_id' => $warehouseId,
                'reason' => 'Quarantine release: '.$reason,
                'items' => [['product_batch_id' => $batchId, 'quantity_delta' => $quantity, 'unit_cost' => $unitCost]],
            ], $actor);
            $balance->forceFill(['quantity_quarantined' => $this->costs->subtract((string) $balance->quantity_quarantined, $quantity, 3)])->save();
            InventoryQuarantineMovement::query()->create([
                'product_batch_id' => $batchId,
                'warehouse_id' => $warehouseId,
                'movement_type' => 'released',
                'quantity' => $quantity,
                'stock_adjustment_item_id' => $adjustment->items->firstOrFail()->id,
                'created_by' => $actor->id,
                'reason' => $reason,
                'moved_at' => now(),
            ]);
        }, 3);
    }

    public function discard(int $batchId, int $warehouseId, string $quantity, string $reason, User $actor): void
    {
        DB::transaction(function () use ($batchId, $warehouseId, $quantity, $reason, $actor): void {
            ProductBatch::query()->whereKey($batchId)->lockForUpdate()->firstOrFail();
            $balance = InventoryQuarantineBalance::query()->where('product_batch_id', $batchId)->where('warehouse_id', $warehouseId)->lockForUpdate()->firstOrFail();
            if ($this->costs->compare($quantity, '0', 3) <= 0 || $this->costs->compare($quantity, (string) $balance->quantity_quarantined, 3) > 0) {
                throw ValidationException::withMessages(['quantity' => 'Discard quantity must be positive and within the quarantined balance.']);
            }
            $balance->forceFill(['quantity_quarantined' => $this->costs->subtract((string) $balance->quantity_quarantined, $quantity, 3)])->save();
            InventoryQuarantineMovement::query()->create([
                'product_batch_id' => $batchId,
                'warehouse_id' => $warehouseId,
                'movement_type' => 'disposed',
                'quantity' => $quantity,
                'created_by' => $actor->id,
                'reason' => $reason,
                'moved_at' => now(),
            ]);
        }, 3);
    }
}
