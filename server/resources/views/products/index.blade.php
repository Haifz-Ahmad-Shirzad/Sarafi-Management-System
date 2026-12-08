@extends('layouts.app')
@section('title', __('ui.products').' | Atlantic Oil')
@section('content')
<div class="crud-container">
    <header class="crud-page-header"><div><h1>{{ __('ui.products') }}</h1><p>{{ __('ui.catalogue_manage') }}</p></div>@can('create', App\Models\Product::class)<a class="button" href="{{ route('products.create') }}">{{ __('ui.add_product') }}</a>@endcan</header>
    @if(session('success'))<div class="crud-alert crud-alert--success" role="status">{{ session('success') }}</div>@endif
    <div class="crud-card"><div class="crud-table-wrap"><table class="crud-table"><thead><tr><th>{{ __('ui.name') }}</th><th>{{ __('ui.category') }}</th><th>Brand</th><th>SKU</th><th>Price</th><th>{{ __('ui.actions') }}</th></tr></thead><tbody>
        @forelse($products as $product)
            <tr><td class="crud-table__primary">{{ $product->name }}</td><td>{{ $product->category->name }}</td><td>{{ $product->brand?->name ?? '—' }}</td><td>{{ $product->sku }}</td><td>{{ number_format((float) $product->default_sale_price, 2) }} AFN</td><td><div class="crud-actions"><a class="action-link" href="{{ route('products.show', $product) }}">{{ __('ui.view') }}</a>@can('update', $product)<a class="action-link" href="{{ route('products.edit', $product) }}">{{ __('ui.edit') }}</a><form action="{{ route('products.destroy', $product) }}" method="POST">@csrf @method('DELETE')<button class="action-button action-button--danger" type="submit">{{ __('ui.delete') }}</button></form>@endcan</div></td></tr>
        @empty
            <tr><td colspan="6"><div class="crud-empty"><h2>{{ __('ui.catalogue_ready') }}</h2><p>{{ __('ui.add_first_product') }}</p>@can('create', App\Models\Product::class)<a class="button" href="{{ route('products.create') }}">{{ __('ui.add_first') }}</a>@endcan</div></td></tr>
        @endforelse
        </tbody></table></div></div>
</div>
@endsection