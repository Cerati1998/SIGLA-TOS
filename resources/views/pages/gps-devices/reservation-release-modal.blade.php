<div>
    <x-wire-modal-card title="Liberar reserva" wire:model="form.openModal">
        <form id="gps-device-reservation-release-form" wire:submit="save" class="grid gap-4">
            @if ($gpsDevice !== null)
                @include('pages.gps-devices.partials.summary', ['withBranch' => true])

                @if ($gpsDevice->isReserved() && $gpsDevice->reservation !== null)
                    <dl class="m-0 grid grid-cols-2 gap-3">
                        <div class="flex min-w-0 flex-col gap-0.5">
                            <dt class="text-xs tracking-wider text-ink-muted uppercase">Reservado por</dt>
                            <dd class="m-0 break-words">{{ $gpsDevice->reservation->user->name }}</dd>
                        </div>
                        <div class="flex min-w-0 flex-col gap-0.5">
                            <dt class="text-xs tracking-wider text-ink-muted uppercase">Desde</dt>
                            <dd class="m-0">{{ $gpsDevice->reservation->happenedAt() }}</dd>
                        </div>
                        <div class="col-span-2 flex min-w-0 flex-col gap-0.5">
                            <dt class="text-xs tracking-wider text-ink-muted uppercase">Motivo de la reserva</dt>
                            <dd class="m-0 break-words">{{ $gpsDevice->reservation->reason }}</dd>
                        </div>
                    </dl>
                @endif
            @endif

            <x-wire-textarea id="gps-device-reservation-release-reason" wire:model="form.reason" label="Motivo para liberar" rows="3" maxlength="500" required />

            <p role="status" class="m-0 flex gap-2.5 rounded-control bg-badge-info p-3.5 text-sm leading-normal text-badge-info-ink">
                <x-feather name="info" class="mt-0.5 size-4.5 flex-none" />
                <span>El candado vuelve a Disponible y ya se puede despachar.</span>
            </p>
        </form>

        <x-slot:footer>
            <div class="flex justify-end gap-3">
                <flux:button type="button" x-on:click="close">Cancelar</flux:button>
                <flux:button variant="primary" type="submit" form="gps-device-reservation-release-form" wire:loading.attr="disabled" wire:target="save">Liberar reserva</flux:button>
            </div>
        </x-slot:footer>
    </x-wire-modal-card>
</div>
