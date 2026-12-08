<form method="POST" action="{{ $action }}" class="space-y-5 rounded bg-white p-6 shadow-sm">
    @csrf
    @if ($method !== 'POST') @method($method) @endif
    <div class="grid gap-5 md:grid-cols-2">
        <label class="block text-sm font-medium">{{ __('ui.customer') }}
            <select name="customer_id" required class="mt-1 block w-full rounded border-gray-300">
                <option value="">{{ __('ui.choose_customer') }}</option>
                @foreach ($customers as $customerOption)
                    <option value="{{ $customerOption->id }}" @selected((string) old('customer_id', $transaction->customer_id) === (string) $customerOption->id)>{{ $customerOption->name }} — {{ $customerOption->phone }}</option>
                @endforeach
            </select>
            @error('customer_id') <span class="text-red-600">{{ $message }}</span> @enderror
        </label>
        <label class="block text-sm font-medium">{{ __('ui.type') }}
            <select name="type" required class="mt-1 block w-full rounded border-gray-300"><option value="buy" @selected(old('type', $transaction->type) === 'buy')>{{ __('ui.buy') }}</option><option value="sell" @selected(old('type', $transaction->type) === 'sell')>{{ __('ui.sell') }}</option></select>
            @error('type') <span class="text-red-600">{{ $message }}</span> @enderror
        </label>
        <label class="block text-sm font-medium">{{ __('ui.from_currency') }}
            <input name="from_currency" value="{{ old('from_currency', $transaction->from_currency ?? 'USD') }}" minlength="3" maxlength="3" required class="mt-1 block w-full rounded border-gray-300 uppercase">
            @error('from_currency') <span class="text-red-600">{{ $message }}</span> @enderror
        </label>
        <label class="block text-sm font-medium">{{ __('ui.to_currency') }}
            <input name="to_currency" value="{{ old('to_currency', $transaction->to_currency ?? 'AFN') }}" minlength="3" maxlength="3" required class="mt-1 block w-full rounded border-gray-300 uppercase">
            @error('to_currency') <span class="text-red-600">{{ $message }}</span> @enderror
        </label>
        <label class="block text-sm font-medium">{{ __('ui.amount') }}
            <input type="number" name="amount" value="{{ old('amount', $transaction->amount) }}" min="0.01" step="0.01" required class="mt-1 block w-full rounded border-gray-300">
            @error('amount') <span class="text-red-600">{{ $message }}</span> @enderror
        </label>
        <label class="block text-sm font-medium">{{ __('ui.exchange_rate') }}
            <input type="number" name="rate" value="{{ old('rate', $transaction->rate) }}" min="0.000001" step="0.000001" required class="mt-1 block w-full rounded border-gray-300">
            @error('rate') <span class="text-red-600">{{ $message }}</span> @enderror
        </label>
        <label class="block text-sm font-medium">{{ __('ui.fee') }}
            <input type="number" name="fee" value="{{ old('fee', $transaction->fee ?? 0) }}" min="0" step="0.01" class="mt-1 block w-full rounded border-gray-300">
            @error('fee') <span class="text-red-600">{{ $message }}</span> @enderror
        </label>
        <label class="block text-sm font-medium">{{ __('ui.status') }}
            <select name="status" required class="mt-1 block w-full rounded border-gray-300">@foreach (['completed', 'pending', 'cancelled'] as $status)<option value="{{ $status }}" @selected(old('status', $transaction->status ?? 'completed') === $status)>{{ __('ui.' . $status) }}</option>@endforeach</select>
            @error('status') <span class="text-red-600">{{ $message }}</span> @enderror
        </label>
        <label class="block text-sm font-medium">{{ __('ui.transaction_date') }}
            <input type="datetime-local" name="transaction_date" value="{{ old('transaction_date', $transaction->transaction_date?->format('Y-m-d\TH:i')) }}" required class="mt-1 block w-full rounded border-gray-300">
            @error('transaction_date') <span class="text-red-600">{{ $message }}</span> @enderror
        </label>
    </div>
    <label class="block text-sm font-medium">{{ __('ui.notes') }}
        <textarea name="notes" rows="3" class="mt-1 block w-full rounded border-gray-300">{{ old('notes', $transaction->notes) }}</textarea>
        @error('notes') <span class="text-red-600">{{ $message }}</span> @enderror
    </label>
    <div class="flex gap-3"><button class="rounded bg-indigo-600 px-4 py-2 text-white">{{ __('ui.save_transaction') }}</button><a href="{{ route('transactions.index') }}" class="rounded border px-4 py-2">{{ __('ui.cancel') }}</a></div>
</form>
