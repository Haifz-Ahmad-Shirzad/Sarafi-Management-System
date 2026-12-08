<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold text-gray-800">{{ __('ui.exchange_transactions') }}</h2>
            @if (auth()->user()->can('transactions.manage'))
                <a href="{{ route('transactions.create') }}" class="rounded bg-indigo-600 px-4 py-2 text-sm font-medium text-white">{{ __('ui.new_exchange') }}</a>
            @endif
        </div>
    </x-slot>
    <div class="mx-auto max-w-7xl space-y-5 px-4 py-8 sm:px-6 lg:px-8">
        @if (session('success')) <div class="rounded bg-green-50 p-3 text-green-800">{{ session('success') }}</div> @endif
        <form method="GET" class="grid gap-3 rounded bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-4">
            <input name="search" value="{{ request('search') }}" placeholder="{{ __('ui.search_transaction_placeholder') }}" class="rounded border-gray-300">
            <select name="status" class="rounded border-gray-300"><option value="">{{ __('ui.all_statuses') }}</option>@foreach (['completed', 'pending', 'cancelled'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ __('ui.' . $status) }}</option>@endforeach</select>
            <select name="type" class="rounded border-gray-300"><option value="">{{ __('ui.all_types') }}</option><option value="buy" @selected(request('type') === 'buy')>{{ __('ui.buy') }}</option><option value="sell" @selected(request('type') === 'sell')>{{ __('ui.sell') }}</option></select>
            <select name="sort" class="rounded border-gray-300"><option value="transaction_date" @selected(request('sort', 'transaction_date') === 'transaction_date')>{{ __('ui.date') }}</option><option value="reference" @selected(request('sort') === 'reference')>{{ __('ui.reference') }}</option><option value="amount" @selected(request('sort') === 'amount')>{{ __('ui.amount') }}</option><option value="status" @selected(request('sort') === 'status')>{{ __('ui.status') }}</option></select>
            <input type="date" name="from" value="{{ request('from') }}" class="rounded border-gray-300">
            <input type="date" name="to" value="{{ request('to') }}" class="rounded border-gray-300">
            <select name="direction" class="rounded border-gray-300"><option value="desc" @selected(request('direction', 'desc') === 'desc')>{{ __('ui.descending') }}</option><option value="asc" @selected(request('direction') === 'asc')>{{ __('ui.ascending') }}</option></select>
            <button class="rounded bg-gray-800 px-4 py-2 text-white">{{ __('ui.filter_apply') }}</button>
        </form>
        <div class="overflow-x-auto rounded bg-white shadow-sm">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-left text-gray-600"><tr><th class="px-4 py-3">{{ __('ui.reference') }}</th><th class="px-4 py-3">{{ __('ui.customer') }}</th><th class="px-4 py-3">{{ __('ui.type') }}</th><th class="px-4 py-3">{{ __('ui.exchange') }}</th><th class="px-4 py-3">{{ __('ui.amount') }}</th><th class="px-4 py-3">{{ __('ui.converted') }}</th><th class="px-4 py-3">{{ __('ui.status') }}</th><th class="px-4 py-3">{{ __('ui.date') }}</th><th class="px-4 py-3">{{ __('ui.actions') }}</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($transactions as $transaction)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3"><a class="text-indigo-700" href="{{ route('transactions.show', $transaction) }}">{{ $transaction->reference }}</a></td>
                            <td class="px-4 py-3">{{ $transaction->customer->name }}</td>
                            <td class="px-4 py-3">{{ __('ui.' . $transaction->type) }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $transaction->from_currency }} → {{ $transaction->to_currency }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ number_format((float) $transaction->amount, 2) }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ number_format((float) $transaction->converted_amount, 2) }}</td>
                            <td class="px-4 py-3">{{ __('ui.' . $transaction->status) }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $transaction->transaction_date->format('Y-m-d H:i') }}</td>
                            <td class="flex gap-3 px-4 py-3">
                                @if (auth()->user()->can('transactions.manage'))
                                    <a class="text-indigo-700" href="{{ route('transactions.edit', $transaction) }}">{{ __('ui.edit') }}</a>
                                    <form method="POST" action="{{ route('transactions.destroy', $transaction) }}" onsubmit="return confirm(@js(__('ui.delete_transaction_confirm')))">
                                        @csrf @method('DELETE')
                                        <button class="text-red-700">{{ __('ui.delete') }}</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-4 py-8 text-center text-gray-500">{{ __('ui.no_exchange_transactions') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $transactions->links() }}
    </div>
</x-app-layout>
