<x-layouts::app title="Dispositivos GPS" :breadcrumbs="[
    ['name' => 'Inicio', 'route' => route('intranet.dashboard')],
    ['name' => 'Dispositivos GPS'],
]">
    <div class="flex flex-col gap-5">
        <livewire:gps-devices.tabs current="intranet.gps-devices.removed" />

        <p class="m-0 flex gap-2.5 rounded-control bg-badge-info p-3.5 text-sm text-badge-info-ink">
            <x-feather name="info" class="mt-0.5 size-4 flex-none" />
            <span>Candados retirados que todavía no están en bodega. Confirma su retorno cuando los tengas: recién ahí vuelven a estar disponibles.</span>
        </p>

        <x-panel.list-card>
            <livewire:tables.removed-gps-devices-table />
        </x-panel.list-card>
    </div>

    @can(\App\Enums\Permission::GpsDevicesConfirmReturn->value)
        <livewire:gps-devices.return-modal />
    @endcan

    {{-- After the return window, so that it opens on top of it from «Agregar». --}}
    @can(\App\Enums\Permission::ProvidersManage->value)
        <livewire:providers.create-modal />
    @endcan
</x-layouts::app>
