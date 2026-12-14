<div>
    <x-wire-modal-card
        title="Nuevo embarcador"
        name="shipper-create"
        wire:model="form.openModal"
        x-on:open="$wire.form.documentNumber = ''; $wire.form.businessName = ''; $wire.form.address = ''; $wire.form.email = ''; $wire.form.phone = ''; $wire.form.lookupStatus = null"
        x-on:close="($wire.$errors.any() || $wire.form.lookedUpDocument !== null) && $wire.clearErrors()"
    >
        <form id="shipper-create-form" wire:submit="save" class="grid gap-4">
            <x-pages::shippers.fields id-prefix="shipper-create" />
        </form>

        <x-slot:footer>
            <div class="flex justify-end gap-3">
                <flux:button type="button" x-on:click="close">Cancelar</flux:button>
                <flux:button variant="primary" type="submit" form="shipper-create-form" wire:loading.attr="disabled" wire:target="save,lookup">Guardar</flux:button>
            </div>
        </x-slot:footer>
    </x-wire-modal-card>
</div>
