{{-- A GPS lock with how it is in a trip and, once it was installed, its GPS report (H44, H45 and H50). --}}
<div class="flex flex-col gap-3 rounded-control border border-line bg-surface p-3">
    <div class="flex items-center gap-3 max-md:flex-wrap">
        <i class="fa-solid fa-lock text-xl text-brand" aria-hidden="true"></i>
        <span class="flex min-w-0 flex-1 flex-col gap-0.5">
            <span class="text-xs tracking-wider text-ink-muted uppercase">Candado GPS</span>
            <strong class="text-base">{{ $assignment->gpsDevice->code }}</strong>
            <span class="text-sm text-ink-muted">{{ $assignment->gpsDevice->gpsDeviceModel->name }} · {{ $assignment->gpsDevice->gpsDeviceModel->category->label() }}</span>
            @php $description = isset($trip) ? $trip->description() : $movement?->description(); @endphp
            @if ($description !== null)
                <span class="text-sm text-ink-muted">{{ $description }}</span>
            @endif
        </span>
        @if (($withStatus ?? true) && $movement !== null)
            <x-status-badge :variant="$movement->to_status->badgeVariant()">{{ $movement->to_status->label() }}</x-status-badge>
        @endif
        {{-- Only a lock in use is seen on the map; one in the warehouse is not (H51). --}}
        @if (($withMap ?? true) && $assignment->isInUse())
            <flux:button x-on:click="$dispatch('show-gps-device-location', { gpsDeviceAssignmentId: {{ $assignment->id }} })" class="border-brand! text-brand! max-md:h-13 max-md:w-full">
                <i class="fa-solid fa-location-dot text-sm" aria-hidden="true"></i>
                Ver en mapa
            </flux:button>
        @endif
    </div>

    @isset($trip)
        <div class="flex flex-col gap-2 border-t border-line pt-3">
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="flex flex-1 items-center gap-2.5">
                    <strong>Reporte GPS</strong>
                    <x-status-badge :variant="$trip->badge()">{{ $trip->label() }}</x-status-badge>
                </span>
                @if ($trip->canBeRequested())
                    <flux:button wire:click="requestReport({{ $trip->installation->id }})" wire:loading.attr="disabled" wire:target="requestReport({{ $trip->installation->id }})" :disabled="$trip->report?->isInProgress() ?? false" class="border-brand! text-brand! max-md:order-last max-md:h-13 max-md:w-full">
                        <i class="fa-solid fa-rotate text-sm" aria-hidden="true"></i>
                        {{ $trip->report?->isInProgress() ? 'Consultando…' : 'Consultar reporte GPS' }}
                    </flux:button>
                @endif
            </div>
            <span class="text-sm text-ink-muted">{{ $trip->note($points) }}</span>
        </div>
    @endisset
</div>
