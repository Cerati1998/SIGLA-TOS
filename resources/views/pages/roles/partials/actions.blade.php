<div x-data="{ id: {{ $role->id }}, name: @js($role->name), users: {{ (int) $role->users_count }} }" class="flex items-center gap-1 [&_a]:max-md:size-11 [&_button]:max-md:size-11">
    <x-wire-button positive :href="route('intranet.roles.edit', $role)" wire:navigate title="Editar" aria-label="Editar" xs>
        <i class="fa-solid fa-pen text-sm" aria-hidden="true"></i>
    </x-wire-button>

    @unless ($role->isAdmin())
        <x-wire-button
            negative
            x-on:click="users > 0
                ? $dispatch('toast', { icon: 'warning', title: 'No se puede eliminar', text: 'El rol ' + name + (users === 1 ? ' lo tiene 1 usuario.' : ' lo tienen ' + users + ' usuarios.') + ' Cámbiales el rol primero.' })
                : confirmAction('¿Eliminar el rol ' + name + '?', 'Ningún usuario lo tiene. No se puede deshacer.', () => $wire.delete(id), 'Sí, eliminar')"
            wire:loading.attr="disabled"
            wire:target="delete"
            title="Eliminar"
            aria-label="Eliminar"
            xs
        >
            <i class="fa-solid fa-trash text-sm" aria-hidden="true"></i>
        </x-wire-button>
    @endunless
</div>
