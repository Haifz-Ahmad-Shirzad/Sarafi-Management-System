<?php

namespace App\Http\Controllers;

use App\Http\Requests\AllocateLandedCostRequest;
use App\Http\Requests\StoreExpenseRequest;
use App\Http\Requests\StoreGoodsReceiptRequest;
use App\Http\Requests\StoreImportOrderRequest;
use App\Http\Requests\StorePaymentRequest;
use App\Http\Requests\StoreSaleRequest;
use App\Http\Requests\StoreShipmentExpenseRequest;
use App\Http\Requests\StoreShipmentRequest;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\CustomsRecord;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\GoodsReceipt;
use App\Models\ImportOrder;
use App\Models\InventoryBalance;
use App\Models\InventoryQuarantineBalance;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Shipment;
use App\Models\ShipmentExpense;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\BusinessWorkflowService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BusinessController extends Controller
{
    public function imports(Request $request): View
    {
        $query = ImportOrder::query()->with(['supplier', 'items.product']);
        $this->search($query, $request->string('search')->toString(), ['order_number', 'status']);
        $this->sort($query, $request, ['date' => 'ordered_at', 'number' => 'order_number', 'status' => 'status'], 'date');

        return $this->page('imports', $query->paginate(15)->withQueryString(), [
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
            'products' => $this->products(), 'units' => $this->units(), 'currencies' => $this->currencies(),
        ]);
    }

    public function storeImport(StoreImportOrderRequest $request, BusinessWorkflowService $workflows): RedirectResponse
    {
        $workflows->createImportOrder($this->nonEmptyLines($request->validated()), $request->user());

        return back()->with('success', 'Import order created and confirmed.');
    }

    public function shipments(Request $request): View
    {
        $query = Shipment::query()->with(['importOrder.supplier', 'items.importOrderItem.product', 'customsRecords.currency']);
        $this->search($query, $request->string('search')->toString(), ['shipment_number', 'tracking_number', 'status']);
        $this->sort($query, $request, ['date' => 'created_at', 'number' => 'shipment_number', 'status' => 'status'], 'date');

        return $this->page('shipments', $query->paginate(15)->withQueryString(), [
            'imports' => ImportOrder::with('items.product')->whereIn('status', ['confirmed', 'partially_shipped'])->latest()->get(),
            'customsRecords' => CustomsRecord::query()->with(['shipment', 'currency'])->latest()->limit(50)->get(),
            'currencies' => $this->currencies(),
        ]);
    }

    public function storeShipment(StoreShipmentRequest $request, BusinessWorkflowService $workflows): RedirectResponse
    {
        $workflows->createShipment($this->nonEmptyLines($request->validated()), $request->user());

        return back()->with('success', 'Shipment recorded.');
    }

    public function receipts(Request $request): View
    {
        $query = GoodsReceipt::query()->with(['shipment', 'warehouse', 'items.product', 'receiver']);
        $this->search($query, $request->string('search')->toString(), ['receipt_number', 'status']);
        $this->sort($query, $request, ['date' => 'received_at', 'number' => 'receipt_number', 'status' => 'status'], 'date');

        return $this->page('receipts', $query->paginate(15)->withQueryString(), [
            'shipments' => Shipment::with('items.importOrderItem.product')->whereIn('status', ['arrived', 'cleared', 'in_transit', 'receiving'])->latest()->get(),
            'warehouses' => Warehouse::where('is_active', true)->where('is_default', true)->orderBy('name')->get(),
        ]);
    }

    public function storeReceipt(StoreGoodsReceiptRequest $request, BusinessWorkflowService $workflows): RedirectResponse
    {
        $workflows->receiveShipment($this->nonEmptyLines($request->validated()), $request->user());

        return back()->with('success', 'Goods receipt inspection saved. Allocate landed costs, then post the receipt to inventory.');
    }

    public function postReceipt(Request $request, BusinessWorkflowService $workflows, int $receipt): RedirectResponse
    {
        $workflows->postGoodsReceipt($receipt, $request->user());

        return back()->with('success', 'Goods receipt posted to inventory.');
    }

    public function landedCosts(Request $request): View
    {
        $query = ShipmentExpense::query()->with(['shipment.importOrder.supplier', 'shipment.goodsReceipts.items.product', 'currency', 'landedCostAllocations.goodsReceiptItem.product']);
        $this->search($query, $request->string('search')->toString(), ['description', 'invoice_reference', 'expense_type', 'status']);
        $this->sort($query, $request, ['date' => 'created_at', 'type' => 'expense_type', 'amount' => 'amount_base', 'status' => 'status'], 'date');

        return $this->page('landed-costs', $query->paginate(15)->withQueryString(), [
            'shipments' => Shipment::with('importOrder.supplier')->whereIn('status', ['in_transit', 'arrived', 'cleared', 'receiving'])->latest()->get(),
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
            'currencies' => $this->currencies(),
        ]);
    }

    public function storeShipmentExpense(StoreShipmentExpenseRequest $request, BusinessWorkflowService $workflows): RedirectResponse
    {
        $workflows->recordShipmentExpense($request->validated(), $request->user());

        return back()->with('success', 'Shipment expense recorded.');
    }

    public function allocateLandedCost(AllocateLandedCostRequest $request, BusinessWorkflowService $workflows, ShipmentExpense $expense): RedirectResponse
    {
        $bases = collect($request->validated('items') ?? [])->mapWithKeys(
            fn (array $row, string $id): array => [$id => (string) ($row['allocation_basis'] ?? '0')],
        )->all();
        $workflows->allocateShipmentExpense($expense->id, $request->user(), $bases);

        return back()->with('success', 'Landed cost allocated across the shipment receipts.');
    }

    public function sales(Request $request): View
    {
        $query = Sale::query()->with(['customer', 'creator', 'items.product', 'items.unit']);
        $this->search($query, $request->string('search')->toString(), ['sale_number', 'status']);
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        $this->sort($query, $request, ['date' => 'document_date', 'number' => 'sale_number', 'total' => 'total_amount_base', 'status' => 'status'], 'date');

        return $this->page('sales', $query->paginate(15)->withQueryString(), [
            'customers' => Customer::where('is_active', true)->orderBy('name')->get(),
            'products' => $this->products(), 'units' => $this->units(),
            'warehouses' => Warehouse::where('is_active', true)->where('is_default', true)->orderBy('name')->get(), 'currencies' => $this->currencies(),
        ]);
    }

    public function storeSale(StoreSaleRequest $request, BusinessWorkflowService $workflows): RedirectResponse
    {
        $workflows->createSale($this->nonEmptyLines($request->validated()), $request->user());

        return back()->with('success', 'Sale posted and inventory updated.');
    }

    public function payments(Request $request): View
    {
        $query = Payment::query()->with(['customer', 'supplier', 'currency', 'customerAllocations.sale', 'supplierAllocations.purchase']);
        $this->search($query, $request->string('search')->toString(), ['payment_number', 'external_reference', 'payment_kind']);
        $this->sort($query, $request, ['date' => 'paid_at', 'number' => 'payment_number', 'amount' => 'amount_base', 'type' => 'payment_kind'], 'date');

        return $this->page('payments', $query->paginate(15)->withQueryString(), [
            'customers' => Customer::where('is_active', true)->orderBy('name')->get(),
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
            'sales' => Sale::where('status', 'posted')->whereNotNull('customer_id')->latest('document_date')->limit(100)->get(),
            'purchases' => Purchase::where('status', 'posted')->latest('document_date')->limit(100)->get(),
            'currencies' => $this->currencies(),
        ]);
    }

    public function storeCustomerPayment(StorePaymentRequest $request, BusinessWorkflowService $workflows): RedirectResponse
    {
        $workflows->receivePayment($this->nonEmptyLines($request->validated()), $request->user());

        return back()->with('success', 'Customer payment recorded.');
    }

    public function storeSupplierPayment(StorePaymentRequest $request, BusinessWorkflowService $workflows): RedirectResponse
    {
        $workflows->receivePayment($this->nonEmptyLines($request->validated()), $request->user(), true);

        return back()->with('success', 'Supplier payment recorded.');
    }

    public function expenses(Request $request): View
    {
        $query = Expense::query()->with(['category', 'creator', 'currency', 'payments']);
        $this->search($query, $request->string('search')->toString(), ['expense_number', 'description', 'status']);
        if ($request->filled('from')) {
            $query->whereDate('expense_date', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('expense_date', '<=', $request->date('to'));
        }
        $this->sort($query, $request, ['date' => 'expense_date', 'number' => 'expense_number', 'amount' => 'amount_base', 'status' => 'status'], 'date');

        return $this->page('expenses', $query->paginate(15)->withQueryString(), [
            'categories' => ExpenseCategory::where('is_active', true)->orderBy('name')->get(),
            'currencies' => $this->currencies(),
        ]);
    }

    public function storeExpense(StoreExpenseRequest $request, BusinessWorkflowService $workflows): RedirectResponse
    {
        $workflows->recordExpense($request->validated(), $request->user());

        return back()->with('success', 'Expense recorded.');
    }

    public function inventory(Request $request): View
    {
        $query = InventoryBalance::query()->with(['product.category', 'product.brand', 'warehouse'])->join('products', 'products.id', '=', 'inventory_balances.product_id')
            ->select('inventory_balances.*');
        if ($request->filled('search')) {
            $term = '%'.addcslashes($request->string('search')->toString(), '%_\\\\').'%';
            $query->where('products.name', 'like', $term)->orWhere('products.sku', 'like', $term);
        }
        $this->sort($query, $request, ['name' => 'products.name', 'sku' => 'products.sku', 'quantity' => 'inventory_balances.quantity_on_hand', 'value' => 'inventory_balances.inventory_value'], 'name');

        return $this->page('inventory', $query->paginate(20)->withQueryString(), [
            'quarantine' => InventoryQuarantineBalance::query()->with(['productBatch.product.baseUnit', 'warehouse'])
                ->where('quantity_quarantined', '>', 0)->orderBy('warehouse_id')->get(),
            'lowStock' => Product::query()->where('is_active', true)->whereRaw(
                'reorder_level > COALESCE((SELECT SUM(quantity_on_hand) FROM inventory_balances WHERE inventory_balances.product_id = products.id), 0)',
            )->orderBy('name')->limit(20)->get(),
        ]);
    }

    private function page(string $section, $records, array $options = []): View
    {
        return view('business.index', [
            'section' => $section,
            'records' => $records,
            ...$options,
        ]);
    }

    private function products()
    {
        return Product::with(['category', 'baseUnit'])->where('is_active', true)->orderBy('name')->get();
    }

    private function units()
    {
        return Unit::where('is_active', true)->orderBy('name')->get();
    }

    private function currencies()
    {
        return Currency::where('is_active', true)->orderByDesc('is_base_currency')->orderBy('code')->get();
    }

    private function nonEmptyLines(array $data): array
    {
        if (isset($data['items'])) {
            $data['items'] = array_values(array_filter($data['items'], fn ($line) => collect($line)->filter(fn ($value) => $value !== null && $value !== '')->isNotEmpty()));
        }
        if (isset($data['allocations'])) {
            $data['allocations'] = array_values(array_filter($data['allocations'], fn ($line) => ! empty($line['invoice_id']) && ! empty($line['amount'])));
        }

        return $data;
    }

    private function search($query, string $term, array $columns): void
    {
        if ($term === '') {
            return;
        }
        $query->where(function ($builder) use ($term, $columns): void {
            foreach ($columns as $column) {
                $builder->orWhere($column, 'like', '%'.addcslashes($term, '%_\\\\').'%');
            }
        });
    }

    private function sort($query, Request $request, array $columns, string $default): void
    {
        $key = $request->string('sort')->toString();
        if (! array_key_exists($key, $columns)) {
            $key = $default;
        }
        $direction = strtolower($request->string('direction')->toString()) === 'asc' ? 'asc' : 'desc';
        $query->orderBy($columns[$key], $direction)->orderBy($query->getModel()->getQualifiedKeyName(), $direction);
    }
}
