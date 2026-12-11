<?php

namespace App\Livewire\Tables;

use App\Enums\GpsDeviceOwnership;
use App\Enums\GpsDeviceStatus;
use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Models\Branch;
use App\Models\GpsDevice;
use App\Models\GpsDeviceModel;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filter;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

#[RequiresPermission(Permission::GpsDevicesView)]
class GpsDevicesTable extends BaseTable
{
    /**
     * Configure the table.
     */
    public function configure(): void
    {
        parent::configure();

        $this->setAdditionalSelects([
            'gps_devices.id as id',
            'gps_devices.gps_device_model_id as gps_device_model_id',
            'gps_devices.ownership as ownership',
            'gps_devices.rental_provider_id as rental_provider_id',
            'gps_devices.branch_id as branch_id',
            'gps_devices.status as status',
            'gps_devices.monitoring_asset_id as monitoring_asset_id',
            'gps_devices.photo_path as photo_path',
            'gps_devices.thumbnail_path as thumbnail_path',
        ])
            ->setSearchPlaceholder('Código o ID de 24HM')
            ->setEmptyMessage('No se encontraron dispositivos GPS.')
            ->setConfigurableAreas([
                'toolbar-right-end' => 'pages.gps-devices.partials.options',
                'after-wrapper' => 'partials.panel.table-footer',
            ]);
    }

    /**
     * Get the query of the table, with the deactivated devices too, ordered by code.
     *
     * @return Builder<GpsDevice>
     */
    public function builder(): Builder
    {
        return GpsDevice::withTrashed()
            ->with(['gpsDeviceModel.brand', 'rentalProvider', 'branch'])
            ->withLocation()
            ->withManualRemoval()
            ->orderBy('gps_devices.code');
    }

    /**
     * Get the columns of the table.
     *
     * @return array<int, Column>
     */
    public function columns(): array
    {
        return [
            Column::make('Foto')
                ->label(fn (GpsDevice $row): View => view('pages.gps-devices.partials.photo', ['gpsDevice' => $row])),
            Column::make('Código', 'code')
                ->format(fn ($value, GpsDevice $row): View => view('pages.gps-devices.partials.code', ['gpsDevice' => $row]))
                ->searchable(fn (Builder $query, string $search) => $query
                    ->orWhere('gps_devices.code', 'like', "%{$search}%")
                    ->orWhere('gps_devices.monitoring_asset_id', 'like', "%{$search}%")),
            Column::make('Modelo')
                ->label(fn (GpsDevice $row): View => view('pages.gps-devices.partials.model', ['gpsDevice' => $row])),
            Column::make('Sucursal')
                ->label(fn (GpsDevice $row): View => view('pages.gps-devices.partials.branch', ['gpsDevice' => $row])),
            Column::make('Estado', 'deleted_at')
                ->format(fn ($value, GpsDevice $row): View => view('pages.gps-devices.partials.status', ['gpsDevice' => $row])),
            Column::make('Dónde está')
                ->label(fn (GpsDevice $row): View => view('pages.gps-devices.partials.location', ['gpsDevice' => $row])),
            Column::make('Acciones')
                ->label(fn (GpsDevice $row): View => view('pages.gps-devices.partials.actions', ['gpsDevice' => $row])),
        ];
    }

    /**
     * Get the filters of the table. The models and branches are the ones that have a device, even if they were
     * deactivated.
     *
     * @return array<int, Filter>
     */
    public function filters(): array
    {
        return [
            SelectFilter::make('Modelo', 'model')
                ->options(['' => 'Todos'] + GpsDeviceModel::withTrashed()
                    ->whereIn('id', GpsDevice::withTrashed()->select('gps_device_model_id'))
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $builder->where('gps_devices.gps_device_model_id', (int) $value)),
            SelectFilter::make('Propiedad', 'ownership')
                ->options(['' => 'Todas'] + GpsDeviceOwnership::options())
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $builder->where('gps_devices.ownership', $value)),
            SelectFilter::make('Sucursal', 'branch')
                ->options(['' => 'Todas'] + Branch::withTrashed()
                    ->whereIn('id', GpsDevice::withTrashed()->select('branch_id'))
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $builder->where('gps_devices.branch_id', (int) $value)),
            SelectFilter::make('Estado', 'status')
                ->options(['' => 'Todos'] + GpsDeviceStatus::options() + ['inactive' => 'Desactivado'])
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $value === 'inactive'
                    ? $builder->whereNotNull('gps_devices.deleted_at')
                    : $builder->whereNull('gps_devices.deleted_at')->where('gps_devices.status', $value)),
        ];
    }

    /**
     * Filter by the status of the counter that was touched, or by none when it was already the filter (H49, criterion 2).
     */
    #[On('filter-gps-devices-by-status')]
    public function filterByStatus(string $status): void
    {
        $this->setFilter('status', $status);
        $this->resetComputedPage();
    }

    /**
     * Deactivate the given device: it is discharged. Only an available one, checked in the same query, in case it was
     * dispatched meanwhile (H44, criterion 8).
     */
    #[RequiresPermission(Permission::GpsDevicesDeactivate)]
    public function deactivate(int $id): void
    {
        $gpsDevice = $this->builder()->findOrFail($id);

        if ($gpsDevice->trashed()) {
            $this->dispatch('toast', icon: 'warning', title: 'Dispositivo GPS ya desactivado', text: 'Este dispositivo GPS ya está desactivado.');

            return;
        }

        if (GpsDevice::query()->whereKey($id)->where('status', GpsDeviceStatus::Available)->delete() === 0) {
            $this->dispatch('toast', icon: 'warning', title: 'No se puede desactivar', text: $gpsDevice->isReserved()
                ? "{$gpsDevice->code} está Reservado: libera la reserva primero."
                : "{$gpsDevice->code} está {$gpsDevice->status->label()}: se desactiva cuando vuelva a estar Disponible.");

            return;
        }

        $this->dispatch('toast', icon: 'success', title: 'Dispositivo GPS desactivado', text: 'El dispositivo GPS se desactivó correctamente.');
        $this->dispatch('gps-device-status-changed');
    }

    /**
     * Reactivate the given device.
     */
    #[RequiresPermission(Permission::GpsDevicesDeactivate)]
    public function reactivate(int $id): void
    {
        $gpsDevice = $this->builder()->findOrFail($id);

        if (! $gpsDevice->trashed()) {
            $this->dispatch('toast', icon: 'warning', title: 'Dispositivo GPS ya activo', text: 'Este dispositivo GPS ya está activo.');

            return;
        }

        $gpsDevice->restore();

        $this->dispatch('toast', icon: 'success', title: 'Dispositivo GPS reactivado', text: 'El dispositivo GPS se reactivó correctamente.');
        $this->dispatch('gps-device-status-changed');
    }
}
