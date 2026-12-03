<div>
    <x-wire-modal-card title="Registrar retiro" wire:model="form.openModal">
        <form id="gps-device-removal-form" wire:submit="save" class="grid gap-4">
            @if ($gpsDevice !== null)
                @include('pages.gps-devices.partials.summary', ['kit' => $gpsDevice->activeAssignment?->kit])
            @endif

            <x-wire-textarea id="gps-device-removal-reason" wire:model="form.reason" label="Motivo" rows="3" maxlength="500" required />
        </form>

        <x-slot:footer>
            <div class="flex justify-end gap-3">
                <flux:button type="button" x-on:click="close">Cancelar</flux:button>
                <flux:button variant="primary" type="submit" form="gps-device-removal-form" wire:loading.attr="disabled" wire:target="save">Registrar retiro</flux:button>
            </div>
        </x-slot:footer>
    </x-wire-modal-card>
</div>
