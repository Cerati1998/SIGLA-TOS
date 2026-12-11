<x-layouts::app title="Carrocerías" :breadcrumbs="[
    ['name' => 'Inicio', 'route' => route('intranet.dashboard')],
    ['name' => 'Carrocerías'],
]">
    <x-panel.list-card>
        <livewire:tables.vehicle-bodies-table />
    </x-panel.list-card>

    @can(\App\Enums\Permission::VehicleBodiesManage->value)
        <livewire:vehicle-bodies.create-modal />
        <livewire:vehicle-bodies.edit-modal />
    @endcan
</x-layouts::app>
