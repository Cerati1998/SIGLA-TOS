<?php

namespace App\Livewire\Tables;

use App\Enums\Permission;
use App\Exports\KitDispatchReportExport;
use App\Livewire\Attributes\RequiresPermission;
use App\Models\Kit;
use App\Models\KitDispatch;
use App\Models\KitType;
use App\Models\ShippingLine;
use App\Models\Worker;
use App\Services\Reports\KitDispatchReport;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Maatwebsite\Excel\Facades\Excel;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filter;
use Rappasoft\LaravelLivewireTables\Views\Filters\DateFilter;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The preview of the report of kit dispatches (H56): one row per dispatch of kits made in the period, with its summary
 * on top. «Exportar a Excel» downloads one row per kit with the same filters.
 */
#[RequiresPermission(Permission::ReportsKitDispatchesView)]
class KitDispatchReportTable extends BaseTable
{
    /**
     * How many days the report shows when it is opened, today included (assumption 2).
     */
    public const int DEFAULT_DAYS = 7;

    /**
     * Show the last 7 days at first. They are filters like the others: without them, the report lists every dispatch.
     */
    public function mount(): void
    {
        $today = now(config('app.display_timezone'));

        $this->appliedFilters['from'] ??= $today->copy()->subDays(self::DEFAULT_DAYS - 1)->toDateString();
        $this->appliedFilters['until'] ??= $today->toDateString();
        $this->filterComponents = $this->appliedFilters;
    }

    /**
     * Configure the table.
     */
    public function configure(): void
    {
        parent::configure();

        $this->setAdditionalSelects([
            'kit_dispatches.id as id',
            'kit_dispatches.receiver_id as receiver_id',
            'kit_dispatches.created_by as created_by',
            'kit_dispatches.created_at as created_at',
        ])
            ->setSearchDisabled()
            ->setEmptyMessage('No hay despachos de kits en este período. Cambia las fechas o los filtros.')
            ->setConfigurableAreas([
                'after-tools' => 'pages.reports.partials.summary',
                'after-wrapper' => 'partials.panel.table-footer',
            ]);
    }

    /**
     * Get the dispatches of the report, each with only the kits of the chosen kit type and shipping line.
     *
     * @return Builder<KitDispatch>
     */
    public function builder(): Builder
    {
        return $this->report()->query(array_intersect_key($this->getAppliedFiltersWithValues(), array_flip(['kit_type', 'shipping_line'])));
    }

    /**
     * Get the columns of the table (criterion 3).
     *
     * @return array<int, Column>
     */
    public function columns(): array
    {
        return [
            Column::make('Despacho', 'id')
                ->format(fn ($value, KitDispatch $row): string => $row->number()),
            Column::make('Fecha')
                ->label(fn (KitDispatch $row): string => ($row->created_at ?? now())->timezone(config('app.display_timezone'))->format('d/m/Y H:i')),
            Column::make('Trabajador que recibe')
                ->label(fn (KitDispatch $row): string => $row->receiver->full_name),
            Column::make('Kits')
                ->label(fn (KitDispatch $row): View => view('pages.kit-dispatches.partials.kits', ['kitDispatch' => $row])),
            Column::make('Naviera')
                ->label(fn (KitDispatch $row): string => $this->report()->shippingLineCodes($row)),
            Column::make('Despachó')
                ->label(fn (KitDispatch $row): string => $row->creator->name),
            Column::make('Acciones')
                ->label(fn (KitDispatch $row): View => view('pages.kit-dispatches.partials.actions', ['kitDispatch' => $row])),
        ];
    }

    /**
     * Get the filters of the table (criterion 1). The workers are the ones who received a dispatch, even if they were
     * deactivated.
     *
     * @return array<int, Filter>
     */
    public function filters(): array
    {
        return [
            DateFilter::make('Desde', 'from')
                ->config(['pillFormat' => 'd/m/Y'])
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $this->report()->filter($builder, 'from', $value)),
            DateFilter::make('Hasta', 'until')
                ->config(['pillFormat' => 'd/m/Y'])
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $this->report()->filter($builder, 'until', $value)),
            SelectFilter::make('Trabajador que recibe', 'receiver')
                ->options(['' => 'Todos'] + Worker::withTrashed()
                    ->whereIn('id', KitDispatch::query()->select('receiver_id'))
                    ->orderBy('full_name')
                    ->pluck('full_name', 'id')
                    ->all())
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $this->report()->filter($builder, 'receiver', $value)),
            SelectFilter::make('Tipo de kit', 'kit_type')
                ->options(['' => 'Todos'] + KitType::withTrashed()->orderBy('name')->pluck('name', 'id')->all())
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $this->report()->filter($builder, 'kit_type', $value)),
            SelectFilter::make('Línea naviera', 'shipping_line')
                ->options(['' => 'Todas'] + ShippingLine::withTrashed()
                    ->whereIn('id', Kit::query()->select('shipping_line_id'))
                    ->orderBy('code')
                    ->pluck('code', 'id')
                    ->all())
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $this->report()->filter($builder, 'shipping_line', $value)),
        ];
    }

    /**
     * Get the cards of the summary of the chosen dispatches, above the preview (criterion 2).
     *
     * @return list<array{value: int|string, label: string}>
     */
    public function summaryCards(): array
    {
        $summary = $this->report()->summary($this->getAppliedFiltersWithValues());

        return [
            ['value' => $summary['dispatches'], 'label' => 'Despachos del período'],
            ['value' => $summary['kits'], 'label' => 'Kits despachados'],
            ['value' => $summary['receivers'], 'label' => 'Trabajadores que recibieron'],
            ['value' => $summary['certified'], 'label' => 'Kits ya certificados'],
        ];
    }

    /**
     * Get what the preview shows, next to its title.
     */
    public function previewNote(): string
    {
        return 'Una fila por despacho. El Excel trae una fila por kit, con su despacho, su tipo, su naviera, su candado GPS y, si ya se certificó, su contenedor.';
    }

    /**
     * Download the Excel file, one row per kit, with the same filters as the preview (criterion 4).
     */
    #[On('export-kit-dispatch-report')]
    public function export(): BinaryFileResponse
    {
        $filters = $this->getAppliedFiltersWithValues();
        $fileName = sprintf('despachos-de-kits_%s_%s.xlsx', $filters['from'] ?? 'inicio', $filters['until'] ?? 'hoy');

        return Excel::download(new KitDispatchReportExport($filters), $fileName);
    }

    /**
     * Get the report the table shows.
     */
    private function report(): KitDispatchReport
    {
        return app(KitDispatchReport::class);
    }
}
