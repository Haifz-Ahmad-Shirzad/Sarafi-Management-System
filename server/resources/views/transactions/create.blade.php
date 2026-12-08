<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-800">{{ __('ui.record_exchange_title') }}</h2></x-slot>
    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
        @if ($customers->isEmpty())
            <div class="rounded bg-amber-50 p-5 text-amber-900">{{ __('ui.create_customer_first') }} <a class="underline" href="{{ route('customers.create') }}">{{ __('ui.add_customer') }}</a></div>
        @else
            @include('transactions.form', ['action' => route('transactions.store'), 'method' => 'POST'])
        @endif
    </div>
</x-app-layout>
