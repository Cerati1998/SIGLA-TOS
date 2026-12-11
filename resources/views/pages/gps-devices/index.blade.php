<x-layouts::app title="Dispositivos GPS" :breadcrumbs="[
    ['name' => 'Inicio', 'route' => route('intranet.dashboard')],
    ['name' => 'Dispositivos GPS'],
]">
    <div class="flex flex-col gap-5">
        <livewire:gps-devices.tabs current="intranet.gps-devices.index" />

        <livewire:gps-devices.status-counters />

        <x-panel.list-card>
            <livewire:tables.gps-devices-table />
        </x-panel.list-card>
    </div>

    @can(\App\Enums\Permission::GpsDevicesManage->value)
        <livewire:gps-devices.create-modal />
        <livewire:gps-devices.edit-modal />
    @endcan
    @can(\App\Enums\Permission::GpsDevicesCheckConnectivity->value)
        <livewire:gps-devices.connectivity-modal />
    @endcan
    @can(\App\Enums\Permission::GpsDevicesReserve->value)
        <livewire:gps-devices.reservation-modal />
        <livewire:gps-devices.reservation-release-modal />
    @endcan
    @can(\App\Enums\Permission::GpsDevicesMaintenance->value)
        <livewire:gps-devices.maintenance-modal />
        <livewire:gps-devices.maintenance-return-modal />
    @endcan
    @can(\App\Enums\Permission::GpsDevicesRemove->value)
        <livewire:gps-devices.removal-modal />
    @endcan
    @can(\App\Enums\Permission::GpsDevicesReassign->value)
        <livewire:gps-devices.reassign-modal />
    @endcan
    @can(\App\Enums\Permission::GpsDevicesConfirmReturn->value)
        <livewire:gps-devices.return-modal />
    @endcan

    {{-- After the device windows, so that they open on top of them from «Agregar». --}}
    @can(\App\Enums\Permission::GpsDeviceModelsManage->value)
        <livewire:gps-device-models.create-modal />
    @endcan
    @can(\App\Enums\Permission::ProvidersManage->value)
        <livewire:providers.create-modal />
    @endcan
</x-layouts::app>
