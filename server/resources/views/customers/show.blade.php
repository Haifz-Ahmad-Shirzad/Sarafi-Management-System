<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold text-gray-800">{{ $customer->name }}</h2>
            <a href="{{ route('customers.index') }}" class="text-indigo-700">{{ __('ui.back_customers') }}</a>
        </div>
    </x-slot>
    <div class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <section class="grid gap-4 rounded bg-white p-6 shadow-sm md:grid-cols-3">
            <p><span class="font-semibold">{{ __('ui.phone') }}:</span> {{ $customer->phone }}</p>
            <p><span class="font-semibold">{{ __('ui.email') }}:</span> {{ $customer->email ?: '—' }}</p>
            <p><span class="font-semibold">{{ __('ui.national_id') }}:</span> {{ $customer->profile?->national_id ?: '—' }}</p>
            <p><span class="font-semibold">{{ __('ui.date_of_birth') }}:</span> {{ $customer->profile?->date_of_birth?->format('Y-m-d') ?: '—' }}</p>
            <p><span class="font-semibold">{{ __('ui.address') }}:</span> {{ $customer->address ?: '—' }}</p>
        </section>
        <section class="overflow-x-auto rounded bg-white shadow-sm">
            <h3 class="p-5 text-lg font-semibold">{{ __('ui.exchange_history') }}</h3>
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-left"><tr><th class="px-5 py-3">{{ __('ui.reference') }}</th><th class="px-5 py-3">{{ __('ui.exchange') }}</th><th class="px-5 py-3">{{ __('ui.amount') }}</th><th class="px-5 py-3">{{ __('ui.status') }}</th><th class="px-5 py-3">{{ __('ui.date') }}</th></tr></thead>
                <tbody class="divide-y">
                    @forelse ($transactions as $transaction)
                        <tr><td class="px-5 py-3"><a class="text-indigo-700" href="{{ route('transactions.show', $transaction) }}">{{ $transaction->reference }}</a></td><td class="px-5 py-3">{{ $transaction->from_currency }} → {{ $transaction->to_currency }}</td><td class="px-5 py-3">{{ number_format((float) $transaction->amount, 2) }}</td><td class="px-5 py-3">{{ __('ui.' . $transaction->status) }}</td><td class="px-5 py-3">{{ $transaction->transaction_date->format('Y-m-d H:i') }}</td></tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-gray-500">{{ __('ui.no_transactions_yet') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-5">{{ $transactions->links() }}</div>
        </section>
    </div>
</x-app-layout>
