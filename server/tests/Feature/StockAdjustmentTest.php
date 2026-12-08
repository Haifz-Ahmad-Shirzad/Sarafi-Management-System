<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\InventoryBalance;
use App\Models\InventoryBatchBalance;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\StockAdjustment;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Inventory\StockAdjustmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StockAdjustmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_positive_and_negative_adjustments_keep_weighted_average_and_batch_stock_in_sync(): void
    {
        [$actor, $product, $batch, $warehouse] = $this->fixture();
        $service = app(StockAdjustmentService::class);
        $service->recordAndPost([
            'warehouse_id' => $warehouse->id, 'reason' => 'Opening physical count',
            'items' => [['product_batch_id' => $batch->id, 'quantity_delta' => '10', 'unit_cost' => '4']],
        ], $actor);
        $service->recordAndPost([
            'warehouse_id' => $warehouse->id, 'reason' => 'Cycle count variance',
            'items' => [['product_batch_id' => $batch->id, 'quantity_delta' => '-3']],
        ], $actor);

        $balance = InventoryBalance::query()->where('product_id', $product->id)->firstOrFail();
        $batchBalance = InventoryBatchBalance::query()->where('product_batch_id', $batch->id)->firstOrFail();
        $this->assertSame('7.000', $balance->quantity_on_hand);
        $this->assertSame('28.00', $balance->inventory_value);
        $this->assertSame('7.000', $batchBalance->quantity_on_hand);
        $this->assertSame(2, InventoryMovement::query()->count());
        $this->assertSame('posted', StockAdjustment::query()->latest('id')->firstOrFail()->status);
    }

    public function test_adjustment_cannot_create_negative_batch_or_aggregate_stock(): void
    {
        [$actor, , $batch, $warehouse] = $this->fixture();

        try {
            app(StockAdjustmentService::class)->recordAndPost([
                'warehouse_id' => $warehouse->id, 'reason' => 'Invalid deduction',
                'items' => [['product_batch_id' => $batch->id, 'quantity_delta' => '-1']],
            ], $actor);
            $this->fail('Negative stock adjustment should be rejected.');
        } catch (ValidationException) {
            $this->assertSame(0, StockAdjustment::query()->count());
            $this->assertSame(0, InventoryMovement::query()->count());
        }
    }

    private function fixture(): array
    {
        $this->seed();
        $actor = User::factory()->create();
        $unit = Unit::query()->where('code', 'L')->firstOrFail();
        $category = Category::query()->where('code', 'ENG-OIL')->firstOrFail();
        $brand = Brand::query()->where('name', 'Atlantic')->firstOrFail();
        $product = Product::create(['sku' => 'ATL-ADJ-01', 'name' => 'Adjustment Test Oil', 'category_id' => $category->id, 'brand_id' => $brand->id, 'base_unit_id' => $unit->id, 'expiry_tracked' => false, 'is_active' => true]);
        $batch = ProductBatch::create(['product_id' => $product->id, 'batch_number' => 'ATL-ADJ-LOT-1', 'status' => 'active']);
        $warehouse = Warehouse::query()->where('is_default', true)->firstOrFail();

        return [$actor, $product, $batch, $warehouse];
    }
}
