<div>
    <x-wire-modal-card title="Reservar candado" wire:model="form.openModal">
        <form id="gps-device-reservation-form" wire:submit="save" class="grid gap-4">
            @if ($gpsDevice !== null)
                @include('pages.gps-devices.partials.summary', ['withBranch' => true])
            @endif

            <x-wire-textarea id="gps-device-reservation-reason" wire:model="form.reason" label="Motivo de la reserva" rows="3" maxlength="500" required />

            <p role="status" class="m-0 flex gap-2.5 rounded-control bg-badge-info p-3.5 text-sm leading-normal text-badge-info-ink">
                <x-feather name="info" class="mt-0.5 size-4.5 flex-none" />
                <span>Mientras está reservado no se puede despachar, reasignar, enviar a mantenimiento, desactivar ni cambiar de sucursal. La reserva no vence: sigue hasta que alguien la libere.</span>
            </p>
        </form>

        <x-slot:footer>
            <div class="flex justify-end gap-3">
                <flux:button type="button" x-on:click="close">Cancelar</flux:button>
                <flux:button variant="primary" type="submit" form="gps-device-reservation-form" wire:loading.attr="disabled" wire:target="save">Reservar</flux:button>
            </div>
        </x-slot:footer>
    </x-wire-modal-card>
</div>
