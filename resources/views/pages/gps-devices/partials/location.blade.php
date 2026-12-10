{{-- Where a lock is: the kit and the container it is with, or was with until it was removed, its maintenance (H49) or its reservation in the warehouse (H53). --}}
@php
    $kit = $gpsDevice->kit();
    $certification = $gpsDevice->certification();
    $maintenance = $gpsDevice->currentMaintenance;
@endphp

@if ($gpsDevice->trashed())
    <span class="text-ink-muted">—</span>
@elseif ($gpsDevice->isReserved())
    <span class="flex flex-col">
        <span>En bodega · reservado</span>
        @if ($gpsDevice->reservation !== null)
            <small class="max-w-64 truncate text-[0.8125rem] text-ink-muted" title="{{ $gpsDevice->reservation->reason }}">{{ $gpsDevice->reservation->reason }}</small>
        @endif
    </span>
@elseif ($maintenance !== null)
    <span class="flex flex-col">
        <span>{{ $maintenance->expected_return_on === null ? 'Sin retorno previsto' : 'Vuelve '.$maintenance->expected_return_on->format('d/m/Y') }}</span>
        <small class="text-[0.8125rem] text-ink-muted">Salió {{ $maintenance->departed_on->format('d/m/Y') }}</small>
    </span>
@elseif ($kit !== null)
    <span class="flex flex-col">
        <span>{{ $kit->pouch_code }}</span>
        <small class="text-[0.8125rem] text-ink-muted">
            @if ($certification === null)
                <em>Sin contenedor</em>
            @elseif ($withLink ?? false)
                <a href="{{ route('intranet.certifications.show', $certification) }}" wire:navigate class="inline-flex items-center text-brand underline max-md:min-h-11">{{ $certification->container }}</a>
            @else
                {{ $certification->container }}
            @endif
        </small>
    </span>
@else
    <span class="text-ink-muted">—</span>
@endif
