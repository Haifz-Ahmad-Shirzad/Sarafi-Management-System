<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-semibold text-gray-800">{{ __('ui.dashboard_title') }}</h2>
                <p class="mt-1 text-sm text-gray-500">{{ __('ui.dashboard_subtitle') }}</p>
            </div>
        </div>
    </x-slot>
    <div class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        @if (session('success')) <div class="rounded bg-green-50 p-3 text-green-800">{{ session('success') }}</div> @endif
        <section aria-labelledby="aolms-dashboard-title" class="space-y-5">
            <div><p class="text-sm font-semibold uppercase tracking-wide text-indigo-700">Atlantic Oil &amp; Lubricants</p><h1 id="aolms-dashboard-title" class="mt-1 text-2xl font-bold text-gray-900">Business overview</h1><p class="text-sm text-gray-600">Live figures from posted sales, purchases, expenses and inventory. Financial amounts use the base currency.</p></div>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                @foreach ([['Products', $businessStats['products']], ['Inventory units', number_format($businessStats['inventory_quantity'], 3)], ['Inventory value', number_format($businessStats['inventory_value'], 2)], ['Sales revenue', number_format($businessStats['sales_revenue'], 2)], ['Purchases', number_format($businessStats['purchase_total'], 2)], ['Expenses', number_format($businessStats['expenses'], 2)], ['Gross profit', number_format($businessStats['gross_profit'], 2)], ['Receivables', number_format($businessStats['receivables'], 2)], ['Payables', number_format($businessStats['payables'], 2)], ['Low stock items', $businessStats['low_stock_products']]] as [$label, $value])
                    <article class="rounded-lg bg-white p-5 shadow-sm"><p class="text-sm text-gray-500">{{ $label }}</p><p class="mt-2 text-2xl font-semibold text-gray-900">{{ $value }}</p></article>
                @endforeach
            </div>
            <div class="grid gap-5 lg:grid-cols-2">
                <article class="rounded-lg bg-white p-5 shadow-sm"><h2 class="font-semibold">Monthly sales and purchases</h2><div class="mt-4 h-64"><canvas id="business-sales-chart" aria-label="Monthly sales and purchases chart" role="img"></canvas></div></article>
                <article class="rounded-lg bg-white p-5 shadow-sm"><h2 class="font-semibold">Inventory by product</h2><div class="mt-4 h-64"><canvas id="business-inventory-chart" aria-label="Inventory quantity by product chart" role="img"></canvas></div></article>
                <article class="rounded-lg bg-white p-5 shadow-sm"><h2 class="font-semibold">Expenses by category</h2><div class="mt-4 h-64"><canvas id="business-expenses-chart" aria-label="Posted expenses by category in base currency" role="img"></canvas></div></article>
            </div>
            @if($lowStockProducts->isNotEmpty())<article class="overflow-x-auto rounded-lg bg-white p-5 shadow-sm"><h2 class="font-semibold">Reorder attention</h2><table class="mt-3 min-w-full text-sm"><thead><tr class="border-b text-left"><th class="p-2">SKU</th><th class="p-2">Product</th><th class="p-2">Reorder level</th></tr></thead><tbody>@foreach($lowStockProducts as $product)<tr class="border-b"><td class="p-2">{{ $product->sku }}</td><td class="p-2">{{ $product->name }}</td><td class="p-2">{{ $product->reorder_level }}</td></tr>@endforeach</tbody></table></article>@endif
            <article class="overflow-x-auto rounded-lg bg-white p-5 shadow-sm"><h2 class="font-semibold">Recent sales</h2><table class="mt-3 min-w-full text-sm"><thead><tr class="border-b text-left"><th class="p-2">Invoice</th><th class="p-2">Customer</th><th class="p-2">Date</th><th class="p-2">Total</th></tr></thead><tbody>@forelse($recentSales as $sale)<tr class="border-b"><td class="p-2">{{ $sale->sale_number }}</td><td class="p-2">{{ $sale->customer?->name ?? 'Walk-in' }}</td><td class="p-2">{{ $sale->document_date->toDateString() }}</td><td class="p-2">{{ $sale->currency_code }} {{ number_format((float)$sale->total_amount, 2) }}</td></tr>@empty<tr><td class="p-3 text-gray-500" colspan="4">No posted sales yet.</td></tr>@endforelse</tbody></table></article>
        </section>
        <section class="rounded-lg bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold text-gray-900">{{ __('ui.notifications') }}</h3>
                    @if ($unreadNotifications->isNotEmpty())
                        <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="text-xs text-indigo-700">{{ __('ui.mark_read') }}</button></form>
                    @endif
                </div>
                <div class="mt-4 space-y-4">
                    @forelse ($unreadNotifications as $notification)
                        <a href="{{ $notification->data['url'] ?? route('dashboard') }}" class="block border-b pb-3 last:border-0">
                            <p class="text-sm font-medium">{{ isset($notification->data['title_key']) ? __('ui.' . $notification->data['title_key']) : ($notification->data['title'] ?? __('ui.notification')) }}</p>
                            <p class="mt-1 text-xs text-gray-500">{{ isset($notification->data['message_key']) ? __('ui.' . $notification->data['message_key'], $notification->data['message_data'] ?? []) : ($notification->data['message'] ?? '') }}</p>
                        </a>
                    @empty
                        <p class="text-sm text-gray-500">{{ __('ui.no_unread') }}</p>
                    @endforelse
                </div>
        </section>
    </div>
<script>
    window.businessSalesChartData = {{ Illuminate\Support\Js::from($salesByMonth) }};
    window.businessInventoryChartData = {{ Illuminate\Support\Js::from($inventoryByProduct) }};
    window.businessExpensesChartData = {{ Illuminate\Support\Js::from($expensesByCategory) }};
</script>
</x-app-layout>
