<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-bold text-slate-900">{{ __('ui.dashboard_title') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ __('ui.dashboard_subtitle') }}</p>
        </div>
    </x-slot>
    <div class="mx-auto w-full space-y-6">
        @if (session('success'))
            <div class="crud-alert crud-alert--success" role="status">{{ session('success') }}</div>
        @endif
        <section aria-labelledby="aolms-dashboard-title" class="space-y-5">
            <div class="dashboard-hero">
                <p class="dashboard-kicker">Atlantic Oil &amp; Lubricants</p>
                <div class="flex flex-wrap items-end justify-between gap-5">
                    <div class="min-w-0">
                        <h1 id="aolms-dashboard-title">Business overview</h1>
                        <p class="mt-2">Live figures from posted sales, purchases, expenses and inventory. Financial amounts use the base currency.</p>
                    </div>
                    @can('reports.view')
                        <a class="button-secondary" href="{{ route('business.reports.index', ['type'=>'sales']) }}"><x-atlantic-icon name="chart"/> View reports</a>
                    @endcan
                </div>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ([
                    ['Sales revenue', number_format($businessStats['sales_revenue'], 2), 'chart'],
                    ['Gross profit', number_format($businessStats['gross_profit'], 2), 'money'],
                    ['Inventory value', number_format($businessStats['inventory_value'], 2), 'box'],
                    ['Receivables', number_format($businessStats['receivables'], 2), 'receipt']
                ] as [$label, $value, $icon])
                    <article class="metric-card metric-card--featured">
                        <div class="flex items-center gap-3"><span class="metric-icon"><x-atlantic-icon :name="$icon"/></span><p class="metric-label">{{ $label }}</p></div>
                        <p class="metric-value">{{ $value }}</p>
                    </article>
                @endforeach
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-6">
                @foreach ([
                    ['Products', $businessStats['products'], 'grid'],
                    ['Inventory units', number_format($businessStats['inventory_quantity'], 3), 'box'],
                    ['Purchases', number_format($businessStats['purchase_total'], 2), 'arrow-in'],
                    ['Expenses', number_format($businessStats['expenses'], 2), 'money'],
                    ['Payables', number_format($businessStats['payables'], 2), 'card'],
                    ['Low stock items', $businessStats['low_stock_products'], 'warning']
                ] as [$label, $value, $icon])
                    <article class="metric-card">
                        <div class="flex items-center gap-3"><span class="metric-icon"><x-atlantic-icon :name="$icon"/></span><p class="metric-label">{{ $label }}</p></div>
                        <p class="metric-value">{{ $value }}</p>
                    </article>
                @endforeach
            </div>
            <div class="grid gap-4 xl:grid-cols-3">
                <article class="dashboard-panel xl:col-span-2">
                    <h2>Monthly sales and purchases</h2><p class="panel-subtitle">Monthly posted transaction totals</p>
                    <div class="h-72"><canvas id="business-sales-chart" aria-label="Monthly sales and purchases chart" role="img"></canvas></div>
                </article>
                <article class="dashboard-panel">
                    <h2>Inventory by product</h2><p class="panel-subtitle">Units on hand</p>
                    <div class="h-72"><canvas id="business-inventory-chart" aria-label="Inventory quantity by product chart" role="img"></canvas></div>
                </article>
                <article class="dashboard-panel">
                    <h2>Expenses by category</h2><p class="panel-subtitle">Posted expenses in base currency</p>
                    <div class="h-72"><canvas id="business-expenses-chart" aria-label="Posted expenses by category in base currency" role="img"></canvas></div>
                </article>
                <article class="dashboard-panel xl:col-span-2">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <h2>Recent sales</h2>
                        @can('sales.view')<a class="button-secondary" href="{{ route('business.sales.index') }}">All sales</a>@endcan
                    </div>
                    <div class="overflow-x-auto rounded-xl border border-slate-200">
                        <table class="min-w-full text-sm"><thead><tr><th>Invoice</th><th>Customer</th><th>Date</th><th>Total</th></tr></thead>
                            <tbody>@forelse($recentSales as $sale)
                                <tr><td>{{ $sale->sale_number }}</td><td>{{ $sale->customer?->name ?? 'Walk-in' }}</td><td>{{ $sale->document_date->toDateString() }}</td><td>{{ $sale->currency_code }} {{ number_format((float)$sale->total_amount, 2) }}</td></tr>
                            @empty<tr><td colspan="4">No posted sales yet.</td></tr>@endforelse</tbody>
                        </table>
                    </div>
                </article>
            </div>
            @if($lowStockProducts->isNotEmpty())
                <article class="dashboard-panel">
                    <h2>Reorder attention</h2><p class="panel-subtitle">Products below their reorder threshold</p>
                    <div class="overflow-x-auto rounded-xl border border-slate-200">
                        <table class="min-w-full text-sm"><thead><tr><th>SKU</th><th>Product</th><th>Reorder level</th></tr></thead>
                            <tbody>@foreach($lowStockProducts as $product)<tr><td>{{ $product->sku }}</td><td>{{ $product->name }}</td><td>{{ $product->reorder_level }}</td></tr>@endforeach</tbody>
                        </table>
                    </div>
                </article>
            @endif
        </section>
        <article class="dashboard-panel">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2>{{ __('ui.notifications') }}</h2>
                @if ($unreadNotifications->isNotEmpty())
                    <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="button-secondary">{{ __('ui.mark_read') }}</button></form>
                @endif
            </div>
            <div class="mt-4 grid gap-3 lg:grid-cols-2">
                @forelse ($unreadNotifications as $notification)
                    <a href="{{ $notification->data['url'] ?? route('dashboard') }}" class="notification-item block hover:bg-slate-50">
                        <p class="text-sm font-bold text-slate-900">{{ isset($notification->data['title_key']) ? __('ui.' . $notification->data['title_key']) : ($notification->data['title'] ?? __('ui.notification')) }}</p>
                        <p class="mt-1 text-sm text-slate-500">{{ isset($notification->data['message_key']) ? __('ui.' . $notification->data['message_key'], $notification->data['message_data'] ?? []) : ($notification->data['message'] ?? '') }}</p>
                    </a>
                @empty
                    <p class="text-sm text-slate-500">{{ __('ui.no_unread') }}</p>
                @endforelse
            </div>
        </article>
    </div>
    <script>
        window.businessSalesChartData = {{ Illuminate\Support\Js::from($salesByMonth) }};
        window.businessInventoryChartData = {{ Illuminate\Support\Js::from($inventoryByProduct) }};
        window.businessExpensesChartData = {{ Illuminate\Support\Js::from($expensesByCategory) }};
    </script>
</x-app-layout>
