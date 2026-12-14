<?php

namespace App\Livewire\Tables;

use App\Enums\Permission;
use App\Exports\CertificationReportExport;
use App\Exports\GwfReportExport;
use App\Livewire\Attributes\RequiresPermission;
use App\Models\Certification;
use App\Models\ShippingLine;
use App\Models\User;
use App\Models\Vessel;
use App\Models\VesselCall;
use App\Services\Reports\CertificationReport;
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
 * The preview of the report of certifications (H55): one row per assignment started in the period, every one but the
 * annulled, with its summary on top. «Exportar a Excel» downloads the same rows with the same filters.
 */
#[RequiresPermission(Permission::ReportsCertificationsView)]
class CertificationReportTable extends BaseTable
{
    /**
     * The time limit of the company, read once per request.
     */
    protected ?int $timeLimit = null;

    /**
     * Open on today, like the daily summary of BUMMOCK (criterion 1). They are filters like the others: without them,
     * the report lists every assignment.
     */
    public function mount(): void
    {
        $today = now(config('app.display_timezone'))->toDateString();

        $this->appliedFilters['from'] ??= $today;
        $this->appliedFilters['until'] ??= $today;
        $this->filterComponents = $this->appliedFilters;
    }

    /**
     * Configure the table.
     */
    public function configure(): void
    {
        parent::configure();

        $this->setAdditionalSelects([
            'certifications.id as id',
            'certifications.kit_id as kit_id',
            'certifications.shipping_line_id as shipping_line_id',
            'certifications.certified_by as certified_by',
            'certifications.client as client',
            'certifications.started_at as started_at',
            'certifications.closed_at as closed_at',
            'certifications.annulled_at as annulled_at',
        ])
            ->setSearchDisabled()
            ->setEmptyMessage('No hay asignaciones en este período. Cambia las fechas o los filtros.')
            ->setConfigurableAreas([
                'after-tools' => 'pages.reports.partials.summary',
                'after-wrapper' => 'partials.panel.table-footer',
            ]);
    }

    /**
     * Get the assignments of the report.
     *
     * @return Builder<Certification>
     */
    public function builder(): Builder
    {
        return $this->report()->query();
    }

    /**
     * Get the columns of the table (criterion 3).
     *
     * @return array<int, Column>
     */
    public function columns(): array
    {
        return [
            Column::make('Contenedor', 'container')
                ->format(fn (string $value): View => view('pages.certifications.partials.container', ['container' => $value])),
            Column::make('Estado')
                ->label(fn (Certification $row): View => view('pages.certifications.partials.status', ['status' => $row->status()])),
            Column::make('Naviera')
                ->label(fn (Certification $row): string => $row->shippingLine->code),
            Column::make('Booking y cliente', 'booking')
                ->format(fn (string $value, Certification $row): View => view('pages.reports.partials.two-lines', ['first' => $value, 'second' => $row->client ?? 'Sin cliente'])),
            Column::make('Kit')
                ->label(fn (Certification $row): string => $row->kit->pouch_code),
            Column::make('Inspector')
                ->label(fn (Certification $row): string => $row->certifier->name),
            Column::make('Inicio y cierre')
                ->label(fn (Certification $row): View => view('pages.reports.partials.two-lines', [
                    'first' => $row->started_at->timezone(config('app.display_timezone'))->format('d/m H:i'),
                    'second' => $row->closed_at !== null ? 'Cierre '.$row->closed_at->timezone(config('app.display_timezone'))->format('d/m H:i') : 'Sin cerrar',
                ])),
            Column::make('Duración')
                ->label(fn (Certification $row): View => view('pages.reports.partials.duration', [
                    'minutes' => $this->report()->durationInMinutes($row),
                    'timeLimit' => $this->timeLimit(),
                ])),
            Column::make('Acciones')
                ->label(fn (Certification $row): View => view('pages.reports.partials.actions', ['certification' => $row])),
        ];
    }

    /**
     * Get the filters of the table (criterion 1). The shipping lines and the inspectors are the ones with an
     * assignment, even if they were deactivated.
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
            SelectFilter::make('Línea naviera', 'shipping_line')
                ->options(['' => 'Todas'] + ShippingLine::withTrashed()
                    ->whereIn('id', Certification::query()->select('shipping_line_id'))
                    ->orderBy('code')
                    ->pluck('code', 'id')
                    ->all())
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $this->report()->filter($builder, 'shipping_line', $value)),
            SelectFilter::make('Nave', 'vessel')
                ->options(['' => 'Todas'] + Vessel::withTrashed()
                    ->whereIn('id', VesselCall::query()->whereIn('id', Certification::query()->select('vessel_call_id'))->select('vessel_id'))
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $this->report()->filter($builder, 'vessel', $value)),
            SelectFilter::make('Inspector', 'inspector')
                ->options(['' => 'Todos'] + User::withTrashed()
                    ->whereIn('id', Certification::query()->select('certified_by'))
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $this->report()->filter($builder, 'inspector', $value)),
            SelectFilter::make('Estado', 'status')
                ->options(['' => 'Todos'] + $this->report()->statusOptions())
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $this->report()->filter($builder, 'status', $value)),
        ];
    }

    /**
     * Get the cards of the summary of the chosen assignments, above the preview (criterion 2).
     *
     * @return list<array{value: int|string, label: string}>
     */
    public function summaryCards(): array
    {
        $summary = $this->report()->summary($this->getAppliedFiltersWithValues(), $this->timeLimit());

        return [
            ['value' => $summary['assignments'], 'label' => 'Asignaciones del período'],
            ['value' => $summary['closed'], 'label' => 'Cerradas'],
            ['value' => $summary['averageMinutes'] !== null ? $summary['averageMinutes'].' min' : '—', 'label' => 'Tiempo promedio'],
            ['value' => $summary['withinTimeLimit'].' de '.$summary['closed'], 'label' => 'Dentro del plazo de '.$this->timeLimit().' min'],
        ];
    }

    /**
     * Get what the preview shows, next to its title.
     */
    public function previewNote(): string
    {
        return 'Es lo mismo que trae el Excel, con los filtros de arriba.';
    }

    /**
     * Download the Excel file with the same rows and filters as the preview, every page of it (criterion 5).
     */
    #[On('export-certification-report')]
    public function export(): BinaryFileResponse
    {
        $filters = $this->getAppliedFiltersWithValues();
        $fileName = sprintf('certificaciones_%s_%s.xlsx', $filters['from'] ?? 'inicio', $filters['until'] ?? 'hoy');

        return Excel::download(new CertificationReportExport($filters, $this->timeLimit()), $fileName);
    }

    /**
     * Download the file of the GWF template with the same filters as the preview (H59, criterion 2).
     */
    #[On('export-gwf-report')]
    public function exportGwf(): BinaryFileResponse
    {
        $filters = $this->getAppliedFiltersWithValues();

        return Excel::download(new GwfReportExport($filters), GwfReportExport::fileName($filters));
    }

    /**
     * Get the minutes a certification should take at most, read from the company once per request.
     */
    public function timeLimit(): int
    {
        return $this->timeLimit ??= $this->report()->timeLimit();
    }

    /**
     * Get the report the table shows.
     */
    private function report(): CertificationReport
    {
        return app(CertificationReport::class);
    }
}
