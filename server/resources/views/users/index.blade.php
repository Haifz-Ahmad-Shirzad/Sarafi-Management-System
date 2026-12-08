<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-800">{{ __('ui.user_access') }}</h2></x-slot>
    <div class="mx-auto max-w-5xl space-y-5 px-4 py-8 sm:px-6 lg:px-8">
        @if (session('success')) <div class="rounded bg-green-50 p-3 text-green-800">{{ session('success') }}</div> @endif
        <div class="overflow-x-auto rounded bg-white shadow-sm">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-left"><tr><th class="px-5 py-3">{{ __('ui.user') }}</th><th class="px-5 py-3">{{ __('ui.current_role') }}</th><th class="px-5 py-3">{{ __('ui.change_role') }}</th></tr></thead>
                <tbody class="divide-y">
                    @foreach ($users as $user)
                        <tr>
                            <td class="px-5 py-3"><div class="font-medium">{{ $user->name }}</div><div class="text-gray-500">{{ $user->email }}</div></td>
                            <td class="px-5 py-3">{{ $user->roles->isEmpty() ? __('ui.no_role') : $user->roles->map(fn ($role) => __('ui.role_' . $role->slug))->join(', ') }}</td>
                            <td class="px-5 py-3">
                                <form method="POST" action="{{ route('users.role.update', $user) }}" class="flex gap-2">
                                    @csrf @method('PUT')
                                    <select name="role_id" class="rounded border-gray-300">
                                        @foreach ($roles as $role)
                                            <option value="{{ $role->id }}" @selected($user->roles->contains('id', $role->id))>{{ __('ui.role_' . $role->slug) }}</option>
                                        @endforeach
                                    </select>
                                    <button class="rounded bg-indigo-600 px-3 py-2 text-white">{{ __('ui.save') }}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $users->links() }}
    </div>
</x-app-layout>
