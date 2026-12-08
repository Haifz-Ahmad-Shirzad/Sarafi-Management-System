<?php

namespace Tests\Unit;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Currency;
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
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductUnitConversion;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleItemBatchAllocation;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Inventory\BatchAllocationService;
use App\Services\Inventory\InventoryPostingException;
use App\Services\Inventory\InventoryPostingService;
use App\Services\Inventory\WeightedAverageCostService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class InventoryPostingServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Product $product;

    private Warehouse $warehouse;

    private PurchaseItem $purchaseItem;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        Currency::query()->create([
            'code' => 'AFN',
            'name' => 'Afghani',
            'is_base_currency' => true,
            'is_active' => true,
        ]);
        $unit = Unit::query()->create(['code' => 'EA', 'name' => 'Each', 'decimal_places' => 3]);
        $category = Category::query()->create(['code' => 'OIL', 'name' => 'Oil']);
        $brand = Brand::query()->create(['name' => 'Atlantic']);
        $this->product = Product::query()->create([
            'sku' => 'ATL-001',
            'name' => 'Engine Oil',
            'category_id' => $category->getKey(),
            'brand_id' => $brand->getKey(),
            'base_unit_id' => $unit->getKey(),
            'expiry_tracked' => true,
        ]);
        $this->warehouse = Warehouse::query()->create([
            'code' => 'MAIN',
            'name' => 'Main Warehouse',
            'is_default' => true,
            'is_active' => true,
        ]);

        $supplier = Supplier::query()->create([
            'supplier_code' => 'SUP-001',
            'name' => 'Test Supplier',
            'is_active' => true,
        ]);
        $purchase = Purchase::query()->create([
            'purchase_number' => 'PUR-001',
            'supplier_id' => $supplier->getKey(),
            'warehouse_id' => $this->warehouse->getKey(),
            'created_by' => $this->user->getKey(),
            'document_date' => today(),
            'currency_code' => 'AFN',
            'exchange_rate_to_base' => '1.00000000',
            'status' => 'posted',
        ]);
        $this->purchaseItem = PurchaseItem::query()->create([
            'purchase_id' => $purchase->getKey(),
            'product_id' => $this->product->getKey(),
            'unit_id' => $unit->getKey(),
            'line_number' => 1,
            'quantity' => '100.000',
            'conversion_factor' => '1.000000',
            'base_quantity' => '100.000',
            'unit_cost' => '2.00',
            'unit_cost_base' => '2.00',
            'discount_amount' => '0.00',
            'line_total' => '200.00',
            'line_total_base' => '200.00',
        ]);
    }

    public function test_weighted_average_cost_uses_explicit_decimal_rounding(): void
    {
        $result = app(WeightedAverageCostService::class)->receive('10.000', '100.00', '5.000', '14.00');

        self::assertSame('15.000', $result['quantity_on_hand']);
        self::assertSame('170.00', $result['inventory_value']);
        self::assertSame('11.33', $result['average_unit_cost']);
        self::assertSame('70.00', $result['incoming_value']);
    }

    public function test_receipt_posts_accepted_and_damaged_goods_but_not_rejected_goods(): void
    {
        $batch = $this->batch('LOT-1', today()->addDays(30)->toDateString());
        $receipt = $this->receipt([
            [
                'quantity_received' => '10.000',
                'quantity_accepted' => '8.000',
                'quantity_damaged' => '1.000',
                'quantity_rejected' => '1.000',
                'batch_id' => $batch->getKey(),
            ],
        ]);

        app(InventoryPostingService::class)->postGoodsReceipt($receipt);

        $balance = InventoryBalance::query()->firstOrFail();
        self::assertSame('9.000', $balance->quantity_on_hand);
        self::assertSame('18.00', $balance->inventory_value);
        self::assertSame('2.00', $balance->average_unit_cost);
        self::assertSame('9.000', InventoryBatchBalance::query()->firstOrFail()->quantity_on_hand);
        self::assertSame('1.000', InventoryQuarantineBalance::query()->firstOrFail()->quantity_quarantined);
        self::assertSame(1, InventoryMovement::query()->count());
        self::assertSame(1, InventoryBatchMovement::query()->count());
        self::assertSame(1, InventoryQuarantineMovement::query()->count());
        self::assertSame('9.000', InventoryMovement::query()->firstOrFail()->quantity_delta);
        self::assertSame(
            0,
            app(WeightedAverageCostService::class)->compare((string) InventoryBatchBalance::query()->sum('quantity_on_hand'), '9.000', 3),
        );
        self::assertSame('1.000', InventoryQuarantineMovement::query()->firstOrFail()->quantity);
        self::assertSame('posted', $receipt->fresh()->status);
    }

    public function test_duplicate_receipt_posting_is_rejected_without_duplicate_movements(): void
    {
        $batch = $this->batch('LOT-2', today()->addDays(30)->toDateString());
        $receipt = $this->receipt([
            [
                'quantity_received' => '5.000',
                'quantity_accepted' => '5.000',
                'batch_id' => $batch->getKey(),
            ],
        ]);
        $service = app(InventoryPostingService::class);
        $service->postGoodsReceipt($receipt);

        try {
            $service->postGoodsReceipt($receipt);
            self::fail('A repeated receipt posting should fail.');
        } catch (InventoryPostingException) {
            self::assertSame(1, InventoryMovement::query()->count());
            self::assertSame('5.000', InventoryBalance::query()->firstOrFail()->quantity_on_hand);
        }
    }

    public function test_fefo_allocates_across_batches_and_excludes_expired_recalled_and_quarantined_stock(): void
    {
        $early = $this->batch('EARLY', today()->addDays(5)->toDateString());
        $late = $this->batch('LATE', today()->addDays(10)->toDateString());
        $expired = $this->batch('EXPIRED', today()->subDay()->toDateString(), 'active');
        $recalled = $this->batch('RECALLED', today()->addDays(2)->toDateString(), 'recalled');
        $held = $this->batch('HELD', today()->addDays(1)->toDateString());

        $this->setInventory($early, '2.000');
        $this->setInventory($late, '2.000');
        $this->setInventory($expired, '4.000');
        $this->setInventory($recalled, '3.000');
        $this->setInventory($held, '3.000');
        InventoryQuarantineBalance::query()->create([
            'product_batch_id' => $held->getKey(),
            'warehouse_id' => $this->warehouse->getKey(),
            'quantity_quarantined' => '3.000',
        ]);

        $allocations = DB::transaction(
            fn () => app(BatchAllocationService::class)->allocate($this->product, $this->warehouse->id, '4.000'),
        );

        self::assertSame([
            ['product_batch_id' => $early->getKey(), 'quantity' => '2.000'],
            ['product_batch_id' => $late->getKey(), 'quantity' => '2.000'],
        ], $allocations->all());
    }

    public function test_sale_uses_weighted_average_cost_and_records_split_batch_allocations(): void
    {
        $early = $this->batch('SALE-EARLY', today()->addDays(5)->toDateString());
        $late = $this->batch('SALE-LATE', today()->addDays(10)->toDateString());
        $laterCostItem = PurchaseItem::query()->create([
            'purchase_id' => $this->purchaseItem->purchase_id,
            'product_id' => $this->product->getKey(),
            'unit_id' => $this->purchaseItem->unit_id,
            'line_number' => 2,
            'quantity' => '100.000',
            'conversion_factor' => '1.000000',
            'base_quantity' => '100.000',
            'unit_cost' => '3.00',
            'unit_cost_base' => '3.00',
            'discount_amount' => '0.00',
            'line_total' => '300.00',
            'line_total_base' => '300.00',
        ]);
        $receipt = $this->receipt([
            [
                'quantity_received' => '4.000',
                'quantity_accepted' => '4.000',
                'batch_id' => $early->getKey(),
            ],
            [
                'quantity_received' => '6.000',
                'quantity_accepted' => '6.000',
                'batch_id' => $late->getKey(),
                'purchase_item_id' => $laterCostItem->getKey(),
            ],
        ]);
        app(InventoryPostingService::class)->postGoodsReceipt($receipt);

        $sale = $this->sale('7.000');
        app(InventoryPostingService::class)->postSale($sale);

        $saleItem = SaleItem::query()->firstOrFail();
        self::assertSame('2.60', $saleItem->unit_cost_at_posting);
        self::assertSame('18.20', $saleItem->cost_total_at_posting);
        self::assertSame([
            ['product_batch_id' => $early->getKey(), 'base_quantity' => '4.000'],
            ['product_batch_id' => $late->getKey(), 'base_quantity' => '3.000'],
        ], SaleItemBatchAllocation::query()
            ->orderBy('product_batch_id')
            ->get(['product_batch_id', 'base_quantity'])
            ->map(fn (SaleItemBatchAllocation $allocation): array => [
                'product_batch_id' => $allocation->product_batch_id,
                'base_quantity' => $allocation->base_quantity,
            ])->all());
        self::assertSame('3.000', InventoryBalance::query()->firstOrFail()->quantity_on_hand);
        self::assertSame('3.000', InventoryBatchBalance::query()->where('product_batch_id', $late->getKey())->value('quantity_on_hand'));
        self::assertSame(
            0,
            app(WeightedAverageCostService::class)->compare((string) InventoryBatchBalance::query()->sum('quantity_on_hand'), '3.000', 3),
        );
        self::assertSame(2, InventoryMovement::query()->where('sale_item_id', $saleItem->getKey())->count());
        self::assertSame('2.00', InventoryMovement::query()->where('movement_type', 'receipt')->where('product_batch_id', $early->getKey())->value('unit_cost'));
        self::assertSame('2.60', InventoryMovement::query()->where('movement_type', 'sale')->value('unit_cost'));
        self::assertSame('posted', $sale->fresh()->status);

        try {
            app(InventoryPostingService::class)->postSale($sale);
            self::fail('A repeated sale posting should fail.');
        } catch (InventoryPostingException) {
            self::assertSame(2, InventoryMovement::query()->where('sale_item_id', $saleItem->getKey())->count());
        }
    }

    public function test_sale_rejects_insufficient_eligible_inventory_without_changes(): void
    {
        $batch = $this->batch('LOW-STOCK', today()->addDays(20)->toDateString());
        $this->setInventory($batch, '2.000');
        $sale = $this->sale('3.000');

        try {
            app(InventoryPostingService::class)->postSale($sale);
            self::fail('Insufficient eligible inventory should fail.');
        } catch (InventoryPostingException) {
            self::assertSame('2.000', InventoryBalance::query()->firstOrFail()->quantity_on_hand);
            self::assertSame(0, InventoryMovement::query()->count());
            self::assertSame('draft', $sale->fresh()->status);
        }
    }

    public function test_receipt_posting_rolls_back_all_rows_if_a_later_movement_fails(): void
    {
        $first = $this->batch('ROLLBACK-1', today()->addDays(20)->toDateString());
        $second = $this->batch('ROLLBACK-2', today()->addDays(30)->toDateString());
        $receipt = $this->receipt([
            [
                'quantity_received' => '2.000',
                'quantity_accepted' => '2.000',
                'batch_id' => $first->getKey(),
            ],
            [
                'quantity_received' => '3.000',
                'quantity_accepted' => '3.000',
                'batch_id' => $second->getKey(),
            ],
        ]);
        $movementCount = 0;
        InventoryMovement::creating(function () use (&$movementCount): void {
            if (++$movementCount === 2) {
                throw new RuntimeException('Simulated persistence failure.');
            }
        });

        try {
            app(InventoryPostingService::class)->postGoodsReceipt($receipt);
            self::fail('The simulated persistence failure should propagate.');
        } catch (RuntimeException $exception) {
            self::assertSame('Simulated persistence failure.', $exception->getMessage());
        }

        self::assertSame('0.000', InventoryBalance::query()->value('quantity_on_hand') ?? '0.000');
        self::assertSame(0, InventoryBatchBalance::query()->count());
        self::assertSame(0, InventoryMovement::query()->count());
        self::assertSame('inspected', $receipt->fresh()->status);
    }

    public function test_non_expiry_products_require_an_explicit_batch_policy_without_assigning_expiry_dates(): void
    {
        $this->product->forceFill(['expiry_tracked' => false])->save();
        $batch = $this->batch('NO-EXPIRY', today()->addDays(10)->toDateString());
        $batch->forceFill(['expiry_date' => null])->save();
        $this->setInventory($batch, '2.000');

        try {
            DB::transaction(fn () => app(BatchAllocationService::class)->allocate(
                $this->product,
                $this->warehouse->id,
                '1.000',
            ));
            self::fail('An unapproved non-expiry allocation policy should fail.');
        } catch (InventoryPostingException) {
            self::assertNull($batch->fresh()->expiry_date);
        }

        $allocations = DB::transaction(fn () => app(BatchAllocationService::class)->allocate(
            $this->product,
            $this->warehouse->id,
            '1.000',
            'fifo',
        ));
        self::assertSame('1.000', $allocations->first()['quantity']);
        self::assertNull($batch->fresh()->expiry_date);
    }

    public function test_sale_rejects_invalid_units_and_inconsistent_base_quantities_before_allocation(): void
    {
        $service = app(InventoryPostingService::class);
        $wrongFactor = $this->sale('1.000', '2.000000', null, '2.000');

        try {
            $service->postSale($wrongFactor);
            self::fail('A base unit must use a conversion factor of one.');
        } catch (InventoryPostingException $exception) {
            self::assertStringContainsString('conversion factor', $exception->getMessage());
        }

        $wrongBaseQuantity = $this->sale('1.000', '1.000000', null, '2.000');
        try {
            $service->postSale($wrongBaseQuantity);
            self::fail('The supplied base quantity must match the sale quantity and conversion factor.');
        } catch (InventoryPostingException $exception) {
            self::assertStringContainsString('base quantity', $exception->getMessage());
        }

        self::assertSame(0, InventoryMovement::query()->where('movement_type', 'sale')->count());
        self::assertSame('draft', $wrongFactor->fresh()->status);
        self::assertSame('draft', $wrongBaseQuantity->fresh()->status);
    }

    public function test_purchase_receipt_validates_source_conversion_and_posts_in_base_units(): void
    {
        $case = Unit::query()->create(['code' => 'CASE', 'name' => 'Case', 'decimal_places' => 3]);
        ProductUnitConversion::query()->create([
            'product_id' => $this->product->getKey(),
            'unit_id' => $case->getKey(),
            'conversion_factor' => '6.000000',
            'purchase_enabled' => true,
            'sale_enabled' => true,
        ]);
        $purchaseItem = $this->purchaseItem('2', $case->getKey(), '10.000', '6.000000', '60.000', '120.00');
        $batch = $this->batch('CASE-LOT', today()->addDays(20)->toDateString());
        $service = app(InventoryPostingService::class);

        $invalidReceipt = $this->receipt([[
            'purchase_item_id' => $purchaseItem->getKey(),
            'unit_id' => $case->getKey(),
            'quantity_received' => '1.000',
            'quantity_accepted' => '1.000',
            'conversion_factor' => '5.000000',
            'batch_id' => $batch->getKey(),
        ]]);
        try {
            $service->postGoodsReceipt($invalidReceipt);
            self::fail('A receipt conversion factor must match its purchase item.');
        } catch (InventoryPostingException $exception) {
            self::assertStringContainsString('does not match', $exception->getMessage());
        }
        self::assertSame(0, InventoryMovement::query()->count());

        $receipt = $this->receipt([[
            'purchase_item_id' => $purchaseItem->getKey(),
            'unit_id' => $case->getKey(),
            'quantity_received' => '2.000',
            'quantity_accepted' => '1.500',
            'quantity_damaged' => '0.500',
            'conversion_factor' => '6.000000',
            'batch_id' => $batch->getKey(),
        ]]);
        $service->postGoodsReceipt($receipt);

        self::assertSame('12.000', InventoryBalance::query()->firstOrFail()->quantity_on_hand);
        self::assertSame('12.000', InventoryBatchBalance::query()->firstOrFail()->quantity_on_hand);
        self::assertSame('3.000', InventoryQuarantineBalance::query()->firstOrFail()->quantity_quarantined);
        self::assertSame('2.00', InventoryBalance::query()->firstOrFail()->average_unit_cost);

        $sale = $this->sale('1.000', '6.000000', $case->getKey(), '6.000');
        $service->postSale($sale);
        $allocation = SaleItemBatchAllocation::query()->firstOrFail();
        self::assertSame('1.000', $allocation->quantity);
        self::assertSame('6.000', $allocation->base_quantity);
        self::assertSame('6.000', InventoryBalance::query()->firstOrFail()->quantity_on_hand);
    }

    public function test_shipment_receipt_checks_import_and_shipped_base_quantities(): void
    {
        $case = Unit::query()->create(['code' => 'CASE', 'name' => 'Case', 'decimal_places' => 3]);
        ProductUnitConversion::query()->create([
            'product_id' => $this->product->getKey(),
            'unit_id' => $case->getKey(),
            'conversion_factor' => '6.000000',
            'purchase_enabled' => true,
            'sale_enabled' => true,
        ]);
        $supplier = Supplier::query()->create(['supplier_code' => 'SUP-IMPORT', 'name' => 'Import Supplier']);
        $order = ImportOrder::query()->create([
            'order_number' => 'IMP-001',
            'supplier_id' => $supplier->getKey(),
            'created_by' => $this->user->getKey(),
            'ordered_at' => now(),
            'currency_code' => 'AFN',
            'exchange_rate_to_base' => '1.00000000',
            'status' => 'confirmed',
        ]);
        $importItem = ImportOrderItem::query()->create([
            'import_order_id' => $order->getKey(),
            'product_id' => $this->product->getKey(),
            'unit_id' => $case->getKey(),
            'line_number' => 1,
            'ordered_quantity' => '10.000',
            'conversion_factor' => '6.000000',
            'ordered_base_quantity' => '60.000',
            'unit_price' => '12.00',
            'line_total' => '120.00',
        ]);
        $shipment = Shipment::query()->create([
            'shipment_number' => 'SHP-001',
            'import_order_id' => $order->getKey(),
            'origin' => 'Port',
            'destination' => 'Warehouse',
            'status' => 'arrived',
        ]);
        $shipmentItem = ShipmentItem::query()->create([
            'shipment_id' => $shipment->getKey(),
            'import_order_item_id' => $importItem->getKey(),
            'line_number' => 1,
            'shipped_quantity' => '2.000',
            'shipped_base_quantity' => '13.000',
        ]);
        $batch = $this->batch('SHIP-LOT', today()->addDays(20)->toDateString());
        $attributes = ['purchase_id' => null, 'shipment_id' => $shipment->getKey()];
        $line = [
            'purchase_item_id' => null,
            'shipment_item_id' => $shipmentItem->getKey(),
            'unit_id' => $case->getKey(),
            'quantity_received' => '1.000',
            'quantity_accepted' => '1.000',
            'conversion_factor' => '6.000000',
            'batch_id' => $batch->getKey(),
        ];
        $receipt = $this->receipt([$line], $attributes);

        try {
            app(InventoryPostingService::class)->postGoodsReceipt($receipt);
            self::fail('A shipment base quantity inconsistent with its unit conversion must be rejected.');
        } catch (InventoryPostingException $exception) {
            self::assertStringContainsString('base quantity', $exception->getMessage());
        }
        self::assertSame(0, InventoryMovement::query()->count());
        self::assertSame('inspected', $receipt->fresh()->status);

        $shipmentItem->forceFill(['shipped_base_quantity' => '12.000'])->save();
        $validReceipt = $this->receipt([$line], $attributes);
        app(InventoryPostingService::class)->postGoodsReceipt($validReceipt);
        self::assertSame('6.000', InventoryBalance::query()->firstOrFail()->quantity_on_hand);
        self::assertSame('2.00', InventoryBalance::query()->firstOrFail()->average_unit_cost);
    }

    public function test_damaged_receipt_quantity_is_not_available_for_sale(): void
    {
        $batch = $this->batch('DAMAGED-LOT', today()->addDays(20)->toDateString());
        $receipt = $this->receipt([[
            'quantity_received' => '4.000',
            'quantity_accepted' => '3.000',
            'quantity_damaged' => '1.000',
            'batch_id' => $batch->getKey(),
        ]]);
        app(InventoryPostingService::class)->postGoodsReceipt($receipt);
        $sale = $this->sale('3.001');

        try {
            app(InventoryPostingService::class)->postSale($sale);
            self::fail('Damaged quarantined quantity must not be allocated to a sale.');
        } catch (InventoryPostingException $exception) {
            self::assertStringContainsString('Insufficient eligible batch inventory', $exception->getMessage());
        }

        self::assertSame('4.000', InventoryBalance::query()->firstOrFail()->quantity_on_hand);
        self::assertSame('1.000', InventoryQuarantineBalance::query()->firstOrFail()->quantity_quarantined);
        self::assertSame('draft', $sale->fresh()->status);
    }

    public function test_rejected_only_receipt_does_not_increase_inventory_or_available_stock(): void
    {
        $receipt = $this->receipt([[
            'quantity_received' => '3.000',
            'quantity_accepted' => '0.000',
            'quantity_damaged' => '0.000',
            'quantity_rejected' => '3.000',
            'batch_id' => null,
        ]]);
        app(InventoryPostingService::class)->postGoodsReceipt($receipt);

        self::assertSame(0, InventoryBalance::query()->count());
        self::assertSame(0, InventoryBatchBalance::query()->count());
        self::assertSame(0, InventoryMovement::query()->count());
        self::assertSame('posted', $receipt->fresh()->status);
    }

    public function test_sale_posting_rolls_back_after_a_mid_operation_failure(): void
    {
        $firstBatch = $this->batch('SALE-ROLLBACK-1', today()->addDays(5)->toDateString());
        $secondBatch = $this->batch('SALE-ROLLBACK-2', today()->addDays(10)->toDateString());
        $receipt = $this->receipt([
            ['quantity_received' => '2.000', 'quantity_accepted' => '2.000', 'batch_id' => $firstBatch->getKey()],
            ['quantity_received' => '2.000', 'quantity_accepted' => '2.000', 'batch_id' => $secondBatch->getKey()],
        ]);
        app(InventoryPostingService::class)->postGoodsReceipt($receipt);
        $sale = $this->sale('3.000');
        $saleMovements = 0;
        InventoryMovement::creating(function (InventoryMovement $movement) use (&$saleMovements): void {
            if ($movement->movement_type === 'sale' && ++$saleMovements === 2) {
                throw new RuntimeException('Simulated sale persistence failure.');
            }
        });

        try {
            app(InventoryPostingService::class)->postSale($sale);
            self::fail('The simulated sale movement failure should propagate.');
        } catch (RuntimeException $exception) {
            self::assertSame('Simulated sale persistence failure.', $exception->getMessage());
        }

        self::assertSame('4.000', InventoryBalance::query()->firstOrFail()->quantity_on_hand);
        self::assertSame('8.00', InventoryBalance::query()->firstOrFail()->inventory_value);
        self::assertSame('2.000', InventoryBatchBalance::query()->where('product_batch_id', $firstBatch->getKey())->value('quantity_on_hand'));
        self::assertSame('2.000', InventoryBatchBalance::query()->where('product_batch_id', $secondBatch->getKey())->value('quantity_on_hand'));
        self::assertSame(0, InventoryMovement::query()->where('movement_type', 'sale')->count());
        self::assertSame(0, SaleItemBatchAllocation::query()->count());
        self::assertSame('draft', $sale->fresh()->status);
    }

    public function test_later_receipt_does_not_change_historical_sale_cost_snapshot(): void
    {
        $firstBatch = $this->batch('HISTORY-1', today()->addDays(5)->toDateString());
        $firstReceipt = $this->receipt([[
            'quantity_received' => '4.000',
            'quantity_accepted' => '4.000',
            'batch_id' => $firstBatch->getKey(),
        ]]);
        $service = app(InventoryPostingService::class);
        $service->postGoodsReceipt($firstReceipt);
        $sale = $this->sale('1.000');
        $service->postSale($sale);
        $saleItem = SaleItem::query()->firstOrFail();
        self::assertSame('2.00', $saleItem->unit_cost_at_posting);
        self::assertSame('2.00', $saleItem->cost_total_at_posting);

        $laterPurchaseItem = $this->purchaseItem('3', $this->purchaseItem->unit_id, '100.000', '1.000000', '100.000', '400.00', '4.00');
        $laterBatch = $this->batch('HISTORY-2', today()->addDays(15)->toDateString());
        $laterReceipt = $this->receipt([[
            'purchase_item_id' => $laterPurchaseItem->getKey(),
            'quantity_received' => '2.000',
            'quantity_accepted' => '2.000',
            'batch_id' => $laterBatch->getKey(),
        ]]);
        $service->postGoodsReceipt($laterReceipt);

        self::assertSame('2.00', $saleItem->fresh()->unit_cost_at_posting);
        self::assertSame('2.00', $saleItem->fresh()->cost_total_at_posting);
        self::assertSame('2.80', InventoryBalance::query()->firstOrFail()->average_unit_cost);
    }

    public function test_base_quantity_rounding_uses_decimal_half_up_boundaries(): void
    {
        $costs = app(WeightedAverageCostService::class);
        self::assertSame('1.235', $costs->roundHalfUp('1.2345', 3));
        self::assertSame('1.234', $costs->roundHalfUp('1.2344', 3));
        self::assertSame('0.003', $costs->roundHalfUp($costs->multiply('0.001', '2.500000', 12), 3));
        self::assertSame('0.002', $costs->roundHalfUp($costs->multiply('0.001', '2.499999', 12), 3));
    }

    private function batch(string $number, string $expiryDate, string $status = 'active'): ProductBatch
    {
        return ProductBatch::query()->create([
            'product_id' => $this->product->getKey(),
            'batch_number' => $number,
            'expiry_date' => $expiryDate,
            'status' => $status,
        ]);
    }

    private function receipt(array $lines, array $attributes = []): GoodsReceipt
    {
        $receipt = GoodsReceipt::query()->create(array_merge([
            'receipt_number' => 'GR-'.str_pad((string) (GoodsReceipt::query()->count() + 1), 4, '0', STR_PAD_LEFT),
            'warehouse_id' => $this->warehouse->getKey(),
            'purchase_id' => $this->purchaseItem->purchase_id,
            'received_at' => now(),
            'received_by' => $this->user->getKey(),
            'status' => 'inspected',
        ], $attributes));

        foreach ($lines as $index => $line) {
            GoodsReceiptItem::query()->create(array_merge([
                'goods_receipt_id' => $receipt->getKey(),
                'purchase_item_id' => $this->purchaseItem->getKey(),
                'product_id' => $this->product->getKey(),
                'unit_id' => $this->purchaseItem->unit_id,
                'line_number' => $index + 1,
                'quantity_received' => '1.000',
                'quantity_accepted' => '1.000',
                'quantity_damaged' => '0.000',
                'quantity_rejected' => '0.000',
                'conversion_factor' => '1.000000',
            ], $line));
        }

        return $receipt;
    }

    private function sale(string $quantity, string $conversionFactor = '1.000000', ?int $unitId = null, ?string $baseQuantity = null): Sale
    {
        $sale = Sale::query()->create([
            'sale_number' => 'SALE-'.str_pad((string) (Sale::query()->count() + 1), 4, '0', STR_PAD_LEFT),
            'warehouse_id' => $this->warehouse->getKey(),
            'created_by' => $this->user->getKey(),
            'document_date' => today(),
            'currency_code' => 'AFN',
            'exchange_rate_to_base' => '1.00000000',
            'subtotal' => '100.00',
            'discount_total' => '0.00',
            'total_amount' => '100.00',
            'total_amount_base' => '100.00',
            'status' => 'draft',
        ]);
        SaleItem::query()->create([
            'sale_id' => $sale->getKey(),
            'product_id' => $this->product->getKey(),
            'unit_id' => $unitId ?? $this->purchaseItem->unit_id,
            'line_number' => 1,
            'quantity' => $quantity,
            'conversion_factor' => $conversionFactor,
            'base_quantity' => $baseQuantity ?? $quantity,
            'unit_price' => '10.00',
            'unit_price_base' => '10.00',
            'discount_amount' => '0.00',
            'line_total' => '100.00',
            'line_total_base' => '100.00',
        ]);

        return $sale;
    }

    private function purchaseItem(
        string $lineNumber,
        int $unitId,
        string $quantity,
        string $conversionFactor,
        string $baseQuantity,
        string $lineTotalBase,
        string $unitCostBase = '2.00',
    ): PurchaseItem {
        return PurchaseItem::query()->create([
            'purchase_id' => $this->purchaseItem->purchase_id,
            'product_id' => $this->product->getKey(),
            'unit_id' => $unitId,
            'line_number' => (int) $lineNumber,
            'quantity' => $quantity,
            'conversion_factor' => $conversionFactor,
            'base_quantity' => $baseQuantity,
            'unit_cost' => $unitCostBase,
            'unit_cost_base' => $unitCostBase,
            'discount_amount' => '0.00',
            'line_total' => $lineTotalBase,
            'line_total_base' => $lineTotalBase,
        ]);
    }

    private function setInventory(ProductBatch $batch, string $quantity): void
    {
        InventoryBatchBalance::query()->create([
            'product_batch_id' => $batch->getKey(),
            'warehouse_id' => $this->warehouse->getKey(),
            'quantity_on_hand' => $quantity,
        ]);

        $aggregate = InventoryBalance::query()->firstOrCreate(
            ['product_id' => $this->product->getKey(), 'warehouse_id' => $this->warehouse->getKey()],
            ['quantity_on_hand' => '0.000', 'average_unit_cost' => '1.00', 'inventory_value' => '0.00'],
        );
        $newQuantity = app(WeightedAverageCostService::class)->add((string) $aggregate->quantity_on_hand, $quantity, 3);
        $newValue = app(WeightedAverageCostService::class)->add((string) $aggregate->inventory_value, $quantity, 2);
        $aggregate->forceFill([
            'quantity_on_hand' => $newQuantity,
            'average_unit_cost' => '1.00',
            'inventory_value' => $newValue,
        ])->save();
    }
}
