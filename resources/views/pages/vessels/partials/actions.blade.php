<div x-data="{ id: {{ $vessel->id }}, name: @js($vessel->name) }" class="flex items-center gap-1 [&_button]:max-md:size-11">
    @can(\App\Enums\Permission::VesselsManage->value)
        <x-wire-button positive x-on:click="$dispatch('edit-vessel', { vesselId: id })" title="Editar" aria-label="Editar" xs>
            <i class="fa-solid fa-pen text-sm" aria-hidden="true"></i>
        </x-wire-button>
    @endcan

    @can(\App\Enums\Permission::VesselsDeactivate->value)
        @if ($vessel->trashed())
            <x-wire-button primary x-on:click="$wire.reactivate(id)" wire:loading.attr="disabled" wire:target="deactivate,reactivate" title="Reactivar" aria-label="Reactivar" xs>
                <i class="fa-solid fa-rotate-left text-sm" aria-hidden="true"></i>
            </x-wire-button>
        @else
            <x-wire-button negative x-on:click="confirmAction('¿Desactivar ' + name + '?', 'Ya no se podrá elegir en los anuncios de nave. Si una asignación la trae, se reactiva sola.', () => $wire.deactivate(id))" wire:loading.attr="disabled" wire:target="deactivate,reactivate" title="Desactivar" aria-label="Desactivar" xs>
                <i class="fa-solid fa-ban text-sm" aria-hidden="true"></i>
            </x-wire-button>
        @endif
    @endcan
</div>
