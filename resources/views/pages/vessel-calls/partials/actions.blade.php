<div x-data="{ id: {{ $vesselCall->id }}, name: @js($vesselCall->vessel->name.' · '.$vesselCall->voyage) }" class="flex items-center gap-1 [&_button]:max-md:size-11">
    <x-wire-button positive x-on:click="$dispatch('edit-vessel-call', { vesselCallId: id })" title="Editar" aria-label="Editar" xs>
        <i class="fa-solid fa-pen text-sm" aria-hidden="true"></i>
    </x-wire-button>

    @if ($vesselCall->getAttribute('certifications_count') === 0)
        <x-wire-button negative x-on:click="confirmAction('¿Eliminar el anuncio ' + name + '?', 'No tiene certificaciones. Se borra para siempre.', () => $wire.delete(id))" wire:loading.attr="disabled" wire:target="delete" title="Eliminar" aria-label="Eliminar" xs>
            <i class="fa-solid fa-trash text-sm" aria-hidden="true"></i>
        </x-wire-button>
    @endif
</div>
