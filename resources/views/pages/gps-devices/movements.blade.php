<x-layouts::app title="Dispositivos GPS" :breadcrumbs="[
    ['name' => 'Inicio', 'route' => route('intranet.dashboard')],
    ['name' => 'Dispositivos GPS'],
]">
    <div class="flex flex-col gap-5">
        <livewire:gps-devices.tabs current="intranet.gps-devices.movements" />

        <x-panel.list-card>
            <livewire:tables.gps-device-movements-table />
        </x-panel.list-card>
    </div>
</x-layouts::app>
