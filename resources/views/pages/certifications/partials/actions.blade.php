@use('App\Enums\Permission')
@use('App\Enums\CertificationStatus')

@php
    $status = $certification->status();
    $progress = $certification->progress();
    $missing = collect(['internal' => 'la interna', 'external' => 'la externa'])
        ->filter(fn (string $label, string $key): bool => $progress[$key]['done'] < $progress[$key]['total'])
        ->values()
        ->join(', ', ' y ');
    $wasReopened = $status === CertificationStatus::Reopened;
    $kitText = $wasReopened
        ? "El kit {$certification->kit->pouch_code} sigue en Usado."
        : "El kit {$certification->kit->pouch_code} y sus {$certification->kit->devices_count} dispositivos pasan a Usado.";
    $reinspection = $status === CertificationStatus::InReinspection ? $certification->openReinspection : null;
    $reinspectionProgress = $reinspection?->progress() ?? ['total' => 0, 'done' => 0];
    $reinspectionText = ($reinspectionProgress['total'] === 1 ? '1 sección reabierta' : $reinspectionProgress['total'].' secciones reabiertas')
        .', con su dispositivo nuevo y fotos nuevas. La unidad vuelve a la lista del checkpoint, que verifica solo las series reemplazadas.';

    $canClose = Gate::allows(Permission::CertificationsClose->value);
    $canDownloadPhotos = Gate::allows(Permission::CertificationsDownloadPhotos->value);
    $hasPhotos = $canDownloadPhotos && $certification->hasPhotosToDownload();
    $canReopen = $status === CertificationStatus::Closed && Gate::allows(Permission::CertificationsReopen->value);
    $canAnnul = $certification->canBeAnnulled() && Gate::allows(Permission::CertificationsAnnul->value);
    $reinspectionCanClose = $reinspectionProgress['total'] > 0 && $reinspectionProgress['done'] === $reinspectionProgress['total'];
    $inspectionsComplete = $certification->inspectionsAreComplete();

    /** Whether it closes, or closes its reinspection, or shows why not: one action in the row. */
    $hasCloseAction = $canClose && in_array($status, [CertificationStatus::InReinspection, CertificationStatus::InProgress, CertificationStatus::ReadyToClose, CertificationStatus::Reopened], true);
    $actionCount = 1 + (int) $canDownloadPhotos + (int) $hasCloseAction + ($status === CertificationStatus::Closed ? 1 : 0) + (int) $canReopen + (int) $canAnnul;
    $closeLabel = $wasReopened ? 'Cerrar de nuevo' : 'Cerrar';
@endphp

<div x-data="{
        id: {{ $certification->id }},
        container: @js($certification->container),
        reinspectionText: @js("{$certification->container} · {$reinspectionText}"),
        closeText: @js("La interna ({$progress['internal']['done']}/{$progress['internal']['total']}) y la externa ({$progress['external']['done']}/{$progress['external']['total']}) están completas. {$kitText}"),
        photosAreIn() { return this.$store.photoQueue.readyToClose(`certification-${this.id}`); },
    }" @class(['flex items-center gap-1', '[&_a]:max-md:size-11 [&_button]:max-md:size-11' => $actionCount < 4])>
    @if ($actionCount >= 4)
        {{-- Four or more actions go in a menu, over the table (rule «Cuatro o más acciones de fila», T142). --}}
        <flux:dropdown position="bottom" align="end">
            <x-wire-button primary title="Acciones" aria-label="Acciones de {{ $certification->container }}" xs class="max-md:size-11">
                <i class="fa-solid fa-ellipsis-vertical text-sm" aria-hidden="true"></i>
            </x-wire-button>

            <flux:menu class="[&_button]:min-h-11 [&_a]:min-h-11">
                <flux:menu.item :href="route('intranet.certifications.show', $certification)" wire:navigate aria-label="Ver {{ $certification->container }}">
                    <i class="fa-solid fa-eye fa-fw me-2.5 text-sm text-brand" aria-hidden="true"></i> Ver
                </flux:menu.item>

                @if ($canDownloadPhotos)
                    @if ($hasPhotos)
                        <flux:menu.item :href="route('intranet.certifications.photos', $certification)" aria-label="Descargar las fotos de {{ $certification->container }}">
                            <i class="fa-solid fa-file-zipper fa-fw me-2.5 text-sm text-brand" aria-hidden="true"></i> Descargar fotos
                        </flux:menu.item>
                    @else
                        <flux:menu.item disabled aria-label="Descargar fotos, no disponible: todavía no tiene fotos">
                            <i class="fa-solid fa-file-zipper fa-fw me-2.5 text-sm text-ink-muted" aria-hidden="true"></i>
                            <span class="flex flex-col">
                                <span>Descargar fotos</span>
                                <span class="text-xs font-normal text-ink-muted">Todavía no tiene fotos</span>
                            </span>
                        </flux:menu.item>
                    @endif
                @endif

                @if ($status === CertificationStatus::Closed)
                    <flux:menu.item :href="route('intranet.certifications.pdf', $certification)" target="_blank" aria-label="Descargar el PDF de {{ $certification->container }}">
                        <i class="fa-solid fa-file-pdf fa-fw me-2.5 text-sm text-danger" aria-hidden="true"></i> Descargar PDF
                    </flux:menu.item>

                    @if ($canReopen)
                        <flux:menu.item x-on:click="$dispatch('reopen-certification', { certificationId: id })" aria-label="Reaperturar la certificación de {{ $certification->container }}">
                            <i class="fa-solid fa-lock-open fa-fw me-2.5 text-sm text-brand" aria-hidden="true"></i> Reaperturar
                        </flux:menu.item>
                    @endif
                @elseif ($hasCloseAction && $status === CertificationStatus::InReinspection)
                    @if ($reinspectionCanClose)
                        <flux:menu.item x-on:click="confirmAction('¿Cerrar la reinspección?', reinspectionText, () => photosAreIn() && $wire.closeReinspection(id))" wire:loading.attr="disabled" wire:target="closeReinspection" aria-label="Cerrar la reinspección de {{ $certification->container }}">
                            <i class="fa-solid fa-lock fa-fw me-2.5 text-sm text-positive-600" aria-hidden="true"></i> Cerrar la reinspección
                        </flux:menu.item>
                    @else
                        <flux:menu.item disabled aria-label="Cerrar la reinspección, no disponible: falta el dispositivo nuevo o sus fotos">
                            <i class="fa-solid fa-lock fa-fw me-2.5 text-sm text-ink-muted" aria-hidden="true"></i>
                            <span class="flex flex-col">
                                <span>Cerrar la reinspección</span>
                                <span class="text-xs font-normal text-ink-muted">Falta el dispositivo nuevo o sus fotos</span>
                            </span>
                        </flux:menu.item>
                    @endif
                @elseif ($hasCloseAction)
                    @if ($inspectionsComplete)
                        <flux:menu.item x-on:click="confirmAction('¿Cerrar la certificación de ' + container + '?', closeText, () => photosAreIn() && $wire.close(id))" wire:loading.attr="disabled" wire:target="close" aria-label="{{ $closeLabel }} la certificación de {{ $certification->container }}">
                            <i class="fa-solid fa-lock fa-fw me-2.5 text-sm text-brand" aria-hidden="true"></i> {{ $closeLabel }}
                        </flux:menu.item>
                    @else
                        <flux:menu.item disabled aria-label="Cerrar, no disponible: faltan fotos en {{ $missing }}">
                            <i class="fa-solid fa-lock fa-fw me-2.5 text-sm text-ink-muted" aria-hidden="true"></i>
                            <span class="flex flex-col">
                                <span>{{ $closeLabel }}</span>
                                <span class="text-xs font-normal text-ink-muted">Faltan fotos en {{ $missing }}</span>
                            </span>
                        </flux:menu.item>
                    @endif
                @endif

                @if ($canAnnul)
                    <flux:menu.item variant="danger" x-on:click="$dispatch('annul-certification', { certificationId: id })" aria-label="Anular la asignación de {{ $certification->container }}">
                        <i class="fa-solid fa-ban fa-fw me-2.5 text-sm text-danger" aria-hidden="true"></i> Anular asignación
                    </flux:menu.item>
                @endif
            </flux:menu>
        </flux:dropdown>
    @else
        <x-wire-button primary :href="route('intranet.certifications.show', $certification)" wire:navigate title="Ver" aria-label="Ver {{ $certification->container }}" xs>
            <i class="fa-solid fa-eye text-sm" aria-hidden="true"></i>
        </x-wire-button>

        @if ($canDownloadPhotos)
            @if ($hasPhotos)
                <x-wire-button primary :href="route('intranet.certifications.photos', $certification)" title="Descargar fotos" aria-label="Descargar las fotos de {{ $certification->container }}" xs>
                    <i class="fa-solid fa-file-zipper text-sm" aria-hidden="true"></i>
                </x-wire-button>
            @else
                <x-wire-button primary disabled title="Descargar fotos: todavía no tiene fotos" aria-label="Descargar fotos, no disponible: todavía no tiene fotos" xs>
                    <i class="fa-solid fa-file-zipper text-sm" aria-hidden="true"></i>
                </x-wire-button>
            @endif
        @endif

        @if ($status === CertificationStatus::Closed)
            <x-wire-button negative :href="route('intranet.certifications.pdf', $certification)" target="_blank" title="Descargar PDF" aria-label="Descargar el PDF de {{ $certification->container }}" xs>
                <i class="fa-solid fa-file-pdf text-sm" aria-hidden="true"></i>
            </x-wire-button>

            @if ($canReopen)
                <x-wire-button
                    primary
                    x-on:click="$dispatch('reopen-certification', { certificationId: id })"
                    title="Reaperturar"
                    aria-label="Reaperturar la certificación de {{ $certification->container }}"
                    xs
                >
                    <i class="fa-solid fa-lock-open text-sm" aria-hidden="true"></i>
                </x-wire-button>
            @endif
        @elseif ($hasCloseAction && $status === CertificationStatus::InReinspection)
            @if ($reinspectionCanClose)
                <x-wire-button
                    positive
                    x-on:click="confirmAction('¿Cerrar la reinspección?', reinspectionText, () => photosAreIn() && $wire.closeReinspection(id))"
                    wire:loading.attr="disabled"
                    wire:target="closeReinspection"
                    title="Cerrar la reinspección"
                    aria-label="Cerrar la reinspección de {{ $certification->container }}"
                    xs
                >
                    <i class="fa-solid fa-lock text-sm" aria-hidden="true"></i>
                </x-wire-button>
            @else
                <x-wire-button
                    positive
                    disabled
                    title="Cerrar la reinspección: falta el dispositivo nuevo o sus fotos"
                    aria-label="Cerrar la reinspección, no disponible: falta el dispositivo nuevo o sus fotos"
                    xs
                >
                    <i class="fa-solid fa-lock text-sm" aria-hidden="true"></i>
                </x-wire-button>
            @endif
        @elseif ($hasCloseAction)
            @if ($inspectionsComplete)
                <x-wire-button
                    primary
                    x-on:click="confirmAction('¿Cerrar la certificación de ' + container + '?', closeText, () => photosAreIn() && $wire.close(id))"
                    wire:loading.attr="disabled"
                    wire:target="close"
                    title="{{ $closeLabel }}"
                    aria-label="{{ $closeLabel }} la certificación de {{ $certification->container }}"
                    xs
                >
                    <i class="fa-solid fa-lock text-sm" aria-hidden="true"></i>
                </x-wire-button>
            @else
                <x-wire-button
                    primary
                    disabled
                    title="Cerrar: faltan fotos en {{ $missing }}"
                    aria-label="Cerrar, no disponible: faltan fotos en {{ $missing }}"
                    xs
                >
                    <i class="fa-solid fa-lock text-sm" aria-hidden="true"></i>
                </x-wire-button>
            @endif
        @endif

        @if ($canAnnul)
            <x-wire-button
                negative
                x-on:click="$dispatch('annul-certification', { certificationId: id })"
                title="Anular asignación"
                aria-label="Anular la asignación de {{ $certification->container }}"
                xs
            >
                <i class="fa-solid fa-ban text-sm" aria-hidden="true"></i>
            </x-wire-button>
        @endif
    @endif
</div>
