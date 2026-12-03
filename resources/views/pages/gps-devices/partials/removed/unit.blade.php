<span class="flex flex-col">
    <span>{{ $removal?->assignment?->kit?->pouch_code ?? '—' }}</span>
    <small class="text-[0.8125rem] text-ink-muted">{{ $removal?->certification?->container }}</small>
</span>
