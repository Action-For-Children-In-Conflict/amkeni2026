<div class="p-6">
    <header class="mb-6">
        <flux:heading size="xl">{{ __('Manage Users') }}</flux:heading>
        <flux:subheading>{{ __('Assign access roles to registered accounts.') }}</flux:subheading>
    </header>

    @include('layouts.errors.base')

    @if (session('status'))
        <flux:callout variant="success" class="mb-6">{{ session('status') }}</flux:callout>
    @endif

    <div class="mb-6 w-full max-w-md">
        <flux:input
            wire:model.live.debounce.300ms="search"
            icon="magnifying-glass"
            :placeholder="__('Search users by name or email...')"
            clearable
        />
    </div>

    <div class="overflow-x-auto rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
            <thead class="bg-zinc-50 dark:bg-zinc-800">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-zinc-500">{{ __('User') }}</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-zinc-500">{{ __('Role') }}</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-zinc-500">{{ __('Registered') }}</th>
                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-zinc-500">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($users as $user)
                    <tr wire:key="user-{{ $user->id }}">
                        <td class="px-6 py-4">
                            <div class="text-sm font-semibold text-zinc-900 dark:text-white">{{ $user->name }}</div>
                            <div class="text-sm text-zinc-500">{{ $user->email }}</div>
                        </td>
                        <td class="px-6 py-4">
                            <flux:badge>{{ $user->role->label() }}</flux:badge>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-zinc-500">
                            {{ $user->created_at->format('d M Y') }}
                        </td>
                        <td class="px-6 py-4 text-right">
                            @if ($user->id === auth()->id())
                                <flux:text>{{ __('Your own role cannot be changed here.') }}</flux:text>
                            @else
                                <form wire:submit="updateRole({{ $user->id }})" class="flex flex-col justify-end gap-2 sm:flex-row">
                                    <select
                                        wire:model="roleUpdates.{{ $user->id }}"
                                        class="rounded-lg border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-800"
                                        aria-label="{{ __('Role for :name', ['name' => $user->name]) }}"
                                    >
                                        @foreach ($roles as $role)
                                            <option
                                                value="{{ $role->value }}"
                                                @selected(($roleUpdates[$user->id] ?? $user->role->value) === $role->value)
                                            >
                                                {{ $role->label() }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <flux:button type="submit" size="sm" variant="primary" color="green">
                                        {{ __('Update role') }}
                                    </flux:button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-12 text-center text-sm text-zinc-500">
                            {{ __('No users found.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($users->hasPages())
        <div class="mt-6">{{ $users->links() }}</div>
    @endif
</div>
