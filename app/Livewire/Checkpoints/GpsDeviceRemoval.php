<?php

namespace App\Livewire\Checkpoints;

use App\Actions\GpsDevices\RemoveGpsDevice;
use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Models\Checkpoint;
use App\Models\GpsDeviceAssignment;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The notice to remove the GPS lock of a unit, in the last step of its checkpoint or over «Finalizar» in the second
 * round, with the button that says it was removed (H45, criteria 5 and 7). Once removed it says who did it and when. A
 * unit without a lock shows nothing.
 */
#[RequiresPermission(Permission::CheckpointsRecord)]
class GpsDeviceRemoval extends Component
{
    #[Locked]
    public Checkpoint $checkpoint;

    /**
     * Whether the checkpoint is only read, so nothing is confirmed.
     */
    #[Locked]
    public bool $readOnly = false;

    /**
     * Say that the lock was removed.
     */
    public function confirmRemoved(RemoveGpsDevice $removeGpsDevice): void
    {
        /** @var User $user */
        $user = Auth::user();

        $removed = $removeGpsDevice->confirm($this->checkpoint, $user);

        $this->dispatch(
            'toast',
            icon: $removed ? 'success' : 'warning',
            title: $removed ? 'Candado retirado' : 'No se pudo confirmar',
            text: $removed ? 'Bodega confirma su retorno cuando lo reciba.' : 'El candado o el checkpoint ya cambiaron de estado.',
        );
        $this->dispatch('gps-device-removed');
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        return view('pages.checkpoints.gps-device-removal', [
            'assignment' => GpsDeviceAssignment::query()
                ->with(['gpsDevice.gpsDeviceModel', 'lastTripMovement.user'])
                ->where('kit_id', $this->checkpoint->certification->kit_id)
                ->latest('id')
                ->first(),
        ]);
    }
}
