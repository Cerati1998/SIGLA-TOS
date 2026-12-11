<x-layouts::app title="Nuevo rol" :breadcrumbs="[
    ['name' => 'Inicio', 'route' => route('intranet.dashboard')],
    ['name' => 'Roles', 'route' => route('intranet.roles.index')],
    ['name' => 'Nuevo rol'],
]">
    <livewire:roles.role-editor />
</x-layouts::app>
