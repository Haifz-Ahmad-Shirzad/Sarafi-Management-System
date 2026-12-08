<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePurchaseReturnRequest;
use App\Http\Requests\StoreSalesReturnRequest;
use App\Models\ProductBatch;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\Sale;
use App\Models\SalesReturn;
use App\Services\Inventory\ReturnPostingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReturnController extends Controller
{
    public function sales(Request $request): View
    {
        $query = SalesReturn::query()->with(['sale.customer', 'creator', 'items.product', 'items.productBatch'])->latest('return_date');
        if ($request->filled('search')) {
            $term = '%'.addcslashes($request->string('search')->toString(), '%_\\').'%';
            $query->where(fn ($q) => $q->where('return_number', 'like', $term)->orWhereHas('sale', fn ($invoice) => $invoice->where('sale_number', 'like', $term)));
        }

        return view('business.returns', [
            'kind' => 'sales', 'records' => $query->paginate(15)->withQueryString(),
            'invoices' => Sale::query()->with(['customer', 'items.product', 'items.unit', 'items.batchAllocations.productBatch'])
                ->where('status', 'posted')->latest('document_date')->limit(100)->get(),
            'batches' => ProductBatch::query()->with('product')->where('status', 'active')->orderBy('batch_number')->get(),
        ]);
    }

    public function storeSales(StoreSalesReturnRequest $request, ReturnPostingService $returns): RedirectResponse
    {
        $returns->postSalesReturn($request->validated(), $request->user());

        return back()->with('success', 'Sales return posted and inventory disposition recorded.');
    }

    public function purchases(Request $request): View
    {
        $query = PurchaseReturn::query()->with(['purchase.supplier', 'creator', 'items.product', 'items.productBatch'])->latest('return_date');
        if ($request->filled('search')) {
            $term = '%'.addcslashes($request->string('search')->toString(), '%_\\').'%';
            $query->where(fn ($q) => $q->where('return_number', 'like', $term)->orWhereHas('purchase', fn ($invoice) => $invoice->where('purchase_number', 'like', $term)));
        }

        return view('business.returns', [
            'kind' => 'purchases', 'records' => $query->paginate(15)->withQueryString(),
            'invoices' => Purchase::query()->with(['supplier', 'items.product', 'items.unit'])
                ->where('status', 'posted')->latest('document_date')->limit(100)->get(),
            'batches' => ProductBatch::query()->with('product')->where('status', 'active')->orderBy('batch_number')->get(),
        ]);
    }

    public function storePurchases(StorePurchaseReturnRequest $request, ReturnPostingService $returns): RedirectResponse
    {
        $returns->postPurchaseReturn($request->validated(), $request->user());

        return back()->with('success', 'Purchase return posted and inventory reduced.');
    }
}
