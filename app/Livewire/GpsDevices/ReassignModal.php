<?php

namespace App\Livewire\GpsDevices;

use App\Actions\GpsDevices\ReassignGpsDevice;
use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Livewire\Forms\GpsDeviceReassignmentForm;
use App\Models\GpsDevice;
use App\Models\GpsDeviceAssignment;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The window that replaces the GPS lock of a kit by another one (H48).
 */
#[RequiresPermission(Permission::GpsDevicesReassign)]
class ReassignModal extends Component
{
    public GpsDeviceReassignmentForm $form;

    /**
     * Open the window for the given lock.
     */
    #[On('reassign-gps-device')]
    public function open(int $gpsDeviceId): void
    {
        $gpsDevice = GpsDevice::withTrashed()->with('activeAssignment')->findOrFail($gpsDeviceId);

        $this->form->reset();
        $this->form->resetValidation();

        if ($gpsDevice->activeAssignment === null || ! $gpsDevice->canBeReassigned()) {
            $this->dispatch('toast', icon: 'warning', title: 'No se puede reasignar', text: "{$gpsDevice->code} ya no está con un kit.");
            $this->dispatch('refreshDatatable');

            return;
        }

        $this->form->setAssignment($gpsDevice->activeAssignment);
        $this->form->openModal = true;
    }

    /**
     * Save, close the window and refresh the table.
     */
    public function save(ReassignGpsDevice $reassignGpsDevice): void
    {
        /** @var User $user */
        $user = Auth::user();

        $outgoingCode = $this->assignment()?->gpsDevice->code;
        $assignment = $this->form->save($reassignGpsDevice, $user);
        $this->form->openModal = false;

        $this->dispatch('toast', icon: 'success', title: 'Candado reasignado', text: "{$assignment->gpsDevice->code} reemplazó a {$outgoingCode} en {$assignment->kit?->pouch_code}.");
        $this->dispatch('refreshDatatable');
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        return view('pages.gps-devices.reassign-modal', ['assignment' => $this->assignment()]);
    }

    private function assignment(): ?GpsDeviceAssignment
    {
        return GpsDeviceAssignment::query()->with(['gpsDevice.gpsDeviceModel.brand', 'kit.certification'])->find($this->form->assignmentId);
    }
}
