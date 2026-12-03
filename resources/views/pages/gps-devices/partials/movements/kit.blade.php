@if ($movement->assignment?->kit !== null)
    <span class="flex flex-col">
        <span>{{ $movement->assignment->kit->pouch_code }}</span>
        <small class="text-[0.8125rem] text-ink-muted">{{ $movement->unitCertification()?->container }}</small>
    </span>
@else
    <span class="text-ink-muted">—</span>
@endif
