<div>
    <x-wire-modal-card title="Reasignar candado" wire:model="form.openModal">
        <form id="gps-device-reassign-form" x-data="gpsDeviceReassignment" x-on:submit.prevent="askToReassign" class="grid gap-4" novalidate>
            @if ($assignment !== null)
                @php
                    $certification = $assignment->kit?->certification;
                    $gpsDevice = $assignment->gpsDevice;
                @endphp

                <dl class="m-0 grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <div class="flex min-w-0 flex-col gap-0.5">
                        <dt class="text-xs tracking-wider text-ink-muted uppercase">Kit</dt>
                        <dd class="m-0 font-semibold break-words" x-ref="kit">{{ $assignment->kit?->pouch_code }}</dd>
                    </div>
                    <div class="flex min-w-0 flex-col gap-0.5">
                        <dt class="text-xs tracking-wider text-ink-muted uppercase">Contenedor</dt>
                        <dd class="m-0 break-words">{{ $certification->container ?? '—' }}</dd>
                    </div>
                    <div class="flex min-w-0 flex-col gap-0.5">
                        <dt class="text-xs tracking-wider text-ink-muted uppercase">Certificación</dt>
                        <dd class="m-0">{{ $certification?->status()->label() ?? 'Sin certificación' }}</dd>
                    </div>
                </dl>

                <div class="grid gap-1.75">
                    <span class="text-sm font-medium text-ink">Sale</span>
                    @include('pages.gps-devices.partials.summary')
                    <span hidden x-ref="outgoing">{{ $gpsDevice->code }}</span>
                </div>
            @endif

            <div class="grid gap-1.75">
                <x-wire-select
                    id="gps-device-reassign-replacement"
                    wire:model="form.replacementId"
                    x-on:selected="rememberReplacement"
                    label="Entra"
                    placeholder="Elige un candado"
                    :async-data="['api' => route('intranet.gps-devices.available-options'), 'method' => 'POST', 'alwaysFetch' => true]"
                    option-label="name"
                    option-value="id"
                    option-description="description"
                    empty-message="No hay candados Disponibles en tu sucursal."
                />
                <span class="text-sm text-ink-muted">Solo candados Disponibles de tu sucursal.</span>
            </div>

            <x-wire-textarea id="gps-device-reassign-reason" wire:model="form.reason" label="Motivo" rows="3" maxlength="500" required />

            @if ($assignment !== null)
                <p class="m-0 flex gap-2.5 rounded-control bg-badge-info p-3.5 text-sm text-badge-info-ink">
                    <x-feather name="info" class="mt-0.5 size-4 flex-none" />
                    <span>
                        <strong>{{ $gpsDevice->code }}</strong> pasa a Retirado hasta que confirmes su retorno.
                        <strong x-text="replacementLabel">El que entra</strong>
                        @if ($certification?->isClosed())
                            queda Instalado, como asumido, porque la certificación está {{ $certification->isInReinspection() ? 'en reinspección' : 'cerrada' }}.
                        @else
                            queda Despachado con el kit.
                        @endif
                    </span>
                </p>
            @endif
        </form>

        <x-slot:footer>
            <div class="flex justify-end gap-3">
                <flux:button type="button" x-on:click="close">Cancelar</flux:button>
                <flux:button variant="primary" type="submit" form="gps-device-reassign-form" wire:loading.attr="disabled" wire:target="save">Reasignar</flux:button>
            </div>
        </x-slot:footer>
    </x-wire-modal-card>
</div>

@script
<script>
    Alpine.data('gpsDeviceReassignment', () => ({
        replacementCode: '',

        get replacementLabel() {
            return this.$wire.form.replacementId ? this.replacementCode : 'El que entra';
        },

        rememberReplacement(event) {
            this.replacementCode = event.detail.label.split(' · ')[0];
        },

        /**
         * Ask before replacing. With something missing it goes to the server, which says what.
         */
        askToReassign() {
            if (!this.$wire.form.replacementId || this.$wire.form.reason.trim() === '') {
                this.$wire.save();

                return;
            }

            confirmAction(
                '¿Reasignar el candado?',
                `${this.$refs.outgoing.textContent} sale y ${this.replacementCode} entra en ${this.$refs.kit.textContent}.`,
                () => this.$wire.save(),
            );
        },
    }));
</script>
@endscript
