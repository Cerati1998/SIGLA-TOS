<x-layouts::app title="Reporte de despachos de kits" :breadcrumbs="[
    ['name' => 'Inicio', 'route' => route('intranet.dashboard')],
    ['name' => 'Reportes'],
    ['name' => 'Despachos de kits'],
]">
    <x-slot:actions>
        <x-wire-button
            primary
            x-on:click="$dispatch('export-kit-dispatch-report')"
            class="max-md:h-12 max-md:w-full"
        >
            <i class="fa-solid fa-file-excel text-sm" aria-hidden="true"></i>
            Exportar a Excel
        </x-wire-button>
    </x-slot:actions>

    <x-panel.list-card>
        <livewire:tables.kit-dispatch-report-table />
    </x-panel.list-card>
</x-layouts::app>
