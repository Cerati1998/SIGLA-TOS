{{-- What happened, whether it was confirmed, assumed or by hand, and the reason, in one line each (H49). --}}
@php
    $isClosingAssumed = in_array($movement->assumedWhen(), ['al cerrar la certificación', 'al cerrar el checkpoint'], true);
    $details = array_filter([
        $movement->originLabel() === null ? null : $movement->originLabel().($isClosingAssumed ? ' al cerrar' : ''),
        $movement->to_status === \App\Enums\GpsDeviceStatus::InMaintenance && $movement->maintenance?->expected_return_on !== null ? 'Vuelve '.$movement->maintenance->expected_return_on->format('d/m/Y') : null,
        $movement->reason,
    ]);
@endphp

<span class="flex max-w-64 flex-col">
    <span>{{ $movement->title() }}</span>
    @foreach ($details as $detail)
        <small class="truncate text-[0.8125rem] text-ink-muted" title="{{ $detail }}">{{ $detail }}</small>
    @endforeach
</span>
