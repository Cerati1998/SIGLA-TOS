<x-layouts::app title="Vehículos" :breadcrumbs="[
    ['name' => 'Inicio', 'route' => route('intranet.dashboard')],
    ['name' => 'Vehículos'],
]">
    <x-panel.list-card>
        <livewire:tables.vehicles-table />
    </x-panel.list-card>

    @can(\App\Enums\Permission::VehiclesManage->value)
        <livewire:vehicles.create-modal />
        <livewire:vehicles.edit-modal />
    @endcan
</x-layouts::app>
