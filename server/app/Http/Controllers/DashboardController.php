<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\ExchangeTransaction;
use App\Models\Expense;
use App\Models\ImportOrder;
use App\Models\InventoryBalance;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View|JsonResponse
    {
        $today = now()->startOfDay();
        $weekStart = now()->subDays(6)->startOfDay();

        $daily = ExchangeTransaction::query()
            ->where('transaction_date', '>=', $weekStart)
            ->where('transaction_date', '<=', now())
            ->selectRaw('DATE(transaction_date) as day, COUNT(*) as count')
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        $chart = collect(range(6, 0))->map(function (int $daysAgo) use ($daily): array {
            $date = now()->subDays($daysAgo);
            $row = $daily->get($date->toDateString());

            return [
                'label' => $date->locale(app()->getLocale())->translatedFormat('D'),
                'count' => (int) ($row?->count ?? 0),
            ];
        });

        $stats = [
            'customers' => Customer::count(),
            'transactions' => ExchangeTransaction::count(),
            'today' => ExchangeTransaction::whereDate('transaction_date', $today)->count(),
            'completed' => ExchangeTransaction::where('status', 'completed')->count(),
        ];

        $latestTransactions = ExchangeTransaction::with(['customer', 'user'])
            ->latest('transaction_date')
            ->limit(8)
            ->get();

        $data = [
            'stats' => $stats,
            'chart' => $chart,
            'latestTransactions' => $latestTransactions,
            'unreadNotifications' => auth()->user()->unreadNotifications()->latest()->limit(5)->get(),
            'unreadNotificationsCount' => auth()->user()->unreadNotifications()->count(),
            'businessStats' => $this->businessStats(),
            'salesByMonth' => $this->salesByMonth(),
            'expensesByCategory' => Expense::query()->with('category')->where('status', 'posted')
                ->selectRaw('expense_category_id, SUM(amount_base) as total_base')->groupBy('expense_category_id')
                ->orderByDesc('total_base')->limit(8)->get()
                ->map(fn ($expense): array => ['label' => $expense->category?->name ?? 'Uncategorized', 'value' => (float) $expense->total_base]),
            'inventoryByProduct' => InventoryBalance::query()->with('product:id,name')
                ->selectRaw('product_id, SUM(quantity_on_hand) as quantity')
                ->groupBy('product_id')->orderByDesc('quantity')->limit(8)->get()
                ->map(fn ($row): array => ['label' => $row->product?->name ?? 'Unknown', 'value' => (float) $row->quantity]),
            'lowStockProducts' => Product::query()->where('is_active', true)->whereRaw(
                'reorder_level > COALESCE((SELECT SUM(quantity_on_hand) FROM inventory_balances WHERE inventory_balances.product_id = products.id), 0)',
            )->orderBy('name')->limit(8)->get(),
            'recentSales' => Sale::query()->with(['customer', 'creator'])->where('status', 'posted')->latest('document_date')->limit(8)->get(),
        ];

        if ($request->is('api/*')) {
            return response()->json(['data' => $data]);
        }

        return view('dashboard', $data);
    }

    private function businessStats(): array
    {
        $sales = (float) Sale::query()->where('status', 'posted')->sum('total_amount_base');
        $salesReturns = (float) SalesReturn::query()->where('status', 'posted')->sum('total_amount_base');
        $purchases = (float) Purchase::query()->where('status', 'posted')->sum('total_amount_base');
        $purchaseReturns = (float) PurchaseReturn::query()->where('status', 'posted')->sum('total_amount_base');
        $receivables = (float) Sale::query()->where('status', 'posted')->sum('total_amount_base')
            - (float) SalesReturn::query()->where('status', 'posted')->sum('total_amount_base')
            - (float) Payment::query()->where('status', 'posted')->where('direction', 'in')
                ->whereHas('customerAllocations')->withSum('customerAllocations', 'amount_base')->get()->sum('customer_allocations_sum_amount_base');
        $payables = $purchases - $purchaseReturns - (float) Payment::query()->where('status', 'posted')->where('direction', 'out')
            ->whereHas('supplierAllocations')->withSum('supplierAllocations', 'amount_base')->get()->sum('supplier_allocations_sum_amount_base');

        return [
            'products' => Product::query()->where('is_active', true)->count(),
            'inventory_quantity' => (float) InventoryBalance::query()->sum('quantity_on_hand'),
            'inventory_value' => (float) InventoryBalance::query()->sum('inventory_value'),
            'sales_revenue' => $sales - $salesReturns,
            'purchase_total' => $purchases - $purchaseReturns,
            'expenses' => (float) Expense::query()->where('status', 'posted')->sum('amount_base'),
            'gross_profit' => (float) SaleItem::query()->whereHas('sale', fn ($query) => $query->where('status', 'posted'))->sum('line_total_base')
                - (float) SalesReturn::query()->where('status', 'posted')->sum('total_amount_base')
                - (float) SaleItem::query()->whereHas('sale', fn ($query) => $query->where('status', 'posted'))->sum('cost_total_at_posting')
                + (float) SalesReturnItem::query()->where('restockable', true)->whereHas('salesReturn', fn ($query) => $query->where('status', 'posted'))->sum('original_cost_total'),
            'receivables' => max(0, $receivables),
            'payables' => max(0, $payables),
            'low_stock_products' => Product::query()->where('is_active', true)->whereRaw(
                'reorder_level > COALESCE((SELECT SUM(quantity_on_hand) FROM inventory_balances WHERE inventory_balances.product_id = products.id), 0)',
            )->count(),
            'recent_transactions' => Sale::query()->where('status', 'posted')->count() + ImportOrder::query()->count(),
        ];
    }

    private function salesByMonth()
    {
        return collect(range(5, 0))->map(function (int $monthsAgo): array {
            $month = now()->startOfMonth()->subMonths($monthsAgo);

            return [
                'label' => $month->format('M Y'),
                'sales' => (float) Sale::query()->where('status', 'posted')->whereDate('document_date', '>=', $month->toDateString())->whereDate('document_date', '<=', $month->copy()->endOfMonth()->toDateString())->sum('total_amount_base'),
                'purchases' => (float) Purchase::query()->where('status', 'posted')->whereDate('document_date', '>=', $month->toDateString())->whereDate('document_date', '<=', $month->copy()->endOfMonth()->toDateString())->sum('total_amount_base'),
            ];
        });
    }
}
