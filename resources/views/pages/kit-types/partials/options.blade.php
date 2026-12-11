@can(\App\Enums\Permission::KitTypesManage->value)
    <x-panel.create-button x-on:click="$openModal('kit-type-create')">Nuevo</x-panel.create-button>
@endcan
