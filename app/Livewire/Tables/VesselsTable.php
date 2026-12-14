<?php

namespace App\Livewire\Tables;

use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Models\Vessel;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filter;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

#[RequiresPermission(Permission::VesselsManage, Permission::VesselsDeactivate)]
class VesselsTable extends BaseTable
{
    /**
     * Configure the table.
     */
    public function configure(): void
    {
        parent::configure();

        $this->setAdditionalSelects(['vessels.id as id'])
            ->setSearchPlaceholder('Nombre o número IMO')
            ->setEmptyMessage('No se encontraron naves.')
            ->setConfigurableAreas([
                'toolbar-right-end' => 'pages.vessels.partials.options',
                'after-wrapper' => 'partials.panel.table-footer',
            ]);
    }

    /**
     * Get the query of the table, with the deactivated vessels too, ordered by name (criterion 5).
     *
     * @return Builder<Vessel>
     */
    public function builder(): Builder
    {
        return Vessel::withTrashed()->orderBy('name');
    }

    /**
     * Get the columns of the table. What is not known is shown as «—».
     *
     * @return array<int, Column>
     */
    public function columns(): array
    {
        return [
            Column::make('Nombre', 'name')->searchable(),
            Column::make('Tipo', 'type')
                ->format(fn ($value, Vessel $row): string => $row->type?->label() ?? '—'),
            Column::make('Número IMO', 'imo_number')->searchable()
                ->format(fn (?string $value): string => $value ?? '—'),
            Column::make('Call sign', 'call_sign')
                ->format(fn (?string $value): string => $value ?? '—'),
            Column::make('Estado', 'deleted_at')
                ->format(fn ($value, Vessel $row): View => view('pages.vessels.partials.status', ['vessel' => $row])),
            Column::make('Acciones')
                ->label(fn (Vessel $row): View => view('pages.vessels.partials.actions', ['vessel' => $row])),
        ];
    }

    /**
     * Get the filters of the table.
     *
     * @return array<int, Filter>
     */
    public function filters(): array
    {
        return [
            SelectFilter::make('Estado', 'status')
                ->options(['' => 'Todas', 'active' => 'Activa', 'inactive' => 'Desactivada'])
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $value === 'active'
                    ? $builder->whereNull('deleted_at')
                    : $builder->whereNotNull('deleted_at')),
        ];
    }

    /**
     * Deactivate the given vessel (criterion 4).
     */
    #[RequiresPermission(Permission::VesselsDeactivate)]
    public function deactivate(int $id): void
    {
        $vessel = $this->builder()->findOrFail($id);

        if ($vessel->trashed()) {
            $this->dispatch('toast', icon: 'warning', title: 'Nave ya desactivada', text: 'Esta nave ya está desactivada.');

            return;
        }

        $vessel->delete();

        $this->dispatch('toast', icon: 'success', title: 'Nave desactivada', text: 'La nave se desactivó correctamente.');
    }

    /**
     * Reactivate the given vessel (criterion 4).
     */
    #[RequiresPermission(Permission::VesselsDeactivate)]
    public function reactivate(int $id): void
    {
        $vessel = $this->builder()->findOrFail($id);

        if (! $vessel->trashed()) {
            $this->dispatch('toast', icon: 'warning', title: 'Nave ya activa', text: 'Esta nave ya está activa.');

            return;
        }

        $vessel->restore();

        $this->dispatch('toast', icon: 'success', title: 'Nave reactivada', text: 'La nave se reactivó correctamente.');
    }
}
