{{-- The GPS lock the kit left with, only to read (H44, criterion 7). A kit dispatched before H44 has none. --}}
@php $gpsDevice = $kit->activeGpsDeviceAssignment?->gpsDevice; @endphp

@if ($gpsDevice !== null)
    <div class="flex items-center gap-3 rounded-control border border-line bg-surface p-3">
        <i class="fa-solid fa-lock text-xl text-brand" aria-hidden="true"></i>
        <span class="flex min-w-0 flex-1 flex-col gap-0.5">
            <span class="text-xs tracking-wider text-ink-muted uppercase">Candado GPS</span>
            <strong class="text-base">{{ $gpsDevice->code }}</strong>
            <span class="text-sm text-ink-muted">{{ $gpsDevice->gpsDeviceModel->name }} · {{ $gpsDevice->gpsDeviceModel->category->label() }}</span>
        </span>
        @if ($withStatus ?? true)
            <x-status-badge :variant="$gpsDevice->status->badgeVariant()">{{ $gpsDevice->status->label() }}</x-status-badge>
        @endif
    </div>
@endif
