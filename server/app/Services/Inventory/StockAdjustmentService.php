<?php

namespace App\Services\Inventory;

use App\Models\InventoryBalance;
use App\Models\InventoryBatchBalance;
use App\Models\InventoryBatchMovement;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\StockAdjustment;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StockAdjustmentService
{
    public function __construct(private readonly WeightedAverageCostService $costs) {}

    public function recordAndPost(array $data, User $actor): StockAdjustment
    {
        return DB::transaction(function () use ($data, $actor): StockAdjustment {
            $warehouse = Warehouse::query()->whereKey($data['warehouse_id'])->where('is_active', true)->where('is_default', true)->lockForUpdate()->firstOrFail();
            $adjustment = StockAdjustment::query()->create([
                'adjustment_number' => 'ADJ-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
                'warehouse_id' => $warehouse->id,
                'created_by' => $actor->id,
                'approved_by' => $actor->id,
                'status' => 'posted',
                'reason' => $data['reason'],
                'posted_at' => now(),
            ]);

            foreach ($data['items'] as $index => $line) {
                $batch = ProductBatch::query()->whereKey($line['product_batch_id'])->lockForUpdate()->firstOrFail();
                $product = Product::query()->whereKey($batch->product_id)->lockForUpdate()->firstOrFail();
                if (! $product->is_active || $batch->status !== 'active') {
                    throw ValidationException::withMessages(['items.'.$index.'.product_batch_id' => 'Select an active product batch.']);
                }
                $delta = (string) $line['quantity_delta'];
                if (! is_numeric($delta) || $this->costs->compare($delta, '0', 3) === 0) {
                    throw ValidationException::withMessages(['items.'.$index.'.quantity_delta' => 'Adjustment quantity must be a non-zero decimal.']);
                }
                $base = InventoryBalance::query()->firstOrCreate(
                    ['product_id' => $product->id, 'warehouse_id' => $warehouse->id],
                    ['quantity_on_hand' => '0.000', 'average_unit_cost' => '0.00', 'inventory_value' => '0.00'],
                );
                $inventory = InventoryBalance::query()->whereKey($base->id)->lockForUpdate()->firstOrFail();
                $batchBase = InventoryBatchBalance::query()->firstOrCreate(
                    ['product_batch_id' => $batch->id, 'warehouse_id' => $warehouse->id],
                    ['quantity_on_hand' => '0.000'],
                );
                $batchBalance = InventoryBatchBalance::query()->whereKey($batchBase->id)->lockForUpdate()->firstOrFail();
                $this->assertBatchesMatchAggregate($inventory, $warehouse->id);
                $amount = $this->costs->compare($delta, '0', 3) > 0 ? $delta : $this->costs->subtract('0', $delta, 3);
                $quantityDelta = $this->costs->compare($delta, '0', 3) > 0 ? $amount : $this->costs->subtract('0', $amount, 3);
                if ($this->costs->compare($delta, '0', 3) > 0) {
                    $unitCost = (string) ($line['unit_cost'] ?? $inventory->average_unit_cost);
                    if ($this->costs->compare($inventory->quantity_on_hand, '0', 3) === 0 && $this->costs->compare($unitCost, '0', 2) <= 0) {
                        throw ValidationException::withMessages(['items.'.$index.'.unit_cost' => 'A positive unit cost is required when opening stock.']);
                    }
                    $result = $this->costs->receive((string) $inventory->quantity_on_hand, (string) $inventory->inventory_value, $amount, $unitCost);
                    $batchAfter = $this->costs->add((string) $batchBalance->quantity_on_hand, $amount, 3);
                    $cost = $result['incoming_value'];
                } else {
                    if ($this->costs->compare($amount, (string) $inventory->quantity_on_hand, 3) > 0
                        || $this->costs->compare($amount, (string) $batchBalance->quantity_on_hand, 3) > 0) {
                        throw ValidationException::withMessages(['items.'.$index.'.quantity_delta' => 'Adjustment would create negative or untraceable inventory.']);
                    }
                    $unitCost = (string) $inventory->average_unit_cost;
                    $result = $this->costs->issue((string) $inventory->quantity_on_hand, (string) $inventory->inventory_value, $unitCost, $amount);
                    $batchAfter = $this->costs->subtract((string) $batchBalance->quantity_on_hand, $amount, 3);
                    $cost = $result['cost'];
                }
                $item = $adjustment->items()->create([
                    'product_id' => $product->id,
                    'product_batch_id' => $batch->id,
                    'quantity_delta' => $quantityDelta,
                    'unit_cost' => $unitCost,
                    'notes' => $line['notes'] ?? null,
                ]);
                $inventory->forceFill([
                    'quantity_on_hand' => $result['quantity_on_hand'],
                    'average_unit_cost' => $result['average_unit_cost'],
                    'inventory_value' => $result['inventory_value'],
                ])->save();
                $batchBalance->forceFill(['quantity_on_hand' => $batchAfter])->save();
                $movement = InventoryMovement::query()->create([
                    'product_id' => $product->id,
                    'product_batch_id' => $batch->id,
                    'warehouse_id' => $warehouse->id,
                    'movement_type' => $this->costs->compare($quantityDelta, '0', 3) > 0 ? 'adjustment_in' : 'adjustment_out',
                    'quantity_delta' => $quantityDelta,
                    'unit_cost' => $unitCost,
                    'total_cost' => $cost,
                    'balance_quantity_after' => $result['quantity_on_hand'],
                    'average_cost_after' => $result['average_unit_cost'],
                    'inventory_value_after' => $result['inventory_value'],
                    'stock_adjustment_item_id' => $item->id,
                    'created_by' => $actor->id,
                    'moved_at' => now(),
                ]);
                InventoryBatchMovement::query()->create([
                    'inventory_movement_id' => $movement->id,
                    'product_batch_id' => $batch->id,
                    'warehouse_id' => $warehouse->id,
                    'quantity_delta' => $quantityDelta,
                    'quantity_after' => $batchAfter,
                    'moved_at' => now(),
                ]);
            }

            return $adjustment->load('items.product', 'items.productBatch', 'warehouse');
        }, 3);
    }

    private function assertBatchesMatchAggregate(InventoryBalance $inventory, int $warehouseId): void
    {
        $batchQuantity = InventoryBatchBalance::query()->where('warehouse_id', $warehouseId)->whereHas('productBatch', fn ($query) => $query->where('product_id', $inventory->product_id))->sum('quantity_on_hand');
        if ($this->costs->compare((string) $batchQuantity, (string) $inventory->quantity_on_hand, 3) !== 0) {
            throw new InventoryPostingException('Aggregate and batch stock are out of sync; reconcile inventory before adjustment.');
        }
    }
}
