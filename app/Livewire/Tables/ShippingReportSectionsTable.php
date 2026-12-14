<?php

namespace App\Livewire\Tables;

use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Models\SecurityDeviceType;
use App\Models\ShippingReportSection;
use App\Services\ShippingReportSectionOrder;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filter;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

/**
 * The list of the sections of the shipping line report (H61, criterion 6).
 */
#[RequiresPermission(Permission::ShippingReportSectionsManage, Permission::ShippingReportSectionsDeactivate)]
class ShippingReportSectionsTable extends BaseTable
{
    /**
     * Configure the table.
     */
    public function configure(): void
    {
        parent::configure();

        $this->setAdditionalSelects(['shipping_report_sections.id as id', 'shipping_report_sections.security_device_type_id as security_device_type_id'])
            ->setSearchPlaceholder('Buscar por nombre')
            ->setEmptyMessage(ShippingReportSection::withTrashed()->exists()
                ? 'No encontramos secciones con estos filtros.'
                : 'Todavía no hay secciones. Crea la primera con «Nueva sección».')
            ->setConfigurableAreas([
                'toolbar-right-end' => 'pages.shipping-report-sections.partials.options',
                'after-wrapper' => 'partials.panel.table-footer',
            ]);
    }

    /**
     * Get the query of the table: the active sections in their order, then the deactivated ones by name.
     *
     * @return Builder<ShippingReportSection>
     */
    public function builder(): Builder
    {
        return ShippingReportSection::withTrashed()
            ->with('securityDeviceType')
            ->orderByRaw('shipping_report_sections.sort_order is null')
            ->orderBy('shipping_report_sections.sort_order')
            ->orderBy('shipping_report_sections.name');
    }

    /**
     * Get the columns of the table.
     *
     * @return array<int, Column>
     */
    public function columns(): array
    {
        return [
            Column::make('Orden', 'sort_order')
                ->format(fn ($value, ShippingReportSection $row): View => view('pages.shipping-report-sections.partials.position', ['shippingReportSection' => $row])),
            Column::make('Sección', 'name')->searchable(),
            Column::make('Tipo de dispositivo')
                ->label(fn (ShippingReportSection $row): string => $row->securityDeviceType->name),
            Column::make('Estado', 'deleted_at')
                ->format(fn ($value, ShippingReportSection $row): View => view('pages.shipping-report-sections.partials.status', ['shippingReportSection' => $row])),
            Column::make('Acciones')
                ->label(fn (ShippingReportSection $row): View => view('pages.shipping-report-sections.partials.actions', ['shippingReportSection' => $row])),
        ];
    }

    /**
     * Get the filters of the table: the types of device that some section takes, and the status.
     *
     * @return array<int, Filter>
     */
    public function filters(): array
    {
        return [
            SelectFilter::make('Tipo de dispositivo', 'type')
                ->options(['' => 'Todos'] + SecurityDeviceType::withTrashed()
                    ->whereIn('id', ShippingReportSection::withTrashed()->select('security_device_type_id'))
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $builder->where('shipping_report_sections.security_device_type_id', (int) $value)),
            SelectFilter::make('Estado', 'status')
                ->options(['' => 'Todos', 'active' => 'Activa', 'inactive' => 'Desactivada'])
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $value === 'active'
                    ? $builder->whereNull('shipping_report_sections.deleted_at')
                    : $builder->whereNotNull('shipping_report_sections.deleted_at')),
        ];
    }

    /**
     * Deactivate the given section, taking it out of the order and of the report (criterion 5).
     */
    #[RequiresPermission(Permission::ShippingReportSectionsDeactivate)]
    public function deactivate(int $id, ShippingReportSectionOrder $order): void
    {
        $section = ShippingReportSection::withTrashed()->findOrFail($id);

        if ($section->trashed()) {
            $this->dispatch('toast', icon: 'warning', title: 'Sección ya desactivada', text: 'Esta sección ya está desactivada.');

            return;
        }

        $order->deactivate($section);

        $this->dispatch('toast', icon: 'success', title: 'Sección desactivada', text: 'Ya no sale en el reporte de la naviera.');
    }

    /**
     * Reactivate the given section at the end of the order (criterion 4).
     */
    #[RequiresPermission(Permission::ShippingReportSectionsDeactivate)]
    public function reactivate(int $id, ShippingReportSectionOrder $order): void
    {
        $section = ShippingReportSection::withTrashed()->findOrFail($id);

        if (! $section->trashed()) {
            $this->dispatch('toast', icon: 'warning', title: 'Sección ya activa', text: 'Esta sección ya está activa.');

            return;
        }

        $order->reactivate($section);

        $this->dispatch('toast', icon: 'success', title: 'Sección reactivada', text: 'Quedó al final del orden.');
    }
}
