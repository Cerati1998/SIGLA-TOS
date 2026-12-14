<x-layouts::app title="Embarcadores" :breadcrumbs="[
    ['name' => 'Inicio', 'route' => route('intranet.dashboard')],
    ['name' => 'Embarcadores'],
]">
    <x-panel.list-card>
        <livewire:tables.shippers-table />
    </x-panel.list-card>

    @can(\App\Enums\Permission::ShippersManage->value)
        <livewire:shippers.create-modal />
        <livewire:shippers.edit-modal />
    @endcan
</x-layouts::app>
