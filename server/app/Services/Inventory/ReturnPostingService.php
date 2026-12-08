<?php

namespace App\Services\Inventory;

use App\Models\InventoryBalance;
use App\Models\InventoryBatchBalance;
use App\Models\InventoryBatchMovement;
use App\Models\InventoryMovement;
use App\Models\InventoryQuarantineBalance;
use App\Models\InventoryQuarantineMovement;
use App\Models\ProductBatch;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReturnPostingService
{
    public function __construct(private readonly WeightedAverageCostService $costs) {}

    public function postSalesReturn(array $data, User $actor): SalesReturn
    {
        return DB::transaction(function () use ($data, $actor): SalesReturn {
            $sale = Sale::query()->whereKey($data['sale_id'])->where('status', 'posted')->lockForUpdate()->firstOrFail();
            $return = SalesReturn::query()->create([
                'return_number' => $this->number('SRET'), 'sale_id' => $sale->id, 'created_by' => $actor->id,
                'return_date' => $data['return_date'], 'status' => 'draft', 'reason' => $data['reason'],
            ]);
            $total = '0.00';
            $totalBase = '0.00';
            foreach ($data['items'] as $index => $line) {
                $saleItem = SaleItem::query()->whereKey($line['sale_item_id'])->where('sale_id', $sale->id)->lockForUpdate()->firstOrFail();
                $batch = ProductBatch::query()->whereKey($line['product_batch_id'])->where('product_id', $saleItem->product_id)->lockForUpdate()->firstOrFail();
                $quantity = (string) $line['quantity'];
                $this->positive($quantity, 'items.'.$index.'.quantity');
                $soldFromBatch = $saleItem->batchAllocations()->where('product_batch_id', $batch->id)->sum('quantity');
                $alreadyReturned = SalesReturnItem::query()->where('sale_item_id', $saleItem->id)->where('product_batch_id', $batch->id)
                    ->whereHas('salesReturn', fn ($q) => $q->where('status', 'posted'))->sum('quantity');
                $remaining = $this->costs->subtract((string) $soldFromBatch, (string) $alreadyReturned, 3);
                if ($this->costs->compare($quantity, $remaining, 3) > 0) {
                    throw ValidationException::withMessages(['items.'.$index.'.quantity' => 'Return quantity exceeds the sold quantity for this batch.']);
                }
                $baseQuantity = $this->costs->roundHalfUp($this->costs->multiply($quantity, (string) $saleItem->conversion_factor, 12), 3);
                $lineTotal = $this->costs->roundHalfUp($this->costs->multiply((string) $saleItem->line_total, $this->costs->divide($quantity, (string) $saleItem->quantity, 12), 12), 2);
                $lineTotalBase = $this->costs->roundHalfUp($this->costs->multiply($lineTotal, (string) $sale->exchange_rate_to_base, 12), 2);
                $originalCostTotal = $this->costs->roundHalfUp($this->costs->multiply((string) $saleItem->cost_total_at_posting, $this->costs->divide($quantity, (string) $saleItem->quantity, 12), 12), 2);
                $originalUnitCost = $this->costs->roundHalfUp($this->costs->divide($originalCostTotal, $quantity, 10), 2);
                $restockable = (bool) ($line['restockable'] ?? false);
                $returnItem = $return->items()->create([
                    'sale_item_id' => $saleItem->id, 'product_id' => $saleItem->product_id, 'unit_id' => $saleItem->unit_id,
                    'product_batch_id' => $batch->id, 'quantity' => $quantity, 'base_quantity' => $baseQuantity,
                    'unit_price' => $this->costs->roundHalfUp($this->costs->divide($lineTotal, $quantity, 10), 2),
                    'line_total' => $lineTotal, 'original_unit_cost' => $originalUnitCost, 'original_cost_total' => $originalCostTotal,
                    'restockable' => $restockable, 'notes' => $line['notes'] ?? null,
                ]);
                if ($restockable) {
                    if ($batch->status !== 'active') {
                        throw ValidationException::withMessages(['items.'.$index.'.restockable' => 'Recalled or inactive batches cannot be returned to sellable stock.']);
                    }
                    $this->postInboundReturn($returnItem, (int) $sale->warehouse_id, $baseQuantity, $originalCostTotal, $actor, 'sales_return');
                } else {
                    $quarantine = InventoryQuarantineBalance::query()->firstOrCreate(
                        ['product_batch_id' => $batch->id, 'warehouse_id' => $sale->warehouse_id], ['quantity_quarantined' => '0.000'],
                    );
                    $quarantine->forceFill(['quantity_quarantined' => $this->costs->add((string) $quarantine->quantity_quarantined, $baseQuantity, 3)])->save();
                    InventoryQuarantineMovement::query()->create([
                        'product_batch_id' => $batch->id, 'warehouse_id' => $sale->warehouse_id, 'movement_type' => 'hold',
                        'quantity' => $baseQuantity, 'sales_return_item_id' => $returnItem->id,
                        'created_by' => $actor->id, 'reason' => $data['reason'], 'moved_at' => now(),
                    ]);
                }
                $total = $this->costs->add($total, $lineTotal, 2);
                $totalBase = $this->costs->add($totalBase, $lineTotalBase, 2);
            }
            $return->forceFill(['total_amount' => $total, 'total_amount_base' => $totalBase, 'status' => 'posted', 'posted_at' => now()])->save();

            return $return->refresh()->load('items.product', 'items.productBatch', 'sale.customer');
        }, 3);
    }

    public function postPurchaseReturn(array $data, User $actor): PurchaseReturn
    {
        return DB::transaction(function () use ($data, $actor): PurchaseReturn {
            $purchase = Purchase::query()->whereKey($data['purchase_id'])->where('status', 'posted')->lockForUpdate()->firstOrFail();
            $return = PurchaseReturn::query()->create([
                'return_number' => $this->number('PRET'), 'purchase_id' => $purchase->id, 'created_by' => $actor->id,
                'return_date' => $data['return_date'], 'status' => 'draft', 'reason' => $data['reason'],
            ]);
            $total = '0.00';
            $totalBase = '0.00';
            foreach ($data['items'] as $index => $line) {
                $purchaseItem = PurchaseItem::query()->whereKey($line['purchase_item_id'])->where('purchase_id', $purchase->id)->lockForUpdate()->firstOrFail();
                $batchQuery = ProductBatch::query()->whereKey($line['product_batch_id'])->where('product_id', $purchaseItem->product_id);
                if ($purchaseItem->import_order_item_id !== null) {
                    $batchQuery->where('import_order_item_id', $purchaseItem->import_order_item_id);
                } else {
                    $batchQuery->whereHas('goodsReceiptItems', fn ($q) => $q->where('purchase_item_id', $purchaseItem->id));
                }
                $batch = $batchQuery->lockForUpdate()->firstOrFail();
                $quantity = (string) $line['quantity'];
                $this->positive($quantity, 'items.'.$index.'.quantity');
                $returnedBefore = PurchaseReturnItem::query()->where('purchase_item_id', $purchaseItem->id)
                    ->whereHas('purchaseReturn', fn ($q) => $q->where('status', 'posted'))->sum('quantity');
                $remaining = $this->costs->subtract((string) $purchaseItem->quantity, (string) $returnedBefore, 3);
                if ($this->costs->compare($quantity, $remaining, 3) > 0) {
                    throw ValidationException::withMessages(['items.'.$index.'.quantity' => 'Return quantity exceeds the purchased quantity.']);
                }
                $baseQuantity = $this->costs->roundHalfUp($this->costs->multiply($quantity, (string) $purchaseItem->conversion_factor, 12), 3);
                $batchBalance = InventoryBatchBalance::query()->where('product_batch_id', $batch->id)->where('warehouse_id', $purchase->warehouse_id)->lockForUpdate()->firstOrFail();
                if ($this->costs->compare($baseQuantity, (string) $batchBalance->quantity_on_hand, 3) > 0) {
                    throw ValidationException::withMessages(['items.'.$index.'.quantity' => 'Insufficient sellable batch stock for this supplier return.']);
                }
                $unitCost = (string) $purchaseItem->unit_cost;
                $lineTotal = $this->costs->roundHalfUp($this->costs->multiply($quantity, $unitCost, 8), 2);
                $lineTotalBase = $this->costs->roundHalfUp($this->costs->multiply($lineTotal, (string) $purchase->exchange_rate_to_base, 12), 2);
                $returnItem = $return->items()->create([
                    'purchase_item_id' => $purchaseItem->id, 'product_id' => $purchaseItem->product_id, 'unit_id' => $purchaseItem->unit_id,
                    'product_batch_id' => $batch->id, 'quantity' => $quantity, 'base_quantity' => $baseQuantity,
                    'unit_cost' => $unitCost, 'line_total' => $lineTotal,
                ]);
                $this->postOutboundReturn($returnItem, (int) $purchase->warehouse_id, $baseQuantity, $actor);
                $total = $this->costs->add($total, $lineTotal, 2);
                $totalBase = $this->costs->add($totalBase, $lineTotalBase, 2);
            }
            $return->forceFill(['total_amount' => $total, 'total_amount_base' => $totalBase, 'status' => 'posted', 'posted_at' => now()])->save();

            return $return->refresh()->load('items.product', 'items.productBatch', 'purchase.supplier');
        }, 3);
    }

    private function postInboundReturn(SalesReturnItem $item, int $warehouseId, string $quantity, string $value, User $actor, string $type): void
    {
        $inventory = $this->inventoryBalance((int) $item->product_id, $warehouseId);
        $batch = InventoryBatchBalance::query()->firstOrCreate(['product_batch_id' => $item->product_batch_id, 'warehouse_id' => $warehouseId], ['quantity_on_hand' => '0.000']);
        $batch = InventoryBatchBalance::query()->whereKey($batch->id)->lockForUpdate()->firstOrFail();
        $this->assertAggregate($inventory, $warehouseId);
        $unitCost = $this->costs->roundHalfUp($this->costs->divide($value, $quantity, 10), 2);
        $result = $this->costs->receive((string) $inventory->quantity_on_hand, (string) $inventory->inventory_value, $quantity, $unitCost);
        $batchAfter = $this->costs->add((string) $batch->quantity_on_hand, $quantity, 3);
        $inventory->forceFill(['quantity_on_hand' => $result['quantity_on_hand'], 'average_unit_cost' => $result['average_unit_cost'], 'inventory_value' => $result['inventory_value']])->save();
        $batch->forceFill(['quantity_on_hand' => $batchAfter])->save();
        $movement = InventoryMovement::query()->create([
            'product_id' => $item->product_id, 'product_batch_id' => $item->product_batch_id, 'warehouse_id' => $warehouseId,
            'movement_type' => $type, 'quantity_delta' => $quantity, 'unit_cost' => $unitCost,
            'total_cost' => $value, 'balance_quantity_after' => $result['quantity_on_hand'], 'average_cost_after' => $result['average_unit_cost'],
            'inventory_value_after' => $result['inventory_value'], 'sales_return_item_id' => $item->id, 'created_by' => $actor->id, 'moved_at' => now(),
        ]);
        InventoryBatchMovement::query()->create([
            'inventory_movement_id' => $movement->id, 'product_batch_id' => $item->product_batch_id, 'warehouse_id' => $warehouseId,
            'quantity_delta' => $quantity, 'quantity_after' => $batchAfter, 'moved_at' => now(),
        ]);
    }

    private function postOutboundReturn(PurchaseReturnItem $item, int $warehouseId, string $quantity, User $actor): void
    {
        $inventory = $this->inventoryBalance((int) $item->product_id, $warehouseId);
        $batch = InventoryBatchBalance::query()->where('product_batch_id', $item->product_batch_id)->where('warehouse_id', $warehouseId)->lockForUpdate()->firstOrFail();
        $this->assertAggregate($inventory, $warehouseId);
        if ($this->costs->compare($quantity, (string) $batch->quantity_on_hand, 3) > 0) {
            throw ValidationException::withMessages(['items' => 'Insufficient batch stock for the supplier return.']);
        }
        $unitCost = (string) $inventory->average_unit_cost;
        $result = $this->costs->issue((string) $inventory->quantity_on_hand, (string) $inventory->inventory_value, $unitCost, $quantity);
        $batchAfter = $this->costs->subtract((string) $batch->quantity_on_hand, $quantity, 3);
        $inventory->forceFill(['quantity_on_hand' => $result['quantity_on_hand'], 'average_unit_cost' => $result['average_unit_cost'], 'inventory_value' => $result['inventory_value']])->save();
        $batch->forceFill(['quantity_on_hand' => $batchAfter])->save();
        $movement = InventoryMovement::query()->create([
            'product_id' => $item->product_id, 'product_batch_id' => $item->product_batch_id, 'warehouse_id' => $warehouseId,
            'movement_type' => 'purchase_return', 'quantity_delta' => $this->costs->subtract('0', $quantity, 3),
            'unit_cost' => $unitCost, 'total_cost' => $result['cost'],
            'balance_quantity_after' => $result['quantity_on_hand'], 'average_cost_after' => $result['average_unit_cost'],
            'inventory_value_after' => $result['inventory_value'], 'purchase_return_item_id' => $item->id,
            'created_by' => $actor->id, 'moved_at' => now(),
        ]);
        InventoryBatchMovement::query()->create([
            'inventory_movement_id' => $movement->id, 'product_batch_id' => $item->product_batch_id, 'warehouse_id' => $warehouseId,
            'quantity_delta' => $this->costs->subtract('0', $quantity, 3), 'quantity_after' => $batchAfter, 'moved_at' => now(),
        ]);
    }

    private function inventoryBalance(int $productId, int $warehouseId): InventoryBalance
    {
        $balance = InventoryBalance::query()->firstOrCreate(['product_id' => $productId, 'warehouse_id' => $warehouseId], ['quantity_on_hand' => '0.000', 'average_unit_cost' => '0.00', 'inventory_value' => '0.00']);

        return InventoryBalance::query()->whereKey($balance->id)->lockForUpdate()->firstOrFail();
    }

    private function assertAggregate(InventoryBalance $balance, int $warehouseId): void
    {
        $batchQuantity = InventoryBatchBalance::query()->where('warehouse_id', $warehouseId)
            ->whereHas('productBatch', fn ($query) => $query->where('product_id', $balance->product_id))->sum('quantity_on_hand');
        if ($this->costs->compare((string) $batchQuantity, (string) $balance->quantity_on_hand, 3) !== 0) {
            throw new InventoryPostingException('Aggregate and batch stock are out of sync; reconcile before processing returns.');
        }
    }

    private function positive(string $value, string $field): void
    {
        if (! is_numeric($value) || $this->costs->compare($value, '0', 3) <= 0) {
            throw ValidationException::withMessages([$field => 'Quantity must be a positive decimal.']);
        }
    }

    private function number(string $prefix): string
    {
        return $prefix.'-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
    }
}
