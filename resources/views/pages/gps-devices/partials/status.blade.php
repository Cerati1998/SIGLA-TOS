@if ($gpsDevice->trashed())
    <x-status-badge variant="warning">Desactivado</x-status-badge>
@else
    <span class="flex flex-col items-start gap-1">
        <x-status-badge :variant="$gpsDevice->status->badgeVariant()">{{ $gpsDevice->status->label() }}</x-status-badge>
        @if ($gpsDevice->currentMaintenance?->isOverdue())
            <x-status-badge variant="danger">Atrasado</x-status-badge>
        @endif
    </span>
@endif
