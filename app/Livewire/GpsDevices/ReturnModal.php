<?php

namespace App\Livewire\GpsDevices;

use App\Actions\GpsDevices\ConfirmGpsDeviceReturn;
use App\Enums\GpsDeviceStatus;
use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Livewire\Forms\GpsDeviceReturnForm;
use App\Models\GpsDevice;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The window that confirms that a removed GPS lock is back in the warehouse (H46).
 */
#[RequiresPermission(Permission::GpsDevicesConfirmReturn)]
class ReturnModal extends Component
{
    public GpsDeviceReturnForm $form;

    /**
     * Open the window for the given lock.
     */
    #[On('confirm-gps-device-return')]
    public function open(int $gpsDeviceId): void
    {
        $gpsDevice = GpsDevice::withTrashed()->findOrFail($gpsDeviceId);

        $this->form->reset();
        $this->form->resetValidation();

        if ($gpsDevice->status !== GpsDeviceStatus::Removed) {
            $this->dispatch('toast', icon: 'warning', title: 'Retorno ya confirmado', text: "{$gpsDevice->code} ya no está Retirado.");
            $this->dispatch('refreshDatatable');

            return;
        }

        $this->form->setGpsDevice($gpsDevice);
        $this->form->openModal = true;
    }

    /**
     * Save, close the window and refresh the table.
     */
    public function save(ConfirmGpsDeviceReturn $confirmGpsDeviceReturn): void
    {
        $gpsDevice = $this->form->save($confirmGpsDeviceReturn, $this->user());
        $this->form->openModal = false;

        $this->dispatch('toast', icon: 'success', title: 'Retorno confirmado', text: "{$gpsDevice->code} está de vuelta en bodega y {$gpsDevice->status->label()}.");
        $this->dispatch('refreshDatatable');
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        return view('pages.gps-devices.return-modal', [
            'gpsDevice' => GpsDevice::withTrashed()->with(['gpsDeviceModel.brand', 'removal.user', 'removal.certification', 'removal.assignment.kit'])->find($this->form->gpsDeviceId),
            'branchName' => $this->user()->branch->name,
        ]);
    }

    private function user(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
