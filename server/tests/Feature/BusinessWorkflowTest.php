<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\InventoryBalance;
use App\Models\InventoryQuarantineMovement;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\BusinessWorkflowService;
use App\Services\Inventory\ReturnPostingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_receipt_landed_cost_and_sale_post_atomically_through_weighted_average_inventory(): void
    {
        $actor = User::factory()->create();
        $currency = Currency::create(['code' => 'AFN', 'name' => 'Afghan Afghani', 'is_base_currency' => true, 'is_active' => true]);
        $unit = Unit::create(['code' => 'L', 'name' => 'Litre', 'symbol' => 'L', 'decimal_places' => 3, 'is_active' => true]);
        $category = Category::create(['code' => 'OIL', 'name' => 'Engine oil', 'is_active' => true]);
        $brand = Brand::create(['name' => 'Atlantic', 'is_active' => true]);
        $product = Product::create(['sku' => 'ATL-WF-001', 'name' => 'Atlantic Engine Oil', 'category_id' => $category->id, 'brand_id' => $brand->id, 'base_unit_id' => $unit->id, 'expiry_tracked' => false, 'reorder_level' => 2, 'is_active' => true]);
        $supplier = Supplier::create(['supplier_code' => 'SUP-WF-001', 'name' => 'Fictional Gulf Lubricants', 'is_active' => true]);
        $warehouse = Warehouse::create(['code' => 'ATL-WF', 'name' => 'Demo Warehouse', 'is_default' => true, 'is_active' => true]);
        $workflows = app(BusinessWorkflowService::class);

        $order = $workflows->createImportOrder([
            'supplier_id' => $supplier->id, 'ordered_at' => today()->toDateString(), 'currency_code' => $currency->code,
            'exchange_rate_to_base' => '1', 'items' => [['product_id' => $product->id, 'unit_id' => $unit->id, 'quantity' => '10', 'unit_price' => '2']],
        ], $actor);
        $shipment = $workflows->createShipment([
            'import_order_id' => $order->id, 'origin' => 'Jebel Ali', 'destination' => 'Kandahar',
            'items' => [['import_order_item_id' => $order->items->first()->id, 'quantity' => '10']],
        ], $actor);
        $receipt = $workflows->receiveShipment([
            'shipment_id' => $shipment->id, 'warehouse_id' => $warehouse->id,
            'items' => [['shipment_item_id' => $shipment->items->first()->id, 'quantity_received' => '10', 'quantity_accepted' => '10', 'quantity_damaged' => '0', 'quantity_rejected' => '0', 'batch_number' => 'ATL-WF-LOT-1']],
        ], $actor);
        $expense = $workflows->recordShipmentExpense([
            'shipment_id' => $shipment->id, 'expense_type' => 'freight', 'description' => 'Fictional inbound freight',
            'currency_code' => $currency->code, 'amount' => '10', 'exchange_rate_to_base' => '1',
            'capitalizable' => true, 'allocation_method' => 'value',
        ], $actor);
        $workflows->allocateShipmentExpense($expense->id, $actor);
        $workflows->postGoodsReceipt($receipt->id, $actor);

        $purchase = Purchase::query()->where('import_order_id', $order->id)->firstOrFail();
        $this->assertSame('posted', $purchase->status);
        $this->assertSame('20.00', $purchase->total_amount);
        $this->assertSame('posted', $receipt->fresh()->status);
        $this->assertSame('received', $order->fresh()->status);

        $customer = Customer::create(['name' => 'Fictional Multi-invoice Buyer', 'phone' => '0700000123']);
        $sale = $workflows->createSale([
            'customer_id' => $customer->id, 'warehouse_id' => $warehouse->id, 'document_date' => today()->toDateString(), 'currency_code' => $currency->code,
            'exchange_rate_to_base' => '1', 'items' => [['product_id' => $product->id, 'unit_id' => $unit->id, 'quantity' => '2', 'unit_price' => '4', 'discount_amount' => '0']],
        ], $actor);
        $this->assertSame('posted', $sale->status);
        $this->assertSame('8.000', InventoryBalance::query()->where('product_id', $product->id)->value('quantity_on_hand'));
        $this->assertSame('3.00', $sale->items->first()->unit_cost_at_posting);
        $this->assertSame(1, Sale::query()->count());

        $saleItem = $sale->items->first();
        $saleBatchId = $saleItem->batchAllocations()->firstOrFail()->product_batch_id;
        $returns = app(ReturnPostingService::class);
        $salesReturn = $returns->postSalesReturn([
            'sale_id' => $sale->id, 'return_date' => today()->toDateString(), 'reason' => 'Fictional customer return',
            'items' => [['sale_item_id' => $saleItem->id, 'product_batch_id' => $saleBatchId, 'quantity' => '1', 'restockable' => false]],
        ], $actor);
        $this->assertTrue(InventoryQuarantineMovement::query()
            ->where('sales_return_item_id', $salesReturn->items->firstOrFail()->id)
            ->where('movement_type', 'hold')->exists());
        $purchaseReturn = $returns->postPurchaseReturn([
            'purchase_id' => $purchase->id, 'return_date' => today()->toDateString(), 'reason' => 'Fictional supplier quality return',
            'items' => [['purchase_item_id' => $purchase->items->first()->id, 'product_batch_id' => $saleBatchId, 'quantity' => '1']],
        ], $actor);

        $this->assertSame('posted', $salesReturn->status);
        $this->assertSame('4.00', $salesReturn->total_amount);
        $this->assertSame('posted', $purchaseReturn->status);
        $this->assertSame('2.00', $purchaseReturn->total_amount);
        $this->assertSame('7.000', InventoryBalance::query()->where('product_id', $product->id)->value('quantity_on_hand'));

        $secondSale = $workflows->createSale([
            'customer_id' => $customer->id, 'warehouse_id' => $warehouse->id, 'document_date' => today()->toDateString(),
            'currency_code' => $currency->code, 'exchange_rate_to_base' => '1',
            'items' => [['product_id' => $product->id, 'unit_id' => $unit->id, 'quantity' => '1', 'unit_price' => '5', 'discount_amount' => '0']],
        ], $actor);
        $customerPayment = $workflows->receivePayment([
            'customer_id' => $customer->id, 'amount' => '6', 'currency_code' => $currency->code, 'exchange_rate_to_base' => '1',
            'payment_method' => 'cash', 'allocations' => [
                ['invoice_id' => $sale->id, 'amount' => '4'], ['invoice_id' => $secondSale->id, 'amount' => '2'],
            ],
        ], $actor);
        $supplierPayment = $workflows->receivePayment([
            'supplier_id' => $supplier->id, 'amount' => '5', 'currency_code' => $currency->code, 'exchange_rate_to_base' => '1',
            'payment_method' => 'cash', 'allocations' => [['invoice_id' => $purchase->id, 'amount' => '5']],
        ], $actor, true);
        $this->assertSame(2, $customerPayment->customerAllocations()->count());
        $this->assertSame(1, $supplierPayment->supplierAllocations()->count());
    }
}
