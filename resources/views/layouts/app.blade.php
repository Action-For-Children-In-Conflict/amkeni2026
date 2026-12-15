<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main class="admin-content">
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
