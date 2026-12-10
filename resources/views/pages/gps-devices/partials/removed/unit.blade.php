<span class="flex flex-col">
    <span>{{ $removal?->assignment?->kit?->pouch_code ?? '—' }}</span>
    <small class="text-caption text-ink-muted">{{ $removal?->certification?->container }}</small>
</span>
