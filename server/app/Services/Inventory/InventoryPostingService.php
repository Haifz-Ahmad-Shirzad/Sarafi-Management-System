<?php

namespace App\Services\Inventory;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\ImportOrder;
use App\Models\ImportOrderItem;
use App\Models\InventoryBalance;
use App\Models\InventoryBatchBalance;
use App\Models\InventoryBatchMovement;
use App\Models\InventoryMovement;
use App\Models\InventoryQuarantineBalance;
use App\Models\InventoryQuarantineMovement;
use App\Models\LandedCostAllocation;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleItemBatchAllocation;
use App\Models\ShipmentExpense;
use App\Models\ShipmentItem;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InventoryPostingService
{
    public function __construct(
        private readonly WeightedAverageCostService $costs,
        private readonly BatchAllocationService $batchAllocation,
    ) {}

    public function postGoodsReceipt(GoodsReceipt|int $receipt, ?int $actorId = null): GoodsReceipt
    {
        $receiptId = $receipt instanceof GoodsReceipt ? $receipt->getKey() : $receipt;

        return DB::transaction(function () use ($receiptId, $actorId): GoodsReceipt {
            $receipt = GoodsReceipt::query()->whereKey($receiptId)->lockForUpdate()->firstOrFail();
            if ($receipt->status === 'posted' || $receipt->posted_at !== null) {
                throw new InventoryPostingException('This goods receipt has already been posted.');
            }
            if (($receipt->purchase_id === null) === ($receipt->shipment_id === null)) {
                throw new InventoryPostingException('A goods receipt must have exactly one procurement source.');
            }
            if (! in_array($receipt->status, ['inspected', 'cost_pending'], true)) {
                throw new InventoryPostingException('Only inspected or cost-pending goods receipts can be posted.');
            }
            if (! Warehouse::query()->whereKey($receipt->warehouse_id)->where('is_active', true)->where('is_default', true)->exists()) {
                throw new InventoryPostingException('Inventory can only be posted to the single configured default warehouse.');
            }

            $items = GoodsReceiptItem::query()
                ->where('goods_receipt_id', $receipt->getKey())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            if ($items->isEmpty()) {
                throw new InventoryPostingException('A goods receipt must contain at least one item.');
            }

            $warehouse = Warehouse::query()->whereKey($receipt->warehouse_id)->lockForUpdate()->firstOrFail();
            if (! $warehouse->is_active) {
                throw new InventoryPostingException('Cannot receive inventory into an inactive warehouse.');
            }

            $products = $this->lockProducts($items->pluck('product_id')->all());
            if ($products->contains(fn (Product $product): bool => ! $product->is_active)) {
                throw new InventoryPostingException('A goods receipt contains an inactive product.');
            }

            if ($receipt->shipment_id !== null) {
                $this->validateShipmentLandedCosts((int) $receipt->shipment_id);
            }

            $batches = ProductBatch::query()
                ->whereIn('id', $items->pluck('batch_id')->filter()->unique()->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $prepared = $items->map(function (GoodsReceiptItem $item) use ($products, $receipt, $batches): array {
                $this->validateReceiptQuantities($item);
                $this->validateReceiptSource($receipt, $item, $products->get($item->product_id));
                $accepted = $this->baseQuantity((string) $item->quantity_accepted, (string) $item->conversion_factor);
                $damaged = $this->baseQuantity((string) $item->quantity_damaged, (string) $item->conversion_factor);
                $physicalQuantity = $this->costs->roundHalfUp($this->costs->add($accepted, $damaged, 8), 3);

                if (($this->costs->compare((string) $item->quantity_accepted, '0', 3) > 0 && $this->costs->compare($accepted, '0', 3) === 0)
                    || ($this->costs->compare((string) $item->quantity_damaged, '0', 3) > 0 && $this->costs->compare($damaged, '0', 3) === 0)) {
                    throw new InventoryPostingException("Receipt item {$item->getKey()} has a physical quantity below base-unit precision.");
                }

                if ($this->costs->compare($physicalQuantity, '0', 3) === 0) {
                    if ($item->inventoryMovement()->exists()) {
                        throw new InventoryPostingException("Receipt item {$item->getKey()} already has an inventory movement.");
                    }

                    return [
                        'item' => $item,
                        'physical_quantity' => $physicalQuantity,
                        'damaged_quantity' => $damaged,
                        'batch' => null,
                        'unit_cost' => '0.00',
                    ];
                }

                if ($item->batch_id === null) {
                    throw new InventoryPostingException("Receipt item {$item->getKey()} requires a batch for physical goods.");
                }

                $batch = $batches->get($item->batch_id);
                if (! $batch || (int) $batch->product_id !== (int) $item->product_id) {
                    throw new InventoryPostingException("Receipt item {$item->getKey()} has a batch for a different product.");
                }
                if ($batch->status !== 'active') {
                    throw new InventoryPostingException("Receipt item {$item->getKey()} uses a batch that is not active.");
                }
                if ($products->get($item->product_id)->expiry_tracked && $batch->expiry_date === null) {
                    throw new InventoryPostingException('Expiry-tracked products require an expiry date on every received batch.');
                }
                if ($item->inventoryMovement()->exists()) {
                    throw new InventoryPostingException("Receipt item {$item->getKey()} already has an inventory movement.");
                }
                if ($item->quarantineMovements()->exists()) {
                    throw new InventoryPostingException("Receipt item {$item->getKey()} already has quarantine movements.");
                }

                $unitCost = $this->receiptUnitCost($receipt, $item, $physicalQuantity);

                return [
                    'item' => $item,
                    'physical_quantity' => $physicalQuantity,
                    'damaged_quantity' => $damaged,
                    'batch' => $batch,
                    'unit_cost' => $unitCost,
                ];
            });

            $createdBy = $actorId ?? $receipt->received_by;
            if (! User::query()->whereKey($createdBy)->exists()) {
                throw new InventoryPostingException('A valid user is required to post inventory.');
            }

            foreach ($prepared as $row) {
                /** @var GoodsReceiptItem $item */
                $item = $row['item'];
                /** @var ProductBatch|null $batch */
                $batch = $row['batch'];
                $quantity = $row['physical_quantity'];

                if ($batch === null || $this->costs->compare($quantity, '0', 3) === 0) {
                    continue;
                }

                $inventory = $this->lockInventoryBalance((int) $item->product_id, (int) $receipt->warehouse_id);
                $batchBalance = $this->lockBatchBalance((int) $batch->getKey(), (int) $receipt->warehouse_id);
                $this->assertAggregateMatchesBatches($inventory, (int) $receipt->warehouse_id);

                $result = $this->costs->receive(
                    (string) $inventory->quantity_on_hand,
                    (string) $inventory->inventory_value,
                    $quantity,
                    $row['unit_cost'],
                );
                $batchQuantityAfter = $this->costs->roundHalfUp(
                    $this->costs->add((string) $batchBalance->quantity_on_hand, $quantity, 8),
                    3,
                );

                $inventory->forceFill([
                    'quantity_on_hand' => $result['quantity_on_hand'],
                    'average_unit_cost' => $result['average_unit_cost'],
                    'inventory_value' => $result['inventory_value'],
                ])->save();
                $batchBalance->forceFill(['quantity_on_hand' => $batchQuantityAfter])->save();

                $movement = InventoryMovement::query()->create([
                    'product_id' => $item->product_id,
                    'product_batch_id' => $batch->getKey(),
                    'warehouse_id' => $receipt->warehouse_id,
                    'movement_type' => 'receipt',
                    'quantity_delta' => $quantity,
                    'unit_cost' => $row['unit_cost'],
                    'total_cost' => $result['incoming_value'],
                    'balance_quantity_after' => $result['quantity_on_hand'],
                    'average_cost_after' => $result['average_unit_cost'],
                    'inventory_value_after' => $result['inventory_value'],
                    'goods_receipt_item_id' => $item->getKey(),
                    'created_by' => $createdBy,
                    'moved_at' => now(),
                ]);

                InventoryBatchMovement::query()->create([
                    'inventory_movement_id' => $movement->getKey(),
                    'product_batch_id' => $batch->getKey(),
                    'warehouse_id' => $receipt->warehouse_id,
                    'quantity_delta' => $quantity,
                    'quantity_after' => $batchQuantityAfter,
                    'moved_at' => $movement->moved_at,
                ]);

                $damaged = $row['damaged_quantity'];
                if ($this->costs->compare($damaged, '0', 3) > 0) {
                    $quarantineBalance = $this->lockQuarantineBalance((int) $batch->getKey(), (int) $receipt->warehouse_id);
                    $quarantinedAfter = $this->costs->roundHalfUp(
                        $this->costs->add((string) $quarantineBalance->quantity_quarantined, $damaged, 8),
                        3,
                    );
                    if ($this->costs->compare($quarantinedAfter, $batchQuantityAfter, 3) > 0) {
                        throw new InventoryPostingException('Damaged quantity exceeds the batch physical balance.');
                    }
                    $quarantineBalance->forceFill(['quantity_quarantined' => $quarantinedAfter])->save();

                    InventoryQuarantineMovement::query()->create([
                        'product_batch_id' => $batch->getKey(),
                        'warehouse_id' => $receipt->warehouse_id,
                        'movement_type' => 'hold',
                        'quantity' => $damaged,
                        'goods_receipt_item_id' => $item->getKey(),
                        'created_by' => $createdBy,
                        'reason' => $item->rejection_reason ?: 'Damaged goods received',
                        'moved_at' => now(),
                    ]);
                }
            }

            $receipt->forceFill(['status' => 'posted', 'posted_at' => now()])->save();

            return $receipt->refresh();
        }, 3);
    }

    public function postSale(Sale|int $sale, ?int $actorId = null): Sale
    {
        $saleId = $sale instanceof Sale ? $sale->getKey() : $sale;

        return DB::transaction(function () use ($saleId, $actorId): Sale {
            $sale = Sale::query()->whereKey($saleId)->lockForUpdate()->firstOrFail();
            if ($sale->status === 'posted' || $sale->posted_at !== null) {
                throw new InventoryPostingException('This sale has already been posted.');
            }
            if ($sale->status !== 'draft') {
                throw new InventoryPostingException('Only draft sales can be posted.');
            }
            if (! Warehouse::query()->whereKey($sale->warehouse_id)->where('is_active', true)->where('is_default', true)->exists()) {
                throw new InventoryPostingException('Sales can only be posted from the single configured default warehouse.');
            }

            $items = SaleItem::query()
                ->where('sale_id', $sale->getKey())
                ->orderBy('product_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            if ($items->isEmpty()) {
                throw new InventoryPostingException('A sale must contain at least one item.');
            }

            $warehouse = Warehouse::query()->whereKey($sale->warehouse_id)->lockForUpdate()->firstOrFail();
            if (! $warehouse->is_active) {
                throw new InventoryPostingException('Cannot issue inventory from an inactive warehouse.');
            }

            $products = $this->lockProducts($items->pluck('product_id')->all());
            if ($products->contains(fn (Product $product): bool => ! $product->is_active)) {
                throw new InventoryPostingException('A sale contains an inactive product.');
            }

            $createdBy = $actorId ?? $sale->created_by;
            if (! User::query()->whereKey($createdBy)->exists()) {
                throw new InventoryPostingException('A valid user is required to post inventory.');
            }

            foreach ($items as $item) {
                if ($item->inventoryMovements()->exists() || $item->batchAllocations()->exists()) {
                    throw new InventoryPostingException("Sale item {$item->getKey()} already has posting records.");
                }

                $quantity = (string) $item->base_quantity;
                $conversionFactor = (string) $item->conversion_factor;
                $this->validateSaleItem($item, $products->get($item->product_id));

                $allocations = $this->batchAllocation->allocate(
                    $products->get($item->product_id),
                    (int) $sale->warehouse_id,
                    $quantity,
                    $products->get($item->product_id)->expiry_tracked ? null : 'fifo',
                );
                $saleAllocations = collect();
                $allocatedSaleQuantity = '0.000';
                $lastAllocationIndex = $allocations->count() - 1;
                foreach ($allocations->values() as $index => $allocation) {
                    $saleQuantity = $index === $lastAllocationIndex
                        ? $this->costs->roundHalfUp(
                            $this->costs->subtract((string) $item->quantity, $allocatedSaleQuantity, 8),
                            3,
                        )
                        : $this->costs->roundHalfUp(
                            $this->costs->divide($allocation['quantity'], $conversionFactor, 8),
                            3,
                        );
                    if ($this->costs->compare($saleQuantity, '0', 3) <= 0) {
                        throw new InventoryPostingException('A batch allocation is too small to represent in the sale unit precision.');
                    }

                    $saleAllocations->push($allocation + ['sale_quantity' => $saleQuantity]);
                    $allocatedSaleQuantity = $this->costs->add($allocatedSaleQuantity, $saleQuantity, 3);
                }
                if ($this->costs->compare($allocatedSaleQuantity, (string) $item->quantity, 3) !== 0) {
                    throw new InventoryPostingException("Sale item {$item->getKey()} batch allocations do not reconcile to its sale-unit quantity.");
                }
                $inventory = InventoryBalance::query()
                    ->where('product_id', $item->product_id)
                    ->where('warehouse_id', $sale->warehouse_id)
                    ->lockForUpdate()
                    ->firstOrFail();
                $unitCostBase = (string) $inventory->average_unit_cost;
                $lineCost = '0.00';

                foreach ($saleAllocations as $allocation) {
                    $batchBalance = InventoryBatchBalance::query()
                        ->where('product_batch_id', $allocation['product_batch_id'])
                        ->where('warehouse_id', $sale->warehouse_id)
                        ->lockForUpdate()
                        ->firstOrFail();
                    $costResult = $this->costs->issue(
                        (string) $inventory->quantity_on_hand,
                        (string) $inventory->inventory_value,
                        $unitCostBase,
                        $allocation['quantity'],
                    );
                    $batchQuantityAfter = $this->costs->roundHalfUp(
                        $this->costs->subtract((string) $batchBalance->quantity_on_hand, $allocation['quantity'], 8),
                        3,
                    );

                    $aggregateUpdated = InventoryBalance::query()
                        ->whereKey($inventory->getKey())
                        ->where('quantity_on_hand', '>=', $allocation['quantity'])
                        ->update([
                            'quantity_on_hand' => $costResult['quantity_on_hand'],
                            'average_unit_cost' => $costResult['average_unit_cost'],
                            'inventory_value' => $costResult['inventory_value'],
                            'updated_at' => now(),
                        ]);
                    $batchUpdated = InventoryBatchBalance::query()
                        ->whereKey($batchBalance->getKey())
                        ->where('quantity_on_hand', '>=', $allocation['quantity'])
                        ->update(['quantity_on_hand' => $batchQuantityAfter, 'updated_at' => now()]);

                    if ($aggregateUpdated !== 1 || $batchUpdated !== 1) {
                        throw new InventoryPostingException('Inventory changed while posting; the transaction has been rolled back.');
                    }

                    $inventory->setAttribute('quantity_on_hand', $costResult['quantity_on_hand']);
                    $inventory->setAttribute('average_unit_cost', $costResult['average_unit_cost']);
                    $inventory->setAttribute('inventory_value', $costResult['inventory_value']);
                    $batchBalance->setAttribute('quantity_on_hand', $batchQuantityAfter);
                    $lineCost = $this->costs->roundHalfUp($this->costs->add($lineCost, $costResult['cost'], 4), 2);

                    $movement = InventoryMovement::query()->create([
                        'product_id' => $item->product_id,
                        'product_batch_id' => $allocation['product_batch_id'],
                        'warehouse_id' => $sale->warehouse_id,
                        'movement_type' => 'sale',
                        'quantity_delta' => $this->costs->subtract('0', $allocation['quantity'], 3),
                        'unit_cost' => $unitCostBase,
                        'total_cost' => $costResult['cost'],
                        'balance_quantity_after' => $costResult['quantity_on_hand'],
                        'average_cost_after' => $costResult['average_unit_cost'],
                        'inventory_value_after' => $costResult['inventory_value'],
                        'sale_item_id' => $item->getKey(),
                        'created_by' => $createdBy,
                        'moved_at' => now(),
                    ]);

                    InventoryBatchMovement::query()->create([
                        'inventory_movement_id' => $movement->getKey(),
                        'product_batch_id' => $allocation['product_batch_id'],
                        'warehouse_id' => $sale->warehouse_id,
                        'quantity_delta' => $this->costs->subtract('0', $allocation['quantity'], 3),
                        'quantity_after' => $batchQuantityAfter,
                        'moved_at' => $movement->moved_at,
                    ]);

                    SaleItemBatchAllocation::query()->create([
                        'sale_item_id' => $item->getKey(),
                        'product_batch_id' => $allocation['product_batch_id'],
                        'inventory_batch_movement_id' => $movement->batchMovement()->value('id'),
                        'quantity' => $allocation['sale_quantity'],
                        'base_quantity' => $allocation['quantity'],
                    ]);
                }

                $unitCostSaleUnit = $this->costs->roundHalfUp(
                    $this->costs->multiply($unitCostBase, $conversionFactor, 12),
                    2,
                );
                $item->forceFill([
                    'unit_cost_at_posting' => $unitCostSaleUnit,
                    'cost_total_at_posting' => $lineCost,
                ])->save();
            }

            $sale->forceFill(['status' => 'posted', 'posted_at' => now()])->save();

            return $sale->refresh();
        }, 3);
    }

    private function lockProducts(array $productIds): Collection
    {
        $ids = array_values(array_unique(array_map('intval', $productIds)));
        sort($ids);

        $products = Product::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        if ($products->count() !== count($ids)) {
            throw new InventoryPostingException('A document references a missing product.');
        }

        return $products;
    }

    private function lockInventoryBalance(int $productId, int $warehouseId): InventoryBalance
    {
        InventoryBalance::query()->firstOrCreate(
            ['product_id' => $productId, 'warehouse_id' => $warehouseId],
            ['quantity_on_hand' => '0.000', 'average_unit_cost' => '0.00', 'inventory_value' => '0.00'],
        );

        return InventoryBalance::query()
            ->where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function lockBatchBalance(int $batchId, int $warehouseId): InventoryBatchBalance
    {
        InventoryBatchBalance::query()->firstOrCreate(
            ['product_batch_id' => $batchId, 'warehouse_id' => $warehouseId],
            ['quantity_on_hand' => '0.000'],
        );

        return InventoryBatchBalance::query()
            ->where('product_batch_id', $batchId)
            ->where('warehouse_id', $warehouseId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function lockQuarantineBalance(int $batchId, int $warehouseId): InventoryQuarantineBalance
    {
        InventoryQuarantineBalance::query()->firstOrCreate(
            ['product_batch_id' => $batchId, 'warehouse_id' => $warehouseId],
            ['quantity_quarantined' => '0.000'],
        );

        return InventoryQuarantineBalance::query()
            ->where('product_batch_id', $batchId)
            ->where('warehouse_id', $warehouseId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function assertAggregateMatchesBatches(InventoryBalance $inventory, int $warehouseId): void
    {
        $batchQuantity = InventoryBatchBalance::query()
            ->where('warehouse_id', $warehouseId)
            ->whereHas('productBatch', fn ($query) => $query->where('product_id', $inventory->product_id))
            ->lockForUpdate()
            ->get()
            ->reduce(
                fn (string $sum, InventoryBatchBalance $balance): string => $this->costs->add($sum, (string) $balance->quantity_on_hand, 3),
                '0.000',
            );

        if ($this->costs->compare((string) $inventory->quantity_on_hand, $batchQuantity, 3) !== 0) {
            throw new InventoryPostingException('Aggregate inventory does not match the sum of its batch balances.');
        }
    }

    private function validateReceiptQuantities(GoodsReceiptItem $item): void
    {
        if (($item->purchase_item_id === null) === ($item->shipment_item_id === null)) {
            throw new InventoryPostingException("Receipt item {$item->getKey()} must have exactly one procurement source.");
        }

        foreach (['quantity_received', 'quantity_accepted', 'quantity_damaged', 'quantity_rejected'] as $field) {
            if ($this->costs->compare((string) $item->{$field}, '0', 3) < 0) {
                throw new InventoryPostingException("Receipt item {$item->getKey()} contains a negative quantity.");
            }
        }
        if ($this->costs->compare((string) $item->conversion_factor, '0', 6) <= 0) {
            throw new InventoryPostingException("Receipt item {$item->getKey()} requires a positive conversion factor.");
        }

        $accounted = $this->costs->add(
            $this->costs->add((string) $item->quantity_accepted, (string) $item->quantity_damaged, 3),
            (string) $item->quantity_rejected,
            3,
        );
        if ($this->costs->compare((string) $item->quantity_received, $accounted, 3) !== 0) {
            throw new InventoryPostingException("Receipt item {$item->getKey()} quantities do not reconcile.");
        }
    }

    private function validateSaleItem(SaleItem $item, Product $product): void
    {
        $quantity = (string) $item->quantity;
        $conversionFactor = (string) $item->conversion_factor;
        $baseQuantity = (string) $item->base_quantity;

        if ($this->costs->compare($quantity, '0', 3) <= 0) {
            throw new InventoryPostingException("Sale item {$item->getKey()} requires a positive sale-unit quantity.");
        }
        if ($this->costs->compare($conversionFactor, '0', 6) <= 0) {
            throw new InventoryPostingException("Sale item {$item->getKey()} requires a positive conversion factor.");
        }

        $this->assertProductUnitConversion(
            $product,
            (int) $item->unit_id,
            $conversionFactor,
            'sale_enabled',
            "Sale item {$item->getKey()}",
        );
        $this->assertBaseQuantity(
            $quantity,
            $conversionFactor,
            $baseQuantity,
            "Sale item {$item->getKey()}",
        );
    }

    private function validateReceiptSource(GoodsReceipt $receipt, GoodsReceiptItem $item, Product $product): void
    {
        if ($item->purchase_item_id !== null) {
            $source = PurchaseItem::query()->whereKey($item->purchase_item_id)->lockForUpdate()->firstOrFail();
            if ((int) $source->product_id !== (int) $item->product_id
                || (int) $source->purchase_id !== (int) $receipt->purchase_id) {
                throw new InventoryPostingException("Receipt item {$item->getKey()} does not match its purchase source.");
            }

            $this->assertReceiptSourceUnitAndQuantity(
                $item,
                $product,
                (int) $source->unit_id,
                (string) $source->conversion_factor,
                (string) $source->quantity,
                (string) $source->base_quantity,
                "Purchase item {$source->getKey()}",
            );

            return;
        }

        if ($item->shipment_item_id !== null) {
            $shipmentItem = ShipmentItem::query()->whereKey($item->shipment_item_id)->lockForUpdate()->firstOrFail();
            if ((int) $shipmentItem->shipment_id !== (int) $receipt->shipment_id) {
                throw new InventoryPostingException("Receipt item {$item->getKey()} does not match its shipment source.");
            }

            $importItem = ImportOrderItem::query()->whereKey($shipmentItem->import_order_item_id)->lockForUpdate()->firstOrFail();
            if ((int) $importItem->product_id !== (int) $item->product_id) {
                throw new InventoryPostingException("Receipt item {$item->getKey()} does not match its shipment product.");
            }

            $this->assertProductUnitConversion(
                $product,
                (int) $importItem->unit_id,
                (string) $importItem->conversion_factor,
                'purchase_enabled',
                "Import order item {$importItem->getKey()}",
            );
            $this->assertBaseQuantity(
                (string) $importItem->ordered_quantity,
                (string) $importItem->conversion_factor,
                (string) $importItem->ordered_base_quantity,
                "Import order item {$importItem->getKey()}",
            );
            $this->assertBaseQuantity(
                (string) $shipmentItem->shipped_quantity,
                (string) $importItem->conversion_factor,
                (string) $shipmentItem->shipped_base_quantity,
                "Shipment item {$shipmentItem->getKey()}",
            );
            $this->assertReceiptSourceUnitAndQuantity(
                $item,
                $product,
                (int) $importItem->unit_id,
                (string) $importItem->conversion_factor,
                (string) $shipmentItem->shipped_quantity,
                (string) $shipmentItem->shipped_base_quantity,
                "Shipment item {$shipmentItem->getKey()}",
            );

            return;
        }

        throw new InventoryPostingException("Receipt item {$item->getKey()} has no valid procurement source.");
    }

    private function assertReceiptSourceUnitAndQuantity(
        GoodsReceiptItem $item,
        Product $product,
        int $sourceUnitId,
        string $sourceConversionFactor,
        string $sourceQuantity,
        string $sourceBaseQuantity,
        string $sourceLabel,
    ): void {
        if ((int) $item->unit_id !== $sourceUnitId
            || $this->costs->compare((string) $item->conversion_factor, $sourceConversionFactor, 6) !== 0) {
            throw new InventoryPostingException("Receipt item {$item->getKey()} unit or conversion factor does not match {$sourceLabel}.");
        }

        $this->assertProductUnitConversion(
            $product,
            $sourceUnitId,
            $sourceConversionFactor,
            'purchase_enabled',
            $sourceLabel,
        );
        $this->assertBaseQuantity($sourceQuantity, $sourceConversionFactor, $sourceBaseQuantity, $sourceLabel);
    }

    private function assertProductUnitConversion(
        Product $product,
        int $unitId,
        string $conversionFactor,
        string $enabledColumn,
        string $label,
    ): void {
        if ((int) $product->base_unit_id === $unitId) {
            $expectedFactor = '1.000000';
        } else {
            $conversion = $product->conversions()
                ->where('unit_id', $unitId)
                ->where($enabledColumn, true)
                ->lockForUpdate()
                ->first();
            if ($conversion === null) {
                throw new InventoryPostingException("{$label} uses a unit that is not enabled for this product.");
            }
            $expectedFactor = (string) $conversion->conversion_factor;
        }

        if ($this->costs->compare($conversionFactor, $expectedFactor, 6) !== 0) {
            throw new InventoryPostingException("{$label} conversion factor does not match the product unit definition.");
        }
    }

    private function assertBaseQuantity(string $quantity, string $conversionFactor, string $baseQuantity, string $label): void
    {
        $expectedBaseQuantity = $this->costs->roundHalfUp(
            $this->costs->multiply($quantity, $conversionFactor, 12),
            3,
        );
        if ($this->costs->compare($expectedBaseQuantity, '0', 3) <= 0) {
            throw new InventoryPostingException("{$label} base quantity rounds to zero at inventory precision.");
        }
        if ($this->costs->compare($expectedBaseQuantity, $baseQuantity, 3) !== 0) {
            throw new InventoryPostingException("{$label} base quantity does not match quantity times conversion factor.");
        }
    }

    private function baseQuantity(string $quantity, string $conversionFactor): string
    {
        return $this->costs->roundHalfUp($this->costs->multiply($quantity, $conversionFactor, 12), 3);
    }

    private function receiptUnitCost(GoodsReceipt $receipt, GoodsReceiptItem $item, string $baseQuantity): string
    {
        if ($item->purchase_item_id !== null) {
            $purchaseItem = PurchaseItem::query()->whereKey($item->purchase_item_id)->lockForUpdate()->firstOrFail();
            if ((int) $purchaseItem->product_id !== (int) $item->product_id
                || (int) $purchaseItem->purchase_id !== (int) $receipt->purchase_id) {
                throw new InventoryPostingException("Receipt item {$item->getKey()} does not match its purchase source.");
            }
            if ($this->costs->compare((string) $purchaseItem->base_quantity, '0', 3) <= 0) {
                throw new InventoryPostingException("Purchase item {$purchaseItem->getKey()} has no valid base quantity.");
            }
            $unitCost = $this->costs->divide(
                (string) $purchaseItem->line_total_base,
                (string) $purchaseItem->base_quantity,
                10,
            );
        } elseif ($item->shipment_item_id !== null) {
            $shipmentItem = ShipmentItem::query()->whereKey($item->shipment_item_id)->lockForUpdate()->firstOrFail();
            $importItem = ImportOrderItem::query()->whereKey($shipmentItem->import_order_item_id)->lockForUpdate()->firstOrFail();
            if ((int) $importItem->product_id !== (int) $item->product_id
                || (int) $shipmentItem->shipment_id !== (int) $receipt->shipment_id) {
                throw new InventoryPostingException("Receipt item {$item->getKey()} does not match its shipment source.");
            }
            $importOrder = ImportOrder::query()->whereKey($importItem->import_order_id)->lockForUpdate()->firstOrFail();
            if ($this->costs->compare((string) $importItem->ordered_base_quantity, '0', 3) <= 0) {
                throw new InventoryPostingException("Import order item {$importItem->getKey()} has no valid base quantity.");
            }
            $baseLineValue = $this->costs->multiply((string) $importItem->line_total, (string) $importOrder->exchange_rate_to_base, 12);
            $unitCost = $this->costs->divide($baseLineValue, (string) $importItem->ordered_base_quantity, 10);
        } else {
            throw new InventoryPostingException("Receipt item {$item->getKey()} has no valid procurement source.");
        }

        $allocatedCosts = LandedCostAllocation::query()
            ->where('goods_receipt_item_id', $item->getKey())
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
        foreach ($allocatedCosts as $allocation) {
            $expense = ShipmentExpense::query()->whereKey($allocation->shipment_expense_id)->lockForUpdate()->firstOrFail();
            if ($expense->capitalizable && $expense->status === 'allocated') {
                if ($receipt->shipment_id === null || (int) $expense->shipment_id !== (int) $receipt->shipment_id) {
                    throw new InventoryPostingException("Landed-cost allocation {$allocation->getKey()} belongs to a different shipment.");
                }
                $allocatedCost = $this->costs->divide((string) $allocation->allocated_amount_base, $baseQuantity, 10);
                $unitCost = $this->costs->add($unitCost, $allocatedCost, 10);
            }
        }

        return $this->costs->roundHalfUp($unitCost, 2);
    }

    private function validateShipmentLandedCosts(int $shipmentId): void
    {
        $expenses = ShipmentExpense::query()
            ->where('shipment_id', $shipmentId)
            ->where('capitalizable', true)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($expenses as $expense) {
            if ($expense->status === 'void') {
                continue;
            }
            if ($expense->status !== 'allocated') {
                throw new InventoryPostingException("Capitalizable shipment expense {$expense->getKey()} must be allocated before receiving stock.");
            }

            $allocated = LandedCostAllocation::query()
                ->where('shipment_expense_id', $expense->getKey())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->reduce(
                    fn (string $sum, LandedCostAllocation $allocation): string => $this->costs->add($sum, (string) $allocation->allocated_amount_base, 2),
                    '0.00',
                );
            if ($this->costs->compare($allocated, (string) $expense->amount_base, 2) !== 0) {
                throw new InventoryPostingException("Capitalizable shipment expense {$expense->getKey()} is not fully allocated.");
            }
        }
    }
}
