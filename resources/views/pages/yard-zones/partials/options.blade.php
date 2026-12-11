@can(\App\Enums\Permission::YardZonesManage->value)
    <x-panel.create-button x-on:click="$openModal('yard-zone-create')">Nuevo</x-panel.create-button>
@endcan
