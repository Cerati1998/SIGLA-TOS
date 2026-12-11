<?php

namespace App\Livewire\Certifications;

use App\Actions\Certifications\DescribeCertification;
use App\Actions\GpsDevices\InstallGpsDevice;
use App\Enums\GpsDeviceStatus;
use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Models\Certification;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The detail of a certification, only to read (H20, criterion 4): the data kept from its request, the transport, the
 * kit, each inspection with its inspectors, start and end, and each section with its devices and photos. While it is
 * open it also leads to its two inspections (H18), and the inspector can say that its GPS lock was installed (H45).
 * Everything comes from SIGLA 2.0; SIGLA 1.0 is not looked up.
 */
#[RequiresPermission(Permission::CertificationsView)]
class Details extends Component
{
    #[Locked]
    public Certification $certification;

    /**
     * Say that the GPS lock of the kit was installed (H45, criterion 2).
     */
    #[RequiresPermission(Permission::CertificationsConfirmGpsInstalled)]
    public function confirmGpsDeviceInstalled(InstallGpsDevice $installGpsDevice): void
    {
        /** @var User $user */
        $user = Auth::user();

        $installed = $installGpsDevice->confirm($this->certification, $user);
        $this->certification = $this->certification->fresh() ?? $this->certification;

        $this->dispatch(
            'toast',
            icon: $installed ? 'success' : 'warning',
            title: $installed ? 'Candado instalado' : 'No se pudo confirmar',
            text: $installed ? 'Quedó registrado con tu nombre, la fecha y la hora.' : 'El candado o la certificación ya cambiaron de estado.',
        );
    }

    /**
     * Render the component.
     */
    public function render(DescribeCertification $describeCertification): View
    {
        $description = $describeCertification->handle($this->certification);
        $assignment = $this->certification->kit->lastGpsDeviceAssignment;

        return view('pages.certifications.details', [
            ...$description,
            'gpsDeviceToInstall' => ! $this->certification->isReadOnly()
                && $assignment?->released_at === null
                && $assignment?->gpsDevice->status === GpsDeviceStatus::Dispatched ? $assignment->gpsDevice : null,
        ]);
    }
}
