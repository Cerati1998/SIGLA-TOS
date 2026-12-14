@if ($vesselCall->eta === null)
    <x-status-badge variant="warning">Sin ETA</x-status-badge>
@else
    {{ $vesselCall->eta->format('d/m/Y') }}
@endif
