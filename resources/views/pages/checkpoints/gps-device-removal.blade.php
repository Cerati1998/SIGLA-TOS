<div x-data="gpsDeviceRemoval">
    @if ($assignment !== null && $assignment->released_at !== null)
        <p role="status" class="m-0 flex items-start gap-2.5 rounded-control bg-badge-success p-3.5 text-sm text-badge-success-ink">
            <x-feather name="check-circle" class="mt-0.5 size-4 shrink-0" />
            <span><strong>{{ $assignment->gpsDevice->code }}</strong> · {{ $assignment->lastTripMovement?->description() ?? 'Retirado' }}</span>
        </p>
    @elseif ($assignment !== null && ! $readOnly)
        <div class="flex flex-col gap-3 rounded-card bg-badge-warning p-4 shadow-card">
            <div class="flex items-center gap-3 text-badge-warning-ink">
                <i class="fa-solid fa-lock text-2xl" aria-hidden="true"></i>
                <span class="flex flex-col gap-0.5">
                    <strong class="font-heading text-lg font-medium">Retira el candado {{ $assignment->gpsDevice->code }}</strong>
                    <span class="text-sm">{{ $assignment->gpsDevice->gpsDeviceModel->name }} · {{ $assignment->gpsDevice->gpsDeviceModel->category->label() }}</span>
                </span>
            </div>
            <button type="button" x-on:click="askRemoved" data-code="{{ $assignment->gpsDevice->code }}" wire:loading.attr="disabled" wire:target="confirmRemoved"
                class="inline-flex h-13 w-full items-center justify-center rounded-control bg-brand px-4 text-base font-medium text-white disabled:opacity-50 md:h-10.25">
                Candado retirado
            </button>
            <p class="m-0 text-caption text-ink-muted">Opcional: si no lo confirmas, queda Retirado al cerrar el checkpoint, como asumido.</p>
        </div>
    @endif
</div>

@script
<script>
    Alpine.data('gpsDeviceRemoval', () => ({
        askRemoved(event) {
            confirmAction(`¿Retiraste ${event.currentTarget.dataset.code}?`, 'Quedará como retirado por ti. Bodega confirma después su retorno.', () => this.$wire.confirmRemoved());
        },
    }));
</script>
@endscript
