<div>
    <x-wire-modal-card title="Editar nave" wire:model="form.openModal">
        <form id="vessel-edit-form" wire:submit="save" class="grid gap-4">
            <x-pages::vessels.fields id-prefix="vessel-edit" />
        </form>

        <x-slot:footer>
            <div class="flex justify-end gap-3">
                <flux:button type="button" x-on:click="close">Cancelar</flux:button>
                <flux:button variant="primary" type="submit" form="vessel-edit-form" wire:loading.attr="disabled" wire:target="save">Guardar</flux:button>
            </div>
        </x-slot:footer>
    </x-wire-modal-card>
</div>
