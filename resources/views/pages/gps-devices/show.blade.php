<x-layouts::app :title="'Candado '.$gpsDevice->code" :breadcrumbs="[
    ['name' => 'Inicio', 'route' => route('intranet.dashboard')],
    ['name' => 'Dispositivos GPS', 'route' => route('intranet.gps-devices.index')],
    ['name' => $gpsDevice->code],
]">
    <x-slot:actions>
        <flux:button :href="route('intranet.gps-devices.index')" wire:navigate class="max-md:w-full">Volver a Dispositivos GPS</flux:button>
    </x-slot:actions>

    <div class="flex flex-col gap-5">
        <section class="rounded-card bg-white p-5.25 shadow-card">
            <dl class="m-0 grid grid-cols-2 gap-4 lg:grid-cols-4">
                <div class="flex min-w-0 flex-col gap-0.5">
                    <dt class="text-xs tracking-wider text-ink-muted uppercase">Estado</dt>
                    <dd class="m-0">@include('pages.gps-devices.partials.status')</dd>
                </div>
                <div class="flex min-w-0 flex-col gap-0.5">
                    <dt class="text-xs tracking-wider text-ink-muted uppercase">Dónde está</dt>
                    <dd class="m-0 break-words">@include('pages.gps-devices.partials.location', ['withLink' => true])</dd>
                </div>
                @foreach ([
                    'Modelo' => $gpsDevice->gpsDeviceModel->name.' · '.$gpsDevice->gpsDeviceModel->brand->business_name,
                    'Categoría' => $gpsDevice->gpsDeviceModel->category->label(),
                    'Propiedad' => $gpsDevice->ownership->label().($gpsDevice->rentalProvider !== null ? ' · '.$gpsDevice->rentalProvider->business_name : ''),
                    'Sucursal' => $gpsDevice->branch->name,
                    'ID de 24HM' => $gpsDevice->monitoring_asset_id ?? 'Sin ID',
                    'Último reporte' => $gpsDevice->connectivity()->label().($gpsDevice->last_reported_at !== null ? ' · '.$gpsDevice->last_reported_at->locale('es')->diffForHumans() : ''),
                ] as $term => $value)
                    <div class="flex min-w-0 flex-col gap-0.5">
                        <dt class="text-xs tracking-wider text-ink-muted uppercase">{{ $term }}</dt>
                        <dd class="m-0 break-words">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <h3 class="m-0 font-heading text-h3 font-normal text-brand">Recorrido</h3>

        @forelse ($entries as $entry)
            @include('pages.gps-devices.partials.history-entry')
        @empty
            <div class="flex flex-col gap-2 rounded-card border border-dashed border-line bg-white px-4 py-6.5 text-center text-sm text-ink-muted">
                <strong class="text-base font-medium text-ink">Aún no hay movimientos</strong>
                <span>Los candados registrados antes empiezan sin movimientos.</span>
            </div>
        @endforelse
    </div>
</x-layouts::app>
