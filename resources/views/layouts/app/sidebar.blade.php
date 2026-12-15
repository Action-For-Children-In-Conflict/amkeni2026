<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky collapsible="mobile" class="admin-sidebar border-e border-afcic-blue-deep bg-afcic-blue-deep shadow-xl dark:border-afcic-blue-deep dark:bg-afcic-blue-deep">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            @can('manage-content')
                <livewire:team-switcher />
            @endcan

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Platform')" class="grid">
                    <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Dashboard') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>

                @can('manage-content')
                    <flux:sidebar.group :heading="__('Content')" class="grid">
                        <flux:sidebar.item icon="home" :href="route('admin.categories.index')" :current="request()->routeIs('admin.categories.*')" wire:navigate>
                            {{ __('Categories') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="book-open" :href="route('admin.blogs.index')" :current="request()->routeIs('admin.blogs.*')" wire:navigate>
                            {{ __('Blogs') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="user-plus" :href="route('admin.partners.index')" :current="request()->routeIs('admin.partners.*')" wire:navigate>
                            {{ __('Partners') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="play" :href="route('admin.programs.index')" :current="request()->routeIs('admin.programs.*')" wire:navigate>
                            {{ __('Programs') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="tag" :href="route('admin.tags.index')" :current="request()->routeIs('admin.tags.*')" wire:navigate>
                            {{ __('Tags') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="calendar" :href="route('admin.events.index')" :current="request()->routeIs('admin.events.*')" wire:navigate>
                            {{ __('Events') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="book-open" :href="route('admin.publications.index')" :current="request()->routeIs('admin.publications.*')" wire:navigate>
                            {{ __('Publications') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="users" :href="route('admin.staff.index')" :current="request()->routeIs('admin.staff.*')" wire:navigate>
                            {{ __('Staff') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="chat-bubble-left" :href="route('admin.testmonials.index')" :current="request()->routeIs('admin.testmonials.*')" wire:navigate>
                            {{ __('Success Stories') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="briefcase" :href="route('admin.jobs.index')" :current="request()->routeIs('admin.jobs.*')" wire:navigate>
                            {{ __('Careers') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="envelope" :href="route('admin.contacts.index')" :current="request()->routeIs('admin.contacts.*')" wire:navigate>
                            {{ __('Enquiries') }}
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endcan

                @can('manage-users')
                    <flux:sidebar.group :heading="__('Administration')" class="grid">
                        <flux:sidebar.item icon="user-group" :href="route('admin.users.index')" :current="request()->routeIs('admin.users.*')" wire:navigate>
                            {{ __('Manage Users') }}
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endcan
            </flux:sidebar.nav>

            <flux:spacer />

            <flux:sidebar.nav>
                <flux:sidebar.item icon="folder-git-2" href="" target="_blank">
                    {{ __('About') }}
                </flux:sidebar.item>

                <flux:sidebar.item icon="book-open-text" href="" target="_blank">
                    {{ __('V.0.5.3') }}
                </flux:sidebar.item>
            </flux:sidebar.nav>

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
