<?php

namespace App\Livewire\GpsDevices;

use App\Actions\GpsDevices\ReleaseGpsDeviceReservation;
use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Livewire\Forms\GpsDeviceReservationReleaseForm;
use App\Models\GpsDevice;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The window that releases the reservation of a GPS lock (H53).
 */
#[RequiresPermission(Permission::GpsDevicesReserve)]
class ReservationReleaseModal extends Component
{
    public GpsDeviceReservationReleaseForm $form;

    /**
     * Open the window for the given lock.
     */
    #[On('release-gps-device-reservation')]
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
    public function save(ReleaseGpsDeviceReservation $releaseGpsDeviceReservation): void
    {
        /** @var User $user */
        $user = Auth::user();

        $code = $this->form->save($releaseGpsDeviceReservation, $user)->gpsDevice->code;
        $this->form->openModal = false;

        $this->dispatch('toast', icon: 'success', title: 'Reserva liberada', text: "Se liberó la reserva de {$code}: vuelve a Disponible.");
        $this->dispatch('refreshDatatable');
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        return view('pages.gps-devices.reservation-release-modal', [
            'gpsDevice' => GpsDevice::withTrashed()->with(['gpsDeviceModel.brand', 'branch', 'reservation.user'])->find($this->form->gpsDeviceId),
        ]);
    }
}
