@extends('layouts.app')
@section('title', __('ui.edit_product').' | Atlantic Oil')
@section('content')
<div class="crud-container space-y-5"><div class="crud-card crud-form-card"><h1>{{ __('ui.edit_product') }}</h1><p>{{ __('ui.update_product_details') }}</p>
@if(session('success'))<div class="crud-alert crud-alert--success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="crud-alert crud-alert--error" role="alert">Please review the highlighted fields.</div>@endif
<form class="crud-form" action="{{ route('products.update', $product) }}" method="POST">@csrf @method('PUT')
    <div class="form-field"><label for="sku">SKU</label><input id="sku" name="sku" value="{{ old('sku', $product->sku) }}" required maxlength="80">@error('sku')<p class="field-error">{{ $message }}</p>@enderror</div>
    <div class="form-field"><label for="name">{{ __('ui.name') }}</label><input id="name" name="name" value="{{ old('name', $product->name) }}" required maxlength="255">@error('name')<p class="field-error">{{ $message }}</p>@enderror</div>
    <div class="form-field"><label for="category_id">{{ __('ui.category') }}</label><select id="category_id" name="category_id" required>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->name }}</option>@endforeach</select>@error('category_id')<p class="field-error">{{ $message }}</p>@enderror</div>
    <div class="form-field"><label for="brand_id">Brand</label><select id="brand_id" name="brand_id"><option value="">No brand</option>@foreach($brands as $brand)<option value="{{ $brand->id }}" @selected(old('brand_id', $product->brand_id) == $brand->id)>{{ $brand->name }}</option>@endforeach</select>@error('brand_id')<p class="field-error">{{ $message }}</p>@enderror</div>
    <div class="form-field"><label for="base_unit_id">Base unit</label><select id="base_unit_id" name="base_unit_id" required>@foreach($units as $unit)<option value="{{ $unit->id }}" @selected(old('base_unit_id', $product->base_unit_id) == $unit->id)>{{ $unit->name }} ({{ $unit->code }})</option>@endforeach</select>@error('base_unit_id')<p class="field-error">{{ $message }}</p>@enderror</div>
    <div class="form-field"><label for="description">Description</label><textarea id="description" name="description">{{ old('description', $product->description) }}</textarea>@error('description')<p class="field-error">{{ $message }}</p>@enderror</div>
    <div class="form-field"><label for="reorder_level">Reorder level</label><input id="reorder_level" type="number" min="0" step="0.001" name="reorder_level" value="{{ old('reorder_level', $product->reorder_level) }}" required>@error('reorder_level')<p class="field-error">{{ $message }}</p>@enderror</div>
    <div class="form-field"><label for="default_purchase_cost">Default purchase cost (AFN)</label><input id="default_purchase_cost" type="number" min="0" step="0.01" name="default_purchase_cost" value="{{ old('default_purchase_cost', $product->default_purchase_cost) }}" required>@error('default_purchase_cost')<p class="field-error">{{ $message }}</p>@enderror</div>
    <div class="form-field"><label for="default_sale_price">Default sale price (AFN)</label><input id="default_sale_price" type="number" min="0" step="0.01" name="default_sale_price" value="{{ old('default_sale_price', $product->default_sale_price) }}" required>@error('default_sale_price')<p class="field-error">{{ $message }}</p>@enderror</div>
    <label><input type="checkbox" name="expiry_tracked" value="1" @checked(old('expiry_tracked', $product->expiry_tracked))> Track batch expiry dates</label>
    <label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))> Active in public catalog</label>
    <div class="form-actions"><a class="button-secondary" href="{{ route('products.index') }}">{{ __('ui.cancel') }}</a><button class="button" type="submit">{{ __('ui.save_product_changes') }}</button></div>
</form></div>
<section class="crud-card crud-form-card"><h2 class="text-xl font-semibold">Unit conversions</h2><p>Conversion factor expresses how many base units are in one selected unit.</p>
    <form class="crud-form" method="POST" action="{{ route('products.conversions.store', $product) }}">@csrf
        <div class="form-field"><label for="new-unit">Unit</label><select id="new-unit" name="unit_id" required>@foreach($units->where('id','!=',$product->base_unit_id) as $unit)<option value="{{ $unit->id }}">{{ $unit->name }} ({{ $unit->code }})</option>@endforeach</select></div>
        <div class="form-field"><label for="new-factor">Base units per unit</label><input id="new-factor" type="number" name="conversion_factor" min="0.000001" step="0.000001" required></div>
        <label><input type="checkbox" name="purchase_enabled" value="1" checked> Enabled for purchases</label><label><input type="checkbox" name="sale_enabled" value="1" checked> Enabled for sales</label>
        <button class="button" type="submit">Add conversion</button>
    </form>
    @forelse($product->conversions as $conversion)<form class="crud-form mt-4 border-t pt-4" method="POST" action="{{ route('products.conversions.update', [$product,$conversion]) }}">@csrf @method('PUT')
        <label>Unit<select name="unit_id" required>@foreach($units->where('id','!=',$product->base_unit_id) as $unit)<option value="{{ $unit->id }}" @selected($conversion->unit_id===$unit->id)>{{ $unit->name }} ({{ $unit->code }})</option>@endforeach</select></label>
        <label>Base units per unit<input type="number" name="conversion_factor" min="0.000001" step="0.000001" value="{{ $conversion->conversion_factor }}" required></label>
        <input type="hidden" name="purchase_enabled" value="0"><label><input type="checkbox" name="purchase_enabled" value="1" @checked($conversion->purchase_enabled)> Purchases</label>
        <input type="hidden" name="sale_enabled" value="0"><label><input type="checkbox" name="sale_enabled" value="1" @checked($conversion->sale_enabled)> Sales</label>
        <button class="button-secondary" type="submit">Save conversion</button>
    </form><form class="mt-2" method="POST" action="{{ route('products.conversions.destroy', [$product,$conversion]) }}">@csrf @method('DELETE')<button class="button-secondary" type="submit">Remove conversion</button></form>@empty<p class="mt-3">No alternate units configured.</p>@endforelse
</section></div>
@endsection
