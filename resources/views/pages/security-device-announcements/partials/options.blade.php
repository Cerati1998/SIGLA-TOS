@can(\App\Enums\Permission::AnnouncementsStockReport->value)
    {{-- The stock of the branch of the session, as a PDF or an Excel file (T143). --}}
    <flux:dropdown position="bottom" align="end" class="max-md:w-full">
        <flux:button variant="primary" class="max-md:w-full">
            <i class="fa-solid fa-download text-sm" aria-hidden="true"></i>
            Reporte de stock
            <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
        </flux:button>

        <flux:menu class="w-80 [&_a]:min-h-11">
            <flux:menu.item :href="route('intranet.security-device-announcements.stock-report.pdf')" aria-label="Bajar el reporte de stock en PDF">
                <i class="fa-solid fa-file-pdf fa-fw me-2.5 text-sm text-danger" aria-hidden="true"></i>
                <span class="flex flex-col py-1">
                    <span>PDF · Existencias</span>
                    <span class="text-xs font-normal text-ink-muted">Cantidad por tipo y naviera, con firma del responsable</span>
                </span>
            </flux:menu.item>
            <flux:menu.item :href="route('intranet.security-device-announcements.stock-report.excel')" aria-label="Bajar el reporte de stock en Excel">
                <i class="fa-solid fa-file-excel fa-fw me-2.5 text-sm text-positive-600" aria-hidden="true"></i>
                <span class="flex flex-col py-1">
                    <span>Excel · Resumen y detalle</span>
                    <span class="text-xs font-normal text-ink-muted">Resumen por tipo y cada serie en stock</span>
                </span>
            </flux:menu.item>
        </flux:menu>
    </flux:dropdown>
@endcan

@can(\App\Enums\Permission::AnnouncementsCreate->value)
    <x-panel.create-button :href="route('intranet.security-device-announcements.create')" wire:navigate>Nuevo</x-panel.create-button>
@endcan
