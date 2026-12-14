@props([
    'idPrefix',
    'types',
])

<div class="grid gap-1.75">
    <x-wire-input id="{{ $idPrefix }}-name" wire:model="form.name" label="Nombre" type="text" maxlength="100" required autofocus autocomplete="off" />
    <span class="text-sm text-ink-muted">Como lo escribe la naviera en su archivo. No se repite, aunque la otra esté desactivada.</span>
</div>

<div class="grid gap-1.75">
    <x-wire-native-select id="{{ $idPrefix }}-type" wire:model="form.securityDeviceTypeId" label="Tipo de dispositivo" :options="['' => 'Elige un tipo'] + $types" option-key-value required />
    <span class="text-sm text-ink-muted">Cada sección toma del kit un dispositivo de este tipo, por serie de menor a mayor.</span>
</div>
