<div>
    <x-wire-modal-card title="Editar anuncio de nave" wire:model="form.openModal">
        <form id="vessel-call-edit-form" wire:submit="save" class="grid gap-4">
            <div class="grid gap-1.75">
                <x-wire-input id="vessel-call-edit-vessel" label="Nave" type="text" :value="$form->vesselName" readonly />
                <span class="text-sm text-ink-muted">La nave no cambia: se editan el viaje y la ETA.</span>
            </div>

            <x-pages::vessel-calls.fields id-prefix="vessel-call-edit" />
        </form>

        <x-slot:footer>
            <div class="flex justify-end gap-3">
                <flux:button type="button" x-on:click="close">Cancelar</flux:button>
                <flux:button variant="primary" type="submit" form="vessel-call-edit-form" wire:loading.attr="disabled" wire:target="save">Guardar</flux:button>
            </div>
        </x-slot:footer>
    </x-wire-modal-card>
</div>
