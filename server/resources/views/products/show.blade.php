@extends('layouts.app')
@section('title', $product->name.' | Atlantic Oil')
@section('content')
<div class="crud-container"><article class="crud-card crud-detail-card">
    <h1>{{ $product->name }}</h1>
    @if($product->description)<p>{{ $product->description }}</p>@endif
    <dl class="crud-detail-grid"><div class="crud-detail"><dt>{{ __('ui.category') }}</dt><dd>{{ $product->category->name }}</dd></div><div class="crud-detail"><dt>Brand</dt><dd>{{ $product->brand?->name ?? '—' }}</dd></div><div class="crud-detail"><dt>SKU</dt><dd>{{ $product->sku }}</dd></div><div class="crud-detail"><dt>Unit</dt><dd>{{ $product->baseUnit->name }}</dd></div><div class="crud-detail"><dt>Price</dt><dd>{{ number_format((float) $product->default_sale_price, 2) }} AFN</dd></div></dl>
    <div class="form-actions"><a class="button-secondary" href="{{ route('products.index') }}">{{ __('ui.back_products') }}</a>@can('update', $product)<a class="button" href="{{ route('products.edit', $product) }}">{{ __('ui.edit_product_action') }}</a>@endcan</div>
</article></div>
@endsection