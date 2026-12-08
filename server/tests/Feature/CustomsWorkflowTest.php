<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Currency;
use App\Models\Product;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\BusinessWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomsWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_customs_record_captures_converted_duty_and_updates_shipment_clearance_state(): void
    {
        $this->seed();
        $manager = User::factory()->create();
        $manager->roles()->attach(Role::query()->where('slug', 'manager')->value('id'));
        $currency = Currency::query()->where('code', 'AFN')->firstOrFail();
        $unit = Unit::query()->where('code', 'L')->firstOrFail();
        $category = Category::query()->where('code', 'ENG-OIL')->firstOrFail();
        $brand = Brand::query()->where('name', 'Atlantic')->firstOrFail();
        $product = Product::create(['sku' => 'CUSTOMS-001', 'name' => 'Engine Oil', 'category_id' => $category->id, 'brand_id' => $brand->id, 'base_unit_id' => $unit->id, 'is_active' => true]);
        $supplier = Supplier::create(['supplier_code' => 'CUSTOMS-SUP', 'name' => 'Customs Supplier', 'is_active' => true]);
        $order = app(BusinessWorkflowService::class)->createImportOrder([
            'supplier_id' => $supplier->id, 'ordered_at' => today()->toDateString(), 'currency_code' => $currency->code,
            'exchange_rate_to_base' => '1', 'items' => [['product_id' => $product->id, 'unit_id' => $unit->id, 'quantity' => '10', 'unit_price' => '5']],
        ], $manager);
        $shipment = app(BusinessWorkflowService::class)->createShipment([
            'import_order_id' => $order->id, 'origin' => 'Jebel Ali', 'destination' => 'Kandahar',
            'items' => [['import_order_item_id' => $order->items->first()->id, 'quantity' => '10']],
        ], $manager);

        $response = $this->actingAs($manager)->post(route('business.customs.store'), [
            'shipment_id' => $shipment->id, 'record_number' => 'CUS-2026-0001', 'customs_office' => 'Kandahar',
            'submitted_at' => now()->toDateTimeLocalString(), 'status' => 'held', 'duty_amount' => '10.00',
            'currency_code' => $currency->code, 'exchange_rate_to_base' => '2.5', 'document_reference' => 'DOC-001',
        ]);

        $response->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('customs_records', ['shipment_id' => $shipment->id, 'record_number' => 'CUS-2026-0001', 'duty_amount_base' => '25.00']);
        $this->assertSame('customs_hold', $shipment->fresh()->status);

        $this->actingAs($manager)->post(route('business.customs.store'), [
            'shipment_id' => $shipment->id, 'record_number' => 'CUS-2026-0002', 'status' => 'cleared',
            'cleared_at' => now()->toDateTimeLocalString(), 'duty_amount' => '0', 'currency_code' => $currency->code,
            'exchange_rate_to_base' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('cleared', $shipment->fresh()->status);
    }
}
