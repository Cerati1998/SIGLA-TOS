<div x-data="{ id: {{ $gpsDevice->id }} }" class="flex items-center gap-1 [&_a]:max-md:size-11 [&_button]:max-md:size-11">
    <x-wire-button primary :href="route('intranet.gps-devices.show', $gpsDevice->id)" wire:navigate title="Ver ficha" aria-label="Ver ficha de {{ $gpsDevice->code }}" xs>
        <i class="fa-solid fa-eye text-sm" aria-hidden="true"></i>
    </x-wire-button>
    <x-wire-button primary x-on:click="$dispatch('confirm-gps-device-return', { gpsDeviceId: id })" title="Confirmar retorno" aria-label="Confirmar retorno de {{ $gpsDevice->code }}" xs>
        <i class="fa-solid fa-check text-sm" aria-hidden="true"></i>
    </x-wire-button>
</div>
