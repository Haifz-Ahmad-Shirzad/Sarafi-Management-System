<?php

namespace App\Services;

use App\Models\Currency;
use App\Models\Customer;
use App\Models\CustomerPaymentAllocation;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\ImportOrder;
use App\Models\ImportOrderItem;
use App\Models\LandedCostAllocation;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\Sale;
use App\Models\SalesReturn;
use App\Models\Shipment;
use App\Models\ShipmentExpense;
use App\Models\ShipmentItem;
use App\Models\Supplier;
use App\Models\SupplierPaymentAllocation;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Inventory\InventoryPostingService;
use App\Services\Inventory\WeightedAverageCostService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BusinessWorkflowService
{
    public function __construct(
        private readonly InventoryPostingService $inventoryPosting,
        private readonly WeightedAverageCostService $costs,
    ) {}

    public function createImportOrder(array $data, User $actor): ImportOrder
    {
        return DB::transaction(function () use ($data, $actor): ImportOrder {
            Supplier::query()->whereKey($data['supplier_id'])->where('is_active', true)->firstOrFail();
            $currency = Currency::query()->whereKey($data['currency_code'])->where('is_active', true)->firstOrFail();
            $rate = (string) $data['exchange_rate_to_base'];
            $this->positive($rate, 'exchange_rate_to_base');

            $order = ImportOrder::query()->create([
                'order_number' => $this->number('IMP'),
                'supplier_id' => $data['supplier_id'],
                'created_by' => $actor->id,
                'ordered_at' => $data['ordered_at'],
                'currency_code' => $currency->code,
                'exchange_rate_to_base' => $rate,
                'status' => 'confirmed',
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $index => $line) {
                $product = Product::query()->whereKey($line['product_id'])->where('is_active', true)->firstOrFail();
                $unitId = (int) $line['unit_id'];
                $factor = $this->conversionFactor($product, $unitId, 'purchase_enabled');
                $quantity = (string) $line['quantity'];
                $unitPrice = (string) $line['unit_price'];
                $this->positive($quantity, 'items.'.$index.'.quantity');
                $this->nonNegative($unitPrice, 'items.'.$index.'.unit_price');
                $baseQuantity = $this->costs->roundHalfUp($this->costs->multiply($quantity, $factor, 12), 3);
                $lineTotal = $this->costs->roundHalfUp($this->costs->multiply($quantity, $unitPrice, 8), 2);

                $order->items()->create([
                    'product_id' => $product->id,
                    'unit_id' => $unitId,
                    'line_number' => $index + 1,
                    'ordered_quantity' => $quantity,
                    'conversion_factor' => $factor,
                    'ordered_base_quantity' => $baseQuantity,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ]);
            }

            return $order->load('items.product');
        }, 3);
    }

    public function createShipment(array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($data): Shipment {
            $order = ImportOrder::query()->whereKey($data['import_order_id'])->lockForUpdate()->firstOrFail();
            if (! in_array($order->status, ['confirmed', 'partially_shipped'], true)) {
                throw ValidationException::withMessages(['import_order_id' => 'This import order cannot accept another shipment.']);
            }

            $shipment = Shipment::query()->create([
                'shipment_number' => $this->number('SHP'),
                'import_order_id' => $order->id,
                'carrier' => $data['carrier'] ?? null,
                'tracking_number' => $data['tracking_number'] ?? null,
                'container_number' => $data['container_number'] ?? null,
                'origin' => $data['origin'],
                'destination' => $data['destination'],
                'shipped_at' => $data['shipped_at'] ?? now(),
                'estimated_arrival_at' => $data['estimated_arrival_at'] ?? null,
                'status' => 'in_transit',
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $index => $line) {
                $orderItem = ImportOrderItem::query()->whereKey($line['import_order_item_id'])
                    ->where('import_order_id', $order->id)->lockForUpdate()->firstOrFail();
                $quantity = (string) $line['quantity'];
                $this->positive($quantity, 'items.'.$index.'.quantity');
                $alreadyShipped = ShipmentItem::query()
                    ->where('import_order_item_id', $orderItem->id)
                    ->sum('shipped_quantity');
                $remaining = $this->costs->subtract((string) $orderItem->ordered_quantity, (string) $alreadyShipped, 3);
                if ($this->costs->compare($quantity, $remaining, 3) > 0) {
                    throw ValidationException::withMessages(['items.'.$index.'.quantity' => 'Shipment quantity exceeds the unshipped order balance.']);
                }

                $shipment->items()->create([
                    'import_order_item_id' => $orderItem->id,
                    'line_number' => $index + 1,
                    'shipped_quantity' => $quantity,
                    'shipped_base_quantity' => $this->costs->roundHalfUp(
                        $this->costs->multiply($quantity, (string) $orderItem->conversion_factor, 12),
                        3,
                    ),
                ]);
            }

            $allItems = $order->items()->get();
            $fullyShipped = $allItems->every(function (ImportOrderItem $item): bool {
                $shipped = ShipmentItem::query()->where('import_order_item_id', $item->id)->sum('shipped_quantity');

                return $this->costs->compare((string) $shipped, (string) $item->ordered_quantity, 3) >= 0;
            });
            $order->forceFill(['status' => $fullyShipped ? 'shipped' : 'partially_shipped'])->save();

            return $shipment->load('items.importOrderItem.product');
        }, 3);
    }

    public function receiveShipment(array $data, User $actor): GoodsReceipt
    {
        return DB::transaction(function () use ($data, $actor): GoodsReceipt {
            $shipment = Shipment::query()->whereKey($data['shipment_id'])->lockForUpdate()->firstOrFail();
            if (! in_array($shipment->status, ['in_transit', 'arrived', 'customs_hold', 'cleared', 'receiving'], true)) {
                throw ValidationException::withMessages(['shipment_id' => 'This shipment is not available for receiving.']);
            }
            $warehouse = Warehouse::query()->whereKey($data['warehouse_id'])->where('is_active', true)->where('is_default', true)->firstOrFail();
            $receipt = GoodsReceipt::query()->create([
                'receipt_number' => $this->number('GRN'),
                'warehouse_id' => $warehouse->id,
                'shipment_id' => $shipment->id,
                'received_at' => $data['received_at'] ?? now(),
                'received_by' => $actor->id,
                'status' => 'inspected',
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $index => $line) {
                $shipmentItem = ShipmentItem::query()->whereKey($line['shipment_item_id'])
                    ->where('shipment_id', $shipment->id)->lockForUpdate()->firstOrFail();
                $importItem = $shipmentItem->importOrderItem()->with('product')->firstOrFail();
                $received = (string) $line['quantity_received'];
                $accepted = (string) $line['quantity_accepted'];
                $damaged = (string) ($line['quantity_damaged'] ?? '0');
                $rejected = (string) ($line['quantity_rejected'] ?? '0');
                $this->nonNegative($received, 'items.'.$index.'.quantity_received');
                $this->nonNegative($accepted, 'items.'.$index.'.quantity_accepted');
                $this->nonNegative($damaged, 'items.'.$index.'.quantity_damaged');
                $this->nonNegative($rejected, 'items.'.$index.'.quantity_rejected');
                $accounted = $this->costs->add($this->costs->add($accepted, $damaged, 3), $rejected, 3);
                if ($this->costs->compare($received, $accounted, 3) !== 0) {
                    throw ValidationException::withMessages(['items.'.$index.'.quantity_received' => 'Received quantity must equal accepted plus damaged plus rejected quantities.']);
                }
                $priorReceived = GoodsReceiptItem::query()->where('shipment_item_id', $shipmentItem->id)->sum('quantity_received');
                $remaining = $this->costs->subtract((string) $shipmentItem->shipped_quantity, (string) $priorReceived, 3);
                if ($this->costs->compare($received, $remaining, 3) > 0) {
                    throw ValidationException::withMessages(['items.'.$index.'.quantity_received' => 'Received quantity exceeds the shipment balance.']);
                }

                $physical = $this->costs->compare($accepted, '0', 3) > 0 || $this->costs->compare($damaged, '0', 3) > 0;
                $batch = null;
                if ($physical) {
                    if (empty($line['batch_number'])) {
                        throw ValidationException::withMessages(['items.'.$index.'.batch_number' => 'A batch number is required for received physical goods.']);
                    }
                    if ($importItem->product->expiry_tracked && empty($line['expiry_date'])) {
                        throw ValidationException::withMessages(['items.'.$index.'.expiry_date' => 'Expiry-tracked products require a batch expiry date.']);
                    }
                    $batch = ProductBatch::query()->firstOrCreate(
                        ['product_id' => $importItem->product_id, 'batch_number' => $line['batch_number']],
                        [
                            'manufacturing_date' => $line['manufacturing_date'] ?? null,
                            'expiry_date' => $line['expiry_date'] ?? null,
                            'supplier_id' => $shipment->importOrder->supplier_id,
                            'import_order_item_id' => $importItem->id,
                            'status' => 'active',
                            'notes' => $line['batch_notes'] ?? null,
                        ],
                    );
                    if ($batch->status !== 'active' || (int) $batch->product_id !== (int) $importItem->product_id) {
                        throw ValidationException::withMessages(['items.'.$index.'.batch_number' => 'The selected batch is not usable for this product.']);
                    }
                }

                $receipt->items()->create([
                    'shipment_item_id' => $shipmentItem->id,
                    'product_id' => $importItem->product_id,
                    'unit_id' => $importItem->unit_id,
                    'line_number' => $index + 1,
                    'quantity_received' => $received,
                    'quantity_accepted' => $accepted,
                    'quantity_damaged' => $damaged,
                    'quantity_rejected' => $rejected,
                    'conversion_factor' => $importItem->conversion_factor,
                    'batch_id' => $batch?->id,
                    'rejection_reason' => $line['rejection_reason'] ?? null,
                    'notes' => $line['notes'] ?? null,
                ]);
            }

            $shipment->forceFill(['status' => 'receiving'])->save();

            return $receipt->load('items.product', 'warehouse');
        }, 3);
    }

    public function createSale(array $data, User $actor): Sale
    {
        return DB::transaction(function () use ($data, $actor): Sale {
            if (isset($data['customer_id'])) {
                Customer::query()->whereKey($data['customer_id'])->where('is_active', true)->firstOrFail();
            }
            $warehouse = Warehouse::query()->whereKey($data['warehouse_id'])->where('is_active', true)->where('is_default', true)->firstOrFail();
            $currency = Currency::query()->whereKey($data['currency_code'])->where('is_active', true)->firstOrFail();
            $rate = (string) $data['exchange_rate_to_base'];
            $this->positive($rate, 'exchange_rate_to_base');
            $sale = Sale::query()->create([
                'sale_number' => $this->number('SAL'),
                'customer_id' => $data['customer_id'] ?? null,
                'warehouse_id' => $warehouse->id,
                'created_by' => $actor->id,
                'document_date' => $data['document_date'],
                'currency_code' => $currency->code,
                'exchange_rate_to_base' => $rate,
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
            ]);
            $subtotal = '0.00';
            $discountTotal = '0.00';

            foreach ($data['items'] as $index => $line) {
                $product = Product::query()->whereKey($line['product_id'])->where('is_active', true)->firstOrFail();
                $unitId = (int) $line['unit_id'];
                $factor = $this->conversionFactor($product, $unitId, 'sale_enabled');
                $quantity = (string) $line['quantity'];
                $price = (string) $line['unit_price'];
                $discount = (string) ($line['discount_amount'] ?? '0');
                $this->positive($quantity, 'items.'.$index.'.quantity');
                $this->nonNegative($price, 'items.'.$index.'.unit_price');
                $this->nonNegative($discount, 'items.'.$index.'.discount_amount');
                $gross = $this->costs->roundHalfUp($this->costs->multiply($quantity, $price, 8), 2);
                if ($this->costs->compare($discount, $gross, 2) > 0) {
                    throw ValidationException::withMessages(['items.'.$index.'.discount_amount' => 'Discount cannot exceed the line amount.']);
                }
                $lineTotal = $this->costs->subtract($gross, $discount, 2);
                $baseQuantity = $this->costs->roundHalfUp($this->costs->multiply($quantity, $factor, 12), 3);
                $lineTotalBase = $this->costs->roundHalfUp($this->costs->multiply($lineTotal, $rate, 12), 2);
                $sale->items()->create([
                    'product_id' => $product->id,
                    'unit_id' => $unitId,
                    'line_number' => $index + 1,
                    'quantity' => $quantity,
                    'conversion_factor' => $factor,
                    'base_quantity' => $baseQuantity,
                    'unit_price' => $price,
                    'unit_price_base' => $this->costs->roundHalfUp($this->costs->multiply($price, $rate, 12), 2),
                    'discount_amount' => $discount,
                    'line_total' => $lineTotal,
                    'line_total_base' => $lineTotalBase,
                ]);
                $subtotal = $this->costs->add($subtotal, $gross, 2);
                $discountTotal = $this->costs->add($discountTotal, $discount, 2);
            }

            $total = $this->costs->subtract($subtotal, $discountTotal, 2);
            $sale->forceFill([
                'subtotal' => $subtotal,
                'discount_total' => $discountTotal,
                'total_amount' => $total,
                'total_amount_base' => $this->costs->roundHalfUp($this->costs->multiply($total, $rate, 12), 2),
            ])->save();

            return $this->inventoryPosting->postSale($sale, $actor->id)->load('items.product', 'customer');
        }, 3);
    }

    public function receivePayment(array $data, User $actor, bool $forSupplier = false): Payment
    {
        return DB::transaction(function () use ($data, $actor, $forSupplier): Payment {
            $partyField = $forSupplier ? 'supplier_id' : 'customer_id';
            $party = $forSupplier
                ? Supplier::query()->whereKey($data[$partyField])->where('is_active', true)->firstOrFail()
                : Customer::query()->whereKey($data[$partyField])->where('is_active', true)->firstOrFail();
            $currency = Currency::query()->whereKey($data['currency_code'])->where('is_active', true)->firstOrFail();
            $amount = (string) $data['amount'];
            $rate = (string) $data['exchange_rate_to_base'];
            $this->positive($amount, 'amount');
            $this->positive($rate, 'exchange_rate_to_base');
            $amountBase = $this->costs->roundHalfUp($this->costs->multiply($amount, $rate, 12), 2);
            $kind = $forSupplier ? 'supplier_payment' : 'receipt';
            $payment = Payment::query()->create([
                'payment_number' => $this->number($forSupplier ? 'SP' : 'CR'),
                $partyField => $party->id,
                'direction' => $forSupplier ? 'out' : 'in',
                'payment_kind' => $kind,
                'payment_method' => $data['payment_method'],
                'amount' => $amount,
                'currency_code' => $currency->code,
                'exchange_rate_to_base' => $rate,
                'amount_base' => $amountBase,
                'paid_at' => $data['paid_at'] ?? now(),
                'external_reference' => $data['external_reference'] ?? null,
                'status' => 'posted',
                'recorded_by' => $actor->id,
                'notes' => $data['notes'] ?? null,
            ]);

            $remainingBase = $amountBase;
            foreach ($data['allocations'] ?? [] as $index => $allocation) {
                $invoiceId = (int) $allocation['invoice_id'];
                $allocationAmount = (string) $allocation['amount'];
                $this->positive($allocationAmount, 'allocations.'.$index.'.amount');
                if ($forSupplier) {
                    $invoice = Purchase::query()->whereKey($invoiceId)
                        ->where('supplier_id', $party->id)->where('status', 'posted')->lockForUpdate()->firstOrFail();
                    $allocatedBefore = SupplierPaymentAllocation::query()->where('purchase_id', $invoice->id)
                        ->whereHas('payment', fn ($query) => $query->where('status', 'posted'))->sum('amount_base');
                    $returns = PurchaseReturn::query()->where('purchase_id', $invoice->id)->where('status', 'posted')->sum('total_amount_base');
                    $outstanding = $this->costs->subtract($this->costs->subtract((string) $invoice->total_amount_base, (string) $returns, 2), (string) $allocatedBefore, 2);
                    $targetTable = 'purchase';
                } else {
                    $invoice = Sale::query()->whereKey($invoiceId)
                        ->where('customer_id', $party->id)->where('status', 'posted')->lockForUpdate()->firstOrFail();
                    $allocatedBefore = CustomerPaymentAllocation::query()->where('sale_id', $invoice->id)
                        ->whereHas('payment', fn ($query) => $query->where('status', 'posted'))->sum('amount_base');
                    $returns = SalesReturn::query()->where('sale_id', $invoice->id)->where('status', 'posted')->sum('total_amount_base');
                    $outstanding = $this->costs->subtract($this->costs->subtract((string) $invoice->total_amount_base, (string) $returns, 2), (string) $allocatedBefore, 2);
                    $targetTable = 'sale';
                }
                $allocationBase = $this->costs->roundHalfUp($this->costs->multiply($allocationAmount, $rate, 12), 2);
                if ($this->costs->compare($allocationBase, $outstanding, 2) > 0) {
                    throw ValidationException::withMessages(['allocations.'.$index.'.amount' => 'Allocation exceeds the invoice balance.']);
                }
                if ($this->costs->compare($allocationBase, $remainingBase, 2) > 0) {
                    throw ValidationException::withMessages(['allocations.'.$index.'.amount' => 'Allocations exceed the payment amount.']);
                }
                if ($invoice->currency_code !== $currency->code) {
                    throw ValidationException::withMessages(['allocations.'.$index.'.invoice_id' => 'Payment and invoice currencies must match for direct allocation.']);
                }

                $allocationModel = $forSupplier ? new SupplierPaymentAllocation : new CustomerPaymentAllocation;
                $allocationModel->forceFill([
                    'payment_id' => $payment->id,
                    $targetTable.'_id' => $invoice->id,
                    'amount' => $allocationAmount,
                    'amount_base' => $allocationBase,
                    'allocated_at' => now(),
                    'created_by' => $actor->id,
                ])->save();
                $remainingBase = $this->costs->subtract($remainingBase, $allocationBase, 2);
            }

            return $payment->refresh();
        }, 3);
    }

    public function recordExpense(array $data, User $actor): Expense
    {
        return DB::transaction(function () use ($data, $actor): Expense {
            ExpenseCategory::query()->whereKey($data['expense_category_id'])->where('is_active', true)->firstOrFail();
            $currency = Currency::query()->whereKey($data['currency_code'])->where('is_active', true)->firstOrFail();
            $amount = (string) $data['amount'];
            $rate = (string) $data['exchange_rate_to_base'];
            $this->positive($amount, 'amount');
            $this->positive($rate, 'exchange_rate_to_base');
            $amountBase = $this->costs->roundHalfUp($this->costs->multiply($amount, $rate, 12), 2);
            $expense = Expense::query()->create([
                'expense_number' => $this->number('EXP'),
                'expense_category_id' => $data['expense_category_id'],
                'created_by' => $actor->id,
                'expense_date' => $data['expense_date'],
                'description' => $data['description'],
                'amount' => $amount,
                'currency_code' => $currency->code,
                'exchange_rate_to_base' => $rate,
                'amount_base' => $amountBase,
                'status' => 'posted',
                'notes' => $data['notes'] ?? null,
                'posted_at' => now(),
            ]);

            $payAmount = (string) ($data['paid_amount'] ?? '0');
            if ($this->costs->compare($payAmount, '0', 2) > 0) {
                if ($this->costs->compare($payAmount, $amount, 2) > 0) {
                    throw ValidationException::withMessages(['paid_amount' => 'Payment cannot exceed the expense amount.']);
                }
                $expense->payments()->create([
                    'payment_number' => $this->number('EXP-PAY'),
                    'amount' => $payAmount,
                    'currency_code' => $currency->code,
                    'exchange_rate_to_base' => $rate,
                    'amount_base' => $this->costs->roundHalfUp($this->costs->multiply($payAmount, $rate, 12), 2),
                    'payment_method' => $data['payment_method'],
                    'external_reference' => $data['external_reference'] ?? null,
                    'paid_at' => $data['paid_at'] ?? now(),
                    'status' => 'posted',
                    'recorded_by' => $actor->id,
                    'notes' => $data['payment_notes'] ?? null,
                ]);
            }

            return $expense->load('category', 'payments');
        }, 3);
    }

    public function postGoodsReceipt(int $receiptId, User $actor): GoodsReceipt
    {
        return DB::transaction(function () use ($receiptId, $actor): GoodsReceipt {
            $receipt = GoodsReceipt::query()->whereKey($receiptId)->lockForUpdate()->firstOrFail();
            $posted = $this->inventoryPosting->postGoodsReceipt($receipt, $actor->id);
            if ($receipt->shipment_id !== null) {
                $shipment = Shipment::query()->whereKey($receipt->shipment_id)->lockForUpdate()->firstOrFail();
                $allReceived = $shipment->items()->get()->every(function (ShipmentItem $item): bool {
                    $quantity = GoodsReceiptItem::query()->where('shipment_item_id', $item->id)->sum('quantity_received');

                    return $this->costs->compare((string) $quantity, (string) $item->shipped_quantity, 3) >= 0;
                });
                if ($allReceived) {
                    $shipment->forceFill(['status' => 'received', 'arrived_at' => $shipment->arrived_at ?? now()])->save();
                }
                $this->finalizeImportPurchase($shipment->importOrder()->lockForUpdate()->firstOrFail());
            }

            return $posted->load('items.product', 'warehouse');
        }, 3);
    }

    public function recordShipmentExpense(array $data, User $actor): ShipmentExpense
    {
        return DB::transaction(function () use ($data, $actor): ShipmentExpense {
            $shipment = Shipment::query()->whereKey($data['shipment_id'])->lockForUpdate()->firstOrFail();
            if ($shipment->goodsReceipts()->where('status', 'posted')->exists()) {
                throw ValidationException::withMessages(['shipment_id' => 'Shipment expenses cannot be changed after receipt posting.']);
            }
            $currency = Currency::query()->whereKey($data['currency_code'])->where('is_active', true)->firstOrFail();
            $amount = (string) $data['amount'];
            $rate = (string) $data['exchange_rate_to_base'];
            $this->positive($amount, 'amount');
            $this->positive($rate, 'exchange_rate_to_base');

            return ShipmentExpense::query()->create([
                'shipment_id' => $shipment->id,
                'expense_type' => $data['expense_type'],
                'description' => $data['description'],
                'provider_supplier_id' => $data['provider_supplier_id'] ?? null,
                'invoice_reference' => $data['invoice_reference'] ?? null,
                'currency_code' => $currency->code,
                'amount' => $amount,
                'exchange_rate_to_base' => $rate,
                'amount_base' => $this->costs->roundHalfUp($this->costs->multiply($amount, $rate, 12), 2),
                'capitalizable' => (bool) ($data['capitalizable'] ?? false),
                'allocation_method' => $data['allocation_method'],
                'status' => ($data['capitalizable'] ?? false) ? 'estimated' : 'confirmed',
                'recorded_by' => $actor->id,
            ]);
        }, 3);
    }

    public function allocateShipmentExpense(int $expenseId, User $actor, array $manualBases = []): ShipmentExpense
    {
        return DB::transaction(function () use ($expenseId, $actor, $manualBases): ShipmentExpense {
            $expense = ShipmentExpense::query()->whereKey($expenseId)->lockForUpdate()->firstOrFail();
            if (! $expense->capitalizable || ! in_array($expense->status, ['estimated', 'confirmed'], true)) {
                throw ValidationException::withMessages(['expense' => 'Only unallocated capitalizable expenses can be allocated.']);
            }
            $shipment = Shipment::query()->whereKey($expense->shipment_id)->lockForUpdate()->firstOrFail();
            if ($shipment->goodsReceipts()->where('status', 'posted')->exists()) {
                throw ValidationException::withMessages(['shipment' => 'Landed costs must be allocated before receipt posting.']);
            }
            foreach ($shipment->items()->get() as $shipmentItem) {
                $received = GoodsReceiptItem::query()->where('shipment_item_id', $shipmentItem->id)->sum('quantity_received');
                if ($this->costs->compare((string) $received, (string) $shipmentItem->shipped_quantity, 3) < 0) {
                    throw ValidationException::withMessages(['shipment' => 'Record all partial receipts for this shipment before allocating its landed costs.']);
                }
            }

            $items = GoodsReceiptItem::query()->with(['shipmentItem.importOrderItem.importOrder', 'product'])
                ->whereHas('goodsReceipt', fn ($query) => $query->where('shipment_id', $shipment->id)->where('status', '!=', 'posted'))
                ->orderBy('id')->lockForUpdate()->get();
            $basis = [];
            foreach ($items as $item) {
                $physicalQuantity = $this->costs->add((string) $item->quantity_accepted, (string) $item->quantity_damaged, 3);
                if ($this->costs->compare($physicalQuantity, '0', 3) <= 0) {
                    continue;
                }
                $baseQuantity = $this->costs->roundHalfUp($this->costs->multiply($physicalQuantity, (string) $item->conversion_factor, 12), 3);
                $importLine = $item->shipmentItem->importOrderItem;
                $line = match ($expense->allocation_method) {
                    'quantity' => $baseQuantity,
                    'weight' => $item->product->net_weight_kg === null
                        ? '0'
                        : $this->costs->multiply($baseQuantity, (string) $item->product->net_weight_kg, 8),
                    'manual' => (string) ($manualBases[$item->id] ?? '0'),
                    default => $this->costs->multiply(
                        $physicalQuantity,
                        $this->costs->multiply((string) $importLine->unit_price, (string) $importLine->importOrder->exchange_rate_to_base, 10),
                        8,
                    ),
                };
                $this->nonNegative($line, 'allocation_basis');
                if ($this->costs->compare($line, '0', 6) > 0) {
                    $basis[$item->id] = $line;
                }
            }
            if ($basis === []) {
                throw ValidationException::withMessages(['allocation' => 'No positive inventory allocation basis is available for this shipment.']);
            }
            $totalBasis = array_reduce($basis, fn (string $sum, string $value): string => $this->costs->add($sum, $value, 8), '0');
            $remainingAmount = (string) $expense->amount_base;
            $lastId = array_key_last($basis);
            foreach ($basis as $itemId => $value) {
                $share = $itemId === $lastId
                    ? $remainingAmount
                    : $this->costs->roundHalfUp($this->costs->multiply((string) $expense->amount_base, $this->costs->divide($value, $totalBasis, 12), 12), 2);
                LandedCostAllocation::query()->create([
                    'shipment_expense_id' => $expense->id,
                    'goods_receipt_item_id' => $itemId,
                    'allocation_basis' => $value,
                    'allocated_amount_base' => $share,
                    'allocated_by' => $actor->id,
                    'allocated_at' => now(),
                ]);
                $remainingAmount = $this->costs->subtract($remainingAmount, $share, 2);
            }
            $expense->forceFill(['status' => 'allocated'])->save();

            return $expense->refresh()->load('landedCostAllocations');
        }, 3);
    }

    private function finalizeImportPurchase(ImportOrder $order): void
    {
        if ($order->status !== 'shipped' || Purchase::query()->where('import_order_id', $order->id)->exists()) {
            return;
        }
        $shipments = Shipment::query()->where('import_order_id', $order->id)->with('goodsReceipts')->get();
        if ($shipments->isEmpty() || $shipments->contains(fn (Shipment $shipment): bool => $shipment->status !== 'received'
            || $shipment->goodsReceipts->isEmpty()
            || $shipment->goodsReceipts->contains(fn (GoodsReceipt $receipt): bool => $receipt->status !== 'posted'))) {
            return;
        }
        $warehouseIds = $shipments->flatMap(fn (Shipment $shipment) => $shipment->goodsReceipts->pluck('warehouse_id'))->unique();
        if ($warehouseIds->count() !== 1) {
            throw ValidationException::withMessages(['shipment' => 'One import order must be received into the single configured warehouse.']);
        }

        $purchase = Purchase::query()->create([
            'purchase_number' => $this->number('PUR'),
            'supplier_id' => $order->supplier_id,
            'import_order_id' => $order->id,
            'warehouse_id' => $warehouseIds->first(),
            'created_by' => $order->created_by,
            'document_date' => now()->toDateString(),
            'currency_code' => $order->currency_code,
            'exchange_rate_to_base' => $order->exchange_rate_to_base,
            'status' => 'draft',
            'notes' => 'Generated from completed import order '.$order->order_number,
        ]);
        $subtotal = '0.00';
        $baseSubtotal = '0.00';
        foreach ($order->items()->with('product')->orderBy('line_number')->get() as $index => $importItem) {
            $received = GoodsReceiptItem::query()->whereHas('shipmentItem', fn ($q) => $q->where('import_order_item_id', $importItem->id))
                ->whereHas('goodsReceipt', fn ($q) => $q->where('status', 'posted'))
                ->selectRaw('COALESCE(SUM(quantity_accepted + quantity_damaged), 0) as physical_quantity')->value('physical_quantity');
            $quantity = (string) $received;
            if ($this->costs->compare($quantity, '0', 3) <= 0) {
                continue;
            }
            $lineTotal = $this->costs->roundHalfUp($this->costs->multiply($quantity, (string) $importItem->unit_price, 8), 2);
            $baseLineTotal = $this->costs->roundHalfUp($this->costs->multiply($lineTotal, (string) $order->exchange_rate_to_base, 12), 2);
            $purchase->items()->create([
                'product_id' => $importItem->product_id,
                'unit_id' => $importItem->unit_id,
                'import_order_item_id' => $importItem->id,
                'line_number' => $index + 1,
                'quantity' => $quantity,
                'conversion_factor' => $importItem->conversion_factor,
                'base_quantity' => $this->costs->roundHalfUp($this->costs->multiply($quantity, (string) $importItem->conversion_factor, 12), 3),
                'unit_cost' => $importItem->unit_price,
                'unit_cost_base' => $this->costs->roundHalfUp($this->costs->multiply((string) $importItem->unit_price, (string) $order->exchange_rate_to_base, 12), 2),
                'discount_amount' => '0.00',
                'line_total' => $lineTotal,
                'line_total_base' => $baseLineTotal,
            ]);
            $subtotal = $this->costs->add($subtotal, $lineTotal, 2);
            $baseSubtotal = $this->costs->add($baseSubtotal, $baseLineTotal, 2);
        }
        if ($purchase->items()->doesntExist()) {
            $purchase->delete();

            return;
        }
        $purchase->forceFill([
            'subtotal' => $subtotal,
            'total_amount' => $subtotal,
            'total_amount_base' => $baseSubtotal,
            'status' => 'posted',
            'posted_at' => now(),
        ])->save();
        GoodsReceipt::query()->whereIn('shipment_id', $shipments->modelKeys())->update(['purchase_id' => $purchase->id]);
        $order->forceFill(['status' => 'received'])->save();
    }

    private function conversionFactor(Product $product, int $unitId, string $enabledColumn): string
    {
        if ((int) $product->base_unit_id === $unitId) {
            return '1.000000';
        }
        $conversion = $product->conversions()->where('unit_id', $unitId)->where($enabledColumn, true)->first();
        if ($conversion === null) {
            throw ValidationException::withMessages(['unit_id' => 'The unit is not enabled for this product.']);
        }

        return (string) $conversion->conversion_factor;
    }

    private function positive(string $value, string $field): void
    {
        if (! is_numeric($value) || $this->costs->compare($value, '0', 8) <= 0) {
            throw ValidationException::withMessages([$field => 'This value must be a positive decimal.']);
        }
    }

    private function nonNegative(string $value, string $field): void
    {
        if (! is_numeric($value) || $this->costs->compare($value, '0', 8) < 0) {
            throw ValidationException::withMessages([$field => 'This value must be a non-negative decimal.']);
        }
    }

    private function number(string $prefix): string
    {
        return $prefix.'-'.Str::ulid();
    }
}
