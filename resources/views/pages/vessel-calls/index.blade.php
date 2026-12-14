<x-layouts::app title="Anuncios de nave" :breadcrumbs="[
    ['name' => 'Inicio', 'route' => route('intranet.dashboard')],
    ['name' => 'Anuncios de nave'],
]">
    <x-panel.list-card>
        <livewire:tables.vessel-calls-table />
    </x-panel.list-card>

    <livewire:vessel-calls.create-modal />
    <livewire:vessel-calls.edit-modal />

    {{-- After the vessel call windows, so that it opens on top of them from «Agregar». --}}
    @can(\App\Enums\Permission::VesselsManage->value)
        <livewire:vessels.create-modal />
    @endcan
</x-layouts::app>
