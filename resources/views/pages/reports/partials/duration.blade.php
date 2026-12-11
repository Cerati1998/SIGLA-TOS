@if ($minutes === null)
    <span class="text-ink-muted">—</span>
@else
    <span class="flex flex-col items-start gap-1">
        <span>{{ $minutes }} min</span>
        @if ($minutes > $timeLimit)
            <x-status-badge variant="danger" class="text-xs">Fuera del plazo</x-status-badge>
        @endif
    </span>
@endif
