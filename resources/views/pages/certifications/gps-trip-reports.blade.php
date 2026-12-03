<div class="flex flex-col gap-3 empty:hidden" @if ($isPending) wire:poll.10s @endif>
    @foreach ($trips as ['trip' => $trip, 'points' => $points])
        <div wire:key="trip-{{ $trip->installation->id }}">
            @include('pages.certifications.partials.gps-device-card', [
                'assignment' => $trip->installation->assignment,
                'movement' => $trip->removal ?? $trip->installation,
                'trip' => $trip,
                'points' => $points,
            ])
        </div>
    @endforeach

    @if ($showsCurrent)
        @include('pages.certifications.partials.gps-device', ['kit' => $certification->kit])
    @endif
</div>
