<div class="p-6">
    <header class="mb-6 flex items-center justify-between">
        <div>
            <flux:heading size="xl">{{ __('Staff Members') }}</flux:heading>
            <flux:subheading>{{ __('Manage your team members and staff information.') }}</flux:subheading>
        </div>

        <flux:button :href="route('admin.staff.create')" variant="primary" color="blue" wire:navigate class="cursor-pointer">
            {{ __('Add Staff Member') }}
        </flux:button>
    </header>

    <!-- Flash Messages -->
    @include('layouts.errors.base')

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="w-full max-w-md">
            <div class="relative">
                <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" :placeholder="__('Search staff...')" clearable />
                <div wire:loading wire:target="search" class="absolute right-10 top-2.5">
                    <flux:icon icon="arrow-path" class="h-4 w-4 animate-spin text-gray-400" />
                </div>
            </div>
        </div>
    </div>

    <flux:card class="overflow-hidden !p-0">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
            <thead class="bg-gray-50 dark:bg-gray-900">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Image</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Added By</th>
                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($staff as $member)
                    <tr wire:key="{{ $member->id }}">
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                            {{ $member->id }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <img src="{{ $member->image_url ? asset('storage/' . $member->image_url) : 'https://placehold.co/400x300?text=No+Image' }}" alt="{{ $member->name }}" class="h-10 w-10 rounded-full object-cover shadow-sm">
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">
                            {{ $member->name }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                            <flux:badge color="blue">{{ $member->role }}</flux:badge>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                            {{ $member->user?->name ?? 'N/A' }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <div class="flex justify-end gap-2">
                                <flux:button icon="pencil-square" :href="route('admin.staff.edit', $member)" variant="ghost" color="amber" size="sm" wire:navigate class="cursor-pointer">
                                    {{ __('Edit') }}
                                </flux:button>
                                @can('delete-content')
                                    <flux:button icon="trash" wire:click="openDeleteModal({{ $member->id }})" variant="ghost" color="red" size="sm" class="cursor-pointer">
                                        {{ __('Delete') }}
                                    </flux:button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center">
                            <flux:subheading>{{ __('No staff members found.') }}</flux:subheading>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </flux:card>

    <!-- Delete Confirmation Modal -->
    <flux:modal name="delete-staff" variant="filled" class="min-w-[22rem]">
        <form wire:submit="confirmDelete" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Are you sure?') }}</flux:heading>
                <flux:subheading>
                    {{ __('This action cannot be undone. This will permanently delete the staff member.') }}
                </flux:subheading>
            </div>

            <div class="flex gap-2">
                <flux:spacer />

                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>

                <flux:button type="submit" variant="primary" color="red">{{ __('Delete Staff Member') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    @if ($staff->hasPages())
        <div class="mt-6">
            {{ $staff->links() }}
        </div>
    @endif
</div>
