@extends('layouts.app')
@section('title', ($kind==='sales'?'Sales':'Purchase').' returns | Atlantic Management')
@section('content')
<div class="crud-container space-y-5">
    <header class="crud-page-header"><div><p class="eyebrow">Atlantic business operations</p><h1>{{ ucfirst($kind) }} returns</h1><p>Returns create financial credit notes, preserve batch history, and update weighted-average inventory atomically.</p></div></header>
    @if(session('success'))<div class="crud-alert crud-alert--success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="crud-alert crud-alert--error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <nav class="crud-card flex gap-4 p-4"><a href="{{ route('business.returns.sales.index') }}">Sales returns</a><a href="{{ route('business.returns.purchases.index') }}">Purchase returns</a></nav>
    <section class="crud-card p-5"><h2 class="text-xl font-semibold">Record {{ $kind==='sales'?'customer':'supplier' }} return</h2>
        <form class="mt-4 space-y-4" method="POST" action="{{ route('business.returns.'.$kind.'.store') }}">@csrf
            <div class="grid gap-3 md:grid-cols-3"><label>{{ $kind==='sales'?'Sales invoice':'Purchase invoice' }}<select class="form-control" name="{{ $kind==='sales'?'sale_id':'purchase_id' }}" required>@foreach($invoices as $invoice)<option value="{{ $invoice->id }}">{{ $kind==='sales'?$invoice->sale_number:$invoice->purchase_number }} · {{ $kind==='sales'?($invoice->customer?->name??'Walk-in'):$invoice->supplier->name }} · {{ $invoice->currency_code }} {{ number_format((float)$invoice->total_amount,2) }}</option>@endforeach</select></label><label>Return date<input class="form-control" type="date" name="return_date" value="{{ today()->toDateString() }}" required></label><label>Reason<input class="form-control" name="reason" maxlength="2000" required></label></div>
            <div x-data="{lines:[0]}" class="space-y-3"><template x-for="(line,index) in lines" :key="line"><div class="grid gap-3 md:grid-cols-4">
                @if($kind==='sales')<label>Sale item<select class="form-control" :name="`items[${index}][sale_item_id]`" required>@foreach($invoices as $invoice)@foreach($invoice->items as $item)<option value="{{ $item->id }}">{{ $invoice->sale_number }} · {{ $item->product->sku }} · {{ $item->quantity }}</option>@endforeach @endforeach</select></label>@else<label>Purchase item<select class="form-control" :name="`items[${index}][purchase_item_id]`" required>@foreach($invoices as $invoice)@foreach($invoice->items as $item)<option value="{{ $item->id }}">{{ $invoice->purchase_number }} · {{ $item->product->sku }} · {{ $item->quantity }}</option>@endforeach @endforeach</select></label>@endif
                <label>Batch<select class="form-control" :name="`items[${index}][product_batch_id]`" required>@foreach($batches as $batch)<option value="{{ $batch->id }}">{{ $batch->product->sku }} · {{ $batch->batch_number }}</option>@endforeach</select></label>
                <label>Quantity<input class="form-control" type="number" min="0.001" step="0.001" :name="`items[${index}][quantity]`" required></label>
                @if($kind==='sales')<label class="flex items-center gap-2"><input type="checkbox" :name="`items[${index}][restockable]`" value="1"> Return to sellable stock (leave unchecked to quarantine)</label>@endif
            </div></template><button class="button-secondary" type="button" @click="lines.push(Date.now())">Add line</button></div>
            <button class="button" type="submit">Post return</button>
        </form>
    </section>
    <section class="crud-card p-5"><form class="mb-4 flex gap-3" method="GET"><label class="sr-only" for="search">Search returns</label><input class="form-control max-w-md" id="search" type="search" name="search" value="{{ request('search') }}"><button class="button-secondary">Search</button></form>
        <div class="crud-table-wrap"><table class="crud-table"><thead><tr><th>Return</th><th>Invoice</th><th>Party</th><th>Date</th><th>Total</th><th>Status</th></tr></thead><tbody>
        @forelse($records as $record)<tr><td>{{ $record->return_number }}</td><td>{{ $kind==='sales'?$record->sale->sale_number:$record->purchase->purchase_number }}</td><td>{{ $kind==='sales'?($record->sale->customer?->name??'Walk-in'):$record->purchase->supplier->name }}</td><td>{{ $record->return_date->toDateString() }}</td><td>{{ $kind==='sales'?$record->sale->currency_code:$record->purchase->currency_code }} {{ number_format((float)$record->total_amount,2) }}</td><td>{{ ucfirst($record->status) }}</td></tr>@empty<tr><td colspan="6">No returns found.</td></tr>@endforelse
        </tbody></table></div>{{ $records->links() }}
    </section>
</div>
@endsection
