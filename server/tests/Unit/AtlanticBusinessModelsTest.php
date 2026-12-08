<?php

namespace Tests\Unit;

use App\Models\AuditLog;
use App\Models\Currency;
use App\Models\CustomerPaymentAllocation;
use App\Models\CustomsRecord;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\ExpensePayment;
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
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleItemBatchAllocation;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use App\Models\Shipment;
use App\Models\ShipmentExpense;
use App\Models\ShipmentItem;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\Supplier;
use App\Models\SupplierPaymentAllocation;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AtlanticBusinessModelsTest extends TestCase
{
    #[DataProvider('businessModelTables')]
    public function test_business_models_use_their_migration_table_and_id_primary_key(string $model, string $table): void
    {
        $instance = new $model;

        self::assertSame($table, $instance->getTable());
        self::assertSame('id', $instance->getKeyName());
        self::assertTrue($instance->getIncrementing());
    }

    public static function businessModelTables(): array
    {
        return [
            'import order' => [ImportOrder::class, 'import_orders'],
            'import order item' => [ImportOrderItem::class, 'import_order_items'],
            'purchase' => [Purchase::class, 'purchases'],
            'purchase item' => [PurchaseItem::class, 'purchase_items'],
            'shipment' => [Shipment::class, 'shipments'],
            'shipment item' => [ShipmentItem::class, 'shipment_items'],
            'shipment expense' => [ShipmentExpense::class, 'shipment_expenses'],
            'customs record' => [CustomsRecord::class, 'customs_records'],
            'goods receipt' => [GoodsReceipt::class, 'goods_receipts'],
            'goods receipt item' => [GoodsReceiptItem::class, 'goods_receipt_items'],
            'landed cost allocation' => [LandedCostAllocation::class, 'landed_cost_allocations'],
            'product batch' => [ProductBatch::class, 'product_batches'],
            'inventory balance' => [InventoryBalance::class, 'inventory_balances'],
            'inventory batch balance' => [InventoryBatchBalance::class, 'inventory_batch_balances'],
            'inventory quarantine balance' => [InventoryQuarantineBalance::class, 'inventory_quarantine_balances'],
            'stock adjustment' => [StockAdjustment::class, 'stock_adjustments'],
            'stock adjustment item' => [StockAdjustmentItem::class, 'stock_adjustment_items'],
            'inventory quarantine movement' => [InventoryQuarantineMovement::class, 'inventory_quarantine_movements'],
            'inventory movement' => [InventoryMovement::class, 'inventory_movements'],
            'inventory batch movement' => [InventoryBatchMovement::class, 'inventory_batch_movements'],
            'sale' => [Sale::class, 'sales'],
            'sale item' => [SaleItem::class, 'sale_items'],
            'sales return' => [SalesReturn::class, 'sales_returns'],
            'sales return item' => [SalesReturnItem::class, 'sales_return_items'],
            'purchase return' => [PurchaseReturn::class, 'purchase_returns'],
            'purchase return item' => [PurchaseReturnItem::class, 'purchase_return_items'],
            'sale item batch allocation' => [SaleItemBatchAllocation::class, 'sale_item_batch_allocations'],
            'payment' => [Payment::class, 'payments'],
            'customer payment allocation' => [CustomerPaymentAllocation::class, 'customer_payment_allocations'],
            'supplier payment allocation' => [SupplierPaymentAllocation::class, 'supplier_payment_allocations'],
            'expense category' => [ExpenseCategory::class, 'expense_categories'],
            'expense' => [Expense::class, 'expenses'],
            'expense payment' => [ExpensePayment::class, 'expense_payments'],
            'audit log' => [AuditLog::class, 'audit_logs'],
        ];
    }

    public function test_procurement_relationships_use_declared_foreign_keys(): void
    {
        $this->assertRelationshipMap([
            ImportOrder::class => [
                'supplier' => BelongsTo::class,
                'creator' => BelongsTo::class,
                'currency' => BelongsTo::class,
                'items' => HasMany::class,
                'purchases' => HasMany::class,
                'shipments' => HasMany::class,
            ],
            ImportOrderItem::class => [
                'importOrder' => BelongsTo::class,
                'product' => BelongsTo::class,
                'unit' => BelongsTo::class,
                'purchaseItems' => HasMany::class,
                'shipmentItems' => HasMany::class,
                'productBatches' => HasMany::class,
            ],
            Purchase::class => [
                'supplier' => BelongsTo::class,
                'importOrder' => BelongsTo::class,
                'warehouse' => BelongsTo::class,
                'creator' => BelongsTo::class,
                'currency' => BelongsTo::class,
                'items' => HasMany::class,
                'goodsReceipts' => HasMany::class,
                'returns' => HasMany::class,
                'supplierPaymentAllocations' => HasMany::class,
            ],
            PurchaseItem::class => [
                'purchase' => BelongsTo::class,
                'product' => BelongsTo::class,
                'unit' => BelongsTo::class,
                'importOrderItem' => BelongsTo::class,
                'goodsReceiptItems' => HasMany::class,
                'returnItems' => HasMany::class,
            ],
            Shipment::class => [
                'importOrder' => BelongsTo::class,
                'items' => HasMany::class,
                'expenses' => HasMany::class,
                'customsRecords' => HasMany::class,
                'goodsReceipts' => HasMany::class,
            ],
            ShipmentItem::class => [
                'shipment' => BelongsTo::class,
                'importOrderItem' => BelongsTo::class,
                'goodsReceiptItems' => HasMany::class,
            ],
            ShipmentExpense::class => [
                'shipment' => BelongsTo::class,
                'providerSupplier' => BelongsTo::class,
                'currency' => BelongsTo::class,
                'recorder' => BelongsTo::class,
                'landedCostAllocations' => HasMany::class,
            ],
            CustomsRecord::class => [
                'shipment' => BelongsTo::class,
                'currency' => BelongsTo::class,
            ],
        ]);
    }

    public function test_receiving_and_inventory_relationships_use_declared_foreign_keys(): void
    {
        $this->assertRelationshipMap([
            GoodsReceipt::class => [
                'warehouse' => BelongsTo::class,
                'shipment' => BelongsTo::class,
                'purchase' => BelongsTo::class,
                'receiver' => BelongsTo::class,
                'items' => HasMany::class,
            ],
            GoodsReceiptItem::class => [
                'goodsReceipt' => BelongsTo::class,
                'shipmentItem' => BelongsTo::class,
                'purchaseItem' => BelongsTo::class,
                'product' => BelongsTo::class,
                'unit' => BelongsTo::class,
                'batch' => BelongsTo::class,
                'landedCostAllocations' => HasMany::class,
                'quarantineMovements' => HasMany::class,
                'inventoryMovement' => HasOne::class,
            ],
            LandedCostAllocation::class => [
                'shipmentExpense' => BelongsTo::class,
                'goodsReceiptItem' => BelongsTo::class,
                'allocator' => BelongsTo::class,
            ],
            ProductBatch::class => [
                'product' => BelongsTo::class,
                'supplier' => BelongsTo::class,
                'importOrderItem' => BelongsTo::class,
                'goodsReceiptItems' => HasMany::class,
                'inventoryBalances' => HasMany::class,
                'quarantineBalances' => HasMany::class,
                'stockAdjustmentItems' => HasMany::class,
                'quarantineMovements' => HasMany::class,
                'inventoryMovements' => HasMany::class,
                'inventoryBatchMovements' => HasMany::class,
                'salesReturnItems' => HasMany::class,
                'purchaseReturnItems' => HasMany::class,
                'saleItemBatchAllocations' => HasMany::class,
            ],
            InventoryBalance::class => ['product' => BelongsTo::class, 'warehouse' => BelongsTo::class],
            InventoryBatchBalance::class => ['productBatch' => BelongsTo::class, 'warehouse' => BelongsTo::class],
            InventoryQuarantineBalance::class => ['productBatch' => BelongsTo::class, 'warehouse' => BelongsTo::class],
            StockAdjustment::class => [
                'warehouse' => BelongsTo::class,
                'creator' => BelongsTo::class,
                'approver' => BelongsTo::class,
                'items' => HasMany::class,
            ],
            StockAdjustmentItem::class => [
                'stockAdjustment' => BelongsTo::class,
                'product' => BelongsTo::class,
                'productBatch' => BelongsTo::class,
                'quarantineMovements' => HasMany::class,
                'inventoryMovement' => HasOne::class,
            ],
            InventoryQuarantineMovement::class => [
                'productBatch' => BelongsTo::class,
                'warehouse' => BelongsTo::class,
                'goodsReceiptItem' => BelongsTo::class,
                'stockAdjustmentItem' => BelongsTo::class,
                'creator' => BelongsTo::class,
                'inventoryMovement' => HasOne::class,
            ],
            InventoryMovement::class => [
                'product' => BelongsTo::class,
                'productBatch' => BelongsTo::class,
                'warehouse' => BelongsTo::class,
                'goodsReceiptItem' => BelongsTo::class,
                'stockAdjustmentItem' => BelongsTo::class,
                'quarantineMovement' => BelongsTo::class,
                'saleItem' => BelongsTo::class,
                'salesReturnItem' => BelongsTo::class,
                'purchaseReturnItem' => BelongsTo::class,
                'creator' => BelongsTo::class,
                'batchMovement' => HasOne::class,
            ],
            InventoryBatchMovement::class => [
                'inventoryMovement' => BelongsTo::class,
                'productBatch' => BelongsTo::class,
                'warehouse' => BelongsTo::class,
                'saleItemBatchAllocation' => HasOne::class,
            ],
        ]);
    }

    public function test_sales_returns_finance_and_audit_relationships_use_declared_foreign_keys(): void
    {
        $this->assertRelationshipMap([
            Sale::class => [
                'customer' => BelongsTo::class,
                'warehouse' => BelongsTo::class,
                'creator' => BelongsTo::class,
                'currency' => BelongsTo::class,
                'items' => HasMany::class,
                'returns' => HasMany::class,
                'paymentAllocations' => HasMany::class,
            ],
            SaleItem::class => [
                'sale' => BelongsTo::class,
                'product' => BelongsTo::class,
                'unit' => BelongsTo::class,
                'batchAllocations' => HasMany::class,
                'returnItems' => HasMany::class,
                'inventoryMovements' => HasMany::class,
            ],
            SalesReturn::class => [
                'sale' => BelongsTo::class,
                'creator' => BelongsTo::class,
                'items' => HasMany::class,
                'paymentAllocations' => HasMany::class,
            ],
            SalesReturnItem::class => [
                'salesReturn' => BelongsTo::class,
                'saleItem' => BelongsTo::class,
                'product' => BelongsTo::class,
                'unit' => BelongsTo::class,
                'productBatch' => BelongsTo::class,
                'inventoryMovement' => HasOne::class,
                'paymentAllocations' => HasMany::class,
            ],
            PurchaseReturn::class => [
                'purchase' => BelongsTo::class,
                'creator' => BelongsTo::class,
                'items' => HasMany::class,
                'paymentAllocations' => HasMany::class,
            ],
            PurchaseReturnItem::class => [
                'purchaseReturn' => BelongsTo::class,
                'purchaseItem' => BelongsTo::class,
                'product' => BelongsTo::class,
                'unit' => BelongsTo::class,
                'productBatch' => BelongsTo::class,
                'inventoryMovement' => HasOne::class,
                'paymentAllocations' => HasMany::class,
            ],
            SaleItemBatchAllocation::class => [
                'saleItem' => BelongsTo::class,
                'productBatch' => BelongsTo::class,
                'inventoryBatchMovement' => BelongsTo::class,
            ],
            Payment::class => [
                'customer' => BelongsTo::class,
                'supplier' => BelongsTo::class,
                'currency' => BelongsTo::class,
                'reversalOf' => BelongsTo::class,
                'reversals' => HasMany::class,
                'recorder' => BelongsTo::class,
                'customerAllocations' => HasMany::class,
                'supplierAllocations' => HasMany::class,
            ],
            CustomerPaymentAllocation::class => [
                'payment' => BelongsTo::class,
                'sale' => BelongsTo::class,
                'salesReturn' => BelongsTo::class,
                'reversedAllocation' => BelongsTo::class,
                'reversals' => HasMany::class,
                'creator' => BelongsTo::class,
            ],
            SupplierPaymentAllocation::class => [
                'payment' => BelongsTo::class,
                'purchase' => BelongsTo::class,
                'purchaseReturn' => BelongsTo::class,
                'reversedAllocation' => BelongsTo::class,
                'reversals' => HasMany::class,
                'creator' => BelongsTo::class,
            ],
            ExpenseCategory::class => ['expenses' => HasMany::class],
            Expense::class => [
                'category' => BelongsTo::class,
                'creator' => BelongsTo::class,
                'currency' => BelongsTo::class,
                'payments' => HasMany::class,
            ],
            ExpensePayment::class => [
                'expense' => BelongsTo::class,
                'currency' => BelongsTo::class,
                'recorder' => BelongsTo::class,
            ],
            AuditLog::class => ['user' => BelongsTo::class, 'subject' => MorphTo::class],
        ]);
    }

    public function test_currency_code_and_custom_foreign_keys_are_configured_explicitly(): void
    {
        self::assertSame('code', (new Currency)->getKeyName());
        self::assertSame('string', (new Currency)->getKeyType());
        self::assertFalse((new Currency)->getIncrementing());

        $foreignKeys = [
            [ImportOrder::class, 'currency', 'currency_code', 'code'],
            [Purchase::class, 'currency', 'currency_code', 'code'],
            [ShipmentExpense::class, 'providerSupplier', 'provider_supplier_id', 'id'],
            [GoodsReceiptItem::class, 'batch', 'batch_id', 'id'],
            [StockAdjustment::class, 'creator', 'created_by', 'id'],
            [InventoryMovement::class, 'quarantineMovement', 'quarantine_movement_id', 'id'],
            [Payment::class, 'reversalOf', 'reversal_of_payment_id', 'id'],
            [CustomerPaymentAllocation::class, 'reversedAllocation', 'reverses_allocation_id', 'id'],
        ];

        foreach ($foreignKeys as [$model, $method, $foreignKey, $ownerKey]) {
            $relation = (new $model)->{$method}();

            self::assertInstanceOf(BelongsTo::class, $relation);
            self::assertSame($foreignKey, $relation->getForeignKeyName());
            self::assertSame($ownerKey, $relation->getOwnerKeyName());
        }

        self::assertSame('currency_code', (new Currency)->importOrders()->getForeignKeyName());
        self::assertSame('code', (new Currency)->importOrders()->getLocalKeyName());
    }

    public function test_catalog_party_and_warehouse_models_expose_their_atlantic_relationships(): void
    {
        $this->assertRelationshipMap([
            Currency::class => [
                'importOrders' => HasMany::class,
                'purchases' => HasMany::class,
                'shipmentExpenses' => HasMany::class,
                'customsRecords' => HasMany::class,
                'sales' => HasMany::class,
                'payments' => HasMany::class,
                'expenses' => HasMany::class,
                'expensePayments' => HasMany::class,
            ],
            Product::class => [
                'category' => BelongsTo::class,
                'brand' => BelongsTo::class,
                'baseUnit' => BelongsTo::class,
                'conversions' => HasMany::class,
                'importOrderItems' => HasMany::class,
                'purchaseItems' => HasMany::class,
                'goodsReceiptItems' => HasMany::class,
                'batches' => HasMany::class,
                'inventoryBalances' => HasMany::class,
                'stockAdjustmentItems' => HasMany::class,
                'inventoryMovements' => HasMany::class,
                'saleItems' => HasMany::class,
                'salesReturnItems' => HasMany::class,
                'purchaseReturnItems' => HasMany::class,
            ],
            Supplier::class => [
                'importOrders' => HasMany::class,
                'shipments' => HasManyThrough::class,
                'purchases' => HasMany::class,
                'shipmentExpenses' => HasMany::class,
                'productBatches' => HasMany::class,
                'payments' => HasMany::class,
            ],
            Warehouse::class => [
                'purchases' => HasMany::class,
                'goodsReceipts' => HasMany::class,
                'sales' => HasMany::class,
                'inventoryBalances' => HasMany::class,
                'inventoryBatchBalances' => HasMany::class,
                'inventoryQuarantineBalances' => HasMany::class,
                'stockAdjustments' => HasMany::class,
                'inventoryMovements' => HasMany::class,
                'inventoryQuarantineMovements' => HasMany::class,
                'inventoryBatchMovements' => HasMany::class,
            ],
        ]);
    }

    public function test_decimal_date_boolean_and_json_casts_match_migration_types(): void
    {
        $expectedCasts = [
            ImportOrder::class => ['ordered_at' => 'datetime', 'exchange_rate_to_base' => 'decimal:8'],
            ImportOrderItem::class => ['line_number' => 'integer', 'ordered_quantity' => 'decimal:3', 'conversion_factor' => 'decimal:6', 'unit_price' => 'decimal:2'],
            Purchase::class => ['document_date' => 'date', 'posted_at' => 'datetime', 'exchange_rate_to_base' => 'decimal:8', 'total_amount_base' => 'decimal:2'],
            PurchaseItem::class => ['quantity' => 'decimal:3', 'conversion_factor' => 'decimal:6', 'unit_cost_base' => 'decimal:2'],
            Shipment::class => ['shipped_at' => 'datetime', 'estimated_arrival_at' => 'datetime', 'arrived_at' => 'datetime'],
            ShipmentItem::class => ['shipped_quantity' => 'decimal:3', 'shipped_base_quantity' => 'decimal:3'],
            ShipmentExpense::class => ['amount' => 'decimal:2', 'exchange_rate_to_base' => 'decimal:8', 'capitalizable' => 'boolean'],
            CustomsRecord::class => ['submitted_at' => 'datetime', 'cleared_at' => 'datetime', 'duty_amount_base' => 'decimal:2'],
            GoodsReceipt::class => ['received_at' => 'datetime', 'posted_at' => 'datetime'],
            GoodsReceiptItem::class => ['quantity_received' => 'decimal:3', 'conversion_factor' => 'decimal:6'],
            LandedCostAllocation::class => ['allocation_basis' => 'decimal:6', 'allocated_amount_base' => 'decimal:2', 'allocated_at' => 'datetime'],
            ProductBatch::class => ['manufacturing_date' => 'date', 'expiry_date' => 'date'],
            InventoryBalance::class => ['quantity_on_hand' => 'decimal:3', 'average_unit_cost' => 'decimal:2', 'inventory_value' => 'decimal:2'],
            InventoryBatchBalance::class => ['quantity_on_hand' => 'decimal:3'],
            InventoryQuarantineBalance::class => ['quantity_quarantined' => 'decimal:3'],
            StockAdjustment::class => ['posted_at' => 'datetime'],
            StockAdjustmentItem::class => ['quantity_delta' => 'decimal:3', 'unit_cost' => 'decimal:2'],
            InventoryQuarantineMovement::class => ['quantity' => 'decimal:3', 'moved_at' => 'datetime'],
            InventoryMovement::class => ['quantity_delta' => 'decimal:3', 'unit_cost' => 'decimal:2', 'moved_at' => 'datetime'],
            InventoryBatchMovement::class => ['quantity_delta' => 'decimal:3', 'quantity_after' => 'decimal:3', 'moved_at' => 'datetime'],
            Sale::class => ['document_date' => 'date', 'posted_at' => 'datetime', 'exchange_rate_to_base' => 'decimal:8'],
            SaleItem::class => ['quantity' => 'decimal:3', 'conversion_factor' => 'decimal:6', 'unit_cost_at_posting' => 'decimal:2'],
            SalesReturn::class => ['return_date' => 'date', 'posted_at' => 'datetime', 'total_amount_base' => 'decimal:2'],
            SalesReturnItem::class => ['quantity' => 'decimal:3', 'restockable' => 'boolean'],
            PurchaseReturn::class => ['return_date' => 'date', 'posted_at' => 'datetime'],
            PurchaseReturnItem::class => ['quantity' => 'decimal:3', 'unit_cost' => 'decimal:2'],
            SaleItemBatchAllocation::class => ['quantity' => 'decimal:3', 'base_quantity' => 'decimal:3'],
            Payment::class => ['amount' => 'decimal:2', 'exchange_rate_to_base' => 'decimal:8', 'paid_at' => 'datetime'],
            CustomerPaymentAllocation::class => ['amount_base' => 'decimal:2', 'allocated_at' => 'datetime'],
            SupplierPaymentAllocation::class => ['amount_base' => 'decimal:2', 'allocated_at' => 'datetime'],
            ExpenseCategory::class => ['is_active' => 'boolean'],
            Expense::class => ['expense_date' => 'date', 'amount' => 'decimal:2', 'posted_at' => 'datetime'],
            ExpensePayment::class => ['amount' => 'decimal:2', 'exchange_rate_to_base' => 'decimal:8', 'paid_at' => 'datetime'],
            AuditLog::class => ['old_values' => 'array', 'new_values' => 'array', 'metadata' => 'array', 'created_at' => 'datetime'],
        ];

        foreach ($expectedCasts as $model => $casts) {
            $modelCasts = (new $model)->getCasts();
            foreach ($casts as $attribute => $expectedCast) {
                self::assertSame($expectedCast, $modelCasts[$attribute] ?? null, "{$model}::{$attribute}");
            }
        }

        self::assertFalse((new AuditLog)->usesTimestamps());
        self::assertTrue((new SalesReturnItem(['restockable' => 1]))->restockable);
        self::assertFalse((new ShipmentExpense(['capitalizable' => 0]))->capitalizable);
        self::assertTrue((new ExpenseCategory(['is_active' => 1]))->is_active);
    }

    private function assertRelationshipMap(array $relationships): void
    {
        foreach ($relationships as $model => $methods) {
            foreach ($methods as $method => $expectedRelation) {
                self::assertInstanceOf($expectedRelation, (new $model)->{$method}(), "{$model}::{$method}()");
            }
        }
    }
}
