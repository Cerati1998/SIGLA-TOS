<div>
    <x-wire-modal-card
        title="Nueva nave"
        name="vessel-create"
        wire:model="form.openModal"
        x-on:open="$wire.form.name = ''; $wire.form.type = ''; $wire.form.imoNumber = ''; $wire.form.callSign = ''"
        x-on:close="$wire.$errors.any() && $wire.clearErrors()"
    >
        <form id="vessel-create-form" wire:submit="save" class="grid gap-4">
            <x-pages::vessels.fields id-prefix="vessel-create" />
        </form>

        <x-slot:footer>
            <div class="flex justify-end gap-3">
                <flux:button type="button" x-on:click="close">Cancelar</flux:button>
                <flux:button variant="primary" type="submit" form="vessel-create-form" wire:loading.attr="disabled" wire:target="save">Guardar</flux:button>
            </div>
        </x-slot:footer>
    </x-wire-modal-card>
</div>
