{{-- The GPS lock the unit travels with, or travelled with: it stays after it was removed, even if it left with another kit (H44 and H45). A kit dispatched before H44 has none. --}}
@php
    $assignment = $kit->lastGpsDeviceAssignment;
    $movement = $assignment?->lastTripMovement;
@endphp

@if ($assignment !== null)
    <div class="flex items-center gap-3 rounded-control border border-line bg-surface p-3 max-md:flex-wrap">
        <i class="fa-solid fa-lock text-xl text-brand" aria-hidden="true"></i>
        <span class="flex min-w-0 flex-1 flex-col gap-0.5">
            <span class="text-xs tracking-wider text-ink-muted uppercase">Candado GPS</span>
            <strong class="text-base">{{ $assignment->gpsDevice->code }}</strong>
            <span class="text-sm text-ink-muted">{{ $assignment->gpsDevice->gpsDeviceModel->name }} · {{ $assignment->gpsDevice->gpsDeviceModel->category->label() }}</span>
            @if ($movement?->description() !== null)
                <span class="text-sm text-ink-muted">{{ $movement->description() }}</span>
            @endif
        </span>
        @if (($withStatus ?? true) && $movement !== null)
            <x-status-badge :variant="$movement->to_status->badgeVariant()">{{ $movement->to_status->label() }}</x-status-badge>
        @endif
    </div>
@endif
