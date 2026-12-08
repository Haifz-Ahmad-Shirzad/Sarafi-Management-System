<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-800">{{ __('ui.reports_title') }}</h2></x-slot>
    <div class="mx-auto max-w-7xl space-y-5 px-4 py-8 sm:px-6 lg:px-8">
        <form method="GET" class="grid gap-3 rounded bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-4">
            <input name="search" value="{{ request('search') }}" placeholder="{{ __('ui.search_report_placeholder') }}" class="rounded border-gray-300">
            <select name="status" class="rounded border-gray-300"><option value="">{{ __('ui.all_statuses') }}</option>@foreach (['completed', 'pending', 'cancelled'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ __('ui.' . $status) }}</option>@endforeach</select>
            <select name="type" class="rounded border-gray-300"><option value="">{{ __('ui.all_types') }}</option><option value="buy" @selected(request('type') === 'buy')>{{ __('ui.buy') }}</option><option value="sell" @selected(request('type') === 'sell')>{{ __('ui.sell') }}</option></select>
            <input type="date" name="from" value="{{ request('from') }}" class="rounded border-gray-300">
            <input type="date" name="to" value="{{ request('to') }}" class="rounded border-gray-300">
            <button class="rounded bg-gray-800 px-4 py-2 text-white">{{ __('ui.filter_report') }}</button>
            <a href="{{ route('reports.pdf', request()->query()) }}" class="rounded bg-indigo-600 px-4 py-2 text-center text-white">{{ __('ui.export_pdf') }}</a>
            <a href="{{ route('reports.excel', request()->query()) }}" class="rounded bg-green-700 px-4 py-2 text-center text-white">{{ __('ui.export_excel') }}</a>
        </form>
        <div class="overflow-x-auto rounded bg-white shadow-sm">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-left"><tr><th class="px-4 py-3">{{ __('ui.reference') }}</th><th class="px-4 py-3">{{ __('ui.customer') }}</th><th class="px-4 py-3">{{ __('ui.currencies') }}</th><th class="px-4 py-3">{{ __('ui.amount') }}</th><th class="px-4 py-3">{{ __('ui.converted') }}</th><th class="px-4 py-3">{{ __('ui.status') }}</th><th class="px-4 py-3">{{ __('ui.date') }}</th></tr></thead>
                <tbody class="divide-y">
                    @forelse ($transactions as $transaction)
                        <tr><td class="px-4 py-3">{{ $transaction->reference }}</td><td class="px-4 py-3">{{ $transaction->customer->name }}</td><td class="px-4 py-3">{{ $transaction->from_currency }} → {{ $transaction->to_currency }}</td><td class="px-4 py-3">{{ number_format((float) $transaction->amount, 2) }}</td><td class="px-4 py-3">{{ number_format((float) $transaction->converted_amount, 2) }}</td><td class="px-4 py-3">{{ __('ui.' . $transaction->status) }}</td><td class="px-4 py-3">{{ $transaction->transaction_date->format('Y-m-d') }}</td></tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">{{ __('ui.no_report_matches') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $transactions->links() }}
    </div>
</x-app-layout>
