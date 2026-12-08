<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-800">{{ __('ui.edit') }} {{ $transaction->reference }}</h2></x-slot>
    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
        @include('transactions.form', ['action' => route('transactions.update', $transaction), 'method' => 'PUT'])
    </div>
</x-app-layout>
