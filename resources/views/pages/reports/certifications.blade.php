<x-layouts::app title="Reporte de certificaciones" :breadcrumbs="[
    ['name' => 'Inicio', 'route' => route('intranet.dashboard')],
    ['name' => 'Reportes'],
    ['name' => 'Certificaciones'],
]">
    <x-slot:actions>
        <x-wire-button
            primary
            x-on:click="$dispatch('export-certification-report')"
            class="max-md:h-12 max-md:w-full"
        >
            <i class="fa-solid fa-file-excel text-sm" aria-hidden="true"></i>
            Exportar a Excel
        </x-wire-button>
        <x-wire-button
            positive
            x-on:click="$dispatch('export-gwf-report')"
            class="max-md:h-12 max-md:w-full"
        >
            <i class="fa-solid fa-file-excel text-sm" aria-hidden="true"></i>
            Exportar plantilla GWF
        </x-wire-button>
    </x-slot:actions>

    <x-panel.list-card>
        <livewire:tables.certification-report-table />
    </x-panel.list-card>
</x-layouts::app>
