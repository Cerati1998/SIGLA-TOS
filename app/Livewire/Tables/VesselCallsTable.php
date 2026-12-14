<?php

namespace App\Livewire\Tables;

use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Models\VesselCall;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filter;
use Rappasoft\LaravelLivewireTables\Views\Filters\DateFilter;

/**
 * The list of the vessel calls (H58).
 */
#[RequiresPermission(Permission::VesselCallsManage)]
class VesselCallsTable extends BaseTable
{
    /**
     * How many days back the ETA filter starts when the list is opened, today included (criterion 11).
     */
    public const int DEFAULT_DAYS = 30;

    /**
     * Show the calls of the last days and the ones to come at first. It is a filter like the others: without it, the
     * list shows every call.
     */
    public function mount(): void
    {
        $this->appliedFilters['eta_from'] ??= now(config('app.display_timezone'))->subDays(self::DEFAULT_DAYS - 1)->toDateString();
        $this->filterComponents = $this->appliedFilters;
    }

    /**
     * Configure the table.
     */
    public function configure(): void
    {
        parent::configure();

        $this->setAdditionalSelects(['vessel_calls.id as id', 'vessel_calls.vessel_id as vessel_id'])
            ->setSearchPlaceholder('Nave o viaje')
            ->setEmptyMessage('No se encontraron anuncios de nave.')
            ->setConfigurableAreas([
                'toolbar-right-end' => 'pages.vessel-calls.partials.options',
                'after-wrapper' => 'partials.panel.table-footer',
            ]);
    }

    /**
     * Get the query of the table: the calls without an ETA first, to fill it in, and then by ETA, the latest first
     * (criteria 5 and 7).
     *
     * @return Builder<VesselCall>
     */
    public function builder(): Builder
    {
        return VesselCall::query()
            ->with('vessel')
            ->withCount('certifications')
            ->orderByRaw('vessel_calls.eta is not null')
            ->orderByDesc('vessel_calls.eta')
            ->orderByDesc('vessel_calls.id');
    }

    /**
     * Get the columns of the table.
     *
     * @return array<int, Column>
     */
    public function columns(): array
    {
        return [
            Column::make('Nave')
                ->label(fn (VesselCall $row): string => $row->vessel->name)
                ->searchable(fn (Builder $query, string $search) => $query
                    ->orWhereHas('vessel', fn (Builder $vessels) => $vessels->where('name', 'like', "%{$search}%"))),
            Column::make('Viaje', 'voyage')->searchable(),
            Column::make('ETA', 'eta')
                ->format(fn ($value, VesselCall $row): View => view('pages.vessel-calls.partials.eta', ['vesselCall' => $row])),
            Column::make('Semana')
                ->label(fn (VesselCall $row): string => (string) ($row->eta?->isoWeek() ?? '—')),
            Column::make('Certificaciones')
                ->label(fn (VesselCall $row): string => (string) $row->getAttribute('certifications_count')),
            Column::make('Acciones')
                ->label(fn (VesselCall $row): View => view('pages.vessel-calls.partials.actions', ['vesselCall' => $row])),
        ];
    }

    /**
     * Get the filters of the table: the ETA from and until. The calls without an ETA show always, because their ETA is
     * still missing (criterion 11).
     *
     * @return array<int, Filter>
     */
    public function filters(): array
    {
        return [
            DateFilter::make('ETA desde', 'eta_from')
                ->config(['pillFormat' => 'd/m/Y'])
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $builder->where(fn (Builder $calls) => $calls
                    ->whereNull('vessel_calls.eta')
                    ->orWhereDate('vessel_calls.eta', '>=', $value))),
            DateFilter::make('ETA hasta', 'eta_until')
                ->config(['pillFormat' => 'd/m/Y'])
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $builder->where(fn (Builder $calls) => $calls
                    ->whereNull('vessel_calls.eta')
                    ->orWhereDate('vessel_calls.eta', '<=', $value))),
        ];
    }

    /**
     * Delete the given vessel call, only while it has no certifications (assumption 3).
     */
    public function delete(int $id): void
    {
        $vesselCall = VesselCall::query()->find($id);

        if ($vesselCall === null) {
            $this->dispatch('toast', icon: 'warning', title: 'Anuncio ya eliminado', text: 'Este anuncio de nave ya no existe.');

            return;
        }

        if ($vesselCall->certifications()->exists()) {
            $this->dispatch('toast', icon: 'warning', title: 'No se puede eliminar', text: 'Este anuncio ya tiene certificaciones enlazadas.');

            return;
        }

        $vesselCall->delete();

        $this->dispatch('toast', icon: 'success', title: 'Anuncio de nave eliminado', text: 'El anuncio de nave se eliminó correctamente.');
    }
}
