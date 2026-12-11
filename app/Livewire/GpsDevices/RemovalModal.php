<?php

namespace App\Livewire\GpsDevices;

use App\Actions\GpsDevices\RemoveGpsDeviceManually;
use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Livewire\Forms\GpsDeviceRemovalForm;
use App\Models\GpsDevice;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The window that removes by hand an installed GPS lock whose certification is closed (H46).
 */
#[RequiresPermission(Permission::GpsDevicesRemove)]
class RemovalModal extends Component
{
    public GpsDeviceRemovalForm $form;

    /**
     * Open the window for the given lock.
     */
    #[On('remove-gps-device')]
    public function open(int $gpsDeviceId): void
    {
        $this->form->reset();
        $this->form->resetValidation();
        $this->form->setGpsDevice(GpsDevice::withTrashed()->findOrFail($gpsDeviceId));
        $this->form->openModal = true;
    }

    /**
     * Save, close the window and refresh the table.
     */
    public function save(RemoveGpsDeviceManually $removeGpsDeviceManually): void
    {
        /** @var User $user */
        $user = Auth::user();

        $gpsDevice = $this->form->save($removeGpsDeviceManually, $user);
        $this->form->openModal = false;

        $this->dispatch('toast', icon: 'success', title: 'Retiro registrado', text: "{$gpsDevice->code} quedó Retirado.");
        $this->dispatch('refreshDatatable');
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        return view('pages.gps-devices.removal-modal', [
            'gpsDevice' => GpsDevice::withTrashed()->with(['gpsDeviceModel.brand', 'activeAssignment.kit.certification'])->find($this->form->gpsDeviceId),
        ]);
    }
}
