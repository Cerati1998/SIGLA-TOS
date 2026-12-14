<x-layouts::app title="Secciones de reporte naviera" :breadcrumbs="[
    ['name' => 'Inicio', 'route' => route('intranet.dashboard')],
    ['name' => 'Secciones de reporte naviera'],
]">
    <x-panel.list-card>
        <livewire:tables.shipping-report-sections-table />
    </x-panel.list-card>

    @can(\App\Enums\Permission::ShippingReportSectionsManage->value)
        <livewire:shipping-report-sections.create-modal />
        <livewire:shipping-report-sections.edit-modal />
        <livewire:shipping-report-sections.order-modal />
    @endcan
</x-layouts::app>
