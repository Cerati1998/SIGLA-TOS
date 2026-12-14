<div>
    <x-wire-modal-card
        title="Nueva sección de reporte"
        name="shipping-report-section-create"
        wire:model="form.openModal"
        x-on:open="$wire.form.name = ''; $wire.form.securityDeviceTypeId = null"
        x-on:close="$wire.$errors.any() && $wire.clearErrors()"
    >
        <form id="shipping-report-section-create-form" wire:submit="save" class="grid gap-4">
            <x-pages::shipping-report-sections.fields id-prefix="shipping-report-section-create" :types="$types" />
        </form>

        <x-slot:footer>
            <div class="flex justify-end gap-3">
                <flux:button type="button" x-on:click="close">Cancelar</flux:button>
                <flux:button variant="primary" type="submit" form="shipping-report-section-create-form" wire:loading.attr="disabled" wire:target="save">Guardar</flux:button>
            </div>
        </x-slot:footer>
    </x-wire-modal-card>
</div>
