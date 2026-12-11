<x-layouts::app title="Roles" :breadcrumbs="[
    ['name' => 'Inicio', 'route' => route('intranet.dashboard')],
    ['name' => 'Roles'],
]">
    <p class="m-0 text-base text-ink-muted">Cada rol define qué pantallas y acciones puede usar quien lo tiene. Los permisos los define el sistema: aquí eliges cuáles tiene cada rol. El rol Administrador no se elimina.</p>

    <x-panel.list-card>
        <livewire:tables.roles-table />
    </x-panel.list-card>
</x-layouts::app>
