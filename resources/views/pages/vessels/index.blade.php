<x-layouts::app title="Naves" :breadcrumbs="[
    ['name' => 'Inicio', 'route' => route('intranet.dashboard')],
    ['name' => 'Naves'],
]">
    <x-panel.list-card>
        <livewire:tables.vessels-table />
    </x-panel.list-card>

    @can(\App\Enums\Permission::VesselsManage->value)
        <livewire:vessels.create-modal />
        <livewire:vessels.edit-modal />
    @endcan
</x-layouts::app>
