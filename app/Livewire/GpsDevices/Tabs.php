<?php

namespace App\Livewire\GpsDevices;

use App\Enums\GpsDeviceStatus;
use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Models\GpsDevice;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The views of the GPS devices, with how many locks wait for their return (H46). It counts again when a table changes.
 */
#[RequiresPermission(Permission::GpsDevicesView)]
class Tabs extends Component
{
    /**
     * The name of the route of the view shown.
     */
    #[Locked]
    public string $current;

    /**
     * Render the component.
     */
    #[On('refreshDatatable')]
    public function render(): View
    {
        return view('pages.gps-devices.tabs', [
            'removedCount' => GpsDevice::query()->where('status', GpsDeviceStatus::Removed)->count(),
        ]);
    }
}
