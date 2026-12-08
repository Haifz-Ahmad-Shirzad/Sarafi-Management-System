<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveProductConversionRequest;
use App\Http\Requests\SaveProductRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductUnitConversion;
use App\Models\Unit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ProductController extends Controller
{
    public function index(): View
    {
        $products = Product::query()
            ->with(['category', 'brand', 'baseUnit'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('products.index', compact('products'));
    }

    public function create(): View
    {
        $this->authorize('create', Product::class);

        return view('products.create', $this->catalogOptions());
    }

    public function store(SaveProductRequest $request): RedirectResponse
    {
        Product::create($request->validated());

        return redirect()->route('products.index')->with('success', __('ui.product_created'));
    }

    public function show(Product $product): View
    {
        abort_unless($product->is_active || auth()->user()?->can('view', $product), 404);

        if (! $product->is_active) {
            $this->authorize('view', $product);
        }
        $product->load(['category', 'brand', 'baseUnit']);

        return view('products.show', compact('product'));
    }

    public function edit(Product $product): View
    {
        $this->authorize('update', $product);

        return view('products.edit', [
            ...$this->catalogOptions(),
            'product' => $product->load(['category', 'brand', 'baseUnit', 'conversions.unit']),
        ]);
    }

    public function update(SaveProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->validated());

        return redirect()->route('products.index')->with('success', __('ui.product_updated'));
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);

        abort_if(
            $product->inventoryMovements()->exists()
                || $product->batches()->exists()
                || $product->saleItems()->exists()
                || $product->purchaseItems()->exists(),
            409,
            'Products with stock or transaction history cannot be deleted. Mark the product inactive instead.',
        );

        $product->delete();

        return redirect()->route('products.index')->with('success', __('ui.product_deleted_success'));
    }

    public function storeConversion(SaveProductConversionRequest $request, Product $product): RedirectResponse
    {
        $attributes = $request->validated();
        $attributes['purchase_enabled'] = $request->boolean('purchase_enabled');
        $attributes['sale_enabled'] = $request->boolean('sale_enabled');
        $product->conversions()->create($attributes);

        return back()->with('success', 'Unit conversion added.');
    }

    public function updateConversion(SaveProductConversionRequest $request, Product $product, ProductUnitConversion $conversion): RedirectResponse
    {
        abort_unless((int) $conversion->product_id === (int) $product->id, 404);
        $attributes = $request->validated();
        $attributes['purchase_enabled'] = $request->boolean('purchase_enabled');
        $attributes['sale_enabled'] = $request->boolean('sale_enabled');
        $conversion->fill($attributes)->save();

        return back()->with('success', 'Unit conversion updated.');
    }

    public function destroyConversion(Product $product, ProductUnitConversion $conversion): RedirectResponse
    {
        $this->authorize('update', $product);
        abort_unless((int) $conversion->product_id === (int) $product->id, 404);
        abort_if(
            $product->importOrderItems()->where('unit_id', $conversion->unit_id)->exists()
                || $product->purchaseItems()->where('unit_id', $conversion->unit_id)->exists()
                || $product->saleItems()->where('unit_id', $conversion->unit_id)->exists()
                || $product->goodsReceiptItems()->where('unit_id', $conversion->unit_id)->exists(),
            409,
            'Unit conversions used by business history cannot be deleted. Disable them instead.',
        );
        $conversion->delete();

        return back()->with('success', 'Unit conversion removed.');
    }

    private function catalogOptions(): array
    {
        return [
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->get(),
            'units' => Unit::query()->where('is_active', true)->orderBy('name')->get(),
        ];
    }
}
