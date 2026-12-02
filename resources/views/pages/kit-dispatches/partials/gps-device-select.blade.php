{{-- The GPS lock of a kit of the window, once the kit is marked (H44). Before its options open, it tells the search which locks go with other kits. --}}
<div x-data="kitGpsDevice({{ $kit->id }})" x-show="isMarked" x-cloak x-on:click.capture="offerFreeGpsDevices" x-on:keydown.capture="offerFreeGpsDevices" class="grid gap-1.5">
    <x-wire-select
        id="{{ $idPrefix }}-{{ $kit->id }}"
        x-model="gpsDeviceId"
        :label="$label ?? null"
        placeholder="Elige un candado"
        aria-label="Candado de {{ $kit->pouch_code }}"
        :async-data="['api' => route('intranet.gps-devices.available-options'), 'method' => 'POST', 'alwaysFetch' => true]"
        option-label="name"
        option-value="id"
        option-description="description"
        empty-message="No hay candados Disponibles en tu sucursal. Registra uno en Dispositivos GPS."
    />
    <span x-show="isMissing" class="text-sm whitespace-normal text-danger">Elige el candado de {{ $kit->pouch_code }}.</span>
</div>
