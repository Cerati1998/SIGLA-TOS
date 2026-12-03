<span class="inline-flex items-center gap-1.5">
    <x-status-badge :variant="$movement->from_status->badgeVariant()">{{ $movement->from_status->label() }}</x-status-badge>
    <span aria-label="pasa a">→</span>
    <x-status-badge :variant="$movement->to_status->badgeVariant()">{{ $movement->to_status->label() }}</x-status-badge>
</span>
