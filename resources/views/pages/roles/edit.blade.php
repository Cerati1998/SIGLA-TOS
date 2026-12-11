<x-layouts::app title="Editar rol" :breadcrumbs="[
    ['name' => 'Inicio', 'route' => route('intranet.dashboard')],
    ['name' => 'Roles', 'route' => route('intranet.roles.index')],
    ['name' => 'Editar rol'],
]">
    <livewire:roles.role-editor :role="$role" />
</x-layouts::app>
