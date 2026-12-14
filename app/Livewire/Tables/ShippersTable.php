<?php

namespace App\Livewire\Tables;

use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Models\Shipper;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filter;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

#[RequiresPermission(Permission::ShippersManage, Permission::ShippersDeactivate)]
class ShippersTable extends BaseTable
{
    /**
     * Configure the table.
     */
    public function configure(): void
    {
        parent::configure();

        $this->setAdditionalSelects(['shippers.id as id'])
            ->setSearchPlaceholder('Razón social o RUC')
            ->setEmptyMessage('No se encontraron embarcadores.')
            ->setConfigurableAreas([
                'toolbar-right-end' => 'pages.shippers.partials.options',
                'after-wrapper' => 'partials.panel.table-footer',
            ]);
    }

    /**
     * Get the query of the table, with the deactivated shippers too, ordered by business name.
     *
     * @return Builder<Shipper>
     */
    public function builder(): Builder
    {
        return Shipper::withTrashed()->orderBy('business_name');
    }

    /**
     * Get the columns of the table.
     *
     * @return array<int, Column>
     */
    public function columns(): array
    {
        return [
            Column::make('RUC', 'document_number')->searchable(),
            Column::make('Razón social', 'business_name')->searchable(),
            Column::make('Correo', 'email')
                ->format(fn (?string $value): string => $value ?? '—'),
            Column::make('Teléfono', 'phone')
                ->format(fn (?string $value): string => $value ?? '—'),
            Column::make('Estado', 'deleted_at')
                ->format(fn ($value, Shipper $row): View => view('pages.shippers.partials.status', ['shipper' => $row])),
            Column::make('Acciones')
                ->label(fn (Shipper $row): View => view('pages.shippers.partials.actions', ['shipper' => $row])),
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
                ->options(['' => 'Todos', 'active' => 'Activo', 'inactive' => 'Desactivado'])
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $value === 'active'
                    ? $builder->whereNull('deleted_at')
                    : $builder->whereNotNull('deleted_at')),
        ];
    }

    /**
     * Deactivate the given shipper.
     */
    #[RequiresPermission(Permission::ShippersDeactivate)]
    public function deactivate(int $id): void
    {
        $shipper = $this->builder()->findOrFail($id);

        if ($shipper->trashed()) {
            $this->dispatch('toast', icon: 'warning', title: 'Embarcador ya desactivado', text: 'Este embarcador ya está desactivado.');

            return;
        }

        $shipper->delete();

        $this->dispatch('toast', icon: 'success', title: 'Embarcador desactivado', text: 'El embarcador se desactivó correctamente.');
    }

    /**
     * Reactivate the given shipper.
     */
    #[RequiresPermission(Permission::ShippersDeactivate)]
    public function reactivate(int $id): void
    {
        $shipper = $this->builder()->findOrFail($id);

        if (! $shipper->trashed()) {
            $this->dispatch('toast', icon: 'warning', title: 'Embarcador ya activo', text: 'Este embarcador ya está activo.');

            return;
        }

        $shipper->restore();

        $this->dispatch('toast', icon: 'success', title: 'Embarcador reactivado', text: 'El embarcador se reactivó correctamente.');
    }
}
