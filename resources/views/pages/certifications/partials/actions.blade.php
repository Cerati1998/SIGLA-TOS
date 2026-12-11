@use('App\Enums\Permission')

@php
    $status = $certification->status();
    $progress = $certification->progress();
    $missing = collect(['internal' => 'la interna', 'external' => 'la externa'])
        ->filter(fn (string $label, string $key): bool => $progress[$key]['done'] < $progress[$key]['total'])
        ->values()
        ->join(', ', ' y ');
    $wasReopened = $status === \App\Enums\CertificationStatus::Reopened;
    $kitText = $wasReopened
        ? "El kit {$certification->kit->pouch_code} sigue en Usado."
        : "El kit {$certification->kit->pouch_code} y sus {$certification->kit->devices_count} dispositivos pasan a Usado.";
    $reinspection = $status === \App\Enums\CertificationStatus::InReinspection ? $certification->openReinspection : null;
    $reinspectionProgress = $reinspection?->progress() ?? ['total' => 0, 'done' => 0];
    $reinspectionText = ($reinspectionProgress['total'] === 1 ? '1 sección reabierta' : $reinspectionProgress['total'].' secciones reabiertas')
        .', con su dispositivo nuevo y fotos nuevas. La unidad vuelve a la lista del checkpoint, que verifica solo las series reemplazadas.';
@endphp

<div x-data="{
        id: {{ $certification->id }},
        container: @js($certification->container),
        reinspectionText: @js("{$certification->container} · {$reinspectionText}"),
        closeText: @js("La interna ({$progress['internal']['done']}/{$progress['internal']['total']}) y la externa ({$progress['external']['done']}/{$progress['external']['total']}) están completas. {$kitText}"),
    }" class="flex items-center gap-1 [&_a]:max-md:size-11 [&_button]:max-md:size-11">
    <x-wire-button primary :href="route('intranet.certifications.show', $certification)" wire:navigate title="Ver" aria-label="Ver {{ $certification->container }}" xs>
        <i class="fa-solid fa-eye text-sm" aria-hidden="true"></i>
    </x-wire-button>

    @if ($status === \App\Enums\CertificationStatus::Annulled)
    @elseif ($status === \App\Enums\CertificationStatus::InReinspection)
        @can(Permission::CertificationsClose->value)
        @if ($reinspectionProgress['total'] > 0 && $reinspectionProgress['done'] === $reinspectionProgress['total'])
            <x-wire-button
                positive
                x-on:click="confirmAction('¿Cerrar la reinspección?', reinspectionText, () => $wire.closeReinspection(id))"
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
        @endcan
    @elseif ($status === \App\Enums\CertificationStatus::Closed)
        <x-wire-button negative :href="route('intranet.certifications.pdf', $certification)" target="_blank" title="Descargar PDF" aria-label="Descargar el PDF de {{ $certification->container }}" xs>
            <i class="fa-solid fa-file-pdf text-sm" aria-hidden="true"></i>
        </x-wire-button>

        @can(Permission::CertificationsReopen->value)
        <x-wire-button
            primary
            x-on:click="$dispatch('reopen-certification', { certificationId: id })"
            title="Reaperturar"
            aria-label="Reaperturar la certificación de {{ $certification->container }}"
            xs
        >
            <i class="fa-solid fa-lock-open text-sm" aria-hidden="true"></i>
        </x-wire-button>
        @endcan
    @elseif (Gate::denies(Permission::CertificationsClose->value))
    @elseif ($certification->inspectionsAreComplete())
        <x-wire-button
            primary
            x-on:click="confirmAction('¿Cerrar la certificación de ' + container + '?', closeText, () => $wire.close(id))"
            wire:loading.attr="disabled"
            wire:target="close"
            title="{{ $wasReopened ? 'Cerrar de nuevo' : 'Cerrar' }}"
            aria-label="{{ $wasReopened ? 'Cerrar de nuevo' : 'Cerrar' }} la certificación de {{ $certification->container }}"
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

    @if ($certification->canBeAnnulled() && Gate::allows(Permission::CertificationsAnnul->value))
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
</div>
