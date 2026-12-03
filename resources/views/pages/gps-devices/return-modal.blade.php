<div>
    <x-wire-modal-card title="Confirmar retorno" wire:model="form.openModal">
        <form id="gps-device-return-form" wire:submit="save" class="grid gap-4">
            @if ($gpsDevice !== null)
                @include('pages.gps-devices.partials.summary')

                @if ($gpsDevice->removal?->removalSummary() !== null)
                    <p class="m-0 flex gap-2.5 rounded-control bg-badge-info p-3.5 text-sm text-badge-info-ink">
                        <x-feather name="info" class="mt-0.5 size-4 flex-none" />
                        <span class="min-w-0 break-words">{{ $gpsDevice->removal->removalSummary() }}</span>
                    </p>
                @endif
            @endif

            <fieldset class="m-0 border-0 p-0">
                <legend class="mb-1.75 p-0 text-sm font-medium text-ink">¿Cómo queda el candado?</legend>
                <div class="grid gap-2.5 sm:grid-cols-2">
                    @foreach ([\App\Enums\GpsDeviceStatus::Available, \App\Enums\GpsDeviceStatus::InMaintenance] as $status)
                        <label for="gps-device-return-{{ $status->value }}" class="flex min-h-11 cursor-pointer items-center gap-2.5 rounded-control border border-control px-3 py-2 has-checked:border-2 has-checked:border-brand has-checked:bg-badge-info md:min-h-10.25">
                            <input id="gps-device-return-{{ $status->value }}" type="radio" wire:model="form.status" value="{{ $status->value }}" class="size-4 accent-brand">
                            <span>{{ $status->label() }}</span>
                        </label>
                    @endforeach
                </div>
                <flux:error name="form.status" />
            </fieldset>

            {{-- Disabled while hidden, so that the browser does not ask for its required fields. --}}
            <fieldset
                x-show="$wire.form.status === 'in_maintenance'"
                x-bind:disabled="$wire.form.status !== 'in_maintenance'"
                x-cloak
                class="m-0 grid min-w-0 gap-4 border-0 p-0"
            >
                <legend class="sr-only">Datos de la salida a mantenimiento</legend>
                @include('pages.gps-devices.partials.maintenance-fields', ['idPrefix' => 'gps-device-return'])
            </fieldset>

            <x-wire-textarea id="gps-device-return-notes" wire:model="form.notes" label="Observación (opcional)" rows="3" maxlength="500" />

            <span class="text-sm text-ink-muted">Quedará en tu sucursal: <strong>{{ $branchName }}</strong>.</span>
        </form>

        <x-slot:footer>
            <div class="flex justify-end gap-3">
                <flux:button type="button" x-on:click="close">Cancelar</flux:button>
                <flux:button variant="primary" type="submit" form="gps-device-return-form" wire:loading.attr="disabled" wire:target="save">Confirmar retorno</flux:button>
            </div>
        </x-slot:footer>
    </x-wire-modal-card>
</div>
