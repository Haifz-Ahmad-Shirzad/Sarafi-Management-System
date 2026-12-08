<?php

namespace App\Http\Controllers;

use App\Http\Requests\QuarantineInventoryRequest;
use App\Http\Requests\StoreStockAdjustmentRequest;
use App\Models\InventoryQuarantineBalance;
use App\Models\ProductBatch;
use App\Models\StockAdjustment;
use App\Models\Warehouse;
use App\Services\Inventory\QuarantineService;
use App\Services\Inventory\StockAdjustmentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StockAdjustmentController extends Controller
{
    public function index(Request $request): View
    {
        $query = StockAdjustment::query()->with(['warehouse', 'creator', 'items.product', 'items.productBatch'])->latest();
        if ($request->filled('search')) {
            $term = '%'.addcslashes($request->string('search')->toString(), '%_\\').'%';
            $query->where(fn ($q) => $q->where('adjustment_number', 'like', $term)->orWhere('reason', 'like', $term));
        }

        return view('business.adjustments', [
            'records' => $query->paginate(15)->withQueryString(),
            'batches' => ProductBatch::query()->with('product.baseUnit')->where('status', 'active')->orderBy('batch_number')->get(),
            'warehouses' => Warehouse::query()->where('is_active', true)->where('is_default', true)->orderBy('name')->get(),
            'quarantine' => InventoryQuarantineBalance::query()->with(['productBatch.product.baseUnit', 'warehouse'])
                ->where('quantity_quarantined', '>', 0)->orderBy('warehouse_id')->get(),
        ]);
    }

    public function store(StoreStockAdjustmentRequest $request, StockAdjustmentService $adjustments): RedirectResponse
    {
        $adjustments->recordAndPost($request->validated(), $request->user());

        return back()->with('success', 'Stock adjustment posted.');
    }

    public function releaseQuarantine(QuarantineInventoryRequest $request, QuarantineService $quarantine, int $batch): RedirectResponse
    {
        $data = $request->validated();
        $quarantine->release($batch, (int) $data['warehouse_id'], (string) $data['quantity'], (string) $data['unit_cost'], $data['reason'], $request->user());

        return back()->with('success', 'Quarantined stock released to sellable inventory.');
    }

    public function discardQuarantine(QuarantineInventoryRequest $request, QuarantineService $quarantine, int $batch): RedirectResponse
    {
        $data = $request->validated();
        $quarantine->discard($batch, (int) $data['warehouse_id'], (string) $data['quantity'], $data['reason'], $request->user());

        return back()->with('success', 'Quarantined stock was recorded as disposed.');
    }
}
