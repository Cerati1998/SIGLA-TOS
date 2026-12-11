<x-layouts::app title="Trabajadores" :breadcrumbs="[
    ['name' => 'Inicio', 'route' => route('intranet.dashboard')],
    ['name' => 'Trabajadores'],
]">
    <x-panel.list-card>
        <livewire:tables.workers-table />
    </x-panel.list-card>

    @can(\App\Enums\Permission::WorkersManage->value)
        <livewire:workers.create-modal />
        <livewire:workers.edit-modal />
    @endcan

    {{-- After the worker windows, so that it opens on top of them from «Agregar». --}}
    @can(\App\Enums\Permission::ProvidersManage->value)
        <livewire:providers.create-modal />
    @endcan
</x-layouts::app>
