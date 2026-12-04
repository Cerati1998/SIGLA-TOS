<div>
    <x-wire-modal-card :title="$gpsDeviceAssignmentId === null ? 'Ubicación' : 'Ubicación de '.$this->assignment->gpsDevice->code" width="sm:max-w-4xl xl:max-w-5xl" wire:model="openModal">
        @if ($gpsDeviceAssignmentId !== null)
            @php
                $assignment = $this->assignment;
                $gpsDevice = $assignment->gpsDevice;
                $connectivity = $gpsDevice->connectivity();
                $hasMonitoringId = $gpsDevice->monitoring_asset_id !== null;
            @endphp

            <div class="grid gap-3.5" x-data="gpsDeviceLocationMap" x-effect="show($wire.point)">
                {{-- Every minute while it is open; once closed, the next call stops it (H51). --}}
                @if ($openModal && $hasMonitoringId)
                    <div wire:poll.60s="locate" class="hidden"></div>
                @endif

                <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
                    <x-status-badge :variant="$connectivity->badge()" class="font-medium">{{ $connectivity->label() }}</x-status-badge>
                    @if ($gpsDevice->last_reported_at !== null)
                        <span class="flex-1 max-md:order-last max-md:basis-full">
                            Reportó {{ $gpsDevice->last_reported_at->locale('es')->diffForHumans() }}
                            <span class="text-sm text-ink-muted">· {{ $gpsDevice->last_reported_at->timezone(config('app.display_timezone'))->format('d/m/Y H:i') }}</span>
                        </span>
                    @endif
                    <span wire:loading wire:target="locate" class="text-sm text-ink-muted max-md:ms-auto">Consultando a 24HM…</span>
                    @if ($hasMonitoringId && $failure === null && $connectivity === \App\Enums\GpsConnectivity::Connected)
                        <span wire:loading.remove wire:target="locate" class="inline-flex items-center gap-1.5 text-sm font-semibold text-badge-success-ink max-md:ms-auto">
                            <span class="size-2 rounded-full bg-positive-600 ring-3 ring-positive-600/20" aria-hidden="true"></span>
                            En vivo<span class="max-md:hidden">&nbsp;· se actualiza cada minuto</span>
                        </span>
                    @endif
                </div>

                @if (! $hasMonitoringId)
                    <p role="note" class="m-0 flex gap-2.5 rounded-control bg-badge-info p-3.5 text-sm text-badge-info-ink">
                        <x-feather name="info" class="mt-0.5 size-4.5 shrink-0" />
                        <span>Este candado no tiene ID de 24HM. Agrégalo en su edición (Dispositivos GPS) para verlo en el mapa.</span>
                    </p>
                @elseif ($failure !== null)
                    <p role="alert" class="m-0 flex gap-2.5 rounded-control bg-badge-danger p-3.5 text-sm text-badge-danger-ink">
                        <x-feather name="alert-circle" class="mt-0.5 size-4.5 shrink-0" />
                        <span>No se pudo actualizar: {{ $failure }} Se vuelve a intentar en un minuto.</span>
                    </p>
                @elseif ($connectivity === \App\Enums\GpsConnectivity::NoSignal)
                    <p role="note" class="m-0 flex gap-2.5 rounded-control bg-badge-warning p-3.5 text-sm text-badge-warning-ink">
                        <x-feather name="alert-circle" class="mt-0.5 size-4.5 shrink-0" />
                        <span>No reporta a 24HM desde hace más de 24 horas. Se muestra su última posición y se sigue consultando cada minuto.</span>
                    </p>
                @endif

                @if ($hasMonitoringId && $point === null)
                    <p role="note" wire:loading.remove wire:target="locate" class="m-0 flex gap-2.5 rounded-control bg-badge-info p-3.5 text-sm text-badge-info-ink">
                        <x-feather name="info" class="mt-0.5 size-4.5 shrink-0" />
                        <span>24HM todavía no da una posición de este candado. Se vuelve a consultar cada minuto.</span>
                    </p>
                @endif

                <div x-show="hasPoint" x-cloak>
                    <div wire:ignore x-ref="map" class="z-0 h-[60vh] max-h-117.5 overflow-hidden rounded-control border border-line md:h-115 md:max-h-none xl:h-135" role="img" aria-label="Mapa con la posición del candado {{ $gpsDevice->code }}"></div>
                </div>

                @if ($point !== null)
                    <dl class="m-0 grid grid-cols-2 gap-x-4 gap-y-3 md:grid-cols-[2fr_1fr_1fr]">
                        @foreach ([
                            'Dirección' => $gpsDevice->last_address ?? '—',
                            'Posición' => $gpsDevice->last_latitude.', '.$gpsDevice->last_longitude,
                            'Contenedor' => $assignment->kit?->certification?->container ?? '—',
                        ] as $term => $value)
                            <div @class(['flex min-w-0 flex-col gap-0.5', 'max-md:col-span-2' => $term === 'Dirección'])>
                                <dt class="text-xs tracking-wide text-ink-muted uppercase">{{ $term }}</dt>
                                <dd class="m-0 break-words">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </div>
        @endif

        <x-slot:footer>
            <div class="flex justify-end">
                <flux:button type="button" x-on:click="close" class="max-md:h-13 max-md:w-full">Cerrar</flux:button>
            </div>
        </x-slot:footer>
    </x-wire-modal-card>
</div>

@script
<script>
    Alpine.data('gpsDeviceLocationMap', () => ({
        hasPoint: false,
        mapView: null,

        async show(point) {
            this.hasPoint = point !== null;

            if (point === null) {
                return;
            }

            await this.$nextTick();
            // One map for the window, even if two points arrive while it is being created.
            this.mapView ??= MapView.create(this.$refs.map, {
                tileUrl: @js(config('services.map_tiles.url')),
                attribution: @js(config('services.map_tiles.attribution')),
            });
            (await this.mapView).showPoint(point);
        },

        async destroy() {
            (await this.mapView)?.destroy();
            this.mapView = null;
        },
    }));
</script>
@endscript
