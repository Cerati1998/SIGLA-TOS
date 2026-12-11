<?php

namespace App\Livewire\GpsDevices;

use App\Enums\GpsDeviceStatus;
use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Models\GpsDevice;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * How many GPS devices are in each status, without the search or the other filters of the list; touching one filters the
 * list by it (H49, criterion 2). It counts again when the list changes.
 */
#[RequiresPermission(Permission::GpsDevicesView)]
class StatusCounters extends Component
{
    /**
     * Render the component.
     */
    #[On(['refreshDatatable', 'gps-device-status-changed'])]
    public function render(): View
    {
        $counts = GpsDevice::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('pages.gps-devices.status-counters', [
            'counters' => [
                ...array_map(fn (GpsDeviceStatus $status): array => [
                    'status' => $status->value,
                    'label' => $status->label(),
                    'count' => (int) ($counts[$status->value] ?? 0),
                ], GpsDeviceStatus::cases()),
                ['status' => 'inactive', 'label' => 'Desactivado', 'count' => GpsDevice::onlyTrashed()->count()],
            ],
        ]);
    }
}
