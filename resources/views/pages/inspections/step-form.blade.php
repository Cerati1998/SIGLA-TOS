@php
    $steps = $this->steps;
    $extras = $this->extras;
    $current = fn ($step) => $step->photos->whereNull('superseded_by_replacement_id');
    $total = $steps->count();
    $done = $steps->filter(fn ($step) => $current($step)->isNotEmpty())->count();
    $firstPending = $steps->search(fn ($step) => $current($step)->isEmpty());
    $tone = $type === \App\Enums\CertificationSectionType::Internal ? 'purple' : 'info';
    $reinspection = $this->reinspection;
    $extraDispatches = $reinspection === null ? [] : $this->extraDispatches;
    $readOnly = $certification->isReadOnly() && $reinspection === null;
    $oldLabel = fn ($photo): string => $photo->supersedingReplacement?->isFromReinspection() ? 'antes de la reinspección' : 'antes del reemplazo';
    $viewed = function ($step, $photo, bool $old) use ($oldLabel): array {
        $uploadedAt = $photo->created_at->timezone(config('app.display_timezone'));

        return [
            'stepId' => $step->id,
            'photoId' => $photo->id,
            'section' => $old ? $step->section->name.' · '.$oldLabel($photo) : $step->section->name,
            'url' => route('intranet.certification-photos.show', $photo),
            'by' => $photo->uploader->name,
            'at' => $uploadedAt->format('d/m/Y').' a las '.$uploadedAt->format('H:i'),
            'old' => $old,
        ];
    };
@endphp

<div x-data="inspectionSteps({ total: {{ $total }}, container: @js($certification->container), closed: @js($readOnly), group: 'certification-{{ $certification->id }}', sections: @js($steps->mapWithKeys(fn ($step) => [$step->id => ['url' => route('intranet.certification-photos.store', $step), 'label' => $step->section->name]])) })" data-start="{{ $firstPending === false ? 0 : $firstPending }}"
    class="flex flex-col gap-4 max-md:pb-28">

    <input type="file" accept="image/*" capture="environment" x-ref="camera" x-on:change="captured" class="hidden" aria-hidden="true" tabindex="-1">

    @if ($reinspection !== null)
        <p class="m-0 flex items-start gap-2.5 rounded-control bg-badge-warning p-3.5 text-sm text-badge-warning-ink">
            <x-feather name="alert-triangle" class="mt-0.5 size-4 shrink-0" />
            <span>Reinspección iniciada en el checkpoint el {{ $reinspection->created_at?->timezone(config('app.display_timezone'))->format('d/m/Y') }} a las {{ $reinspection->created_at?->timezone(config('app.display_timezone'))->format('H:i') }} por <strong>{{ $reinspection->starter->name }}</strong>. Motivo: «{{ $reinspection->reason }}».</span>
        </p>
    @elseif ($certification->isAnnulled())
        <p class="m-0 flex items-start gap-2.5 rounded-control bg-badge-danger p-3.5 text-sm text-badge-danger-ink">
            <x-feather name="slash" class="mt-0.5 size-4 shrink-0" />
            <span>Asignación anulada: solo lectura.</span>
        </p>
    @elseif ($certification->isClosed())
        <p class="m-0 flex items-start gap-2.5 rounded-control bg-badge-success p-3.5 text-sm text-badge-success-ink">
            <x-feather name="lock" class="mt-0.5 size-4 shrink-0" />
            <span>Certificación cerrada: solo lectura. Para corregir sus fotos, reapertúrala desde Asignaciones.</span>
        </p>
    @endif

    <p x-show="! canCapture && ! closed" x-cloak class="m-0 flex items-start gap-2.5 rounded-control bg-badge-info p-3.5 text-sm text-badge-info-ink">
        <x-feather name="smartphone" class="mt-0.5 size-4 shrink-0" />
        <span>Las fotos se toman desde el teléfono. Aquí puedes revisar el avance de cada sección y ver o eliminar sus fotos.</span>
    </p>

    <div class="flex flex-col gap-2.5">
        <div class="flex items-baseline justify-between gap-2 text-sm">
            <span class="text-ink-muted">
                <strong class="{{ $tone === 'purple' ? 'text-badge-purple-ink' : 'text-badge-info-ink' }}">Inspección {{ mb_strtolower($type->label()) }}</strong>
                · {{ $certification->container }} · {{ $reinspection === null ? 'Sección' : 'Sección reabierta' }} <span x-text="current + 1"></span> de {{ $total }}
            </span>
            <span class="font-semibold">{{ $done }} con foto</span>
        </div>
        <div class="h-2 overflow-hidden rounded-full bg-line" role="progressbar" aria-label="Secciones con foto" aria-valuemin="0" aria-valuemax="{{ $total }}" aria-valuenow="{{ $done }}">
            <div class="h-full rounded-full bg-logo-orange" style="width: {{ $total === 0 ? 0 : round($done * 100 / $total) }}%"></div>
        </div>
    </div>

    <div class="grid items-start gap-5 md:grid-cols-[18.75rem_minmax(0,1fr)]">
        <nav aria-label="Secciones" class="flex flex-col rounded-card bg-white py-1 shadow-card max-md:hidden">
            @foreach ($steps as $index => $step)
                <button type="button" wire:key="nav-{{ $step->id }}" x-on:click="go({{ $index }})"
                    x-bind:class="current === {{ $index }} ? 'border-logo-orange bg-table-head font-semibold text-brand' : 'border-transparent'"
                    class="flex min-h-11 items-center gap-2.5 border-l-4 px-3 py-1.5 text-left text-sm">
                    <span class="w-5 flex-none text-ink-muted">{{ $index + 1 }}</span>
                    <span class="min-w-0 flex-1">{{ $step->section->name }}</span>
                    <span @class(['size-2.5 flex-none rounded-full', 'bg-status-green' => $current($step)->isNotEmpty(), 'border-2 border-highlight' => $current($step)->isEmpty()])
                        aria-label="{{ $current($step)->isNotEmpty() ? 'Con foto' : 'Sin foto' }}"></span>
                </button>
            @endforeach
        </nav>

        <div class="flex min-w-0 flex-col gap-4">
            @foreach ($steps as $index => $step)
                @php
                    $currentPhotos = $current($step);
                    $oldPhotos = $step->photos->whereNotNull('superseded_by_replacement_id');
                    $replacedBy = $step->replacements->keyBy('installed_device_id');
                    $toReplace = $reinspection?->devices->where('certification_step_id', $step->id)->whereNull('security_device_replacement_id')->values() ?? collect();
                    $toReplaceIds = $toReplace->pluck('security_device_id')->all();
                @endphp
                <section wire:key="step-{{ $step->id }}" x-show="current === {{ $index }}" @if ($index !== ($firstPending === false ? 0 : $firstPending)) x-cloak @endif class="flex flex-col gap-4">
                    <div class="flex flex-col gap-2">
                        <h3 class="m-0 font-heading text-h3 font-medium text-brand">{{ $step->section->name }}</h3>
                        <div class="flex flex-wrap gap-2">
                            <x-status-badge :variant="$tone">{{ $type->label() }}</x-status-badge>
                            @if ($reinspection !== null)
                                <x-status-badge variant="highlight">Reinspección</x-status-badge>
                            @endif
                            @if ($toReplace->isNotEmpty())
                                <x-status-badge variant="warning">Falta cambiar {{ $toReplace->count() }}</x-status-badge>
                            @elseif ($currentPhotos->isNotEmpty())
                                <x-status-badge variant="success">Con foto</x-status-badge>
                            @elseif ($oldPhotos->isNotEmpty())
                                <x-status-badge variant="warning">Falta foto nueva</x-status-badge>
                            @else
                                <x-status-badge variant="warning">Sin foto todavía</x-status-badge>
                            @endif
                        </div>
                    </div>

                    @if ($toReplace->isNotEmpty())
                        <div class="flex flex-col gap-3 rounded-card bg-white px-4 py-3.5 shadow-card">
                            <strong class="font-heading text-base font-medium">{{ $toReplace->count() === 1 ? 'Dispositivo a reemplazar' : 'Dispositivos a reemplazar' }}</strong>
                            @foreach ($toReplace as $reinspectionDevice)
                                <livewire:inspections.reinspection-device-form
                                    :reinspection-device="$reinspectionDevice"
                                    :dispatch-codes="$extraDispatches[$reinspectionDevice->device->lot->security_device_type_id] ?? []"
                                    :key="'reinspection-device-'.$reinspectionDevice->id" />
                            @endforeach
                        </div>
                    @endif

                    @if ($extras['total'] > 0 && $reinspection === null)
                        <button type="button" x-on:click="$dispatch('open-extra-devices')"
                            class="flex min-h-15 w-full items-center gap-3 rounded-card border-2 border-brand bg-badge-info px-3.5 py-2.5 text-left text-brand">
                            <x-feather name="package" class="size-6" />
                            <span class="flex min-w-0 flex-1 flex-col gap-0.5">
                                <strong class="text-base font-semibold">Dispositivos extra</strong>
                                <small class="text-sm text-badge-info-ink">Despachados a granel para esta unidad · {{ $extras['unusedCount'] }} sin usar</small>
                            </span>
                            @if ($extras['unusedCount'] > 0)
                                <span class="inline-flex size-7 flex-none items-center justify-center rounded-full bg-brand text-sm font-semibold text-white" aria-hidden="true">{{ $extras['unusedCount'] }}</span>
                            @endif
                            <i class="fa-solid fa-chevron-right text-sm" aria-hidden="true"></i>
                        </button>
                    @endif

                    <div class="flex flex-col rounded-card bg-white px-4 py-3.5 shadow-card">
                        <strong class="pb-1.5 font-heading text-base font-medium">{{ $reinspection === null ? 'Dispositivos de esta sección' : 'Sin cambio en esta sección' }}</strong>
                        @forelse ($step->devices->whereNotIn('id', $toReplaceIds) as $device)
                            @php $replacement = $replacedBy->get($device->id); @endphp
                            <div wire:key="device-{{ $device->id }}" class="flex items-center gap-2.5 border-t border-line py-2.5 text-sm first-of-type:border-t-0">
                                <span class="flex min-w-0 flex-1 flex-col items-start gap-1">
                                    <span>{{ $device->lot->securityDeviceType->name }}</span>
                                    <span @class([
                                        'inline-flex h-7 items-center rounded-full border px-2.5 font-medium',
                                        'border-status-green bg-badge-success text-badge-success-ink' => $replacement !== null,
                                        'border-line bg-surface' => $replacement === null,
                                    ])>{{ $device->serial_number }}</span>
                                    @if ($replacement !== null)
                                        <span class="text-xs text-ink-muted">Reemplazó a <s>{{ $replacement->removedDevice->serial_number }}</s> · {{ $replacement->created_at?->timezone('America/Lima')->format('d/m/Y H:i') }}</span>
                                    @endif
                                </span>
                                @if ($reinspection === null && in_array($device->lot->security_device_type_id, $extras['unusedTypeIds'], true) && \Illuminate\Support\Facades\Gate::allows(\App\Enums\Permission::CertificationsReplaceDevice->value))
                                    <button type="button" x-show="canCapture" x-on:click="$dispatch('replace-security-device', { deviceId: {{ $device->id }} })"
                                        class="inline-flex h-11 flex-none items-center gap-1.5 rounded-control border border-brand bg-white px-3 text-sm font-medium text-brand">
                                        <i class="fa-solid fa-right-left text-xs" aria-hidden="true"></i>
                                        Reemplazar
                                    </button>
                                @endif
                            </div>
                        @empty
                            <p class="m-0 text-sm text-ink-muted">Solo foto: esta sección no lleva dispositivos.</p>
                        @endforelse
                    </div>

                    <div class="flex flex-col gap-3.5 rounded-card bg-white p-4 shadow-card">
                        <div class="flex items-baseline justify-between gap-2">
                            <strong class="font-heading text-base font-medium">{{ $oldPhotos->isEmpty() ? 'Fotos' : 'Fotos nuevas' }}</strong>
                            <span @class(['text-sm', 'font-medium text-badge-warning-ink' => $currentPhotos->isEmpty() && $oldPhotos->isNotEmpty(), 'text-ink-muted' => $currentPhotos->isNotEmpty() || $oldPhotos->isEmpty()])>{{ $currentPhotos->count() }} · mínimo 1</span>
                        </div>

                        @if ($toReplace->isNotEmpty())
                            <p class="m-0 text-sm text-ink-muted">Primero reemplaza {{ $toReplace->count() === 1 ? 'la serie incorrecta' : 'las series incorrectas' }}; después toma las fotos con el dispositivo nuevo colocado.</p>
                        @else
                            <button type="button" x-show="canCapture" x-on:click="takePhoto({{ $step->id }})"
                                class="inline-flex h-16 w-full items-center justify-center gap-2.5 rounded-control bg-highlight px-4 text-lg font-medium text-white">
                                <x-feather name="camera" class="size-6.5" />
                                Tomar foto
                            </button>
                            <p x-show="canCapture" class="m-0 text-sm text-ink-muted">Se abre la cámara del teléfono. Cada foto se sube sola: toma la siguiente o pasa a otra sección sin esperar. Toca una foto para verla o eliminarla.</p>
                        @endif

                        <div class="grid grid-cols-2 gap-2.5 md:grid-cols-5">
                            @foreach ($currentPhotos as $photo)
                                @if ($photo->isPurged())
                                    <div wire:key="photo-{{ $photo->id }}" class="aspect-square">
                                        <x-expired-photo :purged-at="$photo->purged_at" />
                                    </div>
                                    @continue
                                @endif
                                <div wire:key="photo-{{ $photo->id }}" class="relative aspect-square overflow-hidden rounded-lg bg-control"
                                    x-bind:class="isMenuOf({{ $photo->id }}) && 'outline-3 outline-offset-2 outline-brand'">
                                    <button type="button" x-on:click="tapPhoto(@js($viewed($step, $photo, false)))" class="absolute inset-0 size-full" aria-label="Foto {{ $loop->iteration }}">
                                        <img src="{{ route('intranet.certification-photos.thumbnail', $photo) }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover">
                                        <span class="absolute top-1.5 right-1.5 flex size-5.5 items-center justify-center rounded-full bg-status-green text-white" aria-hidden="true">
                                            <i class="fa-solid fa-check text-[0.625rem]"></i>
                                        </span>
                                    </button>
                                    @unless ($readOnly)
                                        <div x-show="isMenuOf({{ $photo->id }})" x-cloak x-on:click.self="closeMenu" class="absolute inset-0 flex items-center justify-center bg-ink/35">
                                            <button type="button" x-on:click="viewFromMenu" class="inline-flex size-11 items-center justify-center" aria-label="Ver la foto {{ $loop->iteration }}">
                                                <span class="inline-flex size-8 items-center justify-center rounded-full bg-status-green text-white shadow-[0_1px_4px_rgb(0_0_0/0.3)]">
                                                    <i class="fa-solid fa-eye text-sm" aria-hidden="true"></i>
                                                </span>
                                            </button>
                                            <button type="button" x-on:click="removeFromMenu" wire:loading.attr="disabled" wire:target="deletePhoto" class="inline-flex size-11 items-center justify-center" aria-label="Eliminar la foto {{ $loop->iteration }}">
                                                <span class="inline-flex size-8 items-center justify-center rounded-full bg-danger text-white shadow-[0_1px_4px_rgb(0_0_0/0.3)]">
                                                    <i class="fa-solid fa-trash text-sm" aria-hidden="true"></i>
                                                </span>
                                            </button>
                                        </div>
                                    @endunless
                                </div>
                            @endforeach

                            <div wire:ignore class="contents">
                                <template x-for="item in pendingOf({{ $step->id }})" x-bind:key="item.id">
                                    <button type="button" x-on:click="$store.photoQueue.touch(item)" class="relative aspect-square overflow-hidden rounded-lg bg-control"
                                        x-bind:class="item.status === 'rejected' && 'ring-2 ring-danger'" x-bind:aria-label="label(item)">
                                        <img x-bind:src="item.url" alt="" class="absolute inset-0 size-full object-cover">
                                        <span class="absolute inset-0 flex flex-col items-center justify-center gap-1.5 p-1.5 text-center text-xs font-medium text-white"
                                            x-bind:class="item.status === 'rejected' ? 'bg-badge-danger-ink/75' : 'bg-ink/55'">
                                            <span x-text="label(item)"></span>
                                            <span x-show="item.status === 'uploading'" class="h-1.25 w-[70%] overflow-hidden rounded-full bg-white/30">
                                                <span class="block h-full bg-white" x-bind:style="`width: ${item.progress}%`"></span>
                                            </span>
                                        </span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        @if ($oldPhotos->isNotEmpty())
                            @if ($currentPhotos->isEmpty())
                                <p x-show="canCapture" class="m-0 text-sm text-ink-muted">Mientras falte la foto nueva, la sección queda pendiente y la certificación no se cierra.</p>
                            @endif
                            <div class="flex items-baseline justify-between gap-2 border-t border-line pt-3.5">
                                <span class="text-base font-medium text-ink-muted">{{ ucfirst($oldLabel($oldPhotos->last())) }} · {{ $oldPhotos->count() }}</span>
                                <span class="text-sm text-ink-muted">No cuentan</span>
                            </div>
                            <div class="grid grid-cols-2 gap-2.5 md:grid-cols-5">
                                @foreach ($oldPhotos as $photo)
                                    @if ($photo->isPurged())
                                        <div wire:key="old-photo-{{ $photo->id }}" class="aspect-square opacity-55">
                                            <x-expired-photo :purged-at="$photo->purged_at" />
                                        </div>
                                        @continue
                                    @endif
                                    <button type="button" wire:key="old-photo-{{ $photo->id }}"
                                        x-on:click="openViewer(@js($viewed($step, $photo, true)))"
                                        class="relative aspect-square overflow-hidden rounded-lg bg-control opacity-55" aria-label="Ver la foto {{ $loop->iteration }}, {{ $oldLabel($photo) }}">
                                        <img src="{{ route('intranet.certification-photos.thumbnail', $photo) }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover">
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>
            @endforeach

            <button type="button" x-on:click="listOpen = true" class="flex min-h-12 w-full items-center justify-between rounded-control border border-line bg-white px-3.5 text-base font-medium text-brand md:hidden">
                Ir a otra sección
                <i class="fa-solid fa-chevron-right text-sm" aria-hidden="true"></i>
            </button>

            <div class="flex justify-between gap-3 border-t border-line pt-4 max-md:hidden">
                <flux:button x-on:click="previous" x-bind:disabled="current === 0" icon="chevron-left">Atrás</flux:button>
                @if ($reinspection !== null)
                    <flux:button variant="primary" x-show="current < total - 1" x-on:click="next" icon:trailing="chevron-right">Siguiente sección</flux:button>
                    <flux:button variant="primary" x-show="current === total - 1" x-cloak :href="route('intranet.inspections.index', $type)" wire:navigate>Volver a la lista</flux:button>
                @else
                    <flux:button variant="primary" x-on:click="next" x-bind:disabled="current === total - 1" icon:trailing="chevron-right">Siguiente sección</flux:button>
                @endif
            </div>
        </div>
    </div>

    <div class="fixed inset-x-0 bottom-0 z-20 grid grid-cols-[1fr_2fr] gap-2.5 border-t border-line bg-white px-4 pt-3 pb-4 shadow-[0_-3px_8px_rgb(0_0_0/0.06)] md:hidden">
        <button type="button" x-on:click="previous" x-bind:disabled="current === 0" class="inline-flex h-13 items-center justify-center gap-2 rounded-control border border-control bg-white text-base font-medium disabled:opacity-50">
            <i class="fa-solid fa-chevron-left text-sm" aria-hidden="true"></i> Atrás
        </button>
        @if ($reinspection !== null)
            <button type="button" x-show="current < total - 1" x-on:click="next" class="inline-flex h-13 items-center justify-center gap-2 rounded-control bg-brand text-base font-medium text-white">
                Siguiente sección <i class="fa-solid fa-chevron-right text-sm" aria-hidden="true"></i>
            </button>
            <a x-show="current === total - 1" x-cloak href="{{ route('intranet.inspections.index', $type) }}" wire:navigate class="inline-flex h-13 items-center justify-center gap-2 rounded-control bg-brand text-base font-medium text-white no-underline hover:text-white">
                Volver a la lista
            </a>
        @else
            <button type="button" x-on:click="next" x-bind:disabled="current === total - 1" class="inline-flex h-13 items-center justify-center gap-2 rounded-control bg-brand text-base font-medium text-white disabled:opacity-50">
                Siguiente sección <i class="fa-solid fa-chevron-right text-sm" aria-hidden="true"></i>
            </button>
        @endif
    </div>

    <template x-teleport="body">
        <div x-show="listOpen" x-cloak x-on:keydown.escape.window="listOpen = false" class="fixed inset-0 z-50 flex flex-col justify-end bg-ink/50" x-on:click.self="listOpen = false">
            <div role="dialog" aria-modal="true" aria-label="Secciones" class="max-h-[80vh] overflow-y-auto rounded-t-card bg-white px-4 pt-3 pb-6">
                <div class="flex items-center justify-between pb-2">
                    <strong class="font-heading text-lg font-medium">Secciones</strong>
                    <button type="button" x-on:click="listOpen = false" class="inline-flex size-11 items-center justify-center" aria-label="Cerrar"><i class="fa-solid fa-xmark text-lg" aria-hidden="true"></i></button>
                </div>
                @foreach ($steps as $index => $step)
                    <button type="button" wire:key="sheet-{{ $step->id }}" x-on:click="go({{ $index }}); listOpen = false"
                        x-bind:class="current === {{ $index }} && 'font-semibold text-brand'"
                        class="flex min-h-13 w-full items-center gap-2.5 border-t border-line py-1.5 text-left text-base">
                        <span class="w-5.5 flex-none text-ink-muted">{{ $index + 1 }}</span>
                        <span class="min-w-0 flex-1">{{ $step->section->name }}</span>
                        @if ($current($step)->isNotEmpty())
                            <x-status-badge variant="success">{{ trans_choice(':count foto|:count fotos', $current($step)->count()) }}</x-status-badge>
                        @else
                            <x-status-badge variant="warning">Sin foto</x-status-badge>
                        @endif
                    </button>
                @endforeach
            </div>
        </div>
    </template>

    <template x-teleport="body">
        <div x-show="viewer !== null" x-cloak x-on:keydown.escape.window="viewer = null" class="fixed inset-0 z-50 flex flex-col bg-ink text-white">
            <div class="flex h-16 flex-none items-center justify-between px-4">
                <strong class="font-heading text-lg font-medium" x-text="viewer?.section"></strong>
                <button type="button" x-on:click="viewer = null" class="inline-flex size-11 items-center justify-center rounded-full bg-white/15" aria-label="Cerrar la foto">
                    <i class="fa-solid fa-xmark text-lg" aria-hidden="true"></i>
                </button>
            </div>
            <div class="flex min-h-0 flex-1 items-center justify-center bg-black">
                <img x-bind:src="viewer?.url" alt="Foto de la sección" class="max-h-full max-w-full object-contain">
            </div>
            <div class="flex flex-none flex-col gap-3 p-4 pb-6">
                <span class="text-sm">Subida por <strong x-text="viewer?.by"></strong> el <span x-text="viewer?.at"></span>.</span>
                <div x-show="! closed && ! viewer?.old" class="flex gap-2.5">
                    <button type="button" x-show="canCapture" x-on:click="replace" class="inline-flex h-13 flex-1 items-center justify-center rounded-control bg-white text-base font-medium text-brand">Reemplazar</button>
                    <button type="button" x-on:click="remove(viewer)" wire:loading.attr="disabled" wire:target="deletePhoto" class="inline-flex h-13 flex-1 items-center justify-center rounded-control border border-white text-base font-medium text-white">Borrar</button>
                </div>
            </div>
        </div>
    </template>
</div>

@script
<script>
    Alpine.data('inspectionSteps', ({ total, container, closed, group, sections }) => ({
        ...window.photoUploads({ container, group, target: (stepId) => ({ ...sections[stepId], fields: {} }) }),
        current: 0,
        total,
        closed,
        canCapture: ! closed && window.matchMedia('(pointer: coarse)').matches,
        listOpen: false,
        viewer: null,
        menu: null,

        /**
         * The first section comes from data-start, read only once: in x-data it would change when a photo completes the
         * section, and Alpine would move the inspector to another one.
         */
        init() {
            this.current = Number(this.$el.dataset.start);
            this.showPhotosWhenSaved();
        },

        go(index) {
            this.menu = null;
            this.current = index;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },

        previous() {
            if (this.current > 0) {
                this.go(this.current - 1);
            }
        },

        next() {
            if (this.current < this.total - 1) {
                this.go(this.current + 1);
            }
        },

        isMenuOf(photoId) {
            return this.menu?.photoId === photoId;
        },

        tapPhoto(photo) {
            if (this.closed) {
                this.openViewer(photo);

                return;
            }

            this.menu = this.isMenuOf(photo.photoId) ? null : photo;
        },

        closeMenu() {
            this.menu = null;
        },

        viewFromMenu() {
            this.openViewer(this.menu);
        },

        removeFromMenu() {
            this.remove(this.menu);
        },

        openViewer(photo) {
            this.menu = null;
            this.viewer = photo;
        },

        replace() {
            const { stepId, photoId } = this.viewer;
            this.viewer = null;
            this.takePhoto(stepId, photoId);
        },

        remove(photo) {
            const { stepId, photoId, section } = photo;

            window.confirmAction('¿Borrar esta foto?', `Se quita de la sección «${section}». No se puede deshacer.`, () => {
                this.viewer = null;
                this.menu = null;
                this.$wire.deletePhoto(stepId, photoId);
            });
        },
    }));
</script>
@endscript
