<div x-data="{ id: {{ $carrier->id }}, name: @js($carrier->business_name) }" class="flex items-center gap-1 [&_button]:max-md:size-11">
    <x-wire-button primary x-on:click="$dispatch('show-carrier-drivers', { carrierId: id })" title="Conductores" aria-label="Conductores" xs>
        <i class="fa-solid fa-users text-sm" aria-hidden="true"></i>
    </x-wire-button>

    @can(\App\Enums\Permission::CarriersManage->value)
        <x-wire-button positive x-on:click="$dispatch('edit-carrier', { carrierId: id })" title="Editar" aria-label="Editar" xs>
            <i class="fa-solid fa-pen text-sm" aria-hidden="true"></i>
        </x-wire-button>
    @endcan

    @can(\App\Enums\Permission::CarriersDeactivate->value)
        @if ($carrier->trashed())
            <x-wire-button primary x-on:click="$wire.reactivate(id)" wire:loading.attr="disabled" wire:target="deactivate,reactivate" title="Reactivar" aria-label="Reactivar" xs>
                <i class="fa-solid fa-rotate-left text-sm" aria-hidden="true"></i>
            </x-wire-button>
        @else
            <x-wire-button negative x-on:click="confirmAction('¿Desactivar ' + name + '?', 'Ya no se podrá enlazar a nuevas certificaciones.', () => $wire.deactivate(id))" wire:loading.attr="disabled" wire:target="deactivate,reactivate" title="Desactivar" aria-label="Desactivar" xs>
                <i class="fa-solid fa-ban text-sm" aria-hidden="true"></i>
            </x-wire-button>
        @endif
    @endcan
</div>
