<div x-data="{ id: {{ $securityDeviceType->id }}, name: @js($securityDeviceType->name) }" class="flex items-center gap-1 [&_button]:max-md:size-11">
    @can(\App\Enums\Permission::SecurityDeviceTypesManage->value)
        <x-wire-button positive x-on:click="$dispatch('edit-security-device-type', { securityDeviceTypeId: id })" title="Editar" aria-label="Editar" xs>
            <i class="fa-solid fa-pen text-sm" aria-hidden="true"></i>
        </x-wire-button>
    @endcan

    @can(\App\Enums\Permission::SecurityDeviceTypesDeactivate->value)
        @if ($securityDeviceType->trashed())
            <x-wire-button primary x-on:click="$wire.reactivate(id)" wire:loading.attr="disabled" wire:target="deactivate,reactivate" title="Reactivar" aria-label="Reactivar" xs>
                <i class="fa-solid fa-rotate-left text-sm" aria-hidden="true"></i>
            </x-wire-button>
        @else
            <x-wire-button negative x-on:click="confirmAction('¿Desactivar ' + name + '?', 'Ya no se podrá elegir al registrar lotes ni armar kits.', () => $wire.deactivate(id))" wire:loading.attr="disabled" wire:target="deactivate,reactivate" title="Desactivar" aria-label="Desactivar" xs>
                <i class="fa-solid fa-ban text-sm" aria-hidden="true"></i>
            </x-wire-button>
        @endif
    @endcan
</div>
