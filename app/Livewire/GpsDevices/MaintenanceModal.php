<?php

namespace App\Livewire\GpsDevices;

use App\Actions\GpsDevices\SendGpsDeviceToMaintenance;
use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Livewire\Forms\GpsDeviceMaintenanceForm;
use App\Models\GpsDevice;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The window that sends a GPS lock to maintenance (H47).
 */
#[RequiresPermission(Permission::GpsDevicesMaintenance)]
class MaintenanceModal extends Component
{
    public GpsDeviceMaintenanceForm $form;

    /**
     * Open the window for the given lock.
     */
    #[On('send-gps-device-to-maintenance')]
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
    public function save(SendGpsDeviceToMaintenance $sendGpsDeviceToMaintenance): void
    {
        /** @var User $user */
        $user = Auth::user();

        $code = $this->form->save($sendGpsDeviceToMaintenance, $user)->gpsDevice->code;
        $this->form->openModal = false;

        $this->dispatch('toast', icon: 'success', title: 'Salida registrada', text: "{$code} salió a mantenimiento.");
        $this->dispatch('refreshDatatable');
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        return view('pages.gps-devices.maintenance-modal', [
            'gpsDevice' => GpsDevice::withTrashed()->with(['gpsDeviceModel.brand', 'currentMaintenance.provider'])->find($this->form->gpsDeviceId),
        ]);
    }
}
