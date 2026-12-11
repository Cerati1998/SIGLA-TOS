<x-layouts::app title="Despachos a granel" :breadcrumbs="[
    ['name' => 'Inicio', 'route' => route('intranet.dashboard')],
    ['name' => 'Despachos a granel'],
]">
    <x-panel.list-card>
        <livewire:tables.bulk-dispatches-table />
    </x-panel.list-card>

    @can(\App\Enums\Permission::BulkDispatchesCreate->value)
        <livewire:bulk-dispatches.create-modal />
    @endcan
    @can(\App\Enums\Permission::ClientsManage->value)
        <livewire:clients.create-modal />
    @endcan
</x-layouts::app>
