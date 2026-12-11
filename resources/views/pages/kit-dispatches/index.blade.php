<x-layouts::app title="Despachos" :breadcrumbs="[
    ['name' => 'Inicio', 'route' => route('intranet.dashboard')],
    ['name' => 'Despachos'],
]">
    <x-panel.list-card>
        <livewire:tables.kit-dispatches-table />
    </x-panel.list-card>

    @can(\App\Enums\Permission::KitDispatchesCreate->value)
        <livewire:kit-dispatches.create-modal />
    @endcan
</x-layouts::app>
