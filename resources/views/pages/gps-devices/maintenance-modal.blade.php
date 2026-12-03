<div>
    <x-wire-modal-card title="Enviar a mantenimiento" wire:model="form.openModal">
        <form id="gps-device-maintenance-form" wire:submit="save" class="grid gap-4">
            @if ($gpsDevice !== null)
                @include('pages.gps-devices.partials.summary')
            @endif

            @include('pages.gps-devices.partials.maintenance-fields', ['idPrefix' => 'gps-device-maintenance'])
        </form>

        <x-slot:footer>
            <div class="flex justify-end gap-3">
                <flux:button type="button" x-on:click="close">Cancelar</flux:button>
                <flux:button variant="primary" type="submit" form="gps-device-maintenance-form" wire:loading.attr="disabled" wire:target="save">Enviar a mantenimiento</flux:button>
            </div>
        </x-slot:footer>
    </x-wire-modal-card>
</div>
