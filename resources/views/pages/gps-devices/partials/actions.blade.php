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
            @can(\App\Enums\Permission::GpsDevicesManage->value)
                <flux:menu.item x-on:click="$dispatch('edit-gps-device', { gpsDeviceId: id })">
                    <i class="fa-solid fa-pen fa-fw me-2.5 text-sm text-positive-600" aria-hidden="true"></i> Editar
                </flux:menu.item>
            @endcan
            @can(\App\Enums\Permission::GpsDevicesCheckConnectivity->value)
                <flux:menu.item x-on:click="$dispatch('show-gps-device-connectivity', { gpsDeviceId: id })">
                    <i class="fa-solid fa-tower-broadcast fa-fw me-2.5 text-sm text-brand" aria-hidden="true"></i> Conectividad
                </flux:menu.item>
            @endcan

            @if ($gpsDevice->trashed())
                @can(\App\Enums\Permission::GpsDevicesDeactivate->value)
                    <flux:menu.item x-on:click="$wire.reactivate(id)" wire:loading.attr="disabled" wire:target="deactivate,reactivate">
                        <i class="fa-solid fa-rotate-left fa-fw me-2.5 text-sm text-brand" aria-hidden="true"></i> Reactivar
                    </flux:menu.item>
                @endcan
            @elseif ($gpsDevice->isAvailable())
                @can(\App\Enums\Permission::GpsDevicesReserve->value)
                    <flux:menu.item x-on:click="$dispatch('reserve-gps-device', { gpsDeviceId: id })">
                        <i class="fa-solid fa-bookmark fa-fw me-2.5 text-sm text-brand" aria-hidden="true"></i> Reservar
                    </flux:menu.item>
                @endcan
                @can(\App\Enums\Permission::GpsDevicesMaintenance->value)
                    <flux:menu.item x-on:click="$dispatch('send-gps-device-to-maintenance', { gpsDeviceId: id })">
                        <i class="fa-solid fa-wrench fa-fw me-2.5 text-sm text-brand" aria-hidden="true"></i> Enviar a mantenimiento
                    </flux:menu.item>
                @endcan
                @can(\App\Enums\Permission::GpsDevicesDeactivate->value)
                    <flux:menu.item variant="danger" x-on:click="confirmAction('¿Desactivar ' + code + '?', 'Queda de baja: ya no se podrá despachar ni instalar. Su historial se conserva.', () => $wire.deactivate(id))" wire:loading.attr="disabled" wire:target="deactivate,reactivate">
                        <i class="fa-solid fa-ban fa-fw me-2.5 text-sm text-danger" aria-hidden="true"></i> Desactivar
                    </flux:menu.item>
                @endcan
            @elseif ($gpsDevice->isReserved())
                {{-- What the reservation does not allow is shown off, with why (H53). --}}
                @can(\App\Enums\Permission::GpsDevicesReserve->value)
                    <flux:menu.item x-on:click="$dispatch('release-gps-device-reservation', { gpsDeviceId: id })">
                        <i class="fa-solid fa-rotate-left fa-fw me-2.5 text-sm text-brand" aria-hidden="true"></i> Liberar reserva
                    </flux:menu.item>
                @endcan
                @foreach (array_filter([
                    \Illuminate\Support\Facades\Gate::allows(\App\Enums\Permission::GpsDevicesMaintenance->value) ? ['icon' => 'fa-wrench', 'label' => 'Enviar a mantenimiento'] : null,
                    \Illuminate\Support\Facades\Gate::allows(\App\Enums\Permission::GpsDevicesDeactivate->value) ? ['icon' => 'fa-ban', 'label' => 'Desactivar'] : null,
                ]) as $blocked)
                    <flux:menu.item disabled>
                        <i class="fa-solid {{ $blocked['icon'] }} fa-fw me-2.5 text-sm text-ink-muted" aria-hidden="true"></i>
                        <span class="flex flex-col">
                            <span>{{ $blocked['label'] }}</span>
                            <span class="text-xs font-normal text-ink-muted">Libera la reserva primero</span>
                        </span>
                    </flux:menu.item>
                @endforeach
            @elseif ($gpsDevice->status === \App\Enums\GpsDeviceStatus::InMaintenance)
                @can(\App\Enums\Permission::GpsDevicesMaintenance->value)
                    <flux:menu.item x-on:click="$dispatch('return-gps-device-from-maintenance', { gpsDeviceId: id })">
                        <i class="fa-solid fa-rotate-left fa-fw me-2.5 text-sm text-brand" aria-hidden="true"></i> Retorno de mantenimiento
                    </flux:menu.item>
                @endcan
            @elseif ($gpsDevice->status === \App\Enums\GpsDeviceStatus::Removed)
                @can(\App\Enums\Permission::GpsDevicesConfirmReturn->value)
                    <flux:menu.item x-on:click="$dispatch('confirm-gps-device-return', { gpsDeviceId: id })">
                        <i class="fa-solid fa-check fa-fw me-2.5 text-sm text-brand" aria-hidden="true"></i> Confirmar retorno
                    </flux:menu.item>
                @endcan
            @elseif ($gpsDevice->canBeReassigned())
                @can(\App\Enums\Permission::GpsDevicesReassign->value)
                    <flux:menu.item x-on:click="$dispatch('reassign-gps-device', { gpsDeviceId: id })">
                        <i class="fa-solid fa-right-left fa-fw me-2.5 text-sm text-brand" aria-hidden="true"></i> Reasignar
                    </flux:menu.item>
                @endcan

                @if ($gpsDevice->canBeRemovedManually())
                    @can(\App\Enums\Permission::GpsDevicesRemove->value)
                        <flux:menu.item x-on:click="$dispatch('remove-gps-device', { gpsDeviceId: id })">
                            <i class="fa-solid fa-lock-open fa-fw me-2.5 text-sm text-brand" aria-hidden="true"></i> Registrar retiro
                        </flux:menu.item>
                    @endcan
                @endif
            @endif
        </flux:menu>
    </flux:dropdown>
</div>
