<form method="POST" action="{{ $action }}" class="space-y-5 rounded bg-white p-6 shadow-sm">
    @csrf
    @if ($method !== 'POST') @method($method) @endif
    <div class="grid gap-5 md:grid-cols-2">
        <label class="block text-sm font-medium">{{ __('ui.name') }}
            <input name="name" value="{{ old('name', $customer->name) }}" required maxlength="255" class="mt-1 block w-full rounded border-gray-300">
            @error('name') <span class="text-red-600">{{ $message }}</span> @enderror
        </label>
        <label class="block text-sm font-medium">{{ __('ui.phone') }}
            <input name="phone" value="{{ old('phone', $customer->phone) }}" required maxlength="40" class="mt-1 block w-full rounded border-gray-300">
            @error('phone') <span class="text-red-600">{{ $message }}</span> @enderror
        </label>
        <label class="block text-sm font-medium">{{ __('ui.email') }}
            <input type="email" name="email" value="{{ old('email', $customer->email) }}" class="mt-1 block w-full rounded border-gray-300">
            @error('email') <span class="text-red-600">{{ $message }}</span> @enderror
        </label>
        <label class="block text-sm font-medium">{{ __('ui.national_id') }}
            <input name="national_id" value="{{ old('national_id', $customer->profile?->national_id) }}" maxlength="100" class="mt-1 block w-full rounded border-gray-300">
            @error('national_id') <span class="text-red-600">{{ $message }}</span> @enderror
        </label>
        <label class="block text-sm font-medium">{{ __('ui.date_of_birth') }}
            <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $customer->profile?->date_of_birth?->format('Y-m-d')) }}" class="mt-1 block w-full rounded border-gray-300">
            @error('date_of_birth') <span class="text-red-600">{{ $message }}</span> @enderror
        </label>
        <label class="block text-sm font-medium">{{ __('ui.address') }}
            <input name="address" value="{{ old('address', $customer->address) }}" maxlength="255" class="mt-1 block w-full rounded border-gray-300">
            @error('address') <span class="text-red-600">{{ $message }}</span> @enderror
        </label>
    </div>
    <label class="block text-sm font-medium">{{ __('ui.notes') }}
        <textarea name="notes" rows="3" class="mt-1 block w-full rounded border-gray-300">{{ old('notes', $customer->notes) }}</textarea>
        @error('notes') <span class="text-red-600">{{ $message }}</span> @enderror
    </label>
    <div class="flex gap-3">
        <button class="rounded bg-indigo-600 px-4 py-2 text-white">{{ __('ui.save_customer') }}</button>
        <a href="{{ route('customers.index') }}" class="rounded border px-4 py-2">{{ __('ui.cancel') }}</a>
    </div>
</form>
