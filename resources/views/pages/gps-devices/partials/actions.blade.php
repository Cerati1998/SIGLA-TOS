<div x-data="{ id: {{ $gpsDevice->id }}, code: @js($gpsDevice->code) }" class="flex items-center gap-1 [&_button]:max-md:size-11">
    <x-wire-button positive x-on:click="$dispatch('edit-gps-device', { gpsDeviceId: id })" title="Editar" aria-label="Editar" xs>
        <i class="fa-solid fa-pen text-sm" aria-hidden="true"></i>
    </x-wire-button>

    <x-wire-button primary x-on:click="$dispatch('show-gps-device-connectivity', { gpsDeviceId: id })" title="Conectividad" aria-label="Conectividad" xs>
        <i class="fa-solid fa-tower-broadcast text-sm" aria-hidden="true"></i>
    </x-wire-button>

    @if ($gpsDevice->trashed())
        <x-wire-button primary x-on:click="$wire.reactivate(id)" wire:loading.attr="disabled" wire:target="deactivate,reactivate" title="Reactivar" aria-label="Reactivar" xs>
            <i class="fa-solid fa-rotate-left text-sm" aria-hidden="true"></i>
        </x-wire-button>
    @elseif ($gpsDevice->isAvailable())
        <x-wire-button negative x-on:click="confirmAction('¿Desactivar ' + code + '?', 'Queda de baja: ya no se podrá despachar ni instalar. Su historial se conserva.', () => $wire.deactivate(id))" wire:loading.attr="disabled" wire:target="deactivate,reactivate" title="Desactivar" aria-label="Desactivar" xs>
            <i class="fa-solid fa-ban text-sm" aria-hidden="true"></i>
        </x-wire-button>
    @endif
</div>
