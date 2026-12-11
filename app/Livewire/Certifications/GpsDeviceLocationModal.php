<?php

namespace App\Livewire\Certifications;

use App\Actions\GpsDevices\CheckGpsDeviceConnectivity;
use App\Enums\GpsConnectivity;
use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Models\GpsDevice;
use App\Models\GpsDeviceAssignment;
use App\Services\Monitoring\MonitoringPlatformException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Shows on a map where the lock of an assignment is, while it is in use, and asks 24HM for its last report every
 * minute while the window is open (H51).
 */
#[RequiresPermission(Permission::CertificationsView)]
class GpsDeviceLocationModal extends Component
{
    public bool $openModal = false;

    #[Locked]
    public ?int $gpsDeviceAssignmentId = null;

    /**
     * The point the map shows, from the last report saved in the lock.
     *
     * @var array{lat: float, lng: float, title: string, lines: list<string>, muted: bool}|null
     */
    #[Locked]
    public ?array $point = null;

    /**
     * Why the last query did not get the report, shown over the map.
     */
    public ?string $failure = null;

    /**
     * Open the window with the position the lock already has, and ask 24HM for the current one right after.
     */
    #[On('show-gps-device-location')]
    public function open(int $gpsDeviceAssignmentId): void
    {
        $assignment = GpsDeviceAssignment::query()->with('gpsDevice')->findOrFail($gpsDeviceAssignmentId);

        if (! $assignment->isInUse()) {
            $this->dispatch('toast', icon: 'warning', title: 'Sin mapa', text: 'El candado ya no está en uso en esta asignación.');

            return;
        }

        $this->gpsDeviceAssignmentId = $assignment->id;
        $this->failure = null;
        unset($this->assignment);
        $this->point = $this->pointOf($assignment->gpsDevice);
        $this->openModal = true;
        $this->js('$wire.locate()');
    }

    /**
     * Ask 24HM for the last report of the lock, save it and move the point. It stops once the window is closed or
     * the lock is no longer in use.
     */
    public function locate(CheckGpsDeviceConnectivity $checkConnectivity): void
    {
        if (! $this->openModal || $this->gpsDeviceAssignmentId === null) {
            return;
        }

        $assignment = $this->assignment();

        if (! $assignment->isInUse()) {
            $this->failure = 'El candado ya no está en uso en esta asignación.';

            return;
        }

        if ($assignment->gpsDevice->monitoring_asset_id === null) {
            return;
        }

        try {
            $checkConnectivity->handle($assignment->gpsDevice);
            $this->failure = null;
        } catch (MonitoringPlatformException $exception) {
            $this->failure = $exception->getMessage();
        }

        $this->point = $this->pointOf($assignment->gpsDevice);
    }

    /**
     * Get the assignment shown, with its lock and the unit it travels with.
     */
    #[Computed]
    public function assignment(): GpsDeviceAssignment
    {
        return GpsDeviceAssignment::query()->with(['gpsDevice', 'kit.certification'])->findOrFail($this->gpsDeviceAssignmentId);
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        return view('pages.certifications.gps-device-location-modal');
    }

    /**
     * Get the point of the last report saved in the lock, or null while it has no position.
     *
     * @return array{lat: float, lng: float, title: string, lines: list<string>, muted: bool}|null
     */
    private function pointOf(GpsDevice $gpsDevice): ?array
    {
        if ($gpsDevice->last_latitude === null || $gpsDevice->last_longitude === null) {
            return null;
        }

        return [
            'lat' => (float) $gpsDevice->last_latitude,
            'lng' => (float) $gpsDevice->last_longitude,
            'title' => $gpsDevice->code,
            'lines' => array_values(array_filter([
                $gpsDevice->last_address,
                $gpsDevice->last_reported_at?->timezone(config('app.display_timezone'))->format('d/m/Y H:i'),
            ])),
            'muted' => $gpsDevice->connectivity() !== GpsConnectivity::Connected,
        ];
    }
}
