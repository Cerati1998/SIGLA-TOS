<x-layouts::app title="Asignaciones" :breadcrumbs="[
    ['name' => 'Inicio', 'route' => route('intranet.dashboard')],
    ['name' => 'Certificaciones', 'route' => route('intranet.certifications.index')],
    ['name' => 'Asignaciones'],
]">
    @cannot(\App\Enums\Permission::CertificationsViewAll->value)
        <p class="m-0 rounded-card bg-badge-info px-4 py-3 text-base text-badge-info-ink">Ves solo las certificaciones que hiciste tú.</p>
    @endcannot

    <x-panel.list-card>
        <livewire:tables.certifications-table />
    </x-panel.list-card>

    @can(\App\Enums\Permission::CertificationsReopen->value)
        <livewire:certifications.reopen-modal />
    @endcan
    @can(\App\Enums\Permission::CertificationsAnnul->value)
        <livewire:certifications.annul-modal />
    @endcan
</x-layouts::app>
