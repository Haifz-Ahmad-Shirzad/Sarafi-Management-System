@extends('layouts.app')
@section('title', ucfirst($section).' | Atlantic Management')
@section('content')
<div class="crud-container">
    <header class="crud-page-header"><div><p class="eyebrow">Atlantic business operations</p><h1>{{ ucfirst($section) }}</h1><p>Manage records, search results and related business activity.</p></div></header>
    @if(session('success'))<div class="crud-alert crud-alert--success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="crud-alert crud-alert--error" role="alert"><strong>Review the submitted fields.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <nav class="crud-card flex flex-wrap gap-3 p-4" aria-label="Business workflows">
        @can('imports.view')<a @if($section === 'imports') aria-current="page" @endif href="{{ route('business.imports.index') }}">Imports</a><a @if($section === 'shipments') aria-current="page" @endif href="{{ route('business.shipments.index') }}">Shipments</a><a @if($section === 'receipts') aria-current="page" @endif href="{{ route('business.receipts.index') }}">Goods receipts</a>@endcan
        @can('imports.view')<a @if($section === 'landed-costs') aria-current="page" @endif href="{{ route('business.landed-costs.index') }}">Landed costs</a>@endcan
        @can('sales.view')<a @if($section === 'sales') aria-current="page" @endif href="{{ route('business.sales.index') }}">Sales</a>@endcan
        @can('inventory.view')<a @if($section === 'inventory') aria-current="page" @endif href="{{ route('business.inventory.index') }}">Inventory</a>@endcan
        @can('finance.view')<a @if($section === 'payments') aria-current="page" @endif href="{{ route('business.payments.index') }}">Payments</a><a @if($section === 'expenses') aria-current="page" @endif href="{{ route('business.expenses.index') }}">Expenses</a>@endcan
    </nav>

    @if($section === 'shipments' && auth()->user()->can('imports.manage'))
        <section class="crud-card p-6">
            <h2 class="text-xl font-semibold">Record customs clearance activity</h2>
            <form class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-3" method="POST" action="{{ route('business.customs.store') }}">@csrf
                <label>Shipment<select class="form-control" name="shipment_id" required>@foreach($records as $shipment)<option value="{{ $shipment->id }}">{{ $shipment->shipment_number }} · {{ $shipment->origin }} → {{ $shipment->destination }}</option>@endforeach</select></label>
                <label>Customs record number<input class="form-control" name="record_number" maxlength="255" required></label>
                <label>Customs office<input class="form-control" name="customs_office" maxlength="255"></label>
                <label>Submitted at<input class="form-control" type="datetime-local" name="submitted_at"></label>
                <label>Status<select class="form-control" name="status" required><option value="pending">Pending</option><option value="held">Held</option><option value="cleared">Cleared</option><option value="rejected">Rejected</option></select></label>
                <label>Cleared at<input class="form-control" type="datetime-local" name="cleared_at"></label>
                <label>Duty amount<input class="form-control" type="number" min="0" step="0.01" name="duty_amount" value="0" required></label>
                <label>Currency<select class="form-control" name="currency_code" required>@foreach($currencies as $currency)<option value="{{ $currency->code }}" @selected($currency->is_base_currency)>{{ $currency->code }}</option>@endforeach</select></label>
                <label>Rate to base<input class="form-control" type="number" min="0.00000001" step="0.00000001" name="exchange_rate_to_base" value="1" required></label>
                <label>Document reference<input class="form-control" name="document_reference" maxlength="255"></label>
                <label class="md:col-span-2">Notes<textarea class="form-control" name="notes" rows="2"></textarea></label>
                <button class="button md:col-span-3" type="submit">Save customs record</button>
            </form>
        </section>
    @endif

    @if($section === 'landed-costs' && auth()->user()->can('imports.manage'))
        <section class="crud-card p-6">
            <h2 class="text-xl font-semibold">Record shipment expense</h2>
            <form class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-3" method="POST" action="{{ route('business.landed-costs.store') }}">@csrf
                <label>Shipment<select class="form-control" name="shipment_id" required>@foreach($shipments as $shipment)<option value="{{ $shipment->id }}">{{ $shipment->shipment_number }} · {{ $shipment->importOrder->supplier->name }}</option>@endforeach</select></label>
                <label>Expense type<select class="form-control" name="expense_type" required>@foreach(['freight','insurance','customs','handling','transport','other'] as $type)<option value="{{ $type }}">{{ ucfirst($type) }}</option>@endforeach</select></label>
                <label>Description<input class="form-control" name="description" maxlength="255" required></label>
                <label>Provider (optional)<select class="form-control" name="provider_supplier_id"><option value="">Not specified</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id }}">{{ $supplier->name }}</option>@endforeach</select></label>
                <label>Invoice reference<input class="form-control" name="invoice_reference"></label>
                <label>Currency<select class="form-control" name="currency_code" required>@foreach($currencies as $currency)<option value="{{ $currency->code }}" @selected($currency->is_base_currency)>{{ $currency->code }}</option>@endforeach</select></label>
            <label>Amount<input class="form-control" type="number" name="amount" min="0.01" step="0.01" required></label>
                <label>Rate to base<input class="form-control" type="number" name="exchange_rate_to_base" min="0.00000001" step="0.00000001" value="1" required></label>
                <label>Allocation method<select class="form-control" name="allocation_method"><option value="value">Goods value</option><option value="quantity">Quantity</option><option value="weight">Weight</option><option value="manual">Manual</option></select></label>
                <label class="flex items-center gap-2"><input type="checkbox" name="capitalizable" value="1" checked> Add this cost to inventory value</label>
                <button class="button md:col-span-3" type="submit">Record shipment expense</button>
            </form>
        </section>
    @endif

    @if(in_array($section, ['imports','shipments','receipts','sales'], true) && auth()->user()->can($section === 'sales' ? 'sales.manage' : 'imports.manage'))
        <section class="crud-card p-6">
            <h2 class="text-xl font-semibold">@switch($section)@case('imports')New import order @break @case('shipments')Record shipment @break @case('receipts')Receive shipment @break @case('sales')Post sale @break @endswitch</h2>
            <form class="mt-5 space-y-4" method="POST" action="{{ route('business.'.$section.'.store') }}">@csrf
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                @if($section === 'imports')
                    <label>Supplier<select class="form-control" name="supplier_id" required>@foreach($suppliers as $supplier)<option value="{{ $supplier->id }}">{{ $supplier->supplier_code }} · {{ $supplier->name }}</option>@endforeach</select></label>
                    <label>Order date<input class="form-control" type="date" name="ordered_at" value="{{ old('ordered_at', today()->toDateString()) }}" required></label>
                    <label>Currency<select class="form-control" name="currency_code" required>@foreach($currencies as $currency)<option value="{{ $currency->code }}" @selected($currency->is_base_currency)>{{ $currency->code }} · {{ $currency->name }}</option>@endforeach</select></label>
                    <label>Exchange rate to base<input class="form-control" type="number" name="exchange_rate_to_base" step="0.00000001" min="0.00000001" value="{{ old('exchange_rate_to_base', 1) }}" required></label>
                @elseif($section === 'shipments')
                    <label>Import order<select class="form-control" name="import_order_id" required>@foreach($imports as $order)<option value="{{ $order->id }}">{{ $order->order_number }} · {{ $order->supplier->name }}</option>@endforeach</select></label>
                    <label>Carrier<input class="form-control" name="carrier" maxlength="255"></label><label>Tracking number<input class="form-control" name="tracking_number" maxlength="255"></label>
                    <label>Container number<input class="form-control" name="container_number" maxlength="255"></label><label>Origin<input class="form-control" name="origin" required maxlength="255"></label><label>Destination<input class="form-control" name="destination" required maxlength="255"></label>
                    <label>Shipped at<input class="form-control" type="datetime-local" name="shipped_at"></label><label>Estimated arrival<input class="form-control" type="datetime-local" name="estimated_arrival_at"></label>
                @elseif($section === 'receipts')
                    <label>Shipment<select class="form-control" name="shipment_id" required>@foreach($shipments as $shipment)<option value="{{ $shipment->id }}">{{ $shipment->shipment_number }} · {{ $shipment->origin }} → {{ $shipment->destination }}</option>@endforeach</select></label>
                    <label>Warehouse<select class="form-control" name="warehouse_id" required>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>@endforeach</select></label>
                    <label>Received at<input class="form-control" type="datetime-local" name="received_at"></label>
                @else
                    <label>Customer (optional for counter sale)<select class="form-control" name="customer_id"><option value="">Walk-in customer</option>@foreach($customers as $customer)<option value="{{ $customer->id }}">{{ $customer->customer_code }} · {{ $customer->name }}</option>@endforeach</select></label>
                    <label>Warehouse<select class="form-control" name="warehouse_id" required>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>@endforeach</select></label>
                    <label>Sale date<input class="form-control" type="date" name="document_date" value="{{ today()->toDateString() }}" required></label>
                    <label>Currency<select class="form-control" name="currency_code" required>@foreach($currencies as $currency)<option value="{{ $currency->code }}" @selected($currency->is_base_currency)>{{ $currency->code }}</option>@endforeach</select></label>
                    <label>Exchange rate to base<input class="form-control" type="number" name="exchange_rate_to_base" step="0.00000001" min="0.00000001" value="1" required></label>
                @endif
                </div>
                @if($section === 'imports')
                    <div x-data="{ lines: [0] }" class="space-y-3"><h3 class="font-medium">Import lines</h3><template x-for="(line,index) in lines" :key="line"><div class="grid grid-cols-1 gap-3 md:grid-cols-4">
                        <label>Product<select class="form-control" :name="`items[${index}][product_id]`" required><option value="">Choose product</option>@foreach($products as $product)<option value="{{ $product->id }}">{{ $product->sku }} · {{ $product->name }}</option>@endforeach</select></label>
                        <label>Unit<select class="form-control" :name="`items[${index}][unit_id]`" required>@foreach($units as $unit)<option value="{{ $unit->id }}">{{ $unit->name }} ({{ $unit->code }})</option>@endforeach</select></label>
                        <label>Quantity<input class="form-control" type="number" min="0.001" step="0.001" :name="`items[${index}][quantity]`" required></label>
                        <label>Unit price<input class="form-control" type="number" min="0" step="0.01" :name="`items[${index}][unit_price]`" required></label>
                    </div></template><button class="button-secondary" type="button" @click="lines.push(Date.now())">Add product line</button></div>
                @elseif($section === 'shipments')
                    <div x-data="{ lines: [0] }" class="space-y-3"><h3 class="font-medium">Shipment lines</h3><template x-for="(line,index) in lines" :key="line"><div class="grid grid-cols-1 gap-3 md:grid-cols-2"><label>Import order item<select class="form-control" :name="`items[${index}][import_order_item_id]`" required>@foreach($imports as $order)@foreach($order->items as $item)<option value="{{ $item->id }}">{{ $order->order_number }} · {{ $item->product->name }} · {{ $item->ordered_quantity }} {{ $item->product->baseUnit->code }}</option>@endforeach @endforeach</select></label><label>Shipped quantity<input class="form-control" type="number" min="0.001" step="0.001" :name="`items[${index}][quantity]`" required></label></div></template><button class="button-secondary" type="button" @click="lines.push(Date.now())">Add shipment line</button></div>
                @elseif($section === 'receipts')
                    <div x-data="{ lines: [0] }" class="space-y-3"><h3 class="font-medium">Inspection lines</h3><template x-for="(line,index) in lines" :key="line"><div class="grid grid-cols-1 gap-3 md:grid-cols-4">
                        <label>Shipment item<select class="form-control" :name="`items[${index}][shipment_item_id]`" required>@foreach($shipments as $shipment)@foreach($shipment->items as $item)<option value="{{ $item->id }}">{{ $shipment->shipment_number }} · {{ $item->importOrderItem->product->name }} ({{ $item->shipped_quantity }})</option>@endforeach @endforeach</select></label>
                        <label>Received<input class="form-control" type="number" min="0" step="0.001" :name="`items[${index}][quantity_received]`" required></label><label>Accepted<input class="form-control" type="number" min="0" step="0.001" :name="`items[${index}][quantity_accepted]`" required></label>
                        <label>Damaged<input class="form-control" type="number" min="0" step="0.001" :name="`items[${index}][quantity_damaged]`" value="0"></label><label>Rejected<input class="form-control" type="number" min="0" step="0.001" :name="`items[${index}][quantity_rejected]`" value="0"></label>
                        <label>Batch number<input class="form-control" :name="`items[${index}][batch_number]`"></label><label>Manufactured<input class="form-control" type="date" :name="`items[${index}][manufacturing_date]`"></label><label>Expires<input class="form-control" type="date" :name="`items[${index}][expiry_date]`"></label>
                        <label>Rejection reason<input class="form-control" :name="`items[${index}][rejection_reason]`"></label></div></template><button class="button-secondary" type="button" @click="lines.push(Date.now())">Add inspection line</button></div>
                @elseif($section === 'sales')
                    <div x-data="{ lines: [0] }" class="space-y-3"><h3 class="font-medium">Sale lines</h3><template x-for="(line,index) in lines" :key="line"><div class="grid grid-cols-1 gap-3 md:grid-cols-4">
                        <label>Product<select class="form-control" :name="`items[${index}][product_id]`" required>@foreach($products as $product)<option value="{{ $product->id }}">{{ $product->sku }} · {{ $product->name }}</option>@endforeach</select></label><label>Unit<select class="form-control" :name="`items[${index}][unit_id]`" required>@foreach($units as $unit)<option value="{{ $unit->id }}">{{ $unit->name }} ({{ $unit->code }})</option>@endforeach</select></label>
                        <label>Quantity<input class="form-control" type="number" min="0.001" step="0.001" :name="`items[${index}][quantity]`" required></label><label>Unit price<input class="form-control" type="number" min="0" step="0.01" :name="`items[${index}][unit_price]`" required></label><label>Line discount<input class="form-control" type="number" min="0" step="0.01" :name="`items[${index}][discount_amount]`" value="0"></label>
                    </div></template><button class="button-secondary" type="button" @click="lines.push(Date.now())">Add sale line</button></div>
                @endif
                <label>Notes<textarea class="form-control" name="notes" rows="2"></textarea></label>
                <button class="button" type="submit">@if($section === 'sales')Post sale and issue stock @elseif($section === 'receipts')Save inspection @else Save {{ Str::singular($section) }} @endif</button>
            </form>
        </section>
    @endif

    @if($section === 'payments' && auth()->user()->can('finance.manage'))
        <section class="grid grid-cols-1 gap-5 xl:grid-cols-2">
            @foreach(['customer','supplier'] as $partyType)
                <div class="crud-card p-6"><h2 class="text-xl font-semibold">Record {{ $partyType }} payment</h2><form class="mt-4 space-y-3" method="POST" action="{{ route('business.payments.'.$partyType.'.store') }}">@csrf
                    <label>{{ ucfirst($partyType) }}<select class="form-control" name="{{ $partyType }}_id" required>@foreach($partyType === 'customer' ? $customers : $suppliers as $party)<option value="{{ $party->id }}">{{ $party->name }}</option>@endforeach</select></label>
                    <div class="grid grid-cols-2 gap-3"><label>Amount<input class="form-control" type="number" name="amount" min="0.01" step="0.01" required></label><label>Currency<select class="form-control" name="currency_code">@foreach($currencies as $currency)<option value="{{ $currency->code }}" @selected($currency->is_base_currency)>{{ $currency->code }}</option>@endforeach</select></label></div>
                    <div class="grid grid-cols-2 gap-3"><label>Rate to base<input class="form-control" type="number" name="exchange_rate_to_base" step="0.00000001" min="0.00000001" value="1" required></label><label>Method<select class="form-control" name="payment_method"><option>cash</option><option>bank_transfer</option><option>card</option><option>other</option></select></label></div>
                    <label>External reference<input class="form-control" name="external_reference"></label>
                    <div x-data="{ lines: [0] }" class="space-y-2"><h3 class="font-medium">Invoice allocations (optional; remaining amount stays unallocated)</h3><template x-for="(line,index) in lines" :key="line"><div class="grid grid-cols-2 gap-2"><label>Invoice<select class="form-control" :name="`allocations[${index}][invoice_id]`"><option value="">Unallocated</option>@foreach($partyType === 'customer' ? $sales : $purchases as $invoice)<option value="{{ $invoice->id }}">{{ $partyType === 'customer' ? $invoice->sale_number : $invoice->purchase_number }} · {{ $invoice->currency_code }} {{ number_format((float)$invoice->total_amount,2) }}</option>@endforeach</select></label><label>Allocate amount<input class="form-control" type="number" min="0.01" step="0.01" :name="`allocations[${index}][amount]`"></label></div></template><button class="button-secondary" type="button" @click="lines.push(Date.now())">Add another invoice</button></div>
                    <button class="button" type="submit">Record payment</button>
                </form></div>
            @endforeach
        </section>
    @endif

    @if($section === 'expenses' && auth()->user()->can('finance.manage'))
        <section class="crud-card p-6"><h2 class="text-xl font-semibold">Record business expense</h2><form class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-3" method="POST" action="{{ route('business.expenses.store') }}">@csrf
            <label>Category<select class="form-control" name="expense_category_id" required>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></label><label>Date<input class="form-control" type="date" name="expense_date" value="{{ today()->toDateString() }}" required></label><label>Description<input class="form-control" name="description" required maxlength="2000"></label>
            <label>Amount<input class="form-control" type="number" name="amount" step="0.01" min="0.01" required></label><label>Currency<select class="form-control" name="currency_code">@foreach($currencies as $currency)<option value="{{ $currency->code }}" @selected($currency->is_base_currency)>{{ $currency->code }}</option>@endforeach</select></label><label>Rate to base<input class="form-control" type="number" name="exchange_rate_to_base" step="0.00000001" min="0.00000001" value="1" required></label>
            <label>Amount paid now<input class="form-control" type="number" name="paid_amount" step="0.01" min="0" value="0"></label><label>Payment method<select class="form-control" name="payment_method"><option value="">Not paid yet</option><option>cash</option><option>bank_transfer</option><option>card</option><option>other</option></select></label><label>Payment reference<input class="form-control" name="external_reference"></label>
            <label class="md:col-span-3">Notes<textarea class="form-control" name="notes" rows="2"></textarea></label><button class="button md:col-span-3" type="submit">Save expense</button>
        </form></section>
    @endif

    @if($section === 'inventory' && isset($lowStock))
        <section class="crud-card p-6"><h2 class="text-xl font-semibold">Low stock</h2><div class="crud-table-wrap"><table class="crud-table"><thead><tr><th>SKU</th><th>Product</th><th>Reorder level</th></tr></thead><tbody>@forelse($lowStock as $product)<tr><td>{{ $product->sku }}</td><td>{{ $product->name }}</td><td>{{ $product->reorder_level }}</td></tr>@empty<tr><td colspan="3">No products are below their reorder threshold.</td></tr>@endforelse</tbody></table></div></section>
        <section class="crud-card p-6"><h2 class="text-xl font-semibold">Quarantined stock</h2><div class="crud-table-wrap"><table class="crud-table"><thead><tr><th>Product</th><th>Batch</th><th>Warehouse</th><th>Quantity</th><th>Disposition</th></tr></thead><tbody>@forelse($quarantine as $balance)<tr><td>{{ $balance->productBatch->product->name }}</td><td>{{ $balance->productBatch->batch_number }}</td><td>{{ $balance->warehouse->name }}</td><td>{{ $balance->quantity_quarantined }} {{ $balance->productBatch->product->baseUnit->code }}</td><td>@if(auth()->user()->can('inventory.manage'))<div class="flex flex-wrap gap-2"><form method="POST" action="{{ route('business.quarantine.release',$balance->product_batch_id) }}">@csrf<input type="hidden" name="warehouse_id" value="{{ $balance->warehouse_id }}"><input class="form-control w-24" type="number" name="quantity" min="0.001" max="{{ $balance->quantity_quarantined }}" step="0.001" placeholder="Qty" required><input class="form-control w-24" type="number" name="unit_cost" min="0.01" step="0.01" placeholder="Unit cost" required><input class="form-control w-40" name="reason" placeholder="Release reason" required><button class="button-secondary">Release</button></form><form method="POST" action="{{ route('business.quarantine.discard',$balance->product_batch_id) }}">@csrf<input type="hidden" name="warehouse_id" value="{{ $balance->warehouse_id }}"><input type="hidden" name="unit_cost" value=""><input class="form-control w-24" type="number" name="quantity" min="0.001" max="{{ $balance->quantity_quarantined }}" step="0.001" placeholder="Qty" required><input class="form-control w-40" name="reason" placeholder="Disposal reason" required><button class="button-secondary">Dispose</button></form></div>@else—@endif</td></tr>@empty<tr><td colspan="5">No quarantined stock.</td></tr>@endforelse</tbody></table></div></section>
    @endif

    <section class="crud-card p-6"><form class="mb-4 flex flex-wrap gap-3" method="GET"><label class="sr-only" for="search">Search {{ $section }}</label><input class="form-control max-w-md" id="search" name="search" value="{{ request('search') }}" placeholder="Search {{ $section }}">
        @php($sortOptions = match($section) { 'imports' => ['date'=>'Date','number'=>'Order number','status'=>'Status'], 'shipments' => ['date'=>'Date','number'=>'Shipment number','status'=>'Status'], 'receipts' => ['date'=>'Received','number'=>'Receipt number','status'=>'Status'], 'landed-costs' => ['date'=>'Date','type'=>'Expense type','amount'=>'Amount','status'=>'Status'], 'sales' => ['date'=>'Date','number'=>'Invoice number','total'=>'Total','status'=>'Status'], 'payments' => ['date'=>'Paid at','number'=>'Payment number','amount'=>'Amount','type'=>'Payment type'], 'expenses' => ['date'=>'Date','number'=>'Expense number','amount'=>'Amount','status'=>'Status'], 'inventory' => ['name'=>'Product','sku'=>'SKU','quantity'=>'Quantity','value'=>'Inventory value'], default => [] })
        @if($sortOptions !== [])<label>Sort by<select class="form-control" name="sort">@foreach($sortOptions as $key=>$label)<option value="{{ $key }}" @selected(request('sort', array_key_first($sortOptions))===$key)>{{ $label }}</option>@endforeach</select></label><label>Direction<select class="form-control" name="direction"><option value="desc" @selected(request('direction','desc')==='desc')>Descending</option><option value="asc" @selected(request('direction')==='asc')>Ascending</option></select></label>@endif
        @if($section === 'sales')
            <label>Status
                <select class="form-control" name="status">
                    <option value="">All statuses</option>
                    @foreach(['draft', 'posted'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        <button class="button-secondary" type="submit">Apply</button></form>
        <div class="crud-table-wrap"><table class="crud-table"><thead><tr>@if($section === 'imports')<th>Order</th><th>Supplier</th><th>Date</th><th>Status</th><th>Lines</th>@elseif($section === 'shipments')<th>Shipment</th><th>Import order</th><th>Route</th><th>Tracking</th><th>Status</th><th>Customs records</th>@elseif($section === 'receipts')<th>Receipt</th><th>Shipment</th><th>Warehouse</th><th>Received</th><th>Status</th><th>Action</th>@elseif($section === 'landed-costs')<th>Expense</th><th>Shipment</th><th>Type</th><th>Amount</th><th>Capitalizable</th><th>Status</th><th>Action</th>@elseif($section === 'sales')<th>Sale</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th>@elseif($section === 'inventory')<th>SKU</th><th>Product</th><th>Warehouse</th><th>On hand</th><th>Average cost</th><th>Value</th>@elseif($section === 'payments')<th>Payment</th><th>Party</th><th>Direction</th><th>Amount</th><th>Unallocated</th><th>Paid at</th>@else<th>Expense</th><th>Category</th><th>Date</th><th>Total</th><th>Paid</th><th>Balance</th>@endif</tr></thead><tbody>
        @forelse($records as $record)
            <tr>
            @if($section === 'imports')<td>{{ $record->order_number }}</td><td>{{ $record->supplier->name }}</td><td>{{ $record->ordered_at->toDateString() }}</td><td><span class="atlantic-status atlantic-status--{{ $record->status }}">{{ ucfirst(str_replace('_',' ',$record->status)) }}</span></td><td>{{ $record->items->count() }}</td>
            @elseif($section === 'shipments')<td>{{ $record->shipment_number }}</td><td>{{ $record->importOrder->order_number }}</td><td>{{ $record->origin }} → {{ $record->destination }}</td><td>{{ $record->tracking_number ?? '—' }}</td><td><span class="atlantic-status atlantic-status--{{ $record->status }}">{{ ucfirst(str_replace('_',' ',$record->status)) }}</span></td><td>@if($record->customsRecords->isEmpty())—@else @foreach($record->customsRecords as $customsRecord)<div>{{ $customsRecord->record_number }} · {{ ucfirst($customsRecord->status) }} · {{ $customsRecord->currency_code }} {{ number_format((float)$customsRecord->duty_amount,2) }}</div>@endforeach @endif</td>
            @elseif($section === 'receipts')<td>{{ $record->receipt_number }}</td><td>{{ $record->shipment?->shipment_number ?? 'Purchase receipt' }}</td><td>{{ $record->warehouse->name }}</td><td>{{ $record->received_at->format('Y-m-d H:i') }}</td><td><span class="atlantic-status atlantic-status--{{ $record->status }}">{{ ucfirst($record->status) }}</span></td><td>@if(in_array($record->status, ['inspected','cost_pending'], true) && auth()->user()->can('imports.manage'))<form method="POST" action="{{ route('business.receipts.post', $record) }}">@csrf<button class="button-secondary" type="submit">Post to inventory</button></form>@else—@endif</td>
            @elseif($section === 'landed-costs')<td>{{ $record->description }}</td><td>{{ $record->shipment->shipment_number }}</td><td>{{ ucfirst($record->expense_type) }}</td><td>{{ $record->currency_code }} {{ number_format((float)$record->amount,2) }}</td><td>{{ $record->capitalizable ? 'Yes' : 'No' }}</td><td><span class="atlantic-status atlantic-status--{{ $record->status }}">{{ ucfirst($record->status) }}</span></td><td>@if($record->capitalizable && in_array($record->status, ['estimated','confirmed'], true) && auth()->user()->can('imports.manage'))<form method="POST" action="{{ route('business.landed-costs.allocate', $record) }}">@csrf @if($record->allocation_method === 'manual')<div class="space-y-2">@foreach($record->shipment->goodsReceipts->flatMap->items as $receiptItem)<label>{{ $receiptItem->product->name }} · {{ $receiptItem->receipt_number ?? $receiptItem->id }}<input class="form-control" type="number" min="0" step="0.000001" name="items[{{ $receiptItem->id }}][allocation_basis]" required></label>@endforeach</div>@endif<button class="button-secondary" type="submit">Allocate to receipts</button></form>@else—@endif</td>
            @elseif($section === 'sales')<td>{{ $record->sale_number }}</td><td>{{ $record->customer?->name ?? 'Walk-in' }}</td><td>{{ $record->document_date->toDateString() }}</td><td>{{ $record->currency_code }} {{ number_format((float)$record->total_amount,2) }}</td><td><span class="atlantic-status atlantic-status--{{ $record->status }}">{{ ucfirst($record->status) }}</span> @if($record->status === 'posted')<a class="text-indigo-700" href="{{ route('business.sales.invoice.pdf', $record) }}">Invoice PDF</a> @if(config("stripe_test.enabled") && in_array($record->currency_code, ["AFN", "USD"], true) && auth()->user()->can("finance.manage"))<a class="text-indigo-700" href="{{ route("business.stripe.show", $record) }}">Stripe test</a>@endif @endif</td>
            @elseif($section === 'inventory')<td>{{ $record->product->sku }}</td><td>{{ $record->product->name }}</td><td>{{ $record->warehouse->name }}</td><td>{{ $record->quantity_on_hand }}</td><td>{{ number_format((float)$record->average_unit_cost,2) }}</td><td>{{ number_format((float)$record->inventory_value,2) }}</td>
            @elseif($section === 'payments')<td>{{ $record->payment_number }}</td><td>{{ $record->customer?->name ?? $record->supplier?->name }}</td><td>{{ ucfirst($record->direction) }}</td><td>{{ $record->currency_code }} {{ number_format((float)$record->amount,2) }}</td><td>{{ number_format((float)$record->amount_base - (float)($record->customerAllocations->sum('amount_base') + $record->supplierAllocations->sum('amount_base')),2) }}</td><td>{{ $record->paid_at->format('Y-m-d H:i') }}</td>
            @else<td>{{ $record->expense_number }}</td><td>{{ $record->category->name }}</td><td>{{ $record->expense_date->toDateString() }}</td><td>{{ $record->currency_code }} {{ number_format((float)$record->amount,2) }}</td><td>{{ number_format((float)$record->payments->sum('amount'),2) }}</td><td>{{ number_format((float)$record->amount - (float)$record->payments->sum('amount'),2) }}</td>@endif
            </tr>
        @empty<tr><td colspan="7">No {{ $section }} found for these filters.</td></tr>@endforelse
        </tbody></table></div>{{ $records->links() }}
    </section>
</div>
@endsection
