<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveSupplierRequest;
use App\Models\Supplier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim($request->string('search')->toString());
        $query = Supplier::query()->withCount(['importOrders', 'purchases']);
        if ($term !== '') {
            $escaped = '%'.addcslashes($term, '%_\\').'%';
            $query->where(fn ($q) => $q->where('supplier_code', 'like', $escaped)->orWhere('name', 'like', $escaped)->orWhere('phone', 'like', $escaped)->orWhere('email', 'like', $escaped));
        }

        return view('business.suppliers', ['records' => $query->orderBy('name')->paginate(20)->withQueryString()]);
    }

    public function store(SaveSupplierRequest $request): RedirectResponse
    {
        $attributes = $request->validated();
        $attributes['is_active'] = $request->boolean('is_active');
        Supplier::query()->create($attributes);

        return back()->with('success', 'Supplier created.');
    }

    public function update(SaveSupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $attributes = $request->validated();
        $attributes['is_active'] = $request->boolean('is_active');
        $supplier->fill($attributes)->save();

        return back()->with('success', 'Supplier updated.');
    }
}
