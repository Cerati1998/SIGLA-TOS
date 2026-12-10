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

    <livewire:gps-devices.create-modal />
    <livewire:gps-devices.edit-modal />
    <livewire:gps-devices.connectivity-modal />
    <livewire:gps-devices.reservation-modal />
    <livewire:gps-devices.reservation-release-modal />
    <livewire:gps-devices.maintenance-modal />
    <livewire:gps-devices.maintenance-return-modal />
    <livewire:gps-devices.removal-modal />
    <livewire:gps-devices.reassign-modal />
    <livewire:gps-devices.return-modal />

    {{-- After the device windows, so that they open on top of them from «Agregar». --}}
    <livewire:gps-device-models.create-modal />
    <livewire:providers.create-modal />
</x-layouts::app>
