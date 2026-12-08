<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between"><h2 class="text-xl font-semibold text-gray-800">{{ $transaction->reference }}</h2><a href="{{ route('transactions.index') }}" class="text-indigo-700">{{ __('ui.back_transactions') }}</a></div>
    </x-slot>
    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
        <dl class="grid gap-5 rounded bg-white p-6 shadow-sm sm:grid-cols-2">
            <div><dt class="text-sm text-gray-500">{{ __('ui.customer') }}</dt><dd><a class="text-indigo-700" href="{{ route('customers.show', $transaction->customer) }}">{{ $transaction->customer->name }}</a></dd></div>
            <div><dt class="text-sm text-gray-500">{{ __('ui.operator') }}</dt><dd>{{ $transaction->user->name }}</dd></div>
            <div><dt class="text-sm text-gray-500">{{ __('ui.type') }}</dt><dd>{{ __('ui.' . $transaction->type) }}</dd></div>
            <div><dt class="text-sm text-gray-500">{{ __('ui.exchange') }}</dt><dd>{{ $transaction->from_currency }} → {{ $transaction->to_currency }}</dd></div>
            <div><dt class="text-sm text-gray-500">{{ __('ui.amount') }}</dt><dd>{{ number_format((float) $transaction->amount, 2) }}</dd></div>
            <div><dt class="text-sm text-gray-500">{{ __('ui.exchange_rate') }}</dt><dd>{{ $transaction->rate }}</dd></div>
            <div><dt class="text-sm text-gray-500">{{ __('ui.converted') }}</dt><dd>{{ number_format((float) $transaction->converted_amount, 2) }}</dd></div>
            <div><dt class="text-sm text-gray-500">{{ __('ui.fee') }}</dt><dd>{{ number_format((float) $transaction->fee, 2) }}</dd></div>
            <div><dt class="text-sm text-gray-500">{{ __('ui.status') }}</dt><dd>{{ __('ui.' . $transaction->status) }}</dd></div>
            <div><dt class="text-sm text-gray-500">{{ __('ui.date') }}</dt><dd>{{ $transaction->transaction_date->format('Y-m-d H:i') }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-sm text-gray-500">{{ __('ui.notes') }}</dt><dd>{{ $transaction->notes ?: '—' }}</dd></div>
        </dl>
    </div>
</x-app-layout>
