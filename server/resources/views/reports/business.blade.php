@extends('layouts.app')
@section('title', 'Business reports | Atlantic Management')
@section('content')
<div class="crud-container space-y-5">
    <header class="crud-page-header"><div><p class="eyebrow">Atlantic business operations</p><h1>Business reports</h1><p>Filtered database reports with PDF and Excel exports. Financial totals use the base currency.</p></div></header>
    <nav class="crud-card flex flex-wrap gap-3 p-4" aria-label="Report types">
        @foreach(['sales'=>'Sales','purchases'=>'Purchases','inventory'=>'Inventory','expenses'=>'Expenses','customer-balances'=>'Customer balances','supplier-balances'=>'Supplier balances','profit'=>'Profit'] as $slug=>$label)<a @if($type === $slug) aria-current="page" @endif href="{{ route('business.reports.index', ['type'=>$slug]) }}">{{ $label }}</a>@endforeach
    </nav>
    <section class="crud-card p-5">
        <form class="flex flex-wrap items-end gap-3" method="GET">
            <label>From<input class="form-control" type="date" name="from" value="{{ request('from', now()->startOfMonth()->toDateString()) }}"></label>
            <label>To<input class="form-control" type="date" name="to" value="{{ request('to', now()->toDateString()) }}"></label>
            <label>Search<input class="form-control" type="search" name="search" value="{{ request('search') }}"></label>
            <button class="button" type="submit">Apply filters</button>
            <a class="button-secondary" href="{{ route('business.reports.pdf', ['type'=>$type] + request()->query()) }}">Download PDF</a>
            <a class="button-secondary" href="{{ route('business.reports.excel', ['type'=>$type] + request()->query()) }}">Download Excel</a>
        </form>
    </section>
    <section class="crud-card p-5"><h2 class="text-xl font-semibold">{{ Str::headline($type) }}</h2>
        <div class="crud-table-wrap mt-4"><table class="crud-table"><thead><tr>@foreach(array_keys($rows[0] ?? ['Report'=>'No matching data']) as $column)<th>{{ $column }}</th>@endforeach</tr></thead><tbody>
            @forelse($rows as $row)<tr>@foreach($row as $value)<td>{{ is_numeric($value) ? number_format((float)$value, 2) : $value }}</td>@endforeach</tr>@empty<tr><td colspan="8">No records match the selected date range and search.</td></tr>@endforelse
        </tbody><tfoot><tr><th>Totals</th>@foreach($totals as $value)<td>{{ number_format((float)$value, 2) }}</td>@endforeach</tr></tfoot></table></div>
    </section>
</div>
@endsection
