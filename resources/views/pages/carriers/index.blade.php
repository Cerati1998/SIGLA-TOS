<x-layouts::app title="Transportistas" :breadcrumbs="[
    ['name' => 'Inicio', 'route' => route('intranet.dashboard')],
    ['name' => 'Transportistas'],
]">
    <x-panel.list-card>
        <livewire:tables.carriers-table />
    </x-panel.list-card>

    @can(\App\Enums\Permission::CarriersManage->value)
        <livewire:carriers.create-modal />
        <livewire:carriers.edit-modal />
    @endcan
    <livewire:carriers.drivers-modal />
    @can(\App\Enums\Permission::CarriersManage->value)
        <livewire:drivers.edit-modal />
    @endcan
</x-layouts::app>
