<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold text-gray-800">{{ __('ui.customers') }}</h2>
            @if (auth()->user()->can('customers.manage'))
                <a href="{{ route('customers.create') }}" class="rounded bg-indigo-600 px-4 py-2 text-sm font-medium text-white">{{ __('ui.add_customer') }}</a>
            @endif
        </div>
    </x-slot>
    <div class="mx-auto max-w-7xl space-y-5 px-4 py-8 sm:px-6 lg:px-8">
        @if (session('success')) <div class="rounded bg-green-50 p-3 text-green-800">{{ session('success') }}</div> @endif
        <form method="GET" class="flex flex-wrap gap-3 rounded bg-white p-4 shadow-sm">
            <input name="search" value="{{ request('search') }}" placeholder="{{ __('ui.search_customer_placeholder') }}" class="rounded border-gray-300">
            <select name="sort" class="rounded border-gray-300">
                <option value="created_at" @selected(request('sort') !== 'name')>{{ __('ui.recently_added') }}</option>
                <option value="name" @selected(request('sort') === 'name')>{{ __('ui.name') }}</option>
            </select>
            <select name="direction" class="rounded border-gray-300">
                <option value="desc" @selected(request('direction') !== 'asc')>{{ __('ui.descending') }}</option>
                <option value="asc" @selected(request('direction') === 'asc')>{{ __('ui.ascending') }}</option>
            </select>
            <button class="rounded bg-gray-800 px-4 py-2 text-white">{{ __('ui.search_sort') }}</button>
        </form>
        <div class="overflow-x-auto rounded bg-white shadow-sm">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-left text-gray-600"><tr><th class="px-5 py-3">{{ __('ui.customer') }}</th><th class="px-5 py-3">{{ __('ui.phone') }}</th><th class="px-5 py-3">{{ __('ui.email') }}</th><th class="px-5 py-3">{{ __('ui.transactions') }}</th><th class="px-5 py-3">{{ __('ui.actions') }}</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($customers as $customer)
                        <tr>
                            <td class="px-5 py-3 font-medium">{{ $customer->name }}</td>
                            <td class="px-5 py-3">{{ $customer->phone }}</td>
                            <td class="px-5 py-3">{{ $customer->email ?: '—' }}</td>
                            <td class="px-5 py-3">{{ $customer->exchange_transactions_count }}</td>
                            <td class="flex gap-3 px-5 py-3">
                                <a class="text-indigo-700" href="{{ route('customers.show', $customer) }}">{{ __('ui.view') }}</a>
                                @if (auth()->user()->can('customers.manage'))
                                    <a class="text-indigo-700" href="{{ route('customers.edit', $customer) }}">{{ __('ui.edit') }}</a>
                                    @if ($customer->exchange_transactions_count === 0)
                                        <form method="POST" action="{{ route('customers.destroy', $customer) }}" onsubmit="return confirm(@js(__('ui.delete_customer_confirm')))">
                                            @csrf @method('DELETE')
                                            <button class="text-red-700">{{ __('ui.delete') }}</button>
                                        </form>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-gray-500">{{ __('ui.no_customers') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $customers->links() }}
    </div>
</x-app-layout>
