{{-- Its options are four or more, so they go in a menu, over the table (H47). --}}
<div x-data="{ id: {{ $gpsDevice->id }}, code: @js($gpsDevice->code) }">
    <flux:dropdown position="bottom" align="end">
        <x-wire-button primary title="Acciones" aria-label="Acciones de {{ $gpsDevice->code }}" xs class="max-md:size-11">
            <i class="fa-solid fa-ellipsis-vertical text-sm" aria-hidden="true"></i>
        </x-wire-button>

        <flux:menu class="[&_button]:min-h-11 [&_a]:min-h-11">
            <flux:menu.item :href="route('intranet.gps-devices.show', $gpsDevice->id)" wire:navigate>
                <i class="fa-solid fa-eye fa-fw me-2.5 text-sm text-brand" aria-hidden="true"></i> Ver ficha
            </flux:menu.item>
            <flux:menu.item x-on:click="$dispatch('edit-gps-device', { gpsDeviceId: id })">
                <i class="fa-solid fa-pen fa-fw me-2.5 text-sm text-positive-600" aria-hidden="true"></i> Editar
            </flux:menu.item>
            <flux:menu.item x-on:click="$dispatch('show-gps-device-connectivity', { gpsDeviceId: id })">
                <i class="fa-solid fa-tower-broadcast fa-fw me-2.5 text-sm text-brand" aria-hidden="true"></i> Conectividad
            </flux:menu.item>

            @if ($gpsDevice->trashed())
                <flux:menu.item x-on:click="$wire.reactivate(id)" wire:loading.attr="disabled" wire:target="deactivate,reactivate">
                    <i class="fa-solid fa-rotate-left fa-fw me-2.5 text-sm text-brand" aria-hidden="true"></i> Reactivar
                </flux:menu.item>
            @elseif ($gpsDevice->isAvailable())
                <flux:menu.item x-on:click="$dispatch('reserve-gps-device', { gpsDeviceId: id })">
                    <i class="fa-solid fa-bookmark fa-fw me-2.5 text-sm text-brand" aria-hidden="true"></i> Reservar
                </flux:menu.item>
                <flux:menu.item x-on:click="$dispatch('send-gps-device-to-maintenance', { gpsDeviceId: id })">
                    <i class="fa-solid fa-wrench fa-fw me-2.5 text-sm text-brand" aria-hidden="true"></i> Enviar a mantenimiento
                </flux:menu.item>
                <flux:menu.item variant="danger" x-on:click="confirmAction('¿Desactivar ' + code + '?', 'Queda de baja: ya no se podrá despachar ni instalar. Su historial se conserva.', () => $wire.deactivate(id))" wire:loading.attr="disabled" wire:target="deactivate,reactivate">
                    <i class="fa-solid fa-ban fa-fw me-2.5 text-sm text-danger" aria-hidden="true"></i> Desactivar
                </flux:menu.item>
            @elseif ($gpsDevice->isReserved())
                {{-- What the reservation does not allow is shown off, with why (H53). --}}
                <flux:menu.item x-on:click="$dispatch('release-gps-device-reservation', { gpsDeviceId: id })">
                    <i class="fa-solid fa-rotate-left fa-fw me-2.5 text-sm text-brand" aria-hidden="true"></i> Liberar reserva
                </flux:menu.item>
                @foreach ([['icon' => 'fa-wrench', 'label' => 'Enviar a mantenimiento'], ['icon' => 'fa-ban', 'label' => 'Desactivar']] as $blocked)
                    <flux:menu.item disabled>
                        <i class="fa-solid {{ $blocked['icon'] }} fa-fw me-2.5 text-sm text-ink-muted" aria-hidden="true"></i>
                        <span class="flex flex-col">
                            <span>{{ $blocked['label'] }}</span>
                            <span class="text-xs font-normal text-ink-muted">Libera la reserva primero</span>
                        </span>
                    </flux:menu.item>
                @endforeach
            @elseif ($gpsDevice->status === \App\Enums\GpsDeviceStatus::InMaintenance)
                <flux:menu.item x-on:click="$dispatch('return-gps-device-from-maintenance', { gpsDeviceId: id })">
                    <i class="fa-solid fa-rotate-left fa-fw me-2.5 text-sm text-brand" aria-hidden="true"></i> Retorno de mantenimiento
                </flux:menu.item>
            @elseif ($gpsDevice->status === \App\Enums\GpsDeviceStatus::Removed)
                <flux:menu.item x-on:click="$dispatch('confirm-gps-device-return', { gpsDeviceId: id })">
                    <i class="fa-solid fa-check fa-fw me-2.5 text-sm text-brand" aria-hidden="true"></i> Confirmar retorno
                </flux:menu.item>
            @elseif ($gpsDevice->canBeReassigned())
                <flux:menu.item x-on:click="$dispatch('reassign-gps-device', { gpsDeviceId: id })">
                    <i class="fa-solid fa-right-left fa-fw me-2.5 text-sm text-brand" aria-hidden="true"></i> Reasignar
                </flux:menu.item>

                @if ($gpsDevice->canBeRemovedManually())
                    <flux:menu.item x-on:click="$dispatch('remove-gps-device', { gpsDeviceId: id })">
                        <i class="fa-solid fa-lock-open fa-fw me-2.5 text-sm text-brand" aria-hidden="true"></i> Registrar retiro
                    </flux:menu.item>
                @endif
            @endif
        </flux:menu>
    </flux:dropdown>
</div>
