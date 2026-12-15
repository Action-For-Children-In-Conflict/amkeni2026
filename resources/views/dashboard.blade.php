<x-layouts::app :title="__('Dashboard')">
    @can('manage-content')
        <livewire:dashboard.statistics />
    @endcan
</x-layouts::app>
