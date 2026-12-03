{{-- The GPS lock the unit travels with, or travelled with: it stays after it was removed, even if it left with another kit (H44 and H45). A kit dispatched before H44 has none. --}}
@if ($kit->lastGpsDeviceAssignment !== null)
    @include('pages.certifications.partials.gps-device-card', [
        'assignment' => $kit->lastGpsDeviceAssignment,
        'movement' => $kit->lastGpsDeviceAssignment->lastTripMovement,
        'trip' => null,
    ])
@endif
