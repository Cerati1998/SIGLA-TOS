<div>
    <x-wire-modal-card title="Retorno de mantenimiento" wire:model="form.openModal">
        <form id="gps-device-maintenance-return-form" wire:submit="save" class="grid gap-4">
            @if ($gpsDevice !== null)
                @include('pages.gps-devices.partials.summary')

                @if ($gpsDevice->currentMaintenance !== null)
                    <dl class="m-0 grid grid-cols-2 gap-3">
                        <div class="flex min-w-0 flex-col gap-0.5">
                            <dt class="text-xs tracking-wider text-ink-muted uppercase">Salió</dt>
                            <dd class="m-0">{{ $gpsDevice->currentMaintenance->departed_on->format('d/m/Y') }}</dd>
                        </div>
                        <div class="flex min-w-0 flex-col gap-0.5">
                            <dt class="text-xs tracking-wider text-ink-muted uppercase">Previsto</dt>
                            <dd class="m-0">
                                {{ $gpsDevice->currentMaintenance->expected_return_on?->format('d/m/Y') ?? '—' }}
                                @if ($gpsDevice->currentMaintenance->isOverdue())
                                    <x-status-badge variant="danger">Atrasado</x-status-badge>
                                @endif
                            </dd>
                        </div>
                        <div class="col-span-2 flex min-w-0 flex-col gap-0.5">
                            <dt class="text-xs tracking-wider text-ink-muted uppercase">Motivo</dt>
                            <dd class="m-0 break-words">{{ $gpsDevice->currentMaintenance->reason }}</dd>
                        </div>
                    </dl>
                @endif
            @endif

            <x-wire-input id="gps-device-maintenance-returned-on" wire:model="form.returnedOn" label="Fecha de retorno" type="date" :min="$gpsDevice?->currentMaintenance?->departed_on->toDateString()" :max="\App\Models\GpsDeviceMaintenance::today()" required />
            <x-wire-textarea id="gps-device-maintenance-notes" wire:model="form.notes" label="Observación (opcional)" rows="3" maxlength="500" />
        </form>

        <x-slot:footer>
            <div class="flex justify-end gap-3">
                <flux:button type="button" x-on:click="close">Cancelar</flux:button>
                <flux:button variant="primary" type="submit" form="gps-device-maintenance-return-form" wire:loading.attr="disabled" wire:target="save">Registrar retorno</flux:button>
            </div>
        </x-slot:footer>
    </x-wire-modal-card>
</div>
