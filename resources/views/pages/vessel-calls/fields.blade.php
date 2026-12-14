@props([
    'idPrefix',
])

<div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_120px]">
    <div class="grid content-start gap-1.75">
        <x-wire-input id="{{ $idPrefix }}-voyage" wire:model="form.voyage" label="Viaje" type="text" maxlength="30" required autocapitalize="characters" autocomplete="off" class="[&_input]:uppercase" />
        <span class="text-sm text-ink-muted">Se guarda sin espacios y en mayúsculas: 649 N queda 649N. No se repite con la misma nave.</span>
    </div>

    <div class="grid content-start gap-1.75">
        <x-wire-input id="{{ $idPrefix }}-eta" wire:model="form.eta" label="ETA (opcional)" type="date" />
        <span class="text-sm text-ink-muted">Solo la fecha. Sin ETA, el anuncio sale «Sin ETA» en la lista.</span>
    </div>

    {{--
        The week is worked out in the browser from the ETA being chosen, the same way the server counts it (criterion 12).
        WireUI does not pass x-bind to its input, so the wrapper writes the week into it.
    --}}
    <div x-effect="$el.querySelector('input').value = isoWeek($wire.form.eta)" class="grid content-start gap-1.75">
        <x-wire-input id="{{ $idPrefix }}-week" label="Semana" type="text" readonly tabindex="-1" class="[&_input]:font-medium" />
        <span class="text-sm text-ink-muted">Sale sola de la ETA.</span>
    </div>
</div>
