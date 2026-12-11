<div class="flex flex-col">
    <section aria-label="Resumen del reporte" class="grid grid-cols-2 gap-3 border-b border-line p-5.25 md:grid-cols-4">
        @foreach ($this->summaryCards() as $card)
            <div class="flex min-w-0 flex-col gap-0.5 rounded-card border border-line bg-white px-3.5 py-3">
                <b class="font-heading text-2xl font-medium text-brand">{{ $card['value'] }}</b>
                <span class="text-sm text-ink">{{ $card['label'] }}</span>
            </div>
        @endforeach
    </section>

    <p class="m-0 border-b border-line px-5.25 py-4 text-sm text-ink-muted">
        <strong class="text-ink">Vista previa.</strong> {{ $this->previewNote() }}
    </p>
</div>
