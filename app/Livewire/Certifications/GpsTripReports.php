<?php

namespace App\Livewire\Certifications;

use App\Actions\GpsDevices\DescribeGpsTripReport;
use App\Actions\GpsDevices\ListGpsTrips;
use App\Actions\GpsDevices\RequestGpsTripReport;
use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Models\Certification;
use App\Services\GpsTrip;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The GPS locks of a certification in its detail: each one the unit carried installed, with how its GPS report is and
 * the button to ask for it again (H50, criterion 6), and the one it has now if it is not installed yet (H44).
 */
#[RequiresPermission(Permission::CertificationsView)]
class GpsTripReports extends Component
{
    #[Locked]
    public Certification $certification;

    /**
     * Ask again for the report of the trip that the given movement started.
     */
    public function requestReport(int $installationId, ListGpsTrips $listGpsTrips, RequestGpsTripReport $requestGpsTripReport): void
    {
        $trip = collect($listGpsTrips->handle($this->certification))
            ->first(fn (GpsTrip $trip): bool => $trip->installation->id === $installationId);
        $report = $trip?->removal === null ? null : $requestGpsTripReport->handle($trip->removal);

        $this->dispatch(
            'toast',
            icon: $report === null ? 'warning' : 'success',
            title: $report === null ? 'No se pudo consultar' : 'Consulta en curso',
            text: $report === null ? 'El reporte ya se está consultando o el candado todavía no se retira.' : 'El reporte se pide a 24HM en segundo plano. Puede tardar unos minutos.',
        );
    }

    /**
     * Render the component.
     */
    public function render(ListGpsTrips $listGpsTrips, DescribeGpsTripReport $describeGpsTripReport): View
    {
        $trips = collect($listGpsTrips->handle($this->certification));
        $assignment = $this->certification->kit->lastGpsDeviceAssignment;

        return view('pages.certifications.gps-trip-reports', [
            'trips' => $trips->map(fn (GpsTrip $trip): array => [
                'trip' => $trip,
                'points' => $trip->report?->hasPoints() ? count($describeGpsTripReport->handle($trip->report)['rows']) : 0,
            ]),
            'isPending' => $trips->contains(fn (GpsTrip $trip): bool => $trip->report?->isInProgress() ?? false),
            'showsCurrent' => $assignment !== null && ! $trips->contains(fn (GpsTrip $trip): bool => $trip->installation->gps_device_assignment_id === $assignment->id),
        ]);
    }
}
