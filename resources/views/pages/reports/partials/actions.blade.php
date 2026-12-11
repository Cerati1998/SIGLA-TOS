<div class="flex items-center gap-1 [&_a]:max-md:size-11">
    <x-wire-button primary :href="route('intranet.certifications.show', $certification)" wire:navigate title="Ver detalle" aria-label="Ver detalle de {{ $certification->container }}" xs>
        <i class="fa-solid fa-eye text-sm" aria-hidden="true"></i>
    </x-wire-button>

    @if ($certification->status() === \App\Enums\CertificationStatus::Closed)
        <x-wire-button negative :href="route('intranet.certifications.pdf', $certification)" target="_blank" title="Descargar PDF" aria-label="Descargar el PDF de {{ $certification->container }}" xs>
            <i class="fa-solid fa-file-pdf text-sm" aria-hidden="true"></i>
        </x-wire-button>
    @endif
</div>
