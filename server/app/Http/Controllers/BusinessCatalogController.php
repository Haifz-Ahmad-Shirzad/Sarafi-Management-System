<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveCatalogReferenceRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Unit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BusinessCatalogController extends Controller
{
    public function index(Request $request, string $entity): View
    {
        $model = $this->model($entity);
        $query = $model::query()->withCount(match ($entity) {
            'categories', 'brands' => ['products'],
            'units' => ['products', 'conversions'],
        });
        if ($request->filled('search')) {
            $term = '%'.addcslashes($request->string('search')->toString(), '%_\\').'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('code', 'like', $term));
        }

        return view('business.catalog', [
            'entity' => $entity,
            'records' => $query->orderBy('name')->paginate(20)->withQueryString(),
            'categories' => $entity === 'categories' ? Category::query()->orderBy('name')->get() : collect(),
        ]);
    }

    public function store(SaveCatalogReferenceRequest $request, string $entity): RedirectResponse
    {
        $attributes = $request->validated();
        $attributes['is_active'] = $request->boolean('is_active');
        $this->model($entity)::query()->create($attributes);

        return back()->with('success', ucfirst(rtrim($entity, 's')).' created.');
    }

    public function update(SaveCatalogReferenceRequest $request, string $entity, int $record): RedirectResponse
    {
        $model = $this->model($entity)::query()->findOrFail($record);
        $attributes = $request->validated();
        $attributes['is_active'] = $request->boolean('is_active');
        $model->fill($attributes)->save();

        return back()->with('success', ucfirst(rtrim($entity, 's')).' updated.');
    }

    public function destroy(string $entity, int $record): RedirectResponse
    {
        $model = $this->model($entity)::query()->findOrFail($record);
        $used = match ($entity) {
            'categories', 'brands' => $model->products()->exists(),
            'units' => $model->products()->exists() || $model->conversions()->exists(),
        };
        if ($entity === 'categories' && $model->children()->exists()) {
            $used = true;
        }
        if ($used) {
            return back()->withErrors(['catalog' => 'This reference is in use. Deactivate it to preserve linked business records.']);
        }
        $model->delete();

        return back()->with('success', 'Catalog reference deleted.');
    }

    private function model(string $entity): string
    {
        return match ($entity) {
            'categories' => Category::class,
            'brands' => Brand::class,
            'units' => Unit::class,
            default => abort(404),
        };
    }
}
