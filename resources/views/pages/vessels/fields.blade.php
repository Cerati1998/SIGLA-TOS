@props([
    'idPrefix',
])

<div class="grid gap-1.75">
    <x-wire-input id="{{ $idPrefix }}-name" wire:model="form.name" label="Nombre" type="text" maxlength="100" required autofocus autocomplete="off" class="[&_input]:uppercase" />
    <span class="text-sm text-ink-muted">Se guarda en mayúsculas, con un solo espacio entre palabras. No se repite, aunque la otra esté desactivada.</span>
</div>

<x-wire-native-select id="{{ $idPrefix }}-type" wire:model="form.type" label="Tipo de nave (opcional)" :options="['' => 'Sin tipo'] + \App\Enums\VesselType::options()" option-key-value />

<div class="grid gap-4 md:grid-cols-2">
    <div x-digits-only class="grid content-start gap-1.75">
        <x-wire-input id="{{ $idPrefix }}-imo-number" wire:model="form.imoNumber" label="Número IMO (opcional)" type="text" inputmode="numeric" maxlength="7" autocomplete="off" />
        <span class="text-sm text-ink-muted">Solo números, 7 dígitos. No se repite en otra nave.</span>
    </div>

    <div x-alphanumeric-only class="grid content-start gap-1.75">
        <x-wire-input id="{{ $idPrefix }}-call-sign" wire:model="form.callSign" label="Call sign (opcional)" type="text" maxlength="7" autocapitalize="characters" autocomplete="off" class="[&_input]:uppercase" />
        <span class="text-sm text-ink-muted">Letras y números, hasta 7. Se guarda en mayúsculas.</span>
    </div>
</div>
