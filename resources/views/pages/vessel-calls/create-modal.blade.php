<div>
    <x-wire-modal-card
        title="Nuevo anuncio de nave"
        name="vessel-call-create"
        wire:model="form.openModal"
        x-on:open="$wire.form.vesselId = null; $wire.form.voyage = ''; $wire.form.eta = ''"
        x-on:close="$wire.$errors.any() && $wire.clearErrors()"
    >
        <form id="vessel-call-create-form" wire:submit="save" class="grid gap-4">
            {{-- A vessel created with «Agregar» is chosen here: the vessel window tells its id with the vessel-created event. --}}
            <div x-on:vessel-created.window="$wire.form.vesselId = $event.detail.vesselId" class="grid gap-1.75">
                <x-wire-select
                    id="vessel-call-create-vessel"
                    wire:model="form.vesselId"
                    label="Nave"
                    placeholder="Busca por nombre o número IMO"
                    :async-data="['api' => route('intranet.vessels.options'), 'method' => 'POST']"
                    option-label="name"
                    option-value="id"
                    option-description="description"
                >
                    <x-slot:corner>
                        @can(\App\Enums\Permission::VesselsManage->value)
                            <x-label-link x-on:click="$openModal('vessel-create')">+ Agregar</x-label-link>
                        @endcan
                    </x-slot:corner>
                </x-wire-select>
                <span class="text-sm text-ink-muted">Busca entre las naves activas.</span>
            </div>

            <x-pages::vessel-calls.fields id-prefix="vessel-call-create" />
        </form>

        <x-slot:footer>
            <div class="flex justify-end gap-3">
                <flux:button type="button" x-on:click="close">Cancelar</flux:button>
                <flux:button variant="primary" type="submit" form="vessel-call-create-form" wire:loading.attr="disabled" wire:target="save">Guardar</flux:button>
            </div>
        </x-slot:footer>
    </x-wire-modal-card>
</div>
