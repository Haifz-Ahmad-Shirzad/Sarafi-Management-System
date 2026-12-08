<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-800">{{ __('ui.edit_customer') }}</h2></x-slot>
    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        @include('customers.form', ['action' => route('customers.update', $customer), 'method' => 'PUT'])
    </div>
</x-app-layout>
