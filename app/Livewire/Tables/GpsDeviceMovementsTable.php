<?php

namespace App\Livewire\Tables;

use App\Enums\GpsDeviceMovementType;
use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Models\GpsDevice;
use App\Models\GpsDeviceMovement;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filter;
use Rappasoft\LaravelLivewireTables\Views\Filters\DateFilter;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

/**
 * The movements of all the GPS devices (H49, criterion 3).
 */
#[RequiresPermission(Permission::GpsDevicesView)]
class GpsDeviceMovementsTable extends BaseTable
{
    /**
     * How many days the list shows when it is opened, today included.
     */
    public const int DEFAULT_DAYS = 30;

    /**
     * Show the last days at first. It is a filter like the others: without it, the list shows every movement.
     */
    public function mount(): void
    {
        $this->appliedFilters['from'] ??= now(config('app.display_timezone'))->subDays(self::DEFAULT_DAYS - 1)->toDateString();
        $this->filterComponents = $this->appliedFilters;
    }

    /**
     * Configure the table.
     */
    public function configure(): void
    {
        parent::configure();

        $this->setAdditionalSelects([
            'gps_device_movements.id as id',
            'gps_device_movements.gps_device_id as gps_device_id',
            'gps_device_movements.gps_device_assignment_id as gps_device_assignment_id',
            'gps_device_movements.gps_device_maintenance_id as gps_device_maintenance_id',
            'gps_device_movements.certification_id as certification_id',
            'gps_device_movements.type as type',
            'gps_device_movements.from_status as from_status',
            'gps_device_movements.to_status as to_status',
            'gps_device_movements.origin as origin',
            'gps_device_movements.reason as reason',
            'gps_device_movements.user_id as user_id',
        ])
            ->setSearchPlaceholder('Candado, funda o contenedor')
            ->setEmptyMessage(GpsDeviceMovement::query()->exists()
                ? 'No se encontraron movimientos. Cambia la búsqueda o los filtros.'
                : 'Aún no hay movimientos. Los candados registrados antes empiezan sin movimientos.')
            ->setConfigurableAreas(['after-wrapper' => 'partials.panel.table-footer']);
    }

    /**
     * Get the query of the table, the last movements first.
     *
     * @return Builder<GpsDeviceMovement>
     */
    public function builder(): Builder
    {
        return GpsDeviceMovement::query()
            ->with(['gpsDevice', 'assignment.kit.certification', 'certification', 'maintenance', 'user'])
            ->orderByDesc('gps_device_movements.id');
    }

    /**
     * Get the columns of the table.
     *
     * @return array<int, Column>
     */
    public function columns(): array
    {
        return [
            Column::make('Fecha y hora', 'created_at')
                ->format(fn ($value, GpsDeviceMovement $row): View => view('pages.gps-devices.partials.movements.time', ['movement' => $row])),
            Column::make('Candado')
                ->label(fn (GpsDeviceMovement $row): View => view('pages.gps-devices.partials.movements.lock', ['movement' => $row]))
                ->searchable(fn (Builder $query, string $search) => $query
                    ->orWhereHas('gpsDevice', fn (Builder $gpsDevices) => $gpsDevices->where('code', 'like', "%{$search}%"))),
            Column::make('Movimiento')
                ->label(fn (GpsDeviceMovement $row): View => view('pages.gps-devices.partials.movements.type', ['movement' => $row])),
            Column::make('Estado')
                ->label(fn (GpsDeviceMovement $row): View => view('pages.gps-devices.partials.movements.status', ['movement' => $row])),
            Column::make('Kit')
                ->label(fn (GpsDeviceMovement $row): View => view('pages.gps-devices.partials.movements.kit', ['movement' => $row]))
                ->searchable(fn (Builder $query, string $search) => $query
                    ->orWhereHas('assignment.kit', fn (Builder $kits) => $kits->where('pouch_code', 'like', "%{$search}%"))
                    ->orWhereHas('certification', fn (Builder $certifications) => $certifications->where('container', 'like', "%{$search}%"))
                    ->orWhere(fn (Builder $movements) => $movements
                        ->whereNull('gps_device_movements.certification_id')
                        ->whereHas('assignment.kit.certification', fn (Builder $certifications) => $certifications->where('container', 'like', "%{$search}%")))),
            Column::make('Usuario')
                ->label(fn (GpsDeviceMovement $row): string => $row->user->name),
        ];
    }

    /**
     * Get the filters of the table. The locks and the users are the ones with a movement, even if they were deactivated.
     *
     * @return array<int, Filter>
     */
    public function filters(): array
    {
        return [
            SelectFilter::make('Candado', 'gps_device')
                ->options(['' => 'Todos'] + GpsDevice::withTrashed()
                    ->whereIn('id', GpsDeviceMovement::query()->select('gps_device_id'))
                    ->orderBy('code')
                    ->pluck('code', 'id')
                    ->all())
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $builder->where('gps_device_movements.gps_device_id', (int) $value)),
            SelectFilter::make('Tipo', 'type')
                ->options(['' => 'Todos'] + GpsDeviceMovementType::options())
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $builder->where('gps_device_movements.type', $value)),
            SelectFilter::make('Usuario', 'user')
                ->options(['' => 'Todos'] + User::withTrashed()
                    ->whereIn('id', GpsDeviceMovement::query()->select('user_id'))
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $builder->where('gps_device_movements.user_id', (int) $value)),
            DateFilter::make('Desde', 'from')
                ->config(['pillFormat' => 'd/m/Y'])
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $builder->where('gps_device_movements.created_at', '>=', self::day($value)->startOfDay()->utc())),
            DateFilter::make('Hasta', 'until')
                ->config(['pillFormat' => 'd/m/Y'])
                ->setInputAttributes(self::CONTROL_ATTRIBUTES)
                ->filter(fn (Builder $builder, string $value) => $builder->where('gps_device_movements.created_at', '<=', self::day($value)->endOfDay()->utc())),
        ];
    }

    /**
     * Get a day of Lima chosen in a filter.
     */
    private static function day(string $value): Carbon
    {
        return Carbon::parse($value, config('app.display_timezone'));
    }
}
