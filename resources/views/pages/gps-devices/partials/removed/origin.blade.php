@if ($origin !== null)
    <x-status-badge :variant="$origin->badgeVariant()">{{ $origin->label() }}</x-status-badge>
@else
    <span class="text-ink-muted">—</span>
@endif
