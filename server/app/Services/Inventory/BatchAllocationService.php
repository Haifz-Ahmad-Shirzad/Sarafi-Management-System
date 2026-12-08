<?php

namespace App\Services\Inventory;

use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BatchAllocationService
{
    public function __construct(
        private readonly InventoryAvailabilityService $availability,
        private readonly WeightedAverageCostService $costs,
    ) {}

    public function allocate(Product $product, int $warehouseId, string $quantity, ?string $nonExpiryPolicy = null): Collection
    {
        if (DB::transactionLevel() === 0) {
            throw new InventoryPostingException('Batch allocation must run inside a database transaction.');
        }
        if ($this->costs->compare($quantity, '0', 3) <= 0) {
            throw new InventoryPostingException('Batch allocation quantity must be positive.');
        }

        $product = Product::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
        $remaining = $quantity;
        $allocations = collect();

        foreach ($this->availability->lockAvailableBatches($product, $warehouseId, $nonExpiryPolicy) as $row) {
            if ($this->costs->compare($remaining, '0', 3) <= 0) {
                break;
            }

            $allocated = $this->costs->compare($remaining, $row['available_quantity'], 3) <= 0
                ? $remaining
                : $row['available_quantity'];

            $allocations->push([
                'product_batch_id' => $row['batch']->getKey(),
                'quantity' => $allocated,
            ]);
            $remaining = $this->costs->subtract($remaining, $allocated, 3);
        }

        if ($this->costs->compare($remaining, '0', 3) > 0) {
            throw new InventoryPostingException('Insufficient eligible batch inventory for this issue.');
        }

        return $allocations;
    }
}
