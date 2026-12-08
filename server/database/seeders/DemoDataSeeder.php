<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\CustomsRecord;
use App\Models\ExpenseCategory;
use App\Models\ImportOrder;
use App\Models\InventoryBatchBalance;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\BusinessWorkflowService;
use App\Services\Inventory\ReturnPostingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $actor = User::query()
            ->whereHas('roles', fn ($query) => $query->whereIn('slug', ['admin', 'manager']))
            ->orderBy('id')->first();

        if ($actor === null) {
            $this->command?->warn('AOLMS demo data skipped: create an administrator or manager account first.');

            return;
        }

        $marker = 'AOLMS-DEMO-IMPORT-001';
        $existingOrder = ImportOrder::query()->where('notes', $marker)->first();
        if ($existingOrder !== null) {
            $this->ensureDemoPurchaseReturn($existingOrder, $actor);
            $this->command?->info('AOLMS business demo data already exists; no rows were changed.');

            return;
        }

        DB::transaction(function () use ($actor, $marker): void {
            $currency = Currency::query()->where('code', 'AFN')->firstOrFail();
            $category = Category::query()->where('code', 'ENG-OIL')->firstOrFail();
            $brand = Brand::query()->where('name', 'Atlantic')->firstOrFail();
            $unit = Unit::query()->where('code', 'L')->firstOrFail();
            $warehouse = Warehouse::query()->where('is_default', true)->where('is_active', true)->firstOrFail();
            $supplier = Supplier::query()->firstOrCreate(['supplier_code' => 'DEMO-ATL-SUP-001'], [
                'name' => 'Caspian Lubricants Trading (Fictional)', 'contact_person' => 'Naveed Salehi',
                'phone' => '0700000201', 'email' => 'demo.supplier@example.test', 'address' => 'Kandahar, Afghanistan', 'is_active' => true,
            ]);
            $customer = Customer::query()->firstOrCreate(['email' => 'demo.buyer@example.test'], [
                'name' => 'Kandahar Motor Works (Fictional)', 'phone' => '0700000202',
                'address' => 'Kandahar, Afghanistan', 'notes' => 'Fictional AOLMS university demonstration account.',
            ]);
            $product = Product::query()->firstOrCreate(['sku' => 'DEMO-ATL-5W30'], [
                'name' => 'Atlantic Premium 5W-30 Engine Oil (Demo)', 'category_id' => $category->id,
                'brand_id' => $brand->id, 'base_unit_id' => $unit->id, 'reorder_level' => 10,
                'expiry_tracked' => true, 'is_active' => true,
            ]);
            $expenseCategory = ExpenseCategory::query()->where('code', 'FREIGHT')->firstOrFail();

            $workflows = app(BusinessWorkflowService::class);
            $order = $workflows->createImportOrder([
                'supplier_id' => $supplier->id, 'ordered_at' => today()->subDays(4)->toDateString(),
                'currency_code' => $currency->code, 'exchange_rate_to_base' => '1', 'notes' => $marker,
                'items' => [['product_id' => $product->id, 'unit_id' => $unit->id, 'quantity' => '120', 'unit_price' => '280']],
            ], $actor);
            $shipment = $workflows->createShipment([
                'import_order_id' => $order->id, 'origin' => 'Jebel Ali, UAE', 'destination' => 'Kandahar, Afghanistan',
                'carrier' => 'Atlantic Demo Freight', 'tracking_number' => 'DEMO-TRACK-001', 'container_number' => 'DEMO-CNT-001',
                'items' => [['import_order_item_id' => $order->items->first()->id, 'quantity' => '120']],
            ], $actor);
            $customs = CustomsRecord::query()->create([
                'shipment_id' => $shipment->id, 'record_number' => 'DEMO-CUS-001', 'customs_office' => 'Kandahar Customs (Demo)',
                'submitted_at' => now()->subDays(2), 'cleared_at' => now()->subDays(1), 'status' => 'cleared',
                'duty_amount' => '1800', 'currency_code' => $currency->code, 'exchange_rate_to_base' => '1',
                'duty_amount_base' => '1800', 'document_reference' => 'DEMO-CUSTOMS-DOC-001',
                'notes' => 'Fictional university demonstration customs entry.',
            ]);
            $shipment->forceFill(['status' => $customs->status])->save();
            $receipt = $workflows->receiveShipment([
                'shipment_id' => $shipment->id, 'warehouse_id' => $warehouse->id,
                'items' => [['shipment_item_id' => $shipment->items->first()->id, 'quantity_received' => '120',
                    'quantity_accepted' => '116', 'quantity_damaged' => '2', 'quantity_rejected' => '2',
                    'batch_number' => 'DEMO-ATL-LOT-001', 'expiry_date' => today()->addYears(2)->toDateString()]],
            ], $actor);
            $freight = $workflows->recordShipmentExpense([
                'shipment_id' => $shipment->id, 'expense_type' => 'freight', 'description' => 'Fictional inbound freight',
                'provider_supplier_id' => $supplier->id, 'invoice_reference' => 'DEMO-FRT-001', 'currency_code' => $currency->code,
                'amount' => '2400', 'exchange_rate_to_base' => '1', 'capitalizable' => true, 'allocation_method' => 'value',
            ], $actor);
            $workflows->allocateShipmentExpense($freight->id, $actor);
            $workflows->postGoodsReceipt($receipt->id, $actor);
            $sale = $workflows->createSale([
                'customer_id' => $customer->id, 'warehouse_id' => $warehouse->id, 'document_date' => today()->toDateString(),
                'currency_code' => $currency->code, 'exchange_rate_to_base' => '1',
                'items' => [['product_id' => $product->id, 'unit_id' => $unit->id, 'quantity' => '8', 'unit_price' => '480', 'discount_amount' => '0']],
            ], $actor);
            $saleItem = $sale->items->first();
            $batchId = $saleItem->batchAllocations->firstOrFail()->product_batch_id;
            app(ReturnPostingService::class)->postSalesReturn([
                'sale_id' => $sale->id, 'return_date' => today()->toDateString(),
                'reason' => 'Fictional demonstration return in resalable condition.',
                'items' => [['sale_item_id' => $saleItem->id, 'product_batch_id' => $batchId, 'quantity' => '1', 'restockable' => true]],
            ], $actor);
            $workflows->receivePayment([
                'customer_id' => $customer->id, 'amount' => '1000', 'currency_code' => $currency->code,
                'exchange_rate_to_base' => '1', 'payment_method' => 'cash', 'external_reference' => 'DEMO-REC-001',
                'allocations' => [['invoice_id' => $sale->id, 'amount' => '1000']],
            ], $actor);
            $workflows->receivePayment([
                'supplier_id' => $supplier->id, 'amount' => '5000', 'currency_code' => $currency->code,
                'exchange_rate_to_base' => '1', 'payment_method' => 'bank_transfer', 'external_reference' => 'DEMO-SUP-PAY-001',
                'allocations' => [['invoice_id' => Purchase::query()->where('import_order_id', $order->id)->value('id'), 'amount' => '5000']],
            ], $actor, true);
            $workflows->recordExpense([
                'expense_category_id' => $expenseCategory->id, 'expense_date' => today()->toDateString(),
                'description' => 'Fictional warehouse utilities', 'amount' => '1200', 'currency_code' => $currency->code,
                'exchange_rate_to_base' => '1', 'paid_amount' => '0', 'notes' => 'AOLMS demo operating expense.',
            ], $actor);
        });

        $this->ensureDemoPurchaseReturn(ImportOrder::query()->where('notes', $marker)->firstOrFail(), $actor);

        $this->command?->info('AOLMS fictional demo data ready: import, customs, receipt, landed cost, batch stock, sale, customer and supplier returns, payments and expense.');
    }

    private function ensureDemoPurchaseReturn(ImportOrder $order, User $actor): void
    {
        $reason = 'Fictional demonstration supplier quality return.';
        $purchase = Purchase::query()->where('import_order_id', $order->id)->where('status', 'posted')->with('items')->first();

        if ($purchase === null || PurchaseReturn::query()->where('purchase_id', $purchase->id)->where('reason', $reason)->exists()) {
            return;
        }

        $item = $purchase->items->first();
        if ($item === null) {
            return;
        }

        $batch = ProductBatch::query()->where('product_id', $item->product_id)
            ->when($item->import_order_item_id !== null,
                fn ($query) => $query->where('import_order_item_id', $item->import_order_item_id),
                fn ($query) => $query->whereHas('goodsReceiptItems', fn ($query) => $query->where('purchase_item_id', $item->id)))
            ->whereHas('inventoryBalances', fn ($query) => $query->where('warehouse_id', $purchase->warehouse_id)->where('quantity_on_hand', '>', 0))
            ->first();

        if ($batch === null || InventoryBatchBalance::query()->where('product_batch_id', $batch->id)
            ->where('warehouse_id', $purchase->warehouse_id)->value('quantity_on_hand') < 1) {
            $this->command?->warn('AOLMS supplier return demo skipped: no sellable batch quantity is available.');

            return;
        }

        app(ReturnPostingService::class)->postPurchaseReturn([
            'purchase_id' => $purchase->id,
            'return_date' => today()->toDateString(),
            'reason' => $reason,
            'items' => [['purchase_item_id' => $item->id, 'product_batch_id' => $batch->id, 'quantity' => '1']],
        ], $actor);
    }
}
