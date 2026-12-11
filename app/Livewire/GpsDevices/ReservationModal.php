<?php

namespace App\Livewire\GpsDevices;

use App\Actions\GpsDevices\ReserveGpsDevice;
use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Livewire\Forms\GpsDeviceReservationForm;
use App\Models\GpsDevice;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The window that reserves a GPS lock (H53).
 */
#[RequiresPermission(Permission::GpsDevicesReserve)]
class ReservationModal extends Component
{
    public GpsDeviceReservationForm $form;

    /**
     * Open the window for the given lock.
     */
    #[On('reserve-gps-device')]
    public function open(int $gpsDeviceId): void
    {
        $gpsDevice = GpsDevice::withTrashed()->findOrFail($gpsDeviceId);

        $this->form->reset();
        $this->form->resetValidation();
        $this->form->setGpsDevice($gpsDevice);
        $this->form->openModal = true;
    }

    /**
     * Save, close the window and refresh the table.
     */
    public function save(ReserveGpsDevice $reserveGpsDevice): void
    {
        /** @var User $user */
        $user = Auth::user();

        $code = $this->form->save($reserveGpsDevice, $user)->gpsDevice->code;
        $this->form->openModal = false;

        $this->dispatch('toast', icon: 'success', title: 'Candado reservado', text: "{$code} quedó reservado.");
        $this->dispatch('refreshDatatable');
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        return view('pages.gps-devices.reservation-modal', [
            'gpsDevice' => GpsDevice::withTrashed()->with(['gpsDeviceModel.brand', 'branch'])->find($this->form->gpsDeviceId),
        ]);
    }
}
