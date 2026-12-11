<?php

namespace App\Livewire\GpsDevices;

use App\Actions\GpsDevices\ReturnGpsDeviceFromMaintenance;
use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Livewire\Forms\GpsDeviceMaintenanceReturnForm;
use App\Models\GpsDevice;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The window that brings a GPS lock back from its maintenance (H47).
 */
#[RequiresPermission(Permission::GpsDevicesMaintenance)]
class MaintenanceReturnModal extends Component
{
    public GpsDeviceMaintenanceReturnForm $form;

    /**
     * Open the window for the given lock.
     */
    #[On('return-gps-device-from-maintenance')]
    public function open(int $gpsDeviceId): void
    {
        $gpsDevice = GpsDevice::withTrashed()->with('currentMaintenance')->findOrFail($gpsDeviceId);

        $this->form->reset();
        $this->form->resetValidation();

        if ($gpsDevice->currentMaintenance === null) {
            $this->dispatch('toast', icon: 'warning', title: 'Sin mantenimiento', text: "{$gpsDevice->code} ya no está En mantenimiento.");
            $this->dispatch('refreshDatatable');

            return;
        }

        $this->form->setMaintenance($gpsDevice->currentMaintenance);
        $this->form->openModal = true;
    }

    /**
     * Save, close the window and refresh the table.
     */
    public function save(ReturnGpsDeviceFromMaintenance $returnGpsDeviceFromMaintenance): void
    {
        /** @var User $user */
        $user = Auth::user();

        $code = $this->form->save($returnGpsDeviceFromMaintenance, $user)->gpsDevice->code;
        $this->form->openModal = false;

        $this->dispatch('toast', icon: 'success', title: 'Retorno registrado', text: "{$code} volvió de mantenimiento.");
        $this->dispatch('refreshDatatable');
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        return view('pages.gps-devices.maintenance-return-modal', [
            'gpsDevice' => GpsDevice::withTrashed()->with(['gpsDeviceModel.brand', 'currentMaintenance.provider'])->find($this->form->gpsDeviceId),
        ]);
    }
}
