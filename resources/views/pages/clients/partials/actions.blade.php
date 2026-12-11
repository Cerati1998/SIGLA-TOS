<div x-data="{ id: {{ $client->id }}, name: @js($client->business_name) }" class="flex items-center gap-1 [&_button]:max-md:size-11">
    @can(\App\Enums\Permission::ClientsManage->value)
        <x-wire-button positive x-on:click="$dispatch('edit-client', { clientId: id })" title="Editar" aria-label="Editar" xs>
            <i class="fa-solid fa-pen text-sm" aria-hidden="true"></i>
        </x-wire-button>
    @endcan

    @can(\App\Enums\Permission::ClientsDeactivate->value)
        @if ($client->trashed())
            <x-wire-button primary x-on:click="$wire.reactivate(id)" wire:loading.attr="disabled" wire:target="deactivate,reactivate" title="Reactivar" aria-label="Reactivar" xs>
                <i class="fa-solid fa-rotate-left text-sm" aria-hidden="true"></i>
            </x-wire-button>
        @else
            <x-wire-button negative x-on:click="confirmAction('¿Desactivar ' + name + '?', 'Ya no se podrá elegir al despachar a granel.', () => $wire.deactivate(id))" wire:loading.attr="disabled" wire:target="deactivate,reactivate" title="Desactivar" aria-label="Desactivar" xs>
                <i class="fa-solid fa-ban text-sm" aria-hidden="true"></i>
            </x-wire-button>
        @endif
    @endcan
</div>
