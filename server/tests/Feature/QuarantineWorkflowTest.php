<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\InventoryBalance;
use App\Models\InventoryQuarantineBalance;
use App\Models\InventoryQuarantineMovement;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Inventory\QuarantineService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuarantineWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_quarantine_release_adds_sellable_stock_and_disposal_removes_held_stock(): void
    {
        $this->seed();
        $actor = User::factory()->create();
        $unit = Unit::query()->where('code', 'L')->firstOrFail();
        $category = Category::query()->where('code', 'ENG-OIL')->firstOrFail();
        $brand = Brand::query()->where('name', 'Atlantic')->firstOrFail();
        $product = Product::create(['sku' => 'ATL-QT-01', 'name' => 'Quarantine Test Oil', 'category_id' => $category->id, 'brand_id' => $brand->id, 'base_unit_id' => $unit->id, 'is_active' => true]);
        $batch = ProductBatch::create(['product_id' => $product->id, 'batch_number' => 'ATL-QT-LOT-1', 'status' => 'active']);
        $warehouse = Warehouse::query()->where('is_default', true)->firstOrFail();
        InventoryQuarantineBalance::create(['product_batch_id' => $batch->id, 'warehouse_id' => $warehouse->id, 'quantity_quarantined' => '5']);
        $service = app(QuarantineService::class);

        $service->release($batch->id, $warehouse->id, '3', '4', 'Inspection passed', $actor);
        $service->discard($batch->id, $warehouse->id, '2', 'Unrecoverable container damage', $actor);

        $this->assertSame('3.000', InventoryBalance::query()->where('product_id', $product->id)->value('quantity_on_hand'));
        $this->assertSame('0.000', InventoryQuarantineBalance::query()->value('quantity_quarantined'));
        $this->assertSame(['released', 'disposed'], InventoryQuarantineMovement::query()->orderBy('id')->pluck('movement_type')->all());
    }
}
