@can(\App\Enums\Permission::VehiclesManage->value)
    <x-panel.create-button x-on:click="$openModal('vehicle-create')">Nuevo</x-panel.create-button>
@endcan
