{{-- On opening, the photo the device already has is shown; removing it marks it to be forgotten when saving. --}}
<div
    x-data="photoField('form.photo', 'form.thumbnail', () => $wire.form.code || 'Dispositivo GPS')"
    x-init="$watch(() => $wire.form.openModal, (open) => open && ($wire.form.savedThumbnailUrl ? showSaved($wire.form.savedPhotoUrl, $wire.form.savedThumbnailUrl) : forget()))"
    x-on:photo-removed="$wire.form.removePhoto = true"
>
    <x-wire-modal-card title="Editar dispositivo GPS" wire:model="form.openModal">
        <form id="gps-device-edit-form" wire:submit="save" class="grid gap-4">
            @if ($form->branchLockedBy !== null && $form->branchNote === null)
                <p role="status" class="m-0 flex gap-2.5 rounded-control bg-badge-info p-3.5 text-sm leading-normal text-badge-info-ink">
                    <x-feather name="info" class="mt-0.5 size-4.5 flex-none" />
                    <span><strong>{{ $form->code }}</strong> está {{ $form->branchLockedBy }}: no se desactiva ni se cambia de sucursal hasta que vuelva a estar Disponible.</span>
                </p>
            @endif

            <x-pages::gps-devices.fields id-prefix="gps-device-edit" :branches="$form->branches()" :branch-locked-by="$form->branchLockedBy" :branch-note="$form->branchNote" />
        </form>

        <x-slot:footer>
            <div class="flex justify-end gap-3">
                <flux:button type="button" x-on:click="close">Cancelar</flux:button>
                <flux:button variant="primary" type="submit" form="gps-device-edit-form" wire:loading.attr="disabled" wire:target="save" x-bind:disabled="uploading">Guardar</flux:button>
            </div>
        </x-slot:footer>
    </x-wire-modal-card>
</div>
