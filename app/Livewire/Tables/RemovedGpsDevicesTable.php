<?php

namespace App\Livewire\Tables;

use App\Enums\GpsDeviceRemovalOrigin;
use App\Enums\GpsDeviceStatus;
use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Models\Branch;
use App\Models\GpsDevice;
use App\Models\GpsDeviceMovement;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filter;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

/**
 * The removed GPS locks that wait for the warehouse to confirm their return (H46).
 */
#[RequiresPermission(Permission::GpsDevicesView)]
class RemovedGpsDevicesTable extends BaseTable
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
            'gps_devices.branch_id as branch_id',
            'gps_devices.status as status',
        ])
            ->setSearchPlaceholder('Código, funda o contenedor')
            ->setEmptyMessage('No hay candados por confirmar. Los que se retiren aparecerán aquí.')
            ->setConfigurableAreas(['after-wrapper' => 'partials.panel.table-footer']);
    }

    /**
     * Get the query of the table, the ones removed the longest ago first.
     *
     * @return Builder<GpsDevice>
     */
    public function builder(): Builder
    {
        return GpsDevice::query()
            ->where('gps_devices.status', GpsDeviceStatus::Removed)
            ->with(['gpsDeviceModel', 'branch', 'removal.user', 'removal.certification', 'removal.assignment.kit'])
            ->orderBy(GpsDeviceMovement::query()
                ->selectRaw('max(gps_device_movements.id)')
                ->whereColumn('gps_device_movements.gps_device_id', 'gps_devices.id')
                ->where('gps_device_movements.to_status', GpsDeviceStatus::Removed));
    }

    /**
     * Get the columns of the table.
     *
     * @return array<int, Column>
     */
    public function columns(): array
    {
        return [
            Column::make('Candado', 'code')
                ->format(fn (string $value, GpsDevice $row): View => view('pages.gps-devices.partials.removed.lock', ['gpsDevice' => $row]))
                ->searchable(),
            Column::make('Sucursal')
                ->label(fn (GpsDevice $row): string => $row->branch->name),
            Column::make('Kit y contenedor')
                ->label(fn (GpsDevice $row): View => view('pages.gps-devices.partials.removed.unit', ['removal' => $row->removal]))
                ->searchable(fn (Builder $query, string $search) => $query
                    ->orWhereHas('removal.assignment.kit', fn (Builder $kits) => $kits->where('pouch_code', 'like', "%{$search}%"))
                    ->orWhereHas('removal.certification', fn (Builder $certifications) => $certifications->where('container', 'like', "%{$search}%"))),
            Column::make('Origen del retiro')
                ->label(fn (GpsDevice $row): View => view('pages.gps-devices.partials.removed.origin', ['origin' => $row->removal?->removalOrigin()])),
            Column::make('Retirado')
                ->label(fn (GpsDevice $row): View => view('pages.gps-devices.partials.removed.removal', ['removal' => $row->removal])),
            Column::make('Acciones')
                ->label(fn (GpsDevice $row): View => view('pages.gps-devices.partials.removed.actions', ['gpsDevice' => $row])),
        ];
    }

    /**
     * Get the filters of the table. The branches are the ones that have a removed lock, even if they were deactivated.
     *
     * @return array<int, Filter>
     */
    public function filters(): array
    {
        return [
            SelectFilter::make('Sucursal', 'branch')
                ->options(['' => 'Todas'] + Branch::withTrashed()
                    ->whereIn('id', GpsDevice::query()->where('status', GpsDeviceStatus::Removed)->select('branch_id'))
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $builder->where('gps_devices.branch_id', (int) $value)),
            SelectFilter::make('Origen del retiro', 'origin')
                ->options(['' => 'Todos'] + GpsDeviceRemovalOrigin::options())
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $builder
                    ->whereHas('removal', fn (Builder $movements) => $movements->where(GpsDeviceRemovalOrigin::from($value)->conditions()))),
        ];
    }
}
