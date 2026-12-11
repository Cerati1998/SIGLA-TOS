{{-- The departure of a lock to maintenance (H47). --}}
<div class="grid gap-4 md:grid-cols-2">
    <x-wire-input id="{{ $idPrefix }}-departed-on" wire:model="form.departedOn" label="Fecha de salida" type="date" :max="\App\Models\GpsDeviceMaintenance::today()" required />
    <x-wire-input id="{{ $idPrefix }}-expected-return-on" wire:model="form.expectedReturnOn" label="Retorno previsto (opcional)" type="date" />
</div>

<x-wire-textarea id="{{ $idPrefix }}-reason" wire:model="form.reason" label="Motivo" rows="3" maxlength="500" required />

{{-- A provider created with «Agregar» is chosen here: the provider window tells its id with the provider-created event. --}}
<div x-on:provider-created.window="$wire.form.openModal && ($wire.form.providerId = $event.detail.providerId)" class="grid gap-1.75">
    <x-wire-select
        id="{{ $idPrefix }}-provider"
        wire:model="form.providerId"
        label="Proveedor del mantenimiento (opcional)"
        placeholder="Busca por razón social o documento"
        :async-data="['api' => route('intranet.providers.options'), 'method' => 'POST']"
        option-label="name"
        option-value="id"
    >
        <x-slot:corner>
            @can(\App\Enums\Permission::ProvidersManage->value)
                <x-label-link x-on:click="$openModal('provider-create')">+ Agregar</x-label-link>
            @endcan
        </x-slot:corner>
    </x-wire-select>
    <span class="text-sm text-ink-muted">Solo proveedores activos.</span>
</div>
