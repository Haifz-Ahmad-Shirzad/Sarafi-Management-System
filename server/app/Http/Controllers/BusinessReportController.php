<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\InventoryBalance;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalesReturn;
use App\Models\Supplier;
use App\Services\Reports\XlsxWriter;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class BusinessReportController extends Controller
{
    private const TYPES = ['sales', 'purchases', 'inventory', 'expenses', 'customer-balances', 'supplier-balances', 'profit'];

    public function index(Request $request, string $type = 'sales'): View
    {
        abort_unless(in_array($type, self::TYPES, true), 404);
        [$rows, $totals] = $this->data($type, $request);

        return view('reports.business', compact('type', 'rows', 'totals'));
    }

    public function pdf(Request $request, string $type)
    {
        abort_unless(in_array($type, self::TYPES, true), 404);
        [$rows, $totals] = $this->data($type, $request);
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('reports.business-pdf', compact('type', 'rows', 'totals'))->render(), 'UTF-8');
        $pdf->setPaper('a4', 'landscape');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="aolms-'.$type.'-report.pdf"',
        ]);
    }

    public function invoicePdf(Sale $sale)
    {
        abort_unless($sale->status === 'posted', 404);
        $sale->load(['customer', 'creator', 'items.product', 'items.unit']);
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('reports.sales-invoice-pdf', compact('sale'))->render(), 'UTF-8');
        $pdf->setPaper('a4', 'portrait');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$sale->sale_number.'-invoice.pdf"',
        ]);
    }

    public function excel(Request $request, string $type)
    {
        abort_unless(in_array($type, self::TYPES, true), 404);
        [$rows, $totals] = $this->data($type, $request);
        $columns = $rows === [] ? ['Report' => 'AOLMS '.ucfirst($type)] : array_keys($rows[0]);
        $matrix = [$columns];
        foreach ($rows as $row) {
            $matrix[] = array_values($row);
        }
        $matrix[] = [];
        $matrix[] = ['Totals', ...array_values($totals)];

        return response(XlsxWriter::make($matrix), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="aolms-'.$type.'-report.xlsx"',
        ]);
    }

    private function data(string $type, Request $request): array
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $from = $filters['from'] ?? now()->startOfMonth()->toDateString();
        $to = $filters['to'] ?? now()->toDateString();
        $search = trim($filters['search'] ?? '');

        $rows = match ($type) {
            'sales' => Sale::query()->with('customer')->where('status', 'posted')->whereDate('document_date', '>=', $from)->whereDate('document_date', '<=', $to)
                ->when($search !== '', fn ($q) => $q->where('sale_number', 'like', "%{$search}%"))
                ->orderByDesc('document_date')->get()->map(fn ($sale) => ['Invoice' => $sale->sale_number, 'Customer' => $sale->customer?->name ?? 'Walk-in', 'Date' => $sale->document_date->toDateString(), 'Currency' => $sale->currency_code, 'Total' => (float) $sale->total_amount, 'Base total' => (float) $sale->total_amount_base])->all(),
            'purchases' => Purchase::query()->with('supplier')->where('status', 'posted')->whereDate('document_date', '>=', $from)->whereDate('document_date', '<=', $to)
                ->when($search !== '', fn ($q) => $q->where('purchase_number', 'like', "%{$search}%"))
                ->orderByDesc('document_date')->get()->map(fn ($purchase) => ['Invoice' => $purchase->purchase_number, 'Supplier' => $purchase->supplier->name, 'Date' => $purchase->document_date->toDateString(), 'Currency' => $purchase->currency_code, 'Total' => (float) $purchase->total_amount, 'Base total' => (float) $purchase->total_amount_base])->all(),
            'inventory' => InventoryBalance::query()->with('product')->whereHas('product', fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"))
                ->orderBy('product_id')->get()->map(fn ($balance) => ['SKU' => $balance->product->sku, 'Product' => $balance->product->name, 'Quantity' => (float) $balance->quantity_on_hand, 'Average cost' => (float) $balance->average_unit_cost, 'Value' => (float) $balance->inventory_value])->all(),
            'expenses' => Expense::query()->with('category')->where('status', 'posted')->whereDate('expense_date', '>=', $from)->whereDate('expense_date', '<=', $to)
                ->when($search !== '', fn ($q) => $q->where('description', 'like', "%{$search}%"))
                ->orderByDesc('expense_date')->get()->map(fn ($expense) => ['Expense' => $expense->expense_number, 'Category' => $expense->category->name, 'Date' => $expense->expense_date->toDateString(), 'Description' => $expense->description, 'Currency' => $expense->currency_code, 'Amount' => (float) $expense->amount, 'Base amount' => (float) $expense->amount_base])->all(),
            'customer-balances' => Customer::query()->where('is_active', true)->orderBy('name')->get()->map(function ($customer) use ($to): array {
                $sales = Sale::query()->where('customer_id', $customer->id)->where('status', 'posted')->whereDate('document_date', '<=', $to)->sum('total_amount_base');
                $returns = SalesReturn::query()->whereHas('sale', fn ($q) => $q->where('customer_id', $customer->id))->where('status', 'posted')->whereDate('return_date', '<=', $to)->sum('total_amount_base');
                $payments = Payment::query()->where('customer_id', $customer->id)->where('status', 'posted')->whereDate('paid_at', '<=', $to)->withSum('customerAllocations', 'amount_base')->get()->sum('customer_allocations_sum_amount_base');

                return ['Customer' => $customer->name, 'Sales' => (float) $sales, 'Returns' => (float) $returns, 'Allocated payments' => (float) $payments, 'Balance' => max(0, (float) $sales - (float) $returns - (float) $payments)];
            })->all(),
            'supplier-balances' => Supplier::query()->where('is_active', true)->orderBy('name')->get()->map(function ($supplier) use ($to): array {
                $purchases = Purchase::query()->where('supplier_id', $supplier->id)->where('status', 'posted')->whereDate('document_date', '<=', $to)->sum('total_amount_base');
                $returns = PurchaseReturn::query()->whereHas('purchase', fn ($q) => $q->where('supplier_id', $supplier->id))->where('status', 'posted')->whereDate('return_date', '<=', $to)->sum('total_amount_base');
                $payments = Payment::query()->where('supplier_id', $supplier->id)->where('status', 'posted')->whereDate('paid_at', '<=', $to)->withSum('supplierAllocations', 'amount_base')->get()->sum('supplier_allocations_sum_amount_base');

                return ['Supplier' => $supplier->name, 'Purchases' => (float) $purchases, 'Returns' => (float) $returns, 'Allocated payments' => (float) $payments, 'Balance' => max(0, (float) $purchases - (float) $returns - (float) $payments)];
            })->all(),
            'profit' => $this->profitRows($from, $to),
        };

        $numeric = collect($rows)->flatMap(fn ($row) => array_filter($row, 'is_numeric'))->keys()->unique();
        $totals = $numeric->mapWithKeys(fn ($key) => [$key => (float) collect($rows)->sum($key)])->all();

        return [$rows, $totals];
    }

    private function profitRows(string $from, string $to): array
    {
        $months = [];
        $salesItems = SaleItem::query()->with('sale')->whereHas('sale', fn ($q) => $q->where('status', 'posted')->whereDate('document_date', '>=', $from)->whereDate('document_date', '<=', $to))->get();
        foreach ($salesItems as $item) {
            $month = $item->sale->document_date->format('Y-m');
            $months[$month] ??= ['Month' => $month, 'Net sales' => 0.0, 'Cost of goods sold' => 0.0, 'Gross profit' => 0.0];
            $months[$month]['Net sales'] += (float) $item->line_total_base;
            $months[$month]['Cost of goods sold'] += (float) $item->cost_total_at_posting;
        }

        $returns = SalesReturn::query()->with('items')->where('status', 'posted')->whereDate('return_date', '>=', $from)->whereDate('return_date', '<=', $to)->get();
        foreach ($returns as $return) {
            $month = $return->return_date->format('Y-m');
            $months[$month] ??= ['Month' => $month, 'Net sales' => 0.0, 'Cost of goods sold' => 0.0, 'Gross profit' => 0.0];
            $months[$month]['Net sales'] -= (float) $return->total_amount_base;
            $months[$month]['Cost of goods sold'] -= (float) $return->items->where('restockable', true)->sum('original_cost_total');
        }

        foreach ($months as &$row) {
            $row['Gross profit'] = $row['Net sales'] - $row['Cost of goods sold'];
        }
        unset($row);

        ksort($months);

        return array_values($months);
    }
}
