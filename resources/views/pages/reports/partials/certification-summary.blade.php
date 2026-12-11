@php
    $summary = $this->summary();
    $cards = [
        ['value' => $summary['assignments'], 'label' => 'Asignaciones del período'],
        ['value' => $summary['closed'], 'label' => 'Cerradas'],
        ['value' => $summary['averageMinutes'] !== null ? $summary['averageMinutes'].' min' : '—', 'label' => 'Tiempo promedio'],
        ['value' => $summary['withinTimeLimit'].' de '.$summary['closed'], 'label' => 'Dentro del plazo de '.$this->timeLimit().' min'],
    ];
@endphp

<div class="flex flex-col">
    <section aria-label="Resumen del reporte" class="grid grid-cols-2 gap-3 border-b border-line p-5.25 md:grid-cols-4">
        @foreach ($cards as $card)
            <div class="flex min-w-0 flex-col gap-0.5 rounded-card border border-line bg-white px-3.5 py-3">
                <b class="font-heading text-2xl font-medium text-brand">{{ $card['value'] }}</b>
                <span class="text-sm text-ink">{{ $card['label'] }}</span>
            </div>
        @endforeach
    </section>

    <p class="m-0 border-b border-line px-5.25 py-4 text-sm text-ink-muted">
        <strong class="text-ink">Vista previa.</strong> Es lo mismo que trae el Excel, con los filtros de arriba.
    </p>
</div>
