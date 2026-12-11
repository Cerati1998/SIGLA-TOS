<x-layouts::app title="Modelos GPS" :breadcrumbs="[
    ['name' => 'Inicio', 'route' => route('intranet.dashboard')],
    ['name' => 'Modelos GPS'],
]">
    <x-panel.list-card>
        <livewire:tables.gps-device-models-table />
    </x-panel.list-card>

    @can(\App\Enums\Permission::GpsDeviceModelsManage->value)
        <livewire:gps-device-models.create-modal />
        <livewire:gps-device-models.edit-modal />
    @endcan

    {{-- After the model windows, so that it opens on top of them from «Agregar». --}}
    @can(\App\Enums\Permission::ProvidersManage->value)
        <livewire:providers.create-modal />
    @endcan
</x-layouts::app>
